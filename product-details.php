<?php
session_start();

// Redirect to login if not logged in
$userId = $_SESSION['userId'] ?? null;
if (!$userId) {
    header("Location: login.php");
    exit;
}

// --- Database connection ---
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/media.php';

// --- Fetch product details ---
$product = null;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $product = $result->fetch_assoc();
        $product['image_url'] = product_image_url($product['image'] ?? null);
    }
    $stmt->close();
}

// --- Fetch user's cart ---
$cartItems = [];
$subtotal = 0;
$stmt = $conn->prepare("
    SELECT c.product_id, c.quantity, c.selected, p.name, p.price, p.category, p.subcategory, p.image
    FROM carts c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $cartItems[] = $row;
}
$stmt->close();

$cartItems = normalize_cart_items($cartItems);
foreach ($cartItems as $row) {
    if($row['selected']) {
        $subtotal += $row['price'] * $row['qty'];
    }
}

// --- Fetch user's wishlist ---
$userWishlist = [];
$wishlistCount = 0;
$stmt = $conn->prepare("SELECT product_id FROM wishlists WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
if($res) {
    $userWishlist = array_column($res->fetch_all(MYSQLI_ASSOC), 'product_id');
    $wishlistCount = count($userWishlist);
}
$stmt->close();

$userReview = null;
$otherReviews = [];
$totalApprovedCount = 0;
$totalAllReviews = 0;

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

if ($product) {
    ensure_reviews_schema($conn);

    $stmt = $conn->prepare("
        SELECT id, rating, comment, status, created_at, updated_at
        FROM product_reviews
        WHERE product_id = ? AND user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $product_id, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows === 1) {
        $userReview = $result->fetch_assoc();
        $userReview['first_name'] = $_SESSION['first_name'] ?? '';
        $userReview['last_name'] = $_SESSION['last_name'] ?? '';
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT pr.id, pr.rating, pr.comment, pr.created_at, pr.updated_at,
               u.first_name, u.last_name
        FROM product_reviews pr
        JOIN users u ON pr.user_id = u.id
        WHERE pr.product_id = ? AND pr.user_id <> ? AND pr.status = 'approved'
        ORDER BY pr.created_at DESC
    ");
    $stmt->bind_param("ii", $product_id, $userId);
    $stmt->execute();
    $otherReviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $totalApprovedCount = count($otherReviews) + ($userReview && ($userReview['status'] ?? 'pending') === 'approved' ? 1 : 0);
    $totalAllReviews = count($otherReviews) + ($userReview ? 1 : 0);
}

$conn->close();

// --- Helper for money formatting ---
function money($value){ return '₱'.number_format($value,2); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Product Details - AquaTerra</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="product-details.css">
<style>
/* Sliding Cart */
.cart-panel{position:fixed; top:0; right:0; height:100%; width:min(420px, 92vw); background:#fff; border-left:1px solid #e6ecf5; box-shadow:-10px 0 30px rgba(0,0,0,.08); z-index:60; transform:translateX(110%); transition: transform .4s cubic-bezier(.22,.61,.36,1); display:flex; flex-direction:column}
.cart-panel.open{transform:translateX(0)}
.cart-head{padding:16px 18px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e6ecf5}
.cart-items{flex:1; overflow:auto; padding:12px}
.cart-item{display:grid; grid-template-columns:64px 1fr auto; gap:12px; padding:12px; border:1px solid #eef2f8; border-radius:14px; margin:10px 0}
.qty{display:flex; align-items:center; gap:8px}
.qty button{background:#f3f6fb; border:none; width:28px; height:28px; border-radius:8px; cursor:pointer; font-weight:700}
.cart-foot{padding:16px; border-top:1px solid #e6ecf5}

/* Wishlist Button */
.wishlist-btn {
    background: transparent;
    border: 1px solid #888;
    color: #888;
    cursor: pointer;
    font-size: 1rem;
    padding: 6px 10px;
    border-radius: 6px;
    transition: all 0.2s;
}
.wishlist-btn.active {
    color: #e74c3c;
    border-color: #e74c3c;
}
.product-detail-container {
    display: flex;
    flex-wrap: wrap;
    gap: 30px;
    margin-top: 20px;
}

.product-image-col {
    flex: 1 1 300px;
    min-width: 250px;
}

.product-image-col img {
    width: 100%;
    height: auto;
    border-radius: 12px;
    object-fit: cover;
}

.product-info-col {
    flex: 1 1 300px;
    min-width: 250px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.product-info-col h1 {
    font-size: 2rem;
    margin-bottom: 10px;
}

.product-info-col p {
    font-size: 1rem;
    line-height: 1.5;
    margin: 4px 0;
}

.purchase-box {
    margin-top: 15px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}

.purchase-box input[type="number"] {
    width: 60px;
    padding: 6px;
    border-radius: 6px;
    border: 1px solid #ccc;
}

.purchase-box button {
    padding: 8px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
}

@media screen and (max-width: 768px) {
    .product-detail-container {
        flex-direction: column;
        gap: 20px;
    }
}
.reveal { opacity: 1 !important; transform: none !important; }
.checkout-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #007bff;
}

.cart-item .delete-btn {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.2rem;
}

.select-all-container {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 0;
    border-bottom: 1px solid #e6ecf5;
    margin-bottom: 10px;
}
.reviews-section {
    margin-top: 50px;
    display: grid;
    gap: 24px;
}
.reviews-header {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.reviews-header h2 {
    margin: 0;
    font-size: 1.6rem;
}
.reviews-header .reviews-subtitle {
    margin: 4px 0 0;
    opacity: 0.7;
    font-size: 0.95rem;
}
.badge-soft {
    background: rgba(20, 110, 180, 0.1);
    color: #0b4a73;
    padding: 6px 12px;
    border-radius: 999px;
    font-weight: 600;
    font-size: 0.9rem;
}
.review-card,
.your-review-card {
    border: 1px solid #e6ecf5;
    border-radius: 14px;
    padding: 20px;
    background: #fff;
    box-shadow: 0 6px 18px rgba(10, 80, 120, 0.05);
}
.your-review-card h3 {
    margin-top: 0;
    margin-bottom: 8px;
}
.your-review-card .muted,
.review-card .muted {
    opacity: 0.75;
    font-size: 0.95rem;
}
.review-form-grid {
    display: grid;
    gap: 12px;
}
.review-form-grid textarea {
    width: 100%;
    border-radius: 10px;
    border: 1px solid #cfd8e3;
    padding: 10px 12px;
    font-family: inherit;
    resize: vertical;
    min-height: 120px;
}
.review-form-grid select {
    width: 160px;
    max-width: 100%;
    padding: 8px 10px;
    border-radius: 10px;
    border: 1px solid #cfd8e3;
}
.form-note {
    margin: 4px 0 0;
    font-size: 0.9rem;
    opacity: 0.7;
}
.form-message {
    margin: 6px 0 0;
    font-size: 0.95rem;
    min-height: 1.2em;
}
.form-message.error {
    color: #c43b32;
}
.form-message.success {
    color: #1f7a4d;
}
.reviews-list {
    display: grid;
    gap: 16px;
}
.review-card--own {
    border-color: #1d4ed8;
    background: rgba(29, 78, 216, 0.04);
}
.review-card header {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.review-card .author {
    font-weight: 600;
}
.review-status {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 600;
}
.review-status--approved {
    background: rgba(12, 128, 67, 0.12);
    color: #0f5c3b;
}
.review-status--pending {
    background: rgba(246, 181, 45, 0.15);
    color: #965900;
}
.review-status--blocked {
    background: rgba(203, 42, 42, 0.12);
    color: #8b1a1a;
}
.star-rating {
    color: #f1c40f;
    letter-spacing: 2px;
}
.review-date {
    font-size: 0.85rem;
    opacity: 0.6;
}
.review-comment {
    margin: 12px 0 0;
    white-space: pre-wrap;
    line-height: 1.5;
}
.review-empty {
    margin: 0;
    padding: 20px;
    border-radius: 12px;
    background: #f6fbff;
    border: 1px dashed #b6d8f6;
    color: #0b4a73;
    text-align: center;
}
@media (max-width: 640px) {
    .reviews-section {
        margin-top: 32px;
    }
}
</style>
</head>
<body>

<!-- Header & Nav -->
<header>
  <div class="container nav">
    <div class="brand">
      <div class="logo"><img src="logo.png" alt="Aquaterra Logo" /></div>
      <h1>AquaTerra</h1>
      <span class="chip">Aquarium & Terrarium Shop</span>
    </div>
    <nav class="nav-links">
      <a href="index.php">Home</a>
      <a href="products.php">Products</a>
      <a href="about.php">About</a>
      <a href="contact.php">Contact</a>
    </nav>
    <div class="actions">
      <a href="login.php" class="icon-btn" id="loginBtn" title="Login"
        <?php if(isset($_SESSION['loggedIn']) && $_SESSION['loggedIn'] === true) echo 'style="display:none;"'; ?>>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
          <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5Zm0 2c-4.418 0-8 2.239-8 5v1h16v-1c0-2.761-3.582-5-8-5Z" fill="currentColor"/>
        </svg>
      </a>
      <a href="profile.php" class="icon-btn" id="profileBtn" title="My Account"
        <?php if(!isset($_SESSION['loggedIn']) || $_SESSION['loggedIn'] !== true) echo 'style="display:none;"'; ?>>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </a>
      <a href="wishlist.php" class="icon-btn" id="wishlistBtn" title="Wishlist">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
          <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5
                   2 6 3.99 4 6.5 4
                   c1.74 0 3.41.81 4.5 2.09C12.09 4.81 13.76 4 15.5 4
                   18.01 4 20 6 20 8.5
                   c0 3.78-3.4 6.86-8.55 11.54L12 21.35Z" fill="currentColor"/>
        </svg>
        <span class="count" id="wishlistCount"><?= $wishlistCount ?></span>
      </a>
      <button class="icon-btn" id="openCart" title="Cart">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
          <path d="M7 4h-2l-1 2v2h2l3.6 7.59-1.35 2.44A1.992 1.992 0 0 0 9 21h10v-2H9.42a.25.25 0 0 1-.22-.37L10 16h7a2 2 0 0 0 1.82-1.18l3.58-8.05A1 1 0 0 0 21.5 5H6.21l-.94-2H1V1h4a1 1 0 0 1 .92.62L7 4Zm2 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 .001 3.999A2 2 0 0 0 19 21Z" fill="currentColor"/>
        </svg>
        <span class="count" id="cartCount"><?= count($cartItems) ?></span>
      </button>
      <button class="icon-btn mobile-menu" id="mobileMenu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none">
        <path d="M3 6h18v2H3V6Zm0 5h18v2H3v-2Zm0 5h18v2H3v-2Z" fill="currentColor"/>
      </svg></button>
    </div>
  </div>
</header>

<main class="container">
    <section>
        <button class="btn outline" onclick="window.location.href='products.php'">← Back to Products</button>
        
<?php if($product): ?>
    <?php 
        $imgPath = $product['image_url'] ?? product_image_url($product['image'] ?? null);
        $category = !empty($product['category']) ? htmlspecialchars($product['category']) : 'Uncategorized';
        $subcategory = !empty($product['subcategory']) ? htmlspecialchars($product['subcategory']) : 'N/A';
        $rating = isset($product['rating']) ? round($product['rating']) : 0;
        $description = !empty($product['description']) ? nl2br(htmlspecialchars($product['description'])) : 'No description available.';
        $price = isset($product['price']) ? number_format($product['price'], 2) : '0.00';
        $selectedRating = $userReview['rating'] ?? 5;
        $reviewComment = $userReview['comment'] ?? '';
        if ($userReview) {
            $statusLabel = ucfirst($userReview['status']);
            $lastUpdated = date('M j, Y', strtotime($userReview['updated_at'] ?? $userReview['created_at']));
            if ($userReview['status'] === 'approved') {
                $yourReviewStatusText = "Approved • Last updated {$lastUpdated}";
            } elseif ($userReview['status'] === 'pending') {
                $yourReviewStatusText = "Pending review by admin • Last updated {$lastUpdated}";
            } else {
                $yourReviewStatusText = "Blocked by admin • Last updated {$lastUpdated}";
            }
        } else {
            $yourReviewStatusText = 'You have not reviewed this product yet.';
        }
    ?>
    <div class="product-detail-container" style="display:flex; flex-wrap:wrap; gap:40px; margin-top:20px;">
        <div class="product-image-col" style="flex:1 1 300px; min-width:300px;">
            <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="width:100%; border-radius:12px; object-fit:cover;" onerror="this.src='placeholder.png'"/>
        </div>
        <div class="product-info-col" style="flex:1 1 300px; min-width:300px; display:flex; flex-direction:column; gap:12px;">
            <h1><?= htmlspecialchars($product['name']) ?></h1>
            
            <p><strong>Category:</strong> <span style="background:#f0f0f0; padding:3px 8px; border-radius:6px;"><?= $category ?></span></p>
            <p><strong>Subcategory:</strong> <span style="background:#f0f0f0; padding:3px 8px; border-radius:6px;"><?= $subcategory ?></span></p>
            <p><strong>Rating:</strong> <span style="color:#f1c40f;"><?= str_repeat('★', $rating) . str_repeat('☆', 5-$rating) ?></span></p>
            
            <p><strong>Description:</strong><br><?= $description ?></p>
            <p><strong>Price:</strong> <span style="font-size:1.2rem; font-weight:600;">₱<?= $price ?></span></p>

            <div class="purchase-box" style="margin-top:15px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                <label for="qty" style="font-weight:500;">Quantity:</label>
                <input type="number" id="qty" name="qty" value="1" min="1" style="width:60px; padding:6px; border-radius:6px; border:1px solid #ccc;"/>
                
                <button class="btn add-to-cart-btn" 
                        style="flex:1 1 120px; min-width:120px; text-align:center;"
                        data-product-id="<?= $product['id'] ?>" 
                        data-name="<?= htmlspecialchars($product['name']) ?>" 
                        data-price="<?= $product['price'] ?>"
                        data-img="<?= htmlspecialchars($imgPath) ?>"
                        data-category="<?= $category ?>"
                        data-subcategory="<?= $subcategory ?>">Add to Cart</button>
                
                <button class="btn wishlist-btn <?= in_array($product['id'], $userWishlist) ? 'active' : '' ?>" 
                        style="flex:1 1 120px; min-width:120px; text-align:center;" 
                        data-product-id="<?= $product['id'] ?>" 
                        data-name="<?= htmlspecialchars($product['name']) ?>">
                        <?= in_array($product['id'], $userWishlist) ? '♥ In Wishlist' : '♥ Add to Wishlist' ?>
                </button>
            </div>
        </div>
    </div>

    <section class="reviews-section" id="reviewsSection">
        <div class="reviews-header">
            <div>
                <h2>Customer Reviews</h2>
                <p class="reviews-subtitle">What other aquascapers are saying about this product.</p>
            </div>
            <span class="badge-soft" id="reviewsCountBadge"><?= $totalApprovedCount === 1 ? '1 approved review' : $totalApprovedCount . ' approved reviews' ?></span>
        </div>

        <div class="your-review-card" id="yourReviewCard">
            <h3>Your Review</h3>
            <p class="muted">Share your experience with this product. You can edit your review at any time.</p>
            <form id="reviewForm" class="review-form-grid" novalidate>
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <label for="reviewRating">Rating</label>
                <select id="reviewRating" name="rating" required>
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>" <?= (int)$selectedRating === $i ? 'selected' : '' ?>>
                            <?= $i ?> — <?= str_repeat('★', $i) . str_repeat('☆', 5 - $i) ?>
                        </option>
                    <?php endfor; ?>
                </select>

                <label for="reviewComment">Comment</label>
                <textarea id="reviewComment" name="comment" maxlength="1000" placeholder="What did you like or dislike?"><?= htmlspecialchars($reviewComment) ?></textarea>

                <button type="submit" class="btn" id="submitReviewBtn">Save Review</button>
                <p id="reviewFormMessage" class="form-message" role="status" aria-live="polite"></p>
                <p id="yourReviewStatus" class="form-note"><?= htmlspecialchars($yourReviewStatusText) ?></p>
            </form>
        </div>

        <div class="reviews-list" id="reviewsList">
            <?php if ($totalApprovedCount === 0): ?>
                <p class="review-empty">No approved reviews yet. Be the first to share your thoughts about this product.</p>
            <?php endif; ?>
        </div>
    </section>
<?php else: ?>
    <p>Product not found.</p>
<?php endif; ?>
    </section>
</main>

<!-- Sliding Cart Panel -->
<aside id="cartPanel" class="cart-panel" aria-hidden="true">
    <div class="cart-head">
        <strong>My Cart</strong>
        <button class="icon-btn" id="closeCart">✕</button>
    </div>
    <div class="select-all-container" style="padding: 10px 16px;">
        <input type="checkbox" id="selectAllCheckbox" class="checkout-checkbox">
        <label for="selectAllCheckbox" style="cursor:pointer; user-select:none">Select All</label>
    </div>
    <div id="cartItems" class="cart-items">
        <?php if(empty($cartItems)): ?>
            <p style="opacity:.7; padding:10px">Your cart is empty.</p>
        <?php else: ?>
            <?php foreach($cartItems as $i): ?>
            <div class="cart-item" data-id="<?= $i['product_id'] ?>">
                <img src="<?= htmlspecialchars($i['image'] ?: 'placeholder.png') ?>" alt="<?= htmlspecialchars($i['name']) ?>" style="width:64px;height:64px;object-fit:cover;border-radius:12px" onerror="this.src='placeholder.png'">
                <div>
                    <strong><?= htmlspecialchars($i['name']) ?></strong>
                    <div style="opacity:.7; font-size:.9rem"><?= htmlspecialchars($i['category']) ?> • <?= htmlspecialchars($i['subcategory']) ?></div>
                    <div class="qty" style="margin-top:6px">
                        <button data-dec="<?= $i['product_id'] ?>">−</button>
                        <span><?= $i['qty'] ?></span>
                        <button data-inc="<?= $i['product_id'] ?>">+</button>
                    </div>
                </div>
                <div style="display:flex; flex-direction:column; align-items:end; gap:8px">
                    <div><small style="opacity:.6">₱<?= number_format($i['price'],2) ?> each</small></div>
                    <div class="price">₱<?= number_format($i['price']*$i['qty'],2) ?></div>
                    <div style="display:flex; align-items:center; gap:6px">
                        <button data-remove="<?= $i['product_id'] ?>" class="delete-btn">🗑️</button>
                        <input type="checkbox" class="checkout-checkbox" data-id="<?= $i['product_id'] ?>" <?= $i['selected'] ? 'checked' : '' ?> title="Select for checkout">
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="cart-foot">
        <div style="display:flex; justify-content:space-between; align-items:center">
            <div>
                <div><small>Total (Selected)</small></div>
                <div class="price" id="cartSubtotal"><?= money($subtotal) ?></div>
            </div>
            <a class="btn" href="checkout.php?from_cart=1" id="checkoutLink">Checkout</a>
        </div>
    </div>
</aside>

<footer>
    <div class="container grid grid-3">
      <div>
        <div class="brand">
          <div class="logo">
            <img src="logo.png" alt="Aquaterra Logo" />
          </div>
          <h1 style="color:#fff">AquaTerra</h1>
        </div>
        <p>Eco‑friendly Aquarium & Terrarium Shop</p>
      </div>
      <div>
        <h4>Links</h4>
        <p><a href="index.php">Home</a> · <a href="products.php">Products</a> · <a href="about.php">About</a> · <a href="contact.php">Contact</a></p>
      </div>
      <div>
        <h4>Newsletter</h4>
        <form id="newsletter"><input placeholder="Email" style="padding:10px 12px; border-radius:12px; border:none; margin-right:6px"><button class="btn" type="submit">Subscribe</button></form>
        <p style="opacity:.8; margin-top:6px">By subscribing, you agree to our friendly updates.</p>
      </div>
    </div>
  </footer>

<?php
$userReviewJson = json_encode($userReview, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$otherReviewsJson = json_encode($otherReviews, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<script>
window.AQUATERRA_REVIEWS = {
    productId: <?= $product ? (int)$product['id'] : 'null' ?>,
    userReview: <?= $userReviewJson !== false ? $userReviewJson : 'null' ?>,
    otherReviews: <?= $otherReviewsJson !== false ? $otherReviewsJson : '[]' ?>,
    approvedCount: <?= (int)$totalApprovedCount ?>,
    totalAll: <?= (int)$totalAllReviews ?>
};
</script>

<script>
const state = {
    cart: <?= json_encode($cartItems) ?>,
    wishlist: <?= json_encode($userWishlist) ?> // Array of product IDs
};

// Shortcuts
const $ = s => document.querySelector(s);
const $$ = s => document.querySelectorAll(s);

const reviewState = window.AQUATERRA_REVIEWS || { productId: null, userReview: null, otherReviews: [], approvedCount: 0, totalAll: 0 };

const reviewForm = document.getElementById('reviewForm');
const reviewRatingSelect = document.getElementById('reviewRating');
const reviewCommentInput = document.getElementById('reviewComment');
const reviewFormMessage = document.getElementById('reviewFormMessage');
const yourReviewStatus = document.getElementById('yourReviewStatus');
const reviewsCountBadge = document.getElementById('reviewsCountBadge');
const reviewsListEl = document.getElementById('reviewsList');

function escapeHtml(str = '') {
    return str.replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[c] || c));
}

function formatDate(dateString) {
    if (!dateString) return '';
    const safeString = dateString.replace(' ', 'T');
    const date = new Date(safeString);
    if (Number.isNaN(date.getTime())) {
        return dateString;
    }
    return date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

function starString(rating = 0) {
    let stars = '';
    for (let i = 0; i < 5; i++) {
        stars += i < rating ? '★' : '☆';
    }
    return stars;
}

function buildReviewCard(review, isOwn = false) {
    const name = isOwn ? 'You' : (review.display_name || `${review.first_name || ''} ${review.last_name || ''}`.trim() || 'Customer');
    const commentHtml = escapeHtml(review.comment || '').replace(/\n/g, '<br>');
    const cardClasses = ['review-card'];
    if (isOwn) cardClasses.push('review-card--own');
    const created = formatDate(review.updated_at || review.created_at);
    let statusChip = '';
    if (isOwn) {
        const status = review.status || 'pending';
        const statusText = status === 'approved'
            ? 'Approved'
            : status === 'pending'
                ? 'Pending approval'
                : 'Blocked by admin';
        statusChip = `<span class="review-status review-status--${status}">${statusText}</span>`;
    }

    return `
        <article class="${cardClasses.join(' ')}">
            <header>
                <div>
                    <div class="author">${escapeHtml(name)}</div>
                    <div class="star-rating">${starString(Number(review.rating) || 0)}</div>
                    ${statusChip}
                </div>
                <div class="review-date">${escapeHtml(created)}</div>
            </header>
            <p class="review-comment">${commentHtml || '<span class="muted">No comment provided.</span>'}</p>
        </article>
    `;
}

function renderReviews() {
    if (!reviewsListEl) return;
    const cards = [];
    let hasApproved = false;
    if (reviewState.userReview) {
        cards.push(buildReviewCard(reviewState.userReview, true));
        if ((reviewState.userReview.status || 'pending') === 'approved') {
            hasApproved = true;
        }
    }
    if (Array.isArray(reviewState.otherReviews)) {
        reviewState.otherReviews.forEach(review => {
            cards.push(buildReviewCard(review, false));
            hasApproved = true;
        });
    }
    if (cards.length === 0) {
        reviewsListEl.innerHTML = '<p class="review-empty">No reviews yet. Be the first to share your thoughts about this product.</p>';
    } else {
        reviewsListEl.innerHTML = cards.join('');
        if (!hasApproved && reviewState.userReview) {
            const status = reviewState.userReview.status || 'pending';
            const infoText = status === 'blocked'
                ? 'Your review has been blocked by an admin.'
                : 'Your review is awaiting admin approval.';
            reviewsListEl.insertAdjacentHTML('beforeend', `<p class="review-empty">${infoText}</p>`);
        }
    }
    if (reviewsCountBadge) {
        const approved = reviewState.approvedCount || 0;
        reviewsCountBadge.textContent = approved === 1 ? '1 approved review' : `${approved} approved reviews`;
    }
}

function hydrateReviewForm() {
    if (!reviewForm) return;
    if (reviewState.userReview) {
        if (reviewRatingSelect) {
            reviewRatingSelect.value = reviewState.userReview.rating;
        }
        if (reviewCommentInput) {
            reviewCommentInput.value = reviewState.userReview.comment || '';
        }
        if (yourReviewStatus) {
            const status = reviewState.userReview.status || 'pending';
            const statusText = status === 'approved'
                ? 'Approved'
                : status === 'pending'
                    ? 'Pending approval by admin'
                    : 'Blocked by admin';
            yourReviewStatus.textContent = `${statusText} • Last updated ${formatDate(reviewState.userReview.updated_at || reviewState.userReview.created_at)}`;
        }
    } else {
        if (reviewRatingSelect) {
            reviewRatingSelect.value = reviewRatingSelect.value || '5';
        }
        if (yourReviewStatus) {
            yourReviewStatus.textContent = 'You have not reviewed this product yet.';
        }
    }
}

function setReviewMessage(message, type = '') {
    if (!reviewFormMessage) return;
    reviewFormMessage.textContent = message;
    reviewFormMessage.classList.remove('error', 'success');
    if (type) {
        reviewFormMessage.classList.add(type);
    }
}

function submitReview(rating, comment) {
    if (!reviewState.productId) return;
    setReviewMessage('Saving review...');
    const payload = {
        product_id: reviewState.productId,
        rating,
        comment
    };
    fetch('submit_review.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            setReviewMessage(data.message || 'Unable to save review.', 'error');
            return;
        }
        reviewState.userReview = data.userReview || null;
        reviewState.otherReviews = Array.isArray(data.otherReviews) ? data.otherReviews : [];
        if (typeof data.approvedCount !== 'undefined') {
            reviewState.approvedCount = Number(data.approvedCount) || 0;
        }
        renderReviews();
        hydrateReviewForm();
        setReviewMessage('Review saved successfully!', 'success');
        setTimeout(() => setReviewMessage(''), 4000);
    })
    .catch(() => {
        setReviewMessage('Something went wrong while saving your review.', 'error');
    });
}

if (reviewForm) {
    reviewForm.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!reviewState.productId) return;
        const rating = Number(reviewRatingSelect?.value || 0);
        const comment = (reviewCommentInput?.value || '').trim();

        if (!rating || rating < 1 || rating > 5) {
            setReviewMessage('Please select a rating between 1 and 5.', 'error');
            return;
        }
        if (comment.length < 5) {
            setReviewMessage('Please share a few words (minimum 5 characters).', 'error');
            return;
        }
        if (comment.length > 1000) {
            setReviewMessage('Reviews are limited to 1000 characters.', 'error');
            return;
        }
        submitReview(rating, comment);
    });
}

renderReviews();
hydrateReviewForm();

// --- Cart UI ---
function updateCartUI() {
    const listEl = $('#cartItems');
    const cartCount = $('#cartCount');
    const totalEl = $('#cartSubtotal');
    const selectAllCheckbox = $('#selectAllCheckbox');

    // Total only for selected items
    const total = state.cart.reduce((sum, item) => item.selected ? sum + Number(item.price) * Number(item.qty) : sum, 0);
    cartCount.textContent = state.cart.length;
    totalEl.textContent = `₱${total.toFixed(2)}`;

    // Update select all checkbox state
    const allSelected = state.cart.length > 0 && state.cart.every(i=>i.selected);
    if(selectAllCheckbox) selectAllCheckbox.checked = allSelected;

    if(state.cart.length === 0){
        listEl.innerHTML = '<p style="opacity:.7; padding:10px">Your cart is empty.</p>';
        return;
    }

    listEl.innerHTML = state.cart.map(i => `
        <div class="cart-item" data-id="${i.product_id}">
            <img src="${i.image || 'placeholder.png'}" alt="${i.name}" style="width:64px;height:64px;object-fit:cover;border-radius:12px" onerror="this.src='placeholder.png'">
            <div>
                <strong>${i.name}</strong>
                <div style="opacity:.7; font-size:.9rem">${i.category} • ${i.subcategory}</div>
                <div class="qty" style="margin-top:6px">
                    <button data-dec="${i.product_id}">−</button>
                    <span>${i.qty}</span>
                    <button data-inc="${i.product_id}">+</button>
                </div>
            </div>
            <div style="display:flex; flex-direction:column; align-items:end; gap:8px">
                <div><small style="opacity:.6">₱${Number(i.price).toFixed(2)} each</small></div>
                <div class="price">₱${(Number(i.price) * Number(i.qty)).toFixed(2)}</div>
                <div style="display:flex; align-items:center; gap:6px">
                    <button data-remove="${i.product_id}" class="delete-btn">🗑️</button>
                    <input type="checkbox" class="checkout-checkbox" data-id="${i.product_id}" ${i.selected?'checked':''} title="Select for checkout">
                </div>
            </div>
        </div>
    `).join('');

    // Event listeners
    listEl.querySelectorAll('[data-inc]').forEach(b => b.onclick = () => changeQty(+b.dataset.inc, 1));
    listEl.querySelectorAll('[data-dec]').forEach(b => b.onclick = () => changeQty(+b.dataset.dec, -1));
    listEl.querySelectorAll('[data-remove]').forEach(b => b.onclick = () => removeFromCart(+b.dataset.remove));

    // Checkbox listener for selection
    listEl.querySelectorAll('.checkout-checkbox').forEach(cb=>{
        cb.addEventListener('change', ()=>{
            const id = +cb.dataset.id;
            const item = state.cart.find(i=>i.product_id===id);
            if(item) {
                item.selected = cb.checked ? 1 : 0;
                saveCartToDB('select', id, item.selected);
            }
            updateCartUI();
        });
    });
}

// Select All functionality
const selectAllCheckbox = $('#selectAllCheckbox');
if(selectAllCheckbox) {
    selectAllCheckbox.addEventListener('change', function() {
        const checked = this.checked;
        state.cart.forEach(item => {
            item.selected = checked ? 1 : 0;
        });
        saveCartToDB('select_all', 0, checked ? 1 : 0);
        updateCartUI();
    });
}

// --- Wishlist UI ---
function updateWishlistUI() {
    const wishlistBtn = document.querySelector('.wishlist-btn');
    if(wishlistBtn) {
        const prodId = +wishlistBtn.dataset.productId;
        const active = state.wishlist.includes(prodId);
        wishlistBtn.classList.toggle('active', active);
        wishlistBtn.textContent = active ? '♥ In Wishlist' : '♥ Add to Wishlist';
    }

    const wishlistCountEl = $('#wishlistCount');
    if(wishlistCountEl) wishlistCountEl.textContent = state.wishlist.length;
}

// --- Cart actions ---
function saveCartToDB(action, productId, qty = 1) {
    fetch('update_cart.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({action, product_id: productId, qty})
    });
}

function changeQty(productId, delta) {
    const item = state.cart.find(i => i.product_id == productId);
    if(!item) return;
    item.qty = Math.max(1, item.qty + delta);
    saveCartToDB('update', productId, item.qty);
    updateCartUI();
}

function removeFromCart(productId) {
    state.cart = state.cart.filter(i => i.product_id != productId);
    saveCartToDB('remove', productId);
    updateCartUI();
}

$('#openCart').addEventListener('click', () => $('#cartPanel').classList.add('open'));
$('#closeCart').addEventListener('click', () => $('#cartPanel').classList.remove('open'));

// Checkout button validation
const checkoutLink = $('#checkoutLink');
if(checkoutLink) {
    checkoutLink.addEventListener('click', function(e) {
        const selectedItems = state.cart.filter(i => i.selected);
        
        if(selectedItems.length === 0) {
            e.preventDefault();
            alert('Please select at least one item to checkout');
            return false;
        }
    });
}

// --- Wishlist actions ---
function toggleWishlist(productId, name) {
    const index = state.wishlist.indexOf(productId);
    let action = '';
    if(index === -1){
        state.wishlist.push(productId);
        action = 'add';
    } else {
        state.wishlist.splice(index, 1);
        action = 'remove';
    }

    fetch('update_wishlist.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({action, product_id: productId})
    }).then(res => res.json())
      .then(data => {
          if(data.success){
              updateWishlistUI();
              const wishlistCountEl = document.getElementById('wishlistCount');
              if(wishlistCountEl) wishlistCountEl.textContent = data.count;
          } else {
              alert(data.message || 'Failed to update wishlist');
          }
      });
}

document.addEventListener('DOMContentLoaded', () => {
    updateCartUI();
    updateWishlistUI();

    const wishlistBtn = $('.wishlist-btn');
    if(wishlistBtn){
        wishlistBtn.addEventListener('click', () => {
            const prodId = +wishlistBtn.dataset.productId;
            const name = wishlistBtn.dataset.name || "Product";
            toggleWishlist(prodId, name);
        });
    }

    document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const qtyInput = $('#qty');
            const qty = parseInt(qtyInput.value) || 1;
            const product = {
                product_id: +btn.dataset.productId,
                name: btn.dataset.name,
                price: +btn.dataset.price,
                image: btn.dataset.img,
                category: btn.dataset.category,
                subcategory: btn.dataset.subcategory,
                qty: qty,
                selected: 1
            };

            const found = state.cart.find(i => i.product_id === product.product_id);
            if(found) {
                found.qty = Number(found.qty) + qty;
                saveCartToDB('update', product.product_id, found.qty);
            } else {
                state.cart.push(product);
                saveCartToDB('add', product.product_id, qty);
            }

            updateCartUI();
            alert(`${product.name} (×${qty}) added to cart!`);
        });
    });
});
</script>

</body>
</html>