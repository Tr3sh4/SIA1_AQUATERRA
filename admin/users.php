<?php
session_start();

// --- Redirect if not logged in ---
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// --- Database connection ---
$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if ($conn->connect_error) die("Database connection failed: " . $conn->connect_error);

// Database connection
require_once 'db_connection.php';

$userId = $_SESSION['userId'] ?? 0;

// Get user name from session with fallback
$userName = $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'Admin';
$userEmail = $_SESSION['email'] ?? 'admin@example.com';

// --- Fetch all users including role ---
$sql = "SELECT id, first_name, last_name, email, role, status, created_at FROM users";
$result = $conn->query($sql);
$users = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) $users[] = $row;
}
$conn->close();

$availableRoles = ['Admin', 'Staff', 'User'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>User Management - Admin Panel</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="users.css?v=<?= time() ?>">

</head>
<body>
<div class="grid-container">

    <header class="header">
        <div class="menu-icon" onclick="openSidebar()"><span class="material-icons-outlined">menu</span></div>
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

    <aside id="sidebar">
        <div class="sidebar-title">
            <div class="sidebar-brand"><span class="material-icons-outlined">storefront</span> Admin Panel</div>
            <span class="material-icons-outlined close-icon" onclick="closeSidebar()">close</span>
        </div>
        <ul class="sidebar-list">
            <li class="sidebar-list-item"><a href="dashboard.php"><span class="material-icons-outlined">dashboard</span> Dashboard</a></li>
            <li class="sidebar-list-item"><a href="products_admin.php"><span class="material-icons-outlined">inventory_2</span> Product</a></li>
            <li class="sidebar-list-item"><a href="inventory.php"><span class="material-icons-outlined">leaderboard</span> Inventory</a></li>
            <li class="sidebar-list-item"><a href="orders.php"><span class="material-icons-outlined">shopping_cart</span> Orders</a></li>
            <li class="sidebar-list-item active"><a href="users.php"><span class="material-icons-outlined">group</span> Users</a></li>
            <li class="sidebar-list-item"><a href="reviews.php"><span class="material-icons-outlined">rate_review</span> Reviews</a></li>
            <li class="sidebar-list-item"><a href="reports.php"><span class="material-icons-outlined">bar_chart</span> Reports</a></li>
            <li class="sidebar-list-item"><a href="cms.php"><span class="material-icons-outlined">web</span> CMS</a></li>
            <li class="sidebar-list-item"><a href="settings.php"><span class="material-icons-outlined">settings</span> Settings</a></li>
        </ul>
    </aside>

    <main class="main-container">
        <section class="content-section active">
            <!-- Page Header -->
            <div class="page-header">
                <div class="main-title">
          <h2>USER MANAGEMENT</h2>
        </div>
                <p>Manage customer accounts, view user details, and control account access.</p>
            </div>

            <!-- Action Bar -->
            <div class="action-bar">
                <div class="search-box">
                    <span class="material-icons-outlined" style="color: var(--text-muted);">search</span>
                    <input type="text" id="searchInput" placeholder="Search users by name or email..." onkeyup="searchUsers()">
                </div>
                <button class="btn-primary" onclick="openCreateUserModal()">
                    <span class="material-icons-outlined" style="font-size: 20px;">add_circle</span>
                    Create New User
                </button>
            </div>

            <!-- Data Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        <?php foreach ($users as $user): ?>
                        <tr id="userRow<?= $user['id'] ?>">
                            <td><strong>#<?= $user['id'] ?></strong></td>
                            <td><?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <div class="role-cell">
                                    <span class="role-badge" id="roleBadge<?= $user['id'] ?>"><?= htmlspecialchars($user['role']) ?></span>
                                    <select class="role-select" data-id="<?= $user['id'] ?>" data-current="<?= htmlspecialchars($user['role']) ?>">
                                        <?php foreach ($availableRoles as $roleOption): ?>
                                            <option value="<?= $roleOption ?>" <?= $roleOption === $user['role'] ? 'selected' : '' ?>>
                                                <?= $roleOption ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </td>
                            <td id="status<?= $user['id'] ?>">
                                <span class="status-badge status-<?= strtolower($user['status']) ?>">
                                    <?= $user['status'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-view view-btn"
                                            data-id="<?= $user['id'] ?>"
                                            data-first="<?= htmlspecialchars($user['first_name']) ?>"
                                            data-last="<?= htmlspecialchars($user['last_name']) ?>"
                                            data-email="<?= htmlspecialchars($user['email']) ?>"
                                            data-role="<?= htmlspecialchars($user['role']) ?>"
                                            data-status="<?= htmlspecialchars($user['status']) ?>"
                                            data-created="<?= htmlspecialchars($user['created_at']) ?>">
                                        <span class="material-icons-outlined" style="font-size: 16px;">visibility</span>
                                        View
                                    </button>
                                    <button class="btn-action <?= $user['status']==='Active'?'btn-suspend':'btn-unsuspend' ?> suspend-btn" 
                                            data-id="<?= $user['id'] ?>">
                                        <span class="material-icons-outlined" style="font-size: 16px;">
                                            <?= $user['status']==='Active'?'block':'check_circle' ?>
                                        </span>
                                        <?= $user['status']==='Active'?'Suspend':'Unsuspend' ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- View User Modal -->
<div id="viewUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>User Details</h3>
            <button class="close-btn" onclick="closeModal('viewUserModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="userDetailsContent" class="user-details-grid"></div>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div id="createUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create New User</h3>
            <button class="close-btn" onclick="closeModal('createUserModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="createMessage" class="alert"></div>
            
            <form id="createUserForm" action="create_user.php" method="POST">
                <div class="form-group">
                    <label class="form-label" for="first_name">First Name</label>
                    <input class="form-input" type="text" id="first_name" name="first_name" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="last_name">Last Name</label>
                    <input class="form-input" type="text" id="last_name" name="last_name" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input class="form-input" type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select" id="role" name="role" required>
                        <?php foreach ($availableRoles as $roleOption): ?>
                            <option value="<?= $roleOption ?>"><?= $roleOption ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%;">
                    <span class="material-icons-outlined" style="font-size: 20px;">person_add</span>
                    Create User Account
                </button>
            </form>
        </div>
    </div>
</div>

<script src="users.js?v=<?= time() ?>"></script>

</body>
</html>