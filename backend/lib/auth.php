<?php
/**
 * auth.php — Session-Guard + CSRF-Helfer für den Admin-Bereich.
 */

declare(strict_types=1);

function pu_is_logged_in(): bool
{
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function pu_require_login(): void
{
    if (!pu_is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function pu_csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function pu_verify_csrf(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function pu_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
