

<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/send_receipt_email.php';

// Only logged-in members can process payments
if (!isMemberSession()) {
    setFlashMessage('info', 'Please sign in before making a payment.');
    redirect(BASE_URL . 'modules/authentication/login.php');
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'modules/payment/checkout.php');
}

// Validate CSRF token
if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token. Please return to checkout and try again.');
}

// Get authenticated member ID
$user_id = (int) $_SESSION['user_id'];

$payment_method = $_POST['payment_method'] ?? '';
$payment_result = $_POST['payment_result'] ?? '';

if (
    !in_array($payment_method, ['Dummy Card', 'Online Banking'], true) ||
    !in_array($payment_result, ['success', 'failed'], true)
) {
    http_response_code(400);
    exit('Invalid payment information.');
}

$transaction_id = null;
$receipt_number = null;
$total = 0;
$payment_succeeded = false;
$email_status = '';

try {

    $pdo->beginTransaction();

    // 1. Find and lock the member's active cart
    $stmt = $pdo->prepare("
        SELECT cart_id
        FROM carts
        WHERE user_id = ?
          AND status = 'active'
        ORDER BY cart_id DESC
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$user_id]);
    $cart = $stmt->fetch();

    if (!$cart) {
        throw new RuntimeException('No active shopping cart found.');
    }

    $cart_id = (int) $cart['cart_id'];

    // 2. Retrieve cart items and lock book records
    $stmt = $pdo->prepare("
        SELECT
            b.book_id,
            b.title,
            b.price,
            b.stock_quantity,
            ci.quantity
        FROM cart_items ci
        JOIN books b ON ci.book_id = b.book_id
        WHERE ci.cart_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$cart_id]);
    $items = $stmt->fetchAll();

    if (empty($items)) {
        throw new RuntimeException('Your shopping cart is empty.');
    }

    // 3. Validate stock and calculate total
    foreach ($items as $item) {

        if (
            (int) $item['quantity'] <= 0 ||
            (int) $item['stock_quantity'] < (int) $item['quantity']
        ) {
            throw new RuntimeException(
                'Insufficient stock for ' . $item['title']
            );
        }

        $total += (float) $item['price'] * (int) $item['quantity'];
    }

    // 4. Create transaction
    $stmt = $pdo->prepare("
        INSERT INTO transactions
            (user_id, total_amount, status)
        VALUES (?, ?, 'pending')
    ");

    $stmt->execute([$user_id, $total]);

    $transaction_id = (int) $pdo->lastInsertId();

    // 5. Record purchased books
    $stmt = $pdo->prepare("
        INSERT INTO transaction_items
            (transaction_id, book_id, quantity, unit_price_at_purchase)
        VALUES (?, ?, ?, ?)
    ");

    foreach ($items as $item) {

        $stmt->execute([
            $transaction_id,
            (int) $item['book_id'],
            (int) $item['quantity'],
            (float) $item['price']
        ]);
    }

    // 6. Record payment
    $status = $payment_result === 'success'
        ? 'successful'
        : 'failed';

    $stmt = $pdo->prepare("
        INSERT INTO payments
            (transaction_id, payment_method, payment_status, payment_date)
        VALUES (?, ?, ?, NOW())
    ");

    $stmt->execute([
        $transaction_id,
        $payment_method,
        $status
    ]);

    // 7. Process successful or failed payment.
    if ($payment_result === 'success') {

        $stmt = $pdo->prepare("
            UPDATE books
            SET stock_quantity = stock_quantity - ?
            WHERE book_id = ?
              AND stock_quantity >= ?
        ");

        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];

            $quantity = (int) $item['quantity'];
            $book_id = (int) $item['book_id'];

            $stmt->execute([
                $quantity,
                $book_id,
                $quantity
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Stock update failed.');
            }
        }

        // Update transaction
        $stmt = $pdo->prepare("
            UPDATE transactions
            SET status = 'completed'
            WHERE transaction_id = ?
        ");

        $stmt->execute([$transaction_id]);

        // Generate receipt
        $receipt_number = 'RCP-' .
            date('Ymd') . '-' .
            str_pad($transaction_id, 6, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO receipts
                (transaction_id, receipt_number)
            VALUES (?, ?)
        ");

        $stmt->execute([
            $transaction_id,
            $receipt_number
        ]);

        // Complete cart
        $stmt = $pdo->prepare("
            UPDATE carts
            SET status = 'completed'
            WHERE cart_id = ?
        ");

        $stmt->execute([$cart_id]);

        $message = 'Payment successful!';
        $color = 'green';

        $payment_succeeded = true;

    } else {

        // Failed payment: no stock deduction or receipt
        $stmt = $pdo->prepare("
            UPDATE transactions
            SET status = 'failed'
            WHERE transaction_id = ?
        ");

        $stmt->execute([$transaction_id]);

        $message = 'Payment failed. Please try again.';
        $color = 'red';
    }

    // Commit database changes
    $pdo->commit();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Payment processing error: ' . $e->getMessage());

    $message = 'Payment could not be processed. Please check your cart and try again.';
    $color = 'red';

    $transaction_id = null;
    $receipt_number = null;
    $payment_succeeded = false;
}

// 8. Send receipt email only after successful database commit
if ($payment_succeeded) {
    try {
        $stmt = $pdo->prepare("
            SELECT name, email
            FROM users
            WHERE user_id = :user_id
        ");

        $stmt = $pdo->prepare("
            SELECT name, email
            FROM users
            WHERE user_id = ?
        ");

        $stmt->execute([$user_id]);
        $customer = $stmt->fetch();

        if (
            $customer &&
            filter_var($customer['email'], FILTER_VALIDATE_EMAIL)
        ) {

            $email_sent = sendReceiptEmail(
                $customer['email'],
                $customer['name'],
                $receipt_number,
                $total
            );

            $email_status = $email_sent
                ? 'Purchase confirmation email sent successfully!'
                : 'Payment successful, but email could not be sent.';

        } else {

            $email_status = 'Payment successful, but customer email was not found.';
        }

    } catch (Throwable $e) {

        error_log('Receipt email error: ' . $e->getMessage());
        $email_status = 'Payment successful, but email notification failed.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Result</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f4f9;
            text-align: center;
            padding: 60px 15px;
        }

        .result {
            background: white;
            max-width: 550px;
            margin: auto;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h1 {
            color: <?= e($color) ?>;
        }

        .email-status {
            margin-top: 20px;
            padding: 12px;
            background: #f0f4f8;
            border-radius: 6px;
            font-size: 14px;
        }

        a {
            display: inline-block;
            margin: 10px;
            padding: 12px 25px;
            background: #702333;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }
    </style>
</head>

<body>
<div class="result">

    <h1><?= e($message) ?></h1>

    <?php if ($transaction_id): ?>
        <p>Transaction ID: <?= (int) $transaction_id ?></p>
    <?php endif; ?>

    <?php if ($receipt_number): ?>
        <p>Receipt Number: <?= e($receipt_number) ?></p>
        <p>Total Paid: RM <?= number_format($total, 2) ?></p>
    <?php endif; ?>

    <?php if ($email_status !== ''): ?>
        <div class="email-status">
            <?= e($email_status) ?>
        </div>
    <?php endif; ?>

    <a href="<?= e(BASE_URL . 'modules/shopping_cart/cart.php') ?>">
        Back to Shopping Cart
    </a>

</div>
</body>
</html>
