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
<title>Sales Analytics - BookStore</title>

<style>
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
}
.sidebar {
    width: 240px;
    background: #0f172a;
    color: white;
    position: fixed;
    height: 100vh;
    padding: 20px;
}
.sidebar h2 {
    color: #38bdf8;
}
.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px;
    margin-bottom: 10px;
    background: #1e293b;
    border-radius: 8px;
}
.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
}
.main {
    margin-left: 240px;
    padding: 30px;
}
.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 20px;
}
.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 10px #00000010;
}
.card h2 {
    color: #2563eb;
}
.panel {
    background: white;
    padding: 25px;
    margin-top: 25px;
    border-radius: 12px;
}
.chart {
    display: flex;
    align-items: flex-end;
    justify-content: space-around;
    height: 280px;
    gap: 15px;
    padding-top: 20px;
}
.bar-group {
    flex: 1;
    text-align: center;
}
.bar {
    background: #2563eb;
    width: 70%;
    margin: auto;
    border-radius: 6px 6px 0 0;
}
.bar:hover {
    background: #38bdf8;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}
th {
    background: #0f172a;
    color: white;
}
footer {
    margin-top: 30px;
    color: #64748b;
}
@media(max-width:800px){.sidebar{position:static;width:auto;height:auto}.main{margin:0;padding:15px}.panel{overflow-x:auto}}
.failed{color:#b91c1c}
</style>
</head>

<body>

<div class="sidebar">
    <h2>BookStore</h2>
    <p>Administrator Panel</p>

    <a href="<?= e(BASE_URL . 'modules/admin_dashboard/dashboard.php') ?>">Admin Control Panel</a>
    <a href="index.php">Dashboard</a>
    <a href="transactions.php">Transactions</a>
    <a href="analytics.php" class="active">Sales Analytics</a>
    <a href="reports.php">Reports</a>
</div>

<div class="main">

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

    <footer>
        Member 7 | Module 8 & 9<br>
        Developed by Md Habibullah Habib
    </footer>

</div>

</body>
</html>