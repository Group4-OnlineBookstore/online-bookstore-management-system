<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/search_functions.php';

$hideHeaderSearch = true;
$keyword = trim($_GET['keyword'] ?? '');
$searchBy = $_GET['search_by'] ?? 'all';

if (!in_array($searchBy, ['all', 'title', 'author'], true)) {
    $searchBy = 'all';
}

$books = searchBooks($pdo, $keyword, $searchBy);
$pageTitle = 'Search Books';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | <?php echo e(APP_NAME); ?></title>

    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/header.css?v=header-actions-2">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/book_catalogue/css/catalogue.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/book_search/css/search.css">
</head>

<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="catalogue-page search-page"
          id="book-search"
          data-base-url="<?php echo e(BASE_URL); ?>">

        <section class="catalogue-heading search-heading">
            <span class="section-eyebrow">FIND YOUR NEXT READ</span>
            <h1>Search Our Books</h1>
            <div class="catalogue-divider"><span>✦</span></div>
            <p>Search our collection by book title or author.</p>
        </section>

        <section class="catalogue-content search-content">
            <form class="book-search-form" id="book-search-form"
                  action="<?php echo BASE_URL; ?>modules/book_search/search.php"
                  method="GET">
                <div class="search-input-wrap">
                    <label for="book-keyword">Book title or author</label>
                    <input
                        type="search"
                        id="book-keyword"
                        name="keyword"
                        value="<?php echo e($keyword); ?>"
                        placeholder="Try Atomic Habits or James Clear..."
                        autocomplete="off"
                        maxlength="100">
                </div>

                <div class="search-type-wrap">
                    <label for="search-by">Search by</label>
                    <select id="search-by" name="search_by">
                        <option value="all" <?php echo $searchBy === 'all' ? 'selected' : ''; ?>>Title or Author</option>
                        <option value="title" <?php echo $searchBy === 'title' ? 'selected' : ''; ?>>Book Title</option>
                        <option value="author" <?php echo $searchBy === 'author' ? 'selected' : ''; ?>>Author</option>
                    </select>
                </div>

                <button type="submit" class="search-submit-button">Search Books</button>
            </form>

            <div class="search-results-heading" aria-live="polite">
                <div>
                    <h2>Search Results</h2>
                    <p id="search-result-count">
                        <?php echo count($books); ?>
                        <?php echo count($books) === 1 ? 'book' : 'books'; ?> found
                    </p>
                </div>
                <button type="button" id="clear-search" class="clear-search-button">Clear Search</button>
            </div>

            <div class="book-grid" id="search-results">
                <?php foreach ($books as $book): ?>
                    <?php
                    $imagePath = !empty($book['book_image'])
                        ? $book['book_image']
                        : 'assets/images/books/book-placeholder.svg';
                    $imageUrl = BASE_URL . ltrim($imagePath, '/');
                    ?>
                    <article class="book-card search-book-card">
                        <a class="book-cover-link"
                           href="<?php echo BASE_URL; ?>modules/book_catalogue/book_details.php?id=<?php echo (int) $book['book_id']; ?>">
                            <div class="book-cover">
                                <img class="book-image"
                                     src="<?php echo e($imageUrl); ?>"
                                     alt="Cover of <?php echo e($book['title']); ?>"
                                     data-fallback="<?php echo BASE_URL; ?>assets/images/books/book-placeholder.svg">
                            </div>
                        </a>

                        <div class="book-card-content">
                            <span class="book-category"><?php echo e($book['category'] ?? 'Uncategorised'); ?></span>
                            <h3>
                                <a href="<?php echo BASE_URL; ?>modules/book_catalogue/book_details.php?id=<?php echo (int) $book['book_id']; ?>">
                                    <?php echo e($book['title']); ?>
                                </a>
                            </h3>
                            <p class="book-author">by <?php echo e($book['author']); ?></p>
                            <div class="book-card-bottom">
                                <span class="book-price">RM <?php echo number_format((float) $book['price'], 2); ?></span>
                                <?php if ((int) $book['stock_quantity'] > 0): ?>
                                    <span class="stock-status in-stock">In Stock</span>
                                <?php else: ?>
                                    <span class="stock-status out-of-stock">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                            <a class="book-details-button"
                               href="<?php echo BASE_URL; ?>modules/book_catalogue/book_details.php?id=<?php echo (int) $book['book_id']; ?>">
                                View Details
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="catalogue-empty search-empty" id="search-empty"
                 <?php echo empty($books) ? '' : 'hidden'; ?>>
                 
                <h2>No books found</h2>
                <p>We couldn't find any books matching your search. Please try another title or author.</p>
                <button type="button" id="empty-clear-search" class="btn-primary">View All Books</button>
            </div>

            <p class="search-loading" id="search-loading" hidden>Searching books...</p>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?php echo BASE_URL; ?>modules/book_search/js/search.js"></script>
</body>
</html>
