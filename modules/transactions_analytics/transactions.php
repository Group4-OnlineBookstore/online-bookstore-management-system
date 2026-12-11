<?php
require_once __DIR__ . '/data.php';
$transactions = $pdo->query("SELECT t.*,u.name,p.payment_method,p.payment_status,r.receipt_number FROM transactions t JOIN users u ON u.user_id=t.user_id LEFT JOIN payments p ON p.transaction_id=t.transaction_id LEFT JOIN receipts r ON r.transaction_id=t.transaction_id ORDER BY t.transaction_date DESC,t.transaction_id DESC")->fetchAll();
$items = $pdo->query("SELECT i.transaction_id,b.title,i.quantity,i.unit_price_at_purchase FROM transaction_items i JOIN books b ON b.book_id=i.book_id ORDER BY i.transaction_item_id")->fetchAll();
$details = [];
foreach ($items as $item) { $details[$item['transaction_id']][] = $item['title'].' × '.$item['quantity'].' @ '.m7money($item['unit_price_at_purchase']); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transaction Management</title>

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
    <a href="transactions.php" class="active">Transactions</a>
    <a href="analytics.php">Sales Analytics</a>
    <a href="reports.php">Reports</a></nav>

    <h1>Transaction Management</h1>
    <p>View and monitor customer transactions.</p>
    <p>Database-connected administrator module</p>

    <div class="panel">

        <h2>Transaction Records</h2>

        <input type="text" id="search"
        placeholder="Search transactions..."
        onkeyup="searchTable()">

        <table id="transactionTable">
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

<?php foreach ($transactions as $t): ?>
<tr><td><?= e($t['transaction_id']) ?></td><td><?= e($t['name']) ?></td><td><?= e($t['transaction_date']) ?></td><td><?= e(m7money($t['total_amount'])) ?></td><td><?= e($t['payment_method'] ?? 'Not recorded') ?></td><td><span class="<?= e($t['status']) ?>"><?= e(ucfirst($t['status'])) ?></span></td><td><button type="button" data-details="<?= e(implode("\n", array_merge(['Payment status: '.($t['payment_status'] ?? 'Not recorded'),'Receipt: '.($t['receipt_number'] ?? 'None')],$details[$t['transaction_id']] ?? []))) ?>" onclick="viewDetails(this)">View</button></td></tr>
<?php endforeach; ?>
<?php if (!$transactions): ?><tr><td colspan="7">No transactions found.</td></tr><?php endif; ?>

            </tbody>
        </table>

    </div>

    </main>
<?php include __DIR__ . "/../../includes/footer.php"; ?>

<script>

function searchTable() {

    let input = document.getElementById("search")
        .value.toLowerCase();

    let rows = document.querySelectorAll(
        "#transactionTable tbody tr"
    );

    rows.forEach(function(row) {

        row.style.display =
            row.textContent.toLowerCase().includes(input)
            ? "" : "none";

    });
}

function viewDetails(button) {

    let row = button.closest("tr").cells;

    alert(
        "Transaction Details\n\n" +
        "Transaction ID: " + row[0].innerText + "\n" +
        "Customer: " + row[1].innerText + "\n" +
        "Date: " + row[2].innerText + "\n" +
        "Amount: " + row[3].innerText + "\n" +
        "Payment: " + row[4].innerText + "\n" +
        "Status: " + row[5].innerText + "\n" + button.dataset.details
    );
}

</script>

</body>
</html>