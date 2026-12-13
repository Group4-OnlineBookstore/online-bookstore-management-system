<footer class="site-footer admin-footer">
    <div class="footer-container">
        <div class="footer-section">
            <h3>BookHaven Admin</h3>
            <p>Manage the bookstore catalogue, sales activity and customer orders.</p>
        </div>

        <div class="footer-section">
            <h3>Quick Links</h3>
            <a href="<?php echo e(BASE_URL . 'modules/admin_dashboard/dashboard.php'); ?>">Admin Dashboard</a>
            <a href="<?php echo e(BASE_URL . 'modules/book_stock/add.php'); ?>">Add New Book</a>
            <a href="<?php echo e(BASE_URL . 'modules/book_stock/inventory.php'); ?>">Book Inventory</a>
        </div>

        <div class="footer-section">
            <h3>Customer Services</h3>
            <a href="<?php echo e(BASE_URL . 'index.php'); ?>">View Store</a>
            <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/reports.php'); ?>">View Sales Report</a>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> BookHaven. All rights reserved.</p>
    </div>
</footer>
