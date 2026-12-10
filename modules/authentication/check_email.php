<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/auth_functions.php';

header('Content-Type: application/json');

$email = normalizeEmail($_GET['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['valid' => false, 'exists' => false]);
    exit;
}

echo json_encode([
    'valid' => true,
    'exists' => isEmailRegistered($pdo, $email),
]);
