<?php
session_start();
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/media.php';
if ($conn->connect_error) die("Connection failed: ".$conn->connect_error);

$userId = $_SESSION['userId'] ?? 0;
$orders = [];

if($userId){
    $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id=? AND status IN ('Delivered','Cancelled') ORDER BY order_date DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    while($order = $result->fetch_assoc()){
        // Fetch items
        $itemStmt = $conn->prepare("
            SELECT oi.quantity, oi.price, p.name, p.image 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $itemStmt->bind_param("i", $order['id']);
        $itemStmt->execute();
        $itemsResult = $itemStmt->get_result();
        $items = [];
        while($item = $itemsResult->fetch_assoc()){
            $items[] = [
                'name'=>$item['name'],
                'qty'=>(int)$item['quantity'],
                'price'=>(float)$item['price'],
                'image'=>product_image_url($item['image'] ?? null)
            ];
        }
        $itemStmt->close();

        $status_class = strtolower($order['status']);
        if($status_class=='delivered') $status_class='status-delivered';
        elseif($status_class=='cancelled') $status_class='status-cancelled';

        $orders[] = [
            'id'=>$order['order_code'],
            'date'=>date('F j, Y', strtotime($order['order_date'])),
            'status'=>$order['status'],
            'status_class'=>$status_class,
            'items'=>$items,
            'subtotal'=>(float)$order['subtotal'],
            'shipping'=>(float)$order['shipping_fee'],
            'total'=>(float)$order['total'],
            'shipping_address'=>($order['address'] ?? 'No address') . ', ' . ($order['city'] ?? 'City') . ', ' . ($order['province'] ?? 'Province')
        ];
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order History - AquaTerra</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="profile.css?v=<?= time() ?>">
</head>
<body>
<div class="top-nav">
    <button class="back-btn" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</button>
</div>

<br></br>
<main class="container">
    <section class="profile-content">
        <h3 class="title">Order History</h3>

        <?php if(!empty($orders)): ?>
        <div class="orders-list-container">
            <?php foreach($orders as $order): ?>
            <div class="order-card" id="history-order-<?= $order['id'] ?>">
                <div class="order-header">
                    <div class="order-id">Order #<?= $order['id'] ?></div>
                    <div class="order-date"><i class="fa fa-calendar"></i> Placed on <?= $order['date'] ?></div>
                    <div class="order-status <?= $order['status_class'] ?>"><?= $order['status'] ?></div>
                </div>
                <div class="order-items">
                    <?php foreach($order['items'] as $item): ?>
                    <div class="order-item">
                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image" onerror="this.src='placeholder.png'">
                        <div class="item-details">
                            <h4><?= $item['name'] ?></h4>
                            <div class="item-meta">
                                <div class="item-qty"><i class="fa fa-box"></i> Qty: <?= $item['qty'] ?></div>
                                <div><i class="fa fa-tag"></i> ₱<?= number_format($item['price'],2) ?> each</div>
                            </div>
                        </div>
                        <div class="item-price-section">
                            <span class="item-price">₱<?= number_format($item['price']*$item['qty'],2) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="order-summary">
                    <div class="summary-row"><span>Subtotal:</span><span>₱<?= number_format($order['subtotal'],2) ?></span></div>
                    <div class="summary-row"><span>Shipping Fee:</span><span>₱<?= number_format($order['shipping'],2) ?></span></div>
                    <div class="summary-row total"><span>Total:</span><span>₱<?= number_format($order['total'],2) ?></span></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="orders-empty">
            <i class="fa fa-history"></i>
            <h4>No past orders found</h4>
            <p>Your completed or cancelled orders will appear here.</p>
        </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
