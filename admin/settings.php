<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
  header("Location: login.php");
  exit;
}

// Database connection
require_once 'db_connection.php';

$userId = $_SESSION['userId'] ?? 0;

// Get user name from session with fallback
$userName = $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'Admin';
$userEmail = $_SESSION['email'] ?? 'admin@example.com';

// Fetch current settings from database
try {
  $stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
  $settings = $stmt->fetch(PDO::FETCH_ASSOC);
  
  // Default settings if none exist
  if (!$settings) {
    $settings = [
      'currency' => 'PHP',
      'timezone' => 'UTC+8',
      'language' => 'en',
      'gateway_stripe' => 1,
      'gateway_paypal' => 0,
      'gateway_gcash' => 1,
      'test_mode' => 0,
      'shipping_method' => 'flat_rate',
      'flat_rate_fee' => 50.00,
      'free_shipping_threshold' => 1000.00,
      'order_confirm' => 1,
      'shipping_updates' => 1,
      'low_stock_alerts' => 1,
      'user_registration' => 1,
      'tax_rate' => 12.00,
      'site_name' => 'Admin Panel',
      'site_email' => 'admin@example.com',
      'site_phone' => '+63 912 345 6789',
      'site_address' => 'Quezon City, Metro Manila, Philippines'
    ];
  }
} catch(PDOException $e) {
  error_log("Settings Error: " . $e->getMessage());
  $settings = [
    'currency' => 'PHP',
    'timezone' => 'UTC+8',
    'language' => 'en',
    'tax_rate' => 12.00,
    'site_name' => 'Admin Panel',
    'site_email' => 'admin@example.com'
  ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Settings & Configuration - Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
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

/* ============================================
   MAIN CONTENT AREA
   ============================================ */

.main-container {
    grid-area: main;
    overflow-y: auto;
    padding: 30px;
    background: var(--main-bg);
}

.main-container::-webkit-scrollbar {
    width: 8px;
}

.main-container::-webkit-scrollbar-track {
    background: transparent;
}

.main-container::-webkit-scrollbar-thumb {
    background: var(--border-color);
    border-radius: 4px;
}

.main-container::-webkit-scrollbar-thumb:hover {
    background: var(--text-muted);
}

/* ============================================
   RESPONSIVE DESIGN
   ============================================ */

@media (max-width: 992px) {
    .grid-container {
        grid-template-columns: 1fr;
        grid-template-areas:
            'header'
            'main';
    }

    .header {
        padding: 0 20px;
    }

    .menu-icon {
        display: flex;
    }

    .header-search {
        display: none;
    }

    #sidebar {
        position: fixed;
        left: -280px;
        top: 0;
        width: 280px;
        height: 100vh;
        box-shadow: 0 0 0 rgba(0, 0, 0, 0);
        transition: all 0.3s ease;
    }

    #sidebar.active {
        left: 0;
        box-shadow: 10px 0 30px rgba(0, 0, 0, 0.3);
    }

    .close-icon {
        display: flex;
    }

    .main-container {
        padding: 20px;
    }

    #profileDropdown {
        right: 20px;
        left: 20px;
        width: auto;
    }
}

@media (max-width: 768px) {
    .header {
        height: 60px;
        padding: 0 16px;
    }

    .header-icon {
        width: 40px;
        height: 40px;
    }

    .header-icon span {
        font-size: 22px;
    }

    .notification-badge {
        min-width: 16px;
        height: 16px;
        font-size: 9px;
    }

    .main-container {
        padding: 16px;
    }

    #profileDropdown {
        right: 16px;
        left: 16px;
    }
}

@media (max-width: 480px) {
    .header {
        height: 56px;
        gap: 8px;
    }

    .sidebar-title {
        padding: 20px 16px;
    }

    .sidebar-list {
        padding: 12px 8px;
    }

    .theme-toggle {
        width: 40px;
        height: 40px;
    }
}

/* Overlay for Mobile Sidebar */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 199;
    backdrop-filter: blur(2px);
}

.sidebar-overlay.active {
    display: block;
}

/* ============================================
   SETTINGS PAGE SPECIFIC STYLES
   ============================================ */

.settings-wrapper {
    max-width: 1400px;
    margin: 0 auto;
}

.settings-header {
    margin-bottom: 32px;
}

.settings-header h2 {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 8px;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.settings-header p {
    color: var(--text-secondary);
    font-size: 15px;
    line-height: 1.6;
}

/* Settings Navigation Tabs */
.settings-nav {
    display: flex;
    gap: 12px;
    margin-bottom: 32px;
    overflow-x: auto;
    padding-bottom: 8px;
}

.settings-nav::-webkit-scrollbar {
    height: 4px;
}

.settings-nav::-webkit-scrollbar-track {
    background: var(--border-color);
    border-radius: 2px;
}

.settings-nav::-webkit-scrollbar-thumb {
    background: var(--blue);
    border-radius: 2px;
}

.nav-tab {
    padding: 14px 24px;
    background: var(--card-bg);
    border: 2px solid var(--border-color);
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    font-weight: 600;
    color: var(--text-secondary);
}

.nav-tab .material-icons-outlined {
    font-size: 20px;
}

.nav-tab:hover {
    border-color: var(--blue);
    color: var(--blue);
    transform: translateY(-2px);
}

.nav-tab.active {
    background: var(--gradient-primary);
    border-color: transparent;
    color: white;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

/* Settings Content Sections */
.settings-content {
    display: none;
}

.settings-content.active {
    display: block;
    animation: fadeIn 0.4s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Settings Cards */
.settings-card {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 32px;
    margin-bottom: 24px;
    transition: all 0.3s ease;
}

.settings-card:hover {
    box-shadow: var(--shadow-md);
}

.card-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 2px solid var(--border-color);
}

.card-header .material-icons-outlined {
    font-size: 32px;
    color: var(--blue);
}

.card-header h3 {
    font-size: 20px;
    font-weight: 700;
    margin: 0;
    color: var(--text-color);
}

.card-description {
    font-size: 14px;
    color: var(--text-secondary);
    margin-bottom: 28px;
    line-height: 1.7;
}

/* Form Styles */
.form-grid {
    display: grid;
    gap: 24px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.form-group label {
    font-size: 13px;
    font-weight: 600;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-group input,
.form-group select,
.form-group textarea {
    background: var(--input-bg);
    border: 2px solid var(--border-color);
    padding: 14px 16px;
    border-radius: 10px;
    font-size: 15px;
    color: var(--text-color);
    transition: all 0.3s ease;
    font-family: inherit;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--blue);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    background: var(--card-bg);
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.form-hint {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: -4px;
}

/* Switch Containers */
.switch-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 20px;
    background: var(--input-bg);
    border: 2px solid var(--border-color);
    border-radius: 12px;
    margin-bottom: 12px;
    transition: all 0.2s ease;
}

.switch-container:hover {
    border-color: var(--blue);
}

.switch-label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}

.switch-label strong {
    font-size: 15px;
    font-weight: 600;
    color: var(--text-color);
}

.switch-label span {
    font-size: 13px;
    color: var(--text-secondary);
}

.switch {
    position: relative;
    width: 52px;
    height: 28px;
    flex-shrink: 0;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: var(--border-color);
    transition: 0.3s;
    border-radius: 28px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: 0.3s;
    border-radius: 50%;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

input:checked + .slider {
    background: var(--gradient-primary);
}

input:checked + .slider:before {
    transform: translateX(24px);
}

/* Gateway Cards */
.gateway-card {
    background: var(--input-bg);
    border: 2px solid var(--border-color);
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 12px;
    transition: all 0.3s ease;
}

.gateway-card:hover {
    border-color: var(--blue);
}

.gateway-card.active {
    border-color: var(--action-success);
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(5, 150, 105, 0.08) 100%);
}

.gateway-icon {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    background: var(--gradient-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    flex-shrink: 0;
}

.gateway-info {
    flex: 1;
}

.gateway-name {
    font-size: 16px;
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 4px;
}

.gateway-status {
    font-size: 13px;
    color: var(--text-secondary);
}

/* Info Box */
.info-box {
    background: linear-gradient(135deg, rgba(79, 172, 254, 0.1) 0%, rgba(0, 242, 254, 0.1) 100%);
    border: 1px solid rgba(79, 172, 254, 0.3);
    border-radius: 12px;
    padding: 18px 20px;
    display: flex;
    gap: 14px;
    margin-bottom: 24px;
}

.info-box .material-icons-outlined {
    color: #4facfe;
    font-size: 28px;
    flex-shrink: 0;
}

.info-box-content {
    flex: 1;
}

.info-box-title {
    font-size: 15px;
    font-weight: 600;
    color: #4facfe;
    margin-bottom: 6px;
}

.info-box-text {
    font-size: 13px;
    color: var(--text-secondary);
    line-height: 1.6;
}

/* Buttons */
.button-group {
    display: flex;
    gap: 12px;
    margin-top: 32px;
    flex-wrap: wrap;
}

.btn {
    padding: 14px 32px;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-family: inherit;
}

.btn-primary {
    background: var(--gradient-primary);
    color: white;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}

.btn-secondary {
    background: transparent;
    color: var(--text-secondary);
    border: 2px solid var(--border-color);
}

.btn-secondary:hover {
    background: var(--card-hover);
    border-color: var(--blue);
    color: var(--blue);
}

.btn .material-icons-outlined {
    font-size: 20px;
}

/* Alerts */
.alert {
    padding: 18px 24px;
    border-radius: 12px;
    margin-bottom: 24px;
    display: none;
    align-items: center;
    gap: 14px;
    animation: slideDown 0.3s ease;
}

.alert.show {
    display: flex;
}

.alert-success {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(5, 150, 105, 0.15) 100%);
    border: 2px solid rgba(16, 185, 129, 0.3);
    color: var(--action-success);
}

.alert-error {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(220, 38, 38, 0.15) 100%);
    border: 2px solid rgba(239, 68, 68, 0.3);
    color: var(--action-danger);
}

.alert .material-icons-outlined {
    font-size: 24px;
}

/* ============================================
   RESPONSIVE DESIGN
   ============================================ */

@media (max-width: 992px) {
    .grid-container {
        grid-template-columns: 1fr;
        grid-template-areas:
            'header'
            'main';
    }

    .header {
        padding: 0 20px;
    }

    .menu-icon {
        display: flex;
    }

    .header-left {
        max-width: 300px;
    }

    #sidebar {
        position: fixed;
        left: -280px;
        top: 0;
        width: 280px;
        height: 100vh;
        box-shadow: none;
        transition: all 0.3s ease;
    }

    #sidebar.active {
        left: 0;
        box-shadow: 10px 0 30px rgba(0, 0, 0, 0.3);
    }

    .close-icon {
        display: flex;
    }

    .main-container {
        padding: 24px;
        height: calc(100vh - var(--header-height));
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .dropdown-menu {
        right: 20px;
        left: 20px;
        width: auto;
    }
}

@media (max-width: 768px) {
    .header {
        height: 60px;
        padding: 0 16px;
    }

    .header-left {
        display: none;
    }

    .header-icon {
        width: 40px;
        height: 40px;
    }

    .header-icon span {
        font-size: 22px;
    }

    .main-container {
        padding: 20px 16px;
    }

    .settings-header h2 {
        font-size: 24px;
    }

    .settings-nav {
        gap: 8px;
    }

    .nav-tab {
        padding: 12px 20px;
        font-size: 13px;
    }

    .settings-card {
        padding: 24px 20px;
    }

    .button-group {
        flex-direction: column;
    }

    .btn {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .settings-card {
        padding: 20px 16px;
    }

    .card-header h3 {
        font-size: 18px;
    }

    .gateway-card {
        padding: 16px;
    }

    .switch-container {
        padding: 16px;
    }
}

/* Sidebar Overlay for Mobile */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    z-index: 199;
    backdrop-filter: blur(2px);
}

.sidebar-overlay.active {
    display: block;
}
  </style>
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

    <!-- Main -->
    <main class="main-container">
      <div class="settings-wrapper">
        <!-- Alert Messages -->
        <div id="successAlert" class="alert alert-success">
          <span class="material-icons-outlined">check_circle</span>
          <span>Settings saved successfully!</span>
        </div>

        <div id="errorAlert" class="alert alert-error">
          <span class="material-icons-outlined">error</span>
          <span>An error occurred. Please try again.</span>
        </div>

        <!-- Header -->
        <div class="settings-header">
          <h2>Settings & Configuration</h2>
          <p>Configure and manage essential platform settings. Control everything from currency and billing to regional and notification preferences.</p>
        </div>

        <!-- Navigation Tabs -->
        <div class="settings-nav">
          <div class="nav-tab active" data-tab="general">
            <span class="material-icons-outlined">tune</span>
            General
          </div>
          <div class="nav-tab" data-tab="store">
            <span class="material-icons-outlined">store</span>
            Store Info
          </div>
          <div class="nav-tab" data-tab="payment">
            <span class="material-icons-outlined">credit_card</span>
            Payment
          </div>
          <div class="nav-tab" data-tab="shipping">
            <span class="material-icons-outlined">local_shipping</span>
            Shipping
          </div>
          <div class="nav-tab" data-tab="notifications">
            <span class="material-icons-outlined">notifications</span>
            Notifications
          </div>
          <div class="nav-tab" data-tab="security">
            <span class="material-icons-outlined">security</span>
            Security
          </div>
        </div>

        <!-- General Settings -->
        <div class="settings-content active" id="general">
          <form id="generalForm" class="settings-grid">
            <div class="settings-card">
              <div class="card-header">
                <span class="material-icons-outlined">language</span>
                <h3>Regional Settings</h3>
              </div>
              <div class="card-description">
                Configure regional preferences including currency, timezone, and language for your store.
              </div>
              <div class="form-grid">
                <div class="form-row">
                  <div class="form-group">
                    <label for="currency">Default Currency</label>
                    <select id="currency" name="currency">
                      <option value="USD" <?= ($settings['currency'] ?? '') === 'USD' ? 'selected' : '' ?>>USD - US Dollar ($)</option>
                      <option value="EUR" <?= ($settings['currency'] ?? '') === 'EUR' ? 'selected' : '' ?>>EUR - Euro (€)</option>
                      <option value="GBP" <?= ($settings['currency'] ?? '') === 'GBP' ? 'selected' : '' ?>>GBP - British Pound (£)</option>
                      <option value="JPY" <?= ($settings['currency'] ?? '') === 'JPY' ? 'selected' : '' ?>>JPY - Japanese Yen (¥)</option>
                      <option value="PHP" <?= ($settings['currency'] ?? 'PHP') === 'PHP' ? 'selected' : '' ?>>PHP - Philippine Peso (₱)</option>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="timezone">Time Zone</label>
                    <select id="timezone" name="timezone">
                      <option value="UTC-8" <?= ($settings['timezone'] ?? '') === 'UTC-8' ? 'selected' : '' ?>>UTC-8 (PST)</option>
                      <option value="UTC-5" <?= ($settings['timezone'] ?? '') === 'UTC-5' ? 'selected' : '' ?>>UTC-5 (EST)</option>
                      <option value="UTC+8" <?= ($settings['timezone'] ?? 'UTC+8') === 'UTC+8' ? 'selected' : '' ?>>UTC+8 (Philippine Time)</option>
                      <option value="UTC+0" <?= ($settings['timezone'] ?? '') === 'UTC+0' ? 'selected' : '' ?>>UTC+0 (GMT)</option>
                    </select>
                  </div>
                </div>
                <div class="form-row">
                  <div class="form-group">
                    <label for="language">Default Language</label>
                    <select id="language" name="language">
                      <option value="en" <?= ($settings['language'] ?? 'en') === 'en' ? 'selected' : '' ?>>English</option>
                      <option value="es" <?= ($settings['language'] ?? '') === 'es' ? 'selected' : '' ?>>Spanish</option>
                      <option value="fr" <?= ($settings['language'] ?? '') === 'fr' ? 'selected' : '' ?>>French</option>
                      <option value="tl" <?= ($settings['language'] ?? '') === 'tl' ? 'selected' : '' ?>>Tagalog</option>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="tax_rate">Tax Rate (%)</label>
                    <input type="number" id="tax_rate" name="tax_rate" step="0.01" value="<?= htmlspecialchars($settings['tax_rate'] ?? '12.00') ?>" />
                    <small class="form-hint">Philippine VAT is 12%</small>
                  </div>
                </div>
              </div>
            </div>

            <div class="button-group">
              <button type="submit" class="btn btn-primary">
                <span class="material-icons-outlined">save</span>
                Save General Settings
              </button>
              <button type="button" class="btn btn-secondary" onclick="resetForm('generalForm')">
                <span class="material-icons-outlined">refresh</span>
                Reset
              </button>
            </div>
          </form>
        </div>

        <!-- Store Info Settings -->
        <div class="settings-content" id="store">
          <form id="storeForm" class="settings-grid">
            <div class="settings-card">
              <div class="card-header">
                <span class="material-icons-outlined">store</span>
                <h3>Store Information</h3>
              </div>
              <div class="card-description">
                Manage your store's basic information and contact details.
              </div>
              <div class="form-grid">
                <div class="form-group">
                  <label for="site_name">Store Name</label>
                  <input type="text" id="site_name" name="site_name" value="<?= htmlspecialchars($settings['site_name'] ?? 'Admin Panel') ?>" required />
                </div>
                <div class="form-group">
                  <label for="site_email">Store Email</label>
                  <input type="email" id="site_email" name="site_email" value="<?= htmlspecialchars($settings['site_email'] ?? 'admin@example.com') ?>" required />
                </div>
                <div class="form-group">
                  <label for="site_phone">Store Phone</label>
                  <input type="tel" id="site_phone" name="site_phone" value="<?= htmlspecialchars($settings['site_phone'] ?? '+63 912 345 6789') ?>" />
                </div>
                <div class="form-group">
                  <label for="site_address">Store Address</label>
                  <textarea id="site_address" name="site_address" rows="3"><?= htmlspecialchars($settings['site_address'] ?? 'Quezon City, Metro Manila, Philippines') ?></textarea>
                </div>
              </div>
            </div>

            <div class="button-group">
              <button type="submit" class="btn btn-primary">
                <span class="material-icons-outlined">save</span>
                Save Store Info
              </button>
            </div>
          </form>
        </div>

        <!-- Payment Settings -->
        <div class="settings-content" id="payment">
          <form id="paymentForm" class="settings-grid">
            <div class="settings-card">
              <div class="card-header">
                <span class="material-icons-outlined">credit_card</span>
                <h3>Payment Gateways</h3>
              </div>
              <div class="info-box">
                <span class="material-icons-outlined">info</span>
                <div class="info-box-content">
                  <div class="info-box-title">Payment Gateway Integration</div>
                  <div class="info-box-text">Enable and configure payment gateways to accept online transactions. Test mode allows development without processing real payments.</div>
                </div>
              </div>

              <div class="switch-container">
                <div class="switch-label">
                  <strong>Test Mode</strong>
                  <span>Enable test mode for development</span>
                </div>
                <label class="switch">
                  <input type="checkbox" name="test_mode" <?= !empty($settings['test_mode']) ? 'checked' : '' ?> />
                  <span class="slider"></span>
                </label>
              </div>

              <div class="form-group" style="margin-top: 20px;">
                <label>Enabled Payment Gateways</label>
                <div class="gateway-card <?= !empty($settings['gateway_stripe']) ? 'active' : '' ?>">
                  <div class="gateway-icon">💳</div>
                  <div class="gateway-info">
                    <div class="gateway-name">Stripe</div>
                    <div class="gateway-status">Credit card & digital wallet payments</div>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="gateway_stripe" <?= !empty($settings['gateway_stripe']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="gateway-card <?= !empty($settings['gateway_paypal']) ? 'active' : '' ?>">
                  <div class="gateway-icon">🅿️</div>
                  <div class="gateway-info">
                    <div class="gateway-name">PayPal</div>
                    <div class="gateway-status">PayPal account payments</div>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="gateway_paypal" <?= !empty($settings['gateway_paypal']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="gateway-card <?= !empty($settings['gateway_gcash']) ? 'active' : '' ?>">
                  <div class="gateway-icon">💰</div>
                  <div class="gateway-info">
                    <div class="gateway-name">GCash</div>
                    <div class="gateway-status">Philippine mobile wallet</div>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="gateway_gcash" <?= !empty($settings['gateway_gcash']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>
              </div>
            </div>

            <div class="button-group">
              <button type="submit" class="btn btn-primary">
                <span class="material-icons-outlined">save</span>
                Save Payment Settings
              </button>
            </div>
          </form>
        </div>

        <!-- Shipping Settings -->
        <div class="settings-content" id="shipping">
          <form id="shippingForm" class="settings-grid">
            <div class="settings-card">
              <div class="card-header">
                <span class="material-icons-outlined">local_shipping</span>
                <h3>Shipping Configuration</h3>
              </div>
              <div class="card-description">
                Configure shipping methods and rates for your store.
              </div>
              <div class="form-grid">
                <div class="form-group">
                  <label for="shipping_method">Default Shipping Method</label>
                  <select id="shipping_method" name="shipping_method">
                    <option value="flat_rate" <?= ($settings['shipping_method'] ?? 'flat_rate') === 'flat_rate' ? 'selected' : '' ?>>Flat Rate</option>
                    <option value="free_shipping" <?= ($settings['shipping_method'] ?? '') === 'free_shipping' ? 'selected' : '' ?>>Free Shipping</option>
                    <option value="local_pickup" <?= ($settings['shipping_method'] ?? '') === 'local_pickup' ? 'selected' : '' ?>>Local Pickup</option>
                    <option value="calculated" <?= ($settings['shipping_method'] ?? '') === 'calculated' ? 'selected' : '' ?>>Calculated by Weight</option>
                  </select>
                </div>

                <div class="form-row" id="flatRateSection">
                  <div class="form-group">
                    <label for="flat_rate_fee">Flat Rate Fee (₱)</label>
                    <input type="number" id="flat_rate_fee" name="flat_rate_fee" step="0.01" value="<?= htmlspecialchars($settings['flat_rate_fee'] ?? '50.00') ?>" />
                    <small class="form-hint">Standard shipping fee per order</small>
                  </div>
                  <div class="form-group">
                    <label for="free_shipping_threshold">Free Shipping Threshold (₱)</label>
                    <input type="number" id="free_shipping_threshold" name="free_shipping_threshold" step="0.01" value="<?= htmlspecialchars($settings['free_shipping_threshold'] ?? '1000.00') ?>" />
                    <small class="form-hint">Minimum order amount for free shipping</small>
                  </div>
                </div>

                <div class="form-group">
                  <label for="shipping_location">Shipping Locations</label>
                  <select id="shipping_location" name="shipping_location" multiple size="5">
                    <option value="metro_manila" selected>Metro Manila</option>
                    <option value="luzon" selected>Luzon</option>
                    <option value="visayas" selected>Visayas</option>
                    <option value="mindanao" selected>Mindanao</option>
                    <option value="international">International</option>
                  </select>
                  <small class="form-hint">Hold Ctrl/Cmd to select multiple locations</small>
                </div>
              </div>
            </div>

            <div class="button-group">
              <button type="submit" class="btn btn-primary">
                <span class="material-icons-outlined">save</span>
                Save Shipping Settings
              </button>
            </div>
          </form>
        </div>

        <!-- Notification Settings -->
        <div class="settings-content" id="notifications">
          <form id="notificationForm" class="settings-grid">
            <div class="settings-card">
              <div class="card-header">
                <span class="material-icons-outlined">email</span>
                <h3>Email Notifications</h3>
              </div>
              <div class="card-description">
                Configure which email notifications should be sent to customers and administrators.
              </div>

              <div class="form-group">
                <label>Customer Notifications</label>
                <div class="switch-container">
                  <div class="switch-label">
                    <strong>Order Confirmation</strong>
                    <span>Send email when order is placed</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="order_confirm" <?= !empty($settings['order_confirm']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="switch-container">
                  <div class="switch-label">
                    <strong>Shipping Updates</strong>
                    <span>Send email when order is shipped</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="shipping_updates" <?= !empty($settings['shipping_updates']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="switch-container">
                  <div class="switch-label">
                    <strong>Order Delivered</strong>
                    <span>Send email when order is delivered</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="order_delivered" <?= !empty($settings['order_delivered']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>
              </div>

              <div class="form-group" style="margin-top: 24px;">
                <label>Admin Notifications</label>
                <div class="switch-container">
                  <div class="switch-label">
                    <strong>Low Stock Alerts</strong>
                    <span>Notify admin when products are running low</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="low_stock_alerts" <?= !empty($settings['low_stock_alerts']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="switch-container">
                  <div class="switch-label">
                    <strong>New User Registration</strong>
                    <span>Notify admin when new users register</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="user_registration" <?= !empty($settings['user_registration']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="switch-container">
                  <div class="switch-label">
                    <strong>New Order Alerts</strong>
                    <span>Notify admin when new orders are placed</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="new_order_alerts" <?= !empty($settings['new_order_alerts']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>
              </div>
            </div>

            <div class="button-group">
              <button type="submit" class="btn btn-primary">
                <span class="material-icons-outlined">save</span>
                Save Notification Settings
              </button>
            </div>
          </form>
        </div>

        <!-- Security Settings -->
        <div class="settings-content" id="security">
          <form id="securityForm" class="settings-grid">
            <div class="settings-card">
              <div class="card-header">
                <span class="material-icons-outlined">security</span>
                <h3>Security & Privacy</h3>
              </div>
              <div class="card-description">
                Configure security settings to protect your store and customer data.
              </div>

              <div class="info-box" style="background: linear-gradient(135deg, rgba(235, 51, 73, 0.1) 0%, rgba(244, 92, 67, 0.1) 100%); border-color: rgba(244, 92, 67, 0.3);">
                <span class="material-icons-outlined" style="color: #f45c43;">warning</span>
                <div class="info-box-content">
                  <div class="info-box-title" style="color: #f45c43;">Important Security Notice</div>
                  <div class="info-box-text">Enabling these security features may affect user experience. Make sure to test thoroughly.</div>
                </div>
              </div>

              <div class="form-group">
                <label>Security Features</label>
                <div class="switch-container">
                  <div class="switch-label">
                    <strong>Two-Factor Authentication</strong>
                    <span>Require 2FA for admin accounts</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="enable_2fa" <?= !empty($settings['enable_2fa']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="switch-container">
                  <div class="switch-label">
                    <strong>Force HTTPS</strong>
                    <span>Redirect all HTTP requests to HTTPS</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="force_https" <?= !empty($settings['force_https']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="switch-container">
                  <div class="switch-label">
                    <strong>Session Timeout</strong>
                    <span>Automatically log out inactive users</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="session_timeout" <?= !empty($settings['session_timeout']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>

                <div class="switch-container">
                  <div class="switch-label">
                    <strong>IP Whitelist</strong>
                    <span>Restrict admin access to specific IP addresses</span>
                  </div>
                  <label class="switch">
                    <input type="checkbox" name="ip_whitelist" <?= !empty($settings['ip_whitelist']) ? 'checked' : '' ?> />
                    <span class="slider"></span>
                  </label>
                </div>
              </div>

              <div class="form-group" style="margin-top: 24px;">
                <label for="session_duration">Session Duration (minutes)</label>
                <input type="number" id="session_duration" name="session_duration" value="<?= htmlspecialchars($settings['session_duration'] ?? '30') ?>" min="5" max="1440" />
                <small class="form-hint">How long users stay logged in without activity</small>
              </div>

              <div class="form-group">
                <label for="max_login_attempts">Maximum Login Attempts</label>
                <input type="number" id="max_login_attempts" name="max_login_attempts" value="<?= htmlspecialchars($settings['max_login_attempts'] ?? '5') ?>" min="3" max="10" />
                <small class="form-hint">Number of failed login attempts before account lockout</small>
              </div>
            </div>

            <div class="button-group">
              <button type="submit" class="btn btn-primary">
                <span class="material-icons-outlined">save</span>
                Save Security Settings
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>

  <script src="common.js"></script>
  <script>
    // Tab Navigation
    const navTabs = document.querySelectorAll('.nav-tab');
    const settingsContents = document.querySelectorAll('.settings-content');

    navTabs.forEach(tab => {
      tab.addEventListener('click', () => {
        const targetTab = tab.getAttribute('data-tab');
        
        // Remove active class from all tabs and contents
        navTabs.forEach(t => t.classList.remove('active'));
        settingsContents.forEach(c => c.classList.remove('active'));
        
        // Add active class to clicked tab and corresponding content
        tab.classList.add('active');
        document.getElementById(targetTab).classList.add('active');
      });
    });

    // Form Submission Handlers
    const forms = ['generalForm', 'storeForm', 'paymentForm', 'shippingForm', 'notificationForm', 'securityForm'];
    
    forms.forEach(formId => {
      const form = document.getElementById(formId);
      if (form) {
        form.addEventListener('submit', function(e) {
          e.preventDefault();
          
          const formData = new FormData(this);
          formData.append('form_type', formId.replace('Form', ''));
          
          fetch('save_settings.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              showAlert('success', data.message || 'Settings saved successfully!');
            } else {
              showAlert('error', data.message || 'Failed to save settings');
            }
          })
          .catch(error => {
            showAlert('error', 'An error occurred. Please try again.');
            console.error('Error:', error);
          });
        });
      }
    });

    // Show Alert Function
    function showAlert(type, message) {
      const alert = document.getElementById(type === 'success' ? 'successAlert' : 'errorAlert');
      alert.querySelector('span:last-child').textContent = message;
      alert.classList.add('show');
      
      setTimeout(() => {
        alert.classList.remove('show');
      }, 4000);
    }

    // Reset Form Function
    function resetForm(formId) {
      if (confirm('Are you sure you want to reset this form? All unsaved changes will be lost.')) {
        document.getElementById(formId).reset();
      }
    }

    // Shipping Method Toggle
    const shippingMethodSelect = document.getElementById('shipping_method');
    const flatRateSection = document.getElementById('flatRateSection');
    
    if (shippingMethodSelect && flatRateSection) {
      shippingMethodSelect.addEventListener('change', function() {
        if (this.value === 'flat_rate') {
          flatRateSection.style.display = 'grid';
        } else {
          flatRateSection.style.display = 'none';
        }
      });
    }

    // Gateway Card Toggle
    document.querySelectorAll('.gateway-card input[type="checkbox"]').forEach(checkbox => {
      checkbox.addEventListener('change', function() {
        if (this.checked) {
          this.closest('.gateway-card').classList.add('active');
        } else {
          this.closest('.gateway-card').classList.remove('active');
        }
      });
    });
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