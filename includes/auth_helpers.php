<?php

function finalize_login(array $pending): void
{
    session_regenerate_id(true);
    unset($_SESSION['guest']);
    $_SESSION['loggedIn'] = true;
    $_SESSION['userId'] = $pending['id'];
    $_SESSION['role'] = $pending['role'];
    $_SESSION['email'] = $pending['email'];
    $_SESSION['first_name'] = $pending['first_name'];
    $_SESSION['last_name'] = $pending['last_name'];
    $_SESSION['phone'] = $pending['phone'];
    $_SESSION['birthday'] = $pending['birthday'];
    $_SESSION['gender'] = $pending['gender'];
    $_SESSION['province'] = $pending['province'];
    $_SESSION['city'] = $pending['city'];
    unset($_SESSION['pending_user'], $_SESSION['pending_totp_secret'], $_SESSION['pending_last_otp']);

    if (strtolower($pending['role']) === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

function ensure_otp_table(mysqli $conn): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $sql = "
        CREATE TABLE IF NOT EXISTS user_otp_codes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            code_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_user_otp_user FOREIGN KEY (user_id)
                REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $conn->query($sql);
    $checked = true;
}

function generate_numeric_code(int $length = 6): string
{
    $min = 10 ** ($length - 1);
    $max = (10 ** $length) - 1;
    return (string) random_int($min, $max);
}

function mask_email(string $email): string
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $email;
    }
    [$user, $domain] = explode('@', $email);
    $maskedUser = substr($user, 0, 1) . str_repeat('•', max(strlen($user) - 2, 1)) . substr($user, -1);
    return $maskedUser . '@' . $domain;
}

function store_login_otp(mysqli $conn, int $userId, string $code, int $ttlSeconds): void
{
    ensure_otp_table($conn);
    $expiresAt = (new DateTime("+{$ttlSeconds} seconds"))->format('Y-m-d H:i:s');
    $conn->query("DELETE FROM user_otp_codes WHERE user_id = {$userId}");
    $stmt = $conn->prepare("INSERT INTO user_otp_codes (user_id, code_hash, expires_at) VALUES (?, ?, ?)");
    $hash = password_hash($code, PASSWORD_DEFAULT);
    $stmt->bind_param("iss", $userId, $hash, $expiresAt);
    $stmt->execute();
    $stmt->close();
}

function verify_login_otp(mysqli $conn, int $userId, string $code): bool
{
    ensure_otp_table($conn);
    $stmt = $conn->prepare("SELECT id, code_hash, expires_at FROM user_otp_codes WHERE user_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->bind_result($id, $hash, $expires);
    if (!$stmt->fetch()) {
        $stmt->close();
        return false;
    }
    $stmt->close();
    if (new DateTime($expires) < new DateTime()) {
        $conn->query("DELETE FROM user_otp_codes WHERE id = {$id}");
        return false;
    }
    if (!password_verify($code, $hash)) {
        return false;
    }
    $conn->query("DELETE FROM user_otp_codes WHERE id = {$id}");
    return true;
}

function send_login_otp_email(string $recipientEmail, string $recipientName, string $code): bool
{
    require_once __DIR__ . '/../config/mail.php';
    $subject = 'Your AquaTerra verification code';
    $displayName = trim($recipientName) ?: 'AquaTerra user';
    $minutes = MAIL_OTP_TTL / 60;
    $body = <<<TEXT
Hi {$displayName},

Use this verification code to finish signing in to AquaTerra:

    {$code}

This code expires in {$minutes} minute(s). If you didn't try to sign in, you can ignore this email.

Stay secure,
Aquaterra Security Team
TEXT;

    return smtp_send_mail($recipientEmail, $subject, $body);
}

function create_and_send_login_otp(mysqli $conn, array $pendingUser): array
{
    require_once __DIR__ . '/../config/mail.php';
    $userId = (int) $pendingUser['id'];
    $email = $pendingUser['email'] ?? '';
    if (!$email) {
        return ['success' => false, 'message' => 'No email is linked to this account.'];
    }

    $now = time();
    $lastSent = $_SESSION['pending_last_otp'] ?? 0;
    if ($lastSent && ($now - $lastSent) < MAIL_RESEND_COOLDOWN) {
        $wait = MAIL_RESEND_COOLDOWN - ($now - $lastSent);
        return ['success' => false, 'message' => "Please wait {$wait} second(s) before requesting a new code."];
    }

    $code = generate_numeric_code(6);
    store_login_otp($conn, $userId, $code, MAIL_OTP_TTL);

    try {
        if (!send_login_otp_email($email, trim(($pendingUser['first_name'] ?? '') . ' ' . ($pendingUser['last_name'] ?? '')), $code)) {
            throw new RuntimeException('SMTP send returned false');
        }
        $_SESSION['pending_last_otp'] = $now;
        return ['success' => true, 'message' => 'We emailed a 6-digit code to ' . mask_email($email) . '.'];
    } catch (Throwable $e) {
        error_log('OTP email error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to send the verification email. Please try again later.'];
    }
}

function smtp_send_mail(string $toEmail, string $subject, string $body): bool
{
    require_once __DIR__ . '/../config/mail.php';

    $host = MAIL_HOST;
    $port = MAIL_PORT;
    $username = MAIL_USERNAME;
    $password = MAIL_PASSWORD;
    $from = MAIL_FROM;
    $fromName = MAIL_FROM_NAME;

    $transport = ($port === 465 ? 'ssl://' : '');
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ]);

    $socket = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, 30, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        throw new RuntimeException("SMTP connection failed: {$errstr} ({$errno})");
    }

    $read = smtp_read($socket);
    smtp_expect($read, 220);

    smtp_write($socket, "EHLO aquaterra1.shop\r\n");
    smtp_expect(smtp_read($socket), 250);

    if ($port === 587) {
        smtp_write($socket, "STARTTLS\r\n");
        smtp_expect(smtp_read($socket), 220);
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            throw new RuntimeException('Failed to start TLS encryption.');
        }
        smtp_write($socket, "EHLO aquaterra1.shop\r\n");
        smtp_expect(smtp_read($socket), 250);
    }

    smtp_write($socket, "AUTH LOGIN\r\n");
    smtp_expect(smtp_read($socket), 334);
    smtp_write($socket, base64_encode($username) . "\r\n");
    smtp_expect(smtp_read($socket), 334);
    smtp_write($socket, base64_encode($password) . "\r\n");
    smtp_expect(smtp_read($socket), 235);

    smtp_write($socket, "MAIL FROM:<{$from}>\r\n");
    smtp_expect(smtp_read($socket), 250);
    smtp_write($socket, "RCPT TO:<{$toEmail}>\r\n");
    smtp_expect(smtp_read($socket), 250);
    smtp_write($socket, "DATA\r\n");
    smtp_expect(smtp_read($socket), 354);

    $encodedSubject = encode_header($subject);
    $encodedFrom = encode_header($fromName);
    $headers = "From: {$encodedFrom} <{$from}>\r\n";
    $headers .= "Reply-To: {$from}\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $message = $headers . "Subject: {$encodedSubject}\r\n\r\n" . $body . "\r\n";
    smtp_write($socket, $message . ".\r\n");
    smtp_expect(smtp_read($socket), 250);

    smtp_write($socket, "QUIT\r\n");
    smtp_expect(smtp_read($socket), 221);
    fclose($socket);
    return true;
}

function smtp_write($socket, string $data): void
{
    fwrite($socket, $data);
}

function smtp_read($socket): string
{
    $data = '';
    while ($line = fgets($socket, 515)) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtp_expect(string $response, int $code): void
{
    if ((int) substr($response, 0, 3) !== $code) {
        throw new RuntimeException("Unexpected SMTP response: {$response}");
    }
}

function encode_header(string $text): string
{
    if (function_exists('mb_encode_mimeheader')) {
        return mb_encode_mimeheader($text, 'UTF-8', 'B');
    }
    return '=?UTF-8?B?' . base64_encode($text) . '?=';
}

