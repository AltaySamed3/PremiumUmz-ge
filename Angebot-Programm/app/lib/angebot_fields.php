<?php
/**
 * angebot_fields.php — Felddefinition, Vorbefüllung und Preisberechnung
 * für das Angebots-Formular (Admin).
 */

declare(strict_types=1);

/** Standard-Leistungstext (eigener Wortlaut, unabhängig von Fremd-AGB). */
function pu_angebot_default_leistung(array $r): string
{
    return "Der Transport, das Be- und Entladen des Umzugsgutes sowie das Abstellen in den "
        . "jeweiligen Räumen am Zielort sind im Angebot enthalten.\n"
        . "Die Möbel werden fachmännisch in Stretchfolie, Noppenfolie und Schutzdecken verpackt "
        . "und im Fahrzeug zusätzlich mit Decken und Gurten gesichert.\n"
        . "Alle verpackten Möbel werden am Zielort wieder ausgepackt; anfallender Verpackungsmüll "
        . "wird mitgenommen und entsorgt.";
}

/** Vorbefüllung aus der Anfrage (DB-Zeile) + gespeicherter JSON, falls vorhanden. */
function pu_angebot_defaults(array $r): array
{
    $saved = [];
    if (!empty($r['angebot_json'])) {
        $decoded = json_decode((string) $r['angebot_json'], true);
        if (is_array($decoded)) {
            $saved = $decoded;
        }
    }

    $ref = (string) ($r['ref'] ?? '');

    $defaults = [
        'angebot_nr'       => $saved['angebot_nr'] ?? '',
        'datum'            => $saved['datum'] ?? date('d.m.Y'),
        'gueltig_bis'      => $saved['gueltig_bis'] ?? '',
        'ref'              => $ref,
        'leistung'         => (string) ($r['leistung'] ?? ''),
        'firma'            => 'Premium Umzüge & Transporte',
        'firma_short'      => 'Premium Umzüge & Transporte',
        'firma_sub'        => 'Inhaber: Anil Metin · Wallstraße 1 · 32805 Horn-Bad Meinberg · Tel. 01511 8696630',
        'firma_website'    => $saved['firma_website'] ?? 'https://www.premium-umzuege-transporte.de',
        'steuernummer'     => $saved['steuernummer'] ?? '31352593473',
        'bank_inhaber'     => $saved['bank_inhaber'] ?? 'Hasibe Sahin',
        'bank_name'        => $saved['bank_name'] ?? 'Revolut Bank',
        'iban'             => $saved['iban'] ?? 'DE37 1001 0178 1800 6790 90',
        'bic'              => $saved['bic'] ?? 'REVODEB2XXX',
        'belade_name'      => $saved['belade_name'] ?? '',
        'belade_adresse'   => $saved['belade_adresse'] ?? (string) ($r['auszug'] ?? ''),
        'belade_etage'     => $saved['belade_etage'] ?? '',
        'belade_laufweg'   => $saved['belade_laufweg'] ?? '',
        'belade_halteverbot' => $saved['belade_halteverbot'] ?? '',
        'entlade_name'     => $saved['entlade_name'] ?? '',
        'entlade_adresse'  => $saved['entlade_adresse'] ?? (string) ($r['einzug'] ?? ''),
        'entlade_etage'    => $saved['entlade_etage'] ?? '',
        'entlade_laufweg'  => $saved['entlade_laufweg'] ?? '',
        'entlade_halteverbot' => $saved['entlade_halteverbot'] ?? '',
        'entfernung_km'    => $saved['entfernung_km'] ?? '',
        'volumen_m3'       => $saved['volumen_m3'] ?? '',
        'kunde_name'       => $saved['kunde_name'] ?? (string) ($r['name'] ?? ''),
        'kunde_telefon'    => $saved['kunde_telefon'] ?? (string) ($r['telefon'] ?? ''),
        'kunde_email'      => $saved['kunde_email'] ?? (string) ($r['email'] ?? ''),
        'termin_beladen'   => $saved['termin_beladen'] ?? '',
        'termin_entladen'  => $saved['termin_entladen'] ?? '',
        'abbau_moebel'     => $saved['abbau_moebel'] ?? 'nicht enthalten',
        'aufbau_moebel'    => $saved['aufbau_moebel'] ?? 'nicht enthalten',
        'abbau_kueche'     => $saved['abbau_kueche'] ?? 'nicht enthalten',
        'aufbau_kueche'    => $saved['aufbau_kueche'] ?? 'nicht enthalten',
        'einpacken'        => $saved['einpacken'] ?? 'nicht enthalten',
        'auspacken'        => $saved['auspacken'] ?? 'nicht enthalten',
        'packmittel'       => $saved['packmittel'] ?? [
            'Umzugskartons'   => '',
            'Polsterfolie'    => '',
            'Seidenpapier'    => '',
            'Kleiderboxen'    => '',
            'Klebeband'       => '',
            'Noppenfolie'     => '',
            'Schutzdecken'    => '',
            'Spanngurte'      => '',
            'Rollbretter'     => '',
            'Stretchfolie'    => '',
        ],
        'leistung_text'    => $saved['leistung_text'] ?? pu_angebot_default_leistung($r),
        'nebenleistungen'  => $saved['nebenleistungen'] ?? [],
        'netto'            => $saved['netto'] ?? '',
        'mwst_satz'        => $saved['mwst_satz'] ?? '19',
        'befoerderung'     => $saved['befoerderung'] ?? '',
        'versicherung'     => $saved['versicherung'] ?? 'Betriebshaftpflichtversicherung / Transportversicherung',
        'zahlungsbedingungen' => $saved['zahlungsbedingungen'] ?? 'Bar bei Entladung an den Fahrer oder per Überweisung nach Absprache.',
        'zusatz_hinweis'   => $saved['zusatz_hinweis'] ?? 'Es gelten unsere Allgemeinen Geschäftsbedingungen. Änderungen und Zusatzleistungen auf Anfrage.',
    ];

    return $defaults;
}

/**
 * Preisberechnung serverseitig: [netto, mwst, summe].
 * @return array{0:float,1:float,2:float}
 */
function pu_angebot_preise(string $nettoStr, string $mwstSatz): array
{
    $netto = (float) str_replace(',', '.', trim($nettoStr));
    if ($netto < 0) {
        $netto = 0.0;
    }
    $satz = (float) str_replace(',', '.', trim($mwstSatz));
    if ($satz < 0) {
        $satz = 0.0;
    }
    $mwst = round($netto * $satz / 100, 2);
    $summe = round($netto + $mwst, 2);
    return [$netto, $mwst, $summe];
}

/** Formularwerte aus $_POST einsammeln (für Speichern/Druck). */
function pu_angebot_from_post(array $post): array
{
    $str = static fn ($k, $def = ''): string => trim((string) ($post[$k] ?? $def));

    $pack = [];
    if (isset($post['packmittel']) && is_array($post['packmittel'])) {
        foreach ($post['packmittel'] as $k => $v) {
            $pack[(string) $k] = trim((string) $v);
        }
    }

    $neben = [];
    if (isset($post['nebenleistungen']) && is_array($post['nebenleistungen'])) {
        foreach ($post['nebenleistungen'] as $v) {
            $v = trim((string) $v);
            if ($v !== '') {
                $neben[] = $v;
            }
        }
    } elseif (isset($post['nebenleistungen']) && is_string($post['nebenleistungen'])) {
        foreach (preg_split('/\r\n|\r|\n/', $post['nebenleistungen']) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $neben[] = $line;
            }
        }
    }

    return [
        'angebot_nr'       => $str('angebot_nr'),
        'datum'            => $str('datum'),
        'gueltig_bis'      => $str('gueltig_bis'),
        'ref'              => $str('ref'),
        'leistung'         => $str('leistung'),
        'firma'            => $str('firma', 'Premium Umzüge & Transporte'),
        'firma_short'      => $str('firma_short', 'Premium Umzüge & Transporte'),
        'firma_sub'        => $str('firma_sub'),
        'firma_website'    => $str('firma_website'),
        'steuernummer'     => $str('steuernummer'),
        'bank_inhaber'     => $str('bank_inhaber'),
        'bank_name'        => $str('bank_name'),
        'iban'             => $str('iban'),
        'bic'              => $str('bic'),
        'belade_name'      => $str('belade_name'),
        'belade_adresse'   => $str('belade_adresse'),
        'belade_etage'     => $str('belade_etage'),
        'belade_laufweg'   => $str('belade_laufweg'),
        'belade_halteverbot' => $str('belade_halteverbot'),
        'entlade_name'     => $str('entlade_name'),
        'entlade_adresse'  => $str('entlade_adresse'),
        'entlade_etage'    => $str('entlade_etage'),
        'entlade_laufweg'  => $str('entlade_laufweg'),
        'entlade_halteverbot' => $str('entlade_halteverbot'),
        'entfernung_km'    => $str('entfernung_km'),
        'volumen_m3'       => $str('volumen_m3'),
        'kunde_name'       => $str('kunde_name'),
        'kunde_telefon'    => $str('kunde_telefon'),
        'kunde_email'      => $str('kunde_email'),
        'termin_beladen'   => $str('termin_beladen'),
        'termin_entladen'  => $str('termin_entladen'),
        'abbau_moebel'     => $str('abbau_moebel', 'nicht enthalten'),
        'aufbau_moebel'    => $str('aufbau_moebel', 'nicht enthalten'),
        'abbau_kueche'     => $str('abbau_kueche', 'nicht enthalten'),
        'aufbau_kueche'    => $str('aufbau_kueche', 'nicht enthalten'),
        'einpacken'        => $str('einpacken', 'nicht enthalten'),
        'auspacken'        => $str('auspacken', 'nicht enthalten'),
        'packmittel'       => $pack,
        'leistung_text'    => $str('leistung_text'),
        'nebenleistungen'  => $neben,
        'netto'            => $str('netto'),
        'mwst_satz'        => $str('mwst_satz', '19'),
        'befoerderung'     => $str('befoerderung'),
        'versicherung'     => $str('versicherung'),
        'zahlungsbedingungen' => $str('zahlungsbedingungen'),
        'zusatz_hinweis'   => $str('zusatz_hinweis'),
    ];
}
