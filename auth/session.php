<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json');

$isLoggedIn = !empty($_SESSION['loggedIn']);
$isGuest = !empty($_SESSION['guest']) && !$isLoggedIn;

$response = [
    'loggedIn' => $isLoggedIn,
    'guest' => $isGuest,
];

if ($isLoggedIn) {
    $response['user'] = [
        'id' => $_SESSION['userId'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'firstName' => $_SESSION['first_name'] ?? null,
        'lastName' => $_SESSION['last_name'] ?? null,
    ];
}

echo json_encode($response);

