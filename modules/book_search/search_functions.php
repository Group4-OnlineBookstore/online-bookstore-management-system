<?php

/**
 * Search books by title, author, or both.
 * All user input is passed through prepared-statement parameters.
 */
function searchBooks(PDO $pdo, string $keyword = '', string $searchBy = 'all'): array
{
    $keyword = trim($keyword);

    if ($keyword === '') {
        $stmt = $pdo->query("
            SELECT book_id, title, author, price, category,
                   year_published, description, book_image, stock_quantity
            FROM books
            ORDER BY title ASC
        ");
        return $stmt->fetchAll();
    }

    $pattern = '%' . $keyword . '%';

    if ($searchBy === 'title') {
        $sql = "
            SELECT book_id, title, author, price, category,
                   year_published, description, book_image, stock_quantity
            FROM books
            WHERE title LIKE :keyword
            ORDER BY title ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['keyword' => $pattern]);
    } elseif ($searchBy === 'author') {
        $sql = "
            SELECT book_id, title, author, price, category,
                   year_published, description, book_image, stock_quantity
            FROM books
            WHERE author LIKE :keyword
            ORDER BY title ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['keyword' => $pattern]);
    } else {
        $sql = "
            SELECT book_id, title, author, price, category,
                   year_published, description, book_image, stock_quantity
            FROM books
            WHERE title LIKE :title_keyword
               OR author LIKE :author_keyword
            ORDER BY title ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'title_keyword' => $pattern,
            'author_keyword' => $pattern
        ]);
    }

    return $stmt->fetchAll();
}
