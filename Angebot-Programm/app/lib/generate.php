<?php
/**
 * Angebot-Programm/app/lib/generate.php
 *
 * Erzeugt das Word-Angebot (.docx) aus den Formulardaten, exakt mit derselben
 * Logik wie die Website (kopiertes angebot_docx.php).
 *
 * Aufruf: per POST (application/x-www-form-urlencoded oder JSON) vom lokalen
 * Server/Python. Antwort: JSON { ok, docxPath, pdfPath|null, message }.
 *
 * Die PDF-Konvertierung passiert in start.py (Word/LibreOffice), nicht hier.
 */

declare(strict_types=1);

require_once __DIR__ . '/angebot_fields.php';
require_once __DIR__ . '/angebot_docx.php';

header('Content-Type: application/json; charset=utf-8');
// (CLI-Aufruf durch start.py: header ist harmlos, stdout bleibt JSON)

function out(array $payload, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    out(['ok' => false, 'message' => 'Nur POST erlaubt.'], 405);
}

$raw = $_POST;
if (!$raw) {
    $body = file_get_contents('php://input');
    // CLI-Aufruf (Python): JSON kommt über stdin → php://input ist leer.
    if (($body === '' || $body === false) && PHP_SAPI === 'cli' && defined('STDIN')) {
        $body = stream_get_contents(STDIN);
    }
    $decoded = json_decode((string) $body, true);
    if (is_array($decoded)) {
        $raw = $decoded;
    }
}

if (!$raw) {
    out(['ok' => false, 'message' => 'Keine Formulardaten empfangen.'], 400);
}

// Formulardaten → Werte (gleiche Funktion wie auf der Website)
$values = pu_angebot_from_post($raw);

// Fehlende Felder mit den Formular-Defaults auffüllen (Steuernummer, Bank, etc.)
$empty = ['ref' => '', 'leistung' => '', 'auszug' => '', 'einzug' => '', 'name' => '',
    'telefon' => '', 'email' => '', 'termin' => '', 'flaeche' => '', 'angebot_json' => ''];
$defaults = pu_angebot_defaults($empty);

// Stammdaten-Felder: wenn leer/fehlend → Default übernehmen
$useDefaultIfEmpty = [
    'steuernummer', 'bank_inhaber', 'bank_name', 'iban', 'bic', 'firma_website',
    'firma', 'firma_short', 'firma_sub', 'mwst_satz',
    'versicherung', 'zahlungsbedingungen', 'zusatz_hinweis', 'leistung_text',
];
foreach ($defaults as $k => $v) {
    if ($k === 'packmittel') {
        // leere Packmittel-Map mit Default-Schlüsseln füllen
        if (!is_array($values['packmittel'] ?? null) || !$values['packmittel']) {
            $values['packmittel'] = $v;
        }
        continue;
    }
    $missing = !array_key_exists($k, $values) || $values[$k] === null;
    $isEmpty = isset($values[$k]) && is_string($values[$k]) && trim($values[$k]) === '';
    if ($missing || ($isEmpty && in_array($k, $useDefaultIfEmpty, true))) {
        $values[$k] = $v;
    }
}

// Datum, falls leer
if (trim((string) $values['datum']) === '') {
    $values['datum'] = date('d.m.Y');
}

try {
    $docx = pu_angebot_docx($values);
} catch (Throwable $e) {
    out(['ok' => false, 'message' => 'Fehler beim Erzeugen der Word-Datei: ' . $e->getMessage()], 500);
}

$ausgabeDir = dirname(__DIR__, 2) . '/ausgabe';
if (!is_dir($ausgabeDir)) {
    @mkdir($ausgabeDir, 0775, true);
}

// Dateiname
$nr = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $values['angebot_nr']);
$stamp = date('Ymd_His');
$base = 'Angebot_' . ($nr !== '' ? $nr . '_' : '') . $stamp;
$docxFile = $ausgabeDir . '/' . $base . '.docx';

if (@file_put_contents($docxFile, $docx) === false) {
    out(['ok' => false, 'message' => 'Konnte die Datei nicht in „ausgabe/“ schreiben.'], 500);
}

out([
    'ok'        => true,
    'docxPath'  => $docxFile,
    'docxBase'  => $base,
    'docxName'  => $base . '.docx',
    'values'    => [
        'angebot_nr' => $values['angebot_nr'],
        'datum'      => $values['datum'],
        'kunde_name' => $values['kunde_name'],
    ],
]);
