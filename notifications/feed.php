<?php
session_start();
header('Content-Type: application/json');

$role = $_SESSION['role'] ?? '';
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn'] || !in_array(strtolower($role), ['admin', 'staff'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../config/db_connect.php';
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true) ?: [];
    if (($payload['action'] ?? '') === 'mark-read') {
        $_SESSION['admin_last_notification_check'] = time();
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Unsupported action']);
    }
    exit;
}

function time_ago(int $timestamp): string
{
    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'Just now';
    }
    $units = [
        31536000 => 'year',
        2592000  => 'month',
        604800   => 'week',
        86400    => 'day',
        3600     => 'hour',
        60       => 'minute'
    ];

    foreach ($units as $seconds => $name) {
        if ($diff >= $seconds) {
            $value = floor($diff / $seconds);
            return $value . ' ' . $name . ($value > 1 ? 's' : '') . ' ago';
        }
    }

    return 'Just now';
}

$lastSeen = $_SESSION['admin_last_notification_check'] ?? 0;
$notifications = [];

// Recent orders
$orderStmt = $conn->prepare("SELECT order_code, status, payment_mode, order_date FROM orders ORDER BY order_date DESC LIMIT 10");
$orderStmt->execute();
$orderResult = $orderStmt->get_result();
while ($row = $orderResult->fetch_assoc()) {
    $timestamp = strtotime($row['order_date']);
    $status = ucfirst(strtolower($row['status']));
    $message = "Order #{$row['order_code']} is now {$status}.";
    if (!empty($row['payment_mode'])) {
        $mode = strtoupper($row['payment_mode']);
        $message .= " Payment: {$mode}.";
    }
    $notifications[] = [
        'type' => 'order',
        'message' => $message,
        'time' => time_ago($timestamp),
        'timestamp' => $timestamp,
        'read' => $timestamp <= $lastSeen
    ];
}
$orderStmt->close();

// Return / refund requests
$returnStmt = $conn->prepare("
    SELECT rr.request_date, rr.status, o.order_code
    FROM return_requests rr
    JOIN orders o ON o.order_code = rr.order_id
    ORDER BY rr.request_date DESC
    LIMIT 10
");
$returnStmt->execute();
$returnResult = $returnStmt->get_result();
while ($row = $returnResult->fetch_assoc()) {
    $timestamp = strtotime($row['request_date']);
    $status = ucfirst(strtolower($row['status']));
    $message = "Return request for Order #{$row['order_code']} is {$status}.";
    $notifications[] = [
        'type' => 'return',
        'message' => $message,
        'time' => time_ago($timestamp),
        'timestamp' => $timestamp,
        'read' => $timestamp <= $lastSeen
    ];
}
$returnStmt->close();

// Low stock alerts
$stockStmt = $conn->prepare("SELECT name, stock FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 10");
$stockStmt->execute();
$stockResult = $stockStmt->get_result();
$now = time();
$offset = 0;
while ($row = $stockResult->fetch_assoc()) {
    $timestamp = $now - 86400 - ($offset * 600);
    $message = "Low stock alert: '{$row['name']}' has {$row['stock']} left.";
    $notifications[] = [
        'type' => 'stock',
        'message' => $message,
        'time' => time_ago($timestamp),
        'timestamp' => $timestamp,
        'read' => $timestamp <= $lastSeen
    ];
    $offset++;
}
$stockStmt->close();

$conn->close();

usort($notifications, static function ($a, $b) {
    return $b['timestamp'] <=> $a['timestamp'];
});

$notifications = array_slice($notifications, 0, 10);

echo json_encode([
    'success' => true,
    'notifications' => $notifications
]);

