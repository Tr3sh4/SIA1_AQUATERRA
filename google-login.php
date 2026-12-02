<?php
session_start();

require_once __DIR__ . '/config/oauth.php';

$params = [
    'response_type' => 'code',
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'scope' => 'openid email profile',
    'access_type' => 'offline',
    'include_granted_scopes' => 'true',
    'prompt' => 'select_account consent',
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

header('Location: ' . $authUrl);
exit;

