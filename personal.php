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
    'first_name' => '',
    'last_name'  => '',
    'email'      => $email,
    'phone'      => '',
    'birthday'   => '',
    'gender'     => '',
    'province'   => '',
    'city'       => '',
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $birthday = $_POST['birthday'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $province = $_POST['province'] ?? '';
    $city = $_POST['city'] ?? '';

    if (empty($email)) {
        die("No user email found in session.");
    }

    $stmt = $conn->prepare("UPDATE users 
        SET first_name=?, last_name=?, phone=?, birthday=?, gender=?, province=?, city=? 
        WHERE email=?");

    $stmt->bind_param("ssssssss", $first_name, $last_name, $phone, $birthday, $gender, $province, $city, $email);

    if ($stmt->execute()) {
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        $_SESSION['phone'] = $phone;
        $_SESSION['birthday'] = $birthday;
        $_SESSION['gender'] = strtolower($gender);
        $_SESSION['province'] = $province;
        $_SESSION['city'] = $city;
        $success_message = "Profile updated successfully!";
    } else {
        $success_message = "Update failed: " . $stmt->error;
    }

    $stmt->close();
}

// Fetch latest user data
if ($email) {
    $stmt = $conn->prepare("SELECT first_name, last_name, phone, birthday, gender, province, city FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($first_name, $last_name, $phone, $birthday, $gender, $province, $city);
    if ($stmt->fetch()) {
        $customer['first_name'] = $first_name;
        $customer['last_name']  = $last_name;
        $customer['phone']      = $phone;
        $customer['birthday']   = $birthday;
        $customer['gender']     = strtolower($gender);
        $customer['province']   = $province;
        $customer['city']       = $city;
    }
    $stmt->close();
}

// ===== Header counts =====

// Total Orders
$orderCount = 0;
if($userId){
    $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE user_id=?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->bind_result($orderCount);
    $stmt->fetch();
    $stmt->close();
}

// Total Addresses
$addressCount = 0;
if($userId){
    $stmt = $conn->prepare("SELECT COUNT(*) FROM addresses WHERE user_id=?");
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
<title>Personal Data - AquaTerra</title>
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
            <?php if(isset($success_message)): ?>
            <div style="background: #d1fae5; color: #065f46; padding: 15px 20px; border-radius: 12px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                <i class="fa fa-check-circle"></i>
                <span><?= $success_message ?></span>
            </div>
            <?php endif; ?>

            <div class="form-actions">
                <h3 class="title" style="margin: 0; border: none;">Personal Data</h3>
                <button class="btn-edit-profile" id="editProfileBtn">
                    <i class="fa fa-edit"></i> Edit Profile
                </button>
            </div>

            <div class="data-display" id="dataDisplay">
                <div class="data-group">
                    <div class="data-label">First Name</div>
                    <div class="data-value"><?= htmlspecialchars($customer['first_name'] ?: 'Not set') ?></div>
                </div>
                <div class="data-group">
                    <div class="data-label">Last Name</div>
                    <div class="data-value"><?= htmlspecialchars($customer['last_name'] ?: 'Not set') ?></div>
                </div>
                <div class="data-group full-width">
                    <div class="data-label">Email Address</div>
                    <div class="data-value"><?= htmlspecialchars($customer['email']) ?></div>
                </div>
                <div class="data-group">
                    <div class="data-label">Phone Number</div>
                    <div class="data-value"><?= htmlspecialchars($customer['phone'] ?: 'Not set') ?></div>
                </div>
                <div class="data-group">
                    <div class="data-label">Birthday</div>
                    <div class="data-value"><?= $customer['birthday'] ? date('F j, Y', strtotime($customer['birthday'])) : 'Not set' ?></div>
                </div>
                <div class="data-group">
                    <div class="data-label">Gender</div>
                    <div class="data-value"><?= ucfirst(str_replace('-', ' ', $customer['gender'] ?: 'Not set')) ?></div>
                </div>
                <div class="data-group">
                    <div class="data-label">Province</div>
                    <div class="data-value"><?= htmlspecialchars($customer['province'] ?: 'Not set') ?></div>
                </div>
                <div class="data-group">
                    <div class="data-label">City</div>
                    <div class="data-value"><?= htmlspecialchars($customer['city'] ?: 'Not set') ?></div>
                </div>
            </div>

            <form class="personal-data-form" id="dataForm" action="" method="POST" style="display: none;">
                <div class="field">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($customer['first_name']) ?>" required>
                </div>
                <div class="field">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($customer['last_name']) ?>" required>
                </div>
                <div class="field full-row">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($customer['email']) ?>" readonly>
                </div>
                <div class="field">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($customer['phone']) ?>" placeholder="+63 912 345 6789" required>
                </div>
                <div class="field">
                    <label for="birthday">Birthday *</label>
                    <input type="date" id="birthday" name="birthday" value="<?= htmlspecialchars($customer['birthday']) ?>" required>
                </div>
                <div class="field">
                    <label for="gender">Gender *</label>
                    <select id="gender" name="gender" required>
                        <option value="male" <?= ($customer['gender'] == 'male') ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= ($customer['gender'] == 'female') ? 'selected' : '' ?>>Female</option>
                        <option value="prefer-not-to-say" <?= ($customer['gender'] == 'prefer-not-to-say') ? 'selected' : '' ?>>Prefer not to say</option>
                    </select>
                </div>
                <div class="field">
                    <label for="province">Province *</label>
                    <input type="text" id="province" name="province" value="<?= htmlspecialchars($customer['province']) ?>" placeholder="e.g., Metro Manila" required>
                </div>
                <div class="field">
                    <label for="city">City *</label>
                    <input type="text" id="city" name="city" value="<?= htmlspecialchars($customer['city']) ?>" placeholder="e.g., Quezon City" required>
                </div>
                <div class="field full-row" style="display: flex; flex-direction: row; gap: 15px;">
                    <button class="btn-save" type="submit" style="flex: 1;">
                        <i class="fa fa-save"></i> Save Changes
                    </button>
                    <button class="btn-cancel-edit" type="button" id="cancelEditBtn">
                        <i class="fa fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </section>
    </div>
</main>

<script>
// Edit Profile Toggle
const editBtn = document.getElementById('editProfileBtn');
const cancelBtn = document.getElementById('cancelEditBtn');
const dataDisplay = document.getElementById('dataDisplay');
const dataForm = document.getElementById('dataForm');

editBtn.addEventListener('click', () => {
    dataDisplay.style.display = 'none';
    dataForm.style.display = 'grid';
    editBtn.style.display = 'none';
});

cancelBtn.addEventListener('click', () => {
    dataDisplay.style.display = 'grid';
    dataForm.style.display = 'none';
    editBtn.style.display = 'inline-flex';
});
</script>

</body>
</html>