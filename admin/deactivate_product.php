<?php
session_start();

// 1. Basic Security Check
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// 2. Input Validation
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['action'])) {
    header("Location: products_admin.php?error=invalid_request");
    exit;
}

$product_id = $_GET['id'];
$action = strtolower($_GET['action']);
$new_status = ($action === 'deactivate') ? 0 : 1; // 0 for Deactivate, 1 for Activate
$message = ($new_status === 0) ? "deactivated" : "activated";

// 3. Database Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "store_db";

require_once __DIR__ . '/../config/db_connect.php';
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// 4. Update the Database using a Prepared Statement
$sql = "UPDATE products SET status = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $new_status, $product_id);

if ($stmt->execute()) {
    // Success: Redirect back to the product list
    header("Location: products_admin.php?success=product_{$message}");
} else {
    // Error: Redirect with an error message
    header("Location: products_admin.php?error=db_update_failed");
}

$stmt->close();
$conn->close();
exit;
?>