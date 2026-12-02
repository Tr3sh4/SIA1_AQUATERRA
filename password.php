<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// Database connection
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "store_db";

require_once __DIR__ . '/config/db_connect.php';

$email = $_SESSION['email'] ?? '';
$userId = $_SESSION['userId'] ?? 0;

$customer = [
    'first_name' => $_SESSION['first_name'] ?? '',
    'last_name'  => $_SESSION['last_name'] ?? '',
    'email'      => $email,
    'phone'      => $_SESSION['phone'] ?? '',
    'birthday'   => $_SESSION['birthday'] ?? '',
    'gender'     => $_SESSION['gender'] ?? '',
    'province'   => $_SESSION['province'] ?? '',
    'city'       => $_SESSION['city'] ?? '',
];

$error_message = '';
$success_message = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
        $error_message = "All fields are required.";
    } elseif ($new_password !== $confirm_new_password) {
        $error_message = "New passwords do not match.";
    } elseif (strlen($new_password) < 8) {
        $error_message = "New password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
        $error_message = "New password must include uppercase, lowercase, and numbers.";
    } else {
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($stored_password);
        $stmt->fetch();
        $stmt->close();
        
        if (password_verify($current_password, $stored_password)) {
            // Update password
            $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $hashed_new_password, $email);
            
            if ($stmt->execute()) {
                $success_message = "Password changed successfully!";
            } else {
                $error_message = "Failed to update password. Please try again.";
            }
            $stmt->close();
        } else {
            $error_message = "Current password is incorrect.";
        }
    }
}

// Fetch total orders
$orderCount = 0;
if($userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->bind_result($orderCount);
    $stmt->fetch();
    $stmt->close();
}

// Fetch total addresses
$addressCount = 0;
if($userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM addresses WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->bind_result($addressCount);
    $stmt->fetch();
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Password - AquaTerra</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="profile.css?v=<?= time() ?>">
</head>
<body>

<div class="top-nav">
    <button class="back-btn" onclick="window.location.href='products.php'">
        <i class="fa fa-arrow-left"></i> Back to Shop
    </button>
</div>

<br></br>
<main class="container">
    <div class="profile-header">
        <div class="profile-avatar">
            <?= strtoupper(substr($customer['first_name'] ?: 'U', 0, 1) . substr($customer['last_name'] ?: 'S', 0, 1)) ?>
        </div>
        <div class="profile-info">
            <h2><?= htmlspecialchars(($customer['first_name'] ?: 'User') . ' ' . ($customer['last_name'] ?: 'Account')) ?></h2>
            <div class="info-grid">
                <div class="info-item">
                    <i class="fa fa-envelope"></i>
                    <span><?= htmlspecialchars($customer['email']) ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-phone"></i>
                    <span><?= htmlspecialchars($customer['phone'] ?: 'No phone added') ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-map-marker-alt"></i>
                    <span><?= htmlspecialchars(($customer['city'] ?: 'City') . ', ' . ($customer['province'] ?: 'Province')) ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-birthday-cake"></i>
                    <span><?= $customer['birthday'] ? date('F j, Y', strtotime($customer['birthday'])) : 'No birthday set' ?></span>
                </div>
            </div>
        </div>
        <div class="profile-stats">
            <div class="stat-item">
                <span class="stat-value"><?= $orderCount ?></span>
                <span class="stat-label">Total Orders</span>
            </div>
            <div class="stat-item">
                <span class="stat-value"><?= $addressCount ?></span>
                <span class="stat-label">Addresses</span>
            </div>
        </div>
    </div>

    <div class="profile-dashboard">
        <aside class="profile-nav">
            <h3>MY ACCOUNT</h3>
            <div class="profile-nav-links">
                <a href="profile.php" class="tab-link active"><i class="fa fa-box-open"></i> Orders</a>
                <a href="order_history.php" class="tab-link"><i class="fa fa-history"></i> Order History</a>
                <a href="personal.php" class="tab-link"><i class="fa fa-user"></i> Personal data</a>
                <a href="password.php" class="tab-link"><i class="fa fa-lock"></i> Change password</a>
                <a href="address.php" class="tab-link"><i class="fa fa-home"></i> Addresses</a>
            </div>
            <div class="profile-logout">
                <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Sign out</a>
            </div>
        </aside>

        <section class="profile-content">
            <h3 class="title">Change Password</h3>

            <?php if($error_message): ?>
            <div style="background: #fee2e2; color: #991b1b; padding: 15px 20px; border-radius: 12px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                <i class="fa fa-exclamation-circle"></i>
                <span><?= $error_message ?></span>
            </div>
            <?php endif; ?>

            <?php if($success_message): ?>
            <div style="background: #d1fae5; color: #065f46; padding: 15px 20px; border-radius: 12px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                <i class="fa fa-check-circle"></i>
                <span><?= $success_message ?></span>
            </div>
            <?php endif; ?>

            <div class="form-view">
                <form class="form-container" action="" method="POST">
                    <p style="grid-column: 1 / -1; color: #64748b; margin-bottom: 15px; font-size: 0.9rem;">
                        <i class="fa fa-info-circle"></i> Your password must be at least 8 characters long and include uppercase, lowercase, and numbers.
                    </p>
                    <div class="field full-row">
                        <label for="current_password">Current Password *</label>
                        <input type="password" id="current_password" name="current_password" placeholder="Enter your current password" required>
                    </div>
                    <div class="field full-row">
                        <label for="new_password">New Password *</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
                    </div>
                    <div class="field full-row">
                        <label for="confirm_new_password">Confirm New Password *</label>
                        <input type="password" id="confirm_new_password" name="confirm_new_password" placeholder="Confirm new password" required>
                    </div>
                    <button class="btn-save full-row" type="submit">
                        <i class="fa fa-lock"></i> Update Password
                    </button>
                </form>
            </div>
        </section>
    </div>
</main>

</body>
</html>