<?php

// Application configuration

define('APP_NAME', 'BookHaven');

define('BASE_URL', '/online_bookstore/');

// Application timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
