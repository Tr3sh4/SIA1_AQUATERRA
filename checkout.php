<?php
session_start();

// --- Database connection ---
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/media.php';
require_once __DIR__ . '/config/paypal.php';
if($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// --- Fetch logged-in user cart ---
$isLoggedIn = !empty($_SESSION['loggedIn']);
$isGuest = !empty($_SESSION['guest']) && !$isLoggedIn;
$userId = $_SESSION['userId'] ?? null;
$cartItems = [];
$subtotal = 0;
$userData = [];
$defaultAddress = [];

// --- Fetch user info & default address (NEW) ---
if($userId) {
    $userRes = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) AS full_name, email, phone FROM users WHERE id=?");
    $userRes->bind_param("i", $userId);
    $userRes->execute();
    $userData = $userRes->get_result()->fetch_assoc() ?? [];
    $userRes->close();

    $addrRes = $conn->prepare("SELECT address_line, city FROM addresses WHERE user_id=? AND is_default=1 LIMIT 1");
    $addrRes->bind_param("i", $userId);
    $addrRes->execute();
    $defaultAddress = $addrRes->get_result()->fetch_assoc() ?? [];
    $addrRes->close();

    // --- Fetch cart items ---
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

// Check if we should display selected items (came from cart checkout button)
$showSelected = isset($_GET['from_cart']) && $_GET['from_cart'] == '1';
$selectedItems = array_filter($cartItems, fn($item) => ($item['selected'] ?? 0) == 1);

$conn->close();

// Helper for money formatting
function money($value){ return '₱'.number_format($value,2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Checkout - AquaTerra: Aquarium & Terrarium Shop</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
<?php if (!empty(PAYPAL_CLIENT_ID)): ?>
  <script src="https://www.paypal.com/sdk/js?client-id=<?= urlencode(PAYPAL_CLIENT_ID) ?>&currency=PHP&intent=capture&components=buttons"></script>
<?php endif; ?>
  <style>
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
    .checkout-item {
      display: flex;
      gap: 12px;
      padding: 10px;
      background: #f8f9fa;
      border-radius: 8px;
      align-items: center;
    }
    .checkout-item img {
      width: 60px;
      height: 60px;
      object-fit: cover;
      border-radius: 8px;
    }
    .checkout-item-info {
      flex: 1;
    }
    .checkout-item-info strong {
      display: block;
      margin-bottom: 4px;
    }
    .checkout-item-info small {
      opacity: 0.7;
    }
    .paypal-note {
      background: #eef5ff;
      border-left: 4px solid #2563eb;
      padding: 10px 14px;
      border-radius: 8px;
      margin-top: 12px;
      color: #1e3a8a;
      font-size: 0.9rem;
    }
    #paypalButtonWrapper {
      margin-top: 12px;
    }
    #paypalButtonWrapper small {
      display: block;
      margin-top: 8px;
      color: #6b7280;
      font-size: 0.85rem;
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
  <!-- Header & Nav -->
  <header>
    <div class="container nav">
      <div class="brand">
        <div class="logo">
          <img src="logo.png" alt="Aquaterra Logo" />
        </div>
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
        <!-- Login -->
        <a href="login.php" class="icon-btn" id="loginBtn" title="Login" aria-label="Login"
          <?php if(isset($_SESSION['loggedIn']) && $_SESSION['loggedIn'] === true) echo 'style="display:none;"'; ?>>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5Zm0 2c-4.418 0-8 2.239-8 5v1h16v-1c0-2.761-3.582-5-8-5Z" fill="currentColor"/>
          </svg>
        </a>

        <!-- Profile -->
        <a href="profile.php" class="icon-btn" id="profileBtn" title="My Account" aria-label="My Account"
          <?php if(!isset($_SESSION['loggedIn']) || $_SESSION['loggedIn'] !== true) echo 'style="display:none;"'; ?>>
          <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
        </a>

        <!-- Wishlist -->
        <a href="wishlist.php" class="icon-btn" id="wishlistBtn" title="Wishlist" aria-label="Wishlist">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 6 3.99 4 6.5 4c1.74 0 3.41.81 4.5 2.09C12.09 4.81 13.76 4 15.5 4 18.01 4 20 6 20 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35Z" fill="currentColor"/>
          </svg>
          <span class="count" id="wishlistCount">0</span>
        </a>

        <!-- Cart -->
        <button class="icon-btn" id="openCart" title="Cart" aria-label="Cart">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M7 4h-2l-1 2v2h2l3.6 7.59-1.35 2.44A1.992 1.992 0 0 0 9 21h10v-2H9.42a.25.25 0 0 1-.22-.37L10 16h7a2 2 0 0 0 1.82-1.18l3.58-8.05A1 1 0 0 0 21.5 5H6.21l-.94-2H1V1h4a1 1 0 0 1 .92.62L7 4Zm2 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 .001 3.999A2 2 0 0 0 19 21Z" fill="currentColor"/>
          </svg>
          <span class="count" id="cartCount">0</span>
        </button>

        <!-- Mobile Menu -->
        <button class="icon-btn mobile-menu" id="mobileMenu" aria-label="Menu">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M3 6h18v2H3V6Zm0 5h18v2H3v-2Zm0 5h18v2H3v-2Z" fill="currentColor"/>
          </svg>
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile menu drawer -->
  <div id="mobileNav" class="card container hidden" style="margin-top:10px; padding:10px 12px;">
    <a href="index.php">Home</a> · <a href="products.php">Products</a> · <a href="about.php">About</a> · <a href="contact.php">Contact</a> · <a href="checkout.php">Checkout</a>
  </div>

  <!-- CHECKOUT CONTENT -->
  <main class="container">
    <section class="reveal">
      <div class="section-head">
        <div>
          <h3 class="title">Checkout</h3>
          <p class="subtitle">Review your cart and complete your order.</p>
        </div>
      </div>
      <div class="checkout">
        <div class="card" style="padding:20px">
  <div style="display:flex; justify-content:space-between; align-items:center;">
    <h3>Shipping Details</h3>

    <?php if(!empty($defaultAddress)): ?>
    <button type="button" id="useSavedAddress" class="btn"
      style="background:#eef5ff; color:#1d4ed8; border:none; cursor:pointer; padding:6px 12px; border-radius:8px; font-size:0.9rem;">
      <i class="fa fa-home"></i> Use my saved address
    </button>
    <?php endif; ?>
  </div>

  <div class="grid grid-2" style="margin-top:10px;">
    <div class="field"><label>Full name</label><input id="shipName" placeholder="Juan Dela Cruz"></div>
    <div class="field"><label>Phone</label><input id="shipPhone" placeholder="09xx xxx xxxx"></div>
    <div class="field"><label>Email</label><input id="shipEmail" type="email" placeholder="you@email.com"></div>
    <div class="field"><label>City</label><input id="shipCity" placeholder="e.g. Quezon City"></div>
    <div class="field" style="grid-column:1/-1"><label>Address</label><input id="shipAddress" placeholder="Street, barangay, unit #"></div>
  </div>

  <h3 style="margin-top:16px">Payment</h3>
  <div class="grid grid-2">
    <label class="card" style="padding:14px; display:flex; gap:10px; align-items:center">
      <input type="radio" name="pay" value="paypal" checked> PayPal
    </label>
    <label class="card" style="padding:14px; display:flex; gap:10px; align-items:center">
      <input type="radio" name="pay" value="cod"> Cash on Delivery
    </label>
  </div>
  <div id="paypalDemoNote" class="paypal-note" style="display:none;">
    PayPal Sandbox demo – no real funds are transferred. Use a sandbox buyer account to simulate payment.
  </div>
  <div id="paypalButtonWrapper" style="display:none;">
    <div id="paypal-button-container"></div>
    <small>This checkout uses PayPal\'s sandbox environment for demonstration purposes.</small>
  </div>
</div>
        <div class="card" style="padding:20px">
          <h3>Order Summary</h3>
          <div id="checkoutItems" style="display:grid; gap:12px; max-height:300px; overflow:auto">
            <?php if($showSelected && !empty($selectedItems)): ?>
              <?php 
                $calcSubtotal = 0;
                foreach($selectedItems as $i): 
                  $calcSubtotal += $i['price'] * $i['qty'];
              ?>
              <div class="checkout-item">
                <img src="<?= htmlspecialchars($i['image'] ?: 'placeholder.png') ?>" alt="<?= htmlspecialchars($i['name']) ?>" onerror="this.src='placeholder.png'">
                <div class="checkout-item-info">
                  <strong><?= htmlspecialchars($i['name']) ?></strong>
                  <small><?= htmlspecialchars($i['category']) ?> • <?= htmlspecialchars($i['subcategory']) ?></small>
                  <div style="margin-top:4px">
                    <small>₱<?= number_format($i['price'], 2) ?> × <?= $i['qty'] ?></small>
                  </div>
                </div>
                <div class="price">₱<?= number_format($i['price'] * $i['qty'], 2) ?></div>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
              <p style="opacity:.7; text-align:center; padding:20px">Click "Checkout" in your cart to view selected items</p>
            <?php endif; ?>
          </div>
          <div style="border-top:1px dashed #e6ecf5; margin:12px 0"></div>
          <div style="display:grid; gap:6px">
            <?php 
              $shipping = 50;
              $discount = 0;
              $finalSubtotal = $showSelected && !empty($selectedItems) ? $calcSubtotal : 0;
              $finalTotal = $finalSubtotal + $shipping - $discount;
            ?>
            <div style="display:flex; justify-content:space-between"><span>Subtotal</span><strong id="sumSubtotal"><?= money($finalSubtotal) ?></strong></div>
            <div style="display:flex; justify-content:space-between"><span>Shipping</span><strong id="sumShipping"><?= money($shipping) ?></strong></div>
            <div style="display:flex; justify-content:space-between"><span>Discount</span><strong id="sumDiscount">– <?= money($discount) ?></strong></div>
            <div style="display:flex; justify-content:space-between; font-size:1.15rem"><span>Total</span><strong id="sumTotal" class="price"><?= money($finalTotal) ?></strong></div>
          </div>
          <button id="placeOrder" class="btn" style="width:100%; margin-top:12px">Place Order</button>
        </div>
      </div>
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

<script>
const SHIPPING_FEE = 50;
let paypalReady = typeof paypal !== 'undefined';
let paypalRenderInProgress = false;
let paypalPollTimer = null;
const PAYPAL_MAX_ATTEMPTS = 20;

const state = {
    cart: <?= json_encode($cartItems) ?>
};

const sessionInfo = window.AQUATERRA_SESSION || { loggedIn: false, guest: false };

function guardGuest(actionDescription) {
    if (sessionInfo && sessionInfo.guest) {
        alert(`Please log in to ${actionDescription}. Guest browsing is limited to viewing products.`);
        return true;
    }
    return false;
}

if (sessionInfo.guest) {
    state.cart = [];
}

const $ = selector => document.querySelector(selector);
const $$ = selector => document.querySelectorAll(selector);

const placeOrderBtn = $('#placeOrder');
const paypalWrapper = $('#paypalButtonWrapper');
const paypalNote = $('#paypalDemoNote');

let pendingOrderPayload = null;

initCheckout();
initSavedAddressToggle();

function initCheckout() {
    const openCartBtn = $('#openCart');
    const closeCartBtn = $('#closeCart');
    if (openCartBtn) openCartBtn.addEventListener('click', () => $('#cartPanel').classList.add('open'));
    if (closeCartBtn) closeCartBtn.addEventListener('click', () => $('#cartPanel').classList.remove('open'));

    const selectAllCheckbox = $('#selectAllCheckbox');
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            const checked = this.checked;
            state.cart.forEach(item => item.selected = checked ? 1 : 0);
            saveCartToDB('select_all', 0, checked ? 1 : 0);
            updateCartUI();
        });
    }

    $('#checkoutLink').addEventListener('click', function (e) {
        if (guardGuest('proceed to checkout')) {
            e.preventDefault();
            return;
        }
        const selectedItems = state.cart.filter(i => i.selected);
        if (selectedItems.length === 0) {
            e.preventDefault();
            alert('Please select at least one item to checkout');
        }
    });

    if (placeOrderBtn) {
        placeOrderBtn.addEventListener('click', async () => {
            if (guardGuest('place orders')) {
                return;
            }
            const result = buildOrderPayload({ payment: 'cod' });
            if (result.error) {
                alert(result.error);
                return;
            }
            await submitOrder(result.payload);
        });
    }

    $$('input[name="pay"]').forEach(radio => radio.addEventListener('change', handlePaymentChange));
    handlePaymentChange();
    updateCartUI();
}

function handlePaymentChange() {
    const selected = document.querySelector('input[name="pay"]:checked')?.value;
    clearPayPalPoll();

    if (sessionInfo.guest) {
        if (paypalWrapper) paypalWrapper.style.display = 'none';
        if (paypalNote) {
            paypalNote.style.display = 'block';
            paypalNote.textContent = 'Please log in to place orders.';
        }
        if (placeOrderBtn) {
            placeOrderBtn.style.display = 'block';
            placeOrderBtn.disabled = false;
        }
        return;
    }

    if (selected === 'paypal') {
        if (placeOrderBtn) placeOrderBtn.style.display = 'none';
        if (paypalWrapper) paypalWrapper.style.display = 'block';
        if (paypalNote) {
            paypalNote.style.display = 'block';
            paypalNote.textContent = 'Loading PayPal Sandbox checkout…';
        }
        waitForPayPal();
    } else {
        if (paypalWrapper) paypalWrapper.style.display = 'none';
        if (paypalNote) paypalNote.style.display = 'none';
        if (placeOrderBtn) {
            placeOrderBtn.style.display = 'block';
            placeOrderBtn.disabled = false;
        }
    }
}

function waitForPayPal() {
    if (paypalReady) {
        renderPayPalButtons();
        return;
    }

    let attempts = 0;
    paypalPollTimer = setInterval(() => {
        if (typeof paypal !== 'undefined' && paypal?.Buttons) {
            paypalReady = true;
            clearPayPalPoll();
            renderPayPalButtons();
        } else if (++attempts >= PAYPAL_MAX_ATTEMPTS) {
            clearPayPalPoll();
            if (paypalNote) {
                paypalNote.textContent = 'Failed to load PayPal SDK. Please refresh or choose another payment method.';
            }
            if (paypalWrapper) paypalWrapper.style.display = 'none';
            if (placeOrderBtn) {
                placeOrderBtn.style.display = 'block';
                placeOrderBtn.disabled = false;
            }
        }
    }, 500);
}

function clearPayPalPoll() {
    if (paypalPollTimer) {
        clearInterval(paypalPollTimer);
        paypalPollTimer = null;
    }
}

function renderPayPalButtons() {
    if (!paypalReady || paypalRenderInProgress) return;
    const container = document.getElementById('paypal-button-container');
    if (!container) return;

    container.innerHTML = '';
    paypalRenderInProgress = true;

    paypal.Buttons({
        style: {
            shape: 'rect',
            color: 'gold',
            layout: 'vertical',
            label: 'paypal'
        },
        onClick: (data, actions) => {
            const result = buildOrderPayload({ payment: 'paypal' });
            if (result.error) {
                alert(result.error);
                return actions.reject();
            }
            pendingOrderPayload = result.payload;
            return actions.resolve();
        },
        createOrder: (data, actions) => {
            if (!pendingOrderPayload) {
                return actions.reject();
            }
            return actions.order.create({
                purchase_units: [{
                    description: 'AquaTerra order',
                    amount: {
                        currency_code: 'PHP',
                        value: Number(pendingOrderPayload.total).toFixed(2)
                    }
                }]
            });
        },
        onApprove: (data, actions) => {
            return actions.order.capture().then(details => {
                if (!pendingOrderPayload) {
                    return;
                }
                pendingOrderPayload.payment = 'paypal';
                pendingOrderPayload.payment_label = 'PayPal';
                pendingOrderPayload.paypal_reference = details.id;
                submitOrder(pendingOrderPayload);
                pendingOrderPayload = null;
            });
        },
        onCancel: () => {
            pendingOrderPayload = null;
        },
        onError: err => {
            console.error('PayPal error', err);
            alert('PayPal payment failed. Please try again or choose another payment method.');
            pendingOrderPayload = null;
            if (paypalNote) paypalNote.textContent = 'PayPal failed to initialize.';
        }
    }).render('#paypal-button-container').then(() => {
        paypalRenderInProgress = false;
        if (paypalNote) paypalNote.textContent = "This checkout uses PayPal's sandbox environment for demonstration purposes.";
    }).catch(err => {
        console.error('PayPal render error', err);
        paypalRenderInProgress = false;
        if (paypalNote) paypalNote.textContent = 'Unable to render PayPal buttons.';
    });
}

function buildOrderPayload(options = {}) {
    if (sessionInfo && sessionInfo.guest) {
        return { error: 'Please log in to place an order. Guest browsing is read-only.' };
    }
    const name = $('#shipName').value.trim();
    const phone = $('#shipPhone').value.trim();
    const email = $('#shipEmail').value.trim();
    const city = $('#shipCity').value.trim();
    const address = $('#shipAddress').value.trim();
    const paymentRaw = options.payment || document.querySelector('input[name="pay"]:checked')?.value;

    if (!name || !phone || !email || !city || !address) {
        return { error: 'Please fill in all shipping details.' };
    }
    if (!paymentRaw) {
        return { error: 'Please select a payment method.' };
    }

    const selectedItemsRaw = state.cart.filter(i => i.selected);
    if (selectedItemsRaw.length === 0) {
        return { error: 'No items selected for checkout.' };
    }

    const items = selectedItemsRaw.map(item => {
        const quantity = Number(item.quantity ?? item.qty ?? 1);
        return {
            product_id: Number(item.product_id),
            quantity,
            price: Number(item.price),
            name: item.name,
            image: item.image,
            category: item.category,
            subcategory: item.subcategory
        };
    });

    const subtotal = items.reduce((sum, item) => sum + item.price * item.quantity, 0);
    const shipping = SHIPPING_FEE;
    const total = subtotal + shipping;

    const date = new Date();
    const ymd = date.toISOString().slice(0, 10).replace(/-/g, '');
    const random = Math.random().toString(36).substring(2, 8).toUpperCase();
    const orderId = `ORD-${ymd}-${random}`;

    const payload = {
        order_id: orderId,
        order_code: orderId,
        name,
        phone,
        email,
        city,
        address,
        payment: paymentRaw,
        payment_label: paymentRaw === 'paypal' ? 'PayPal' : 'Cash on Delivery',
        subtotal,
        shipping,
        total,
        items
    };

    return { payload };
}

async function submitOrder(orderData) {
    if (sessionInfo && sessionInfo.guest) {
        alert('Please log in to place orders. Guest browsing is read-only.');
        return;
    }
    try {
        if (orderData.payment === 'cod' && placeOrderBtn) {
            placeOrderBtn.disabled = true;
        }

        const res = await fetch('place_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                order_id: orderData.order_id,
                order_code: orderData.order_code,
                name: orderData.name,
                phone: orderData.phone,
                email: orderData.email,
                city: orderData.city,
                address: orderData.address,
                payment: orderData.payment,
                payment_reference: orderData.paypal_reference ?? null,
                subtotal: orderData.subtotal,
                shipping: orderData.shipping,
                total: orderData.total,
                items: orderData.items.map(item => ({
                    product_id: item.product_id,
                    quantity: item.quantity,
                    price: item.price
                }))
            })
        });

        const result = await res.json();
        if (!res.ok || !result.success) {
            throw new Error(result.message || 'Unable to place order.');
        }

        if (result.payment_reference) {
            orderData.paypal_reference = result.payment_reference;
        }
        if (result.payment_mode) {
            orderData.payment_label = result.payment_mode;
        }

        clearSelectedItems();
        showSuccessModal(orderData);
    } catch (error) {
        alert('Error placing order: ' + error.message);
    } finally {
        if (orderData.payment === 'cod' && placeOrderBtn) {
            placeOrderBtn.disabled = false;
        }
    }
}

function clearSelectedItems() {
    state.cart = state.cart.filter(item => !item.selected);
    updateCartUI();

    const sumSubtotal = $('#sumSubtotal');
    if (sumSubtotal) sumSubtotal.textContent = '₱0.00';
    const sumShipping = $('#sumShipping');
    if (sumShipping) sumShipping.textContent = '₱0.00';
    const sumDiscount = $('#sumDiscount');
    if (sumDiscount) sumDiscount.textContent = '– ₱0.00';
    const sumTotal = $('#sumTotal');
    if (sumTotal) sumTotal.textContent = '₱0.00';
}

function showSuccessModal(orderData) {
    const modal = document.createElement('div');
    modal.id = 'orderModal';
    const baseLabel = orderData.payment_label || (orderData.payment === 'paypal' ? 'PayPal' : 'Cash on Delivery');
    const paymentLabel = orderData.payment === 'paypal' ? `${baseLabel} (Sandbox)` : baseLabel;
    const paypalReferenceRow = (orderData.payment === 'paypal' && orderData.paypal_reference)
        ? `<p><b>PayPal Ref:</b> ${orderData.paypal_reference}</p>`
        : '';
    const itemsMarkup = orderData.items.map(item => `
        <div class="item-card">
            <img src="${item.image || 'https://via.placeholder.com/50'}" alt="${item.name}" />
            <div class="item-info">
                <p class="item-name">${item.name}</p>
                <p class="item-qty">Qty: ${item.quantity}</p>
            </div>
            <div class="item-total">₱${(item.price * item.quantity).toFixed(2)}</div>
        </div>
    `).join('');

    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <div class="success-icon">✔</div>
                <h2>Order Placed!</h2>
                <p class="thank-you">Thank you for your purchase.</p>
                <p class="order-id">Order ID: <span>${orderData.order_id}</span></p>
            </div>
            <div class="sections-wrapper">
                <div class="section card shipping-info">
                    <h3>📦 Shipping Information</h3>
                    <div class="section-content">
                        <p><b>Name:</b> ${orderData.name}</p>
                        <p><b>Phone:</b> ${orderData.phone}</p>
                        <p><b>Email:</b> ${orderData.email}</p>
                        <p><b>City:</b> ${orderData.city}</p>
                        <p><b>Address:</b> ${orderData.address}</p>
                        <p><b>Payment:</b> <span class="payment-badge">${paymentLabel}</span></p>
                        ${paypalReferenceRow}
                    </div>
                </div>
                <div class="section card ordered-items">
                    <h3>🛍️ Ordered Items</h3>
                    <div class="items-list">
                        ${itemsMarkup}
                    </div>
                </div>
                <div class="total-section card">
                    <p><b>Subtotal:</b> ₱${orderData.subtotal.toFixed(2)}</p>
                    <p><b>Shipping:</b> ₱${orderData.shipping.toFixed(2)}</p>
                    <p class="grand-total"><b>Total:</b> ₱${orderData.total.toFixed(2)}</p>
                </div>
            </div>
            <button id="closeModalBtn">Go to My Orders</button>
        </div>
    `;

    document.body.appendChild(modal);

    const style = document.createElement('style');
    style.textContent = `
        #orderModal { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: flex; justify-content: center; align-items: center; padding: 15px; z-index: 9999; overflow-y: auto; animation: fadeIn 0.3s ease; }
        #orderModal .modal-content { background: #fff; width: 600px; max-width: 95%; border-radius: 20px; font-family: 'Poppins', sans-serif; max-height: 95vh; display: flex; flex-direction: column; animation: slideUp 0.35s ease; box-shadow: 0 30px 60px rgba(0,0,0,0.25); }
        #orderModal .modal-header { textAlign: center; padding: 25px 20px; border-bottom: 1px solid #eee; }
        #orderModal .success-icon { font-size: 70px; color: #16a34a; margin-bottom: 10px; }
        #orderModal .modal-header h2 { margin: 0; font-weight: 700; font-size: 22px; color: #111; }
        #orderModal .thank-you { margin: 5px 0; color: #555; font-size: 14px; }
        #orderModal .order-id span { color: #2563eb; font-weight: 600; }
        #orderModal .sections-wrapper { padding: 15px 20px; overflow-y: auto; }
        #orderModal .card { margin-bottom: 15px; padding: 15px; border-radius: 12px; background: #fafafa; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        #orderModal .card h3 { margin-bottom: 10px; font-size: 16px; color: #333; border-bottom: 1px solid #e0e0e0; padding-bottom: 5px; }
        #orderModal .payment-badge { background: #e0f7ea; color: #16a34a; padding: 2px 8px; border-radius: 8px; font-weight: 600; font-size: 13px; }
        #orderModal .items-list { display: flex; flex-direction: column; gap: 10px; max-height: 300px; overflow-y: auto; }
        #orderModal .item-card { display: flex; align-items: center; justify-content: space-between; padding: 10px 12px; border-radius: 10px; background: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        #orderModal .item-card img { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; margin-right: 15px; }
        #orderModal .item-info { flex: 1; }
        #orderModal .item-name { font-weight: 500; color: #111; margin-bottom: 4px; }
        #orderModal .item-qty { font-size: 13px; color: #666; }
        #orderModal .item-total { font-weight: 600; color: #16a34a; }
        #orderModal .total-section { text-align: right; font-size: 14px; color: #333; border-top: 1px dashed #ccc; padding-top: 10px; }
        #orderModal .grand-total { font-size: 18px; font-weight: 700; color: #16a34a; margin-top: 5px; }
        #orderModal #closeModalBtn { width: 90%; margin: 0 auto 20px; background: #16a34a; color: white; border: none; border-radius: 14px; padding: 14px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: block; }
        #orderModal #closeModalBtn:hover { background: #13843e; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { transform: translateY(50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        @media (max-width: 640px) { #orderModal .modal-content { width: 95%; } #orderModal .item-card { flex-direction: column; align-items: flex-start; } #orderModal .item-total { align-self: flex-end; margin-top: 5px; } }
    `;
    document.head.appendChild(style);

    document.getElementById('closeModalBtn').addEventListener('click', () => {
        modal.remove();
        window.location.href = 'order_history.php';
    });
}

function updateCartUI() {
    const listEl = $('#cartItems');
    const cartCount = $('#cartCount');
    const totalEl = $('#cartSubtotal');
    const selectAllCheckbox = $('#selectAllCheckbox');

    const total = state.cart.reduce((sum, item) => item.selected ? sum + Number(item.price) * Number(item.quantity ?? item.qty ?? 1) : sum, 0);
    cartCount.textContent = state.cart.length;
    totalEl.textContent = `₱${total.toFixed(2)}`;

    if (selectAllCheckbox) {
        const allSelected = state.cart.length > 0 && state.cart.every(i => i.selected);
        selectAllCheckbox.checked = allSelected;
    }

    if (!state.cart.length) {
        listEl.innerHTML = '<p style="opacity:.7; padding:10px">Your cart is empty.</p>';
        return;
    }

    listEl.innerHTML = state.cart.map(item => `
        <div class="cart-item" data-id="${item.product_id}">
            <img src="${item.image || 'placeholder.png'}" alt="${item.name}" style="width:64px;height:64px;object-fit:cover;border-radius:12px" onerror="this.src='placeholder.png'">
            <div>
                <strong>${item.name}</strong>
                <div style="opacity:.7; font-size:.9rem">${item.category || ''} • ${item.subcategory || ''}</div>
                <div class="qty" style="margin-top:6px">
                    <button data-dec="${item.product_id}">−</button>
                    <span>${item.quantity ?? item.qty ?? 1}</span>
                    <button data-inc="${item.product_id}">+</button>
                </div>
            </div>
            <div style="display:flex; flex-direction:column; align-items:end; gap:8px">
                <div><small style="opacity:.6">₱${Number(item.price).toFixed(2)} each</small></div>
                <div class="price">₱${(Number(item.price) * Number(item.quantity ?? item.qty ?? 1)).toFixed(2)}</div>
                <div style="display:flex; align-items:center; gap:6px">
                    <button data-remove="${item.product_id}" class="delete-btn">🗑️</button>
                    <input type="checkbox" class="checkout-checkbox" data-id="${item.product_id}" ${item.selected ? 'checked' : ''} title="Select for checkout">
                </div>
            </div>
        </div>
    `).join('');

    listEl.querySelectorAll('[data-inc]').forEach(btn => btn.onclick = () => changeQty(+btn.dataset.inc, 1));
    listEl.querySelectorAll('[data-dec]').forEach(btn => btn.onclick = () => changeQty(+btn.dataset.dec, -1));
    listEl.querySelectorAll('[data-remove]').forEach(btn => btn.onclick = () => removeFromCart(+btn.dataset.remove));
    listEl.querySelectorAll('.checkout-checkbox').forEach(cb => {
        cb.addEventListener('change', () => {
            const id = +cb.dataset.id;
            const item = state.cart.find(i => i.product_id === id);
            if (item) {
                item.selected = cb.checked ? 1 : 0;
                saveCartToDB('select', id, cb.checked ? 1 : 0);
                updateCartUI();
            }
        });
    });
}

function changeQty(productId, delta) {
    const item = state.cart.find(i => i.product_id === productId);
    if (!item) return;
    const currentQty = Number(item.quantity ?? item.qty ?? 1);
    const newQty = Math.max(1, currentQty + delta);
    item.quantity = newQty;
    item.qty = newQty;
    saveCartToDB('update', productId, newQty);
    updateCartUI();
}

function removeFromCart(productId) {
    state.cart = state.cart.filter(i => i.product_id !== productId);
    saveCartToDB('remove', productId);
    updateCartUI();
}

function saveCartToDB(action, productId, qty = 1) {
    fetch('update_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, product_id: productId, qty })
    });
}

function initSavedAddressToggle() {
    const btn = document.getElementById('useSavedAddress');
    if (!btn) return;

    let usingSaved = false;
    const savedData = {
        name: "<?= htmlspecialchars($userData['full_name'] ?? '') ?>",
        phone: "<?= htmlspecialchars($userData['phone'] ?? '') ?>",
        email: "<?= htmlspecialchars($userData['email'] ?? '') ?>",
        city: "<?= htmlspecialchars($defaultAddress['city'] ?? '') ?>",
        address: "<?= htmlspecialchars($defaultAddress['address_line'] ?? '') ?>"
    };

    btn.addEventListener('click', () => {
        if (!usingSaved) {
            $('#shipName').value = savedData.name;
            $('#shipPhone').value = savedData.phone;
            $('#shipEmail').value = savedData.email;
            $('#shipCity').value = savedData.city;
            $('#shipAddress').value = savedData.address;
            btn.textContent = '✅ Using saved address';
            btn.style.background = '#dcfce7';
            btn.style.color = '#166534';
            usingSaved = true;
        } else {
            $('#shipName').value = '';
            $('#shipPhone').value = '';
            $('#shipEmail').value = '';
            $('#shipCity').value = '';
            $('#shipAddress').value = '';
            btn.innerHTML = '<i class="fa fa-home"></i> Use my saved address';
            btn.style.background = '#eef5ff';
            btn.style.color = '#1d4ed8';
            usingSaved = false;
        }
    });
}
</script>
<script src="script.js"></script>
</body>
</html>