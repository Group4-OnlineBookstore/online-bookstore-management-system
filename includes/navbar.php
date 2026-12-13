<?php

$currentScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$homeScript = realpath(__DIR__ . '/../index.php');

$isHome = $currentScript === $homeScript;

$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

$isCatalogue = strpos($scriptPath, '/modules/book_catalogue/') !== false;
$isCart = strpos($scriptPath, '/modules/shopping_cart/') !== false;

$isCategorySelected = $isCatalogue && !empty($_GET['category']);

$cartCount = isset($pdo) ? getCartCount($pdo) : 0;

?>

<nav class="main-navbar">
    <div class="navbar-container">

        <a href="<?php echo BASE_URL; ?>index.php"
           class="<?php echo $isHome ? 'active' : ''; ?>"
           <?php echo $isHome ? 'aria-current="page"' : ''; ?>>
            Home
        </a>

        <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php"
           class="<?php echo ($isCatalogue && !$isCategorySelected) ? 'active' : ''; ?>"
           <?php echo ($isCatalogue && !$isCategorySelected) ? 'aria-current="page"' : ''; ?>>
            All Books
        </a>

        <a href="<?php echo BASE_URL; ?>modules/book_catalogue/catalogue.php#category-filter"
           class="<?php echo $isCategorySelected ? 'active' : ''; ?>"
           <?php echo $isCategorySelected ? 'aria-current="page"' : ''; ?>>
            Categories
        </a>

        <a href="<?php echo BASE_URL; ?>index.php#about">
            About Us
        </a>

        <a href="<?php echo BASE_URL; ?>index.php#contact">
            Contact Us
        </a>

        <a href="<?php echo BASE_URL; ?>modules/shopping_cart/cart.php"
           class="<?php echo $isCart ? 'active' : ''; ?>"
           <?php echo $isCart ? 'aria-current="page"' : ''; ?>>
            Cart (<?php echo $cartCount; ?>)
        </a>

    </div>
</nav>