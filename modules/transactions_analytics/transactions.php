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
.sidebar a:hover, .sidebar a.active {
    background: #2563eb;
}
.main {
    margin-left: 240px;
    padding: 30px;
}
.panel {
    background: white;
    padding: 25px;
    border-radius: 12px;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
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
.completed {
    color: #15803d;
    background: #dcfce7;
    padding: 6px 10px;
    border-radius: 6px;
}
.pending {
    color: #a16207;
    background: #fef3c7;
    padding: 6px 10px;
    border-radius: 6px;
}
button {
    background: #2563eb;
    color: white;
    border: none;
    padding: 9px 15px;
    border-radius: 6px;
    cursor: pointer;
}
input {
    padding: 12px;
    width: 280px;
    max-width: 100%;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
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
    <a href="transactions.php" class="active">Transactions</a>
    <a href="analytics.php">Sales Analytics</a>
    <a href="reports.php">Reports</a>
</div>

<div class="main">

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

    <footer>
        Member 7 | Module 8 - Transaction Management
        <br>
        Developed by Md Habibullah Habib
    </footer>

</div>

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