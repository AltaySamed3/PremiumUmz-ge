<?php
/**
 * Angebot-Programm/app/lib/form_defaults.php
 * Liefert die Vorbefüllung (gleiche Werte wie das Admin-Formular der Website)
 * für die lokale Formularseite (index.html liest form_defaults.php?format=json).
 *
 * Diese Datei nutzt die kopierten angebot_fields.php + angebot_docx.php –
 * gleiche Logik wie auf der Website.
 */

declare(strict_types=1);

require_once __DIR__ . '/angebot_fields.php';
require_once __DIR__ . '/angebot_docx.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
}

$emptyRow = [
    'id'        => 0,
    'ref'       => '',
    'leistung'  => '',
    'auszug'    => '',
    'einzug'    => '',
    'name'      => '',
    'telefon'   => '',
    'email'     => '',
    'termin'    => '',
    'flaeche'   => '',
    'angebot_json' => '',
];

$values = pu_angebot_defaults($emptyRow);
$values['angebot_nr'] = '';
$values['datum'] = date('d.m.Y');
$values['ref'] = '';

echo json_encode($values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
