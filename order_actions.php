<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$action = $payload['action'] ?? '';
if ($action === '') {
    echo json_encode(['success' => false, 'message' => 'No action specified']);
    exit;
}

require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/returns_helpers.php';
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

ensure_returns_schema($conn);

$userId = $_SESSION['userId'] ?? 0;
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

function status_class_for(string $status): string {
    switch (strtolower($status)) {
        case 'pending':
            return 'status-pending';
        case 'delivered':
            return 'status-delivered';
        case 'cancelled':
            return 'status-cancelled';
        default:
            return 'status-processing';
    }
}

if ($action === 'cancel') {
    $orderCode = trim($payload['orderCode'] ?? '');
    if ($orderCode === '') {
        echo json_encode(['success' => false, 'message' => 'Missing order reference']);
        exit;
    }

    $stmt = $conn->prepare('SELECT id, status FROM orders WHERE order_code = ? AND user_id = ? LIMIT 1');
    $stmt->bind_param('si', $orderCode, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();
    $stmt->close();

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }

    if (!in_array($order['status'], ['Pending', 'Processing'], true)) {
        echo json_encode(['success' => false, 'message' => 'This order can no longer be cancelled.']);
        exit;
    }

    $update = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $cancelled = 'Cancelled';
    $update->bind_param('si', $cancelled, $order['id']);
    if ($update->execute()) {
        echo json_encode(['success' => true, 'message' => 'Order cancelled successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Unable to update order status.']);
    }
    $update->close();
    $conn->close();
    exit;
}

if ($action === 'list') {
    $stmt = $conn->prepare('SELECT order_code, status FROM orders WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = [
            'id' => $row['order_code'],
            'status' => $row['status'],
            'status_class' => status_class_for($row['status'])
        ];
    }
    $stmt->close();

    $returns = [];
    $rstmt = $conn->prepare("
        SELECT 
            order_id,
            status,
            reason,
            request_date,
            response_date,
            IFNULL(response_date, request_date) AS updated_at
        FROM return_requests
        WHERE user_id = ?
        ORDER BY IFNULL(response_date, request_date) DESC
    ");
    $rstmt->bind_param('i', $userId);
    $rstmt->execute();
    $rres = $rstmt->get_result();
    while ($row = $rres->fetch_assoc()) {
        $returns[] = [
            'order_id' => $row['order_id'],
            'status' => $row['status'],
            'reason' => $row['reason'],
            'request_date' => $row['request_date'],
            'response_date' => $row['response_date'],
            'updated_at' => $row['updated_at']
        ];
    }
    $rstmt->close();

    $conn->close();

    echo json_encode(['success' => true, 'orders' => $orders, 'returns' => $returns]);
    exit;
}

$conn->close();
echo json_encode(['success' => false, 'message' => 'Unsupported action']);
