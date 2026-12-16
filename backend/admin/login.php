<?php
/**
 * backend/admin/login.php — Passwort-Login mit Brute-Force-Bremse.
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/auth.php';

if (pu_is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$cfg   = pu_config();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $attempts = (int) ($_SESSION['login_attempts'] ?? 0);
    $lockUntil = (int) ($_SESSION['login_lock_until'] ?? 0);

    if (time() < $lockUntil) {
        $error = 'Zu viele Fehlversuche. Bitte in ' . max(1, (int) ceil(($lockUntil - time()) / 60)) . ' Minuten erneut versuchen.';
    } elseif (!pu_verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Ungültiges Formular-Token. Bitte Seite neu laden.';
    } else {
        $user = trim((string) ($_POST['user'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');

        if (hash_equals((string) $cfg['admin_user'], $user)
            && password_verify($pass, (string) $cfg['admin_password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['login_attempts'] = 0;
            unset($_SESSION['login_lock_until']);
            header('Location: index.php');
            exit;
        }

        $_SESSION['login_attempts'] = $attempts + 1;
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_lock_until'] = time() + 600;
            $_SESSION['login_attempts'] = 0;
            $error = 'Zu viele Fehlversuche. Für 10 Minuten gesperrt.';
        } else {
            $error = 'Benutzername oder Passwort ist falsch.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Login – Premium Umzüge Verwaltung</title>
  <link rel="stylesheet" href="admin.css.php">
</head>
<body>
  <div class="login-shell">
    <h1>Premium Umzüge</h1>
    <p class="sub">Verwaltung · Bitte anmelden</p>
    <div class="card">
      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= pu_e($error) ?></div>
      <?php endif; ?>
      <form method="post" action="login.php" autocomplete="on">
        <input type="hidden" name="csrf" value="<?= pu_e(pu_csrf_token()) ?>">
        <div style="margin-bottom:14px;">
          <label for="user">Benutzername</label>
          <input type="text" id="user" name="user" required autofocus autocomplete="username">
        </div>
        <div style="margin-bottom:20px;">
          <label for="password">Passwort</label>
          <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Anmelden</button>
      </form>
    </div>
    <p class="muted" style="text-align:center; margin-top:18px; font-size:.82rem;">
      <a href="../../index.html">← Zur Website</a>
    </p>
  </div>
</body>
</html>
