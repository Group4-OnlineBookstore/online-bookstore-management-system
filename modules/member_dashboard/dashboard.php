<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('member');

$userId = (int) $_SESSION['user_id'];
$error = '';
$flash = getFlashMessage();

$stmt = $pdo->prepare('SELECT name, phone_number, address, bio FROM users WHERE user_id = :user_id AND role = :role');
$stmt->execute([
    'user_id' => $userId,
    'role' => 'member',
]);
$profile = $stmt->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Member profile not found.');
}
$profileName = (string) $profile['name'];
$profilePhone = (string) ($profile['phone_number'] ?? '');
$profileAddress = (string) ($profile['address'] ?? '');
$profileBio = (string) ($profile['bio'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $profileName = trim((string) preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')));
        $profilePhone = trim((string) ($_POST['phone_number'] ?? ''));
        $profileAddress = trim((string) ($_POST['address'] ?? ''));
        $profileBio = trim((string) ($_POST['bio'] ?? ''));

        if ($profileName === '' || !preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $profileName)) {
            $error = 'Full name must contain alphabets only (no numbers or symbols).';
        } elseif (strlen($profilePhone) > 30) {
            $error = 'Phone number must be 30 characters or fewer.';
        } else {
            try {
                $stmt = $pdo->prepare('
                    UPDATE users
                    SET name = :name, phone_number = :phone_number, address = :address, bio = :bio
                    WHERE user_id = :user_id AND role = :role
                ');
                $stmt->execute([
                    'name' => $profileName,
                    'phone_number' => $profilePhone !== '' ? $profilePhone : null,
                    'address' => $profileAddress !== '' ? $profileAddress : null,
                    'bio' => $profileBio !== '' ? $profileBio : null,
                    'user_id' => $userId,
                    'role' => 'member',
                ]);

                $_SESSION['user_name'] = $profileName;
                setFlashMessage('success', 'Your profile has been updated.');
                redirect(BASE_URL . 'modules/member_dashboard/dashboard.php');
            } catch (PDOException $e) {
                error_log('Member profile update failed: ' . $e->getMessage());
                $error = 'Your profile could not be updated. Please try again.';
            }
        }
    }
}

$stmt = $pdo->prepare("
    SELECT t.transaction_id, t.transaction_date, t.total_amount, t.status,
           p.payment_method, p.payment_status, r.receipt_number, r.issued_at
    FROM transactions t
    LEFT JOIN payments p ON p.transaction_id = t.transaction_id
    LEFT JOIN receipts r ON r.transaction_id = t.transaction_id
    WHERE t.user_id = :user_id
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
");
$stmt->execute(['user_id' => $userId]);
$transactions = $stmt->fetchAll();

$receipt = null;
$receiptItems = [];
$receiptTransactionId = filter_input(INPUT_GET, 'receipt', FILTER_VALIDATE_INT);
if ($receiptTransactionId !== null && $receiptTransactionId !== false && $receiptTransactionId > 0) {
    $stmt = $pdo->prepare("
        SELECT t.transaction_id, t.transaction_date, t.total_amount, t.status,
               p.payment_method, p.payment_status, r.receipt_number, r.issued_at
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
    <title>Member Dashboard | <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/header.css?v=header-actions-2">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/authentication/css/auth.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/member_dashboard/dashboard.css?v=member-dashboard-layout-previous-2">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="page-main auth-dashboard-wrap member-dashboard">
        <section class="auth-panel member-welcome">
            <span class="auth-badge">Registered Member</span>
            <h1>Welcome, <?php echo e($_SESSION['user_name']); ?></h1>
            <p class="auth-subtitle">Signed in as <?php echo e($_SESSION['user_email']); ?>.</p>
        </section>

        <?php if ($flash !== null): ?>
            <div class="auth-alert auth-alert-<?php echo e($flash['type']); ?>" role="status">
                <?php echo e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="auth-alert auth-alert-error" role="alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="auth-panel member-section" id="profile">
            <h2>Edit Profile</h2>
            <form class="auth-form member-profile-form" method="post" action="<?php echo e(BASE_URL . 'modules/member_dashboard/dashboard.php#profile'); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                <div class="auth-field">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" maxlength="100" value="<?php echo e($profileName); ?>" required>
                </div>
                <div class="auth-field">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" id="phone_number" name="phone_number" maxlength="30" value="<?php echo e($profilePhone); ?>">
                </div>
                <div class="auth-field">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo e($profileAddress); ?></textarea>
                </div>
                <div class="auth-field">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" rows="4"><?php echo e($profileBio); ?></textarea>
                </div>
                <button type="submit" class="auth-btn">Save Profile</button>
            </form>
        </section>

        <section class="auth-panel member-section" id="transactions">
            <h2>Transaction History</h2>
            <?php if ($transactions): ?>
                <div class="member-table-wrap">
                    <table class="member-table">
                        <thead>
                            <tr>
                                <th>Transaction</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Payment Method</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td>#<?php echo e($transaction['transaction_id']); ?></td>
                                    <td><?php echo e($transaction['transaction_date']); ?></td>
                                    <td>RM <?php echo e(number_format((float) $transaction['total_amount'], 2)); ?></td>
                                    <td><?php echo e(ucfirst($transaction['status'])); ?></td>
                                    <td>
                                        <?php echo e($transaction['payment_method'] ?? 'Not recorded'); ?>
                                        <?php if ($transaction['payment_status'] !== null): ?>
                                            (<?php echo e(ucfirst($transaction['payment_status'])); ?>)
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($transaction['receipt_number'] !== null): ?>
                                            <a href="<?php echo e(BASE_URL . 'modules/member_dashboard/dashboard.php?receipt=' . (int) $transaction['transaction_id']); ?>">
                                                View receipt
                                            </a>
                                        <?php else: ?>
                                            Not available
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>You do not have any transactions yet.</p>
            <?php endif; ?>
        </section>

        <?php if ($receiptTransactionId !== null && $receiptTransactionId !== false && $receiptTransactionId > 0): ?>
            <section class="auth-panel member-section member-receipt" id="receipt">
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
                <?php else: ?>
                    <h2>Receipt Not Found</h2>
                    <p>This receipt is unavailable or does not belong to your account.</p>
                <?php endif; ?>
                <p class="member-back-link"><a href="<?php echo e(BASE_URL . 'modules/member_dashboard/dashboard.php#transactions'); ?>">Close</a></p>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
