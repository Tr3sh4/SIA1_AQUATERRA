<?php
// Ensure session is started for authentication context
session_start();

// Basic authentication check
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    http_response_code(401);
    die("Unauthorized access.");
}

// --- Database Connection ---
$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if ($conn->connect_error) {
    http_response_code(500);
    echo "<p style='color: var(--action-danger);'>Database connection failed.</p>";
    exit;
}

$orderId = $_GET['id'] ?? 0;
if (!$orderId) {
    echo "<p style='color: var(--action-danger);'>Invalid order ID.</p>";
    $conn->close();
    exit;
}

// === 1. Fetch main order info ===
$sqlOrder = "SELECT * FROM orders WHERE id = ?";
$stmt = $conn->prepare($sqlOrder);
$stmt->bind_param("i", $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo "<p style='color: var(--action-danger);'>Order not found.</p>";
    $conn->close();
    exit;
}

// === 2. Fetch order items ===
$sqlItems = "SELECT oi.*, p.name AS product_name, p.image AS product_image
             FROM order_items oi 
             JOIN products p ON oi.product_id = p.id 
             WHERE oi.order_id = ?";
$stmtItems = $conn->prepare($sqlItems);
$stmtItems->bind_param("i", $orderId); 
$stmtItems->execute();
$resultItems = $stmtItems->get_result();

// === 3. Define allowed status transitions ===
function getAllowedStatuses($current) {
    switch (strtolower($current)) {
        case 'pending': return ['Pending', 'Processing', 'Cancelled'];
        case 'processing': return ['Processing', 'Shipped', 'Delivered', 'Cancelled'];
        case 'shipped': return ['Shipped', 'Delivered'];
        case 'delivered': return ['Delivered'];
        case 'cancelled': return ['Cancelled'];
        default: return [$current];
    }
}

$allowedStatuses = getAllowedStatuses($order['status']);

// Helper function to create status badge HTML
function getStatusBadge($status) {
    $statusClass = strtolower($status);
    return "<span class='status-badge status-{$statusClass}'>{$status}</span>";
}

// Define order timeline based on status
function getOrderTimeline($currentStatus, $orderDate) {
    $timeline = [
        ['title' => 'Order Placed', 'status' => 'completed', 'date' => date('M d, Y \a\t H:i', strtotime($orderDate))],
        ['title' => 'Payment Confirmed', 'status' => 'completed', 'date' => date('M d, Y \a\t H:i', strtotime($orderDate . ' +5 minutes'))],
        ['title' => 'Processing Order', 'status' => 'pending', 'date' => 'Pending'],
        ['title' => 'Shipped', 'status' => 'pending', 'date' => 'Pending'],
        ['title' => 'Delivered', 'status' => 'pending', 'date' => 'Pending'],
    ];
    
    $statusLower = strtolower($currentStatus);
    
    if ($statusLower == 'processing' || $statusLower == 'shipped' || $statusLower == 'delivered') {
        $timeline[2]['status'] = 'completed';
        $timeline[2]['date'] = date('M d, Y \a\t H:i', strtotime($orderDate . ' +1 hour'));
    }
    
    if ($statusLower == 'shipped' || $statusLower == 'delivered') {
        $timeline[3]['status'] = 'completed';
        $timeline[3]['date'] = date('M d, Y \a\t H:i', strtotime($orderDate . ' +2 days'));
    }
    
    if ($statusLower == 'delivered') {
        $timeline[4]['status'] = 'completed';
        $timeline[4]['date'] = date('M d, Y \a\t H:i', strtotime($orderDate . ' +5 days'));
    }
    
    if ($statusLower == 'cancelled') {
        return [
            ['title' => 'Order Placed', 'status' => 'completed', 'date' => date('M d, Y \a\t H:i', strtotime($orderDate))],
            ['title' => 'Order Cancelled', 'status' => 'completed', 'date' => date('M d, Y \a\t H:i', strtotime($orderDate . ' +30 minutes'))],
        ];
    }
    
    return $timeline;
}

$timeline = getOrderTimeline($order['status'], $order['order_date']);
?>

<div class="order-details-wrapper">
    <!-- Order Information Grid -->
    <div class="order-info-grid">
        <div class="info-card">
            <div class="info-card-header">
                <div class="info-card-icon">
                    <span class="material-icons-outlined">shopping_bag</span>
                </div>
                <h4>Order Information</h4>
            </div>
            <div class="info-row">
                <span class="label">
                    <span class="material-icons-outlined">tag</span>
                    Order ID
                </span>
                <span class="value"><?= htmlspecialchars($order['order_code']) ?></span>
            </div>
            <div class="info-row">
                <span class="label">
                    <span class="material-icons-outlined">event</span>
                    Order Date
                </span>
                <span class="value"><?= date('M d, Y H:i', strtotime($order['order_date'])) ?></span>
            </div>
            <div class="info-row">
                <span class="label">
                    <span class="material-icons-outlined">payments</span>
                    Payment Method
                </span>
                <span class="value"><?= htmlspecialchars($order['payment_mode']) ?></span>
            </div>
            <?php if (!empty($order['payment_reference'])): ?>
            <div class="info-row">
                <span class="label">
                    <span class="material-icons-outlined">confirmation_number</span>
                    Payment Reference
                </span>
                <span class="value"><?= htmlspecialchars($order['payment_reference']) ?></span>
            </div>
            <?php endif; ?>
            <div class="info-row">
                <span class="label">
                    <span class="material-icons-outlined">info</span>
                    Status
                </span>
                <span class="value"><?= getStatusBadge($order['status']) ?></span>
            </div>
        </div>

        <div class="info-card">
            <div class="info-card-header">
                <div class="info-card-icon">
                    <span class="material-icons-outlined">person</span>
                </div>
                <h4>Customer Details</h4>
            </div>
            <div class="info-row">
                <span class="label">
                    <span class="material-icons-outlined">account_circle</span>
                    Full Name
                </span>
                <span class="value"><?= htmlspecialchars($order['full_name']) ?></span>
            </div>
            <div class="info-row">
                <span class="label">
                    <span class="material-icons-outlined">email</span>
                    Email
                </span>
                <span class="value"><?= htmlspecialchars($order['email'] ?? 'N/A') ?></span>
            </div>
            <div class="info-row">
                <span class="label">
                    <span class="material-icons-outlined">phone</span>
                    Phone
                </span>
                <span class="value"><?= htmlspecialchars($order['phone'] ?? 'N/A') ?></span>
            </div>
            <div class="info-row" style="flex-direction: column; align-items: flex-start;">
                <span class="label" style="margin-bottom: 8px;">
                    <span class="material-icons-outlined">location_on</span>
                    Shipping Address
                </span>
                <span class="value" style="text-align: left; font-size: 14px; line-height: 1.6;">
                    <?= nl2br(htmlspecialchars($order['address'])) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Order Items Section -->
    <div class="order-items-section">
        <h4>
            <span class="material-icons-outlined">inventory_2</span>
            Order Items (<?= $resultItems->num_rows ?> items)
        </h4>
        <div class="items-table-wrapper">
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                if ($resultItems->num_rows > 0) {
                    $resultItems->data_seek(0);
                    while ($item = $resultItems->fetch_assoc()): 
                        $subtotal = (float)$item['price'] * (int)$item['quantity'];
                        $imagePath = !empty($item['product_image']) ? htmlspecialchars($item['product_image']) : 'https://via.placeholder.com/50';
                ?>
                    <tr>
                        <td>
                            <div class="product-info">
                                <img src="<?= $imagePath ?>" alt="Product" class="product-image" onerror="this.src='https://via.placeholder.com/50'">
                                <div class="product-details">
                                    <div class="product-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                    <div class="product-variant">SKU: #<?= htmlspecialchars($item['product_id']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= (int)$item['quantity'] ?></td>
                        <td>₱<?= number_format($item['price'], 2) ?></td>
                        <td><strong>₱<?= number_format($subtotal, 2) ?></strong></td>
                    </tr>
                <?php 
                    endwhile; 
                } else {
                    echo '<tr><td colspan="4" style="text-align: center; padding: 40px; color: var(--text-secondary); background: transparent !important;">
                        <span class="material-icons-outlined" style="font-size: 48px; opacity: 0.3; display: block; margin-bottom: 12px;">inventory_2</span>
                        No products found for this order.
                    </td></tr>';
                }
                ?>
                </tbody>
            </table>
        </div>
        
        <!-- Order Summary -->
        <div style="margin-top: 24px; padding-top: 20px; border-top: 2px dashed var(--border-color);">
            <div class="info-row" style="padding: 8px 16px;">
                <span class="label" style="font-size: 14px;">Subtotal</span>
                <span class="value" style="font-size: 15px;">₱<?= number_format($order['subtotal'], 2) ?></span>
            </div>
            <div class="info-row" style="padding: 8px 16px;">
                <span class="label" style="font-size: 14px;">Shipping Fee</span>
                <span class="value" style="font-size: 15px;">₱<?= number_format($order['shipping_fee'], 2) ?></span>
            </div>
            <div class="info-row highlight" style="margin: 12px 0;">
                <span class="label" style="font-size: 16px;">
                    <span class="material-icons-outlined">paid</span>
                    Total Amount
                </span>
                <span class="value">₱<?= number_format($order['total'], 2) ?></span>
            </div>
        </div>
    </div>

    <!-- Order Timeline -->
    <div class="order-timeline">
        <h4>
            <span class="material-icons-outlined">timeline</span>
            Order Timeline
        </h4>
        <div class="timeline">
            <?php foreach ($timeline as $step): ?>
            <div class="timeline-item <?= $step['status'] ?>">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="timeline-title"><?= $step['title'] ?></div>
                    <div class="timeline-date"><?= $step['date'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Status Control -->
    <div class="status-control">
        <h4>
            <span class="material-icons-outlined">tune</span>
            Update Order Status
        </h4>
        <div class="status-control-content">
    <select class="status-select" id="orderStatusUpdate" data-order-id="<?= $orderId ?>">
        <?php foreach ($allowedStatuses as $status): ?>
            <option value="<?= $status ?>" <?= ($order['status'] === $status ? 'selected' : '') ?>>
                <?= $status ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button class="btn-update-status" onclick="updateOrderStatus(<?= $orderId ?>)">
        <span class="material-icons-outlined">check_circle</span>
        Update Status
    </button>
</div>
    </div>

    <!-- Action Buttons -->
    <div class="modal-actions">
        <button class="btn-modal-action btn-print-invoice" onclick="printInvoice(<?= $orderId ?>)">
            <span class="material-icons-outlined">print</span>
            Print Invoice
        </button>
        <button class="btn-modal-action btn-download-invoice" onclick="downloadInvoice(<?= $orderId ?>)">
            <span class="material-icons-outlined">download</span>
            Download PDF
        </button>
    </div>
</div>

<style>
/* Order Details Wrapper */
.order-details-wrapper {
    animation: fadeIn 0.4s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Order Info Grid */
.order-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-bottom: 32px;
}

@media (max-width: 900px) {
    .order-info-grid {
        grid-template-columns: 1fr;
    }
}

.info-card {
    background: var(--card-bg);
    padding: 28px;
    border-radius: 16px;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow-sm);
    transition: all 0.3s ease;
}

.info-card:hover {
    box-shadow: var(--shadow-md);
    border-color: var(--blue);
}

.info-card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 2px solid var(--border-color);
}

.info-card-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(59, 130, 246, 0.05));
    color: var(--blue);
}

.info-card-header h4 {
    font-size: 18px;
    font-weight: 600;
    margin: 0;
    color: var(--text-color);
}

.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px dashed var(--border-color);
}

.info-row:last-child {
    border-bottom: none;
}

.info-row .label {
    font-size: 13px;
    color: var(--text-secondary);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.info-row .label .material-icons-outlined {
    font-size: 16px;
    opacity: 0.7;
}

.info-row .value {
    font-size: 15px;
    font-weight: 600;
    color: var(--text-color);
    text-align: right;
}

.info-row.highlight {
    background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.05), transparent);
    padding: 16px 12px;
    margin: 8px -12px;
    border-radius: 8px;
    border: none;
}

.info-row.highlight .value {
    font-size: 24px;
    color: var(--action-success);
}

/* Order Items Section */
.order-items-section {
    background: var(--card-bg);
    padding: 28px;
    border-radius: 16px;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow-sm);
    margin-bottom: 24px;
}

.order-items-section h4 {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 20px 0;
    color: var(--text-color);
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 16px;
    border-bottom: 2px solid var(--border-color);
}

.items-table-wrapper {
    background: transparent;
    border-radius: 12px;
    overflow: hidden;
}

.items-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-top: 16px;
    background-color: transparent !important;
}

.items-table * {
    background-color: transparent !important;
}

.items-table thead tr {
    background-color: var(--input-bg) !important;
}

.items-table thead tr * {
    background-color: transparent !important;
}

.items-table th {
    padding: 14px 16px;
    text-align: left;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--border-color);
    background-color: var(--input-bg) !important;
}

.items-table tbody tr td {
    padding: 16px;
    font-size: 14px;
    color: var(--text-color);
    border-bottom: 1px solid var(--border-color);
}

.items-table tbody tr:last-child td {
    border-bottom: none;
}

.items-table tbody tr:hover {
    background-color: rgba(255, 255, 255, 0.02) !important;
}

.items-table tbody tr:hover * {
    background-color: transparent !important;
}

.items-table tbody tr:last-child td {
    border-bottom: none;
}

.product-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.product-image {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    object-fit: cover;
    border: 1px solid var(--border-color);
}

.product-details {
    flex: 1;
}

.product-name {
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 4px;
}

.product-variant {
    font-size: 12px;
    color: var(--text-secondary);
}

/* Order Timeline */
.order-timeline {
    background: var(--card-bg);
    padding: 28px;
    border-radius: 16px;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow-sm);
    margin-bottom: 24px;
}

.order-timeline h4 {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 24px 0;
    color: var(--text-color);
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 16px;
    border-bottom: 2px solid var(--border-color);
}

.timeline {
    position: relative;
    padding-left: 40px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 8px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: var(--border-color);
}

.timeline-item {
    position: relative;
    padding-bottom: 24px;
}

.timeline-item:last-child {
    padding-bottom: 0;
}

.timeline-dot {
    position: absolute;
    left: -36px;
    top: 4px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: var(--card-bg);
    border: 3px solid var(--blue);
    box-shadow: 0 0 0 4px var(--card-bg);
    z-index: 1;
}

.timeline-item.completed .timeline-dot {
    border-color: var(--action-success);
    background: var(--action-success);
}

.timeline-content {
    background: var(--input-bg);
    padding: 16px;
    border-radius: 12px;
    border: 1px solid var(--border-color);
    transition: all 0.2s ease;
}

.timeline-content:hover {
    border-color: var(--blue);
}

.timeline-title {
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 4px;
}

.timeline-date {
    font-size: 12px;
    color: var(--text-secondary);
}

/* Status Control */
.status-control {
    background: var(--card-bg);
    padding: 28px;
    border-radius: 16px;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow-sm);
    margin-bottom: 24px;
}

.status-control h4 {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 20px 0;
    color: var(--text-color);
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 16px;
    border-bottom: 2px solid var(--border-color);
}

.status-control-content {
    display: flex;
    gap: 16px;
    align-items: center;
}

@media (max-width: 640px) {
    .status-control-content {
        flex-direction: column;
    }
}

.status-select {
    flex: 1;
    padding: 14px 16px;
    border-radius: 10px;
    border: 1px solid var(--border-color);
    background: var(--input-bg);
    color: var(--text-color);
    font-size: 14px;
    font-family: inherit;
    cursor: pointer;
    transition: all 0.2s ease;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%238b8d98'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 20px;
    padding-right: 40px;
}

.status-select:focus {
    outline: none;
    border-color: var(--blue);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.btn-update-status {
    padding: 14px 32px;
    background: var(--blue);
    color: white;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

.btn-update-status:hover {
    background: var(--blue-hover);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
}

/* Modal Actions */
.modal-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    padding-top: 24px;
    border-top: 2px dashed var(--border-color);
}

@media (max-width: 640px) {
    .modal-actions {
        grid-template-columns: 1fr;
    }
}

.btn-modal-action {
    padding: 14px 24px;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-print-invoice {
    background: var(--action-success);
    color: white;
}

.btn-print-invoice:hover {
    background: #059669;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
}

.btn-download-invoice {
    background: var(--action-info);
    color: white;
}

.btn-download-invoice:hover {
    background: #0891b2;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(6, 182, 212, 0.4);
}
</style>

<?php
$stmtItems->close();
$conn->close();
?>