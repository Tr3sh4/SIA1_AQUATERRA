<?php
session_start();

// Clear any existing authenticated session data
$_SESSION['loggedIn'] = false;
unset($_SESSION['userId'], $_SESSION['role'], $_SESSION['email'], $_SESSION['first_name'], $_SESSION['last_name'], $_SESSION['phone'], $_SESSION['birthday'], $_SESSION['gender'], $_SESSION['province'], $_SESSION['city']);

// Flag this visitor as a guest so the UI can adapt if needed
$_SESSION['guest'] = true;

// Redirect to the public homepage
header('Location: index.php');
exit;

