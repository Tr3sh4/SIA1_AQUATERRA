<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$role = $_POST['role'] ?? '';
$allowedRoles = ['Admin', 'Staff', 'User'];

if ($id <= 0 || !in_array($role, $allowedRoles, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) {
    require_once $requirePath;
} else {
    require_once __DIR__ . '/../customer/config.php';
}

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
$stmt->bind_param("si", $role, $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'role' => $role]);
} else {
    echo json_encode(['success' => false, 'message' => 'Unable to update role']);
}
$stmt->close();
$conn->close();

