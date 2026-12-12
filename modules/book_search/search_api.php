<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/search_functions.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $keyword = trim($_GET['keyword'] ?? '');
    $searchBy = $_GET['search_by'] ?? 'all';

    if (!in_array($searchBy, ['all', 'title', 'author'], true)) {
        $searchBy = 'all';
    }

    if (mb_strlen($keyword) > 100) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Search keyword is too long.']);
        exit;
    }

    $books = searchBooks($pdo, $keyword, $searchBy);

    echo json_encode([
        'success' => true,
        'books' => $books
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to search books right now.'
    ]);
}
