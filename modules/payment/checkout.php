
<?php

require_once __DIR__ . '/../../includes/bootstrap.php';

// Only logged-in members can access checkout
if (!isMemberSession()) {
    setFlashMessage(
        'info',
        'Please sign in before proceeding to checkout.'
    );

    redirect(
        BASE_URL . 'modules/authentication/login.php?redirect=checkout'
    );
}

// Get cart information
$cart_items = getCartItems($pdo);
$totals = calculateCartTotals($cart_items);
$csrfToken = getCsrfToken();

$total = $totals['total'];

$error_message = '';

if (empty($cart_items)) {
    $error_message = 'Your shopping cart is empty.';
} elseif ($totals['has_stock_issues']) {
    $error_message = 'Some books in your cart have insufficient stock. Please update your cart.';
}

$pageTitle = 'Checkout';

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

    <style>
        .checkout-page {
            max-width: 1150px;
            margin: 50px auto;
            padding: 20px;
        }

        .checkout-title {
            text-align: center;
            margin-bottom: 35px;
            color: #702333;
        }

        .checkout-layout {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
            align-items: start;
        }

        .checkout-card {
            background: #fffdf9;
            border: 1px solid #e2d8c7;
            padding: 30px;
            border-radius: 8px;
        }

        .checkout-card h2 {
            color: #702333;
            margin-bottom: 20px;
        }

        .checkout-book {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #e5dfd4;
        }

        .checkout-book p {
            margin: 5px 0;
        }

        .checkout-total {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            font-weight: bold;
            font-size: 20px;
            color: #702333;
        }

        .payment-option {
            display: block;
            border: 1px solid #ded5c8;
            padding: 15px;
            margin-bottom: 12px;
            border-radius: 6px;
            cursor: pointer;
        }

        .payment-option:hover {
            border-color: #702333;
        }

        .payment-option input {
            margin-right: 10px;
        }

        .payment-note {
            color: #777;
            font-size: 13px;
            margin-top: 15px;
        }

        .checkout-button {
            width: 100%;
            padding: 15px;
            margin-top: 20px;
            background: #702333;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }

        .checkout-button:hover {
            background: #541927;
        }

        .checkout-button:disabled {
            background: #999;
            cursor: not-allowed;
        }

        .checkout-error {
            background: #fff0ed;
            border: 1px solid #e3aaa0;
            color: #9b3025;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        @media (max-width: 750px) {
            .checkout-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="checkout-page">

        <h1 class="checkout-title">Checkout</h1>

        <?php if ($error_message !== ''): ?>

            <div class="checkout-error">
                <?php echo e($error_message); ?>
            </div>

            <p>
                <a href="<?php echo BASE_URL; ?>modules/shopping_cart/cart.php">
                    Return to Shopping Cart
                </a>
            </p>

        <?php else: ?>

            <div class="checkout-layout">

                <!-- Order Summary -->
                <section class="checkout-card">

                    <h2>Order Summary</h2>

                    <?php foreach ($cart_items as $item): ?>

                        <div class="checkout-book">

                            <div>
                                <strong>
                                    <?php echo e($item['title']); ?>
                                </strong>

                                <p>
                                    by <?php echo e($item['author']); ?>
                                </p>

                                <p>
                                    Quantity: <?php echo (int) $item['quantity']; ?>
                                </p>
                            </div>

                            <strong>
                                RM <?php
                                echo number_format(
                                    priceToCents($item['price'])
                                    * (int) $item['quantity'] / 100,
                                    2
                                );
                                ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                    <div class="checkout-total">
                        <span>Total</span>

                        <span>
                            RM <?php echo number_format($total, 2); ?>
                        </span>
                    </div>

                </section>

                <!-- Payment Information -->
                <section class="checkout-card">

                    <h2>Payment Information</h2>

                    <form
                        method="POST"
                        action="<?php echo BASE_URL; ?>modules/payment/process_payment.php"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo e($csrfToken); ?>"
                        >

                        <h3>Select Payment Method</h3>

                        <label class="payment-option">
                            <input
                                type="radio"
                                name="payment_method"
                                value="Dummy Card"
                                required
                            >
                            Dummy Card
                        </label>

                        <label class="payment-option">
                            <input
                                type="radio"
                                name="payment_method"
                                value="Online Banking"
                                required
                            >
                            Online Banking
                        </label>

                        <h3>Payment Test Result</h3>

                        <label class="payment-option">
                            <input
                                type="radio"
                                name="payment_result"
                                value="success"
                                required
                            >
                            Simulate Successful Payment
                        </label>

                        <label class="payment-option">
                            <input
                                type="radio"
                                name="payment_result"
                                value="failed"
                                required
                            >
                            Simulate Failed Payment
                        </label>

                        <p class="payment-note">
                            This is a demonstration payment system.
                            No real money will be charged.
                        </p>

                        <button
                            type="submit"
                            class="checkout-button"
                        >
                            Confirm Payment
                        </button>

                    </form>

                </section>

            </div>

        <?php endif; ?>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
