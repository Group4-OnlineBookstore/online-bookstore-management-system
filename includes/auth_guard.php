<?php
// includes/auth_guard.php

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['user_role']);
}

function getCurrentUserRole(): ?string
{
    return $_SESSION['user_role'] ?? null;
}

function getDashboardUrl(string $role): string
{
    if ($role === 'admin') {
        return BASE_URL . 'modules/admin_dashboard/dashboard.php';
    }
    return BASE_URL . 'modules/member_dashboard/dashboard.php';
}

function sendNoCacheHeaders(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlashMessage('info', 'Please sign in to access that page.');
        redirect(BASE_URL . 'modules/authentication/login.php');
    }
    sendNoCacheHeaders();
}

function requireRole(string $requiredRole): void
{
    requireLogin();

    if (getCurrentUserRole() !== $requiredRole) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Access Denied</title></head>'
           . '<body style="font-family:sans-serif;max-width:560px;margin:4rem auto;padding:1.5rem;text-align:center;">'
           . '<h1>403 — Access Denied</h1>'
           . '<p>You do not have permission to view this page.</p>'
           . '<p><a href="' . e(getDashboardUrl((string) getCurrentUserRole())) . '">Return to your dashboard</a></p>'
           . '</body></html>';
        exit;
    }
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token'], $token)
        && hash_equals($_SESSION['csrf_token'], $token);
}
