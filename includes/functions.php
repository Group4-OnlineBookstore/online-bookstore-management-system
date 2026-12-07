<?php

/**
 * Safely escape output to prevent HTML injection.
 */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/**
 * Redirect to another page.
 */
function redirect(string $url): void
{
    header("Location: " . $url);
    exit;
}

/**
 * Store a one-time flash message.
 */
function setFlashMessage(
    string $type,
    string $message
): void {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Retrieve and remove a flash message.
 */
function getFlashMessage(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $message = $_SESSION['flash_message'];

    unset($_SESSION['flash_message']);

    return $message;
}
