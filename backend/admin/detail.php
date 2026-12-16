<?php
/**
 * backend/admin/detail.php — Einzelansicht einer Anfrage inkl. Status-Wechsel.
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/auth.php';

pu_require_login();

$pdo      = pu_db();
$statuses = pu_statuses();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM anfragen WHERE id = :id');
$stmt->execute([':id' => $id]);
$r = $stmt->fetch();

if (!$r) {
    http_response_code(404);
    $PAGE_TITLE = 'Nicht gefunden';
    include __DIR__ . '/layout.php';
    echo '<div class="card empty">Diese Anfrage existiert nicht.</div>';
    include __DIR__ . '/layout_end.php';
    exit;
}

// Status-Update per POST
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!pu_verify_csrf($_POST['csrf'] ?? null)) {
        $err = 'Ungültiges Token. Bitte Seite neu laden.';
    } else {
        $newStatus = (string) ($_POST['status'] ?? '');
        if (!isset($statuses[$newStatus])) {
            $err = 'Unbekannter Status.';
        } else {
            $pdo->prepare('UPDATE anfragen SET status = :s WHERE id = :id')
                ->execute([':s' => $newStatus, ':id' => $id]);
            header('Location: detail.php?id=' . $id . '&msg=status');
            exit;
        }
    }
}

$flash = (string) ($_GET['msg'] ?? '');

$mailLabel = [
    'sent'    => 'E-Mail versendet',
    'failed'  => 'E-Mail-Versand fehlgeschlagen',
    'pending' => 'E-Mail ausstehend',
][$r['mail_status']] ?? $r['mail_status'];

$customerMailStatus = $r['mail_status_customer'] ?? '';
$customerMailLabel = [
    'sent'    => 'Kundenbestätigung: versendet',
    'failed'  => 'Kundenbestätigung: fehlgeschlagen',
    'skipped' => 'Kundenbestätigung: übersprungen',
    'pending' => 'Kundenbestätigung: ausstehend',
][$customerMailStatus] ?? ($customerMailStatus !== '' ? 'Kundenbestätigung: ' . $customerMailStatus : '');

$PAGE_TITLE = 'Anfrage ' . $r['ref'];
include __DIR__ . '/layout.php';
?>

<div class="page-head">
  <div>
    <h1><?= pu_e($r['ref']) ?></h1>
    <p>Eingegangen am <?= pu_e(date('d.m.Y \u\m H:i', strtotime($r['angelegt_am']))) ?> Uhr</p>
  </div>
  <div class="actions">
    <a class="btn btn-outline" href="index.php">← Zur Übersicht</a>
    <a class="btn btn-primary" href="angebot.php?id=<?= (int) $id ?>">Angebot erstellen</a>
    <a class="btn btn-outline" href="mailto:<?= pu_e($r['email']) ?>?subject=<?= rawurlencode('Ihre Umzugsanfrage ' . $r['ref']) ?>">Antworten per E-Mail</a>
  </div>
</div>

<?php if ($err !== ''): ?>
  <div class="alert alert-error"><?= pu_e($err) ?></div>
<?php endif; ?>
<?php if ($flash === 'status'): ?>
  <div class="alert alert-ok">Status wurde aktualisiert.</div>
<?php endif; ?>

<div class="detail-grid">
  <div class="card">
    <h2>Anfragedetails</h2>
    <dl class="kv">
      <dt>Strecke</dt><dd><?= pu_e($r['auszug']) ?> → <?= pu_e($r['einzug']) ?></dd>
      <dt>Leistung</dt><dd><?= pu_e($r['leistung']) ?></dd>
      <dt>Wohnfläche</dt><dd><?= $r['flaeche'] !== '' ? pu_e($r['flaeche']) : '<span class="muted">nicht angegeben</span>' ?></dd>
      <dt>Wunschtermin</dt><dd><?= $r['termin'] !== '' ? pu_e($r['termin']) : '<span class="muted">flexibel</span>' ?></dd>
      <dt>Name</dt><dd><?= pu_e($r['name']) ?></dd>
      <dt>Telefon</dt><dd><a href="tel:<?= pu_e($r['telefon']) ?>"><?= pu_e($r['telefon']) ?></a></dd>
      <dt>E-Mail</dt><dd><a href="mailto:<?= pu_e($r['email']) ?>"><?= pu_e($r['email']) ?></a></dd>
    </dl>
    <hr class="sep">
    <dt style="color:var(--muted);font-weight:600;font-size:.84rem;">Nachricht</dt>
    <div class="message-box" style="margin-top:6px;"><?= $r['nachricht'] !== '' ? pu_e($r['nachricht']) : 'Keine Nachricht angegeben.' ?></div>
  </div>

  <div>
    <div class="card">
      <h2>Status</h2>
      <p style="margin-bottom:12px;">
        <span class="badge <?= pu_e($r['status']) ?>"><?= pu_e($statuses[$r['status']] ?? $r['status']) ?></span>
      </p>
      <form method="post" action="detail.php?id=<?= (int) $id ?>">
        <input type="hidden" name="csrf" value="<?= pu_e(pu_csrf_token()) ?>">
        <label for="status">Status ändern auf</label>
        <select id="status" name="status" style="margin-bottom:12px;">
          <?php foreach ($statuses as $key => $label): ?>
            <option value="<?= pu_e($key) ?>"<?= $key === $r['status'] ? ' selected' : '' ?>><?= pu_e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-block">Speichern</button>
      </form>
    </div>

    <div class="card">
      <h2>Meta</h2>
      <dl class="kv" style="grid-template-columns: 100px 1fr;">
        <dt>E-Mail</dt><dd class="mail-flag"><?= pu_e($mailLabel) ?></dd>
        <?php if ($customerMailLabel !== ''): ?>
        <dt>Kunde</dt><dd class="mail-flag"><?= pu_e($customerMailLabel) ?></dd>
        <?php endif; ?>
        <dt>IP-Hash</dt><dd class="muted" style="font-size:.78rem;word-break:break-all;"><?= pu_e(substr($r['ip_hash'], 0, 20)) ?>…</dd>
        <dt>Browser</dt><dd class="muted" style="font-size:.78rem;"><?= pu_e($r['user_agent'] ?: '—') ?></dd>
      </dl>
    </div>
  </div>
</div>

<?php include __DIR__ . '/layout_end.php'; ?>
