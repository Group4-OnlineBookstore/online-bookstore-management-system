<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports - BookStore</title>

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
.panel {
    background: white;
    padding: 25px;
    margin-top: 25px;
    border-radius: 12px;
}
.filters {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    align-items: flex-end;
}
label {
    display: block;
    margin-bottom: 8px;
}
input, select {
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}
button {
    background: #2563eb;
    color: white;
    border: none;
    padding: 13px 20px;
    border-radius: 6px;
    cursor: pointer;
}
button:hover {
    background: #1d4ed8;
}
.green {
    background: #16a34a;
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
footer {
    margin-top: 30px;
    color: #64748b;
}
@media print {
    .sidebar, .filters, button, footer {
        display: none;
    }
    .main {
        margin: 0;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>BookStore</h2>
    <p>Administrator Panel</p>

    <a href="index.php">Dashboard</a>
    <a href="transactions.php">Transactions</a>
    <a href="analytics.php">Sales Analytics</a>
    <a href="reports.php" class="active">Reports</a>
</div>

<div class="main">

    <h1>Sales and Transaction Reports</h1>
    <p>Generate, download and print bookstore reports.</p>
    <p>Prototype - Sample Data</p>

    <div class="panel">

        <h2>Generate Report</h2>

        <div class="filters">

            <div>
                <label>Report Type</label>
                <select id="reportType">
                    <option value="sales">Sales Summary</option>
                    <option value="transactions">Transaction Report</option>
                </select>
            </div>

            <div>
                <label>Start Date</label>
                <input type="date" id="startDate" value="2026-07-01">
            </div>

            <div>
                <label>End Date</label>
                <input type="date" id="endDate" value="2026-12-31">
            </div>

            <button onclick="generateReport()">
                Generate Report
            </button>

        </div>

    </div>

    <div class="panel">

        <h2 id="reportTitle">Sales Summary Report</h2>

        <p id="reportPeriod"></p>

        <button class="green" onclick="downloadCSV()">
            Download CSV
        </button>

        <button onclick="window.print()">
            Print Report
        </button>

        <table id="reportTable">
            <thead id="tableHead"></thead>
            <tbody id="tableBody"></tbody>
        </table>

        <h3 id="totalRevenue"></h3>

    </div>

    <footer>
        Member 7 | Module 8 & 9<br>
        Developed by Md Habibullah Habib
    </footer>

</div>

<script>

const transactions = [
    ["TX001", "Ahmad", "2026-12-01", 120, "Completed"],
    ["TX002", "Sarah", "2026-12-02", 85, "Completed"],
    ["TX003", "Daniel", "2026-12-03", 150, "Pending"],
    ["TX004", "Aisha", "2026-12-04", 95, "Completed"],
    ["TX005", "John", "2026-12-05", 200, "Completed"]
];

const sales = [
    ["July", "2026-07-01", "2026-07-31", 500],
    ["August", "2026-08-01", "2026-08-31", 650],
    ["September", "2026-09-01", "2026-09-30", 750],
    ["October", "2026-10-01", "2026-10-31", 900],
    ["November", "2026-11-01", "2026-11-30", 1150],
    ["December", "2026-12-01", "2026-12-31", 1300]
];

function generateReport() {

    const type = document.getElementById("reportType").value;
    const start = document.getElementById("startDate").value;
    const end = document.getElementById("endDate").value;

    if (!start || !end || start > end) {
        alert("Please select a valid date range.");
        return;
    }

    const head = document.getElementById("tableHead");
    const body = document.getElementById("tableBody");

    body.innerHTML = "";

    let total = 0;

    document.getElementById("reportPeriod").textContent =
        "Report Period: " + start + " to " + end;

    if (type === "sales") {

        document.getElementById("reportTitle").textContent =
            "Sales Summary Report";

        head.innerHTML =
            "<tr><th>Month</th><th>Year</th><th>Revenue</th></tr>";

        sales.forEach(row => {

            if (row[1] >= start && row[2] <= end) {

                body.innerHTML += `
                    <tr>
                        <td>${row[0]}</td>
                        <td>2026</td>
                        <td>RM ${row[3].toFixed(2)}</td>
                    </tr>
                `;

                total += row[3];
            }

        });

        document.getElementById("reportPeriod").textContent +=
            " (Full months only)";

    } else {

        document.getElementById("reportTitle").textContent =
            "Transaction Report";

        head.innerHTML = `
            <tr>
                <th>Transaction ID</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Status</th>
            </tr>
        `;

        transactions.forEach(row => {

            if (row[2] >= start && row[2] <= end) {

                body.innerHTML += `
                    <tr>
                        <td>${row[0]}</td>
                        <td>${row[1]}</td>
                        <td>${row[2]}</td>
                        <td>RM ${row[3].toFixed(2)}</td>
                        <td>${row[4]}</td>
                    </tr>
                `;

                if (row[4] === "Completed") {
                    total += row[3];
                }
            }

        });

    }

    document.getElementById("totalRevenue").textContent =
        "Total Revenue: RM " + total.toFixed(2);
}

function downloadCSV() {

    const rows = document.querySelectorAll("#reportTable tr");

    let csv = [];

    rows.forEach(row => {

        const columns = row.querySelectorAll("th, td");

        csv.push(
            Array.from(columns)
            .map(column => '"' + column.innerText.replace(/"/g, '""') + '"')
            .join(",")
        );

    });

    const file = new Blob(
        [csv.join("\n")],
        {type: "text/csv;charset=utf-8;"}
    );

    const url = URL.createObjectURL(file);
    const link = document.createElement("a");

    link.href = url;
    link.download = "bookstore_report.csv";
    link.click();

    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

generateReport();

</script>

</body>
</html>