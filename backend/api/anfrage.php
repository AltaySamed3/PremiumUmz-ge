<?php
/**
 * backend/api/anfrage.php
 * Nimmt POST-Daten vom Anfrageformular entgegen, validiert, speichert in SQLite
 * und versendet eine E-Mail. Antwortet ausschließlich mit JSON.
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/validate.php';
require_once __DIR__ . '/../lib/mail.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function pu_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    pu_json(['ok' => false, 'error' => 'Nur POST erlaubt.'], 405);
}

if (($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) {
    pu_json(['ok' => false, 'error' => 'Anfrage zu groß.'], 413);
}

$ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''));

$result = pu_validate_anfrage($_POST);
$data   = $result['data'];
$errors = $result['errors'];

if (isset($errors['_spam'])) {
    // Bots bekommen eine scheinbar erfolgreiche Antwort, aber nichts wird gespeichert.
    pu_json(['ok' => true, 'ref' => '—', 'spam' => true]);
}

if ($errors) {
    pu_json([
        'ok'     => false,
        'error'  => 'Bitte prüfen Sie Ihre Angaben.',
        'fields' => $errors,
    ], 422);
}

$cfg = pu_config();
$pdo = pu_db();

// Rate-Limit pro IP
$window = (int) ($cfg['rate_limit_window'] ?? 3600);
$max    = (int) ($cfg['rate_limit_max'] ?? 5);
$since  = time() - $window;

$pdo->prepare('DELETE FROM rate_limits WHERE ts < :since')->execute([':since' => $since]);
$stmt = $pdo->prepare('SELECT COUNT(*) FROM rate_limits WHERE ip_hash = :ip');
$stmt->execute([':ip' => $ipHash]);
if ((int) $stmt->fetchColumn() >= $max) {
    pu_json(['ok' => false, 'error' => 'Zu viele Anfragen in kurzer Zeit. Bitte rufen Sie uns direkt an oder versuchen Sie es später erneut.'], 429);
}

try {
    $pdo->beginTransaction();

    $insert = $pdo->prepare(
        'INSERT INTO anfragen
            (ref, angelegt_am, status, auszug, einzug, flaeche, leistung, termin, name, telefon, email, nachricht, ip_hash, mail_status, mail_status_customer, user_agent)
         VALUES
            (:ref, :angelegt_am, :status, :auszug, :einzug, :flaeche, :leistung, :termin, :name, :telefon, :email, :nachricht, :ip_hash, :mail_status, :mail_status_customer, :user_agent)'
    );

    // Platzhalter-Ref bis die ID bekannt ist
    $insert->execute([
        ':ref'         => 'TMP-' . bin2hex(random_bytes(8)),
        ':angelegt_am' => date('Y-m-d H:i:s'),
        ':status'      => 'neu',
        ':auszug'      => $data['auszug'],
        ':einzug'      => $data['einzug'],
        ':flaeche'     => $data['flaeche'],
        ':leistung'    => $data['leistung'],
        ':termin'      => $data['termin'],
        ':name'        => $data['name'],
        ':telefon'     => $data['telefon'],
        ':email'       => $data['email'],
        ':nachricht'   => $data['nachricht'],
        ':ip_hash'     => $ipHash,
        ':mail_status' => 'pending',
        ':mail_status_customer' => 'pending',
        ':user_agent'  => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ]);

    $id  = (int) $pdo->lastInsertId();
    $ref = 'PUT-' . date('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    $angebotToken = bin2hex(random_bytes(24));

    $pdo->prepare('UPDATE anfragen SET ref = :ref, angebot_token = :tok WHERE id = :id')
        ->execute([':ref' => $ref, ':tok' => $angebotToken, ':id' => $id]);

    $pdo->prepare('INSERT INTO rate_limits (ip_hash, ts) VALUES (:ip, :ts)')
        ->execute([':ip' => $ipHash, ':ts' => time()]);

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Anfrage-Speicherfehler: ' . $ex->getMessage());
    pu_json(['ok' => false, 'error' => 'Die Anfrage konnte nicht gespeichert werden. Bitte rufen Sie uns direkt an.'], 500);
}

$mailOk = pu_send_anfrage_mail($data, $ref, $ipHash, $id, $angebotToken);
$pdo->prepare('UPDATE anfragen SET mail_status = :s WHERE id = :id')
    ->execute([':s' => $mailOk ? 'sent' : 'failed', ':id' => $id]);

// Bestätigung an den Kunden (darf den Erfolg der Anfrage nicht kippen)
try {
    $customerOk = pu_send_bestaetigung($data, $ref);
} catch (Throwable $ex) {
    error_log('Kundenbestätigung fehlgeschlagen: ' . $ex->getMessage());
    $customerOk = false;
}
$pdo->prepare('UPDATE anfragen SET mail_status_customer = :s WHERE id = :id')
    ->execute([':s' => $customerOk ? 'sent' : 'failed', ':id' => $id]);

$summary = [
    ['Strecke:', $data['auszug'] . ' → ' . $data['einzug']],
    ['Leistung:', $data['leistung']],
    ['Wohnfläche:', $data['flaeche'] !== '' ? $data['flaeche'] : 'Nicht angegeben'],
    ['Wunschtermin:', $data['termin'] !== '' ? $data['termin'] : 'Flexibel / nach Absprache'],
    ['Kontakt:', $data['name'] . ' · ' . $data['telefon'] . ' · ' . $data['email']],
];
if ($data['nachricht'] !== '') {
    $summary[] = ['Hinweis:', $data['nachricht']];
}

pu_json([
    'ok'      => true,
    'ref'     => $ref,
    'summary' => $summary,
]);
