<?php
session_start();

if (!isset($_SESSION['pending_user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/includes/auth_helpers.php';
require_once __DIR__ . '/config/mail.php';

$pending = $_SESSION['pending_user'];
$statusMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['resend'])) {
        $result = create_and_send_login_otp($conn, $pending);
        if ($result['success']) {
            $statusMessage = $result['message'];
        } else {
            $errorMessage = $result['message'];
        }
    } else {
        $code = trim($_POST['code'] ?? '');
        if ($code === '') {
            $errorMessage = 'Enter the 6-digit code we emailed you.';
        } elseif (!preg_match('/^\d{6}$/', $code)) {
            $errorMessage = 'Codes are 6 digits. Check the email and try again.';
        } else {
            if (verify_login_otp($conn, (int) $pending['id'], $code)) {
                $conn->close();
                finalize_login($pending);
            } else {
                $errorMessage = 'Invalid or expired code. Please check your email and try again.';
            }
        }
    }
} else {
    $result = create_and_send_login_otp($conn, $pending);
    if ($result['success']) {
        $statusMessage = $result['message'];
    } else {
        $errorMessage = $result['message'];
    }
}

$conn->close();
$maskedEmail = mask_email($pending['email'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - AquaTerra</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container" style="max-width:440px; margin:40px auto;">
        <div class="card" style="padding:24px;">
            <h3 class="title" style="text-align:center;">Check Your Email</h3>
            <p style="text-align:center; opacity:.75;">
                We sent a 6-digit security code to <strong><?= htmlspecialchars($maskedEmail) ?></strong>.
                Enter the code below to continue.
            </p>
            <?php if ($statusMessage): ?>
                <p style="color:#1e8449; text-align:center;"><?= htmlspecialchars($statusMessage) ?></p>
            <?php endif; ?>
            <?php if ($errorMessage): ?>
                <p style="color:#c0392b; text-align:center;"><?= htmlspecialchars($errorMessage) ?></p>
            <?php endif; ?>
            <form method="post">
                <div class="field" style="margin:20px 0;">
                    <label for="code">Verification Code</label>
                    <input type="text" id="code" name="code" required pattern="\d{6}" placeholder="123456" inputmode="numeric">
                </div>
                <button class="btn" type="submit" style="width:100%;">Verify &amp; Continue</button>
            </form>
            <form method="post" style="margin-top:16px; text-align:center;">
                <input type="hidden" name="resend" value="1">
                <button class="btn outline" type="submit" style="width:100%;">Resend Code</button>
            </form>
            <p style="text-align:center; margin-top:12px; opacity:.7;">Tip: check your spam or promotions folder if you don’t see the email.</p>
        </div>
    </main>
</body>
</html>

