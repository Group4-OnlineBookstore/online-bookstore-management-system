<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/auth_functions.php';

if (isLoggedIn()) {
    redirect(getDashboardUrl((string) getCurrentUserRole()));
}

$errors = [];
$name = '';
$email = '';
$fromCheckout = ($_GET['redirect'] ?? $_POST['redirect'] ?? '') === 'checkout';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form token. Please refresh the page and try again.';
    } else {
        $name = normalizeName($_POST['full_name'] ?? '');
        $email = normalizeEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $errors = validateRegistrationInput($name, $email, $password, $confirmPassword);

        if (empty($errors) && isEmailRegistered($pdo, $email)) {
            $errors[] = 'This email address is already registered.';
        }

        if (empty($errors)) {
            createMemberAccount($pdo, $name, $email, $password);
            setFlashMessage('success', 'Registration successful! Please sign in with your new account.');
            $query = $fromCheckout ? '?redirect=checkout' : '';
            redirect(BASE_URL . 'modules/authentication/login.php' . $query);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | <?php echo e(APP_NAME); ?></title>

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
            <h1>Create Member Account</h1>
            <p class="auth-subtitle">Register with <?php echo e(APP_NAME); ?> to complete purchases and track orders.</p>

            <?php if ($fromCheckout): ?>
                <div class="auth-alert auth-alert-info">
                    Please register or sign in to continue with your checkout.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?php echo e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form id="registerForm" class="auth-form" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                <input type="hidden" name="redirect" value="<?php echo $fromCheckout ? 'checkout' : ''; ?>">

                <div class="auth-field">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" placeholder="e.g. Ali bin Abu" value="<?php echo e($name); ?>" required>
                    <small id="nameFeedback" class="auth-feedback"></small>
                </div>

                <div class="auth-field">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo e($email); ?>" required>
                    <small id="emailFeedback" class="auth-feedback"></small>
                </div>

                <div class="auth-field">
                    <label for="password">Password (6–8 characters)</label>
                    <input type="password" id="password" name="password" maxlength="8" placeholder="••••••••" required>
                    <ul class="auth-rules" id="passwordRules">
                        <li id="rule-length">6–8 characters</li>
                        <li id="rule-upper">1 uppercase (A–Z)</li>
                        <li id="rule-num">1 number (0–9)</li>
                        <li id="rule-special">1 special (!@#...)</li>
                        <li id="rule-space">No spaces</li>
                    </ul>
                </div>

                <div class="auth-field">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" maxlength="8" placeholder="••••••••" required>
                    <small id="confirmFeedback" class="auth-feedback"></small>
                </div>

                <button type="submit" class="auth-btn">Create Account</button>
            </form>

            <p class="auth-footer-link">
                Already have an account?
                <a href="<?php echo BASE_URL; ?>modules/authentication/login.php<?php echo $fromCheckout ? '?redirect=checkout' : ''; ?>">
                    Sign in
                </a>
            </p>
        </section>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?php echo BASE_URL; ?>modules/authentication/js/register.js"></script>
</body>
</html>
