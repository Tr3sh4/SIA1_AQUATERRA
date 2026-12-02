<?php
session_start();
header('Content-Type: application/json');

// Check login
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Connect to DB
$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
require_once __DIR__ . '/../includes/returns_helpers.php';
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit;
}

ensure_returns_schema($conn);

// Get JSON input
$data = json_decode(file_get_contents('php://input'), true);
$request_id = $data['request_id'] ?? null;
$new_status = $data['status'] ?? null;

if (!$request_id || !$new_status) {
    echo json_encode(['success' => false, 'message' => 'Missing Request ID or new status.']);
    exit;
}

// Update status in DB
$stmt = $conn->prepare("UPDATE return_requests SET status = ? WHERE id = ?");
$stmt->bind_param("si", $new_status, $request_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => "Request status updated to $new_status"]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update status.']);
}

$stmt->close();
$conn->close();
