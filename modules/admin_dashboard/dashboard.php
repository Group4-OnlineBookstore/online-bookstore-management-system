<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('admin');

$flash = getFlashMessage();
$bookStockUrl = BASE_URL . 'modules/book_stock/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/header.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/authentication/css/auth.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/admin_dashboard/dashboard.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="page-main auth-dashboard-wrap admin-dashboard">
        <section class="auth-panel">
            <span class="auth-badge">Administrator</span>
            <h1>Admin Control Panel</h1>
            <p class="auth-subtitle">Signed in as <?php echo e($_SESSION['user_name']); ?> (<?php echo e($_SESSION['user_email']); ?>).</p>
        </section>

        <?php if ($flash !== null): ?>
            <div class="auth-alert auth-alert-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>

        <section class="auth-panel admin-section">
            <h2>Book and Stock Management</h2>
            <div class="admin-navigation-links">
                <a href="<?php echo e($bookStockUrl . 'add.php'); ?>">Add New Book</a>
                <a href="<?php echo e($bookStockUrl . 'inventory.php'); ?>">Book Inventory</a>
            </div>
        </section>

        <section class="auth-panel admin-section">
            <h2>Transactions and Sales</h2>
            <div class="admin-navigation-links">
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/index.php'); ?>">Sales Dashboard</a>
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/transactions.php'); ?>">Transaction Management</a>
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/analytics.php'); ?>">Sales Analytics</a>
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/reports.php'); ?>">Sales and Transaction Reports</a>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
