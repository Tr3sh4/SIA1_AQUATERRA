<?php
// Centralized database connection for the application.
// Reads database settings from environment variables (defaults are for local XAMPP).

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['loggedIn']) && empty($_SESSION['guest'])) {
    $_SESSION['guest'] = true;
}

$DB_HOST = getenv('DB_HOST') ?: 'localhost'; 
$DB_NAME = getenv('DB_NAME') ?: 'aquaterra';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';

// mysqli instance (kept as $conn and $mysqli for backward compatibility)
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_errno) {
    error_log('MySQLi connection error: ' . $conn->connect_error);
    http_response_code(500);
    die('Database connection failed.');
}
$conn->set_charset('utf8mb4');
$mysqli = $conn; // alias for older code that expects $mysqli

// PDO instance (kept as $pdo for newer code)
$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('PDO connection error: ' . $e->getMessage());
    // If PDO fails but mysqli succeeded, we keep going with $conn/$mysqli. If both fail, stop.
    if (!isset($conn) || $conn->connect_errno) {
        http_response_code(500);
        die('Database connection failed.');
    }
}

// Compatibility: some files expect $servername/$username/$password/$dbname variables
$servername = $DB_HOST;
$username = $DB_USER;
$password = $DB_PASS;
$dbname = $DB_NAME;

?>
