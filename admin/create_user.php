<?php
session_start();
header('Content-Type: application/json');

// --- Security Check: Must be logged in ---
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// --- Function to generate a strong random password ---
function generateRandomPassword($length = 12) {
    // Ensuring a mix of characters for a strong temporary password
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
    $password = '';
    $max_index = strlen($chars) - 1;
    // Use a cryptographically secure random number generator
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max_index)];
    }
    return $password;
}

// --- Input Validation ---
if (
    !isset($_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['role']) ||
    empty($_POST['first_name']) || empty($_POST['last_name']) || empty($_POST['email']) || empty($_POST['role'])
) {
    echo json_encode(['success' => false, 'message' => 'First Name, Last Name, Email, and Role are required.']);
    exit;
}

// Sanitize and assign variables
$first_name = trim($_POST['first_name']);
$last_name = trim($_POST['last_name']);
$email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
$role = $_POST['role'];
$status = 'Active'; // Set default status for a new user

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
    exit;
}

// Explicitly validate the role against ONLY Admin and Staff
$allowed_roles = ['Admin', 'Staff', 'User'];
if (!in_array($role, $allowed_roles)) {
    echo json_encode(['success' => false, 'message' => 'Invalid role specified. Only Admin and Staff roles can be created manually.']);
    exit;
}

// --- Generate and Hash the Password ---
$temp_password = generateRandomPassword(10); 
$hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);

// --- Database connection ---
require_once __DIR__ . '/../config/db_connect.php';

try {
    // 1. Check if user already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'A user with this email already exists.']);
        $stmt->close();
        $conn->close();
        exit;
    }
    $stmt->close();

    // 2. Insert new user into the database
    $sql = "INSERT INTO users (first_name, last_name, email, password, role, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    
    // Bind parameters: s=string
    $stmt->bind_param("ssssss", $first_name, $last_name, $email, $hashed_password, $role, $status);

    if ($stmt->execute()) {
        // Success response, returning the temporary password
        echo json_encode([
            'success' => true, 
            'message' => "User {$first_name} {$last_name} created successfully!",
            'temp_password' => $temp_password 
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: Could not create user.']);
    }

    $stmt->close();

} catch (Exception $e) {
    error_log("User creation error: " . $e->getMessage()); 
    echo json_encode(['success' => false, 'message' => 'A server error occurred during user creation.']);
}

$conn->close();
?>