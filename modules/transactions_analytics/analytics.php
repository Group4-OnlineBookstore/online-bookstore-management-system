<?php
require_once __DIR__ . '/data.php';
$stats = m7stats($pdo);
$months = $pdo->query("SELECT DATE_FORMAT(transaction_date,'%Y-%m') AS month, SUM(total_amount) AS revenue FROM transactions WHERE status='completed' GROUP BY DATE_FORMAT(transaction_date,'%Y-%m') ORDER BY month")->fetchAll();
$books = $pdo->query("SELECT b.title, COALESCE(s.units, 0) AS units, COALESCE(s.revenue, 0) AS revenue FROM books b LEFT JOIN (SELECT i.book_id, SUM(i.quantity) AS units, SUM(i.quantity * i.unit_price_at_purchase) AS revenue FROM transaction_items i JOIN transactions t ON t.transaction_id = i.transaction_id WHERE t.status = 'completed' GROUP BY i.book_id) s ON s.book_id = b.book_id ORDER BY units DESC, revenue DESC, b.title ASC")->fetchAll();
$monthLabels = array_column($months, 'month');
$monthRevenue = array_map(static fn($row) => (float) $row['revenue'], $months);
$bookLabels = array_column($books, 'title');
$bookUnits = array_map(static fn($row) => (int) $row['units'], $books);
$chartJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sales Analytics - BookHaven</title>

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
    <h1>Sales Analytics</h1>
    <p>Monitor bookstore sales and business performance.</p>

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

        <?php if ($months): ?>
            <div class="m7-chart-container"><canvas id="monthlySalesChart" role="img" aria-label="Monthly completed sales revenue"></canvas></div>
        <?php else: ?>
            <p>No completed sales found.</p>
        <?php endif; ?>

    </div>

    <div class="panel">

        <h2>Best-Selling Books</h2>

        <?php if ($books): ?>
        <div class="m7-book-chart-scroll">
            <div class="m7-chart-container m7-book-chart-container" style="height:<?= max(320, count($books) * 34) ?>px">
                <canvas id="bestSellingChart" role="img" aria-label="All books ranked by units sold"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <table>
            <tr>
                <th>Book Title</th>
                <th>Units Sold</th>
                <th>Revenue</th>
            </tr>

            <?php foreach ($books as $book): ?><tr><td><?= e($book['title']) ?></td><td><?= e($book['units']) ?></td><td><?= e(m7money($book['revenue'])) ?></td></tr><?php endforeach; ?>
            <?php if (!$books): ?><tr><td colspan="3">No books found.</td></tr><?php endif; ?>
        </table>

    </div>

    </main>
<?php include __DIR__ . "/../../includes/admin-footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.3/dist/chart.umd.min.js"></script>
<script>
const monthLabels = <?= json_encode($monthLabels, $chartJsonFlags) ?>;
const monthRevenue = <?= json_encode($monthRevenue, $chartJsonFlags) ?>;
const bookLabels = <?= json_encode($bookLabels, $chartJsonFlags) ?>;
const bookUnits = <?= json_encode($bookUnits, $chartJsonFlags) ?>;

if (window.Chart && document.getElementById('monthlySalesChart')) {
    new Chart(document.getElementById('monthlySalesChart'), {
        type: 'bar',
        data: { labels: monthLabels, datasets: [{ label: 'Completed sales revenue (RM)', data: monthRevenue, backgroundColor: '#6e2230', borderColor: '#6e2230', borderRadius: 5, maxBarThickness: 54 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true } }, scales: { y: { beginAtZero: true, ticks: { callback: value => 'RM ' + Number(value).toLocaleString() } } } }
    });
}

if (window.Chart && document.getElementById('bestSellingChart')) {
    new Chart(document.getElementById('bestSellingChart'), {
        type: 'bar',
        data: { labels: bookLabels, datasets: [{ label: 'Units sold in completed transactions', data: bookUnits, backgroundColor: '#b08d57', borderRadius: 4, maxBarThickness: 24 }] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
}
</script>

</body>
</html>
