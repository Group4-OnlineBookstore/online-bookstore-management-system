<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('admin');

$members = $pdo->query(
    "SELECT user_id, name, email, phone_number, address, bio
     FROM users
     WHERE role = 'member'
     ORDER BY name ASC, user_id ASC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registered Members | <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo e(BASE_URL); ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo e(BASE_URL); ?>assets/css/header.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo e(BASE_URL); ?>assets/css/navbar.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo e(BASE_URL); ?>assets/css/admin-shell.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo e(BASE_URL); ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?php echo e(BASE_URL); ?>modules/authentication/css/auth.css">
    <link rel="stylesheet" href="<?php echo e(BASE_URL); ?>modules/admin_dashboard/dashboard.css?v=admin-members-1">
</head>
<body>
    <?php include __DIR__ . '/../../includes/admin-header.php'; ?>
    <?php include __DIR__ . '/../../includes/admin-navbar.php'; ?>

    <main class="page-main auth-dashboard-wrap admin-dashboard">
        <section class="auth-panel admin-section">
            <p class="auth-subtitle"><a href="<?php echo e(BASE_URL . 'modules/admin_dashboard/dashboard.php'); ?>">Admin Dashboard</a> / Members</p>
            <h1>Registered Members</h1>
            <p class="auth-subtitle">Member contact and profile details.</p>
        </section>

        <section class="auth-panel admin-section admin-members-panel">
            <h2><?php echo count($members); ?> Member<?php echo count($members) === 1 ? '' : 's'; ?></h2>
            <div class="admin-members-table-wrap">
                <table class="admin-members-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Address</th>
                            <th scope="col">Bio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td data-label="Name"><?php echo e($member['name']); ?></td>
                                <td data-label="Email"><a href="mailto:<?php echo e($member['email']); ?>"><?php echo e($member['email']); ?></a></td>
                                <td data-label="Phone"><?php echo e($member['phone_number'] ?: '—'); ?></td>
                                <td data-label="Address"><?php echo nl2br(e($member['address'] ?: '—')); ?></td>
                                <td data-label="Bio"><?php echo nl2br(e($member['bio'] ?: '—')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$members): ?>
                            <tr><td colspan="5">No registered members found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
</body>
</html>
