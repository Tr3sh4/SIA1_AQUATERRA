<?php
session_start();
header('Content-Type: application/json'); // Tell the client we are returning JSON

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Redirect if not logged in (though AJAX calls usually handle this on the client side)
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    $response['message'] = "You are not logged in.";
    http_response_code(401); // Unauthorized
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Input validation and sanitization
    $productId = filter_input(INPUT_POST, 'inventoryProductId', FILTER_VALIDATE_INT);
    $newStock = filter_input(INPUT_POST, 'inventoryProductStock', FILTER_VALIDATE_INT);

    if ($productId === false || $productId === null || $newStock === false || $newStock === null || $newStock < 0) {
        $response['message'] = "Invalid product ID or stock level provided.";
        echo json_encode($response);
        exit;
    }

    // 2. Database connection
    $requirePath = __DIR__ . '/../config/db_connect.php';
    if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
    if ($conn->connect_error) {
        $response['message'] = "Database connection failed.";
        error_log("DB Connection failed: " . $conn->connect_error);
        echo json_encode($response);
        exit;
    }

    // 3. Prepare and execute the update statement
    $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
    $stmt->bind_param("ii", $newStock, $productId);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $response['success'] = true;
            $response['message'] = "Stock updated successfully!";
            // IMPORTANT: Set session variable for immediate table update (optional, but clean)
            $_SESSION['updated_product_id'] = $productId; 
        } else {
            $response['message'] = "Product not found or stock level was not changed.";
        }
    } else {
        $response['message'] = "Failed to update stock: " . $stmt->error;
        error_log("Update failed for ID $productId: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();
    
    // 4. Send the JSON response
    echo json_encode($response);
    exit;
}
?>