<header class="site-header">
    <div class="header-container">

        <a href="<?php echo BASE_URL; ?>index.php" class="logo">
            <span class="logo-mark">B</span>
            <span class="logo-name">BookHaven</span>
        </a>

        <form action="<?php echo BASE_URL; ?>modules/book_search/search.php"
              method="GET"
              class="header-search">

            <input
                type="text"
                name="keyword"
                placeholder="Search for books, authors..."
                aria-label="Search books"
            >

            <button type="submit">Search</button>
        </form>

        <div class="header-actions">
            <?php if (isLoggedIn()): ?>
                <a href="<?php echo e(getDashboardUrl((string) getCurrentUserRole())); ?>">
                    <?php echo e($_SESSION['user_name'] ?? 'Dashboard'); ?>
                </a>
                <a href="<?php echo BASE_URL; ?>modules/authentication/logout.php">
                    Logout
                </a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>modules/authentication/login.php">
                    Login
                </a>
                <a href="<?php echo BASE_URL; ?>modules/authentication/register.php">
                    Register
                </a>
            <?php endif; ?>

            <a href="<?php echo BASE_URL; ?>modules/shopping_cart/cart.php"
               class="cart-link">

                <svg viewBox="0 0 24 24" width="20" height="20"
                     fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round"
                     stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="21" r="1"/>
                    <circle cx="19" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>

                <span>Cart</span>
            </a>
        </div>

    </div>
</header>
