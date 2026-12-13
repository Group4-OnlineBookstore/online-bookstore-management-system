<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/auth_functions.php';

if (isLoggedIn()) {
    redirect(getDashboardUrl((string) getCurrentUserRole()));
}

$error = '';
$email = '';
$flash = getFlashMessage();
$fromCheckout = ($_GET['redirect'] ?? $_POST['redirect'] ?? '') === 'checkout';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $email = normalizeEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid email address and password.';
        } else {
            $user = authenticateUser($pdo, $email, $password);

if ($user !== null) {

    // Move the guest cart into the member's account while the session ID
    // still matches the guest cart. Admins don't have carts, so skip them.
    if ($user['role'] === 'member') {
        mergeGuestCartIntoMember($pdo, (int) $user['user_id'], session_id());
    }

    startAuthenticatedSession($user);

    if ($user['role'] === 'admin') {
        redirect(BASE_URL . 'modules/admin_dashboard/dashboard.php');
    } elseif ($fromCheckout) {
        redirect(BASE_URL . 'modules/shopping_cart/cart.php');
    } else {
        redirect(BASE_URL . 'modules/member_dashboard/dashboard.php');
    }

} else {
    $error = 'Invalid email or password.';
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
    <title>Sign In | <?php echo e(APP_NAME); ?></title>

    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/header.css?v=header-actions-2">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/footer.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>modules/authentication/css/auth.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/header.php'; ?>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="page-main auth-section">
        <section class="auth-card">
            <h1>Sign In</h1>
            <p class="auth-subtitle">Access your <?php echo e(APP_NAME); ?> Member or Administrator account.</p>

            <?php if ($flash !== null): ?>
                <div class="auth-alert auth-alert-<?php echo e($flash['type']); ?>">
                    <?php echo e($flash['message']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['logged_out'])): ?>
                <div class="auth-alert auth-alert-info">
                    You have been logged out safely.
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <?php echo e($error); ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                <input type="hidden" name="redirect" value="<?php echo $fromCheckout ? 'checkout' : ''; ?>">

                <div class="auth-field">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo e($email); ?>" required>
                </div>

                <div class="auth-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>

                <button type="submit" class="auth-btn">Sign In</button>
            </form>

            <p class="auth-footer-link">
                New to <?php echo e(APP_NAME); ?>?
                <a href="<?php echo BASE_URL; ?>modules/authentication/register.php<?php echo $fromCheckout ? '?redirect=checkout' : ''; ?>">
                    Create a member account
                </a>
            </p>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
