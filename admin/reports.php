<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// Get user info
$userName = $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'Admin';
$userEmail = $_SESSION['email'] ?? 'admin@example.com';

// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "store_db";

require_once __DIR__ . '/../config/db_connect.php';
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// --- TOTAL REVENUE ---
$res = $conn->query("
    SELECT SUM(oi.quantity * p.price) AS totalRevenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN products p ON oi.product_id = p.id
    WHERE o.status = 'Delivered'
");
$totalRevenue = $res->fetch_assoc()['totalRevenue'] ?? 0;

// --- TOTAL PRODUCTS SOLD ---
$res = $conn->query("
    SELECT SUM(oi.quantity) AS totalProductsSold
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Delivered'
");
$totalProductsSold = $res->fetch_assoc()['totalProductsSold'] ?? 0;

// --- TOP SELLER ---
$res = $conn->query("
    SELECT p.name AS product_name, SUM(oi.quantity) AS total_sold
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN products p ON oi.product_id = p.id
    WHERE o.status = 'Delivered'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 1
");
$topSellerRow = $res->fetch_assoc();
$topSeller = $topSellerRow['product_name'] ?? 'N/A';

// --- AVERAGE ORDER VALUE ---
$res = $conn->query("
    SELECT SUM(oi.quantity * p.price)/COUNT(DISTINCT o.id) AS avgOrderValue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN products p ON oi.product_id = p.id
    WHERE o.status = 'Delivered'
");
$avgOrderValue = $res->fetch_assoc()['avgOrderValue'] ?? 0;

// --- CHART DATA ---

// Monthly sales (last 12 months)
$monthlySales = array_fill(1, 12, 0);
$res = $conn->query("
    SELECT MONTH(o.order_date) AS month, SUM(oi.quantity) AS total
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Delivered'
    AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)
    GROUP BY MONTH(o.order_date)
");
while ($row = $res->fetch_assoc()) {
    $monthlySales[(int)$row['month']] = (int)$row['total'];
}
ksort($monthlySales); // ensure order Jan-Dec
$monthlySales = array_values($monthlySales); // reindex 0-11

// Weekly sales (last 7 weeks)
$weeklySales = array_fill(1, 7, 0);
$res = $conn->query("
    SELECT WEEK(o.order_date, 1) AS weekNum, SUM(oi.quantity) AS total
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Delivered'
    AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 7 WEEK)
    GROUP BY WEEK(o.order_date, 1)
");
while ($row = $res->fetch_assoc()) {
    $weeklySales[(int)$row['weekNum'] % 7] = (int)$row['total'];
}
$weeklySales = array_values($weeklySales);

// Daily sales (last 30 days)
$dailySales = array_fill(0, 30, 0);
$res = $conn->query("
    SELECT DAY(o.order_date) AS day, SUM(oi.quantity) AS total
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Delivered'
    AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DATE(o.order_date)
");
while ($row = $res->fetch_assoc()) {
    $dailySales[(int)$row['day'] - 1] = (int)$row['total'];
}
$dailySales = array_values($dailySales);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sales & Analytics - Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet" />
  <link rel="stylesheet" href="style.css?v=<?= time() ?>">
  <link rel="stylesheet" href="reports.css?v=<?= time() ?>">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

    <!-- ===== MAIN CONTENT ===== -->
    <main class="main-container">
      <section id="reports-content" class="content-section active">
        <div class="reports-header">
          <h2>SALES & ANALYTICS</h2>
          <p>Access key sales data and performance metrics. Reports include total revenue and top-selling products.</p>
        </div>

        <!-- Summary Cards -->
        <div class="main-cards">
          <div class="card">
            <div class="card-inner">
              <h3>TOTAL REVENUE</h3>
              <span class="material-icons-outlined">trending_up</span>
            </div>
            <h1>₱<?= number_format($totalRevenue, 0) ?></h1>
          </div>
          <div class="card">
            <div class="card-inner">
              <h3>AVG ORDER VALUE</h3>
              <span class="material-icons-outlined">monetization_on</span>
            </div>
            <h1>₱<?= number_format($avgOrderValue, 2) ?></h1>
          </div>
          <div class="card">
            <div class="card-inner">
              <h3>TOP SELLER</h3>
              <span class="material-icons-outlined">star_rate</span>
            </div>
            <h1><?= htmlspecialchars($topSeller) ?></h1>
          </div>
          <div class="card">
            <div class="card-inner">
              <h3>TOTAL PRODUCTS SOLD</h3>
              <span class="material-icons-outlined">shopping_basket</span>
            </div>
            <h1 id="total-products-sold"><?= number_format($totalProductsSold) ?></h1>
          </div>
        </div>

        <!-- View Switch Buttons -->
        <div class="view-buttons">
          <button class="view-btn active" onclick="switchView('monthly')">
            <span class="material-icons-outlined" style="font-size: 18px;">calendar_month</span>
            Monthly
          </button>
          <button class="view-btn" onclick="switchView('weekly')">
            <span class="material-icons-outlined" style="font-size: 18px;">date_range</span>
            Weekly
          </button>
          <button class="view-btn" onclick="switchView('daily')">
            <span class="material-icons-outlined" style="font-size: 18px;">today</span>
            Daily
          </button>
        </div>

        <!-- Monthly Chart -->
        <div id="monthly-view" class="chart-container">
          <h3>Sales Over Last 12 Months</h3>
          <canvas id="salesChart"></canvas>
        </div>

        <!-- Weekly Chart -->
        <div id="weekly-view" class="chart-container" style="display:none;">
          <h3>Weekly Sales (Last 7 Weeks)</h3>
          <canvas id="weeklySalesChart"></canvas>
        </div>

        <!-- Daily Chart -->
        <div id="daily-view" class="chart-container" style="display:none;">
          <h3>Daily Sales (Last 30 Days)</h3>
          <canvas id="dailySalesChart"></canvas>
        </div>
      </section>
    </main>
  </div>

  <script src="common.js"></script>
  <script src="reports.js"></script>

  <script>
    // Pass PHP data into JS
    const monthlyData = <?= json_encode($monthlySales) ?>;
    const weeklyData = <?= json_encode($weeklySales) ?>;
    const dailyData = <?= json_encode($dailySales) ?>;

    // Get computed styles for theming
    const styles = getComputedStyle(document.documentElement);
    const primaryColor = styles.getPropertyValue('--blue').trim();
    const textColor = styles.getPropertyValue('--text-color').trim();
    const borderColor = styles.getPropertyValue('--border-color').trim();

    // Chart defaults
    Chart.defaults.color = textColor;
    Chart.defaults.borderColor = borderColor;

    // ====== Chart.js: Monthly Sales ======
    const monthlyCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(monthlyCtx, {
      type: 'line',
      data: {
        labels: ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"],
        datasets: [{
          label: "Sales (units)",
          data: monthlyData,
          borderColor: primaryColor,
          backgroundColor: primaryColor + '33',
          fill: true,
          tension: 0.4,
          pointBackgroundColor: primaryColor,
          pointBorderColor: '#fff',
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { 
            display: true, 
            position: 'top',
            labels: {
              padding: 20,
              usePointStyle: true
            }
          },
          tooltip: { 
            mode: 'index', 
            intersect: false,
            backgroundColor: 'rgba(0, 0, 0, 0.8)',
            padding: 12,
            cornerRadius: 8
          }
        },
        scales: {
          y: { 
            beginAtZero: true, 
            grid: { color: borderColor }
          },
          x: { 
            grid: { display: false }
          }
        }
      }
    });

    // ====== Weekly Chart ======
    const weeklyCtx = document.getElementById('weeklySalesChart').getContext('2d');
    new Chart(weeklyCtx, {
      type: 'bar',
      data: {
        labels: ["Week 1","Week 2","Week 3","Week 4","Week 5","Week 6","Week 7"],
        datasets: [{
          label: "Sales (units)",
          data: weeklyData,
          backgroundColor: primaryColor,
          borderRadius: 8,
          borderSkipped: false
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { 
            display: true, 
            position: 'top',
            labels: {
              padding: 20,
              usePointStyle: true
            }
          },
          tooltip: {
            backgroundColor: 'rgba(0, 0, 0, 0.8)',
            padding: 12,
            cornerRadius: 8
          }
        },
        scales: {
          y: { 
            beginAtZero: true, 
            grid: { color: borderColor }
          },
          x: { 
            grid: { display: false }
          }
        }
      }
    });

    // ====== Daily Chart ======
    const dailyCtx = document.getElementById('dailySalesChart').getContext('2d');
    new Chart(dailyCtx, {
      type: 'line',
      data: {
        labels: Array.from({length: 30}, (_, i) => `Day ${i+1}`),
        datasets: [{
          label: "Sales (units)",
          data: dailyData,
          borderColor: '#f59e0b',
          backgroundColor: 'rgba(245,158,11,0.2)',
          fill: true,
          tension: 0.4,
          pointBackgroundColor: '#f59e0b',
          pointBorderColor: '#fff',
          pointBorderWidth: 2,
          pointRadius: 3,
          pointHoverRadius: 5
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { 
            display: true, 
            position: 'top',
            labels: {
              padding: 20,
              usePointStyle: true
            }
          },
          tooltip: { 
            mode: 'index', 
            intersect: false,
            backgroundColor: 'rgba(0, 0, 0, 0.8)',
            padding: 12,
            cornerRadius: 8
          }
        },
        scales: {
          y: { 
            beginAtZero: true, 
            grid: { color: borderColor }
          },
          x: { 
            grid: { display: false }
          }
        }
      }
    });

    // ====== Switch View Function ======
    function switchView(view) {
      document.getElementById("monthly-view").style.display = (view === "monthly") ? "block" : "none";
      document.getElementById("weekly-view").style.display = (view === "weekly") ? "block" : "none";
      document.getElementById("daily-view").style.display = (view === "daily") ? "block" : "none";
      document.querySelectorAll(".view-btn").forEach(btn => btn.classList.remove("active"));
      event.target.closest('.view-btn').classList.add("active");
    }

            // Profile dropdown toggle
    document.getElementById('profile-icon').addEventListener('click', function(e) {
        e.stopPropagation();
        const dropdown = document.getElementById('profileDropdown');
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('profileDropdown');
        if (!e.target.closest('#profile-icon') && !e.target.closest('#profileDropdown')) {
            dropdown.style.display = 'none';
        }
    });
  </script>
</body>
</html>