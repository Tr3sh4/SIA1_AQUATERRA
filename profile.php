<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// Database connection
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/returns_helpers.php';
ensure_returns_schema($conn);

// Fetch latest user data from database using session email
$email = $_SESSION['email'] ?? '';
$userId = $_SESSION['userId'] ?? 0;

$customer = [
    'first_name' => '',
    'last_name'  => '',
    'email'      => $email,
    'phone'      => '',
    'birthday'   => '',
    'gender'     => '',
    'province'   => '',
    'city'       => '',
];

if ($email) {
    $stmt = $conn->prepare("SELECT first_name, last_name, phone, birthday, gender, province, city FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($first_name, $last_name, $phone, $birthday, $gender, $province, $city);
    if ($stmt->fetch()) {
        $customer['first_name'] = $first_name;
        $customer['last_name']  = $last_name;
        $customer['phone']      = $phone;
        $customer['birthday']   = $birthday;
        $customer['gender']     = strtolower($gender);
        $customer['province']   = $province;
        $customer['city']       = $city;

        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name']  = $last_name;
        $_SESSION['phone']      = $phone;
        $_SESSION['birthday']   = $birthday;
        $_SESSION['gender']     = strtolower($gender);
        $_SESSION['province']   = $province;
        $_SESSION['city']       = $city;
    }
    $stmt->close();
}

// Fetch real orders from database
$orders = [];
$returns = [];
$orderCount = 0;
$returnCount = 0;
$statusCounts = [
    'Pending' => 0,
    'Processing' => 0,
    'Shipped' => 0,
    'Delivered' => 0,
    'Cancelled' => 0,
    'Returns' => 0,
];

if($userId) {
    // Get all orders
    $orderStmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
    $orderStmt->bind_param("i", $userId);
    $orderStmt->execute();
    $orderResult = $orderStmt->get_result();

    while($order = $orderResult->fetch_assoc()) {
        $orderId = $order['id'];

        // Fetch order items with product info
        $itemStmt = $conn->prepare("
            SELECT oi.quantity, oi.price, p.name, p.image 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $itemStmt->bind_param("i", $orderId);
        $itemStmt->execute();
        $itemResult = $itemStmt->get_result();

        $items = [];
        while($item = $itemResult->fetch_assoc()) {
            $items[] = [
                'name' => $item['name'],
                'qty' => (int)$item['quantity'],
                'price' => (float)$item['price'],
                'image' => $item['image']
            ];
        }
        $itemStmt->close();

        // Map status to CSS class
        $status_class = strtolower($order['status']);
        if($status_class == 'shipped') $status_class = 'status-processing';
        elseif($status_class == 'pending') $status_class = 'status-pending';
        elseif($status_class == 'delivered') $status_class = 'status-delivered';
        elseif($status_class == 'cancelled') $status_class = 'status-cancelled';

        if (!isset($statusCounts[$order['status']])) {
            $statusCounts[$order['status']] = 0;
        }
        $statusCounts[$order['status']]++;

        $orders[] = [
            'id' => $order['order_code'],
            'date' => date('F j, Y', strtotime($order['order_date'])),
            'status' => $order['status'],
            'status_class' => $status_class,
            'shipping_address' => 
                ($order['address'] ?? '') . ', ' . 
                ($order['city'] ?? 'City') . ', ' . 
                ($order['province'] ?? 'Province'),
            'items' => $items,
            'subtotal' => (float)$order['subtotal'],
            'shipping' => (float)$order['shipping_fee'],
            'total' => (float)$order['total'],
            'tracking' => [
                'lat' => 14.6, 
                'lng' => 121.0,
                'status' => strtolower($order['status']),
                'progress' => $order['status'] == 'Delivered' ? 100 : ($order['status'] == 'Shipped' ? 50 : 10)
            ]
        ];
    }
    $orderStmt->close();

    $orderCount = count($orders); // total orders
}

if ($userId) {
    $returnStmt = $conn->prepare("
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
    if ($returnStmt) {
        $returnStmt->bind_param("i", $userId);
        $returnStmt->execute();
        $returnResult = $returnStmt->get_result();
        while ($row = $returnResult->fetch_assoc()) {
            $returnCount++;
            $returns[] = [
                'order_id' => $row['order_id'],
                'status' => $row['status'],
                'reason' => $row['reason'],
                'request_date' => $row['request_date'],
                'response_date' => $row['response_date'],
                'updated_at' => $row['updated_at'],
            ];
        }
        $returnStmt->close();
    }
}

// Total addresses
$addressCount = 0;
if($userId){
    $stmt = $conn->prepare("SELECT COUNT(*) FROM addresses WHERE user_id=?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->bind_result($addressCount);
    $stmt->fetch();
    $stmt->close();
}

$conn->close();
$statusCounts['All'] = $orderCount;
$statusCounts['Returns'] = $returnCount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders - AquaTerra</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css" />
<link rel="stylesheet" href="profile.css?v=<?= time() ?>">
</head>
<body>

<div class="top-nav">
    <button class="back-btn" onclick="history.back()">
        <i class="fa fa-arrow-left"></i> Back to Shop
    </button>
</div>

<br></br>
<main class="container">
    <div class="profile-header">
        <div class="profile-avatar">
            <?= strtoupper(substr($customer['first_name'] ?: 'U', 0, 1) . substr($customer['last_name'] ?: 'S', 0, 1)) ?>
        </div>
        <div class="profile-info">
            <h2><?= htmlspecialchars(($customer['first_name'] ?: 'User') . ' ' . ($customer['last_name'] ?: 'Account')) ?></h2>
            <div class="info-grid">
                <div class="info-item">
                    <i class="fa fa-envelope"></i>
                    <span><?= htmlspecialchars($customer['email']) ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-phone"></i>
                    <span><?= htmlspecialchars($customer['phone'] ?? 'No phone added') ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-map-marker-alt"></i>
                    <span><?= htmlspecialchars(($customer['city'] ?? 'City') . ', ' . ($customer['province'] ?? 'Province')) ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-birthday-cake"></i>
                    <span><?= $customer['birthday'] ? date('F j, Y', strtotime($customer['birthday'])) : 'No birthday set' ?></span>
                </div>
            </div>
        </div>
        <div class="profile-stats">
            <div class="stat-item">
                <span class="stat-value"><?= count($orders) ?></span>
                <span class="stat-label">Total Orders</span>
            </div>
            <div class="stat-item">
                <span class="stat-value"><?= $addressCount ?></span>
                <span class="stat-label">Addresses</span>
            </div>
        </div>
    </div>

    <div class="profile-dashboard">
        <aside class="profile-nav">
            <h3>MY ACCOUNT</h3>
            <div class="profile-nav-links">
                <a href="profile.php" class="tab-link active"><i class="fa fa-box-open"></i> Orders</a>
                <a href="order_history.php" class="tab-link"><i class="fa fa-history"></i> Order History</a>
                <a href="personal.php" class="tab-link"><i class="fa fa-user"></i> Personal data</a>
                <a href="password.php" class="tab-link"><i class="fa fa-lock"></i> Change password</a>
                <a href="address.php" class="tab-link"><i class="fa fa-home"></i> Addresses</a>
            </div>
            <div class="profile-logout">
                <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Sign out</a>
            </div>
        </aside>

        <section class="profile-content">
            <h3 class="title">My Orders</h3>

<div class="order-filters">
    <button class="filter-btn active" data-status="All">
        <span class="label">All</span>
        <span class="count"><?= $statusCounts['All'] ?? 0 ?></span>
    </button>
    <button class="filter-btn" data-status="Pending">
        <span class="label">Pending</span>
        <span class="count"><?= $statusCounts['Pending'] ?? 0 ?></span>
    </button>
    <button class="filter-btn" data-status="Processing">
        <span class="label">Processing</span>
        <span class="count"><?= $statusCounts['Processing'] ?? 0 ?></span>
    </button>
    <button class="filter-btn" data-status="Shipped">
        <span class="label">Shipped</span>
        <span class="count"><?= $statusCounts['Shipped'] ?? 0 ?></span>
    </button>
    <button class="filter-btn" data-status="Delivered">
        <span class="label">Delivered</span>
        <span class="count"><?= $statusCounts['Delivered'] ?? 0 ?></span>
    </button>
    <button class="filter-btn" data-status="Cancelled">
        <span class="label">Cancelled</span>
        <span class="count"><?= $statusCounts['Cancelled'] ?? 0 ?></span>
    </button>
    <button class="filter-btn" data-status="Returns">
        <span class="label">Returns</span>
        <span class="count"><?= $returnCount ?></span>
    </button>
</div>

            <?php if(!empty($orders)): ?>
            <div class="orders-list-container" id="ordersListContainer">
                <?php foreach($orders as $order): ?>
                <div class="order-card" data-status="<?= strtolower($order['status']) ?>" id="order-row-<?= $order['id'] ?>">
                    <div class="order-header">
                        <div class="order-header-left">
                            <div class="order-id">Order #<?= $order['id'] ?></div>
                            <div class="order-date">
                                <div class="order-date-item">
                                    <i class="fa fa-calendar"></i> Placed on <?= $order['date'] ?>
                                </div>
                                <?php if(isset($order['delivery_date'])): ?>
                                    <div class="order-date-item">
                                        <i class="fa fa-check-circle"></i> Delivered on <?= $order['delivery_date'] ?>
                                    </div>
                                <?php elseif(isset($order['estimated_delivery'])): ?>
                                    <div class="order-date-item">
                                        <i class="fa fa-clock"></i> Est. Delivery: <?= $order['estimated_delivery'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="order-status <?= $order['status_class'] ?>">
                            <?= $order['status'] ?>
                        </div>
                    </div>

                    <div class="order-items">
                        <?php foreach($order['items'] as $index => $item): ?>
                        <div class="order-item">
                            <img src="<?= $item['image'] ?>" alt="<?= $item['name'] ?>" class="item-image">
                            <div class="item-details">
                                <h4><?= $item['name'] ?></h4>
                                <div class="item-meta">
                                    <div class="item-qty">
                                        <i class="fa fa-box"></i> Qty: <?= $item['qty'] ?>
                                    </div>
                                    <div>
                                        <i class="fa fa-tag"></i> ₱<?= number_format($item['price'], 2) ?> each
                                    </div>
                                </div>
                            </div>
                            <div class="item-price-section">
                                <span class="item-price">₱<?= number_format($item['price'] * $item['qty'], 2) ?></span>
                                <?php if($order['status'] == 'Delivered'): ?>
                                <button class="btn-review" 
                                        data-order-id="<?= $order['id'] ?>" 
                                        data-item-index="<?= $index ?>" 
                                        data-item-name="<?= htmlspecialchars($item['name']) ?>">
                                    <i class="fa fa-star"></i> Review
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="order-summary">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span>₱<?= number_format($order['subtotal'], 2) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping Fee:</span>
                            <span>₱<?= number_format($order['shipping'], 2) ?></span>
                        </div>
                        <div class="summary-row total">
                            <span>Order Total:</span>
                            <span>₱<?= number_format($order['total'], 2) ?></span>
                        </div>
                    </div>

                    <div class="order-actions">
    <?php if($order['status'] == 'Pending'): ?>
        <button class="btn-action btn-cancel" data-order-id="<?= $order['id'] ?>">
            <i class="fa fa-times-circle"></i> Cancel Order
        </button>
    <?php elseif($order['status'] == 'Processing'): ?>
        <button class="btn-action btn-contact" data-order-id="<?= $order['id'] ?>">
            <i class="fa fa-phone"></i> Contact Support
        </button>
    <?php elseif($order['status'] == 'Shipped'): ?>
        <button class="btn-action btn-track" data-order-id="<?= $order['id'] ?>" data-order='<?= json_encode($order) ?>'>
            <i class="fa fa-map-marker-alt"></i> Track Order
        </button>
    <?php elseif($order['status'] == 'Delivered'): ?>
        <button class="btn-action btn-return-refund" data-order-id="<?= $order['id'] ?>">
            <i class="fa fa-undo"></i> Return/Refund
        </button>
    <?php elseif($order['status'] == 'Cancelled'): ?>
        <button class="btn-action btn-info" disabled>
            <i class="fa fa-ban"></i> Order Cancelled
        </button>
    <?php endif; ?>

    <button class="btn-action btn-view-order" data-order-id="<?= $order['id'] ?>">
        <i class="fa fa-receipt"></i> View Receipt
    </button>
</div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="orders-empty filter-empty" id="filteredEmpty" style="display:none;">
                <i class="fa fa-filter"></i>
                <h4 class="empty-title">No orders found</h4>
                <p class="empty-body">Orders matching this filter will appear here.</p>
            </div>
            <?php else: ?>
            <div class="orders-empty" id="ordersEmptyState">
                <i class="fa fa-shopping-bag"></i>
                <h4>No orders yet</h4>
                <p>Start shopping to see your orders here!</p>
            </div>
            <?php endif; ?>

            <div class="returns-section" id="returnsSection" style="display:none;">
                <div class="returns-header">
                    <div>
                        <h3>Returns & Refunds</h3>
                        <p>Track the status of your return and refund requests in real time.</p>
                    </div>
                    <span class="returns-icon">
                        <i class="fa fa-undo"></i>
                    </span>
                </div>
                <div id="returnsTimelineList" class="returns-timeline">
                </div>
                <div class="return-empty" id="returnsEmptyState" style="display:none;">
                    <i class="fa fa-undo"></i>
                    <h4 class="empty-title">No returns yet</h4>
                    <p class="empty-body">When you submit a return or refund request, its progress will appear here.</p>
                </div>
            </div>
        </section>
    </div>
</main>

<div id="orderModal">
    <div id="orderModalContent">
        <button class="modal-close" id="closeModal"><i class="fa fa-times"></i></button>
        <h3 class="modal-title" id="modalTitle"></h3>
        <p id="modalShipping" style="color: #64748b; margin-bottom: 25px;"></p>
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="border-bottom: 2px solid var(--muted);">
                    <th style="text-align:left; padding:12px 0; color: var(--blue);">Item</th>
                    <th style="text-align:center; color: var(--blue);">Qty</th>
                    <th style="text-align:right; color: var(--blue);">Price</th>
                    <th style="text-align:right; color: var(--blue);">Subtotal</th>
                </tr>
            </thead>
            <tbody id="modalItems"></tbody>
            <tfoot>
                <tr style="border-top: 2px solid var(--blue); font-weight: bold;">
                    <td colspan="3" style="text-align:right; padding-top:15px; color: var(--blue);">Total</td>
                    <td id="modalTotal" style="text-align:right; padding-top:15px; color: var(--blue); font-size: 1.2rem;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div id="reviewModal">
    <div>
        <button class="modal-close closeModal"><i class="fa fa-times"></i></button>
        <h3 class="modal-title" id="modalProductName"></h3>
        <div class="rating-section" style="margin-bottom:25px;">
            <p style="font-weight: 600; margin-bottom: 12px; color: var(--blue);">Your Rating:</p>
            <div id="starContainer">
                <span class="star" data-value="1">★</span>
                <span class="star" data-value="2">★</span>
                <span class="star" data-value="3">★</span>
                <span class="star" data-value="4">★</span>
                <span class="star" data-value="5">★</span>
            </div>
        </div>
        <label for="reviewText" style="font-weight: 600; color: var(--blue); display: block; margin-bottom: 10px;">Your Feedback:</label>
        <textarea id="reviewText" placeholder="Share your experience with this product..." style="width:100%; padding:14px; border:2px solid var(--muted); border-radius:12px; margin-bottom:20px; min-height:130px; font-family: inherit; resize: vertical;"></textarea>
        <button class="submit-review btn-save" style="width:100%;">
            <i class="fa fa-paper-plane"></i> Submit Review
        </button>
    </div>
</div>

<div id="trackingModal">
    <div id="trackingModalContent">
        <button class="modal-close" id="closeTrackingModal"><i class="fa fa-times"></i></button>
        <h3 class="modal-title" id="trackingModalTitle">Track Order</h3>
        
        <div class="tracking-progress">
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill" style="width: 0%"></div>
            </div>
            <div class="tracking-steps" id="trackingSteps">
    <div class="tracking-step" data-status="pending">
        <i class="fa fa-clock"></i>
        <div>Pending</div>
    </div>
    <div class="tracking-step" data-status="processing">
        <i class="fa fa-cog"></i>
        <div>Processing</div>
    </div>
    <div class="tracking-step" data-status="shipped">
        <i class="fa fa-truck"></i>
        <div>Shipped</div>
    </div>
    <div class="tracking-step" data-status="delivered">
        <i class="fa fa-check-circle"></i>
        <div>Delivered</div>
    </div>
</div>
        </div>

        <div id="map"></div>
        
        <div style="margin-top: 20px; padding: 20px; background: var(--muted); border-radius: 12px;">
            <p style="margin-bottom: 10px;"><strong>Order ID:</strong> <span id="trackingOrderId"></span></p>
            <p style="margin-bottom: 10px;"><strong>Status:</strong> <span id="trackingStatus"></span></p>
            <p><strong>Delivery Address:</strong> <span id="trackingAddress"></span></p>
        </div>
    </div>
</div>

<div id="returnRefundModal">
    <div id="returnRefundModalContent">
        <button class="modal-close" id="closeReturnModal"><i class="fa fa-times"></i></button>
        <h3 class="modal-title">Request Return/Refund</h3>
        <p style="color: var(--text-muted); margin-bottom: 20px;">
            Please provide a detailed reason for requesting a return or refund for Order #<span id="returnOrderIdDisplay"></span>.
        </p>

        <label for="returnReasonText" style="font-weight: 600; color: var(--blue); display: block; margin-bottom: 10px;">Reason for Request:</label>
        <textarea id="returnReasonText" placeholder="e.g., Item was damaged, wrong size/color shipped, or dissatisfaction with product." style="width:100%; padding:14px; border:2px solid var(--muted); border-radius:12px; margin-bottom:20px; min-height:150px; font-family: inherit; resize: vertical;"></textarea>
        
        <button class="submit-return-request btn-save" style="width:100%;">
            <i class="fa fa-paper-plane"></i> Submit Request
        </button>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
<script>
let orders = <?= json_encode($orders) ?>;
let returnRequests = <?= json_encode($returns) ?>;
let statusCounts = <?= json_encode($statusCounts) ?>;

const returnRefundModal = document.getElementById('returnRefundModal');
const closeReturnModal = document.getElementById('closeReturnModal');
const returnReasonTextarea = document.getElementById('returnReasonText');
const submitReturnBtn = document.querySelector('.submit-return-request');
const orderModal = document.getElementById('orderModal');
const modalTitle = document.getElementById('modalTitle');
const modalShipping = document.getElementById('modalShipping');
const modalItems = document.getElementById('modalItems');
const modalTotal = document.getElementById('modalTotal');
const closeModal = document.getElementById('closeModal');
const trackingModal = document.getElementById('trackingModal');
const closeTrackingModal = document.getElementById('closeTrackingModal');
const reviewModal = document.getElementById('reviewModal');
const starContainer = document.getElementById('starContainer');
const submitReviewBtn = document.querySelector('.submit-review');
let currentReturnOrderId = null;
let currentReviewOrderId = null;
let currentReviewItemIndex = null;
let map = null;

orders = Array.isArray(orders) ? orders : [];
returnRequests = Array.isArray(returnRequests) ? returnRequests : [];
if (!statusCounts || typeof statusCounts !== 'object') {
    statusCounts = {};
}
['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled', 'All', 'Returns'].forEach(key => {
    if (typeof statusCounts[key] !== 'number') {
        statusCounts[key] = key === 'All' ? orders.length : 0;
    }
});
statusCounts['Returns'] = returnRequests.length;

const filterButtons = Array.from(document.querySelectorAll('.filter-btn'));
const orderCards = Array.from(document.querySelectorAll('.order-card'));
const filteredEmptyState = document.getElementById('filteredEmpty');
const ordersListContainer = document.getElementById('ordersListContainer');
const ordersEmptyState = document.getElementById('ordersEmptyState');
const returnsSection = document.getElementById('returnsSection');
const returnsTimelineList = document.getElementById('returnsTimelineList');
const returnsEmptyState = document.getElementById('returnsEmptyState');

orders.forEach(order => {
    order.status = order.status || 'Pending';
    order.status_class = order.status_class || statusClass(order.status);
    order.status_key = (order.status || '').toLowerCase();
    updateOrderTracking(order);
});

orderCards.forEach(card => {
    card.dataset.status = (card.dataset.status || '').toLowerCase();
});

function normalizeStatusKey(status) {
    if (!status) return '';
    const lower = String(status).toLowerCase();
    if (lower === 'all') return 'All';
    return lower.charAt(0).toUpperCase() + lower.slice(1);
}

function updateFilterButtonCounts() {
    filterButtons.forEach(btn => {
        const countSpan = btn.querySelector('.count');
        if (!countSpan) return;
        const key = normalizeStatusKey(btn.dataset.status);
        const value = statusCounts[key] ?? 0;
        countSpan.textContent = value;
    });
}

function filterOrdersByStatus(status) {
    const normalized = (status || 'All').toLowerCase();

    if (normalized === 'returns') {
        if (ordersListContainer) ordersListContainer.style.display = 'none';
        if (ordersEmptyState) ordersEmptyState.style.display = 'none';
        if (filteredEmptyState) filteredEmptyState.style.display = 'none';
        if (returnsSection) returnsSection.style.display = '';
        renderReturnsTimeline(returnRequests);
        return;
    }

    if (returnsSection) returnsSection.style.display = 'none';

    let visibleCount = 0;
    orderCards.forEach(card => {
        const cardStatus = (card.dataset.status || '').toLowerCase();
        const show = normalized === 'all' || cardStatus === normalized;
        card.style.display = show ? '' : 'none';
        if (show) visibleCount++;
    });

    if (ordersListContainer) {
        ordersListContainer.style.display = visibleCount > 0 ? '' : 'none';
    }
    if (ordersEmptyState) {
        ordersEmptyState.style.display = visibleCount > 0 ? 'none' : '';
    }

    if (filteredEmptyState) {
        if (visibleCount === 0) {
            const titleEl = filteredEmptyState.querySelector('.empty-title');
            const bodyEl = filteredEmptyState.querySelector('.empty-body');
            const friendlyStatus = normalized === 'all' ? 'orders' : `${status.toLowerCase()} orders`;
            if (titleEl) titleEl.textContent = `No ${friendlyStatus}`;
            if (bodyEl) {
                bodyEl.textContent = normalized === 'all'
                    ? 'Orders will appear here once you place them.'
                    : `You currently have no orders marked as "${status}".`;
            }
            filteredEmptyState.style.display = 'flex';
        } else {
            filteredEmptyState.style.display = 'none';
        }
    }
}

function getActiveFilterValue() {
    const activeBtn = document.querySelector('.filter-btn.active');
    return activeBtn ? activeBtn.dataset.status : 'All';
}

function adjustStatusCounts(prevStatus, nextStatus) {
    const prevKey = normalizeStatusKey(prevStatus);
    const nextKey = normalizeStatusKey(nextStatus);
    if (prevKey && prevKey !== 'All' && statusCounts[prevKey] !== undefined && prevKey !== nextKey) {
        statusCounts[prevKey] = Math.max(0, (statusCounts[prevKey] || 0) - 1);
    }
    if (nextKey && nextKey !== 'All') {
        statusCounts[nextKey] = (statusCounts[nextKey] || 0) + (prevKey === nextKey ? 0 : 1);
    }
    statusCounts['All'] = orders.length;
    updateFilterButtonCounts();
}

function updateReturnsButtonCount() {
    statusCounts['Returns'] = returnRequests.length;
    updateFilterButtonCounts();
}

function statusClassForReturn(status) {
    switch (String(status || '').toLowerCase()) {
        case 'approved': return 'return-approved';
        case 'rejected':
        case 'cancelled': return 'return-rejected';
        case 'processing': return 'return-processing';
        default: return 'return-requested';
    }
}

function statusLabelForReturn(status) {
    switch (String(status || '').toLowerCase()) {
        case 'approved': return 'Approved';
        case 'rejected': return 'Rejected';
        case 'processing': return 'Processing';
        case 'cancelled': return 'Cancelled';
        default: return 'Requested';
    }
}

function iconForReturn(status) {
    switch (String(status || '').toLowerCase()) {
        case 'approved': return 'check_circle';
        case 'rejected':
        case 'cancelled': return 'block';
        case 'processing': return 'hourglass_top';
        default: return 'undo';
    }
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[s]));
}

function renderReturnsTimeline(returnsData) {
    if (!returnsTimelineList) return;

    const ordersMap = new Map(orders.map(o => [String(o.id), o]));
    const returnsArray = Array.isArray(returnsData) ? returnsData : [];

    if (!returnsArray.length) {
        returnsTimelineList.innerHTML = '';
        if (returnsEmptyState) {
            returnsEmptyState.style.display = 'grid';
        }
        return;
    }

    if (returnsEmptyState) {
        returnsEmptyState.style.display = 'none';
    }

    returnsTimelineList.innerHTML = returnsArray.map(ret => {
        const order = ordersMap.get(String(ret.order_id)) || {};
        const status = ret.status || 'Requested';
        const statusClass = statusClassForReturn(status);
        const statusLabel = statusLabelForReturn(status);
        const updated = ret.updated_at ? new Date(ret.updated_at) : null;
        const formattedDate = updated ? updated.toLocaleString() : 'Pending update';
        const reason = ret.reason ? escapeHtml(ret.reason) : 'No reason provided.';

        return `
            <article class="return-card ${statusClass}">
                <header class="return-card-header">
                    <span class="return-badge ${statusClass}">
                        <span class="material-icons-outlined">${iconForReturn(status)}</span>
                        ${statusLabel}
                    </span>
                    <span class="return-date"><i class="fa fa-clock"></i> ${formattedDate}</span>
                </header>
                <div class="return-body">
                    <div class="return-order">
                        <span class="label">Order</span>
                        <strong>#${ret.order_id}</strong>
                        <span class="order-status-tag ${order.status_class || ''}">${order.status || ''}</span>
                    </div>
                    <p class="return-reason">${reason}</p>
                </div>
            </article>`;
    }).join('');
}

filterButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        filterButtons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        filterOrdersByStatus(btn.dataset.status || 'All');
    });
});

const initialFilter = getActiveFilterValue();
filterOrdersByStatus(initialFilter);
updateFilterButtonCounts();
updateReturnsButtonCount();
renderReturnsTimeline(returnRequests);

function statusClass(status) {
    const lower = String(status || '').toLowerCase();
    if (lower === 'pending') return 'status-pending';
    if (lower === 'delivered') return 'status-delivered';
    if (lower === 'cancelled') return 'status-cancelled';
    return 'status-processing';
}

function computeProgress(status) {
    switch (String(status).toLowerCase()) {
        case 'pending': return 10;
        case 'processing': return 40;
        case 'shipped': return 70;
        case 'delivered': return 100;
        case 'cancelled': return 0;
        default: return 10;
    }
}

function findOrder(orderId) {
    return orders.find(o => o.id == orderId);
}

function updateOrderTracking(order) {
    if (!order.tracking) {
        order.tracking = { lat: 14.6, lng: 121.0 };
    }
    order.tracking.status = order.status.toLowerCase();
    order.tracking.progress = computeProgress(order.status);
}

function renderActionButtons(order) {
    let html = '';
    switch (order.status) {
        case 'Pending':
            html += `<button class="btn-action btn-cancel" data-order-id="${order.id}"><i class="fa fa-times-circle"></i> Cancel Order</button>`;
            break;
        case 'Processing':
            html += `<button class="btn-action btn-contact" data-order-id="${order.id}"><i class="fa fa-phone"></i> Contact Support</button>`;
            break;
        case 'Shipped':
            html += `<button class="btn-action btn-track" data-order-id="${order.id}"><i class="fa fa-map-marker-alt"></i> Track Order</button>`;
            break;
        case 'Delivered':
            if (order.returnRequested) {
                html += `<button class="btn-action btn-info" disabled><i class="fa fa-paper-plane"></i> Request Sent</button>`;
            } else {
                html += `<button class="btn-action btn-return-refund" data-order-id="${order.id}"><i class="fa fa-undo"></i> Return/Refund</button>`;
            }
            break;
        case 'Cancelled':
            html += `<button class="btn-action btn-info" disabled><i class="fa fa-ban"></i> Order Cancelled</button>`;
            break;
        default:
            break;
    }
    html += `<button class="btn-action btn-view-order" data-order-id="${order.id}"><i class="fa fa-receipt"></i> View Receipt</button>`;
    return html;
}

function updateOrderCard(order) {
    const card = document.getElementById('order-row-' + order.id);
    if (!card) return;

    const statusBadge = card.querySelector('.order-status');
    if (statusBadge) {
        statusBadge.textContent = order.status;
        statusBadge.className = 'order-status ' + order.status_class;
    }

    const actions = card.querySelector('.order-actions');
    if (actions) {
        actions.innerHTML = renderActionButtons(order);
    }

    const itemRows = card.querySelectorAll('.order-item');
    itemRows.forEach((itemRow, idx) => {
        const priceSection = itemRow.querySelector('.item-price-section');
        const existingReviewBtn = priceSection ? priceSection.querySelector('.btn-review') : null;
        const itemDetails = order.items ? order.items[idx] : null;
        if (order.status === 'Delivered') {
            if (!existingReviewBtn && priceSection && itemDetails) {
                const btn = document.createElement('button');
                btn.className = 'btn-review';
                btn.dataset.orderId = order.id;
                btn.dataset.itemIndex = idx;
                btn.dataset.itemName = itemDetails.name;
                btn.innerHTML = '<i class="fa fa-star"></i> Review';
                priceSection.appendChild(btn);
            }
        } else if (existingReviewBtn) {
            existingReviewBtn.remove();
        }
    });

    card.dataset.status = (order.status || '').toLowerCase();
    filterOrdersByStatus(getActiveFilterValue());
}

function applyOrderStatus(orderId, newStatus) {
    const order = findOrder(orderId);
    if (!order) return;
    const previousStatus = order.status;
    if (previousStatus === newStatus) {
        return;
    }
    order.status = newStatus;
    order.status_key = (newStatus || '').toLowerCase();
    order.status_class = statusClass(newStatus);
    updateOrderTracking(order);
    updateOrderCard(order);
    if (previousStatus !== newStatus) {
        adjustStatusCounts(previousStatus, newStatus);
    }
}

function handleCancel(orderId) {
    if (!confirm(`Are you sure you want to cancel Order #${orderId}? This action cannot be undone.`)) {
        return;
    }

    fetch('order_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'cancel', orderCode: orderId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            applyOrderStatus(orderId, 'Cancelled');
            alert(data.message || `✓ Order #${orderId} has been cancelled.`);
        } else {
            alert(data.message || '⚠ Unable to cancel this order right now.');
        }
    })
    .catch(err => {
        console.error('Cancel order error:', err);
        alert('⚠ Something went wrong while cancelling the order.');
    });
}

function refreshOrdersFromServer() {
    fetch('order_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'list' })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (Array.isArray(data.orders)) {
                data.orders.forEach(serverOrder => {
                    const localOrder = findOrder(serverOrder.id);
                    if (localOrder && localOrder.status !== serverOrder.status) {
                        applyOrderStatus(localOrder.id, serverOrder.status);
                    }
                });
            }
            if (Array.isArray(data.returns)) {
                returnRequests = data.returns;
                updateReturnsButtonCount();
                renderReturnsTimeline(returnRequests);
            }
        }
    })
    .catch(err => console.warn('Order refresh failed:', err));
}

function openReturnModal(orderId) {
    currentReturnOrderId = orderId;
    document.getElementById('returnOrderIdDisplay').textContent = orderId;
    returnReasonTextarea.value = '';
    returnRefundModal.classList.add('active');
}

const hideReturnModal = () => {
    returnRefundModal.classList.remove('active');
};

function openOrderModal(orderId) {
    const order = findOrder(orderId);
    if (!order) return;
    modalTitle.textContent = `Order #${order.id} - ${order.status}`;
    modalShipping.innerHTML = `<i class="fa fa-map-marker-alt"></i> <strong>Shipping Address:</strong> ${order.shipping_address}`;
    modalItems.innerHTML = '';
    let total = 0;
    (order.items || []).forEach(item => {
        const subtotal = item.qty * item.price;
        total += subtotal;
        modalItems.innerHTML += `<tr style="border-bottom: 1px solid var(--muted);">
            <td style="padding: 15px 0;">${item.name}</td>
            <td style="text-align:center; padding: 15px 0;">${item.qty}</td>
            <td style="text-align:right; padding: 15px 0;">₱${parseFloat(item.price).toFixed(2)}</td>
            <td style="text-align:right; font-weight: 600; padding: 15px 0;">₱${subtotal.toFixed(2)}</td>
        </tr>`;
    });
    modalTotal.textContent = `₱${total.toFixed(2)}`;
    orderModal.style.display = 'flex';
}

function closeOrderModal() {
    orderModal.style.display = 'none';
}

function openTrackingModal(order) {
    document.getElementById('trackingModalTitle').textContent = `Track Order #${order.id}`;
    document.getElementById('trackingOrderId').textContent = order.id;
    document.getElementById('trackingStatus').textContent = order.status;
    document.getElementById('trackingAddress').textContent = order.shipping_address;

    const progress = computeProgress(order.status);
    document.getElementById('progressFill').style.width = progress + '%';

    const steps = document.querySelectorAll('.tracking-step');
    steps.forEach(step => {
        step.classList.remove('active');
        const stepStatus = step.dataset.status;
        if (
            (order.status === 'Pending' && stepStatus === 'pending') ||
            (order.status === 'Processing' && (stepStatus === 'pending' || stepStatus === 'processing')) ||
            (order.status === 'Shipped' && (stepStatus === 'pending' || stepStatus === 'processing' || stepStatus === 'shipped')) ||
            (order.status === 'Delivered' && (stepStatus === 'pending' || stepStatus === 'processing' || stepStatus === 'shipped' || stepStatus === 'delivered'))
        ) {
            step.classList.add('active');
        }
    });

    trackingModal.style.display = 'flex';

    setTimeout(() => {
        if (map) map.remove();
        map = L.map('map').setView([order.tracking.lat, order.tracking.lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        L.marker([order.tracking.lat, order.tracking.lng])
            .addTo(map)
            .bindPopup(`<strong>Order #${order.id}</strong><br>${order.status}`)
            .openPopup();
    }, 100);
}

function closeTrackingModalHandler() {
    trackingModal.style.display = 'none';
}

function openReviewModal(orderId, itemIndex, itemName) {
    currentReviewOrderId = orderId;
    currentReviewItemIndex = itemIndex;
    document.getElementById('modalProductName').textContent = `Review: ${itemName}`;
    document.getElementById('reviewText').value = '';
    document.querySelectorAll('#starContainer .star').forEach(s => s.classList.remove('filled'));
    reviewModal.style.display = 'flex';
}

const closeReviewModal = () => {
    reviewModal.style.display = 'none';
};

document.addEventListener('click', event => {
    const cancelBtn = event.target.closest('.btn-cancel');
    if (cancelBtn) {
        event.preventDefault();
        handleCancel(cancelBtn.dataset.orderId);
        return;
    }

    const contactBtn = event.target.closest('.btn-contact');
    if (contactBtn) {
        event.preventDefault();
        alert('Need help with this order? Email us at support@aquaterra1.shop or call +63 900 000 0000.');
        return;
    }

    const returnBtn = event.target.closest('.btn-return-refund');
    if (returnBtn) {
        event.preventDefault();
        openReturnModal(returnBtn.dataset.orderId);
        return;
    }

    const viewBtn = event.target.closest('.btn-view-order');
    if (viewBtn) {
        event.preventDefault();
        openOrderModal(viewBtn.dataset.orderId);
        return;
    }

    const trackBtn = event.target.closest('.btn-track');
    if (trackBtn) {
        event.preventDefault();
        const order = findOrder(trackBtn.dataset.orderId);
        if (order) openTrackingModal(order);
        return;
    }

    const reviewBtn = event.target.closest('.btn-review');
    if (reviewBtn) {
        event.preventDefault();
        openReviewModal(reviewBtn.dataset.orderId, reviewBtn.dataset.itemIndex, reviewBtn.dataset.itemName);
    }
});

closeReturnModal.addEventListener('click', hideReturnModal);
window.addEventListener('click', e => { if (e.target === returnRefundModal) hideReturnModal(); });

submitReturnBtn.addEventListener('click', () => {
    const orderId = currentReturnOrderId;
    const reason = returnReasonTextarea.value.trim();
    if (!reason) {
        alert('⚠ Please provide a reason for the return/refund.');
        return;
    }
    if (!confirm(`Confirm submission for Order #${orderId}?`)) {
        return;
    }

    fetch('handle_return_request.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `orderId=${orderId}&reason=${encodeURIComponent(reason)}`
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message);
        if (data.success) {
            const order = findOrder(orderId);
            if (order) {
                order.returnRequested = true;
                updateOrderCard(order);
            }
            const requestPayload = data.returnRequest ? {
                order_id: data.returnRequest.order_id,
                status: data.returnRequest.status || 'Requested',
                reason: data.returnRequest.reason || reason,
                request_date: data.returnRequest.request_date || null,
                response_date: data.returnRequest.response_date || null,
                updated_at: data.returnRequest.updated_at || data.returnRequest.response_date || data.returnRequest.request_date || null
            } : (() => {
                const now = new Date();
                const iso = now.toISOString().slice(0, 19).replace('T', ' ');
                return {
                    order_id: orderId,
                    status: 'Requested',
                    reason,
                    request_date: iso,
                    response_date: null,
                    updated_at: iso
                };
            })();

            const uniqueFiltered = returnRequests.filter(r => String(r.order_id) !== String(requestPayload.order_id));
            returnRequests = [requestPayload, ...uniqueFiltered];
            updateReturnsButtonCount();
            renderReturnsTimeline(returnRequests);
            hideReturnModal();
        }
    })
    .catch(error => {
        console.error('Error submitting return request:', error);
        alert('An unexpected error occurred while processing your request.');
    });
});

closeModal.addEventListener('click', closeOrderModal);
window.addEventListener('click', e => { if (e.target === orderModal) closeOrderModal(); });

closeTrackingModal.addEventListener('click', closeTrackingModalHandler);
window.addEventListener('click', e => { if (e.target === trackingModal) closeTrackingModalHandler(); });

closeReviewModal();
document.querySelectorAll('.closeModal').forEach(btn => btn.addEventListener('click', closeReviewModal));
window.addEventListener('click', e => { if (e.target === reviewModal) closeReviewModal(); });

starContainer.addEventListener('click', e => {
    if (e.target.classList.contains('star')) {
        const rating = parseInt(e.target.dataset.value, 10);
        document.querySelectorAll('#starContainer .star').forEach(s => {
            s.classList.toggle('filled', parseInt(s.dataset.value, 10) <= rating);
        });
    }
});

submitReviewBtn.addEventListener('click', () => {
    const rating = document.querySelectorAll('#starContainer .star.filled').length;
    const feedback = document.getElementById('reviewText').value.trim();
    if (rating === 0 || feedback === '') {
        alert('⚠ Please provide both a rating and feedback.');
        return;
    }
    alert(`✓ Review Submitted Successfully!\n\nOrder: ${currentReviewOrderId}\nRating: ${rating} stars\nFeedback: ${feedback}`);
    closeReviewModal();
});

setInterval(refreshOrdersFromServer, 30000);
refreshOrdersFromServer();
</script>

</body>
</html>