<header class="site-header admin-site-header">
    <div class="header-container admin-header-container">
        <a href="<?php echo e(BASE_URL . 'modules/admin_dashboard/dashboard.php'); ?>" class="logo">
            <span class="logo-mark">B</span>
            <span class="logo-name">BookHaven</span>
        </a>

        <div class="admin-header-actions">
            <div class="admin-identity">
                <strong><?php echo e($_SESSION['user_name'] ?? 'Admin'); ?></strong>
                <small>Admin</small>
            </div>
            <a class="admin-logout" href="<?php echo e(BASE_URL . 'modules/authentication/logout.php'); ?>">
                Logout
            </a>
        </div>
    </div>
</header>
