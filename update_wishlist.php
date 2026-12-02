<?php
session_start();
header('Content-Type: application/json');

$userId = $_SESSION['userId'] ?? null;
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$productId = (int)($data['product_id'] ?? 0);

if (!$productId || !in_array($action, ['add','remove'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// DB connection
require_once __DIR__ . '/config/db_connect.php';
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit;
}

if ($action === 'add') {
    $stmt = $conn->prepare("INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $userId, $productId);
    $stmt->execute();
    $stmt->close();
} else { // remove
    $stmt = $conn->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $userId, $productId);
    $stmt->execute();
    $stmt->close();
}

// Get updated wishlist count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM wishlists WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$count = $result->fetch_assoc()['count'] ?? 0;
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'count' => $count]);
?>
