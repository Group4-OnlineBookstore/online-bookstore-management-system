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
</style>
</head>

<body>

<div class="sidebar">
    <h2>BookStore</h2>
    <p>Administrator Panel</p>

    <a href="index.php">Dashboard</a>
    <a href="transactions.php">Transactions</a>
    <a href="analytics.php" class="active">Sales Analytics</a>
    <a href="reports.php">Reports</a>
</div>

<div class="main">

    <h1>Sales Analytics</h1>
    <p>Monitor bookstore sales and business performance.</p>
    <p>Prototype - Sample Data</p>

    <div class="cards">

        <div class="card">
            <p>Total Revenue</p>
            <h2>RM 5,250</h2>
        </div>

        <div class="card">
            <p>Total Transactions</p>
            <h2>125</h2>
        </div>

        <div class="card">
            <p>Completed Orders</p>
            <h2>110</h2>
        </div>

        <div class="card">
            <p>Pending Orders</p>
            <h2>15</h2>
        </div>

    </div>

    <div class="panel">

        <h2>Monthly Sales Performance</h2>

        <div class="chart">

            <div class="bar-group">
                <p>RM 500</p>
                <div class="bar" style="height:80px;"></div>
                <p>Jul</p>
            </div>

            <div class="bar-group">
                <p>RM 650</p>
                <div class="bar" style="height:104px;"></div>
                <p>Aug</p>
            </div>

            <div class="bar-group">
                <p>RM 750</p>
                <div class="bar" style="height:120px;"></div>
                <p>Sep</p>
            </div>

            <div class="bar-group">
                <p>RM 900</p>
                <div class="bar" style="height:144px;"></div>
                <p>Oct</p>
            </div>

            <div class="bar-group">
                <p>RM 1,150</p>
                <div class="bar" style="height:184px;"></div>
                <p>Nov</p>
            </div>

            <div class="bar-group">
                <p>RM 1,300</p>
                <div class="bar" style="height:208px;"></div>
                <p>Dec</p>
            </div>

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

            <tr>
                <td>Introduction to Programming</td>
                <td>25</td>
                <td>RM 1,250</td>
            </tr>

            <tr>
                <td>Software Engineering</td>
                <td>20</td>
                <td>RM 1,000</td>
            </tr>

            <tr>
                <td>Database Management Systems</td>
                <td>15</td>
                <td>RM 750</td>
            </tr>

            <tr>
                <td>Web Application Development</td>
                <td>12</td>
                <td>RM 600</td>
            </tr>

        </table>

    </div>

    <footer>
        Member 7 | Module 8 & 9<br>
        Developed by Md Habibullah Habib
    </footer>

</div>

</body>
</html>