<?php
$adminScriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$onBookPage = strpos($adminScriptPath, '/modules/book_stock/') !== false;
$onAdminDashboard = strpos($adminScriptPath, '/modules/admin_dashboard/dashboard.php') !== false;
$onMembersPage = strpos($adminScriptPath, '/modules/admin_dashboard/members.php') !== false;
?>
<nav class="main-navbar admin-navbar" aria-label="Admin navigation">
    <div class="navbar-container admin-navbar-container">
        <a class="admin-nav-link<?php echo $onAdminDashboard ? ' active' : ''; ?>"
           href="<?php echo e(BASE_URL . 'modules/admin_dashboard/dashboard.php'); ?>">
            Admin Dashboard
        </a>

        <a class="admin-nav-link<?php echo $onBookPage ? ' active' : ''; ?>"
           href="<?php echo e(BASE_URL . 'modules/book_stock/inventory.php'); ?>">
            Books
        </a>

        <a class="admin-nav-link<?php echo $onMembersPage ? ' active' : ''; ?>"
           href="<?php echo e(BASE_URL . 'modules/admin_dashboard/members.php'); ?>"
           <?php echo $onMembersPage ? 'aria-current="page"' : ''; ?>>
            Registered Members
        </a>

        <details class="admin-nav-dropdown">
            <summary>Sales <span aria-hidden="true">&#9662;</span></summary>
            <div class="admin-dropdown-menu admin-sales-menu">
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/transactions.php'); ?>">Transaction Management</a>
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/analytics.php'); ?>">Sales Analytics</a>
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/reports.php'); ?>">Sales and Transaction Reports</a>
            </div>
        </details>

        <a class="admin-nav-link admin-view-store" href="<?php echo e(BASE_URL . 'index.php'); ?>">View Store</a>
    </div>
</nav>

<script>
document.querySelectorAll('.admin-nav-dropdown').forEach((dropdown) => {
    dropdown.querySelector('summary').addEventListener('click', (event) => {
        event.preventDefault();
        document.querySelectorAll('.admin-nav-dropdown').forEach((otherDropdown) => {
            otherDropdown.open = otherDropdown === dropdown;
        });
    });

    dropdown.addEventListener('mouseenter', () => {
        document.querySelectorAll('.admin-nav-dropdown').forEach((otherDropdown) => {
            otherDropdown.open = otherDropdown === dropdown;
        });
    });

    dropdown.addEventListener('mouseleave', () => {
        dropdown.open = false;
    });

    dropdown.addEventListener('focusin', () => {
        document.querySelectorAll('.admin-nav-dropdown').forEach((otherDropdown) => {
            otherDropdown.open = otherDropdown === dropdown;
        });
    });

    dropdown.addEventListener('focusout', (event) => {
        if (!dropdown.contains(event.relatedTarget)) {
            dropdown.open = false;
        }
    });
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('.admin-nav-dropdown')) {
        document.querySelectorAll('.admin-nav-dropdown').forEach((dropdown) => {
            dropdown.open = false;
        });
    }
});
</script>
