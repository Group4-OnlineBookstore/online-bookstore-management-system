<?php
require_once __DIR__ . '/data.php';
$stats = m7stats($pdo);
$months = $pdo->query("SELECT DATE_FORMAT(transaction_date,'%Y-%m') AS month, SUM(CASE WHEN status='completed' THEN total_amount ELSE 0 END) AS revenue FROM transactions GROUP BY DATE_FORMAT(transaction_date,'%Y-%m') ORDER BY month")->fetchAll();
$max = max(1, ...array_map(fn($r) => (float)$r['revenue'], $months));
$books = $pdo->query("SELECT b.title, SUM(i.quantity) AS units, SUM(i.quantity*i.unit_price_at_purchase) AS revenue FROM transaction_items i JOIN transactions t ON t.transaction_id=i.transaction_id JOIN books b ON b.book_id=i.book_id WHERE t.status='completed' GROUP BY b.book_id,b.title ORDER BY units DESC,b.title LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sales Analytics - BookHaven</title>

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
    <a href="index.php">Dashboard</a>
    <a href="transactions.php">Transactions</a>
    <a href="analytics.php" class="active">Sales Analytics</a>
    <a href="reports.php">Reports</a></nav>

    <h1>Sales Analytics</h1>
    <p>Monitor bookstore sales and business performance.</p>
    <p>Database-connected administrator module</p>

    <div class="cards">

        <div class="card">
            <p>Total Revenue</p>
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

        <h2>Monthly Sales Performance</h2>

        <div class="chart">

            <?php foreach ($months as $month): ?>
            <div class="bar-group"><p><?= e(m7money($month['revenue'])) ?></p><div class="bar" style="height:<?= (int)(180*$month['revenue']/$max) ?>px"></div><p><?= e($month['month']) ?></p></div>
            <?php endforeach; ?>
            <?php if (!$months): ?><p>No transactions found.</p><?php endif; ?>
        </div>

    </div>

    <div class="panel">

        <h2>Best-Selling Books</h2>

        <table>
            <tr>
                <th>Book Title</th>
                <th>Units Sold</th>
                <th>Revenue</th>
            </tr>

            <?php foreach ($books as $book): ?><tr><td><?= e($book['title']) ?></td><td><?= e($book['units']) ?></td><td><?= e(m7money($book['revenue'])) ?></td></tr><?php endforeach; ?>
            <?php if (!$books): ?><tr><td colspan="3">No completed sales.</td></tr><?php endif; ?>
        </table>

    </div>

    </main>
<?php include __DIR__ . "/../../includes/footer.php"; ?>

</body>
</html>