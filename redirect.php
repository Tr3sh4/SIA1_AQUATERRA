<?php
session_start();

require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/config/oauth.php';

if (!isset($_GET['code'])) {
    header('Location: login.php');
    exit;
}

function post_json(string $url, array $payload): array
{
    $data = http_build_query($payload);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => $data,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $result = curl_exec($ch);
        if ($result === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('cURL error: ' . $error);
        }
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['status' => $status, 'body' => $result];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($data),
            'content' => $data,
        ],
    ]);
    $body = @file_get_contents($url, false, $context);
    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 500';
    preg_match('{HTTP/\S+\s(\d{3})}', $statusLine, $match);
    $status = isset($match[1]) ? (int)$match[1] : 500;
    return ['status' => $status, 'body' => $body ?: ''];
}

function get_json(string $url, string $token): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Accept: application/json',
            ],
        ]);
        $result = curl_exec($ch);
        if ($result === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('cURL error: ' . $error);
        }
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['status' => $status, 'body' => $result];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Authorization: Bearer {$token}\r\nAccept: application/json",
        ],
    ]);
    $body = @file_get_contents($url, false, $context);
    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 500';
    preg_match('{HTTP/\S+\s(\d{3})}', $statusLine, $match);
    $status = isset($match[1]) ? (int)$match[1] : 500;
    return ['status' => $status, 'body' => $body ?: ''];
}

try {
    $tokenResponse = post_json('https://oauth2.googleapis.com/token', [
        'code' => $_GET['code'],
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code',
    ]);
} catch (RuntimeException $e) {
    error_log('Google OAuth token request failed: ' . $e->getMessage());
    header('Location: login.php?error=google_auth');
    exit;
}

$tokenData = json_decode($tokenResponse['body'], true);
if (($tokenResponse['status'] ?? 0) !== 200 || !$tokenData || isset($tokenData['error'])) {
    error_log('Google token response: ' . $tokenResponse['body']);
    header('Location: login.php?error=google_auth');
    exit;
}

$accessToken = $tokenData['access_token'] ?? '';
if (!$accessToken) {
    header('Location: login.php?error=google_auth');
    exit;
}

try {
    $userResponse = get_json('https://www.googleapis.com/oauth2/v2/userinfo', $accessToken);
} catch (RuntimeException $e) {
    error_log('Google user info failed: ' . $e->getMessage());
    header('Location: login.php?error=google_profile');
    exit;
}

$googleUser = json_decode($userResponse['body'], true);
if (($userResponse['status'] ?? 0) !== 200 || !$googleUser || empty($googleUser['email'])) {
    error_log('Invalid Google user info response: ' . $userResponse['body']);
    header('Location: login.php?error=google_profile');
    exit;
}

$email = strtolower($googleUser['email']);
$googleId = $googleUser['id'] ?? '';
$firstName = $googleUser['given_name'] ?? '';
$lastName = $googleUser['family_name'] ?? '';

$stmt = $conn->prepare("SELECT id, role, first_name, last_name, phone, birthday, gender, province, city FROM users WHERE email = ? OR google_id = ?");
$stmt->bind_param("ss", $email, $googleId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $userId = (int) $user['id'];

    if (empty($user['first_name']) && $firstName) {
        $update = $conn->prepare("UPDATE users SET first_name=?, last_name=?, google_id=? WHERE id=?");
        $update->bind_param("sssi", $firstName, $lastName, $googleId, $userId);
        $update->execute();
        $update->close();
    } elseif (empty($user['google_id'])) {
        $update = $conn->prepare("UPDATE users SET google_id=? WHERE id=?");
        $update->bind_param("si", $googleId, $userId);
        $update->execute();
        $update->close();
    }
} else {
    $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $role = 'User';
    $stmtInsert = $conn->prepare("
        INSERT INTO users (first_name, last_name, email, password, role, google_id, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmtInsert->bind_param("ssssss", $firstName, $lastName, $email, $randomPassword, $role, $googleId);
    $stmtInsert->execute();
    $userId = $stmtInsert->insert_id;
    $user = [
        'id' => $userId,
        'role' => $role,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'phone' => '',
        'birthday' => '',
        'gender' => '',
        'province' => '',
        'city' => '',
    ];
    $stmtInsert->close();
}
$stmt->close();
$conn->close();

session_regenerate_id(true);
$_SESSION['pending_user'] = [
    'id'         => $userId,
    'role'       => $user['role'],
    'email'      => $email,
    'first_name' => $user['first_name'] ?: $firstName,
    'last_name'  => $user['last_name'] ?: $lastName,
    'phone'      => $user['phone'] ?? '',
    'birthday'   => $user['birthday'] ?? '',
    'gender'     => $user['gender'] ?? '',
    'province'   => $user['province'] ?? '',
    'city'       => $user['city'] ?? '',
    'source'     => 'google',
];

header('Location: verify-2fa.php');
exit;

