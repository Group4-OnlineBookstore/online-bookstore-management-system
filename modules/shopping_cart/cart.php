<?php
// modules/shopping_cart/cart.php

require_once __DIR__ . '/../../includes/bootstrap.php';

$items = getCartItems($pdo);
$totals = calculateCartTotals($items);
$csrfToken = getCsrfToken();
$pageTitle = 'Your Cart';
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
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/book_catalogue/css/catalogue.css?v=collection-hero-2">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/shopping_cart/css/cart.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="catalogue-page cart-page">

        <section class="catalogue-heading">
            <span class="section-eyebrow">YOUR SELECTION</span>
            <h1>Shopping Cart</h1>
            <div class="catalogue-divider"><span aria-hidden="true">✦</span></div>
            <p>Review your selected books before checkout.</p>
        </section>

        <section class="catalogue-content">

            <?php if (empty($items)): ?>

                <div class="catalogue-empty">
                    <h2>Your cart is empty</h2>
                    <p>Browse the collection and add a book to get started.</p>
                    <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php"
                       class="btn-primary">
                        Browse Books
                    </a>
                </div>

            <?php else: ?>

                <div class="cart-layout">

                    <div class="cart-items">

                        <?php foreach ($items as $item): ?>

                            <?php
                            $quantity = (int) $item['quantity'];
                            $stock = (int) $item['stock_quantity'];
                            $lineTotal = priceToCents($item['price']) * $quantity / 100;

                            $imagePath = !empty($item['book_image'])
                                ? $item['book_image']
                                : 'assets/images/books/book-placeholder.svg';
                            $imageUrl = BASE_URL . ltrim($imagePath, '/');
                            ?>

                            <article class="cart-item">

                                <img src="<?php echo e($imageUrl); ?>"
                                     alt="Cover of <?php echo e($item['title']); ?>"
                                     class="cart-item-image"
                                     data-fallback="<?php echo BASE_URL; ?>assets/images/books/book-placeholder.svg">

                                <div class="cart-item-info">

                                    <h3><?php echo e($item['title']); ?></h3>

                                    <p class="cart-item-author">
                                        by <?php echo e($item['author']); ?>
                                    </p>

                                    <p>RM <?php echo number_format(priceToCents($item['price']) / 100, 2); ?> each</p>

                                    <?php if ($quantity > $stock): ?>
                                        <p class="cart-warning">
                                            Only <?php echo $stock; ?> left in stock. Please reduce the quantity.
                                        </p>
                                    <?php endif; ?>

                                    <form method="POST"
                                          action="<?php echo BASE_URL; ?>modules/shopping_cart/update_cart.php"
                                          class="cart-qty-form">

                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="book_id" value="<?php echo (int) $item['book_id']; ?>">

                                        <label for="qty-<?php echo (int) $item['book_id']; ?>">Qty</label>
                                        <input type="number"
                                               id="qty-<?php echo (int) $item['book_id']; ?>"
                                               name="quantity"
                                               value="<?php echo $quantity; ?>"
                                               min="1"
                                               max="99">

                                        <button type="submit">Update</button>
                                    </form>

                                    <form method="POST"
                                          action="<?php echo BASE_URL; ?>modules/shopping_cart/remove_from_cart.php"
                                          class="cart-remove-form">

                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="book_id" value="<?php echo (int) $item['book_id']; ?>">

                                        <button type="submit">Remove</button>
                                    </form>

                                </div>

                                <div class="cart-item-total">
                                    RM <?php echo number_format($lineTotal, 2); ?>
                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                    <aside class="cart-summary">

                        <h2>Order Summary</h2>

                        <div class="cart-summary-row">
                            <span>Items</span>
                            <span><?php echo $totals['item_count']; ?></span>
                        </div>

                        <div class="cart-summary-row">
                            <span>Subtotal</span>
                            <span>RM <?php echo number_format($totals['subtotal'], 2); ?></span>
                        </div>

                        <div class="cart-summary-row cart-total">
                            <span>Total</span>
                            <span>RM <?php echo number_format($totals['total'], 2); ?></span>
                        </div>

                        <?php if ($totals['has_stock_issues']): ?>
                            <p class="cart-warning">
                                Some quantities are higher than current stock. Please adjust them before checkout.
                            </p>
                        <?php endif; ?>

                        <?php if ($totals['has_stock_issues']): ?>
                            <button type="button" class="book-details-button" disabled>
                                Update Cart Before Checkout
                            </button>
                        <?php elseif (isMemberSession()): ?>
                            <a href="<?php echo e(BASE_URL . 'modules/payment/checkout.php'); ?>"
                               class="book-details-button">
                                Proceed to Checkout
                            </a>
                        <?php elseif (!isLoggedIn()): ?>
                            <a href="<?php echo e(BASE_URL . 'modules/authentication/login.php?redirect=checkout'); ?>"
                               class="book-details-button">
                                Sign In to Checkout
                            </a>
                        <?php else: ?>
                            <button type="button" class="book-details-button" disabled>
                                Member Account Required
                            </button>
                        <?php endif; ?>

                    </aside>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
