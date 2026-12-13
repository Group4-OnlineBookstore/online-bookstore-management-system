<?php
require_once __DIR__ . '/data.php';
$stats = m7stats($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bookstore Admin Dashboard</title>

<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/style.css">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/header.css?v=admin-design-3">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/navbar.css?v=admin-design-3">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/admin-shell.css?v=admin-design-3">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/footer.css">
<link rel="stylesheet" href="member7.css?v=admin-design-3">
</head>

<body>
<?php include __DIR__ . "/../../includes/admin-header.php"; ?>
<?php include __DIR__ . "/../../includes/admin-navbar.php"; ?>

<main class="m7-main">
    <h1>Admin Dashboard</h1>
    <p>Transaction Management & Sales Analytics</p>

    <div class="cards">
        <div class="card">
            <p>Total Sales</p>
            <h2><?= e(m7money($stats['revenue'])) ?></h2>
        </div>

        <div class="card">
            <p>Total Transactions</p>
            <h2><?= e($stats['total']) ?></h2>
        </div>

        <div class="card">
            <p>Completed Orders</p>
            <h2><?= e($stats['completed']) ?></h2>
        </div>

        <div class="card">
            <p>Pending Orders</p>
            <h2><?= e($stats['pending']) ?></h2>
        </div>
        <div class="card"><p>Failed Orders</p><h2><?= e($stats['failed']) ?></h2></div>
    </div>

    <div class="panel">
        <h2>Welcome to Bookstore Management</h2>
        <p>Manage transactions, monitor sales performance
        and generate transaction reports.</p>
    </div>

    </main>
<?php include __DIR__ . "/../../includes/admin-footer.php"; ?>

</body>
</html>
