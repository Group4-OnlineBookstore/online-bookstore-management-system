
<?php

require_once __DIR__ . '/../../includes/bootstrap.php';

// Only logged-in members can access checkout
if (!isMemberSession()) {
    setFlashMessage('info', 'Please sign in before proceeding to checkout.');
    redirect(BASE_URL . 'modules/authentication/login.php?redirect=checkout');
}

// Get the logged-in member's cart
$cart_items = getCartItems($pdo);
$totals = calculateCartTotals($cart_items);

$total = $totals['total'];
$error_message = '';

if (empty($cart_items)) {
    $error_message = 'Your shopping cart is empty.';
}

if ($totals['has_stock_issues']) {
    $error_message = 'Some books in your cart have insufficient stock. Please update your cart.';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BookStore - Checkout</title>

    <!-- Update this path if your CSS is stored elsewhere -->
    <link rel="stylesheet" href="../../assets/css/checkout.css">
</head>

<body>

<div class="main-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <h2>BookStore</h2>
        <p>Member Panel</p>

        <a href="<?= e(BASE_URL . 'modules/member_dashboard/dashboard.php') ?>">
            Dashboard
        </a>

        <a href="<?= e(BASE_URL . 'modules/book_catalogue/') ?>">
            Book Catalogue
        </a>

        <a href="<?= e(BASE_URL . 'modules/shopping_cart/cart.php') ?>">
            Shopping Cart
        </a>

        <a href="<?= e(BASE_URL . 'modules/payment/checkout.php') ?>"
           class="active">
            Checkout
        </a>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <h1 class="page-heading">Checkout</h1>

        <p class="page-description">
            Review your payment details and complete your purchase.
        </p>

        <!-- ORDER SUMMARY -->
        <div class="order-summary">

            <h2>Order Summary</h2>

            <p>Review your selected books before payment.</p>

            <?php if ($error_message !== ''): ?>

                <div class="book">
                    <p><?= e($error_message) ?></p>
                </div>

            <?php else: ?>

                <?php foreach ($cart_items as $item): ?>

                    <?php
                    $subtotal = (float) $item['price'] * (int) $item['quantity'];
                    ?>

                    <div class="book">

                        <strong><?= e($item['title']) ?></strong>

                        <p>
                            Author: <?= e($item['author']) ?>
                        </p>

                        <p>
                            Price: RM <?= number_format((float) $item['price'], 2) ?>
                        </p>

                        <p>
                            Quantity: <?= (int) $item['quantity'] ?>
                        </p>

                        <p>
                            Subtotal: RM <?= number_format($subtotal, 2) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

                <h3 class="order-total">
                    Total Amount: RM <?= number_format((float) $total, 2) ?>
                </h3>

            <?php endif; ?>

        </div>

        <!-- PAYMENT INFORMATION -->
        <div class="payment-section">

            <h2>Payment Information</h2>

            <?php if ($error_message === ''): ?>

                <form action="process_payment.php" method="POST">

                    <!-- CSRF protection -->
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(getCsrfToken()) ?>">

                    <label>Choose Payment Method</label>

                    <div class="payment-methods">

                        <label class="payment-card">

                            <input type="radio"
                                   name="payment_method"
                                   value="Dummy Card"
                                   required>

                            <span class="payment-icon">💳</span>

                            <span class="payment-title">
                                Dummy Card
                            </span>

                            <span class="payment-description">
                                Simulated card payment
                            </span>

                        </label>

                        <label class="payment-card">

                            <input type="radio"
                                   name="payment_method"
                                   value="Online Banking"
                                   required>

                            <span class="payment-icon">🏦</span>

                            <span class="payment-title">
                                Online Banking
                            </span>

                            <span class="payment-description">
                                Simulated online banking
                            </span>

                        </label>

                    </div>

                    <label for="payment_result">
                        Dummy Payment Test
                    </label>

                    <select name="payment_result"
                            id="payment_result"
                            required>

                        <option value="">
                            Select Payment Result
                        </option>

                        <option value="success">
                            Simulate Successful Payment
                        </option>

                        <option value="failed">
                            Simulate Failed Payment
                        </option>

                    </select>

                    <button type="submit">
                        Confirm Payment
                    </button>

                </form>

            <?php else: ?>

                <p>
                    Please check your shopping cart before proceeding.
                </p>

                <a href="<?= e(BASE_URL . 'modules/shopping_cart/cart.php') ?>">
                    Return to Shopping Cart
                </a>

            <?php endif; ?>

        </div>

    </main>

</div>

</body>
</html>
