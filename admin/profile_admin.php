<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
  header("Location: login.php");
  exit;
}

// Fetch user data from session or database
$userId = $_SESSION['userId'] ?? 0;
$userName = $_SESSION['first_name'] ?? 'AA Admin';
$userEmail = $_SESSION['email'] ?? 'aa@gmail.com';
$userRole = $_SESSION['role'] ?? 'Administrator';
$userPhone = $_SESSION['phone'] ?? '+63 912 345 6789';
$userJoinDate = $_SESSION['join_date'] ?? 'January 15, 2024';
$userLastLogin = $_SESSION['last_login'] ?? 'October 26, 2025 - 2:30 PM';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>My Profile - Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet" />
  <link rel="stylesheet" href="style.css?v=<?= time() ?>">
  <link rel="stylesheet" href="profile_admin.css?v=<?= time() ?>">
  
</head>
<body class="dark-theme">
  <div class="grid-container">
    <!-- ===== HEADER ===== -->
    <header class="header">
      <div class="menu-icon" onclick="openSidebar()">
        <span class="material-icons-outlined">menu</span>
      </div>

      <div class="header-left">
        <input type="text" placeholder="Search..." />
      </div>

      <div class="header-right">
        <div class="header-icon" id="notification-icon" onclick="toggleDropdown('notificationDropdown')">
          <span class="material-icons-outlined">notifications</span>
          <span class="notification-badge" style="display:none">0</span>
        </div>

        <div class="header-icon" id="profile-icon" onclick="toggleDropdown('profileDropdown')">
          <span class="material-icons-outlined">account_circle</span>
        </div>
      </div>

      <!-- ===== NOTIFICATIONS ===== -->
      <?php include __DIR__ . '/includes/notification_panel.php'; ?>

      <!-- ===== PROFILE MENU ===== -->
       <div id="profileDropdown" class="dropdown-menu">
            <div class="dropdown-content">
                <div class="profile-info">
                    <div>
                        <h4 style="margin: 0; color: var(--text-color);"><?php echo $userName; ?></h4>
                        <p style="font-size: 0.9em; color: var(--text-secondary); margin: 0;">Administrator</p>
                    </div>
                </div>
                <hr>
                <a href="profile_admin.php"><span class="material-icons-outlined">account_circle</span> My Profile</a>
                <a href="accountsettings.php"><span class="material-icons-outlined">settings</span> Settings</a>
                <a href="logout.php" class="logout"><span class="material-icons-outlined">logout</span> Logout</a>
            </div>
        </div>
    </header>

    <!-- ===== SIDEBAR ===== -->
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
        <li class="sidebar-list-item"><a href="settings.php"><span class="material-icons-outlined">settings</span> Settings</a></li>
      </ul>
    </aside>

    <!-- ===== MAIN CONTENT ===== -->
    <main class="main-container">
      <div class="profile-wrapper">
        <!-- Alert Messages -->
        <div id="successAlert" class="alert alert-success">
          <span class="material-icons-outlined">check_circle</span>
          <span>Profile updated successfully!</span>
        </div>

        <div id="errorAlert" class="alert alert-error">
          <span class="material-icons-outlined">error</span>
          <span>An error occurred. Please try again.</span>
        </div>

        <!-- Profile Header -->
        <div class="profile-header">
          <div class="profile-header-content">
            <div class="profile-avatar-wrapper">
              <div class="profile-avatar">
                <span class="material-icons-outlined">account_circle</span>
              </div>
              <div class="avatar-upload-btn" title="Change avatar">
                <span class="material-icons-outlined">photo_camera</span>
              </div>
            </div>
            <div class="profile-header-info">
              <h1><?= htmlspecialchars($userName) ?></h1>
              <div class="user-email">
                <span class="material-icons-outlined">email</span>
                <?= htmlspecialchars($userEmail) ?>
              </div>
              <div class="profile-badges">
                <div class="badge">
                  <span class="material-icons-outlined">verified</span>
                  <?= htmlspecialchars($userRole) ?>
                </div>
                <div class="badge">
                  <span class="material-icons-outlined">schedule</span>
                  Member since <?= htmlspecialchars($userJoinDate) ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-card-header">
              <span class="stat-card-label">Total Orders</span>
              <div class="stat-card-icon">
                <span class="material-icons-outlined">shopping_cart</span>
              </div>
            </div>
            <div class="stat-card-value">247</div>
            <div class="stat-card-change">
              <span class="material-icons-outlined">trending_up</span>
              +12% from last month
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card-header">
              <span class="stat-card-label">Products Managed</span>
              <div class="stat-card-icon">
                <span class="material-icons-outlined">inventory_2</span>
              </div>
            </div>
            <div class="stat-card-value">128</div>
            <div class="stat-card-change">
              <span class="material-icons-outlined">trending_up</span>
              +8 this week
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card-header">
              <span class="stat-card-label">Active Sessions</span>
              <div class="stat-card-icon">
                <span class="material-icons-outlined">devices</span>
              </div>
            </div>
            <div class="stat-card-value">3</div>
            <div class="stat-card-change negative">
              <span class="material-icons-outlined">trending_down</span>
              -1 from yesterday
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card-header">
              <span class="stat-card-label">Last Login</span>
              <div class="stat-card-icon">
                <span class="material-icons-outlined">login</span>
              </div>
            </div>
            <div class="stat-card-value" style="font-size: 16px; margin-top: 8px;">
              <?= htmlspecialchars($userLastLogin) ?>
            </div>
          </div>
        </div>

        <!-- Content Grid -->
        <div class="profile-content-grid">
          <!-- Personal Information -->
          <div class="content-card">
            <div class="content-card-header">
              <span class="material-icons-outlined">person</span>
              <h3>Personal Information</h3>
            </div>
            <form id="profileForm" method="POST" action="update_profile.php">
              <div class="form-grid">
                <div class="form-row">
                  <div class="form-group">
                    <label for="firstName">First Name</label>
                    <input type="text" id="firstName" name="first_name" value="<?= htmlspecialchars(explode(' ', $userName)[0] ?? 'AA') ?>" required />
                  </div>
                  <div class="form-group">
                    <label for="lastName">Last Name</label>
                    <input type="text" id="lastName" name="last_name" value="<?= htmlspecialchars(explode(' ', $userName)[1] ?? 'Admin') ?>" required />
                  </div>
                </div>

                <div class="form-group">
                  <label for="email">Email Address</label>
                  <input type="email" id="email" name="email" value="<?= htmlspecialchars($userEmail) ?>" required />
                </div>

                <div class="form-group">
                  <label for="phone">Phone Number</label>
                  <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($userPhone) ?>" />
                </div>

                <div class="button-group">
                  <button type="submit" class="btn btn-primary">
                    <span class="material-icons-outlined">save</span>
                    Save Changes
                  </button>
                  <button type="button" class="btn btn-secondary">
                    <span class="material-icons-outlined">cancel</span>
                    Cancel
                  </button>
                </div>
              </div>
            </form>
          </div>

          <!-- Account Information -->
          <div class="content-card">
            <div class="content-card-header">
              <span class="material-icons-outlined">info</span>
              <h3>Account Information</h3>
            </div>
            <div class="info-list">
              <div class="info-item">
                <div class="info-item-icon">
                  <span class="material-icons-outlined">badge</span>
                </div>
                <div class="info-item-content">
                  <div class="info-item-label">User ID</div>
                  <div class="info-item-value">#<?= str_pad($userId, 6, '0', STR_PAD_LEFT) ?></div>
                </div>
              </div>

              <div class="info-item">
                <div class="info-item-icon">
                  <span class="material-icons-outlined">admin_panel_settings</span>
                </div>
                <div class="info-item-content">
                  <div class="info-item-label">Account Role</div>
                  <div class="info-item-value"><?= htmlspecialchars($userRole) ?></div>
                </div>
              </div>

              <div class="info-item">
                <div class="info-item-icon">
                  <span class="material-icons-outlined">calendar_today</span>
                </div>
                <div class="info-item-content">
                  <div class="info-item-label">Join Date</div>
                  <div class="info-item-value"><?= htmlspecialchars($userJoinDate) ?></div>
                </div>
              </div>

              <div class="info-item">
                <div class="info-item-icon">
                  <span class="material-icons-outlined">verified_user</span>
                </div>
                <div class="info-item-content">
                  <div class="info-item-label">Account Status</div>
                  <div class="info-item-value">Verified & Active</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Security Settings -->
          <div class="content-card">
            <div class="content-card-header">
              <span class="material-icons-outlined">lock</span>
              <h3>Security Settings</h3>
            </div>
            <form id="securityForm" method="POST" action="update_password.php">
              <div class="form-grid">
                <div class="form-group">
                  <label for="currentPassword">Current Password</label>
                  <input type="password" id="currentPassword" name="current_password" placeholder="Enter current password" />
                </div>

                <div class="form-group">
                  <label for="newPassword">New Password</label>
                  <input type="password" id="newPassword" name="new_password" placeholder="Enter new password" />
                  <small class="form-hint">Must be at least 8 characters with letters and numbers</small>
                </div>

                <div class="form-group">
                  <label for="confirmPassword">Confirm New Password</label>
                  <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm new password" />
                </div>

                <div class="button-group">
                  <button type="submit" class="btn btn-primary">
                    <span class="material-icons-outlined">update</span>
                    Update Password
                  </button>
                </div>
              </div>
            </form>
          </div>

          <!-- Session Management -->
          <div class="content-card">
            <div class="content-card-header">
              <span class="material-icons-outlined">devices</span>
              <h3>Active Sessions</h3>
            </div>
            <div class="info-list">
              <div class="info-item">
                <div class="info-item-icon">
                  <span class="material-icons-outlined">computer</span>
                </div>
                <div class="info-item-content">
                  <div class="info-item-label">Windows Desktop</div>
                  <div class="info-item-value">Chrome 119 • Quezon City, PH</div>
                  <small class="form-hint" style="margin-top: 4px;">Active now • This device</small>
                </div>
              </div>

              <div class="info-item">
                <div class="info-item-icon">
                  <span class="material-icons-outlined">phone_android</span>
                </div>
                <div class="info-item-content">
                  <div class="info-item-label">iPhone 14</div>
                  <div class="info-item-value">Safari • Manila, PH</div>
                  <small class="form-hint" style="margin-top: 4px;">Last active 2 hours ago</small>
                </div>
              </div>

              <div class="info-item">
                <div class="info-item-icon">
                  <span class="material-icons-outlined">laptop_mac</span>
                </div>
                <div class="info-item-content">
                  <div class="info-item-label">MacBook Pro</div>
                  <div class="info-item-value">Safari 17 • Makati, PH</div>
                  <small class="form-hint" style="margin-top: 4px;">Last active yesterday</small>
                </div>
              </div>
            </div>
            <div class="button-group" style="margin-top: 20px;">
              <button type="button" class="btn btn-danger">
                <span class="material-icons-outlined">logout</span>
                Sign Out All Devices
              </button>
            </div>
          </div>
        </div>

        <!-- Recent Activity - Full Width -->
        <div class="content-card full-width-card">
          <div class="content-card-header">
            <span class="material-icons-outlined">history</span>
            <h3>Recent Activity</h3>
          </div>
          <ul class="activity-timeline">
            <li class="activity-item">
              <div class="activity-icon">
                <span class="material-icons-outlined">edit</span>
              </div>
              <div class="activity-content">
                <div class="activity-text">
                  Updated product details for <strong>"Acrylic Nano Tank 10L"</strong>
                </div>
                <div class="activity-meta">
                  <div class="activity-time">
                    <span class="material-icons-outlined">schedule</span>
                    3 minutes ago
                  </div>
                  <div class="activity-time">
                    <span class="material-icons-outlined">category</span>
                    Products
                  </div>
                </div>
              </div>
            </li>

            <li class="activity-item">
              <div class="activity-icon">
                <span class="material-icons-outlined">shopping_cart</span>
              </div>
              <div class="activity-content">
                <div class="activity-text">
                  Processed order <strong>#1002</strong> for customer Fergus Pabalan
                </div>
                <div class="activity-meta">
                  <div class="activity-time">
                    <span class="material-icons-outlined">schedule</span>
                    10 minutes ago
                  </div>
                  <div class="activity-time">
                    <span class="material-icons-outlined">category</span>
                    Orders
                  </div>
                </div>
              </div>
            </li>

            <li class="activity-item">
              <div class="activity-icon">
                <span class="material-icons-outlined">login</span>
              </div>
              <div class="activity-content">
                <div class="activity-text">
                  Logged in to the admin dashboard from <strong>Windows Desktop</strong>
                </div>
                <div class="activity-meta">
                  <div class="activity-time">
                    <span class="material-icons-outlined">schedule</span>
                    1 hour ago
                  </div>
                  <div class="activity-time">
                    <span class="material-icons-outlined">category</span>
                    Security
                  </div>
                </div>
              </div>
            </li>

            <li class="activity-item">
              <div class="activity-icon">
                <span class="material-icons-outlined">inventory</span>
              </div>
              <div class="activity-content">
                <div class="activity-text">
                  Updated inventory levels for <strong>5 products</strong> in the aquarium category
                </div>
                <div class="activity-meta">
                  <div class="activity-time">
                    <span class="material-icons-outlined">schedule</span>
                    3 hours ago
                  </div>
                  <div class="activity-time">
                    <span class="material-icons-outlined">category</span>
                    Inventory
                  </div>
                </div>
              </div>
            </li>

            <li class="activity-item">
              <div class="activity-icon">
                <span class="material-icons-outlined">add_box</span>
              </div>
              <div class="activity-content">
                <div class="activity-text">
                  Created new product bundle <strong>"Mossy Terrarium Set"</strong> with 4 items
                </div>
                <div class="activity-meta">
                  <div class="activity-time">
                    <span class="material-icons-outlined">schedule</span>
                    Yesterday at 4:30 PM
                  </div>
                  <div class="activity-time">
                    <span class="material-icons-outlined">category</span>
                    Products
                  </div>
                </div>
              </div>
            </li>

            <li class="activity-item">
              <div class="activity-icon">
                <span class="material-icons-outlined">group_add</span>
              </div>
              <div class="activity-content">
                <div class="activity-text">
                  Created new user account for <strong>Neo Regalado</strong> with customer role
                </div>
                <div class="activity-meta">
                  <div class="activity-time">
                    <span class="material-icons-outlined">schedule</span>
                    2 days ago
                  </div>
                  <div class="activity-time">
                    <span class="material-icons-outlined">category</span>
                    Users
                  </div>
                </div>
              </div>
            </li>

            <li class="activity-item">
              <div class="activity-icon">
                <span class="material-icons-outlined">settings</span>
              </div>
              <div class="activity-content">
                <div class="activity-text">
                  Updated system settings for <strong>email notifications</strong>
                </div>
                <div class="activity-meta">
                  <div class="activity-time">
                    <span class="material-icons-outlined">schedule</span>
                    3 days ago
                  </div>
                  <div class="activity-time">
                    <span class="material-icons-outlined">category</span>
                    Settings
                  </div>
                </div>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </main>
  </div>

  <script src="common.js"></script>
  <script src="profile.js"></script>
  <script>
    // Form submission handlers
    document.getElementById('profileForm')?.addEventListener('submit', function(e) {
      e.preventDefault();
      const successAlert = document.getElementById('successAlert');
      successAlert.classList.add('show');
      setTimeout(() => {
        successAlert.classList.remove('show');
      }, 4000);
      
      // In production, submit the form data via AJAX
      // this.submit();
    });

    document.getElementById('securityForm')?.addEventListener('submit', function(e) {
      e.preventDefault();
      const newPass = document.getElementById('newPassword').value;
      const confirmPass = document.getElementById('confirmPassword').value;
      
      if (newPass !== confirmPass) {
        const errorAlert = document.getElementById('errorAlert');
        errorAlert.querySelector('span:last-child').textContent = 'Passwords do not match!';
        errorAlert.classList.add('show');
        setTimeout(() => {
          errorAlert.classList.remove('show');
        }, 4000);
        return;
      }
      
      const successAlert = document.getElementById('successAlert');
      successAlert.querySelector('span:last-child').textContent = 'Password updated successfully!';
      successAlert.classList.add('show');
      setTimeout(() => {
        successAlert.classList.remove('show');
        this.reset();
      }, 4000);
      
      // In production, submit the form data via AJAX
      // this.submit();
    });

    // Avatar upload handler
    document.querySelector('.avatar-upload-btn')?.addEventListener('click', function() {
      // In production, trigger file input
      alert('Avatar upload feature - connect to file input');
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