<?php
/**
 * backend/admin/setup.php — einmalige Passwort-Einrichtung.
 *
 * Öffne nach dem Upload einmal  /backend/admin/setup.php
 *  - Setzt ein neues Admin-Passwort (wird als Hash in config.php gespeichert).
 *  - Sobald ein Passwort gesetzt ist, sperrt sich die Seite selbst.
 *
 * LÖSCHE diese Datei danach vom Server!
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/auth.php';

$configPath = __DIR__ . '/../config.php';
$lockFile   = __DIR__ . '/../data/.setup-done';
$cfg        = require $configPath;

// Einrichtung gilt als abgeschlossen, sobald die Sperrdatei existiert.
$alreadySet = is_file($lockFile);

$message = '';
$done    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadySet) {
    $newUser = trim((string) ($_POST['user'] ?? ''));
    $newPass = (string) ($_POST['password'] ?? '');

    if (strlen($newPass) < 10) {
        $message = 'Das Passwort muss mindestens 10 Zeichen haben.';
    } elseif ($newUser === '') {
        $message = 'Bitte einen Benutzernamen angeben.';
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);

        $raw = file_get_contents($configPath);
        // preg_replace_callback vermeidet $/Backslash-Interpretation in Ersetzungen.
        $raw = preg_replace_callback(
            "/'admin_user'\s*=>\s*'[^']*'/",
            static fn () => "'admin_user'   => " . var_export($newUser, true),
            $raw,
            1
        );
        $raw = preg_replace_callback(
            "/'admin_password_hash'\s*=>\s*'[^']*'/",
            static fn () => "'admin_password_hash' => " . var_export($hash, true),
            $raw,
            1
        );

        if (file_put_contents($configPath, $raw) !== false) {
            if (!is_dir(dirname($lockFile))) {
                mkdir(dirname($lockFile), 0775, true);
            }
            file_put_contents($lockFile, date('c'));
            $done = true;
            $_SESSION['admin_logged_in'] = true;
            session_regenerate_id(true);
        } else {
            $message = 'config.php konnte nicht geschrieben werden. Bitte Schreibrechte prüfen.';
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
  <title>Einrichtung – Premium Umzüge Verwaltung</title>
  <link rel="stylesheet" href="admin.css.php">
</head>
<body>
  <div class="login-shell">
    <h1>Erste Einrichtung</h1>
    <?php if ($done): ?>
      <div class="card">
        <div class="alert alert-ok">Admin-Zugang wurde gespeichert.</div>
        <p style="margin-bottom:16px;">Bitte lösche jetzt die Datei <strong>setup.php</strong> vom Server und melde dich an.</p>
        <a class="btn btn-primary btn-block" href="index.php">Zur Verwaltung</a>
      </div>
    <?php elseif ($alreadySet): ?>
      <div class="card">
        <div class="alert alert-error">Die Einrichtung ist bereits abgeschlossen.</div>
        <p style="margin-bottom:16px;">Bitte lösche die Datei <strong>setup.php</strong> vom Server.</p>
        <a class="btn btn-primary btn-block" href="login.php">Zum Login</a>
      </div>
    <?php else: ?>
      <p class="sub">Lege dein Admin-Passwort fest</p>
      <div class="card">
        <?php if ($message !== ''): ?>
          <div class="alert alert-error"><?= pu_e($message) ?></div>
        <?php endif; ?>
        <form method="post" action="setup.php">
          <div style="margin-bottom:14px;">
            <label for="user">Benutzername</label>
            <input type="text" id="user" name="user" value="admin" required>
          </div>
          <div style="margin-bottom:20px;">
            <label for="password">Passwort (min. 10 Zeichen)</label>
            <input type="password" id="password" name="password" required minlength="10">
          </div>
          <button type="submit" class="btn btn-primary btn-block">Einrichten</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
