<?php
session_start();
if(!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']){
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['userId'];

require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/media.php';
if($conn->connect_error) die("DB Connection failed: ".$conn->connect_error);

// --- Fetch wishlist products ---
$stmt = $conn->prepare("
    SELECT p.*
    FROM wishlists w
    JOIN products p ON w.product_id = p.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->bind_param("i",$userId);
$stmt->execute();
$wishlist = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($wishlist as &$item) {
    $item['image_url'] = product_image_url($item['image'] ?? null);
}
unset($item);

// --- Fetch cart products ---
$cartItems = [];
$cartCount = 0;
$subtotal = 0;

$stmt = $conn->prepare("
    SELECT c.product_id, c.quantity, p.name, p.price, p.category, p.subcategory, p.image
    FROM carts c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->bind_param("i",$userId);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){
    $cartItems[] = $row;
}
$stmt->close();
$conn->close();

$cartItems = normalize_cart_items($cartItems);
foreach ($cartItems as $row) {
    $subtotal += $row['price'] * $row['qty'];
    $cartCount += $row['qty'];
}

// --- Helper function ---
function money($value){ return '₱'.number_format($value,2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Wishlist - AquaTerra</title>
<link rel="stylesheet" href="style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
/* Styles same as your cart page */
body { font-family:'Poppins',sans-serif; margin:0; display:flex; flex-direction:column; min-height:100vh; background:#f9f9f9; color:#333; }
main.container { flex:1; padding:30px 20px; max-width:1200px; margin:0 auto; }
h2 { text-align:center; margin-bottom:30px; font-weight:600; color:#2c3e50; }

table { width:100%; border-collapse: separate; border-spacing:0; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.05);}
thead { background:#2c3e50; color:#fff;}
thead th { padding:12px 15px; text-align:left; font-weight:500; }
tbody td { padding:15px; vertical-align:middle; border-bottom:1px solid #eee; }
tbody tr:hover { background:#f0f8ff; transition:0.2s; }
img { width:80px; height:80px; object-fit:cover; border-radius:8px; border:1px solid #ddd; }
.btn { padding:6px 14px; border:none; border-radius:6px; background:#e74c3c; color:#fff; font-weight:500; cursor:pointer; transition:0.2s; }
.btn:hover { background:#c0392b; }
#emptyMessage { text-align:center; font-size:1.1em; opacity:0.7; margin-top:20px; }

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
.product-card .info { display:flex; flex-direction:column; gap:6px; }
.product-card .stars { color:#f5a623; font-size:.95rem; line-height:1.2; }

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

@media(max-width:768px){
    table, thead, tbody, th, td, tr { display:block; }
    thead { display:none; }
    tbody tr { margin-bottom:20px; background:#fff; box-shadow:0 2px 8px rgba(0,0,0,0.05); border-radius:12px; padding:15px; }
    tbody td { display:flex; justify-content:space-between; padding:10px 0; border-bottom:none; }
    tbody td::before { content: attr(data-label); font-weight:500; color:#555; }
    img {margin-right:10px;}
}
.btn{background:var(--blue); color:#fff; border:none; padding:12px 18px; border-radius:12px; cursor:pointer; font-weight:600; transition:.3s transform,.3s box-shadow,.3s background}
    .btn:hover{transform:translateY(-2px); box-shadow:var(--shadow); background:#0d4970}
    .btn.outline{background:transparent; border:2px solid var(--blue); color:var(--blue)}
</style>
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
                    <span class="count" id="wishlistCount"><?= count($wishlist) ?></span>
                </a>

                <button class="icon-btn" id="openCart" title="Cart" aria-label="Cart">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 4h-2l-1 2v2h2l3.6 7.59-1.35 2.44A1.992 1.992 0 0 0 9 21h10v-2H9.42a.25.25 0 0 1-.22-.37L10 16h7a2 2 0 0 0 1.82-1.18l3.58-8.05A1 1 0 0 0 21.5 5H6.21l-.94-2H1V1h4a1 1 0 0 1 .92.62L7 4Zm2 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 .001 3.999A2 2 0 0 0 19 21Z" fill="currentColor"/>
                    </svg>
                    <span class="count" id="cartCount"><?= $cartCount ?></span>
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
<h2>My Wishlist</h2>
<table id="wishlistTable">
    <thead>
        <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Subcategory</th>
            <th>Price</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if(empty($wishlist)): ?>
            <tr><td colspan="6" style="text-align:center; opacity:.7;">Your wishlist is empty.</td></tr>
        <?php else: ?>
            <?php foreach($wishlist as $p): ?>
                <?php $img = $p['image_url'] ?? product_image_url($p['image'] ?? null); ?>
                <tr id="wishlist-row-<?= $p['id'] ?>">
                    <td data-label="Image"><img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($p['name']) ?>" onerror="this.src='placeholder.png'"></td>
                    <td data-label="Name"><?= htmlspecialchars($p['name']) ?></td>
                    <td data-label="Category"><?= htmlspecialchars($p['category'] ?: 'Uncategorized') ?></td>
                    <td data-label="Subcategory"><?= htmlspecialchars($p['subcategory'] ?: '-') ?></td>
                    <td data-label="Price"><?= money($p['price']) ?></td>
                    <td data-label="Action">
                        <form action="wishlist_actions.php" method="post" style="display:inline">
                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                            <button name="move_to_cart" class="btn">Add to Cart</button>
                        </form>
                        <button 
                            class="btn remove-wishlist-btn" 
                            data-product-id="<?= $p['id'] ?>" 
                            style="background:#e74c3c;"
                        >Remove</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
</main>

<aside id="cartPanel" class="cart-panel" aria-hidden="true">
    <div class="cart-head">
        <strong>My Cart</strong>
        <button class="icon-btn" id="closeCart">✕</button>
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
                    <div class="price"><?= money($i['price']*$i['qty']) ?></div>
                    <div style="display:flex; align-items:center; gap:6px">
                        <button data-remove="<?= $i['product_id'] ?>" class="delete-btn">🗑️</button>
                        <input type="checkbox" class="checkout-checkbox" data-id="<?= $i['product_id'] ?>" checked title="Select for checkout">
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="cart-foot">
        <div style="display:flex; justify-content:space-between; align-items:center">
            <div>
                <div><small>Total</small></div>
                <div class="price" id="cartSubtotal"><?= money($subtotal) ?></div>
            </div>
            <a class="btn" href="checkout.php">Checkout</a>
        </div>
    </div>
</aside>

<script>
// Toggle cart panel
const cartPanel = document.getElementById('cartPanel');
document.getElementById('openCart').addEventListener('click',()=>cartPanel.classList.add('open'));
document.getElementById('closeCart').addEventListener('click',()=>cartPanel.classList.remove('open'));

    const state = {
    cart: <?= json_encode($cartItems) ?>,
};

// Shortcuts
const $ = s=>document.querySelector(s);
const $$ = s=>document.querySelectorAll(s);

// Open/Close cart
$('#openCart').addEventListener('click',()=>$('#cartPanel').classList.add('open'));
$('#closeCart').addEventListener('click',()=>$('#cartPanel').classList.remove('open'));

function updateCartUI() {
    const listEl = $('#cartItems');
    const cartCount = $('#cartCount');
    const totalEl = $('#cartSubtotal');

    // Total only for selected items
    const total = state.cart.reduce((sum,item)=>item.selected!==false ? sum + Number(item.price)*Number(item.quantity) : sum, 0);
    cartCount.textContent = state.cart.length;
    totalEl.textContent = `₱${total.toFixed(2)}`;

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
                <div class="price">₱${(Number(i.price)*Number(i.quantity)).toFixed(2)}</div>
                <div style="display:flex; align-items:center; gap:6px">
                    <button data-remove="${i.product_id}" class="delete-btn">🗑️</button>
                    <input type="checkbox" class="checkout-checkbox" data-id="${i.product_id}" ${i.selected!==false?'checked':''} title="Select for checkout">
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
            if(item) item.selected = cb.checked;
            updateCartUI(); // recalc total when checkbox changes
        });
    });
}

// Dummy DB sync (replace with AJAX to update_cart.php)
function saveCartToDB(action,productId,qty=1){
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

// Initialize
updateCartUI();

// Toggle individual item checkbox
$('#cartPanel').addEventListener('change', e=>{
    if(e.target.classList.contains('checkout-checkbox') && e.target.dataset.id){
        const id = e.target.dataset.id;
        const item = state.cart.find(i=>i.product_id==id);
        if(item){
            item.selected = e.target.checked;

            // Send AJAX to update database
            fetch('update_cart_selection.php', {
                method: 'POST',
                headers: {'Content-Type':'application/x-www-form-urlencoded'},
                body: `product_id=${id}&selected=${e.target.checked?1:0}`
            });
            
            updateCartUI();
        }
    }
});

// Update select all checkbox
$('#selectAllCheckbox')?.addEventListener('change', e=>{ // Use optional chaining in case element doesn't exist
    const checked = e.target.checked;
    state.cart.forEach(i=>{
        i.selected = checked;

        // Update DB for each item
        fetch('update_cart_selection.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: `product_id=${i.product_id}&selected=${checked?1:0}`
        });
    });
    updateCartUI();
});


// --- AJAX Remove from Wishlist (New Implementation) ---

function removeFromWishlist(productId) {
    if (!confirm('Are you sure you want to remove this item from your wishlist?')) {
        return;
    }

    // 1. Send AJAX request to remove from DB
    fetch('wishlist_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded' 
        },
        // Send a distinct flag for AJAX handling
        body: `ajax_remove_wishlist=1&product_id=${productId}` 
    })
    .then(response => {
        if (response.ok) {
            // 2. Remove the row from the table
            const rowToRemove = document.getElementById(`wishlist-row-${productId}`);
            if (rowToRemove) {
                rowToRemove.remove();
            }

            // 3. Update the wishlist count in the header
            const wishlistCountEl = document.getElementById('wishlistCount');
            let currentCount = parseInt(wishlistCountEl.textContent.trim()) || 0;
            if (currentCount > 0) {
                wishlistCountEl.textContent = currentCount - 1;
            }

            // 4. Check if the wishlist is now empty and display a message
            const tableBody = $('#wishlistTable tbody');
            // Check if there are any <tr> elements left in the tbody besides the potential empty message
            if (tableBody.querySelectorAll('tr').length === 0) {
                tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center; opacity:.7;">Your wishlist is empty.</td></tr>';
            }
        } else {
            // Handle server-side errors (e.g., 401, 500)
            throw new Error('Server error: Could not remove item from wishlist.');
        }
    })
    .catch(error => {
        console.error('Error removing item from wishlist:', error);
        alert('Could not remove item. Please try again.');
    });
}

// 5. Attach event listener to all "Remove" buttons on page load
document.addEventListener('DOMContentLoaded', () => {
    $$('.remove-wishlist-btn').forEach(button => {
        button.addEventListener('click', (e) => {
            const productId = e.target.dataset.productId;
            if (productId) {
                removeFromWishlist(parseInt(productId));
            }
        });
    });
});

</script>
</body>
</html>