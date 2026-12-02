<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
  header("Location: login.php");
  exit;
}

// Fetch user data
$user = [
  'name' => $_SESSION['first_name'] ?? 'Admin',
  'email' => $_SESSION['email'] ?? 'admin@example.com',
  'role' => 'Administrator',
  'theme' => $_SESSION['theme'] ?? 'dark',
  'language' => 'en',
  'timezone' => 'Asia/Manila',
  'date_format' => 'MM/DD/YYYY',
  'time_format' => '12h',
  'email_notifications' => true,
  'order_notifications' => true,
  'low_stock_alerts' => true,
  'marketing_emails' => false,
  'two_factor_enabled' => false,
  'login_alerts' => true,
  'session_timeout' => '30',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Settings - Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
  <style>
/* Root Variables */
:root {
    --main-bg: #0f1117;
    --card-bg: #1a1d29;
    --card-hover: #20232e;
    --modal-bg-dark: #13151f;
    --text-color: #e4e6eb;
    --text-secondary: #8b8d98;
    --text-muted: #5f6368;
    --border-color: #2d3139;
    --blue: #3b82f6;
    --blue-hover: #2563eb;
    --input-bg: #1e2028;
    --action-success: #10b981;
    --action-warning: #f59e0b;
    --action-danger: #ef4444;
    --action-info: #06b6d4;
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.3);
    --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.4);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.5);
    --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --gradient-success: linear-gradient(135deg, #10b981 0%, #059669 100%);
    --gradient-warning: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    --gradient-info: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
    --sidebar-width: 260px;
    --header-height: 70px;
}

body.light-mode {
    --main-bg: #f3f4f6;
    --card-bg: #ffffff;
    --card-hover: #f9fafb;
    --modal-bg-dark: #ffffff;
    --text-color: #111827;
    --text-secondary: #6b7280;
    --text-muted: #9ca3af;
    --border-color: #e5e7eb;
    --input-bg: #f9fafb;
    --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background: var(--main-bg);
    color: var(--text-color);
    transition: background 0.3s ease;
    overflow: hidden;
}

/* ============================================
   GRID LAYOUT
   ============================================ */

.grid-container {
    display: grid;
    grid-template-columns: var(--sidebar-width) 1fr;
    grid-template-rows: var(--header-height) 1fr;
    grid-template-areas:
        'sidebar header'
        'sidebar main';
    height: 100vh;
    overflow: hidden;
}

/* ============================================
   HEADER / NAVBAR
   ============================================ */

.header {
    grid-area: header;
    height: var(--header-height);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 30px;
    background: var(--card-bg);
    border-bottom: 1px solid var(--border-color);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    position: relative;
    z-index: 100;
}

.menu-icon {
    display: none;
    cursor: pointer;
    padding: 10px;
    border-radius: 10px;
    transition: all 0.2s ease;
}

.menu-icon:hover {
    background: var(--card-hover);
}

.menu-icon span {
    font-size: 28px;
    color: var(--text-color);
}

/* Header Left - Search */
.header-left {
    flex: 1;
    display: flex;
    align-items: center;
    max-width: 500px;
}

.header-left input {
    width: 100%;
    padding: 12px 16px 12px 44px;
    border-radius: 12px;
    border: 1px solid var(--border-color);
    background: var(--input-bg);
    color: var(--text-color);
    font-size: 14px;
    font-family: inherit;
    transition: all 0.2s ease;
}

.header-left input:focus {
    outline: none;
    border-color: var(--blue);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.header-left input::placeholder {
    color: var(--text-muted);
}

/* Header Right - Actions */
.header-right {
    display: flex;
    align-items: center;
    gap: 8px;
}

.header-icon {
    position: relative;
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border-radius: 12px;
    transition: all 0.2s ease;
    background: transparent;
}

.header-icon:hover {
    background: var(--card-hover);
    transform: translateY(-2px);
}

.header-icon span {
    font-size: 24px;
    color: var(--text-color);
}

.notification-badge {
    position: absolute;
    top: 6px;
    right: 6px;
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    font-size: 10px;
    font-weight: 700;
    min-width: 18px;
    height: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    padding: 0 5px;
    border: 2px solid var(--card-bg);
    animation: pulse-badge 2s infinite;
}

@keyframes pulse-badge {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

/* Dropdown Menus */
.dropdown-menu {
    display: none;
    position: absolute;
    right: 30px;
    top: 85px;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    box-shadow: var(--shadow-lg);
    min-width: 280px;
    z-index: 1001;
    animation: slideDown 0.3s ease;
    overflow: hidden;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dropdown-menu.show {
    display: block;
}

.dropdown-menu-header {
    padding: 16px 20px;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.dropdown-menu-header h4 {
    font-size: 15px;
    font-weight: 600;
    color: var(--text-color);
    margin: 0;
}

.dropdown-menu-header a {
    font-size: 12px;
    color: var(--blue);
    text-decoration: none;
    font-weight: 500;
}

.dropdown-menu-header a:hover {
    text-decoration: underline;
}

.dropdown-menu ul {
    list-style: none;
    padding: 8px;
    margin: 0;
}

.dropdown-menu ul li {
    margin: 0;
}

.dropdown-menu ul li a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    color: var(--text-color);
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s ease;
}

.dropdown-menu ul li a:hover {
    background: var(--card-hover);
    color: var(--blue);
}

.dropdown-menu ul li a span {
    font-size: 20px;
}

/* Notification Items */
#notification-list {
    max-height: 400px;
    overflow-y: auto;
}

#notification-list li {
    border-bottom: 1px solid var(--border-color);
}

#notification-list li:last-child {
    border-bottom: none;
}

.notification-item {
    padding: 16px 20px;
    cursor: pointer;
    transition: background 0.2s ease;
}

.notification-item:hover {
    background: var(--card-hover);
}

.notification-item span {
    display: block;
    font-size: 14px;
    color: var(--text-color);
    margin-bottom: 4px;
}

.notification-item small {
    font-size: 12px;
    color: var(--text-muted);
}

    /* Sidebar Links */
    .sidebar-list-item a {
        color: var(--text-color);
        transition: all 0.2s ease;
    }

    .sidebar-list-item.active a,
    .sidebar-list-item a:hover {
        color: var(--blue);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-secondary);
    }

    .empty-state .material-icons-outlined {
        font-size: 72px;
        opacity: 0.3;
        margin-bottom: 16px;
    }

    .empty-state p {
        font-size: 16px;
        margin-bottom: 8px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }

        .modal-content {
            margin: 10px;
            padding: 24px;
        }

        .data-table {
            font-size: 12px;
        }

        .data-table th,
        .data-table td {
            padding: 12px;
        }
    }

/* Profile Dropdown */
#profileDropdown {
    display: none;
    position: absolute;
    right: 30px;
    top: 85px;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    min-width: 280px;
    z-index: 1001;
    animation: slideDown 0.3s ease;
    overflow: hidden;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dropdown-content {
    padding: 16px;
}

.profile-info {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    border-radius: 12px;
    background: var(--input-bg);
    margin-bottom: 12px;
}

.profile-avatar {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--blue);
    box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
}

.profile-info h4 {
    font-size: 15px;
    font-weight: 600;
    color: var(--text-color);
    margin: 0 0 4px 0;
}

.profile-info p {
    font-size: 13px;
    color: var(--text-secondary);
    margin: 0;
}

#profileDropdown hr {
    border: none;
    border-top: 1px solid var(--border-color);
    margin: 12px 0;
}

#profileDropdown a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    color: var(--text-color);
    text-decoration: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s ease;
    margin-bottom: 4px;
}

#profileDropdown a:hover {
    background: var(--card-hover);
    padding-left: 20px;
    color: var(--blue);
}

#profileDropdown a.logout {
    color: var(--action-danger);
}

#profileDropdown a.logout:hover {
    background: rgba(239, 68, 68, 0.1);
    color: var(--action-danger);
}

#profileDropdown a span {
    font-size: 22px;
}
/* ============================================
   SIDEBAR STYLES
   ============================================ */

#sidebar {
    grid-area: sidebar;
    background: var(--card-bg);
    border-right: 1px solid var(--border-color);
    overflow-y: auto;
    overflow-x: hidden;
    height: 100vh;
    position: sticky;
    top: 0;
    transition: all 0.3s ease;
    z-index: 200;
}

/* Custom Scrollbar */
#sidebar::-webkit-scrollbar {
    width: 6px;
}

#sidebar::-webkit-scrollbar-track {
    background: transparent;
}

#sidebar::-webkit-scrollbar-thumb {
    background: var(--border-color);
    border-radius: 3px;
}

#sidebar::-webkit-scrollbar-thumb:hover {
    background: var(--text-muted);
}

/* Sidebar Title */
.sidebar-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 24px 24px 20px;
    border-bottom: 1px solid var(--border-color);
    position: sticky;
    top: 0;
    background: var(--card-bg);
    z-index: 10;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 20px;
    font-weight: 700;
    color: var(--text-color);
}

.sidebar-brand .material-icons-outlined {
    font-size: 32px;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.close-icon {
    display: none;
    cursor: pointer;
    padding: 8px;
    border-radius: 8px;
    transition: all 0.2s ease;
    color: var(--text-secondary);
}

.close-icon:hover {
    background: var(--card-hover);
    color: var(--action-danger);
    transform: rotate(90deg);
}

/* Sidebar List */
.sidebar-list {
    list-style: none;
    padding: 16px 12px;
    margin: 0;
}

.sidebar-list-item {
    margin-bottom: 4px;
}

.sidebar-list-item a {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 16px;
    color: var(--text-secondary);
    text-decoration: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 500;
    transition: all 0.2s ease;
    position: relative;
    overflow: hidden;
}

.sidebar-list-item a::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 4px;
    background: var(--blue);
    transform: translateX(-4px);
    transition: transform 0.2s ease;
}

.sidebar-list-item a:hover {
    background: var(--card-hover);
    color: var(--text-color);
    padding-left: 20px;
}

.sidebar-list-item a:hover::before {
    transform: translateX(0);
}

.sidebar-list-item.active a {
    background: linear-gradient(90deg, rgba(59, 130, 246, 0.15), transparent);
    color: var(--blue);
    font-weight: 600;
    padding-left: 20px;
}

.sidebar-list-item.active a::before {
    transform: translateX(0);
}

.sidebar-list-item a .material-icons-outlined {
    font-size: 24px;
    flex-shrink: 0;
}

/* Sidebar Divider */
.sidebar-divider {
    height: 1px;
    background: var(--border-color);
    margin: 16px 16px;
}

/* Sidebar Footer */
.sidebar-footer {
    padding: 20px;
    border-top: 1px solid var(--border-color);
    margin-top: auto;
}

.sidebar-footer-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border-radius: 10px;
    background: var(--input-bg);
    font-size: 13px;
    color: var(--text-secondary);
}

.sidebar-footer-item .material-icons-outlined {
    font-size: 20px;
    color: var(--action-success);
}

/* ===== SETTINGS CONTAINER ===== */
.settings-container {
  max-width: 1000px;
  margin: 0 auto;
}

.settings-header {
  margin-bottom: 32px;
}

.settings-header p {
  color: var(--text-secondary);
  font-size: 14px;
  margin-top: 8px;
}

/* Settings Grid */
.settings-grid {
  display: grid;
  gap: 24px;
}

/* Settings Card */
.settings-card {
  background: var(--card-bg);
  border: 1px solid var(--border-color);
  border-radius: 12px;
  overflow: hidden;
  box-shadow: var(--shadow-md);
}

.card-header {
  padding: 20px 24px;
  border-bottom: 1px solid var(--border-color);
  background: var(--card-hover);
  display: flex;
  align-items: center;
  gap: 12px;
}

.card-header .material-icons-outlined {
  font-size: 24px;
  color: var(--blue);
}

.card-header h3 {
  font-size: 16px;
  font-weight: 600;
  color: var(--text-color);
  margin: 0;
}

.card-body {
  padding: 24px;
}

/* Setting Row */
.setting-row {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 24px;
  align-items: start;
  padding: 20px 0;
  border-bottom: 1px solid var(--border-color);
}

.setting-row:first-child {
  padding-top: 0;
}

.setting-row:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.setting-label {
  flex: 1;
}

.setting-label h4 {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-color);
  margin: 0 0 4px 0;
}

.setting-label p {
  font-size: 13px;
  color: var(--text-secondary);
  margin: 0;
  line-height: 1.5;
}

/* Form Controls */
.setting-control {
  min-width: 240px;
}

.setting-control select,
.setting-control input[type="text"],
.setting-control input[type="email"] {
  width: 100%;
  padding: 10px 14px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--input-bg);
  color: var(--text-color);
  font-size: 14px;
  font-family: inherit;
  transition: all 0.2s ease;
}

.setting-control select:focus,
.setting-control input:focus {
  outline: none;
  border-color: var(--blue);
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Toggle Switch */
.toggle-switch {
  position: relative;
  width: 48px;
  height: 28px;
}

.toggle-switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.toggle-slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: var(--border-color);
  transition: 0.3s;
  border-radius: 28px;
}

.toggle-slider:before {
  position: absolute;
  content: "";
  height: 22px;
  width: 22px;
  left: 3px;
  bottom: 3px;
  background: white;
  transition: 0.3s;
  border-radius: 50%;
  box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.toggle-switch input:checked + .toggle-slider {
  background: var(--blue);
}

.toggle-switch input:checked + .toggle-slider:before {
  transform: translateX(20px);
}

/* Status Badge */
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  margin-top: 8px;
}

.status-badge.enabled {
  background: rgba(16, 185, 129, 0.15);
  color: var(--action-success);
}

.status-badge.disabled {
  background: rgba(239, 68, 68, 0.15);
  color: var(--action-danger);
}

.status-badge .material-icons-outlined {
  font-size: 14px;
}

/* Card Actions */
.card-actions {
  padding: 16px 24px;
  background: var(--card-hover);
  border-top: 1px solid var(--border-color);
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.btn {
  padding: 10px 20px;
  font-size: 14px;
  font-weight: 500;
  border-radius: 8px;
  border: none;
  cursor: pointer;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.btn-primary {
  background: var(--blue);
  color: white;
}

.btn-primary:hover {
  background: var(--blue-hover);
  transform: translateY(-1px);
  box-shadow: var(--shadow-md);
}

.btn-secondary {
  background: transparent;
  color: var(--text-secondary);
  border: 1px solid var(--border-color);
}

.btn-secondary:hover {
  background: var(--card-bg);
  color: var(--text-color);
}

.btn .material-icons-outlined {
  font-size: 18px;
}

/* Alert Box */
.alert-box {
  display: flex;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 8px;
  font-size: 13px;
  margin-bottom: 20px;
}

.alert-box.info {
  background: rgba(59, 130, 246, 0.1);
  border-left: 3px solid var(--blue);
  color: var(--text-secondary);
}

.alert-box .material-icons-outlined {
  font-size: 20px;
  color: var(--blue);
  flex-shrink: 0;
}

/* Responsive */
@media (max-width: 768px) {
  .setting-row {
    grid-template-columns: 1fr;
    gap: 12px;
  }
  
  .setting-control {
    min-width: 100%;
  }
  
  .card-actions {
    flex-direction: column;
  }
  
  .btn {
    width: 100%;
    justify-content: center;
  }
}
.main-title h2 {
        font-size: 28px;
        font-weight: 700;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
</style>
</head>
<body class="<?php echo htmlspecialchars($user['theme']); ?>-theme">
  <div class="grid-container">

    <!-- Header -->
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

      <!-- Notification Dropdown -->
      <?php include __DIR__ . '/includes/notification_panel.php'; ?>

      <!-- Profile Dropdown -->
      <div id="profileDropdown" class="dropdown-menu">
        <ul>
          <li><a href="profile_admin.php"><span class="material-icons-outlined">person</span> My Profile</a></li>
          <li><a href="accountsettings.php"><span class="material-icons-outlined">settings</span> Account Settings</a></li>
          <li><a href="logout.php"><span class="material-icons-outlined">logout</span> Log Out</a></li>
        </ul>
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
        <li class="sidebar-list-item"><a href="settings.php" class="active"><span class="material-icons-outlined">settings</span> Settings</a></li>
      </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-container">
      <div class="settings-container">
        
        <div class="settings-header">
          <div class="main-title">
            <h2>SETTINGS</h2>
          </div>
          <p>Manage your account preferences, security options, and notification settings</p>
        </div>

        <div class="settings-grid">

          <!-- General Preferences -->
          <div class="settings-card">
            <div class="card-header">
              <span class="material-icons-outlined">tune</span>
              <h3>General Preferences</h3>
            </div>
            <form method="POST" action="save_settings.php">
              <div class="card-body">
                
                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Theme</h4>
                    <p>Select your preferred color theme for the admin panel</p>
                  </div>
                  <div class="setting-control">
                    <select name="theme">
                      <option value="light" <?php echo $user['theme'] === 'light' ? 'selected' : ''; ?>>Light Mode</option>
                      <option value="dark" <?php echo $user['theme'] === 'dark' ? 'selected' : ''; ?>>Dark Mode</option>
                      <option value="auto">Auto (System)</option>
                    </select>
                  </div>
                </div>

                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Language</h4>
                    <p>Choose your preferred interface language</p>
                  </div>
                  <div class="setting-control">
                    <select name="language">
                      <option value="en" <?php echo $user['language'] === 'en' ? 'selected' : ''; ?>>English</option>
                      <option value="ph" <?php echo $user['language'] === 'ph' ? 'selected' : ''; ?>>Filipino</option>
                      <option value="es" <?php echo $user['language'] === 'es' ? 'selected' : ''; ?>>Spanish</option>
                    </select>
                  </div>
                </div>

                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Time Zone</h4>
                    <p>Set your local time zone for accurate timestamps</p>
                  </div>
                  <div class="setting-control">
                    <select name="timezone">
                      <option value="Asia/Manila" selected>(GMT+8) Manila</option>
                      <option value="Asia/Tokyo">(GMT+9) Tokyo</option>
                      <option value="America/New_York">(GMT-5) New York</option>
                      <option value="Europe/London">(GMT+0) London</option>
                    </select>
                  </div>
                </div>

                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Date Format</h4>
                    <p>How dates should be displayed</p>
                  </div>
                  <div class="setting-control">
                    <select name="date_format">
                      <option value="MM/DD/YYYY" selected>MM/DD/YYYY (10/26/2025)</option>
                      <option value="DD/MM/YYYY">DD/MM/YYYY (26/10/2025)</option>
                      <option value="YYYY-MM-DD">YYYY-MM-DD (2025-10-26)</option>
                    </select>
                  </div>
                </div>

              </div>
              <div class="card-actions">
                <button type="button" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">
                  <span class="material-icons-outlined">save</span>
                  Save Changes
                </button>
              </div>
            </form>
          </div>

          <!-- Notifications -->
          <div class="settings-card">
            <div class="card-header">
              <span class="material-icons-outlined">notifications</span>
              <h3>Notification Preferences</h3>
            </div>
            <form method="POST" action="save_notifications.php">
              <div class="card-body">
                
                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Order Notifications</h4>
                    <p>Receive email alerts when new orders are placed</p>
                  </div>
                  <div class="setting-control">
                    <label class="toggle-switch">
                      <input type="checkbox" name="order_notifications" <?php echo $user['order_notifications'] ? 'checked' : ''; ?>>
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>

                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Low Stock Alerts</h4>
                    <p>Get notified when product inventory is running low</p>
                  </div>
                  <div class="setting-control">
                    <label class="toggle-switch">
                      <input type="checkbox" name="low_stock_alerts" <?php echo $user['low_stock_alerts'] ? 'checked' : ''; ?>>
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>

                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Marketing Emails</h4>
                    <p>Receive updates about new features and promotions</p>
                  </div>
                  <div class="setting-control">
                    <label class="toggle-switch">
                      <input type="checkbox" name="marketing_emails" <?php echo $user['marketing_emails'] ? 'checked' : ''; ?>>
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>

              </div>
              <div class="card-actions">
                <button type="submit" class="btn btn-primary">
                  <span class="material-icons-outlined">save</span>
                  Save Preferences
                </button>
              </div>
            </form>
          </div>

          <!-- Security -->
          <div class="settings-card">
            <div class="card-header">
              <span class="material-icons-outlined">security</span>
              <h3>Security Settings</h3>
            </div>
            <form method="POST" action="update_security.php">
              <div class="card-body">
                
                <div class="alert-box info">
                  <span class="material-icons-outlined">info</span>
                  <span>Keep your account secure by enabling two-factor authentication and monitoring login activity.</span>
                </div>

                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Two-Factor Authentication</h4>
                    <p>Add an extra layer of security to your account</p>
                    <span class="status-badge <?php echo $user['two_factor_enabled'] ? 'enabled' : 'disabled'; ?>">
                      <span class="material-icons-outlined">
                        <?php echo $user['two_factor_enabled'] ? 'check_circle' : 'cancel'; ?>
                      </span>
                      <?php echo $user['two_factor_enabled'] ? 'Enabled' : 'Disabled'; ?>
                    </span>
                  </div>
                  <div class="setting-control">
                    <label class="toggle-switch">
                      <input type="checkbox" name="two_factor" <?php echo $user['two_factor_enabled'] ? 'checked' : ''; ?>>
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>

                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Login Alerts</h4>
                    <p>Get notified via email when someone logs into your account</p>
                  </div>
                  <div class="setting-control">
                    <label class="toggle-switch">
                      <input type="checkbox" name="login_alerts" <?php echo $user['login_alerts'] ? 'checked' : ''; ?>>
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>

                <div class="setting-row">
                  <div class="setting-label">
                    <h4>Session Timeout</h4>
                    <p>Automatically log out after period of inactivity</p>
                  </div>
                  <div class="setting-control">
                    <select name="session_timeout">
                      <option value="15">15 minutes</option>
                      <option value="30" <?php echo $user['session_timeout'] === '30' ? 'selected' : ''; ?>>30 minutes</option>
                      <option value="60">1 hour</option>
                      <option value="120">2 hours</option>
                      <option value="never">Never</option>
                    </select>
                  </div>
                </div>

              </div>
              <div class="card-actions">
                <button type="submit" class="btn btn-primary">
                  <span class="material-icons-outlined">shield</span>
                  Update Security
                </button>
              </div>
            </form>
          </div>

        </div>
      </div>
    </main>
  </div>

  <script src="common.js"></script>
  <script>
    // Toggle switches auto-save feedback
    document.querySelectorAll('.toggle-switch input').forEach(toggle => {
      toggle.addEventListener('change', function() {
        if (!this.disabled) {
          // Visual feedback
          const row = this.closest('.setting-row');
          row.style.backgroundColor = 'var(--card-hover)';
          setTimeout(() => {
            row.style.backgroundColor = '';
          }, 500);
        }
      });
    });

    // Form submission with loading state
    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = this.querySelector('.btn-primary');
        if (submitBtn) {
          const originalHTML = submitBtn.innerHTML;
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<span class="material-icons-outlined">hourglass_empty</span> Saving...';
          
          setTimeout(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHTML;
            alert('Settings saved successfully!');
          }, 1500);
        }
      });
    });
  </script>
</body>
</html>