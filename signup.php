<?php
session_start();

// Redirect logged-in users away from signup
if (isset($_SESSION['loggedIn']) && $_SESSION['loggedIn']) {
    header("Location: customer/index.php");
    exit;
}

// Database connection (centralized)
require_once __DIR__ . '/config/db_connect.php';

$signupError = '';
$signupSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'] ?? '';
    $last_name  = $_POST['last_name'] ?? '';
    $email      = $_POST['email'] ?? '';
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirmPassword'] ?? '';
    $phone      = $_POST['phone'] ?? '';
    $birthday   = $_POST['birthday'] ?? '';
    $gender     = $_POST['gender'] ?? '';
    $province   = $_POST['province'] ?? '';
    $city       = $_POST['city'] ?? '';

    if ($password !== $confirm) {
        $signupError = "Passwords do not match.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $signupError = "Email is already registered. Please login.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, phone, birthday, gender, province, city) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insert->bind_param("sssssssss", $first_name, $last_name, $email, $hashed_password, $phone, $birthday, $gender, $province, $city);

            if ($insert->execute()) {
                $signupSuccess = true; // flag success
            } else {
                $signupError = "Error creating account. Please try again.";
            }
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign Up - AquaTerra: Aquarium & Terrarium Shop</title>
  <link rel="stylesheet" href="style.css">
  <style>
    @keyframes slideUp {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .animate-form {
      animation: slideUp 0.5s ease-out forwards;
    }
  </style>
</head>
<body>
  <br>
  <main class="container" style="margin-top: 20px;">
    <div class="card" style="padding:20px; max-width:640px; margin:auto">
      <form class="animate-form" style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" method="POST" action="">
        <div style="grid-column:1 / span 2; text-align:center;">
          <h3 class="title">Sign Up</h3>
        </div>
        <?php if($signupError): ?>
          <p style="color:#c0392b; grid-column:1 / span 2; text-align:center;"><?= htmlspecialchars($signupError) ?></p>
        <?php endif; ?>
        <div class="field">
          <label for="first_name">First Name</label>
          <input type="text" id="first_name" name="first_name" placeholder="Juan" required>
        </div>
        <div class="field">
          <label for="last_name">Last Name</label>
          <input type="text" id="last_name" name="last_name" placeholder="Dela Cruz" required>
        </div>
        <div class="field" style="grid-column:1 / span 2;">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" placeholder="you@email.com" required>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <div class="field">
          <label for="confirmPassword">Confirm Password</label>
          <input type="password" id="confirmPassword" name="confirmPassword" placeholder="••••••••" required>
        </div>
        <div class="field">
          <label for="phone">Phone Number</label>
          <input type="tel" id="phone" name="phone" placeholder="09xxxxxxxxx" required>
        </div>
        <div class="field">
          <label for="birthday">Birthday</label>
          <input type="date" id="birthday" name="birthday" required>
        </div>
        <div class="field">
          <label for="gender">Gender</label>
          <select id="gender" name="gender" required>
            <option value="" disabled selected>Select your gender</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="prefer-not-to-say">Prefer not to say</option>
          </select>
        </div>
        <div class="field">
          <label for="province">Province</label>
          <input type="text" id="province" name="province" placeholder="e.g., Metro Manila" required>
        </div>
        <div class="field" style="grid-column:1 / span 2; margin-bottom:20px;">
          <label for="city">City</label>
          <input type="text" id="city" name="city" placeholder="e.g., Quezon City" required>
        </div>
        <button class="btn" style="width:100%; grid-column:1 / span 2;" type="submit">Create Account</button>
        <p style="text-align:center; margin-top:8px; grid-column:1 / span 2;">
          <small>Already have an account? <a href="login.php" class="modal-link">Log in here.</a></small>
        </p>
      </form>
    </div>
  </main>

  <?php if($signupSuccess): ?>
    <script>
      alert("Account created successfully!");
      window.location.href = "login.php";
    </script>
  <?php endif; ?>
</body>
</html>
