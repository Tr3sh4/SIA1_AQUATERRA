<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

// Database connection
require_once __DIR__ . '/config/db_connect.php';
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

$userId = $_SESSION['userId']; // Assuming you store userId in session
$action = $_POST['action'] ?? '';

// Helper for success responses
function respond($success, $message, $extra = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

// 🔹 FETCH ADDRESSES
if ($action === 'fetch') {
    $stmt = $conn->prepare("SELECT id, label, address_line, city, province, is_default, latitude, longitude FROM addresses WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $addresses = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode($addresses);
    exit;
}

// 🔹 ADD NEW ADDRESS
if ($action === 'add') {
    $label = $_POST['addressName'] ?? '';
    $line = $_POST['addressLine'] ?? '';
    $city = $_POST['addressCity'] ?? '';
    $province = $_POST['addressProvince'] ?? '';
    $latitude = $_POST['addressLatitude'] ?? '';
    $longitude = $_POST['addressLongitude'] ?? '';
    $isDefault = isset($_POST['addressDefault']) ? 1 : 0;

    if ($label === '' || $line === '' || $city === '' || $province === '') {
        respond(false, 'All address fields are required.');
    }
    if ($latitude === '' || $longitude === '') {
        respond(false, 'Please drop a pin on the map to set your location.');
    }
    $latitude = (float)$latitude;
    $longitude = (float)$longitude;

    if ($isDefault) {
        // Unset other default addresses
        $conn->query("UPDATE addresses SET is_default = 0 WHERE user_id = $userId");
    }

    $stmt = $conn->prepare("INSERT INTO addresses (user_id, label, address_line, city, province, is_default, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssidd", $userId, $label, $line, $city, $province, $isDefault, $latitude, $longitude);

    if ($stmt->execute()) {
        respond(true, "✅ Address added successfully!");
    } else {
        respond(false, "Failed to add address.");
    }
}

// 🔹 UPDATE EXISTING ADDRESS
if ($action === 'update') {
    $id = $_POST['addressIdHidden'] ?? '';
    $label = $_POST['addressName'] ?? '';
    $line = $_POST['addressLine'] ?? '';
    $city = $_POST['addressCity'] ?? '';
    $province = $_POST['addressProvince'] ?? '';
    $latitude = $_POST['addressLatitude'] ?? '';
    $longitude = $_POST['addressLongitude'] ?? '';
    $isDefault = isset($_POST['addressDefault']) ? 1 : 0;

    if ($label === '' || $line === '' || $city === '' || $province === '') {
        respond(false, 'All address fields are required.');
    }
    if ($latitude === '' || $longitude === '') {
        respond(false, 'Please drop a pin on the map to set your location.');
    }
    $latitude = (float)$latitude;
    $longitude = (float)$longitude;

    if ($isDefault) {
        $conn->query("UPDATE addresses SET is_default = 0 WHERE user_id = $userId");
    }

    $stmt = $conn->prepare("UPDATE addresses SET label=?, address_line=?, city=?, province=?, is_default=?, latitude=?, longitude=? WHERE id=? AND user_id=?");
    $stmt->bind_param("ssssiddii", $label, $line, $city, $province, $isDefault, $latitude, $longitude, $id, $userId);

    if ($stmt->execute()) {
        respond(true, "✅ Address updated successfully!");
    } else {
        respond(false, "Failed to update address.");
    }
}

// 🔹 DELETE ADDRESS
if ($action === 'delete') {
    $id = $_POST['id'] ?? '';
    $stmt = $conn->prepare("DELETE FROM addresses WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $userId);

    if ($stmt->execute()) {
        respond(true, "🗑️ Address deleted successfully!");
    } else {
        respond(false, "Failed to delete address.");
    }
}

// 🔹 SET AS DEFAULT
if ($action === 'set_default') {
    $id = $_POST['id'] ?? '';

    // First unset previous default
    $conn->query("UPDATE addresses SET is_default = 0 WHERE user_id = $userId");

    $stmt = $conn->prepare("UPDATE addresses SET is_default = 1 WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $userId);

    if ($stmt->execute()) {
        respond(true, "🌟 Default address updated!");
    } else {
        respond(false, "Failed to set default address.");
    }
}

$conn->close();
?>
