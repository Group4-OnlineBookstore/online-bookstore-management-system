<?php
// Keep this shared partial self-contained for pages and editor analysis.
require_once __DIR__ . '/bootstrap.php';
?>

<header class="site-header">
    <div class="header-container<?php echo empty($hideHeaderSearch) ? ' header-container-search' : ''; ?>">

        <a href="<?php echo BASE_URL; ?>index.php" class="logo">
            <span class="logo-mark">B</span>
            <span class="logo-name">BookHaven</span>
        </a>

        <?php if (empty($hideHeaderSearch)): ?>

            <form action="<?php echo BASE_URL; ?>modules/book_search/search.php"
                method="GET"
                class="header-search">

                <input type="text"
                    name="keyword"
                    placeholder="Search for books, authors...">

                <button type="submit">Search</button>
            </form>

        <?php endif; ?>

        <div class="header-actions">
            <?php if (isLoggedIn()): ?>
                <span class="header-greeting">Hello, <?php echo e($_SESSION['user_name'] ?? 'Reader'); ?></span>
                <a class="logout-button" href="<?php echo BASE_URL; ?>modules/authentication/logout.php"
                   title="Sign out of your account">
                    Logout
                </a>
            <?php else: ?>
                <a class="login-link" href="<?php echo BASE_URL; ?>modules/authentication/login.php">
                    Login
                </a>
                <a class="register-link" href="<?php echo BASE_URL; ?>modules/authentication/register.php">
                    Register
                </a>
            <?php endif; ?>

        </div>

    </div>
</header>
