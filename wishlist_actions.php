<?php
session_start();
if(!isset($_SESSION['loggedIn'])) {
    // For AJAX requests, send 401 and exit
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        http_response_code(401);
        exit;
    }
    // For regular requests, redirect
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['userId'];
$productId = $_POST['product_id'] ?? 0;

require_once __DIR__ . '/config/db_connect.php';
if($conn->connect_error) {
    http_response_code(500); // Internal Server Error
    die("DB Connection failed: ".$conn->connect_error);
}

// --- LOGIC FOR AJAX REMOVAL ---
if(isset($_POST['ajax_remove_wishlist'])){
    if(!$productId) {
        http_response_code(400); // Bad Request
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM wishlists WHERE user_id=? AND product_id=?");
    $stmt->bind_param("ii",$userId,$productId);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    // Success response for AJAX
    http_response_code(200); 
    exit;
}

// --- LOGIC FOR FORM SUBMISSIONS (Move to Cart / Original Remove) ---

// Remove from wishlist (Original form submit logic - keeps original behavior)
if(isset($_POST['remove_wishlist'])){
    if(!$productId) header("Location: wishlist.php"); // Fallback for invalid ID
    $stmt = $conn->prepare("DELETE FROM wishlists WHERE user_id=? AND product_id=?");
    $stmt->bind_param("ii",$userId,$productId);
    $stmt->execute();
}

// Move to cart
if(isset($_POST['move_to_cart'])){
    // Check if already in cart
    $stmt = $conn->prepare("SELECT id, quantity FROM carts WHERE user_id=? AND product_id=?");
    $stmt->bind_param("ii",$userId,$productId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close(); // Close previous statement

    if($res){
        $qty = $res['quantity'] + 1;
        // Corrected table name from 'cart' to 'carts'
        $upd = $conn->prepare("UPDATE carts SET quantity=? WHERE id=?");
        $upd->bind_param("ii",$qty,$res['id']);
        $upd->execute();
        $upd->close();
    } else {
        $ins = $conn->prepare("INSERT INTO carts(user_id,product_id,quantity) VALUES (?,?,1)");
        $ins->bind_param("ii",$userId,$productId);
        $ins->execute();
        $ins->close();
    }

    // Remove from wishlist
    $del = $conn->prepare("DELETE FROM wishlists WHERE user_id=? AND product_id=?");
    $del->bind_param("ii",$userId,$productId);
    $del->execute();
    $del->close();
}

$conn->close();
// Corrected redirect URL to 'wishlist.php' (singular)
header("Location: wishlist.php");
exit;
?>