<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated.']);
    exit;
}

// Get data from the POST request
$orderCode = $_POST['orderId'] ?? null;
$reason    = $_POST['reason'] ?? 'No reason provided by user.'; // <-- NEW: Capture the reason
$userId = $_SESSION['userId'] ?? null;

if (!$orderCode || !$userId) {
    echo json_encode(['success' => false, 'message' => 'Missing order ID or user ID.']);
    exit;
}

// Database connection
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/returns_helpers.php';
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

ensure_returns_schema($conn);

// 1. Check if a request already exists for this order
$checkStmt = $conn->prepare("SELECT id FROM return_requests WHERE order_id = ?");
$checkStmt->bind_param("s", $orderCode);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    $checkStmt->close();
    $conn->close();
    echo json_encode([
        'success' => false, 
        'message' => 'A return/refund request already exists for this order.'
    ]);
    exit;
}
$checkStmt->close();

// 2. Insert the new return request (UPDATED to include reason)
$stmt = $conn->prepare("INSERT INTO return_requests (order_id, user_id, reason, status) VALUES (?, ?, ?, 'Requested')");
// Bind s (string), i (integer), s (string)
$stmt->bind_param("sis", $orderCode, $userId, $reason); 

if ($stmt->execute()) {
    $timestamp = date('Y-m-d H:i:s');
    echo json_encode([
        'success' => true,
        'message' => 'Return/Refund request submitted successfully. Reason logged: ' . htmlspecialchars(substr($reason, 0, 50)) . '...',
        'returnRequest' => [
            'order_id' => $orderCode,
            'status' => 'Requested',
            'reason' => $reason,
            'request_date' => $timestamp,
            'response_date' => null,
            'updated_at' => $timestamp
        ]
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to submit request: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>