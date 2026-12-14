<?php
$currentScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$homeScript = realpath(__DIR__ . '/../index.php');
$isHome = $currentScript !== false && $currentScript === $homeScript;
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isCatalogue = strpos($scriptPath, '/modules/book_catalogue/') !== false;
$isCart = strpos($scriptPath, '/modules/shopping_cart/') !== false;
$isAdminDashboard = strpos($scriptPath, '/modules/admin_dashboard/') !== false;
$isMemberDashboard = strpos($scriptPath, '/modules/member_dashboard/') !== false;
$isCategorySelected = $isCatalogue && !empty($_GET['category']);
$userRole = isLoggedIn() ? getCurrentUserRole() : null;
$cartCount = isset($pdo) ? getCartCount($pdo) : 0;
?>

<nav class="main-navbar" aria-label="Main navigation">
    <div class="navbar-container">
        <a href="<?php echo e(BASE_URL . 'index.php'); ?>"
           class="<?php echo $isHome ? 'active' : ''; ?>"
           <?php echo $isHome ? 'aria-current="page"' : ''; ?>>Home</a>

        <a href="<?php echo e(BASE_URL . 'modules/book_catalogue/catalogue.php'); ?>"
           class="<?php echo ($isCatalogue && !$isCategorySelected) ? 'active' : ''; ?>"
           <?php echo ($isCatalogue && !$isCategorySelected) ? 'aria-current="page"' : ''; ?>>All Books</a>

        <a href="<?php echo e(BASE_URL . 'modules/book_search/search.php'); ?>"
           class="<?php echo strpos($scriptPath, '/modules/book_search/') !== false ? 'active' : ''; ?>"
           <?php echo strpos($scriptPath, '/modules/book_search/') !== false ? 'aria-current="page"' : ''; ?>>Search Books</a>

        <a href="<?php echo e(BASE_URL . 'modules/book_catalogue/catalogue.php#category-filter'); ?>"
           class="<?php echo $isCategorySelected ? 'active' : ''; ?>"
           <?php echo $isCategorySelected ? 'aria-current="page"' : ''; ?>>Categories</a>

        <?php if ($userRole === 'member' || $userRole === 'admin'): ?>
            <?php $isCurrentDashboard = $userRole === 'admin' ? $isAdminDashboard : $isMemberDashboard; ?>
            <a href="<?php echo e(getDashboardUrl($userRole)); ?>"
               class="<?php echo $isCurrentDashboard ? 'active' : ''; ?>"
               <?php echo $isCurrentDashboard ? 'aria-current="page"' : ''; ?>>
                <?php echo $userRole === 'admin' ? 'Admin Dashboard' : 'Member Dashboard'; ?>
            </a>
        <?php endif; ?>

        <a href="<?php echo e(BASE_URL . 'modules/shopping_cart/cart.php'); ?>"
           class="navbar-cart<?php echo $isCart ? ' active' : ''; ?>"
           style="margin-left: 0;"
           <?php echo $isCart ? 'aria-current="page"' : ''; ?>
           aria-label="Shopping Cart, <?php echo (int) $cartCount; ?> items">CART (<?php echo (int) $cartCount; ?>)</a>
    </div>
</nav>
