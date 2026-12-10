<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('admin');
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
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="page-main auth-dashboard-wrap">
        <section class="auth-panel">
            <span class="auth-badge">Administrator</span>
            <h1>Admin Control Panel</h1>
            <p class="auth-subtitle">Signed in as <?php echo e($_SESSION['user_name']); ?> (<?php echo e($_SESSION['user_email']); ?>).</p>
            <p>This page is protected by <code>requireRole('admin')</code>. Member list, book CRUD, and sales analytics modules can be built directly inside this folder.</p>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
