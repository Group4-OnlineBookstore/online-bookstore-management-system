
<?php
session_start();

require_once "../dbconfig/database.php";
require_once "../email/send_receipt_email.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Temporary test account: John
$user_id = 1;

$payment_method = $_POST['payment_method'] ?? '';
$payment_result = $_POST['payment_result'] ?? '';

$email_status = "";
$payment_succeeded = false;
$receipt_number = null;
$transaction_id = null;
$total = 0;

if (
    !in_array($payment_method, ['Dummy Card', 'Online Banking'], true) ||
    !in_array($payment_result, ['success', 'failed'], true)
) {
    die("Invalid payment information.");
}

try {

    $conn->begin_transaction();

    // 1. Find the member's active cart
    $stmt = $conn->prepare(
        "SELECT cart_id FROM carts
         WHERE user_id = ? AND status = 'active'
         LIMIT 1 FOR UPDATE"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $cart = $stmt->get_result()->fetch_assoc();

    if (!$cart) {
        throw new Exception("No active shopping cart found.");
    }

    $cart_id = (int)$cart['cart_id'];

    // 2. Retrieve cart books and lock stock records
    $stmt = $conn->prepare(
        "SELECT
            b.book_id,
            b.title,
            b.price,
            b.stock_quantity,
            ci.quantity
         FROM cart_items ci
         JOIN books b ON ci.book_id = b.book_id
         WHERE ci.cart_id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("i", $cart_id);
    $stmt->execute();

    $result = $stmt->get_result();

    $items = [];
    $total = 0;

    while ($row = $result->fetch_assoc()) {

        if (
            $row['quantity'] <= 0 ||
            $row['stock_quantity'] < $row['quantity']
        ) {
            throw new Exception(
                "Insufficient stock for " . $row['title']
            );
        }

        $items[] = $row;

        $total +=
            (float)$row['price'] * (int)$row['quantity'];
    }

    if (count($items) === 0) {
        throw new Exception("Your shopping cart is empty.");
    }

    // 3. Create transaction record
    $stmt = $conn->prepare(
        "INSERT INTO transactions
         (user_id, total_amount, status)
         VALUES (?, ?, 'pending')"
    );

    $stmt->bind_param("id", $user_id, $total);
    $stmt->execute();

    $transaction_id = $conn->insert_id;

    // 4. Record purchased books
    $stmt = $conn->prepare(
        "INSERT INTO transaction_items
         (transaction_id, book_id, quantity,
          unit_price_at_purchase)
         VALUES (?, ?, ?, ?)"
    );

    foreach ($items as $item) {

        $book_id = (int)$item['book_id'];
        $quantity = (int)$item['quantity'];
        $price = (float)$item['price'];

        $stmt->bind_param(
            "iiid",
            $transaction_id,
            $book_id,
            $quantity,
            $price
        );

        $stmt->execute();
    }

    // 5. Determine dummy payment result
    if ($payment_result === 'success') {
        $status = 'successful';
    } else {
        $status = 'failed';
    }

    // 6. Record payment information
    $stmt = $conn->prepare(
        "INSERT INTO payments
         (transaction_id, payment_method,
          payment_status, payment_date)
         VALUES (?, ?, ?, NOW())"
    );

    $stmt->bind_param(
        "iss",
        $transaction_id,
        $payment_method,
        $status
    );

    $stmt->execute();

    // 7. Handle successful payment
    if ($payment_result === 'success') {

        // Deduct stock only after successful payment
        $stmt = $conn->prepare(
            "UPDATE books
             SET stock_quantity = stock_quantity - ?
             WHERE book_id = ?
             AND stock_quantity >= ?"
        );

        foreach ($items as $item) {

            $book_id = (int)$item['book_id'];
            $quantity = (int)$item['quantity'];

            $stmt->bind_param(
                "iii",
                $quantity,
                $book_id,
                $quantity
            );

            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception(
                    "Stock update failed. Please try again."
                );
            }
        }

        // Update transaction status
        $stmt = $conn->prepare(
            "UPDATE transactions
             SET status = 'completed'
             WHERE transaction_id = ?"
        );

        $stmt->bind_param("i", $transaction_id);
        $stmt->execute();

        // 8. Generate unique receipt number
        $receipt_number = 'RCP-' .
            date('Ymd') . '-' .
            str_pad($transaction_id, 6, '0', STR_PAD_LEFT);

        $stmt = $conn->prepare(
            "INSERT INTO receipts
             (transaction_id, receipt_number)
             VALUES (?, ?)"
        );

        $stmt->bind_param(
            "is",
            $transaction_id,
            $receipt_number
        );

        $stmt->execute();

        // Mark cart as completed
        $stmt = $conn->prepare(
            "UPDATE carts
             SET status = 'completed'
             WHERE cart_id = ?"
        );

        $stmt->bind_param("i", $cart_id);
        $stmt->execute();

        // Commit successful payment
        $conn->commit();

        $payment_succeeded = true;

        $message = "Payment successful!";
        $color = "green";

    } else {

        // Failed payment:
        // No stock deduction and no receipt generation

        $stmt = $conn->prepare(
            "UPDATE transactions
             SET status = 'failed'
             WHERE transaction_id = ?"
        );

        $stmt->bind_param("i", $transaction_id);
        $stmt->execute();

        // Commit failed payment record
        $conn->commit();

        $message = "Payment failed. Please try again.";
        $color = "red";

    }

} catch (Throwable $e) {

    // Roll back database changes if an error occurs
    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Ignore rollback errors
    }

    $message = "Error: " . $e->getMessage();
    $color = "red";

    $receipt_number = null;
    $transaction_id = null;
    $payment_succeeded = false;
}

// 9. Send email only after successful payment is committed
if ($payment_succeeded) {

    try {

        $stmt = $conn->prepare(
            "SELECT name, email
             FROM users
             WHERE user_id = ?"
        );

        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $customer = $stmt->get_result()->fetch_assoc();

        if ($customer && filter_var(
            $customer['email'],
            FILTER_VALIDATE_EMAIL
        )) {

            $email_sent = sendReceiptEmail(
                $customer['email'],
                $customer['name'],
                $receipt_number,
                $total
            );

            if ($email_sent) {

                $email_status =
                    "Purchase confirmation email sent successfully!";

            } else {

                $email_status =
                    "Payment successful, but email could not be sent.";

            }

        } else {

            $email_status =
                "Payment successful, but customer email was not found.";

        }

    } catch (Throwable $emailError) {

        $email_status =
            "Payment successful, but email notification failed.";

    }
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>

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
            color: <?php echo $color; ?>;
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

    <h1>
        <?php echo htmlspecialchars($message); ?>
    </h1>

    <?php if ($transaction_id): ?>

        <p>
            Transaction ID:
            <?php echo (int)$transaction_id; ?>
        </p>

    <?php endif; ?>

    <?php if ($receipt_number): ?>

        <p>
            Receipt Number:
            <?php echo htmlspecialchars($receipt_number); ?>
        </p>

        <p>
            Total Paid:
            RM <?php echo number_format($total, 2); ?>
        </p>

    <?php endif; ?>

    <?php if (!empty($email_status)): ?>

        <div class="email-status">
            <?php echo htmlspecialchars($email_status); ?>
        </div>

    <?php endif; ?>

    <a href="checkout.php">Back to Checkout</a>

</div>

</body>
</html>
