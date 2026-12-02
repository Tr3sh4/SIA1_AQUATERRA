<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// Get user info from session
$userName = $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'Admin';
$userEmail = $_SESSION['email'] ?? 'admin@example.com';

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "store_db";

require_once __DIR__ . '/../config/db_connect.php';
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Fetch all products
$sql = "SELECT id, name, category, subcategory, stock FROM products ORDER BY id DESC";
$result = $conn->query($sql);

// Fetch unique categories and subcategories for filters
$category_result = $conn->query("SELECT DISTINCT category FROM products ORDER BY category ASC");
$subcategory_result = $conn->query("SELECT DISTINCT subcategory FROM products ORDER BY subcategory ASC");

// Prepare category and subcategory arrays for PHP loop
$categories = $category_result->fetch_all(MYSQLI_ASSOC);
$subcategories = $subcategory_result->fetch_all(MYSQLI_ASSOC);

// Check for and unset any leftover session messages if the JS failed to clear them, 
// though the AJAX approach mostly bypasses this need.
if (isset($_SESSION['success_message'])) unset($_SESSION['success_message']);
if (isset($_SESSION['error_message'])) unset($_SESSION['error_message']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Inventory Management - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet" />
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="inventory.css?v=<?= time() ?>">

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

      <?php include __DIR__ . '/includes/notification_panel.php'; ?>

      <div id="profile-dropdown-alt" class="dropdown-menu">
        <ul>
          <li><a href="profile_admin.php"><span class="material-icons-outlined">person</span> My Profile</a></li>
          <li><a href="accountsettings.php"><span class="material-icons-outlined">settings</span> Account Settings</a></li>
          <li><a href="logout.php"><span class="material-icons-outlined">logout</span> Log Out</a></li>
        </ul>
      </div>
    </header>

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
        <li class="sidebar-list-item active"><a href="inventory.php"><span class="material-icons-outlined">leaderboard</span> Inventory</a></li>
        <li class="sidebar-list-item"><a href="orders.php"><span class="material-icons-outlined">shopping_cart</span> Orders</a></li>
        <li class="sidebar-list-item"><a href="users.php"><span class="material-icons-outlined">group</span> Users</a></li>
        <li class="sidebar-list-item"><a href="reviews.php"><span class="material-icons-outlined">rate_review</span> Reviews</a></li>
        <li class="sidebar-list-item"><a href="reports.php"><span class="material-icons-outlined">bar_chart</span> Reports</a></li>
        <li class="sidebar-list-item"><a href="cms.php"><span class="material-icons-outlined">web</span> CMS</a></li>
        <li class="sidebar-list-item"><a href="settings.php"><span class="material-icons-outlined">settings</span> Settings</a></li>
      </ul>
    </aside>

        <main class="main-container fade-in-up">
            <div class="inventory-wrapper">
                <div id="successAlert" class="alert alert-success">
                    <span class="material-icons-outlined">check_circle</span>
                    <span>Inventory updated successfully!</span>
                </div>

                <div id="errorAlert" class="alert alert-error">
                    <span class="material-icons-outlined">error</span>
                    <span>An error occurred. Please try again.</span>
                </div>

                <div class="inventory-header">
                    <h2>Inventory Management</h2>
                    <p>Track your product stock levels and manage inventory from this section. Monitor stock status and update quantities efficiently.</p>
                </div>

                <div class="filter-bar-container">
                    <div class="filter-header">
                        <div class="filter-controls">
                            <div class="filter-group">
                                <label for="inventorySearch">Search Products</label>
                                <input type="text" id="inventorySearch" class="search-input" placeholder="Search by name, category..." onkeyup="filterTable()">
                            </div>
                            
                            <div class="filter-group">
                                <label for="categoryFilter">Category</label>
                                <select id="categoryFilter" class="filter-select" onchange="filterTable()">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                                            <?php echo htmlspecialchars($cat['category']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label for="subcategoryFilter">Subcategory</label>
                                <select id="subcategoryFilter" class="filter-select" onchange="filterTable()">
                                    <option value="">All Subcategories</option>
                                    <?php foreach ($subcategories as $subcat): ?>
                                        <?php if (!empty($subcat['subcategory'])): ?>
                                            <option value="<?php echo htmlspecialchars($subcat['subcategory']); ?>">
                                                <?php echo htmlspecialchars($subcat['subcategory']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-group">
                                <label for="statusFilter">Stock Status</label>
                                <select id="statusFilter" class="filter-select" onchange="filterTable()">
                                    <option value="">All Statuses</option>
                                    <option value="instock">In Stock</option>
                                    <option value="lowstock">Low Stock</option>
                                    <option value="outofstock">Out of Stock</option>
                                </select>
                            </div>
                        </div>
                        
                        <button class="btn-reset" onclick="resetFilters()">
                            <span class="material-icons-outlined">refresh</span>
                            Reset
                        </button>
                    </div>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Subcategory</th>
                                <th>Stock Level</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <?php 
                            $has_products = $result && $result->num_rows > 0;
                            if ($has_products): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr 
                                        data-category="<?php echo htmlspecialchars($row['category']); ?>"
                                        data-subcategory="<?php echo htmlspecialchars($row['subcategory']); ?>"
                                        data-stock="<?php echo $row['stock']; ?>"
                                        data-product-id="<?php echo $row['id']; ?>"
                                    >
                                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                                        <td><?php echo htmlspecialchars($row['subcategory'] ?: '-'); ?></td>
                                        <td><strong><?php echo $row['stock']; ?></strong></td>
                                        <td>
                                            <?php
                                                // Stock logic based on your initial code
                                                if ($row['stock'] == 0) {
                                                    echo "<span class='status-badge status-out'>Out of Stock</span>";
                                                } elseif ($row['stock'] <= 5) { // Low Stock threshold
                                                    echo "<span class='status-badge status-low'>Low Stock</span>";
                                                } else {
                                                    echo "<span class='status-badge status-in'>In Stock</span>";
                                                }
                                            ?>
                                        </td>
                                        <td>
                                            <button class="btn-edit" onclick="openEditModal(
                                                <?php echo $row['id']; ?>,
                                                '<?php echo htmlspecialchars($row['name'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['category'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['subcategory'], ENT_QUOTES); ?>',
                                                <?php echo $row['stock']; ?>
                                            )">
                                                <span class="material-icons-outlined" style="font-size: 16px;">edit</span>
                                                Edit
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr id="no-products-row">
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <span class="material-icons-outlined">inventory_2</span>
                                            <p>No products found in inventory</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div id="editInventoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Update Product Stock</h3>
                <button class="close-btn-modal" onclick="closeModal('editInventoryModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editInventoryForm" method="POST" action="update_inventory.php">
                    <div class="form-group">
                        <label class="form-label" for="inventoryProductName">Product Name</label>
                        <input type="text" id="inventoryProductName" name="inventoryProductName" class="form-input-readonly" readonly />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="inventoryProductCategory">Category</label>
                        <input type="text" id="inventoryProductCategory" name="inventoryProductCategory" class="form-input-readonly" readonly />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="inventoryProductStock">New Stock Level</label>
                        <input type="number" id="inventoryProductStock" name="inventoryProductStock" class="form-input" min="0" required />
                    </div>

                    <input type="hidden" id="inventoryProductId" name="inventoryProductId" />

                    <button type="submit" class="btn-submit">
                        <span class="material-icons-outlined" style="font-size: 20px;">save</span>
                        Update Stock
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="sidebar-overlay" onclick="closeSidebar()"></div>

    <script src="common.js"></script> 
    <script src="inventory.js?v=<?= time() ?>"></script>
    
</body>
</html>

<?php $conn->close(); ?>