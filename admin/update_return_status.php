<?php
session_start();
header('Content-Type: application/json');

// 1. Authentication Check
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// 2. Database Connection
$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

// 3. Get and Validate Input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$requestId = $data['request_id'] ?? null;
$newStatus = $data['status'] ?? null;

if (empty($requestId) || empty($newStatus)) {
    echo json_encode(['success' => false, 'message' => 'Missing Request ID or Status.']);
    $conn->close();
    exit;
}

// Sanitize inputs
$requestId = (int)$requestId;
$validStatuses = ['Approved', 'Rejected'];

if (!in_array($newStatus, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status provided.']);
    $conn->close();
    exit;
}

// 4. Update Database
// Use prepared statement to prevent SQL injection
$sql = "UPDATE return_requests SET status = ?, response_date = NOW() WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    $conn->close();
    exit;
}

$stmt->bind_param("si", $newStatus, $requestId);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        // Optional: Log the action or send a notification to the customer
        echo json_encode(['success' => true, 'message' => 'Request status updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Request not found or status already set.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Execution failed: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>