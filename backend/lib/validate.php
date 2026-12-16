<?php
/**
 * validate.php — gemeinsame Validierung der Anfrage-Felder (Server-Seite).
 */

declare(strict_types=1);

/**
 * Validiert die Eingaben aus $_POST.
 * @return array{data: array<string,string>, errors: array<string,string>}
 */
function pu_validate_anfrage(array $input): array
{
    $services = [
        'Privatumzug & Rundum-Service',
        'Möbel- & Küchenmontage',
        'Transporte & Beiladungen',
        'Firmen- & Auslandsumzug',
    ];

    $clean = static fn ($v): string => trim((string) ($v ?? ''));

    $data = [
        'auszug'    => mb_substr($clean($input['auszug_ort'] ?? ''), 0, 160),
        'einzug'    => mb_substr($clean($input['einzug_ort'] ?? ''), 0, 160),
        'flaeche'   => mb_substr($clean($input['wohnflaeche'] ?? ''), 0, 40),
        'leistung'  => $clean($input['leistung'] ?? ''),
        'termin'    => mb_substr($clean($input['wunschtermin'] ?? ''), 0, 20),
        'name'      => mb_substr($clean($input['name'] ?? ''), 0, 120),
        'telefon'   => mb_substr($clean($input['telefon'] ?? ''), 0, 40),
        'email'     => mb_substr($clean($input['email'] ?? ''), 0, 190),
        'nachricht' => mb_substr($clean($input['nachricht'] ?? ''), 0, 4000),
    ];

    $errors = [];

    if (mb_strlen($data['auszug']) < 2) {
        $errors['auszug_ort'] = 'Bitte geben Sie den Auszugsort an.';
    }
    if (mb_strlen($data['einzug']) < 2) {
        $errors['einzug_ort'] = 'Bitte geben Sie den Einzugsort an.';
    }
    if (mb_strlen($data['name']) < 2) {
        $errors['name'] = 'Bitte geben Sie Ihren Namen an.';
    }
    if (mb_strlen($data['telefon']) < 5) {
        $errors['telefon'] = 'Bitte geben Sie eine gültige Telefonnummer an.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Bitte geben Sie eine gültige E-Mail-Adresse an.';
    }
    if (!in_array($data['leistung'], $services, true)) {
        $errors['leistung'] = 'Bitte wählen Sie eine gültige Leistungsart.';
    }
    if (($input['einwilligung'] ?? '') !== '1') {
        $errors['einwilligung'] = 'Bitte stimmen Sie der Datenschutzerklärung zu.';
    }
    if (($input['company_hp'] ?? '') !== '') {
        $errors['_spam'] = 'Spam erkannt.';
    }

    // Zeit-Heuristik: < 2 Sekunden ausgefüllt = Bot-verdächtig
    $elapsed = (int) ($input['elapsed_ms'] ?? 0);
    if ($elapsed > 0 && $elapsed < 1500) {
        $errors['_spam'] = 'Spam erkannt.';
    }

    return ['data' => $data, 'errors' => $errors];
}
