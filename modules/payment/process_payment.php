

<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

// Only logged-in members can make payments.
if (!isMemberSession()) {
    redirect(BASE_URL . 'modules/authentication/login.php?redirect=checkout');
}

// Verify CSRF token
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !verifyCsrfToken($_POST['csrf_token'] ?? null)
) {
    http_response_code(403);
    exit('Invalid security token. Please return to checkout and try again.');
}

$user_id = (int) $_SESSION['user_id'];

$payment_method = $_POST['payment_method'] ?? '';
$payment_result = $_POST['payment_result'] ?? '';

$email_status = '';
$payment_succeeded = false;
$receipt_number = null;
$transaction_id = null;
$total = 0;

$message = '';
$color = 'red';

if (
    !in_array($payment_method, ['Dummy Card', 'Online Banking'], true) ||
    !in_array($payment_result, ['success', 'failed'], true)
) {
    die('Invalid payment information.');
}

try {
    $pdo->beginTransaction();

    // 1. Find and lock the member's active cart.
    $cart_id = findActiveCartId($pdo);

    if ($cart_id === null) {
        throw new RuntimeException('No active shopping cart found.');
    }

    $stmt = $pdo->prepare("
        SELECT cart_id
        FROM carts
        WHERE cart_id = :cart_id
          AND user_id = :user_id
          AND status = 'active'
        FOR UPDATE
    ");
    $stmt->execute([
        'cart_id' => $cart_id,
        'user_id' => $user_id
    ]);

    if (!$stmt->fetch()) {
        throw new RuntimeException('Your active cart could not be found.');
    }

    // 2. Retrieve cart items and lock the book records.
    $stmt = $pdo->prepare("
        SELECT
            b.book_id,
            b.title,
            b.price,
            b.stock_quantity,
            ci.quantity
        FROM cart_items ci
        INNER JOIN books b ON b.book_id = ci.book_id
        WHERE ci.cart_id = :cart_id
        FOR UPDATE
    ");

    $stmt->execute(['cart_id' => $cart_id]);
    $items = $stmt->fetchAll();

    if (empty($items)) {
        throw new RuntimeException('Your shopping cart is empty.');
    }

    // 3. Validate stock and calculate the total.
    $total_cents = 0;

    foreach ($items as $item) {
        $quantity = (int) $item['quantity'];
        $stock = (int) $item['stock_quantity'];

        if ($quantity <= 0 || $stock < $quantity) {
            throw new RuntimeException(
                'Insufficient stock for ' . $item['title']
            );
        }

        $total_cents += (int) round((float) $item['price'] * 100)
            * $quantity;
    }

    $total = $total_cents / 100;

    // 4. Create the transaction.
    $stmt = $pdo->prepare("
        INSERT INTO transactions (user_id, total_amount, status)
        VALUES (:user_id, :total, 'pending')
    ");

    $stmt->execute([
        'user_id' => $user_id,
        'total' => $total
    ]);

    $transaction_id = (int) $pdo->lastInsertId();

    // 5. Record purchased books.
    $stmt = $pdo->prepare("
        INSERT INTO transaction_items
        (transaction_id, book_id, quantity, unit_price_at_purchase)
        VALUES (:transaction_id, :book_id, :quantity, :price)
    ");

    foreach ($items as $item) {
        $stmt->execute([
            'transaction_id' => $transaction_id,
            'book_id' => (int) $item['book_id'],
            'quantity' => (int) $item['quantity'],
            'price' => (float) $item['price']
        ]);
    }

    // 6. Record payment status.
    $status = ($payment_result === 'success')
        ? 'successful'
        : 'failed';

    $stmt = $pdo->prepare("
        INSERT INTO payments
        (transaction_id, payment_method, payment_status, payment_date)
        VALUES (:transaction_id, :method, :status, NOW())
    ");

    $stmt->execute([
        'transaction_id' => $transaction_id,
        'method' => $payment_method,
        'status' => $status
    ]);

    // 7. Process successful or failed payment.
    if ($payment_result === 'success') {

        // Deduct stock only after successful payment.
        $stmt = $pdo->prepare("
            UPDATE books
            SET stock_quantity = stock_quantity - :quantity
            WHERE book_id = :book_id
              AND stock_quantity >= :required
        ");

        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];

            $stmt->execute([
                'quantity' => $quantity,
                'book_id' => (int) $item['book_id'],
                'required' => $quantity
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'Stock update failed. Please try again.'
                );
            }
        }

        // Mark transaction as completed.
        $stmt = $pdo->prepare("
            UPDATE transactions
            SET status = 'completed'
            WHERE transaction_id = :transaction_id
        ");
        $stmt->execute(['transaction_id' => $transaction_id]);

        // 8. Generate and save the receipt.
        $receipt_number = 'RCP-' . date('Ymd') . '-'
            . str_pad((string) $transaction_id, 6, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO receipts (transaction_id, receipt_number)
            VALUES (:transaction_id, :receipt_number)
        ");

        $stmt->execute([
            'transaction_id' => $transaction_id,
            'receipt_number' => $receipt_number
        ]);

        // Mark the shopping cart as completed.
        $stmt = $pdo->prepare("
            UPDATE carts
            SET status = 'completed'
            WHERE cart_id = :cart_id
              AND user_id = :user_id
        ");

        $stmt->execute([
            'cart_id' => $cart_id,
            'user_id' => $user_id
        ]);

        $pdo->commit();

        $payment_succeeded = true;
        $message = 'Payment successful!';
        $color = 'green';

    } else {

        // Failed payment: no stock deduction or receipt.
        $stmt = $pdo->prepare("
            UPDATE transactions
            SET status = 'failed'
            WHERE transaction_id = :transaction_id
        ");

        $stmt->execute(['transaction_id' => $transaction_id]);

        $pdo->commit();

        $message = 'Payment failed. Please try again.';
        $color = 'red';
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Payment processing error: ' . $e->getMessage());

    $message = ($e instanceof RuntimeException)
        ? $e->getMessage()
        : 'An error occurred while processing your payment. Please try again.';

    $color = 'red';
    $receipt_number = null;
    $transaction_id = null;
    $payment_succeeded = false;
}

// 9. Send receipt email only after successful payment is committed.
if ($payment_succeeded) {
    try {
        $stmt = $pdo->prepare("
            SELECT name, email
            FROM users
            WHERE user_id = :user_id
        ");

        $stmt->execute(['user_id' => $user_id]);
        $customer = $stmt->fetch();

        // The email helper will be added to the payment module.
        $email_file = __DIR__ . '/send_receipt_email.php';

        if (
            $customer &&
            filter_var($customer['email'], FILTER_VALIDATE_EMAIL) &&
            is_file($email_file)
        ) {
            require_once $email_file;

            if (function_exists('sendReceiptEmail')) {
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
                $email_status = 'Payment successful, but email helper is not configured.';
            }
        } else {
            $email_status = 'Payment successful, but customer email or email helper was not found.';
        }

    } catch (Throwable $emailError) {
        error_log('Receipt email error: ' . $emailError->getMessage());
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
            color: <?php echo htmlspecialchars($color); ?>;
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
            margin-top: 20px;
            padding: 12px 25px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }
    </style>
</head>

<body>
<div class="result">

    <h1><?php echo htmlspecialchars($message); ?></h1>

    <?php if ($transaction_id): ?>
        <p>Transaction ID: <?php echo (int) $transaction_id; ?></p>
    <?php endif; ?>

    <?php if ($receipt_number): ?>
        <p>Receipt Number: <?php echo htmlspecialchars($receipt_number); ?></p>
        <p>Total Paid: RM <?php echo number_format($total, 2); ?></p>
    <?php endif; ?>

    <?php if ($email_status !== ''): ?>
        <div class="email-status">
            <?php echo htmlspecialchars($email_status); ?>
        </div>
    <?php endif; ?>

    <a href="checkout.php">Back to Checkout</a>

</div>
</body>
</html>
