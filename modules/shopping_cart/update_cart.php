<?php
// modules/shopping_cart/update_cart.php

require_once __DIR__ . '/../../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$cartUrl = BASE_URL . 'modules/shopping_cart/cart.php';

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('error', 'Your session has expired. Please try again.');
    redirect($cartUrl);
    exit;
}

$bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

if (!$bookId || $quantity === false || $quantity === null) {
    setFlashMessage('error', 'Please enter a valid quantity.');
    redirect($cartUrl);
    exit;
}

$result = updateCartQuantity($pdo, (int) $bookId, (int) $quantity);

setFlashMessage($result['ok'] ? 'success' : 'error', $result['message']);
redirect($cartUrl);
exit;