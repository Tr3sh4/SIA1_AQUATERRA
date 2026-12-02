<?php
session_start();

// If a session exists, destroy it before processing a new login
if (isset($_SESSION['loggedIn']) && $_SESSION['loggedIn'] === true) {
    session_unset();
    session_destroy();
    session_start();
}


require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/config/oauth.php';

$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate input
    if (empty($email) || empty($password)) {
        $loginError = "Please enter both email and password.";
    } else {
        // Prepare secure query
        $stmt = $conn->prepare("
            SELECT id, first_name, last_name, password, role, phone, birthday, gender, province, city 
            FROM users 
            WHERE email = ?
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            $loginError = "No account found. Please sign up first.";
        } else {
            $stmt->bind_result(
                $id, $first_name, $last_name, $hashed_password, 
                $role, $phone, $birthday, $gender, $province, $city
            );
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {
                session_regenerate_id(true);
                $_SESSION['pending_user'] = [
                    'id'         => $id,
                    'role'       => $role,
                    'email'      => $email,
                    'first_name' => $first_name,
                    'last_name'  => $last_name,
                    'phone'      => $phone,
                    'birthday'   => $birthday,
                    'gender'     => $gender,
                    'province'   => $province,
                    'city'       => $city,
                    'source'     => 'password',
                ];

                header("Location: verify-2fa.php");
                exit;
            } else {
                $loginError = "Invalid password. Please try again.";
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
  <title>Login - AquaTerra: Aquarium & Terrarium Shop</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- LOGIN CONTENT -->
  <main class="container">
    <section>
      <div class="card" style="padding:24px; max-width:420px; margin:40px auto">
        <form id="loginForm" method="post" action="">
          <div class="field" style="margin-bottom:12px">
            <center><h3 class="title">Login</h3></center>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" placeholder="you@email.com" required>
          </div>
          <div class="field" style="margin-bottom:20px">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="••••••••" required>
          </div>
          <button class="btn" style="width:100%" type="submit">Login</button>
          <div style="text-align:center; margin:12px 0; color:#6c7a89;">or</div>
          <a href="google-login.php" class="btn" style="width:100%; background:#4285F4; display:flex; align-items:center; justify-content:center; gap:10px;">
            <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google" style="width:18px; height:18px;">
            Continue with Google
          </a>
          <hr style="margin:16px 0; border:none; border-top:1px solid #eee">
          <div style="text-align:center">
            <a href="guest.php" class="btn" style="display:inline-block; width:auto; background:transparent; border:none; color:var(--blue);">Continue as Guest</a>
          </div>
          <?php if($loginError): ?>
            <p id="loginError" style="color:#c0392b; text-align:center; margin-top:8px"><?= htmlspecialchars($loginError) ?></p>
          <?php endif; ?>
          <p style="text-align:center; margin-top:8px">
            <small>Don't have an account? <a href="signup.php" class="modal-link">Sign up here.</a></small>
          </p>
        </form>
      </div>
    </section>
  </main>

</body>
</html>
