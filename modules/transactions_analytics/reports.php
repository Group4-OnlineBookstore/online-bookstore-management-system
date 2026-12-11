<?php
require_once __DIR__ . '/data.php';
$type = $_GET['type'] ?? 'sales';
if (!is_string($type) || !in_array($type,['sales','transactions'],true)) $type='sales';
$start = $_GET['start'] ?? date('Y-01-01');
$end = $_GET['end'] ?? date('Y-12-31');
function m7validDate($s): bool { if (!is_string($s)) return false; $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s); return $d && $d->format('Y-m-d')===$s; }
$error = !m7validDate($start) || !m7validDate($end) || $start>$end;
$rows=[]; $total=0;
$headers=$type==='sales'?['Month','Completed transactions','Revenue (RM)']:['Transaction ID','Customer','Date','Amount (RM)','Status'];
if (!$error) {
    $sql=$type==='sales'?"SELECT DATE_FORMAT(t.transaction_date,'%Y-%m') AS month,COUNT(*) AS count,SUM(t.total_amount) AS amount FROM transactions t WHERE t.status='completed' AND t.transaction_date>=? AND t.transaction_date<DATE_ADD(?, INTERVAL 1 DAY) GROUP BY DATE_FORMAT(t.transaction_date,'%Y-%m') ORDER BY month":"SELECT t.transaction_id,u.name,t.transaction_date,t.total_amount,t.status FROM transactions t JOIN users u ON u.user_id=t.user_id WHERE t.transaction_date>=? AND t.transaction_date<DATE_ADD(?, INTERVAL 1 DAY) ORDER BY t.transaction_date,t.transaction_id";
    $stmt=$pdo->prepare($sql); $stmt->execute([$start,$end]);
    foreach ($stmt->fetchAll() as $r) { if ($type==='sales') { $rows[]=[$r['month'],$r['count'],$r['amount']]; $total+=(float)$r['amount']; } else { $rows[]=array_values($r); if ($r['status']==='completed') $total+=(float)$r['total_amount']; } }
    if (($_GET['download'] ?? '')==='csv') {
        header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="bookstore_report.csv"');
        $out=fopen('php://output','w'); fputcsv($out,$headers,',','"','');
        foreach ($rows as $row) { fputcsv($out,array_map(fn($v)=>preg_match('/^[\s]*[=+@-]/',(string)$v)?"'".$v:$v,$row),',','"',''); }
        fputcsv($out,['Total completed revenue (RM)',number_format($total,2,'.','')],',','"',''); fclose($out); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports - BookHaven</title>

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
    <a href="analytics.php">Sales Analytics</a>
    <a href="reports.php" class="active">Reports</a></nav>

    <h1>Sales and Transaction Reports</h1>
    <p>Generate, download and print bookstore reports.</p>
    <p>Database-connected administrator module</p>

    <div class="panel">

        <h2>Generate Report</h2>

        <form class="filters" method="get">
        <div><label for="type">Report Type</label><select id="type" name="type"><option value="sales" <?= $type==='sales'?'selected':'' ?>>Sales Summary</option><option value="transactions" <?= $type==='transactions'?'selected':'' ?>>Transaction Report</option></select></div>
        <div><label for="start">Start Date</label><input id="start" type="date" name="start" required value="<?= e(is_string($start)?$start:'') ?>"></div>
        <div><label for="end">End Date</label><input id="end" type="date" name="end" required value="<?= e(is_string($end)?$end:'') ?>"></div>
        <button>Generate Report</button></form></div>
        <div class="panel">
        <?php if ($error): ?><p>Please select a valid date range.</p><?php else: ?>
        <h2><?= $type==='sales'?'Sales Summary Report':'Transaction Report' ?></h2><p><?= e($start) ?> to <?= e($end) ?></p>
        <a class="m7-button" href="?<?= e(http_build_query(['type'=>$type,'start'=>$start,'end'=>$end,'download'=>'csv'])) ?>">Download CSV</a> <button onclick="window.print()">Print Report</button>
        <table><thead><tr><?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><?php foreach ($row as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="<?= count($headers) ?>">No matching records.</td></tr><?php endif; ?></tbody></table>
        <h3>Total Revenue: <?= e(m7money($total)) ?></h3><?php endif; ?></div>
    </main>
<?php include __DIR__ . "/../../includes/footer.php"; ?>



</body>
</html>