<?php
require_once __DIR__ . '/data.php';
$period = $_GET['period'] ?? 'monthly';
if (!in_array($period, ['daily', 'monthly', 'yearly'], true)) {
    $period = 'monthly';
}
$today = new DateTimeImmutable('today');
$selectedDate = $_GET['selected_date'] ?? $today->format('Y-m-d');
$parsedDate = is_string($selectedDate)
    ? DateTimeImmutable::createFromFormat('!Y-m-d', $selectedDate)
    : false;
if (!$parsedDate || $parsedDate->format('Y-m-d') !== $selectedDate) {
    $parsedDate = $today;
    $selectedDate = $today->format('Y-m-d');
}
$selectedMonth = $_GET['selected_month'] ?? $today->format('Y-m');
if (!is_string($selectedMonth) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth)) {
    $selectedMonth = $today->format('Y-m');
}
$selectedYear = $_GET['selected_year'] ?? $today->format('Y');
if (!is_string($selectedYear) || !preg_match('/^\d{4}$/', $selectedYear) || (int) $selectedYear < 1900 || (int) $selectedYear > 9998) {
    $selectedYear = $today->format('Y');
}
$rangeStart = match ($period) {
    'daily' => $parsedDate,
    'yearly' => new DateTimeImmutable($selectedYear . '-01-01'),
    default => new DateTimeImmutable($selectedMonth . '-01'),
};
$rangeEnd = match ($period) {
    'daily' => $rangeStart->modify('+1 day'),
    'yearly' => $rangeStart->modify('+1 year'),
    default => $rangeStart->modify('+1 month'),
};
$stmt = $pdo->prepare("SELECT t.*,u.name,p.payment_method,p.payment_status,r.receipt_number
                       FROM transactions t
                       JOIN users u ON u.user_id=t.user_id
                       LEFT JOIN payments p ON p.transaction_id=t.transaction_id
                       LEFT JOIN receipts r ON r.transaction_id=t.transaction_id
                       WHERE t.transaction_date >= ? AND t.transaction_date < ?
                       ORDER BY t.transaction_date DESC,t.transaction_id DESC");
$stmt->execute([$rangeStart->format('Y-m-d H:i:s'), $rangeEnd->format('Y-m-d H:i:s')]);
$transactions = $stmt->fetchAll();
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
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/header.css?v=admin-design-3">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/navbar.css?v=admin-design-3">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/admin-shell.css?v=admin-design-3">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/footer.css">
<link rel="stylesheet" href="member7.css?v=transaction-toolbar-5">
</head>

<body>
<?php include __DIR__ . "/../../includes/admin-header.php"; ?>
<?php include __DIR__ . "/../../includes/admin-navbar.php"; ?>

<main class="m7-main">
    <h1>Transaction Management</h1>
    <p>View and monitor customer transactions.</p>

    <div class="panel">

        <h2 class="transaction-records-title">Transaction Records</h2>

        <div class="transaction-filter-row">
            <form class="transaction-period-filter" method="get" id="transactionPeriodForm">
                <div>
                    <label for="period">Transaction period</label>
                    <select id="period" name="period" required>
                        <option value="daily" <?= $period === 'daily' ? 'selected' : '' ?>>Daily</option>
                        <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="yearly" <?= $period === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                    </select>
                </div>
                <div class="period-date-control" data-period-control="daily" <?= $period !== 'daily' ? 'hidden' : '' ?>>
                    <label for="selected_date">Select date</label>
                    <input type="date" id="selected_date" name="selected_date" value="<?= e($selectedDate) ?>" <?= $period === 'daily' ? 'required' : 'disabled' ?>>
                </div>
                <div class="period-date-control" data-period-control="monthly" <?= $period !== 'monthly' ? 'hidden' : '' ?>>
                    <label for="selected_month">Select month</label>
                    <input type="month" id="selected_month" name="selected_month" value="<?= e($selectedMonth) ?>" <?= $period === 'monthly' ? 'required' : 'disabled' ?>>
                </div>
                <div class="period-date-control" data-period-control="yearly" <?= $period !== 'yearly' ? 'hidden' : '' ?>>
                    <label for="selected_year">Select year</label>
                    <input type="number" id="selected_year" name="selected_year" min="1900" max="9998" step="1" inputmode="numeric" value="<?= e($selectedYear) ?>" <?= $period === 'yearly' ? 'required' : 'disabled' ?>>
                </div>
                <button type="submit">Apply Filter</button>
            </form>

            <div class="transaction-search-field">
                <label for="search">Search</label>
                <input type="search" id="search" placeholder="ID or customer" oninput="searchTable()">
            </div>
        </div>

        <p class="transaction-period-description" aria-live="polite">
            Showing <strong id="transactionResultCount"><?= count($transactions) ?></strong> results from
            <?= e($rangeStart->format('M j, Y')) ?> to <?= e($rangeEnd->modify('-1 day')->format('M j, Y')) ?>.
            All statuses are included.
        </p>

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
<tr class="transaction-data-row"><td><?= e($t['transaction_id']) ?></td><td><?= e($t['name']) ?></td><td><?= e($t['transaction_date']) ?></td><td><?= e(m7money($t['total_amount'])) ?></td><td><?= e($t['payment_method'] ?? 'Not recorded') ?></td><td><span class="<?= e($t['status']) ?>"><?= e(ucfirst($t['status'])) ?></span></td><td><button type="button" data-details="<?= e(implode("\n", array_merge(['Payment status: '.($t['payment_status'] ?? 'Not recorded'),'Receipt: '.($t['receipt_number'] ?? 'None')],$details[$t['transaction_id']] ?? []))) ?>" onclick="viewDetails(this)">View</button></td></tr>
<?php endforeach; ?>
<?php if (!$transactions): ?><tr><td colspan="7">No transactions found for this period.</td></tr><?php endif; ?>

            </tbody>
        </table>

    </div>

    </main>
<?php include __DIR__ . "/../../includes/admin-footer.php"; ?>

<script>

const periodSelect = document.getElementById('period');
const periodControls = document.querySelectorAll('[data-period-control]');
periodSelect.addEventListener('change', () => {
    periodControls.forEach((control) => {
        const active = control.dataset.periodControl === periodSelect.value;
        control.hidden = !active;
        const input = control.querySelector('input');
        input.disabled = !active;
        input.required = active;
    });
});

function searchTable() {

    let input = document.getElementById("search")
        .value.toLowerCase();

    let rows = document.querySelectorAll(
        "#transactionTable tbody .transaction-data-row"
    );
    let visibleCount = 0;

    rows.forEach(function(row) {
        const searchableText = `${row.cells[0].textContent} ${row.cells[1].textContent}`.toLowerCase();
        const matches = searchableText.includes(input);
        row.style.display = matches ? "" : "none";
        if (matches) visibleCount += 1;
    });

    document.getElementById('transactionResultCount').textContent = visibleCount;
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
