<?php
session_start();

// --- Database connection ---
$servername = "localhost";
// Ensure centralized DB connect is available
require_once __DIR__ . '/../config/db_connect.php';

// --- Fetch dashboard data ---

// Total Orders
$result = $conn->query("SELECT COUNT(*) AS totalOrders FROM orders");
$totalOrders = $result->fetch_assoc()['totalOrders'] ?? 0;

// Total Sales (only delivered orders)
$result = $conn->query("SELECT SUM(total) AS totalSales FROM orders WHERE status='Delivered'");
$totalSales = $result->fetch_assoc()['totalSales'] ?? 0;

// Total Products
$result = $conn->query("SELECT COUNT(*) AS totalProducts FROM products");
$totalProducts = $result->fetch_assoc()['totalProducts'] ?? 0;

// Registered Users (all users with role 'User') → for Customer Insights Total
$result = $conn->query("SELECT COUNT(*) AS totalUsers FROM users WHERE role='User'");
$totalUsers = $result->fetch_assoc()['totalUsers'] ?? 0;

// Actual Customers (users who bought at least 1 order)
$result = $conn->query("SELECT COUNT(DISTINCT user_id) AS totalCustomers FROM orders");
$totalCustomers = $result->fetch_assoc()['totalCustomers'] ?? 0;

// New Users This Month
$result = $conn->query("SELECT COUNT(*) AS newUsers FROM users WHERE role='User' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$newUsers = $result->fetch_assoc()['newUsers'] ?? 0;

// Returning Rate (customers who bought more than once)
$result = $conn->query("
    SELECT user_id 
    FROM orders 
    GROUP BY user_id 
    HAVING COUNT(*) > 1
");
$returningUsers = $result->num_rows;
$returningRate = $totalCustomers > 0 ? round(($returningUsers / $totalCustomers) * 100, 2) : 0;

// Orders Today
$result = $conn->query("SELECT COUNT(*) AS ordersToday FROM orders WHERE DATE(order_date) = CURRENT_DATE()");
$ordersToday = $result->fetch_assoc()['ordersToday'] ?? 0;

// Revenue Today
$result = $conn->query("SELECT SUM(total) AS revenueToday FROM orders WHERE DATE(order_date) = CURRENT_DATE()");
$revenueToday = $result->fetch_assoc()['revenueToday'] ?? 0;

// Pending Orders
$result = $conn->query("SELECT COUNT(*) AS pendingOrders FROM orders WHERE status='Pending'");
$pendingOrders = $result->fetch_assoc()['pendingOrders'] ?? 0;

// --- User Info ---
$userName = $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'Admin';
$userEmail = $_SESSION['email'] ?? 'admin@example.com';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Dashboard - Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet" />
  <link rel="stylesheet" href="style.css?v=<?= time() ?>">
  <link rel="stylesheet" href="dashboard.css?v=<?= time() ?>">
</head>
<body class="dark-theme">
    <div class="grid-container">
        <header class="header">
            <div class="menu-icon" onclick="openSidebar()">
                <span class="material-icons-outlined">menu</span>
            </div>
            <div class="header-left"></div>
            <div class="header-right">
                <div class="header-icon" id="notification-icon" onclick="toggleDropdown('notificationDropdown')">
                    <span class="material-icons-outlined">notifications</span>
                    <span class="notification-badge" style="display:none">0</span>
                </div>
                <div class="header-icon" id="profile-icon" onclick="toggleDropdown('profileDropdown')">
                    <span class="material-icons-outlined">account_circle</span>
                </div>
            </div>
        </header>

        <div id="profileDropdown" class="dropdown-menu">
            <div class="dropdown-content">
                <div class="profile-info">
                    <img src="assets/default-avatar.png" alt="Profile" class="profile-avatar">
                    <div>
                        <h4 style="margin: 0; color: var(--text-color);"><?php echo $userName; ?></h4>
                        <p style="font-size: 0.9em; color: var(--text-secondary); margin: 0;">Administrator</p>
                    </div>
                </div>
                <hr>
                <a href="profile_admin.php"><span class="material-icons-outlined">account_circle</span> My Profile</a>
                <a href="settings.php"><span class="material-icons-outlined">settings</span> Settings</a>
                <a href="logout.php" class="logout"><span class="material-icons-outlined">logout</span> Logout</a>
</div>
        </div>

      <!-- Notifications -->
      <?php include __DIR__ . '/includes/notification_panel.php'; ?>

    </header>

    <!-- Sidebar -->
    <aside id="sidebar">
      <div class="sidebar-title">
        <div class="sidebar-brand">
          <span class="material-icons-outlined">storefront</span> Admin Panel
        </div>
        <span class="material-icons-outlined close-icon" onclick="closeSidebar()">close</span>
      </div>

      <ul class="sidebar-list">
        <li class="sidebar-list-item"><a href="dashboard.php"><span class="material-icons-outlined">dashboard</span> Dashboard</a></li>
        <li class="sidebar-list-item"><a href="products_admin.php"><span class="material-icons-outlined">inventory_2</span> Product</a></li>
        <li class="sidebar-list-item"><a href="inventory.php"><span class="material-icons-outlined">leaderboard</span> Inventory</a></li>
        <li class="sidebar-list-item"><a href="orders.php"><span class="material-icons-outlined">shopping_cart</span> Orders</a></li>
        <li class="sidebar-list-item"><a href="users.php"><span class="material-icons-outlined">group</span> Users</a></li>
        <li class="sidebar-list-item"><a href="reviews.php"><span class="material-icons-outlined">rate_review</span> Reviews</a></li>
        <li class="sidebar-list-item"><a href="reports.php"><span class="material-icons-outlined">bar_chart</span> Reports</a></li>
        <li class="sidebar-list-item"><a href="cms.php"><span class="material-icons-outlined">web</span> CMS</a></li>
        <li class="sidebar-list-item active"><a href="settings.php"><span class="material-icons-outlined">settings</span> Settings</a></li>
      </ul>
    </aside>

    <!-- Main Content -->
<main class="main-container fade-in-up">
  <section id="dashboard-content" class="content-section active">
    <div class="main-title">
      <h2>DASHBOARD</h2>
    </div>
    
    <p class="welcome-message">
      Welcome back, <strong><?php echo htmlspecialchars($_SESSION['first_name'] ?? $_SESSION['admin_name'] ?? 'Admin'); ?></strong>! Here's a quick overview of your store's performance.
    </p>

    <!-- Stats Cards -->
    <div class="main-cards">
      <div class="card">
        <div class="card-inner">
          <h3>Total Orders</h3>
          <span class="material-icons-outlined">shopping_cart</span>
        </div>
        <h1 id="totalOrders"><?= number_format($totalOrders) ?></h1>
      </div>

      <div class="card">
        <div class="card-inner">
          <h3>Total Sales</h3>
          <span class="material-icons-outlined">payments</span>
        </div>
        <h1 id="totalSales">₱<?= number_format($totalSales, 2) ?></h1>
      </div>

      <div class="card">
        <div class="card-inner">
          <h3>Products</h3>
          <span class="material-icons-outlined">inventory_2</span>
        </div>
        <h1 id="totalProducts"><?= number_format($totalProducts) ?></h1>
      </div>

      <div class="card">
        <div class="card-inner">
          <h3>Customers</h3>
          <span class="material-icons-outlined">group</span>
        </div>
        <h1 id="totalCustomersCard"><?= number_format($totalCustomers) ?></h1>
      </div>
    </div>

    <!-- Customer Insights -->
<div class="customer-insights">
  <h3>Customer Insights</h3>
  <div class="insights-grid">
    <div class="insight-item">
      <h4>Total Customers</h4>
      <p id="totalCustomers" class="loading-value"><?= number_format($totalUsers) ?></p>
      <span class="insight-label">Registered users</span>
    </div>
    
    <div class="insight-item">
      <h4>New This Month</h4>
      <p id="newCustomers" class="loading-value"><?= number_format($newUsers) ?></p>
      <span class="insight-label">New registrations</span>
    </div>
    
    <div class="insight-item">
      <h4>Returning Rate</h4>
      <p id="returningRate" class="loading-value"><?= $returningRate ?>%</p>
      <span class="insight-label">Customer retention</span>
    </div>
  </div>
</div>

    <!-- Recent Activity Section -->
    <div class="customer-insights" style="margin-top: 24px;">
      <h3>Recent Activity</h3>
      <div class="insights-grid">
        <div class="insight-item">
          <h4>Orders Today</h4>
          <p id="ordersToday"><?= number_format($ordersToday) ?></p>
          <span class="insight-label">+12% from yesterday</span>
        </div>
        
        <div class="insight-item">
          <h4>Revenue Today</h4>
          <p id="revenueToday">₱<?= number_format($revenueToday, 2) ?></p>
          <span class="insight-label">+8% from yesterday</span>
        </div>
        
        <div class="insight-item">
          <h4>Pending Orders</h4>
          <p id="pendingOrders"><?= number_format($pendingOrders) ?></p>
          <span class="insight-label">Awaiting processing</span>
        </div>
      </div>
    </div>

  </section>
</main>

  </div>

  <script src="common.js"></script>
  <script src="dashboard.js?v=<?= time() ?>"></script>

</body>
</html>