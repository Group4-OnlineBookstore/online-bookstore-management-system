<?php
require_once __DIR__ . '/data.php';

$start = $_GET['start'] ?? date('Y-01-01');
$end = $_GET['end'] ?? date('Y-12-31');

function m7validDate($value): bool
{
    if (!is_string($value)) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

$error = !m7validDate($start) || !m7validDate($end) || $start > $end;
$rows = [];
$total = 0.0;
$headers = ['Month', 'Completed transactions', 'Revenue (RM)'];

if (!$error) {
    $sql = "SELECT DATE_FORMAT(t.transaction_date, '%Y-%m') AS month,
                   COUNT(*) AS count,
                   SUM(t.total_amount) AS amount
            FROM transactions t
            WHERE t.status = 'completed'
              AND t.transaction_date >= ?
              AND t.transaction_date < DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY DATE_FORMAT(t.transaction_date, '%Y-%m')
            ORDER BY month";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start, $end]);

    foreach ($stmt->fetchAll() as $row) {
        $rows[] = [$row['month'], $row['count'], $row['amount']];
        $total += (float) $row['amount'];
    }

    if (($_GET['download'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="bookstore_sales_summary.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, $headers, ',', '"', '');

        foreach ($rows as $row) {
            $safeRow = array_map(
                static fn($value) => preg_match('/^[\s]*[=+@-]/', (string) $value)
                    ? "'" . $value
                    : $value,
                $row
            );
            fputcsv($output, $safeRow, ',', '"', '');
        }

        fputcsv($output, ['Total completed revenue (RM)', number_format($total, 2, '.', '')], ',', '"', '');
        fclose($output);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales and Transaction Reports | BookHaven</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/header.css?v=admin-design-3">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/navbar.css?v=admin-design-3">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/admin-shell.css?v=admin-design-3">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/footer.css">
    <link rel="stylesheet" href="member7.css?v=admin-design-3">
</head>
<body>
<?php include __DIR__ . '/../../includes/admin-header.php'; ?>
<?php include __DIR__ . '/../../includes/admin-navbar.php'; ?>

<main class="m7-main">
    <h1>Sales and Transaction Reports</h1>
    <p>Generate, download and print reports for completed sales.</p>

    <section class="panel">
        <h2>Generate Report</h2>
        <form class="filters" method="get">
            <div>
                <label for="start">Start Date</label>
                <input id="start" type="date" name="start" required value="<?= e(is_string($start) ? $start : '') ?>">
            </div>
            <div>
                <label for="end">End Date</label>
                <input id="end" type="date" name="end" required value="<?= e(is_string($end) ? $end : '') ?>">
            </div>
            <button type="submit">Generate Report</button>
        </form>
    </section>

    <section class="panel">
        <?php if ($error): ?>
            <p role="alert">Please select a valid date range.</p>
        <?php else: ?>
            <h2>Sales Summary Report</h2>
            <p><?= e($start) ?> to <?= e($end) ?></p>
            <a class="m7-button" href="?<?= e(http_build_query(['start' => $start, 'end' => $end, 'download' => 'csv'])) ?>">Download CSV</a>
            <button type="button" onclick="window.print()">Print Report</button>

            <table>
                <thead>
                    <tr><?php foreach ($headers as $header): ?><th><?= e($header) ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr><?php foreach ($row as $value): ?><td><?= e($value) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="3">No completed sales found for this date range.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <h3>Total Revenue: <?= e(m7money($total)) ?></h3>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
</body>
</html>
