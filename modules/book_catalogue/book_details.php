<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/catalogue_functions.php';

// Validate book ID.
$bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$bookId || $bookId < 1) {
    http_response_code(404);
    $book = null;
} else {
    $book = getBookById($pdo, $bookId);
}

if (!$book) {
    http_response_code(404);
}

$bookDetailsCssPath = __DIR__ . '/css/book-details.css';
$bookDetailsCssVersion = is_file($bookDetailsCssPath) ? filemtime($bookDetailsCssPath) : time();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $book ? e($book['title']) : 'Book Not Found'; ?>
        | <?php echo e(APP_NAME); ?>
    </title>

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/style.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/header.css?v=header-actions-2">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/navbar.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>assets/css/footer.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>modules/book_catalogue/css/catalogue.css">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>modules/book_catalogue/css/book-details.css?v=<?php echo (int) $bookDetailsCssVersion; ?>">

    <link rel="stylesheet"
          href="<?php echo BASE_URL; ?>modules/shopping_cart/css/cart.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/header.php'; ?>

    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <?php $flashMessage = getFlashMessage(); ?>

    <?php if ($flashMessage): ?>
        <div class="cart-feedback <?php echo e($flashMessage['type']); ?>"
            role="alert">
            <?php echo e($flashMessage['message']); ?>
        </div>
    <?php endif; ?>

    <main class="catalogue-page details-page">

        <?php if (!$book): ?>

            <section class="catalogue-empty">

                <h1>Book Not Found</h1>

                <p>
                    Sorry, the requested book could not be found.
                </p>

                <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php"
                   class="btn-primary">
                    Return to Book Collection
                </a>

            </section>

        <?php else: ?>

            <?php
            $imagePath = !empty($book['book_image'])
                ? $book['book_image']
                : 'assets/images/books/book-placeholder.svg';

            $imageUrl = BASE_URL . ltrim($imagePath, '/');
            ?>

            <div class="details-container">

                <div class="breadcrumb">

                    <a href="<?php echo BASE_URL; ?>index.php">
                        Home
                    </a>

                    <span>/</span>

                    <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php">
                        All Books
                    </a>

                    <span>/</span>

                    <span><?php echo e($book['title']); ?></span>

                </div>

                <section class="book-details-layout">

                    <div class="details-image-container">

                        <img
                            src="<?php echo e($imageUrl); ?>"
                            alt="Cover of <?php echo e($book['title']); ?>"
                            class="details-book-image book-image"
                            data-fallback="<?php echo BASE_URL; ?>assets/images/books/book-placeholder.svg">

                    </div>

                    <div class="details-information">

                        <span class="details-category">
                            <?php echo e($book['category'] ?? 'Uncategorised'); ?>
                        </span>

                        <h1><?php echo e($book['title']); ?></h1>

                        <p class="details-author">
                            Written by <?php echo e($book['author']); ?>
                        </p>

                        <div class="details-divider"></div>

                        <div class="details-price">
                            RM <?php echo number_format((float) $book['price'], 2); ?>
                        </div>

                        <div class="details-stock">

                            <?php if ((int) $book['stock_quantity'] > 0): ?>

                                <span class="stock-status in-stock">
                                    In Stock
                                </span>

                                <span>
                                    <?php echo (int) $book['stock_quantity']; ?>
                                    copies available
                                </span>

                            <?php else: ?>

                                <span class="stock-status out-of-stock">
                                    Out of Stock
                                </span>

                            <?php endif; ?>

                        </div>

                        <div class="book-metadata">

                            <div>
                                <strong>Category</strong>
                                <span><?php echo e($book['category'] ?? 'Not specified'); ?></span>
                            </div>

                            <div>
                                <strong>Publication Year</strong>
                                <span><?php echo e($book['year_published'] ?? 'Not specified'); ?></span>
                            </div>

                        </div>

                        <div class="details-description">

                            <h2>About This Book</h2>

                            <p>
                                <?php
                                echo nl2br(
                                    e($book['description'] ?? 'No description available.')
                                );
                                ?>
                            </p>

                        </div>

                        <?php if ((int) $book['stock_quantity'] > 0): ?>

                            <form method="POST"
                                  action="<?php echo BASE_URL; ?>modules/shopping_cart/add_to_cart.php"
                                  class="add-to-cart-form">

                                <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                                <input type="hidden" name="book_id" value="<?php echo (int) $book['book_id']; ?>">

                                <label for="quantity">Quantity</label>
                                <input type="number"
                                       id="quantity"
                                       name="quantity"
                                       value="1"
                                       min="1"
                                       max="<?php echo min(99, (int) $book['stock_quantity']); ?>"
                                       required>

                                <button type="submit" class="book-details-button">
                                    Add to Cart
                                </button>

                            </form>

                        <?php else: ?>

                            <button type="button"
                                    class="book-details-button"
                                    disabled>
                                Currently Unavailable
                            </button>

                        <?php endif; ?>

                        <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php"
                           class="back-to-catalogue">
                            &larr; Back to Book Collection
                        </a>

                    </div>

                </section>

            </div>

        <?php endif; ?>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="<?php echo BASE_URL; ?>modules/book_catalogue/js/catalogue.js"></script>

</body>
</html>
