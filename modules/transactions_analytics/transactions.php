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
</style>
</head>

<body>

<div class="sidebar">
    <h2>BookStore</h2>
    <p>Administrator Panel</p>

    <a href="index.php">Dashboard</a>
    <a href="transactions.php" class="active">Transactions</a>
    <a href="analytics.php">Sales Analytics</a>
    <a href="reports.php">Reports</a>
</div>

<div class="main">

    <h1>Transaction Management</h1>
    <p>View and monitor customer transactions.</p>
    <p>Prototype - Sample Data</p>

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

<?php

$transactions = [
    ["TX001", "Ahmad", "2026-12-01", 120, "Card", "Completed"],
    ["TX002", "Sarah", "2026-12-02", 85, "Online Banking", "Completed"],
    ["TX003", "Daniel", "2026-12-03", 150, "Card", "Pending"],
    ["TX004", "Aisha", "2026-12-04", 95, "Online Banking", "Completed"],
    ["TX005", "John", "2026-12-05", 200, "Card", "Completed"],
    ["TX006", "Nurul", "2026-12-06", 75, "Online Banking", "Pending"]
];

foreach ($transactions as $t) {

    $statusClass = strtolower($t[5]);

    echo "<tr>";

    echo "<td>{$t[0]}</td>";
    echo "<td>{$t[1]}</td>";
    echo "<td>{$t[2]}</td>";
    echo "<td>RM " . number_format($t[3], 2) . "</td>";
    echo "<td>{$t[4]}</td>";

    echo "<td><span class='$statusClass'>{$t[5]}</span></td>";

    echo "<td><button onclick='viewDetails(this)'>View</button></td>";

    echo "</tr>";
}

?>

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
        "Status: " + row[5].innerText
    );
}

</script>

</body>
</html>