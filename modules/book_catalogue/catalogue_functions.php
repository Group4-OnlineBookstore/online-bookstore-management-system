<?php

/**
 * Retrieve all distinct book categories.
 */
function getBookCategories(PDO $pdo): array
{
    $sql = "
        SELECT DISTINCT category
        FROM books
        WHERE category IS NOT NULL
          AND TRIM(category) <> ''
        ORDER BY category ASC
    ";

    $stmt = $pdo->query($sql);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Retrieve books, optionally filtered by category.
 */
function getBooks(PDO $pdo, ?string $category = null): array
{
    if ($category !== null && $category !== '') {
        $sql = "
            SELECT
                book_id,
                title,
                author,
                price,
                category,
                year_published,
                description,
                book_image,
                stock_quantity
            FROM books
            WHERE category = :category
            ORDER BY title ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['category' => $category]);

    } else {
        $sql = "
            SELECT
                book_id,
                title,
                author,
                price,
                category,
                year_published,
                description,
                book_image,
                stock_quantity
            FROM books
            ORDER BY title ASC
        ";

        $stmt = $pdo->query($sql);
    }

    return $stmt->fetchAll();
}

/**
 * Retrieve one book using its ID.
 */
function getBookById(PDO $pdo, int $bookId): ?array
{
    $sql = "
        SELECT
            book_id,
            title,
            author,
            price,
            category,
            year_published,
            description,
            book_image,
            stock_quantity
        FROM books
        WHERE book_id = :book_id
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'book_id' => $bookId
    ]);

    $book = $stmt->fetch();

    return $book ?: null;
}
