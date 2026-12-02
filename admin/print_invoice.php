<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// Check for valid numeric Order ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid Order ID specified.");
}

$order_id_db = $_GET['id'];

// Database connection
$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// --- Fetch main order details ---
$order_details = null;
$order_items = [];

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id_db);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $order_details = $result->fetch_assoc();
} else {
    die("Order not found.");
}
$stmt->close();

// --- Fetch order items ---
$stmt = $conn->prepare("
    SELECT oi.*, p.name AS product_name 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id_db);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $order_items[] = $row;
}
$stmt->close();
$conn->close();

header('Content-Type: text/html; charset=utf-8');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice - Order #<?php echo htmlspecialchars($order_details['order_code']); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --primary: #1A237E;       /* Deep indigo */
    --accent: #0D47A1;        /* Blue accent */
    --text-dark: #212121;
    --text-light: #616161;
    --border: #e0e0e0;
    --bg-light: #f9fafb;
}
body {
    font-family: 'Inter', sans-serif;
    color: var(--text-dark);
    background-color: var(--bg-light);
    margin: 0;
    padding: 30px;
}
.invoice-wrapper {
    max-width: 900px;
    margin: 0 auto;
    background: #fff;
    border: 1px solid var(--border);
    box-shadow: 0 5px 25px rgba(0,0,0,0.05);
    border-radius: 10px;
    padding: 40px 50px;
}

/* Header */
.header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 3px solid var(--accent);
    padding-bottom: 15px;
}
.header .brand {
    display: flex;
    flex-direction: column;
}
.brand h2 {
    color: var(--primary);
    font-weight: 700;
    margin: 0;
    font-size: 1.8em;
}
.brand p {
    color: var(--text-light);
    font-size: 0.9em;
    margin: 2px 0;
}
.invoice-meta {
    text-align: right;
}
.invoice-meta h1 {
    color: var(--accent);
    font-size: 2.2em;
    margin: 0 0 5px 0;
}
.invoice-meta p {
    margin: 2px 0;
    font-size: 0.9em;
}

/* Address Section */
.info-section {
    display: flex;
    justify-content: space-between;
    margin-top: 30px;
    gap: 25px;
}
.info-box {
    width: 50%;
}
.info-box h3 {
    color: var(--accent);
    font-size: 1em;
    border-bottom: 1px solid var(--border);
    padding-bottom: 5px;
    margin-bottom: 10px;
}
.info-box p {
    margin: 4px 0;
    font-size: 0.9em;
}

/* Table */
.items {
    margin-top: 40px;
}
.items h3 {
    font-size: 1.1em;
    margin-bottom: 10px;
    color: var(--text-dark);
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9em;
}
thead th {
    background-color: var(--bg-light);
    padding: 10px 12px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid var(--border);
}
tbody td {
    padding: 10px 12px;
    border-bottom: 1px solid var(--border);
}
tbody tr:nth-child(even) {
    background: #fafafa;
}
td:last-child, th:last-child {
    text-align: right;
}

/* Totals */
.totals {
    margin-top: 25px;
    width: 300px;
    float: right;
}
.totals .row {
    display: flex;
    justify-content: space-between;
    padding: 6px 0;
}
.totals .grand {
    border-top: 2px solid var(--accent);
    margin-top: 8px;
    padding-top: 10px;
    font-weight: 700;
    color: var(--accent);
    font-size: 1.2em;
}

/* Footer */
.footer {
    clear: both;
    text-align: center;
    margin-top: 60px;
    font-size: 0.85em;
    color: var(--text-light);
    border-top: 1px solid var(--border);
    padding-top: 15px;
}
.print-btn {
    display: block;
    margin: 40px auto 0;
    padding: 10px 25px;
    background-color: var(--accent);
    color: #fff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
}
.print-btn:hover {
    background-color: #1565C0;
}
@media print {
    body { background: #fff; padding: 0; }
    .invoice-wrapper { box-shadow: none; border: none; margin: 0; }
    .print-btn { display: none; }
}
</style>
</head>
<body onload="window.print()">
<div class="invoice-wrapper">
    <div class="header">
        <div class="brand">
            <h2>AquaTerra</h2>
            <p>Aquarium & Terrarium Supplies</p>
            <p>Email: aquaterra@gmail.com</p>
            <p>Phone: +63 912 345 6789</p>
        </div>
        <div class="invoice-meta">
            <h1>INVOICE</h1>
            <p><strong>Order Code:</strong> <?php echo htmlspecialchars($order_details['order_code']); ?></p>
            <p><strong>Invoice Date:</strong> <?php echo date("F j, Y", strtotime($order_details['order_date'])); ?></p>
            <p><strong>Order ID:</strong> #<?php echo htmlspecialchars($order_details['id']); ?></p>
        </div>
    </div>

    <div class="info-section">
        <div class="info-box">
            <h3>Billing Information</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($order_details['full_name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($order_details['email']); ?></p>
            <p><strong>Payment Mode:</strong> <?php echo htmlspecialchars($order_details['payment_mode']); ?></p>
        </div>
        <div class="info-box">
            <h3>Shipping Address</h3>
            <p><?php echo nl2br(htmlspecialchars($order_details['address'])); ?></p>
            <p><?php echo htmlspecialchars($order_details['city'] ?? ''); ?>, <?php echo htmlspecialchars($order_details['zip_code'] ?? ''); ?></p>
        </div>
    </div>

    <div class="items">
        <h3>Order Items</h3>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo (int)$item['quantity']; ?></td>
                    <td>₱<?php echo number_format($item['price'], 2); ?></td>
                    <td>₱<?php echo number_format($item['subtotal'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="totals">
        <div class="row"><span>Subtotal:</span><span>₱<?php echo number_format($order_details['subtotal'], 2); ?></span></div>
        <div class="row"><span>Shipping Fee:</span><span>₱<?php echo number_format($order_details['shipping_fee'], 2); ?></span></div>
        <div class="row"><span>Tax:</span><span>₱<?php echo number_format($order_details['tax'] ?? 0, 2); ?></span></div>
        <div class="row grand"><span>Total:</span><span>₱<?php echo number_format($order_details['total'], 2); ?></span></div>
    </div>

    <div class="footer">
        <p>Thank you for shopping with <strong>AquaTerra</strong>!</p>
        <p>This is a computer-generated invoice and does not require a signature.</p>
    </div>

    <button class="print-btn" onclick="window.print()">🖨 Print Invoice</button>
</div>
</body>
</html>
