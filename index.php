<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

// --- Database connection ---
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/media.php';

// --- Logged-in user ---
$isLoggedIn = !empty($_SESSION['loggedIn']);
$isGuest = !empty($_SESSION['guest']) && !$isLoggedIn;
$userId = $_SESSION['userId'] ?? null;

// --- Fetch cart ---
$cartItems = [];
$subtotal = 0;
if($userId) {
    $stmt = $conn->prepare("
        SELECT c.product_id, c.quantity, c.selected, p.name, p.price, p.category, p.subcategory, p.image
        FROM carts c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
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

// ===========================================
// --- NEW: Fetch Banners from Database ---
// ===========================================
$banners = [];
$result = $conn->query("SELECT title, image_path, url FROM banners ORDER BY id DESC LIMIT 3");
if ($result) {
    while($row = $result->fetch_assoc()) {
        $banners[] = $row;
    }
}
// ===========================================

$conn->close();

// Helper
function money($value){ return '₱'.number_format($value,2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AquaTerra: Aquarium & Terrarium Shop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .reveal { opacity: 1 !important; transform: none !important; }
        .checkout-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #007bff; /* Theme color */
        }
        .cart-item .delete-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
        }
        
        /* New style for banners to look like bundles */
        .banner-card-home {
            text-decoration: none;
            color: inherit;
            display: block;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        .banner-card-home:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
        }
        .banner-card-home img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        .banner-card-home h4 {
            padding: 10px 15px;
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }
        .banner-card-home p {
            padding: 0 15px 15px;
            margin: 0;
            opacity: 0.7;
            font-size: 0.9rem;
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
                <a href="login.php" class="icon-btn" id="loginBtn" title="Login" aria-label="Login" 
                    <?php if(isset($_SESSION['loggedIn']) && $_SESSION['loggedIn'] === true) echo 'style="display:none;"'; ?>>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5Zm0 2c-4.418 0-8 2.239-8 5v1h16v-1c0-2.761-3.582-5-8-5Z" fill="currentColor"/>
                    </svg>
                </a>

                <a href="profile.php" class="icon-btn" id="profileBtn" title="My Account" aria-label="My Account"
                    <?php if(!isset($_SESSION['loggedIn']) || $_SESSION['loggedIn'] !== true) echo 'style="display:none;"'; ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-user">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>

                <a href="wishlist.php" class="icon-btn" id="wishlistBtn" title="Wishlist" aria-label="Wishlist">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5
                            2 6 3.99 4 6.5 4
                            c1.74 0 3.41.81 4.5 2.09C12.09 4.81 13.76 4 15.5 4
                            18.01 4 20 6 20 8.5
                            c0 3.78-3.4 6.86-8.55 11.54L12 21.35Z"
                            fill="currentColor"/>
                    </svg>
                    <span class="count" id="wishlistCount"><?= $wishlistCount ?></span>
                </a>

                <button class="icon-btn" id="openCart" title="Cart" aria-label="Cart">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 4h-2l-1 2v2h2l3.6 7.59-1.35 2.44A1.992 1.992 0 0 0 9 21h10v-2H9.42a.25.25 0 0 1-.22-.37L10 16h7a2 2 0 0 0 1.82-1.18l3.58-8.05A1 1 0 0 0 21.5 5H6.21l-.94-2H1V1h4a1 1 0 0 1 .92.62L7 4Zm2 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 .001 3.999A2 2 0 0 0 19 21Z" fill="currentColor"/>
                    </svg>
                    <span class="count" id="cartCount"><?= count($cartItems) ?></span>
                </button>

                <button class="icon-btn mobile-menu" id="mobileMenu" aria-label="Menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3 6h18v2H3V6Zm0 5h18v2H3v-2Zm0 5h18v2H3v-2Z" fill="currentColor"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <div id="mobileNav" class="card container hidden" style="margin-top:10px; padding:10px 12px;">
        <a href="index.php">Home</a> · <a href="products.php">Products</a> · <a href="about.php">About</a> · <a href="contact.php">Contact</a> · <a href="checkout.php">Checkout</a>
    </div>

    <main class="container">
        <div class="hero reveal">
            <div class="slides" id="slides">
                <div class="slide">
                    <div>
                        <span class="chip">Sustainable by design</span>
                        <h2>Create calming habitats for your fish & plants</h2>
                        <p>Eco‑friendly sands, driftwood, live plants, and efficient LED lighting—curated for healthy aquariums and terrariums.</p>
                        <div style="display:flex; gap:10px; margin-top:10px">
                            <a class="btn" href="products.php">Shop eco products</a>
                            <a class="btn outline" href="about.php">Why choose AquaTerra?</a>
                        </div>
                    </div>
                    <img class="hero-img" alt="Aquarium" src="https://external-preview.redd.it/1cf0L5DEBuzNfN7XIYf9iPJdt82_1eIvKe7RG4oRpAI.jpg?auto=webp&s=7efa4b4da414a0b6ca59cde830aec1681fec4e96"/>
                </div>
                <div class="slide">
                    <div>
                        <span class="chip">Preset designs</span>
                        <h2>Pick a ready‑made aquascape or terrarium</h2>
                        <p>Starter kits designed by hobbyists—balanced filtration, lighting and hardscape. One click to add the full bundle to cart.</p>
                        <div style="display:flex; gap:10px; margin-top:10px">
                            <a class="btn" href="products.php">Browse presets</a>
                            <a class="btn outline" href="checkout.php">Go to checkout</a>
                        </div>
                    </div>
                    <img class="hero-img" alt="Terrarium" src="https://verticallivegarden.com/wp-content/uploads/2023/10/Terrarium-in-a-glass-jar-with-various-plants.jpg"/>
                </div>
                <div class="slide">
                    <div>
                        <span class="chip">Free advice</span>
                        <h2>We help you build a thriving habitat</h2>
                        <p>Care guides and community tips with every purchase. Keep pets safe with low‑impact materials.</p>
                        <div style="display:flex; gap:10px; margin-top:10px">
                            <a class="btn" href="contact.php">Message us</a>
                            <a class="btn outline" href="products.php">See new arrivals</a>
                        </div>
                    </div>
                    <img class="hero-img" alt="Planted tank" src="https://i.redd.it/i0qsvvi7e13z.jpg"/>
                </div>
            </div>
            <div class="dots" id="dots"></div>
        </div>

        <section class="reveal">
            <div class="section-head">
                <div>
                    <h3 class="title">Explore by Categories</h3>
                    <p class="subtitle">Pick a path—Aquarium, Terrarium, Filtration, Lighting, Plants</p>
                </div>
                <a class="btn outline" href="products.php">View all products</a>
            </div>
            <div class="grid grid-4">
                <div class="card feature">
                    <i>🐠</i>
                    <div>
                        <h4>Aquarium Essentials</h4>
                        <p>Rimless tanks, safe substrates, water conditioners.</p>
                    </div>
                </div>
                <div class="card feature">
                    <i>🌿</i>
                    <div>
                        <h4>Live Plants</h4>
                        <p>Low‑tech friendly varieties for beginners and pros.</p>
                    </div>
                </div>
                <div class="card feature">
                    <i>💡</i>
                    <div>
                        <h4>Lighting & Heating</h4>
                        <p>Efficient LEDs and thermostats for stable habitats.</p>
                    </div>
                </div>
                <div class="card feature">
                    <i>🧼</i>
                    <div>
                        <h4>Filtration</h4>
                        <p>Quiet canisters, HOBs, and bio‑media you can trust.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="reveal">
            <div class="section-head">
                <div>
                    <h3 class="title">Why Choose Us</h3>
                    <p class="subtitle">Sustainability meets style.</p>
                </div>
            </div>
            <div class="why card">
                <img alt="eco materials" src="https://images.unsplash.com/photo-1534258936925-c58bed479fcb?q=80&w=1200&auto=format&fit=crop" style="border-bottom-left-radius:0;border-bottom-right-radius:0"/>
                <div style="padding:20px">
                    <ul>
                        <li><span>✅</span>Safe, low‑impact materials for pets and plants</li>
                        <li><span>🚚</span>Fast shipping nationwide with eco‑friendly packaging</li>
                        <li><span>🎧</span>Hobbyist support—ask us anything</li>
                        <li><span>🛠️</span>Preset designs curated by aquascapers</li>
                        <li><span>💳</span>Secure checkout & multiple payment options</li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="reveal">
            <div class="section-head">
                <div>
                    <h3 class="title">Featured Banners</h3>
                    <p class="subtitle">See our latest promotions and top picks.</p>
                </div>
            </div>
            <div id="bannerGrid" class="grid grid-3">
                <?php if (empty($banners)): ?>
                    <p>No featured banners available.</p>
                <?php else: ?>
                    <?php foreach ($banners as $banner): ?>
                        <a href="<?= htmlspecialchars($banner['url']) ?>" class="banner-card-home" target="_blank" rel="noopener noreferrer">
                            <img src="<?= htmlspecialchars($banner['image_path']) ?>" alt="<?= htmlspecialchars($banner['title']) ?>">
                            <h4><?= htmlspecialchars($banner['title']) ?></h4>
                            <p>Click to shop this promotion.</p>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
        </main>

    <div id="bundleModal" class="modal hidden" aria-labelledby="bundle-modal-title" role="dialog">
        <div class="modal-content">
            <button id="closeBundleModal" class="close" aria-label="Close">&times;</button>
            <div id="bundle-details-body">
                </div>
        </div>
    </div>
    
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

    <script>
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

// Shortcuts
const $ = s=>document.querySelector(s);
const $$ = s=>document.querySelectorAll(s);

// Open/Close cart
$('#openCart').addEventListener('click',()=>$('#cartPanel').classList.add('open'));
$('#closeCart').addEventListener('click',()=>$('#cartPanel').classList.remove('open'));

// Update cart UI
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
            <img src="${i.image||'placeholder.png'}" alt="${i.name}" style="width:64px;height:64px;object-fit:cover;border-radius:12px">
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

// Save to database
function saveCartToDB(action, productId, qty=1){
    fetch('update_cart.php',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({action, product_id: productId, qty})
    });
}

// Add/Update/Remove cart
function changeQty(productId,delta){
    const item = state.cart.find(i=>i.product_id==productId);
    if(!item) return;
    item.quantity = Math.max(1,item.quantity+delta);
    saveCartToDB('update',productId,item.quantity);
    updateCartUI();
}

function removeFromCart(productId){
    state.cart = state.cart.filter(i=>i.product_id!=productId);
    saveCartToDB('remove',productId);
    updateCartUI();
}

// Checkout button validation
$('#checkoutLink').addEventListener('click', function(e) {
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

// Initialize
updateCartUI();
    </script>
    <script src="script.js"></script>
</body>
</html>