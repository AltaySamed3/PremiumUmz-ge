<?php
/**
 * backend/admin/angebot.php — Angebots-Formular aus einer Anfrage.
 *
 * Zugriff: per geheimem Token-Link aus der internen Anfrage-Mail
 * (angebot.php?id=<id>&token=<token>) ODER als eingeloggter Admin.
 * Erzeugt bei Klick eine Word-Datei (.docx) zum Herunterladen.
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/angebot_fields.php';
require_once __DIR__ . '/../lib/angebot_docx.php';

$pdo = pu_db();

$id    = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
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

// Zugriff prüfen: Token gültig ODER eingeloggt.
$tokenOk = $token !== '' && !empty($r['angebot_token']) && hash_equals((string) $r['angebot_token'], $token);
$accessOk = $tokenOk || pu_is_logged_in();

if (!$accessOk) {
    header('Location: login.php');
    exit;
}

// Werte: Defaults aus Anfrage/JSON
$values = pu_angebot_defaults($r);
$msg = '';
$err = '';

$isPost = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST');

if ($isPost) {
    if (!pu_verify_csrf($_POST['csrf'] ?? null)) {
        $err = 'Ungültiges Formular-Token. Bitte Seite neu laden.';
    } else {
        $values = pu_angebot_from_post($_POST);

        $action = (string) ($_POST['action'] ?? 'download');

        if ($action === 'save') {
            $pdo->prepare('UPDATE anfragen SET angebot_json = :j WHERE id = :id')
                ->execute([':j' => json_encode($values, JSON_UNESCAPED_UNICODE), ':id' => $id]);
            $msg = 'Angebot gespeichert.';
        } elseif ($action === 'download') {
            // Speichern + .docx ausliefern
            $pdo->prepare('UPDATE anfragen SET angebot_json = :j WHERE id = :id')
                ->execute([':j' => json_encode($values, JSON_UNESCAPED_UNICODE), ':id' => $id]);

            $docx = pu_angebot_docx($values);
            $fname = 'Angebot_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $r['ref']) . '.docx';

            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $fname . '"');
            header('Content-Length: ' . strlen($docx));
            header('X-Content-Type-Options: nosniff');
            echo $docx;
            exit;
        }
    }
}

[$netto, $mwst, $summe] = pu_angebot_preise((string) $values['netto'], (string) $values['mwst_satz']);

$PAGE_TITLE = 'Angebot – ' . $r['ref'];
$ACTIVE = 'overview';
include __DIR__ . '/layout.php';
?>
<style>
  .ag-section { margin-bottom: 18px; }
  .ag-section h2 { margin-bottom: 10px; }
  .ag-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
  .ag-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
  .ag-field { display: flex; flex-direction: column; gap: 4px; }
  .ag-field label { font-size: .78rem; font-weight: 600; color: var(--muted); }
  .ag-field input, .ag-field textarea, .ag-field select { width: 100%; }
  .ag-field textarea { min-height: 70px; resize: vertical; }
  .ag-price { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; align-items: end; }
  .ag-total { font-size: 1.05rem; font-weight: 700; }
  .ag-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
  @media (max-width: 720px) { .ag-grid, .ag-grid-3, .ag-price { grid-template-columns: 1fr; } }
</style>

<div class="page-head">
  <div>
    <h1>Angebot erstellen</h1>
    <p>Anfrage <?= pu_e($r['ref']) ?> · <?= pu_e($r['name']) ?> · <?= pu_e($r['auszug']) ?> → <?= pu_e($r['einzug']) ?></p>
  </div>
  <div class="actions">
    <?php if (pu_is_logged_in()): ?>
      <a class="btn btn-outline" href="detail.php?id=<?= (int) $id ?>">← Zur Anfrage</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($msg !== ''): ?><div class="alert alert-ok"><?= pu_e($msg) ?></div><?php endif; ?>
<?php if ($err !== ''): ?><div class="alert alert-error"><?= pu_e($err) ?></div><?php endif; ?>

<form method="post" action="angebot.php?id=<?= (int) $id ?><?= $token !== '' ? '&token=' . rawurlencode($token) : '' ?>">
  <input type="hidden" name="csrf" value="<?= pu_e(pu_csrf_token()) ?>">
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <input type="hidden" name="token" value="<?= pu_e($token) ?>">

  <div class="card ag-section">
    <h2>Angebot</h2>
    <div class="ag-grid-3">
      <div class="ag-field"><label>Angebots-Nr. (optional, manuell)</label><input type="text" name="angebot_nr" value="<?= pu_e($values['angebot_nr']) ?>" placeholder="z. B. AG0320_15.12.2026"></div>
      <div class="ag-field"><label>Datum</label><input type="text" name="datum" value="<?= pu_e($values['datum']) ?>"></div>
      <div class="ag-field"><label>Gültig bis</label><input type="text" name="gueltig_bis" value="<?= pu_e($values['gueltig_bis']) ?>"></div>
    </div>
    <div class="ag-grid" style="margin-top:12px;">
      <div class="ag-field"><label>Leistung</label><input type="text" name="leistung" value="<?= pu_e($values['leistung']) ?>"></div>
      <div class="ag-field"><label>Vorgangsnummer</label><input type="text" name="ref" value="<?= pu_e($values['ref']) ?>"></div>
    </div>
  </div>

  <div class="card ag-section">
    <h2>Strecke</h2>
    <div class="ag-grid">
      <div>
        <div class="ag-field"><label>Beladestelle – Name</label><input type="text" name="belade_name" value="<?= pu_e($values['belade_name']) ?>"></div>
        <div class="ag-field" style="margin-top:8px;"><label>Beladestelle – Adresse</label><textarea name="belade_adresse"><?= pu_e($values['belade_adresse']) ?></textarea></div>
        <div class="ag-grid-3" style="margin-top:8px;">
          <div class="ag-field"><label>Etage</label><input type="text" name="belade_etage" value="<?= pu_e($values['belade_etage']) ?>"></div>
          <div class="ag-field"><label>Laufweg</label><input type="text" name="belade_laufweg" value="<?= pu_e($values['belade_laufweg']) ?>"></div>
          <div class="ag-field"><label>Halteverbot</label><input type="text" name="belade_halteverbot" value="<?= pu_e($values['belade_halteverbot']) ?>"></div>
        </div>
      </div>
      <div>
        <div class="ag-field"><label>Entladestelle – Name</label><input type="text" name="entlade_name" value="<?= pu_e($values['entlade_name']) ?>"></div>
        <div class="ag-field" style="margin-top:8px;"><label>Entladestelle – Adresse</label><textarea name="entlade_adresse"><?= pu_e($values['entlade_adresse']) ?></textarea></div>
        <div class="ag-grid-3" style="margin-top:8px;">
          <div class="ag-field"><label>Etage</label><input type="text" name="entlade_etage" value="<?= pu_e($values['entlade_etage']) ?>"></div>
          <div class="ag-field"><label>Laufweg</label><input type="text" name="entlade_laufweg" value="<?= pu_e($values['entlade_laufweg']) ?>"></div>
          <div class="ag-field"><label>Halteverbot</label><input type="text" name="entlade_halteverbot" value="<?= pu_e($values['entlade_halteverbot']) ?>"></div>
        </div>
      </div>
    </div>
    <div class="ag-grid" style="margin-top:12px;">
      <div class="ag-field"><label>Entfernung (km)</label><input type="text" name="entfernung_km" value="<?= pu_e($values['entfernung_km']) ?>"></div>
      <div class="ag-field"><label>Volumen (m³)</label><input type="text" name="volumen_m3" value="<?= pu_e($values['volumen_m3']) ?>"></div>
    </div>
  </div>

  <div class="card ag-section">
    <h2>Kontaktdaten des Kunden</h2>
    <div class="ag-grid-3">
      <div class="ag-field"><label>Name</label><input type="text" name="kunde_name" value="<?= pu_e($values['kunde_name']) ?>"></div>
      <div class="ag-field"><label>Telefon</label><input type="text" name="kunde_telefon" value="<?= pu_e($values['kunde_telefon']) ?>"></div>
      <div class="ag-field"><label>E-Mail</label><input type="text" name="kunde_email" value="<?= pu_e($values['kunde_email']) ?>"></div>
    </div>
  </div>

  <div class="card ag-section">
    <h2>Termine / Leistungen</h2>
    <div class="ag-grid">
      <div class="ag-field"><label>Beladen am</label><input type="text" name="termin_beladen" value="<?= pu_e($values['termin_beladen']) ?>" placeholder="z. B. 03.04.2026, 07:30"></div>
      <div class="ag-field"><label>Entladen am</label><input type="text" name="termin_entladen" value="<?= pu_e($values['termin_entladen']) ?>" placeholder="z. B. 04.04.2026"></div>
    </div>
    <div class="ag-grid" style="margin-top:10px;">
      <?php
      $opts = ['enthalten', 'nicht enthalten'];
      $sel = static function (string $val, array $opts): string {
          $out = '';
          foreach ($opts as $o) {
              $out .= '<option value="' . pu_e($o) . '"' . ($o === $val ? ' selected' : '') . '>' . pu_e($o) . '</option>';
          }
          return $out;
      };
      $fields = [
          'abbau_moebel' => 'Abbau Möbel', 'aufbau_moebel' => 'Aufbau Möbel',
          'abbau_kueche' => 'Abbau Küche', 'aufbau_kueche' => 'Aufbau Küche',
          'einpacken' => 'Einpacken', 'auspacken' => 'Auspacken',
      ];
      foreach ($fields as $name => $label): ?>
        <div class="ag-field"><label><?= pu_e($label) ?></label>
          <select name="<?= pu_e($name) ?>"><?= $sel((string) $values[$name], $opts) ?></select>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card ag-section">
    <h2>Packmittel</h2>
    <div class="ag-grid-3">
      <?php foreach ($values['packmittel'] as $name => $qty): ?>
        <div class="ag-field">
          <label><?= pu_e((string) $name) ?> (Menge / „enthalten")</label>
          <input type="text" name="packmittel[<?= pu_e((string) $name) ?>]" value="<?= pu_e((string) $qty) ?>">
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card ag-section">
    <h2>Leistungsvereinbarung</h2>
    <div class="ag-field">
      <label>Text</label>
      <textarea name="leistung_text" style="min-height:130px;"><?= pu_e($values['leistung_text']) ?></textarea>
    </div>
    <div class="ag-field" style="margin-top:10px;">
      <label>Nebenleistungen (eine Zeile pro Eintrag)</label>
      <textarea name="nebenleistungen" placeholder="z. B. Fachmännisches Verpacken der Möbel&#10;Aufstellen der Möbel"><?php
        if (!empty($values['nebenleistungen']) && is_array($values['nebenleistungen'])) {
            echo pu_e(implode("\n", $values['nebenleistungen']));
        }
      ?></textarea>
      <small class="muted">Die Nebenleistungen werden in der .docx als nummerierte Liste ausgegeben.</small>
    </div>
  </div>

  <div class="card ag-section">
    <h2>Preis</h2>
    <div class="ag-price">
      <div class="ag-field"><label>Nettosumme (€)</label><input type="text" name="netto" value="<?= pu_e($values['netto']) ?>"></div>
      <div class="ag-field"><label>MwSt-Satz (%)</label><input type="text" name="mwst_satz" value="<?= pu_e($values['mwst_satz']) ?>"></div>
      <div class="ag-field"><label>Summe</label><div class="ag-total"><?= pu_e(number_format($summe, 2, ',', '.')) ?> €</div></div>
    </div>
    <div class="ag-grid" style="margin-top:10px;">
      <div class="ag-field"><label>Beförderung (Text)</label><input type="text" name="befoerderung" value="<?= pu_e($values['befoerderung']) ?>"></div>
      <div class="ag-field"><label>Versicherung</label><input type="text" name="versicherung" value="<?= pu_e($values['versicherung']) ?>"></div>
    </div>
    <div class="ag-field" style="margin-top:10px;"><label>Zahlungsbedingungen</label><textarea name="zahlungsbedingungen"><?= pu_e($values['zahlungsbedingungen']) ?></textarea></div>
    <div class="ag-field" style="margin-top:10px;"><label>Zusatzhinweis / AGB-Verweis</label><input type="text" name="zusatz_hinweis" value="<?= pu_e($values['zusatz_hinweis']) ?>"></div>
  </div>

  <div class="card ag-section">
    <h2>Fußzeile / Bank</h2>
    <div class="ag-grid">
      <div class="ag-field"><label>Steuernummer</label><input type="text" name="steuernummer" value="<?= pu_e($values['steuernummer']) ?>"></div>
      <div class="ag-field"><label>Website</label><input type="text" name="firma_website" value="<?= pu_e($values['firma_website']) ?>"></div>
    </div>
    <div class="ag-grid-3" style="margin-top:10px;">
      <div class="ag-field"><label>Kontoinhaber</label><input type="text" name="bank_inhaber" value="<?= pu_e($values['bank_inhaber']) ?>"></div>
      <div class="ag-field"><label>Bank</label><input type="text" name="bank_name" value="<?= pu_e($values['bank_name']) ?>"></div>
      <div class="ag-field"><label>BIC</label><input type="text" name="bic" value="<?= pu_e($values['bic']) ?>"></div>
    </div>
    <div class="ag-field" style="margin-top:10px;"><label>IBAN</label><input type="text" name="iban" value="<?= pu_e($values['iban']) ?>"></div>
  </div>

  <div class="ag-actions">
    <button type="submit" name="action" value="download" class="btn btn-primary">Word (.docx) herunterladen</button>
    <button type="submit" name="action" value="save" class="btn btn-outline">Speichern</button>
  </div>
</form>

<?php include __DIR__ . '/layout_end.php'; ?>
