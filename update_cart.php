<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if(!isset($_SESSION['userId'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$userId = $_SESSION['userId'];
require_once __DIR__ . '/config/db_connect.php';

if($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$productId = $input['product_id'] ?? 0;
$qty = $input['qty'] ?? 1;

$response = ['success' => false];

switch($action) {
    case 'add':
        // Add new item to cart or update if exists
        $stmt = $conn->prepare("SELECT quantity FROM carts WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $userId, $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0) {
            // Item exists, increment quantity
            $row = $result->fetch_assoc();
            $newQty = $row['quantity'] + 1;
            $stmt->close();
            
            $stmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("iii", $newQty, $userId, $productId);
            if($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Quantity updated'];
            }
        } else {
            // New item, insert with selected = 1
            $stmt->close();
            $stmt = $conn->prepare("INSERT INTO carts (user_id, product_id, quantity, selected) VALUES (?, ?, 1, 1)");
            $stmt->bind_param("ii", $userId, $productId);
            if($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Item added to cart'];
            }
        }
        $stmt->close();
        break;

    case 'update':
        // Update quantity
        $stmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $qty, $userId, $productId);
        if($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Quantity updated'];
        }
        $stmt->close();
        break;

    case 'remove':
        // Remove item from cart
        $stmt = $conn->prepare("DELETE FROM carts WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $userId, $productId);
        if($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Item removed'];
        }
        $stmt->close();
        break;

    case 'select':
        // Update selected status for single item
        $selected = $qty; // qty is used to pass selected status (0 or 1)
        $stmt = $conn->prepare("UPDATE carts SET selected = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $selected, $userId, $productId);
        if($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Selection updated'];
        }
        $stmt->close();
        break;

    case 'select_all':
        // Update selected status for all items
        $selected = $qty; // qty is used to pass selected status (0 or 1)
        $stmt = $conn->prepare("UPDATE carts SET selected = ? WHERE user_id = ?");
        $stmt->bind_param("ii", $selected, $userId);
        if($stmt->execute()) {
            $response = ['success' => true, 'message' => 'All items updated'];
        }
        $stmt->close();
        break;

    default:
        $response = ['success' => false, 'message' => 'Invalid action'];
}

$conn->close();
echo json_encode($response);
?>