<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$orderId = $input['orderId'] ?? null;
$newStatus = $input['status'] ?? null;

if (!$orderId || !$newStatus) {
    echo json_encode(['success'=>false,'message'=>'Missing parameters']);
    exit;
}

$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if ($conn->connect_error) {
    echo json_encode(['success'=>false,'message'=>'DB connection failed']);
    exit;
}

// Fetch current order status
$stmt = $conn->prepare("SELECT status FROM orders WHERE id=?");
$stmt->bind_param("i",$orderId);
$stmt->execute();
$orderData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$orderData) {
    echo json_encode(['success'=>false,'message'=>'Order not found']);
    exit;
}

$currentStatus = $orderData['status'];

// Allowed transitions
function getAllowedStatuses($current) {
    switch (strtolower($current)) {
        case 'pending': return ['Pending','Processing','Cancelled'];
        case 'processing': return ['Processing','Shipped','Delivered','Cancelled'];
        case 'shipped': return ['Shipped','Delivered'];
        case 'delivered': return ['Delivered'];
        case 'cancelled': return ['Cancelled'];
        default: return [$current];
    }
}

if (!in_array($newStatus, getAllowedStatuses($currentStatus))) {
    echo json_encode(['success'=>false,'message'=>'Invalid order status transition']);
    exit;
}

// Update order status
$stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
$stmt->bind_param("si",$newStatus,$orderId);

if ($stmt->execute()) {
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false,'message'=>'Failed to update status']);
}

$stmt->close();
$conn->close();
?>
