<?php
// modules/authentication/auth_functions.php

function normalizeName(string $raw): string
{
    return trim((string) preg_replace('/\s+/', ' ', $raw));
}

function normalizeEmail(string $raw): string
{
    return trim(strtolower($raw));
}

function validateRegistrationInput(string $name, string $email, string $password, string $confirmPassword): array
{
    $errors = [];

    if ($name === '' || !preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $name)) {
        $errors[] = 'Full name must contain alphabets only (no numbers or symbols).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // 6-8 characters, >=1 uppercase, >=1 digit, >=1 special character, no spaces
    if (!preg_match('/^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])[^\s]{6,8}$/', $password)) {
        $errors[] = 'Password must be 6–8 characters with at least 1 uppercase letter, 1 number, 1 special character, and no spaces.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    return $errors;
}

function isEmailRegistered(PDO $pdo, string $email): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    return (bool) $stmt->fetchColumn();
}

function createMemberAccount(PDO $pdo, string $name, string $email, string $password): int
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$name, $email, $hash, 'member']);
    return (int) $pdo->lastInsertId();
}

function authenticateUser(PDO $pdo, string $email, string $password): ?array
{
    $stmt = $pdo->prepare(
        'SELECT user_id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    return $user;
}

function startAuthenticatedSession(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

function destroyAuthenticatedSession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
