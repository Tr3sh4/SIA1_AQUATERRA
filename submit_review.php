<?php
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['loggedIn']) || empty($_SESSION['userId'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to leave a review.'
    ]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request payload.']);
    exit;
}

$productId = isset($input['product_id']) ? (int) $input['product_id'] : 0;
$rating = isset($input['rating']) ? (int) $input['rating'] : 0;
$comment = trim($input['comment'] ?? '');

if ($productId <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Missing product information.']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5 stars.']);
    exit;
}

if (mb_strlen($comment) < 5) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please share a few words (minimum 5 characters).']);
    exit;
}

if (mb_strlen($comment) > 1000) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Reviews are limited to 1000 characters.']);
    exit;
}

$userId = (int) $_SESSION['userId'];

require_once __DIR__ . '/config/db_connect.php';

function ensure_reviews_schema(mysqli $conn): void
{
    $createSql = "
        CREATE TABLE IF NOT EXISTS product_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            rating TINYINT NOT NULL,
            comment TEXT NOT NULL,
            status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_product_user (product_id, user_id),
            INDEX idx_product (product_id),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    if (!$conn->query($createSql)) {
        error_log('product_reviews table creation failed: ' . $conn->error);
    }
    $statusCheck = $conn->query("SHOW COLUMNS FROM product_reviews LIKE 'status'");
    if ($statusCheck && $statusCheck->num_rows === 0) {
        if (!$conn->query("ALTER TABLE product_reviews ADD COLUMN status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'pending' AFTER comment")) {
            error_log('product_reviews alter add status failed: ' . $conn->error);
        }
    }
    if ($statusCheck) {
        $statusCheck->free();
    }
}

ensure_reviews_schema($conn);

$stmt = $conn->prepare("SELECT id FROM products WHERE id = ? AND status = 1 LIMIT 1");
$stmt->bind_param("i", $productId);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $stmt->close();
    $conn->close();
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Product not found or inactive.']);
    exit;
}
$stmt->close();

$stmt = $conn->prepare("
    INSERT INTO product_reviews (product_id, user_id, rating, comment, status, created_at, updated_at)
    VALUES (?, ?, ?, ?, 'pending', NOW(), NOW())
    ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), status = 'pending', updated_at = NOW()
");
$stmt->bind_param("iiis", $productId, $userId, $rating, $comment);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("
    SELECT id, rating, comment, status, created_at, updated_at
    FROM product_reviews
    WHERE product_id = ? AND user_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $productId, $userId);
$stmt->execute();
$userReview = $stmt->get_result()->fetch_assoc() ?: null;
$stmt->close();

if ($userReview) {
    $userReview['first_name'] = $_SESSION['first_name'] ?? '';
    $userReview['last_name'] = $_SESSION['last_name'] ?? '';
}

$stmt = $conn->prepare("
    SELECT pr.id, pr.rating, pr.comment, pr.status, pr.created_at, pr.updated_at,
           u.first_name, u.last_name
    FROM product_reviews pr
    JOIN users u ON pr.user_id = u.id
    WHERE pr.product_id = ? AND pr.user_id <> ? AND pr.status = 'approved'
    ORDER BY pr.created_at DESC
");
$stmt->bind_param("ii", $productId, $userId);
$stmt->execute();
$otherReviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();

$approvedCount = count($otherReviews) + ($userReview && ($userReview['status'] ?? 'pending') === 'approved' ? 1 : 0);

echo json_encode([
    'success' => true,
    'userReview' => $userReview,
    'otherReviews' => $otherReviews,
    'approvedCount' => $approvedCount
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

