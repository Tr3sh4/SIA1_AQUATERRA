<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "store_db";

require_once __DIR__ . '/../config/db_connect.php';
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Get user info
$userName = $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'Admin';
$userEmail = $_SESSION['email'] ?? 'admin@example.com';

// Fetch all products
$sql = "SELECT * FROM products ORDER BY id DESC";
$result = $conn->query($sql);

// Fetch unique categories
$category_result = $conn->query("SELECT DISTINCT category FROM products ORDER BY category ASC");
$categories = [];
if ($category_result && $category_result->num_rows > 0) {
    while ($cat_row = $category_result->fetch_assoc()) {
        $categories[] = htmlspecialchars($cat_row['category']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Product Management - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet" />
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="products_admin.css?v=<?= time() ?>">
</head>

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

    <?php include __DIR__ . '/includes/notification_panel.php'; ?>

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

    <!--Main Content-->
        <main class="main-container fade-in-up">
            <section id="products-content" class="content-section active">
                <!-- Page Header -->
                <div class="main-title">
                    <h2>PRODUCT MANAGEMENT</h2>
                </div>
                <p class="content-description">Manage your store inventory, add new products, and update product information efficiently.</p>

                <!-- Filter Section -->
                <div class="filter-container">
                    <div class="filter-header">
                        <h3>
                            <span class="material-icons-outlined">filter_list</span>
                            Filter Products
                        </h3>
                        <button class="add-product-btn" onclick="openModal('addProductModal')">
                            <span class="material-icons-outlined">add</span>
                            Add New Product
                        </button>
                    </div>
                    
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label for="productSearch">Search Product</label>
                            <input 
                                type="text" 
                                id="productSearch" 
                                class="filter-input" 
                                placeholder="Search by name or category..." 
                                onkeyup="filterTable()"
                            >
                        </div>
                        
                        <div class="filter-group">
                            <label for="categoryFilter">Category</label>
                            <select id="categoryFilter" class="filter-select" onchange="filterTable()">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="statusFilter">Status</label>
                            <select id="statusFilter" class="filter-select" onchange="filterTable()">
                                <option value="">All Statuses</option>
                                <option value="active">Active</option>
                                <option value="deactivated">Deactivated</option>
                            </select>
                        </div>
                        
                        <button class="reset-btn" onclick="resetFilters()" title="Reset Filters">
                            <span class="material-icons-outlined">refresh</span>
                        </button>
                    </div>
                </div>

                <!-- Products Table -->
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): 
                                    // Image path logic
                                    $image_name = htmlspecialchars($row['image']);
                                    if (!empty($image_name)) {
                                        if (filter_var($image_name, FILTER_VALIDATE_URL) || 
                                            stripos($image_name, 'http://') === 0 || 
                                            stripos($image_name, 'https://') === 0) {
                                            $imagePath = $image_name;
                                        } else {
                                            $imagePath = "uploads/" . $image_name;
                                        }
                                    } else {
                                        $imagePath = null;
                                    }
                                    
                                    // Status logic
                                    $is_active = (int)($row['status'] ?? 1) === 1;
                                    $status_text = $is_active ? 'Active' : 'Deactivated';
                                    $status_class = $is_active ? 'status-delivered' : 'status-cancelled';
                                    $action_text = $is_active ? 'Deactivate' : 'Reactivate';
                                    $action_class = $is_active ? 'deactivate' : 'reactivate';
                                    $action_icon = $is_active ? 'block' : 'check_circle';
                                    
                                    // Stock level logic
                                    $stock = $row['stock'];
                                    $stock_class = $stock > 50 ? 'stock-high' : ($stock > 20 ? 'stock-medium' : 'stock-low');
                                ?>
                                    <tr 
                                        data-category="<?php echo htmlspecialchars($row['category']); ?>"
                                        data-status="<?php echo $is_active ? 'active' : 'deactivated'; ?>"
                                    >
                                        <td>
                                            <?php if ($imagePath): ?>
                                                <img 
                                                    src="<?php echo $imagePath; ?>" 
                                                    class="product-thumbnail" 
                                                    alt="<?php echo htmlspecialchars($row['name']); ?>" 
                                                    title="Click to zoom"
                                                >
                                            <?php else: ?>
                                                <div class="no-image">No Image</div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                                        <td class="price-cell">₱<?php echo number_format($row['price'], 2); ?></td>
                                        <td class="<?php echo $stock_class; ?>"><?php echo $stock; ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td class="action-cell">
                                            <button 
                                                class="action-button edit"
                                                onclick="openEditModal(
                                                    <?php echo $row['id']; ?>,
                                                    '<?php echo addslashes(htmlspecialchars($row['name'])); ?>',
                                                    '<?php echo addslashes(htmlspecialchars($row['category'])); ?>',
                                                    '<?php echo addslashes(htmlspecialchars($row['subcategory'] ?? '')); ?>',
                                                    <?php echo $row['price']; ?>,
                                                    <?php echo $row['stock']; ?>,
                                                    `<?php echo addslashes(htmlspecialchars($row['description'])); ?>`
                                                )"
                                            >
                                                <span class="material-icons-outlined">edit</span>
                                                Edit
                                            </button>
                                            <button 
                                                class="action-button <?php echo $action_class; ?>" 
                                                onclick="confirmStatusChange(<?php echo $row['id']; ?>, '<?php echo $action_text; ?>')"
                                            >
                                                <span class="material-icons-outlined"><?php echo $action_icon; ?></span>
                                                <?php echo $action_text; ?>
                                            </button>
                                            <button 
                                                class="action-button delete" 
                                                onclick="confirmDelete(<?php echo $row['id']; ?>)"
                                            >
                                                <span class="material-icons-outlined">delete</span>
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr class="empty-state-row" id="no-products-row">
                                    <td colspan="7">
                                        <span class="material-icons-outlined">inventory_2</span>
                                        <div>No products found</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- ============================================
         MODALS
         ============================================ -->
    
    <!-- Add Product Modal -->
    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('addProductModal')">&times;</span>
            <h3>Add New Product</h3>
            <form action="add_product.php" method="POST" enctype="multipart/form-data">
                <div>
                    <label>Product Name</label>
                    <input type="text" name="name" required placeholder="Enter product name">
                </div>

                <div>
                    <label>Category</label>
                    <input type="text" name="category" required placeholder="e.g., Electronics, Clothing">
                </div>

                <div>
                    <label>Subcategory</label>
                    <input type="text" name="subcategory" placeholder="e.g., Smartphones, T-Shirts">
                </div>

                <div>
                    <label>Price (₱)</label>
                    <input type="number" step="0.01" name="price" required placeholder="0.00">
                </div>

                <div>
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" required placeholder="0">
                </div>

                <div>
                    <label>Description</label>
                    <textarea name="description" rows="4" placeholder="Enter product description..."></textarea>
                </div>

                <div>
                    <label>Product Image</label>
                    <input type="file" name="image" accept="image/*">
                </div>

                <button type="submit">
                    <span class="material-icons-outlined">save</span>
                    Save Product
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('editProductModal')">&times;</span>
            <h3>Edit Product</h3>
            <form action="update_product.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" id="editProductId">
                
                <div>
                    <label>Product Name</label>
                    <input type="text" name="name" id="editProductName" required>
                </div>

                <div>
                    <label>Category</label>
                    <input type="text" name="category" id="editProductCategory" required>
                </div>

                <div>
                    <label>Subcategory</label>
                    <input type="text" name="subcategory" id="editProductSubcategory">
                </div>

                <div>
                    <label>Price (₱)</label>
                    <input type="number" step="0.01" name="price" id="editProductPrice" required>
                </div>

                <div>
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" id="editProductStock" required>
                </div>

                <div>
                    <label>Description</label>
                    <textarea name="description" id="editProductDescription" rows="4"></textarea>
                </div>

                <div>
                    <label>Upload New Image (Optional)</label>
                    <input type="file" name="image" accept="image/*">
                </div>

                <button type="submit">
                    <span class="material-icons-outlined">update</span>
                    Update Product
                </button>
            </form>
        </div>
    </div>

    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" onclick="closeSidebar()"></div>

    <!-- ============================================
         JAVASCRIPT
         ============================================ -->
    <script src="common.js"></script>
    <script src="products.js?v=<?= time() ?>"></script>

</body>
</html>

<?php $conn->close(); ?>