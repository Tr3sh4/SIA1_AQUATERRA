<?php
session_start();

// --- Database connection ---
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/media.php';
if($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$isLoggedIn = !empty($_SESSION['loggedIn']);
$isGuest = !empty($_SESSION['guest']) && !$isLoggedIn;

// --- Fetch all *active* products ---
$products = [];
// FIX: Added WHERE status = 1 to only select active products
$result = $conn->query("SELECT * FROM products WHERE status = 1");
if($result) {
    $products = $result->fetch_all(MYSQLI_ASSOC);
    foreach ($products as &$prod) {
        $prod['image_url'] = product_image_url($prod['image'] ?? null);
    }
    unset($prod);
}

// --- Fetch distinct categories (only from active products) ---
$categories = [];
// FIX: Added AND status = 1
$catResult = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND status = 1");
if($catResult) {
    while($row = $catResult->fetch_assoc()) $categories[] = $row['category'];
}

// --- Fetch distinct subcategories (only from active products) ---
$subcategories = [];
// FIX: Added AND status = 1
$subResult = $conn->query("SELECT DISTINCT subcategory FROM products WHERE subcategory IS NOT NULL AND status = 1");
if($subResult) {
    while($row = $subResult->fetch_assoc()) $subcategories[] = $row['subcategory'];
}

// --- Fetch logged-in user cart (only for *active* products) ---
$userId = $_SESSION['userId'] ?? null;
$cartItems = [];
$subtotal = 0;

if($userId) {
    // FIX: Added p.status = 1 to ensure cart only contains active products
    $stmt = $conn->prepare("
        SELECT c.product_id, c.quantity, c.selected, p.name, p.price, p.category, p.subcategory, p.image
        FROM carts c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ? AND p.status = 1 
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $cartItems[] = $row;
    }
    $stmt->close();

    $cartItems = normalize_cart_items($cartItems);
    foreach ($cartItems as $row) {
        if($row['selected']) {
            $subtotal += $row['price'] * $row['qty'];
        }
    }
}

// --- Fetch wishlist count ---
$wishlistCount = 0;
if($userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM wishlists WHERE user_id = ?");
    $stmt->bind_param("i",$userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $wishlistCount = $res['cnt'] ?? 0;
    $stmt->close();
}

$conn->close();

// helper function for money format
function money($value){ return '₱'.number_format($value,2); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products - AquaTerra</title>
<link rel="stylesheet" href="style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
/* Sliding Cart */
.cart-panel {position:fixed; top:0; right:0; height:100%; width:min(420px,92vw); background:#fff; border-left:1px solid #e6ecf5; box-shadow:-10px 0 30px rgba(0,0,0,.08); z-index:60; transform:translateX(110%); transition: transform .4s cubic-bezier(.22,.61,.36,1); display:flex; flex-direction:column}
.cart-panel.open {transform:translateX(0)}
.cart-head {padding:16px 18px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e6ecf5}
.cart-items {flex:1; overflow:auto; padding:12px}
.cart-item {display:grid; grid-template-columns:64px 1fr auto; gap:12px; padding:12px; border:1px solid #eef2f8; border-radius:14px; margin:10px 0}
.qty {display:flex; align-items:center; gap:8px}
.qty button {background:#f3f6fb; border:none; width:28px; height:28px; border-radius:8px; cursor:pointer; font-weight:700}
.cart-foot {padding:16px; border-top:1px solid #e6ecf5}

/* Product Card Adjustments */
.product-card { transition: opacity 0.3s ease; }
.product-card .info { display:flex; flex-direction:column; gap:6px; }
.product-card .stars { color:#f5a623; font-size:.95rem; line-height:1.2; }
.product-card img.thumb { 
    width: 100%; 
    height: 200px; 
    object-fit: cover; 
    background: #f5f5f5;
    display: block;
}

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
</style>
<script>
window.AQUATERRA_SESSION = {
    loggedIn: <?= $isLoggedIn ? 'true' : 'false' ?>,
    guest: <?= $isGuest ? 'true' : 'false' ?>
};
</script>
</head>
<body>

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
    <section id="products">
        <h3 class="title">Products</h3>
        <div class="filters">
            <input id="search" type="search" placeholder="Search products...">
            <select id="category">
                <option value="">All Categories</option>
                <?php foreach($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="subcategory">
                <option value="">All Subcategories</option>
                <?php foreach($subcategories as $sub): ?>
                    <option value="<?= htmlspecialchars($sub) ?>"><?= htmlspecialchars($sub) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="productGrid" class="grid grid-4" style="margin-top:18px">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $prod):
                    $imgPath = $prod['image_url'] ?? product_image_url($prod['image'] ?? null);
                    $category = $prod['category'] ?? 'Uncategorized';
                    $subcategory = $prod['subcategory'] ?? '';
                ?>
                <div class="product-card" 
                    data-id="<?= $prod['id'] ?>" 
                    data-name="<?= htmlspecialchars($prod['name']) ?>" 
                    data-price="<?= $prod['price'] ?>" 
                    data-category="<?= htmlspecialchars($category) ?>" 
                    data-subcategory="<?= htmlspecialchars($subcategory) ?>"
                    data-image="<?= htmlspecialchars($imgPath) ?>"
                    style="display:block">
                    <span class="badge"><?= htmlspecialchars($category) ?></span>
                    <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($prod['name']) ?>" class="thumb" onerror="this.src='placeholder.png'" loading="lazy">
                    <div class="info">
                        <strong><?= htmlspecialchars($prod['name']) ?></strong>
                        <div class="stars">
                            <?php 
                                $rating = $prod['rating'] ?? 5;
                                for($i=0; $i<5; $i++) {
                                    echo $i < $rating ? '★' : '☆';
                                }
                            ?>
                        </div>
                        <div class="price">₱<?= number_format($prod['price'],2) ?></div>
                        <div class="actions">
                            <button class="btn add-to-cart">Add to Cart</button>
                            <a class="btn outline" href="product-details.php?id=<?= $prod['id'] ?>">View</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No products found.</p>
            <?php endif; ?>
        </div>
    </section>
</main>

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

<script>
// --- State ---
const state = {
    cart: <?= json_encode($cartItems) ?>,
};

const sessionInfo = window.AQUATERRA_SESSION || { loggedIn: false, guest: false };

function guardGuest(actionDescription) {
    if (sessionInfo && sessionInfo.guest) {
        alert(`Please log in to ${actionDescription}. Guest browsing is limited to viewing products.`);
        return true;
    }
    return false;
}

const $ = s=>document.querySelector(s);
const $$ = s=>document.querySelectorAll(s);

// --- Open/Close Cart ---
$('#openCart').addEventListener('click',()=>$('#cartPanel').classList.add('open'));
$('#closeCart').addEventListener('click',()=>$('#cartPanel').classList.remove('open'));

// --- Cart Functions ---
function updateCartUI() {
    const listEl = $('#cartItems');
    const cartCount = $('#cartCount');
    const totalEl = $('#cartSubtotal');
    const selectAllCheckbox = $('#selectAllCheckbox');

    // Total only for selected items
    const total = state.cart.reduce((sum,item)=>item.selected ? sum + Number(item.price)*Number(item.quantity) : sum, 0);
    cartCount.textContent = state.cart.length;
    totalEl.textContent = `₱${total.toFixed(2)}`;

    // Update select all checkbox state
    const allSelected = state.cart.length > 0 && state.cart.every(i=>i.selected);
    selectAllCheckbox.checked = allSelected;

    if(state.cart.length===0){
        listEl.innerHTML='<p style="opacity:.7; padding:10px">Your cart is empty.</p>';
        return;
    }

    listEl.innerHTML = state.cart.map(i=>`
        <div class="cart-item" data-id="${i.product_id}">
            <img src="${i.image||'placeholder.png'}" alt="${i.name}" style="width:64px;height:64px;object-fit:cover;border-radius:12px" onerror="this.src='placeholder.png'">
            <div>
                <strong>${i.name}</strong>
                <div style="opacity:.7; font-size:.9rem">${i.category} • ${i.subcategory}</div>
                <div class="qty" style="margin-top:6px">
                    <button data-dec="${i.product_id}">−</button>
                    <span>${i.quantity}</span>
                    <button data-inc="${i.product_id}">+</button>
                </div>
            </div>
            <div style="display:flex; flex-direction:column; align-items:end; gap:8px">
                <div><small style="opacity:.6">₱${Number(i.price).toFixed(2)} each</small></div>
                <div class="price">₱${(Number(i.price)*Number(i.quantity)).toFixed(2)}</div>
                <div style="display:flex; align-items:center; gap:6px">
                    <button data-remove="${i.product_id}" class="delete-btn">🗑️</button>
                    <input type="checkbox" class="checkout-checkbox" data-id="${i.product_id}" ${i.selected?'checked':''} title="Select for checkout">
                </div>
            </div>
        </div>
    `).join('');

    // Event listeners
    listEl.querySelectorAll('[data-inc]').forEach(b=>b.onclick=()=>changeQty(+b.dataset.inc,1));
    listEl.querySelectorAll('[data-dec]').forEach(b=>b.onclick=()=>changeQty(+b.dataset.dec,-1));
    listEl.querySelectorAll('[data-remove]').forEach(b=>b.onclick=()=>removeFromCart(+b.dataset.remove));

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
$('#selectAllCheckbox').addEventListener('change', function() {
    const checked = this.checked;
    state.cart.forEach(item => {
        item.selected = checked ? 1 : 0;
    });
    saveCartToDB('select_all', 0, checked ? 1 : 0);
    updateCartUI();
});

// --- DB Sync ---
function saveCartToDB(action,productId,qty=1){
    fetch('update_cart.php',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({action, product_id: productId, qty})
    });
}

// --- Add/Update/Remove Cart ---
function addToCart(product){
    if (guardGuest('add items to your cart')) {
        return;
    }
    const found = state.cart.find(i=>i.product_id==product.product_id);
    if(found){ 
        found.quantity = Number(found.quantity)+1;
        saveCartToDB('update',product.product_id, found.quantity);
    } 
    else { 
        const newItem = {...product, quantity:1, selected:1};
        state.cart.push(newItem);
        saveCartToDB('add',product.product_id);
    }
    updateCartUI();
}

function changeQty(productId,delta){
    const item = state.cart.find(i=>i.product_id==productId);
    if(!item) return;
    item.quantity = Math.max(1, Number(item.quantity)+delta);
    saveCartToDB('update',productId,item.quantity);
    updateCartUI();
}

function removeFromCart(productId){
    state.cart = state.cart.filter(i=>i.product_id!=productId);
    saveCartToDB('remove',productId);
    updateCartUI();
}

// Checkout button validation
document.addEventListener('DOMContentLoaded', function() {
    const checkoutLink = document.getElementById('checkoutLink');
    if(checkoutLink) {
        checkoutLink.addEventListener('click', function(e) {
            if (guardGuest('proceed to checkout')) {
                e.preventDefault();
                return false;
            }
            const selectedItems = state.cart.filter(i => i.selected);
            
            if(selectedItems.length === 0) {
                e.preventDefault();
                alert('Please select at least one item to checkout');
                return false;
            }
        });
    }
});

// --- Initialize Cart UI ---
updateCartUI();

// --- Add to cart buttons ---
document.querySelectorAll('.add-to-cart').forEach(btn=>{
    btn.addEventListener('click', e=>{
        if (guardGuest('add items to your cart')) {
            return;
        }
        const card = e.target.closest('.product-card');
        const product = {
            product_id:+card.dataset.id,
            name:card.dataset.name,
            price:+card.dataset.price,
            image: card.dataset.image,
            category: card.dataset.category,
            subcategory: card.dataset.subcategory
        };
        addToCart(product);
        alert(`${product.name} added to cart!`);
    });
});

// --- Filters ---
const searchInput = $('#search');
const categorySelect = $('#category');
const subcategorySelect = $('#subcategory');

function filterProducts() {
    const search = searchInput.value.trim().toLowerCase();
    const category = categorySelect.value.trim().toLowerCase();
    const subcategory = subcategorySelect.value.trim().toLowerCase();

    // Use $$ to select all product cards
    $$('.product-card').forEach(card => {
        const name = (card.dataset.name || '').trim().toLowerCase();
        const cat = (card.dataset.category || '').trim().toLowerCase();
        const subcat = (card.dataset.subcategory || '').trim().toLowerCase();

        const matchesSearch = name.includes(search);
        const matchesCategory = category === "" || cat === category;
        const matchesSubcategory = subcategory === "" || subcat === subcategory;

        if(matchesSearch && matchesCategory && matchesSubcategory) {
            card.style.display = '';
            card.style.opacity = '1';
        } else {
            card.style.display = 'none';
            card.style.opacity = '0';
        }
    });
}

// Event listeners
searchInput.addEventListener('input', filterProducts);
categorySelect.addEventListener('change', filterProducts);
subcategorySelect.addEventListener('change', filterProducts);

</script>

</body>
</html>