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
.sidebar a:hover {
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
    <a href="analytics.php">Sales Analytics</a>
    <a href="reports.php">Reports</a>
</div>

<div class="main">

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

    <footer>
        Member 7 | Module 8 & 9<br>
        Developed by Md Habibullah Habib
    </footer>

</div>

</body>
</html>