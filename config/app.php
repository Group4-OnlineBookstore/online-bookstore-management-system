<?php

// Application configuration

define('APP_NAME', 'BookHaven');

define('BASE_URL', '/online-bookstore-management-system/');

// Application timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
