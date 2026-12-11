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
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/header.css">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/navbar.css">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/footer.css">
<link rel="stylesheet" href="member7.css">
</head>

<body>
<?php include __DIR__ . "/../../includes/header.php"; ?>
<?php include __DIR__ . "/../../includes/navbar.php"; ?>

<main class="m7-main">
<nav class="m7-nav" aria-label="Admin modules"><a href="<?= e(BASE_URL . 'modules/admin_dashboard/dashboard.php') ?>">Admin Control Panel</a>
    <a href="index.php" class="active">Dashboard</a>
    <a href="transactions.php">Transactions</a>
    <a href="analytics.php">Sales Analytics</a>
    <a href="reports.php">Reports</a></nav>

    <h1>Admin Dashboard</h1>
    <p>Transaction Management & Sales Analytics</p>
    <p>Database-connected administrator module</p>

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
<?php include __DIR__ . "/../../includes/footer.php"; ?>

</body>
</html>