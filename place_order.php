<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$userId = $_SESSION['userId'] ?? 0;
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !$userId) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid data or not logged in"]);
    exit;
}

$orderCode = $data['order_id']; // from JS

// --- Extract shipping info ---
$name = $data['name'];
$phone = $data['phone'];
$email = $data['email'];
$city = $data['city'];
$address = $data['address'];
$payment = strtolower($data['payment']);
$paymentMode = $payment === 'paypal' ? 'PayPal' : ($payment === 'cod' ? 'Cash on Delivery' : ucfirst($payment));
$paymentRef = ($payment === 'paypal' && !empty($data['payment_reference'])) ? $data['payment_reference'] : null;
$subtotal = $data['subtotal'];
$shipping = $data['shipping'];
$total = $data['total'];
$items = $data['items'];

// --- Default order status ---
$status = "Pending";

// --- Save order ---
$stmt = $conn->prepare("
    INSERT INTO orders 
    (user_id, order_code, full_name, phone, email, city, address, payment_mode, payment_reference, subtotal, shipping_fee, total, status)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
");
$stmt->bind_param(
    "issssssssddds",
    $userId,
    $orderCode,
    $name,
    $phone,
    $email,
    $city,
    $address,
    $paymentMode,
    $paymentRef,
    $subtotal,
    $shipping,
    $total,
    $status
);
$stmt->execute();
$orderId = $stmt->insert_id;
$stmt->close();

// --- Save each ordered item ---
$itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) VALUES (?,?,?,?,?)");
foreach ($items as $item) {
    $pid = $item['product_id'];
    $qty = $item['quantity'];
    $price = $item['price'];
    $sub = $price * $qty;
    $itemStmt->bind_param("iiidd", $orderId, $pid, $qty, $price, $sub);
    $itemStmt->execute();
}
$itemStmt->close();

// --- Clear selected items from cart ---
$conn->query("DELETE FROM carts WHERE user_id=$userId AND selected=1");

// --- Response ---
echo json_encode([
    "success" => true,
    "message" => "Order placed successfully!",
    "order_id" => $orderId,
    "order_code" => $orderCode,
    "status" => $status,
    "payment_reference" => $paymentRef,
    "payment_mode" => $paymentMode,
]);
$conn->close();
?>
