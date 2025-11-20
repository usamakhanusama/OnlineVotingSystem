<?php
// D:\xampp\htdocs\ovs\api\logout.php

// Start session (auth guard usually started earlier)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear session array
$_SESSION = [];

// Expire session cookie if present
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $p['path'] ?: '/',
        $p['domain'] ?: '',
        $p['secure'],
        $p['httponly']
    );
}

// Destroy session
session_destroy();

// Redirect to login page inside /ovs/ (absolute path)
header('Location: /ovs/login.html');
exit;
