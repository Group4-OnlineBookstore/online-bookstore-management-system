<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('member');

$userId = (int) $_SESSION['user_id'];
$receiptTransactionId = filter_input(INPUT_GET, 'receipt', FILTER_VALIDATE_INT);
$receipt = null;
$receiptItems = [];

if ($receiptTransactionId === null || $receiptTransactionId === false || $receiptTransactionId < 1) {
    http_response_code(404);
} else {
    $stmt = $pdo->prepare("
        SELECT t.transaction_id, t.transaction_date, t.total_amount, t.status,
               p.payment_method, r.receipt_number, r.issued_at
        FROM transactions t
        INNER JOIN receipts r ON r.transaction_id = t.transaction_id
        LEFT JOIN payments p ON p.transaction_id = t.transaction_id
        WHERE t.transaction_id = :transaction_id AND t.user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([
        'transaction_id' => $receiptTransactionId,
        'user_id' => $userId,
    ]);
    $receipt = $stmt->fetch();

    if ($receipt) {
        $stmt = $pdo->prepare("
            SELECT b.title, i.quantity, i.unit_price_at_purchase
            FROM transaction_items i
            INNER JOIN books b ON b.book_id = i.book_id
            WHERE i.transaction_id = :transaction_id
            ORDER BY i.transaction_item_id
        ");
        $stmt->execute(['transaction_id' => $receiptTransactionId]);
        $receiptItems = $stmt->fetchAll();
    } else {
        http_response_code(404);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Receipt | <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/header.css?v=header-actions-2">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/authentication/css/auth.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/member_dashboard/dashboard.css?v=member-receipt-print-1">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="page-main auth-dashboard-wrap member-dashboard">
        <section class="auth-panel member-section member-receipt">
            <?php if ($receipt): ?>
                <div class="member-receipt-heading">
                    <div class="member-receipt-brand" aria-label="<?php echo e(APP_NAME); ?>">
                        <span class="logo-mark" aria-hidden="true">B</span>
                        <span class="logo-name"><?php echo e(APP_NAME); ?></span>
                    </div>
                    <h2>Purchase Receipt</h2>
                </div>
                <p class="member-receipt-number">Receipt <?php echo e($receipt['receipt_number']); ?></p>
                <p>Issued at <?php echo e($receipt['issued_at']); ?></p>
                <p>Transaction <?php echo e($receipt['status']); ?></p>
                <dl class="member-receipt-meta">
                    <div><dt>Member</dt><dd><?php echo e($_SESSION['user_name']); ?></dd></div>
                    <div><dt>Transaction</dt><dd>#<?php echo e($receipt['transaction_id']); ?></dd></div>
                    <div><dt>Transaction Date Time</dt><dd><?php echo e($receipt['transaction_date']); ?></dd></div>
                    <div><dt>Payment Method</dt><dd><?php echo e($receipt['payment_method'] ?? 'Not recorded'); ?></dd></div>
                </dl>
                <div class="member-table-wrap">
                    <table class="member-table">
                        <thead><tr><th>Book</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                        <tbody>
                            <?php foreach ($receiptItems as $item): ?>
                                <tr>
                                    <td><?php echo e($item['title']); ?></td>
                                    <td><?php echo e($item['quantity']); ?></td>
                                    <td>RM <?php echo e(number_format((float) $item['unit_price_at_purchase'], 2)); ?></td>
                                    <td>RM <?php echo e(number_format((float) $item['unit_price_at_purchase'] * (int) $item['quantity'], 2)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><th colspan="3">Total</th><th>RM <?php echo e(number_format((float) $receipt['total_amount'], 2)); ?></th></tr></tfoot>
                    </table>
                </div>
                <div class="member-receipt-actions">
                    <button type="button" class="auth-btn" onclick="window.print()">Print Receipt</button>
                    <a href="<?php echo e(BASE_URL . 'modules/member_dashboard/dashboard.php#transactions'); ?>">Back to Dashboard</a>
                </div>
            <?php else: ?>
                <h2>Receipt Not Found</h2>
                <p>This receipt is unavailable or does not belong to your account.</p>
                <p class="member-back-link"><a href="<?php echo e(BASE_URL . 'modules/member_dashboard/dashboard.php#transactions'); ?>">Back to Dashboard</a></p>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>