
<?php
session_start();

require_once __DIR__ . '/../dbconfig/database.php';

// Temporary test account: John
$user_id = 1;

$cart_items = [];
$total = 0;
$cart_id = null;
$error_message = "";

// Find John's active shopping cart
$cart_sql = "
    SELECT cart_id
    FROM carts
    WHERE user_id = ? AND status = 'active'
    ORDER BY cart_id DESC
    LIMIT 1
";

$stmt = $conn->prepare($cart_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$cart_result = $stmt->get_result();

if ($cart = $cart_result->fetch_assoc()) {

    $cart_id = $cart['cart_id'];

    // Retrieve books in the cart
    $items_sql = "
        SELECT
            b.book_id,
            b.title,
            b.author,
            b.price,
            b.book_image,
            ci.quantity
        FROM cart_items ci
        JOIN books b ON ci.book_id = b.book_id
        WHERE ci.cart_id = ?
    ";

    $item_stmt = $conn->prepare($items_sql);
    $item_stmt->bind_param("i", $cart_id);
    $item_stmt->execute();

    $items_result = $item_stmt->get_result();

    while ($item = $items_result->fetch_assoc()) {

        $item['subtotal'] = $item['price'] * $item['quantity'];

        $total += $item['subtotal'];

        $cart_items[] = $item;
    }

    $item_stmt->close();

    if (empty($cart_items)) {
        $error_message = "Your shopping cart is empty.";
    }

} else {
    $error_message = "No active shopping cart found.";
}

$stmt->close();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BookStore - Checkout</title>

    <link rel="stylesheet" href="../css/checkout.css">
</head>

<body>

<div class="main-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <h2>BookStore</h2>
        <p>Member Panel</p>

        <a href="../index.php">Dashboard</a>
        <a href="../index.php">Book Catalogue</a>
        <a href="../index.php">Shopping Cart</a>
        <a href="checkout.php" class="active">Checkout</a>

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

            <?php if (!empty($error_message)): ?>

                <div class="book">
                    <p><?php echo escape($error_message); ?></p>
                </div>

            <?php else: ?>

                <?php foreach ($cart_items as $item): ?>

                    <div class="book">

                        <strong>
                            <?php echo escape($item['title']); ?>
                        </strong>

                        <p>
                            Author: <?php echo escape($item['author']); ?>
                        </p>

                        <p>
                            Price: RM <?php echo number_format($item['price'], 2); ?>
                        </p>

                        <p>
                            Quantity: <?php echo (int)$item['quantity']; ?>
                        </p>

                        <p>
                            Subtotal:
                            RM <?php echo number_format($item['subtotal'], 2); ?>
                        </p>

                    </div>

                <?php endforeach; ?>

                <h3 class="order-total">
                    Total Amount: RM <?php echo number_format($total, 2); ?>
                </h3>

            <?php endif; ?>

        </div>

        <!-- PAYMENT INFORMATION -->
        <div class="payment-section">

            <h2>Payment Information</h2>

            <?php if (empty($error_message)): ?>

                
<form action="process_payment.php" method="POST">

    <label>Choose Payment Method</label>

    <div class="payment-methods">

        <label class="payment-card">
            <input type="radio"
                   name="payment_method"
                   value="Dummy Card"
                   required>

            <span class="payment-icon">💳</span>
            <span class="payment-title">Dummy Card</span>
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
            <span class="payment-title">Online Banking</span>
            <span class="payment-description">
                Simulated online banking
            </span>
        </label>

    </div>

    <label for="payment_result">Dummy Payment Test</label>

    <select name="payment_result"
            id="payment_result"
            required>

        <option value="">Select Payment Result</option>
        <option value="success">Simulate Successful Payment</option>
        <option value="failed">Simulate Failed Payment</option>

    </select>

    <button type="submit">Confirm Payment</button>

</form>


            <?php else: ?>

                <p>Please add books to your shopping cart before checkout.</p>

                <a href="../index.php">Return to Bookstore</a>

            <?php endif; ?>

        </div>

    </main>

</div>

</body>
</html>
