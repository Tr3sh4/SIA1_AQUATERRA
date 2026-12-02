<?php
session_start();

if (empty($_SESSION['loggedIn']) || strcasecmp($_SESSION['role'] ?? '', 'admin') !== 0) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: reviews.php');
    exit;
}

$reviewId = isset($_POST['review_id']) ? (int) $_POST['review_id'] : 0;
$action = $_POST['action'] ?? '';
$redirect = !empty($_POST['redirect']) ? $_POST['redirect'] : 'reviews.php';

$statusMap = [
    'approved' => 'approved',
    'blocked' => 'blocked',
    'pending' => 'pending',
];

if ($reviewId <= 0 || !isset($statusMap[$action])) {
    header("Location: {$redirect}");
    exit;
}

require_once __DIR__ . '/../config/db_connect.php';

$stmt = $conn->prepare("UPDATE product_reviews SET status = ?, updated_at = NOW() WHERE id = ?");
if ($stmt) {
    $newStatus = $statusMap[$action];
    $stmt->bind_param('si', $newStatus, $reviewId);
    $stmt->execute();
    $stmt->close();
}

$conn->close();

header("Location: {$redirect}");
exit;

