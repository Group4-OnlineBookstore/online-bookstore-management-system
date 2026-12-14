<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireRole('admin');

$flash = getFlashMessage();
$bookStockUrl = BASE_URL . 'modules/book_stock/';
$userId = (int) $_SESSION['user_id'];
$error = '';

$stmt = $pdo->prepare('SELECT name, phone_number, address, bio FROM users WHERE user_id = :user_id AND role = :role');
$stmt->execute(['user_id' => $userId, 'role' => 'admin']);
$profile = $stmt->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Administrator profile not found.');
}

$profileName = (string) $profile['name'];
$profilePhone = (string) ($profile['phone_number'] ?? '');
$profileAddress = (string) ($profile['address'] ?? '');
$profileBio = (string) ($profile['bio'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $profileName = trim((string) preg_replace('/\\s+/', ' ', (string) ($_POST['name'] ?? '')));
        $profilePhone = trim((string) ($_POST['phone_number'] ?? ''));
        $profileAddress = trim((string) ($_POST['address'] ?? ''));
        $profileBio = trim((string) ($_POST['bio'] ?? ''));

        if ($profileName === '' || !preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $profileName)) {
            $error = 'Full name must contain alphabets only (no numbers or symbols).';
        } elseif (strlen($profilePhone) > 30) {
            $error = 'Phone number must be 30 characters or fewer.';
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE users SET name = :name, phone_number = :phone_number, address = :address, bio = :bio WHERE user_id = :user_id AND role = :role');
                $stmt->execute([
                    'name' => $profileName,
                    'phone_number' => $profilePhone !== '' ? $profilePhone : null,
                    'address' => $profileAddress !== '' ? $profileAddress : null,
                    'bio' => $profileBio !== '' ? $profileBio : null,
                    'user_id' => $userId,
                    'role' => 'admin',
                ]);

                $_SESSION['user_name'] = $profileName;
                setFlashMessage('success', 'Your profile has been updated.');
                redirect(BASE_URL . 'modules/admin_dashboard/dashboard.php#profile');
            } catch (PDOException $e) {
                error_log('Administrator profile update failed: ' . $e->getMessage());
                $error = 'Your profile could not be updated. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/header.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin-shell.css?v=admin-design-3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/authentication/css/auth.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/admin_dashboard/dashboard.css?v=admin-dashboard-layout-previous-1">
</head>
<body>
    <?php include __DIR__ . '/../../includes/admin-header.php'; ?>
    <?php include __DIR__ . '/../../includes/admin-navbar.php'; ?>

    <main class="page-main auth-dashboard-wrap admin-dashboard">
        <section class="auth-panel">
            <span class="auth-badge">Administrator</span>
            <h1>Admin Control Panel</h1>
            <p class="auth-subtitle">Signed in as <?php echo e($_SESSION['user_name']); ?> (<?php echo e($_SESSION['user_email']); ?>).</p>
        </section>

        <?php if ($flash !== null): ?>
            <div class="auth-alert auth-alert-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="auth-alert auth-alert-error" role="alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="auth-panel admin-section" id="profile">
            <h2>Edit Profile</h2>
            <form class="auth-form admin-profile-form" method="post" action="<?php echo e(BASE_URL . 'modules/admin_dashboard/dashboard.php#profile'); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                <div class="auth-field">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" maxlength="100" value="<?php echo e($profileName); ?>" required>
                </div>
                <div class="auth-field">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" id="phone_number" name="phone_number" maxlength="30" value="<?php echo e($profilePhone); ?>">
                </div>
                <div class="auth-field">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo e($profileAddress); ?></textarea>
                </div>
                <div class="auth-field">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" rows="4"><?php echo e($profileBio); ?></textarea>
                </div>
                <button type="submit" class="auth-btn">Save Profile</button>
            </form>
        </section>

        <section class="auth-panel admin-section">
            <h2>Book and Stock Management</h2>
            <div class="admin-navigation-links">
                <a href="<?php echo e($bookStockUrl . 'add.php'); ?>">Add New Book</a>
                <a href="<?php echo e($bookStockUrl . 'inventory.php'); ?>">Book Inventory</a>
            </div>
        </section>

        <section class="auth-panel admin-section">
            <h2>Registered Members</h2>
            <p class="auth-subtitle">View member contact and profile details.</p>
            <div class="admin-navigation-links">
                <a href="<?php echo e(BASE_URL . 'modules/admin_dashboard/members.php'); ?>">View Registered Members</a>
            </div>
        </section>

        <section class="auth-panel admin-section">
            <h2>Transactions and Sales</h2>
            <div class="admin-navigation-links">
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/transactions.php'); ?>">Transaction Management</a>
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/analytics.php'); ?>">Sales Analytics</a>
                <a href="<?php echo e(BASE_URL . 'modules/transactions_analytics/reports.php'); ?>">Sales and Transaction Reports</a>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
</body>
</html>
