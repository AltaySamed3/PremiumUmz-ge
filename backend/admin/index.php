<?php
/**
 * backend/admin/index.php — Anfragen-Übersicht mit Filter + Statistiken.
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/auth.php';

pu_require_login();

$pdo      = pu_db();
$statuses = pu_statuses();
$filter   = (string) ($_GET['status'] ?? '');
if ($filter !== '' && !isset($statuses[$filter])) {
    $filter = '';
}

// Statistiken
$counts = array_fill_keys(array_keys($statuses), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM anfragen GROUP BY status') as $row) {
    $counts[$row['status']] = (int) $row['c'];
}
$total = array_sum($counts);

// Liste
if ($filter !== '') {
    $stmt = $pdo->prepare('SELECT * FROM anfragen WHERE status = :s ORDER BY angelegt_am DESC, id DESC LIMIT 200');
    $stmt->execute([':s' => $filter]);
} else {
    $stmt = $pdo->query('SELECT * FROM anfragen ORDER BY angelegt_am DESC, id DESC LIMIT 200');
}
$rows = $stmt->fetchAll();

$flash = (string) ($_GET['msg'] ?? '');

$PAGE_TITLE = 'Übersicht';
$ACTIVE = 'overview';
include __DIR__ . '/layout.php';
?>

<div class="page-head">
  <div>
    <h1>Eingegangene Anfragen</h1>
    <p><?= (int) $total ?> Anfragen insgesamt · zuletzt eingegangene zuerst</p>
  </div>
</div>

<?php if ($flash === 'status'): ?>
  <div class="alert alert-ok">Status wurde aktualisiert.</div>
<?php endif; ?>

<div class="stats">
  <div class="stat is-neu"><div class="num"><?= (int) $counts['neu'] ?></div><div class="lbl">Neu</div></div>
  <div class="stat is-bearbeitung"><div class="num"><?= (int) $counts['in_bearbeitung'] ?></div><div class="lbl">In Bearbeitung</div></div>
  <div class="stat is-erledigt"><div class="num"><?= (int) $counts['erledigt'] ?></div><div class="lbl">Erledigt</div></div>
  <div class="stat"><div class="num"><?= (int) $counts['abgelehnt'] ?></div><div class="lbl">Abgelehnt</div></div>
</div>

<div class="filters">
  <a href="index.php" class="<?= $filter === '' ? 'is-active' : '' ?>">Alle (<?= (int) $total ?>)</a>
  <?php foreach ($statuses as $key => $label): ?>
    <a href="index.php?status=<?= pu_e($key) ?>" class="<?= $filter === $key ? 'is-active' : '' ?>">
      <?= pu_e($label) ?> (<?= (int) $counts[$key] ?>)
    </a>
  <?php endforeach; ?>
</div>

<?php if (!$rows): ?>
  <div class="card empty">Noch keine Anfragen in dieser Kategorie.</div>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Eingang</th>
          <th>Vorgang</th>
          <th>Status</th>
          <th>Kontakt</th>
          <th>Strecke</th>
          <th>Leistung</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="nowrap"><?= pu_e(date('d.m.Y H:i', strtotime($r['angelegt_am']))) ?></td>
            <td class="ref"><?= pu_e($r['ref']) ?></td>
            <td><span class="badge <?= pu_e($r['status']) ?>"><?= pu_e($statuses[$r['status']] ?? $r['status']) ?></span></td>
            <td>
              <strong><?= pu_e($r['name']) ?></strong><br>
              <span class="muted"><?= pu_e($r['telefon']) ?></span>
            </td>
            <td><?= pu_e($r['auszug']) ?> → <?= pu_e($r['einzug']) ?></td>
            <td><?= pu_e($r['leistung']) ?></td>
            <td class="nowrap"><a class="btn btn-outline btn-sm" href="detail.php?id=<?= (int) $r['id'] ?>">Öffnen</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/layout_end.php'; ?>
