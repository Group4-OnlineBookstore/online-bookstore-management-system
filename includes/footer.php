<footer class="site-footer">
    <div class="footer-container">

        <div class="footer-section">
            <h3>BookHaven</h3>
            <p>
                Your destination for discovering
                books and exploring new knowledge.
            </p>
        </div>

        <div class="footer-section">
            <h3>Quick Links</h3>
            <a href="/online_bookstore/index.php">Home</a>
            <a href="/online_bookstore/modules/book_catalogue/catalogue.php">
                All Books
            </a>
        </div>

        <div class="footer-section">
            <h3>Customer Service</h3>
            <a href="<?php echo e(BASE_URL . 'modules/shopping_cart/cart.php'); ?>">Shopping Cart</a>
            <a href="<?php echo e(BASE_URL . 'modules/member_dashboard/dashboard.php'); ?>">Member Dashboard</a>
        </div>

    </div>

    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> BookHaven. All rights reserved.</p>
    </div>
</footer>
