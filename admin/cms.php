<?php
// cms.php
session_start();


// Database connection
    require_once __DIR__ . '/../config/db_connect.php';
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Get user info
$userName = $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'Admin';
$userEmail = $_SESSION['email'] ?? 'admin@example.com';

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Content Management System - Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
  <style>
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

/* ===== TAB NAVIGATION ===== */
.tab-nav {
  display: flex;
  gap: 8px;
  margin-bottom: 24px;
  border-bottom: 2px solid var(--border-color);
  padding-bottom: 0;
}

.tab-button {
  padding: 12px 24px;
  background: transparent;
  color: var(--text-secondary);
  border: none;
  border-bottom: 3px solid transparent;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  transition: all 0.2s ease;
  margin-bottom: -2px;
  display: flex;
  align-items: center;
  gap: 6px;
}

.tab-button:hover {
  color: var(--text-color);
  background: var(--card-hover);
}

.tab-button.active {
  color: var(--blue);
  border-bottom-color: var(--blue);
}

.tab-button .material-icons-outlined {
  font-size: 18px;
}

/* ===== TAB PANES ===== */
.tab-pane {
  display: none;
  animation: fadeIn 0.3s ease;
}

.tab-pane.active {
  display: block;
}

@keyframes fadeIn {
  from { 
    opacity: 0; 
    transform: translateY(10px); 
  }
  to { 
    opacity: 1; 
    transform: translateY(0); 
  }
}

/* ===== BANNER GRID ===== */
.banner-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 24px;
  margin-top: 24px;
}

/* ===== BANNER CARD ===== */
.banner-card {
  background: var(--card-bg);
  border-radius: 12px;
  overflow: hidden;
  box-shadow: var(--shadow-md);
  transition: all 0.3s ease;
  border: 1px solid var(--border-color);
  display: flex;
  flex-direction: column;
}

.banner-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-lg);
  border-color: var(--blue);
}

/* ===== BANNER IMAGE ===== */
.banner-image-container {
  width: 100%;
  height: 200px;
  overflow: hidden;
  background: var(--input-bg);
  position: relative;
}

.banner-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s ease;
}

.banner-card:hover .banner-image {
  transform: scale(1.05);
}

/* ===== BANNER DETAILS ===== */
.banner-details {
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  flex: 1;
}

.banner-details h4 {
  font-size: 16px;
  font-weight: 600;
  color: var(--text-color);
  margin: 0;
  line-height: 1.4;
}

.banner-details p {
  font-size: 13px;
  color: var(--text-secondary);
  margin: 0;
  display: flex;
  align-items: center;
  gap: 6px;
}

.banner-details .material-icons-outlined {
  font-size: 16px;
  color: var(--text-muted);
}

.banner-details a {
  color: var(--blue);
  text-decoration: none;
  word-break: break-all;
  transition: color 0.2s ease;
}

.banner-details a:hover {
  color: var(--blue-hover);
  text-decoration: underline;
}

/* ===== BANNER ACTION BUTTONS ===== */
.banner-actions {
  display: flex;
  gap: 8px;
  margin-top: auto;
  padding-top: 12px;
  border-top: 1px solid var(--border-color);
}

.banner-actions .action-button {
  flex: 1;
  font-size: 13px;
  padding: 8px 12px;
  border-radius: 6px;
  border: none;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
}

.banner-actions .action-button .material-icons-outlined {
  font-size: 16px;
}

.banner-actions .action-button.edit {
  background: var(--blue);
  color: white;
}

.banner-actions .action-button.edit:hover {
  background: var(--blue-hover);
  transform: translateY(-1px);
}

.banner-actions .action-button.delete {
  background: var(--action-danger);
  color: white;
}

.banner-actions .action-button.delete:hover {
  background: #dc2626;
  transform: translateY(-1px);
}

/* ===== MODALS ===== */
.modal {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  overflow: auto;
  background: rgba(0, 0, 0, 0.7);
  backdrop-filter: blur(4px);
  justify-content: center;
  align-items: center;
  padding: 20px;
}

.modal.show {
  display: flex;
}

.modal-content {
  background: var(--modal-bg-dark);
  padding: 28px;
  border-radius: 16px;
  width: 100%;
  max-width: 540px;
  color: var(--text-color);
  position: relative;
  box-shadow: var(--shadow-lg);
  border: 1px solid var(--border-color);
  animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
  from {
    opacity: 0;
    transform: translateY(-20px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.modal-content h3 {
  font-size: 20px;
  font-weight: 600;
  margin-bottom: 20px;
  color: var(--text-color);
}

.close-btn {
  position: absolute;
  top: 16px;
  right: 20px;
  font-size: 28px;
  cursor: pointer;
  color: var(--text-secondary);
  transition: color 0.2s ease;
  line-height: 1;
}

.close-btn:hover {
  color: var(--text-color);
}

/* ===== FORM INPUTS ===== */
.modal label {
  display: block;
  font-size: 13px;
  font-weight: 500;
  color: var(--text-color);
  margin-bottom: 6px;
  margin-top: 16px;
}

.modal label:first-of-type {
  margin-top: 0;
}

.modal input[type="text"],
.modal input[type="url"],
.modal textarea {
  width: 100%;
  padding: 10px 14px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--input-bg);
  color: var(--text-color);
  font-size: 14px;
  transition: all 0.2s ease;
  font-family: inherit;
}

.modal input[type="text"]:focus,
.modal input[type="url"]:focus,
.modal textarea:focus {
  outline: none;
  border-color: var(--blue);
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.modal input::placeholder,
.modal textarea::placeholder {
  color: var(--text-muted);
}

.modal textarea {
  resize: vertical;
  min-height: 120px;
}

.modal input[type="file"] {
  display: none;
}

/* ===== IMAGE PREVIEW ===== */
.image-preview-container {
  margin-top: 8px;
}

.image-preview {
  width: 100%;
  height: 180px;
  background: var(--input-bg);
  display: flex;
  justify-content: center;
  align-items: center;
  border-radius: 8px;
  overflow: hidden;
  cursor: pointer;
  border: 2px dashed var(--border-color);
  transition: all 0.2s ease;
  margin-bottom: 10px;
}

.image-preview:hover {
  border-color: var(--blue);
  background: var(--card-hover);
}

.image-preview img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}

.image-preview .material-icons-outlined {
  font-size: 48px;
  color: var(--text-muted);
}

.image-upload-label {
  display: inline-block;
  padding: 8px 16px;
  background: var(--blue);
  color: white;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  transition: all 0.2s ease;
}

.image-upload-label:hover {
  background: var(--blue-hover);
  transform: translateY(-1px);
}

/* ===== BUTTON GROUP ===== */
.button-group {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 24px;
}

.button-group .action-button {
  padding: 10px 20px;
  font-size: 14px;
  font-weight: 500;
  border-radius: 8px;
  border: none;
  cursor: pointer;
  transition: all 0.2s ease;
}

.button-group .action-button:not(.delete):not(.cancel) {
  background: var(--blue);
  color: white;
}

.button-group .action-button:not(.delete):not(.cancel):hover {
  background: var(--blue-hover);
  transform: translateY(-1px);
}

.button-group .action-button.cancel {
  background: var(--card-hover);
  color: var(--text-color);
}

.button-group .action-button.cancel:hover {
  background: var(--border-color);
}

.button-group .action-button.delete {
  background: var(--action-danger);
  color: white;
}

.button-group .action-button.delete:hover {
  background: #dc2626;
}

/* ===== STATIC PAGES TABLE ===== */
.data-table-container {
  background: var(--card-bg);
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid var(--border-color);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table thead {
  background: var(--card-hover);
}

.data-table th {
  padding: 14px 16px;
  text-align: left;
  font-size: 13px;
  font-weight: 600;
  color: var(--text-color);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.data-table tbody tr {
  border-bottom: 1px solid var(--border-color);
  transition: background 0.2s ease;
}

.data-table tbody tr:hover {
  background: var(--card-hover);
}

.data-table tbody tr:last-child {
  border-bottom: none;
}

.data-table td {
  padding: 14px 16px;
  font-size: 14px;
  color: var(--text-color);
}

.data-table td .action-button {
  padding: 6px 14px;
  font-size: 13px;
  border-radius: 6px;
  border: none;
  cursor: pointer;
  background: var(--blue);
  color: white;
  font-weight: 500;
  transition: all 0.2s ease;
}

.data-table td .action-button:hover {
  background: var(--blue-hover);
  transform: translateY(-1px);
}

/* ===== CARD STYLING ===== */
.card {
  background: var(--card-bg);
  border-radius: 12px;
  padding: 24px;
  box-shadow: var(--shadow-md);
  border: 1px solid var(--border-color);
}

.card-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--border-color);
}

.card-header .material-icons-outlined {
  font-size: 24px;
  color: var(--blue);
}

.card-header h3 {
  font-size: 18px;
  font-weight: 600;
  color: var(--text-color);
  margin: 0;
}

/* ===== BANNER TAB HEADER ===== */
.banner-tab-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  padding: 20px;
  background: var(--card-bg);
  border-radius: 12px;
  border: 1px solid var(--border-color);
}

.banner-tab-header p {
  margin: 0;
  font-size: 14px;
  color: var(--text-secondary);
}

.banner-tab-header .action-button {
  padding: 10px 20px;
  background: var(--blue);
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  gap: 6px;
}

.banner-tab-header .action-button:hover {
  background: var(--blue-hover);
  transform: translateY(-1px);
}

.banner-tab-header .action-button .material-icons-outlined {
  font-size: 18px;
}

/* ===== EMPTY STATE ===== */
.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: var(--text-secondary);
  background: var(--card-bg);
  border-radius: 12px;
  border: 1px solid var(--border-color);
}

.empty-state .material-icons-outlined {
  font-size: 64px;
  color: var(--text-muted);
  margin-bottom: 16px;
}

.empty-state h4 {
  font-size: 18px;
  font-weight: 600;
  color: var(--text-color);
  margin-bottom: 8px;
}

.empty-state p {
  font-size: 14px;
}

/* ===== RESPONSIVE DESIGN ===== */
@media (max-width: 1024px) {
  .banner-grid {
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  }
}

@media (max-width: 768px) {
  .banner-grid {
    grid-template-columns: 1fr;
  }
  
  .banner-tab-header {
    flex-direction: column;
    gap: 16px;
    align-items: flex-start;
  }
  
  .banner-tab-header .action-button {
    width: 100%;
    justify-content: center;
  }
  
  .modal-content {
    padding: 20px;
  }
  
  .tab-button {
    padding: 10px 16px;
    font-size: 13px;
  }
  
  .tab-button .material-icons-outlined {
    font-size: 16px;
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

    <main class="main-container">
      <section id="cms-content" class="content-section active">
        <div class="main-title">
          <h2>CONTENT MANAGEMENT SYSTEM</h2>
        </div>
        <p style="color: var(--text-secondary); margin-bottom: 24px;">Manage your website's static pages and promotional banners.</p>

        <div class="tab-nav">
          <button class="tab-button active" onclick="switchTab('static-pages-tab')">
            <span class="material-icons-outlined">description</span>
            Static Pages
          </button>
          <button class="tab-button" onclick="switchTab('banners-tab')">
            <span class="material-icons-outlined">view_carousel</span>
            Banners
          </button>
        </div>

        <!-- Static Pages Tab -->
        <div id="static-pages-tab" class="tab-pane active">
          <div class="card">
            <div class="card-header">
              <span class="material-icons-outlined">description</span>
              <h3>Manage Static Pages</h3>
            </div>
            <div class="data-table-container" style="box-shadow: none; border: none;">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Page Title</th>
                    <th style="text-align: right; width: 120px;">Actions</th>
                  </tr>
                </thead>
                <tbody id="staticPagesTableBody">
                  <!-- Dynamic content -->
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Banners Tab -->
        <div id="banners-tab" class="tab-pane">
          <div class="banner-tab-header">
            <p>Add, edit, or remove promotional banners for your homepage.</p>
            <button class="action-button" onclick="openModal('addBannerModal')">
              <span class="material-icons-outlined">add</span>
              Add New Banner
            </button>
          </div>
          <div class="banner-grid" id="banner-grid-container">
            <!-- Banners will be dynamically inserted here -->
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- Add Banner Modal -->
  <div id="addBannerModal" class="modal">
    <div class="modal-content">
      <span class="close-btn" onclick="closeModal('addBannerModal')">&times;</span>
      <h3>Add New Banner</h3>
      <form id="addBannerForm" enctype="multipart/form-data">
        <label for="bannerTitle">Banner Title</label>
        <input type="text" id="bannerTitle" name="bannerTitle" placeholder="Enter banner title" required />

        <label for="bannerTargetUrl">Target URL</label>
        <input type="url" id="bannerTargetUrl" name="bannerTargetUrl" placeholder="https://example.com/promotions" required />

        <label for="bannerImage">Banner Image</label>
        <div class="image-preview-container">
          <div class="image-preview" id="addBannerImagePreview" onclick="document.getElementById('addBannerImage').click()">
            <span class="material-icons-outlined">add_photo_alternate</span>
          </div>
          <label for="addBannerImage" class="image-upload-label">Choose Image</label>
          <input type="file" id="addBannerImage" name="bannerImage" accept="image/*" />
        </div>

        <div class="button-group">
          <button type="button" class="action-button cancel" onclick="closeModal('addBannerModal')">Cancel</button>
          <button type="submit" class="action-button">Save Banner</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Edit Banner Modal -->
  <div id="editBannerModal" class="modal">
    <div class="modal-content">
      <span class="close-btn" onclick="closeModal('editBannerModal')">&times;</span>
      <h3>Edit Banner</h3>
      <form id="editBannerForm" enctype="multipart/form-data">
        <input type="hidden" id="editBannerId" name="id" />

        <label for="editBannerTitle">Banner Title</label>
        <input type="text" id="editBannerTitle" name="title" required />

        <label for="editBannerTargetUrl">Target URL</label>
        <input type="url" id="editBannerTargetUrl" name="url" required />

        <label for="editBannerImage">Banner Image</label>
        <div class="image-preview-container">
          <div class="image-preview" id="editBannerImagePreview" onclick="document.getElementById('editBannerImage').click()">
            <img id="currentBannerImage" src="" alt="Current Banner" />
          </div>
          <label for="editBannerImage" class="image-upload-label">Change Image (Optional)</label>
          <input type="file" id="editBannerImage" name="bannerImage" accept="image/*" />
        </div>

        <div class="button-group">
          <button type="button" class="action-button cancel" onclick="closeModal('editBannerModal')">Cancel</button>
          <button type="submit" class="action-button">Update Banner</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Edit Static Page Modal -->
  <div id="editStaticPageModal" class="modal">
    <div class="modal-content">
      <span class="close-btn" onclick="closeModal('editStaticPageModal')">&times;</span>
      <h3 id="editStaticPageTitle">Edit Page</h3>
      <form id="editStaticPageForm">
        <input type="hidden" id="editStaticPageId" name="id" />
        <label for="editStaticPageContent">Page Content</label>
        <textarea id="editStaticPageContent" name="content" rows="15" placeholder="Enter page content..."></textarea>
        <div class="button-group">
          <button type="button" class="action-button cancel" onclick="closeModal('editStaticPageModal')">Cancel</button>
          <button type="submit" class="action-button">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteConfirmationModal" class="modal">
    <div class="modal-content" style="max-width: 440px;">
      <h3>Confirm Deletion</h3>
      <p style="color: var(--text-secondary); margin: 16px 0 24px;">Are you sure you want to delete this banner? This action cannot be undone.</p>
      <div class="button-group">
        <button class="action-button cancel" onclick="closeModal('deleteConfirmationModal')">Cancel</button>
        <button class="action-button delete" id="confirmDeleteButton">Delete</button>
      </div>
    </div>
  </div>

  <script src="cms.js?v=<?= time() ?>"></script>
  <script src="common.js"></script>
</body>
</html>