<?php
// modules/shopping_cart/add_to_cart.php

require_once __DIR__ . '/../../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);
$quantity = filter_input(
    INPUT_POST,
    'quantity',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 99]]
);

$bookUrl = BASE_URL . 'modules/book_catalogue/book_details.php?id=' . (int) $bookId;

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('error', 'Your session has expired. Please try again.');
    redirect($bookUrl);
    exit;
}

if (!$bookId || !$quantity) {
    setFlashMessage('error', 'Please choose a valid quantity.');
    redirect($bookUrl);
    exit;
}

$result = addToCart($pdo, (int) $bookId, (int) $quantity);

setFlashMessage($result['ok'] ? 'success' : 'error', $result['message']);
redirect($bookUrl);
exit;