<?php
/**
 * bootstrap.php — lädt Konfiguration, startet Session, setzt Zeitzone.
 * Wird von jedem Backend-Script als erstes eingebunden.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

$configFile = __DIR__ . '/../config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => 'Backend nicht konfiguriert: backend/config.php fehlt.',
        ]);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><meta charset="utf-8"><p style="font-family:sans-serif;padding:24px;">'
            . 'Backend nicht konfiguriert: Bitte <code>backend/config.example.php</code> als '
            . '<code>backend/config.php</code> kopieren.</p>';
    }
    exit;
}

define('BACKEND_DIR', dirname(__DIR__));
define('DATA_DIR', BACKEND_DIR . '/data');

$CONFIG = require $configFile;

date_default_timezone_set($CONFIG['timezone'] ?? 'Europe/Berlin');

function pu_config(): array
{
    global $CONFIG;
    return $CONFIG;
}
