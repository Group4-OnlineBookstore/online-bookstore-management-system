<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/catalogue_functions.php';

// Get selected category from URL.
$selectedCategory = trim($_GET['category'] ?? '');

if ($selectedCategory === '') {
    $selectedCategory = null;
}

// Retrieve categories and books.
$categories = getBookCategories($pdo);
$books = getBooks($pdo, $selectedCategory);

// Validate selected category.
if (
    $selectedCategory !== null &&
    !in_array($selectedCategory, $categories, true)
) {
    http_response_code(400);
    $books = [];
}

$pageTitle = 'Book Collection';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo e($pageTitle); ?> | <?php echo e(APP_NAME); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/style.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/header.css?v=header-actions-2">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/navbar.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/footer.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>modules/book_catalogue/css/catalogue.css?v=category-anchor-1">
</head>

<body>

    <?php include __DIR__ . '/../../includes/header.php'; ?>

    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="catalogue-page">

        <section class="catalogue-heading">

            <span class="section-eyebrow">EXPLORE BOOKHAVEN</span>

            <h1>Our Book Collection</h1>

            <div class="catalogue-divider">
                <span>✦</span>
            </div>

            <p>
                Discover stories, knowledge and inspiration
                waiting to be explored.
            </p>

        </section>

        <section class="catalogue-content">

            <div class="catalogue-toolbar">

                <div class="catalogue-results">

                    <h2>
                        <?php
                        echo $selectedCategory
                            ? e($selectedCategory)
                            : 'All Books';
                        ?>
                    </h2>

                    <p>
                        <?php echo count($books); ?>
                        <?php echo count($books) === 1 ? 'book' : 'books'; ?>
                        found
                    </p>

                </div>

                <form method="GET"
                      action="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php"
                      class="category-filter"
                      id="category-filter">

                    <label for="category">Browse by category</label>

                    <select
                        name="category"
                        id="category"
                        onchange="this.form.submit()">

                        <option value="">All Categories</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?php echo e($category); ?>"
                                <?php echo $selectedCategory === $category
                                    ? 'selected'
                                    : ''; ?>>

                                <?php echo e($category); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </form>

            </div>

            <?php if (empty($books)): ?>

                <div class="catalogue-empty">

                    <span class="empty-icon">馃摎</span>

                    <h2>No books found</h2>

                    <p>
                        We couldn't find any books in this category.
                        Please explore another category.
                    </p>

                    <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php"
                       class="btn-primary">

                        View All Books

                    </a>

                </div>

            <?php else: ?>

                <div class="book-grid">

                    <?php foreach ($books as $book): ?>

                        <?php
                        $imagePath = !empty($book['book_image'])
                            ? $book['book_image']
                            : 'assets/images/books/book-placeholder.svg';

                        $imageUrl = BASE_URL . ltrim($imagePath, '/');
                        ?>

                        <article class="book-card">

                            <a class="book-cover-link"
                               href="<?php echo BASE_URL; ?>modules/book_catalogue/book_details.php?id=<?php echo (int) $book['book_id']; ?>">

                                <div class="book-cover">

                                    <img
                                        src="<?php echo e($imageUrl); ?>"
                                        alt="Cover of <?php echo e($book['title']); ?>"
                                        class="book-image"
                                        data-fallback="<?php echo BASE_URL; ?>assets/images/books/book-placeholder.svg">

                                </div>

                            </a>

                            <div class="book-card-content">

                                <span class="book-category">
                                    <?php echo e($book['category'] ?? 'Uncategorised'); ?>
                                </span>

                                <h3>
                                    <a href="<?php echo BASE_URL; ?>modules/book_catalogue/book_details.php?id=<?php echo (int) $book['book_id']; ?>">
                                        <?php echo e($book['title']); ?>
                                    </a>
                                </h3>

                                <p class="book-author">
                                    by <?php echo e($book['author']); ?>
                                </p>

                                <div class="book-card-bottom">

                                    <span class="book-price">
                                        RM <?php echo number_format((float) $book['price'], 2); ?>
                                    </span>

                                    <?php if ((int) $book['stock_quantity'] > 0): ?>

                                        <span class="stock-status in-stock">
                                            In Stock
                                        </span>

                                    <?php else: ?>

                                        <span class="stock-status out-of-stock">
                                            Out of Stock
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <a
                                    href="<?php echo BASE_URL; ?>modules/book_catalogue/book_details.php?id=<?php echo (int) $book['book_id']; ?>"
                                    class="book-details-button">

                                    View Details

                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?php echo BASE_URL; ?>modules/book_catalogue/js/catalogue.js"></script>

</body>
</html>
