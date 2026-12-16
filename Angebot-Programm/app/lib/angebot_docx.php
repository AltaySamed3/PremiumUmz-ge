<?php
/**
 * angebot_docx.php — erzeugt ein Word-Dokument (.docx) für ein Angebot.
 *
 * .docx ist ein ZIP mit XML. Wir schreiben das ZIP selbst (STORE + optional
 * deflate) – ohne ZipArchive/Composer-Abhängigkeit, reines PHP.
 *
 * Layout im Aufbau der Vorlage (Strecke, Termine, Packmittel, Leistung,
 * Nebenleistungen, Preisblock, Versicherung, Zahlungsbedingungen, Unterschrift),
 * aber im eigenen Premium-Design (Hauslogo, Serif-Titel, Akzentfarbe).
 */

declare(strict_types=1);

/* --------------------------------------------------------------------------
 * Minimaler ZIP-Writer
 * ------------------------------------------------------------------------ */

/**
 * Baut ein ZIP-Archiv (STORE, unkomprimiert = maximal kompatibel) aus
 * Name => Binärinhalt.
 */
function pu_zip_build(array $files): string
{
    $local = '';
    $central = '';
    $offset = 0;
    $count = 0;

    foreach ($files as $name => $data) {
        $name = (string) $name;
        $data = (string) $data;
        $size = strlen($data);
        $crc  = crc32($data);

        // Local file header
        $localHeader = "\x50\x4b\x03\x04"
            . pack('v', 20)            // version needed
            . pack('v', 0x0000)        // general purpose flags (UTF-8 off; ASCII-Namen)
            . pack('v', 0)             // compression method: 0 = stored
            . pack('v', 0)             // mod time
            . pack('v', 0)             // mod date
            . pack('V', $crc)
            . pack('V', $size)         // compressed size
            . pack('V', $size)         // uncompressed size
            . pack('v', strlen($name))
            . pack('v', 0)             // extra len
            . $name;

        $local .= $localHeader . $data;

        // Central directory header
        $centralHeader = "\x50\x4b\x01\x02"
            . pack('v', 20)            // version made by
            . pack('v', 20)            // version needed
            . pack('v', 0x0000)        // flags
            . pack('v', 0)             // method stored
            . pack('v', 0)             // mod time
            . pack('v', 0)             // mod date
            . pack('V', $crc)
            . pack('V', $size)
            . pack('V', $size)
            . pack('v', strlen($name))
            . pack('v', 0)             // extra
            . pack('v', 0)             // comment
            . pack('v', 0)             // disk number
            . pack('v', 0)             // internal attrs
            . pack('V', 0)             // external attrs
            . pack('V', $offset)       // relative offset of local header
            . $name;

        $central .= $centralHeader;
        $offset += strlen($localHeader) + $size;
        $count++;
    }

    // End of central directory
    $eocd = "\x50\x4b\x05\x06"
        . pack('v', 0)                 // disk number
        . pack('v', 0)                 // disk with central dir
        . pack('v', $count)            // entries on this disk
        . pack('v', $count)            // total entries
        . pack('V', strlen($central))  // size of central dir
        . pack('V', $offset)           // offset of central dir
        . pack('v', 0);                // comment length

    return $local . $central . $eocd;
}

/* --------------------------------------------------------------------------
 * WordprocessingML-Helfer
 * ------------------------------------------------------------------------ */

function pu_docx_x(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
}

/** Seitenumbruch in einem leeren Absatz. */
function pu_docx_page_break(): string
{
    return '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
}

/**
 * Text der Umzugsvertrag-Seite (fest, aus der Vorlage).
 * $volumen wird in die Lücke „Im Transportvolumen von ___ Kubikmetern" gesetzt.
 */
function pu_docx_vertragstext(array $d): string
{
    $volumen = trim((string) ($d['volumen_m3'] ?? ''));
    if ($volumen === '') {
        $volumen = '__________';
    }

    return "Der Transport, das Be- und Entladen Ihres Umzugsgutes sowie das Abstellen in den jeweiligen "
        . "Zimmern Ihrer neuen Wohnung oder Ihres Objekts ist in unserem Angebot inbegriffen. "
        . "Wir positionieren alle Möbel in Ihrem neuen Zuhause nach Ihren Wünschen.\n\n"
        . "Bitte teilen Sie den Mitarbeitern beim Abladen Ihre Vorstellungen mit. Die Umzugskartons werden "
        . "ebenfalls gemäß Ihren Anweisungen in der neuen Wohnung platziert. Informieren Sie bitte auch das "
        . "Team beim Entladen über Ihre Präferenzen.\n\n"
        . "Im Transportvolumen von " . $volumen . " Kubikmetern sind alle besprochenen Möbelstücke enthalten, "
        . "die transportiert werden.\n\n"
        . "Da Ihr Umzugsgut in Kubikmetern berechnet wurde, erfolgt keine detaillierte Auflistung der "
        . "einzelnen Artikel. Alle Möbel, die demontiert und montiert werden müssen, sind jedoch einzeln "
        . "beschrieben.\n\n"
        . "Das fachmännische Verpacken Ihrer Möbelstücke in Stretchfolie, Noppenfolie und Decken ist Teil "
        . "unseres Serviceangebots. Nach dem Transport werden alle Verpackungsmaterialien wieder entfernt "
        . "und fachgerecht entsorgt.\n\n"
        . "Zusätzlich sichern wir sämtliche Möbelstücke im LKW nochmals mit Decken und Gurten, um Schäden "
        . "während des Transports vorzubeugen.\n\n"
        . "§451e HGB\n"
        . "Unsere Transporte sind nach gesetzlicher Haftung bis 620,00 EUR pro Kubikmeter Laderaum "
        . "versichert, was für die Erfüllung des Vertrages notwendig ist.\n\n"
        . "Darüber hinaus bieten wir eine umfassende Transportversicherung, die sicherstellt, dass Ihr "
        . "Umzugsgut auf dem gesamten Transportweg bestmöglich abgesichert ist. Diese Zusatzversicherung "
        . "deckt mögliche Schäden ab, die über die gesetzliche Haftung hinausgehen, und bietet Ihnen so ein "
        . "Höchstmaß an Sicherheit.\n\n"
        . "Für Rückfragen stehen wir Ihnen jederzeit zur Verfügung. Wir bedanken uns herzlich für Ihr "
        . "Vertrauen.\n\n"
        . "Mit Ihrer Unterschrift bestätigen Sie, dass Sie mit den Bedingungen einverstanden sind.";
}

/**
 * AGBs (fest, aus der Vorlage): Liste [titel, text].
 *
 * @return array<int, array{0:string,1:string}>
 */
function pu_docx_agb_text(): array
{
    return [
        ['Beauftragten eines weiteren Frachtführers', 'Der Möbelspezialist kann einen weiteren Frachtführer zur Durchführung des Umzuges heranziehen.'],
        ['Zusätzliche Leistungen', 'Der Möbelspezialist führt unter Wahrung des Interesses des Absenders seine Verpflichtungen mit der verkehrsüblichen Sorgfalt eines ordentlichen Möbelspezialisten gegen Bezahlung des vereinbarten Entgelts aus. Zusätzlich zu bezahlen sind besondere, bei Vertragsabschluss nicht vorhersehbare Leistungen und Aufwendungen. Gleiches gilt, wenn der Leistungsumfang durch den Auftraggeber nach Vertragsabschluss erweitert wird. Der Preis für das Einrichten einer Halteverbotszone wird zusätzlich dem Angebotspreis berechnet. Der Auftraggeber muss darauf hinweisen, dass eine Halteverbotszone eingerichtet werden muss, andernfalls kann unter Umständen nicht ausgeladen werden.'],
        ['Trinkgelder', 'Trinkgelder sind mit der Rechnung des Möbelspezialisten nicht verrechenbar.'],
        ['Erstattung der Umzugskosten', 'Soweit der Auftraggeber gegenüber einer Dienststelle oder einem Arbeitgeber einen Anspruch auf Umzugskostenerstattung hat, weist der diese Stelle an, die vereinbarte und fällige Umzugskostenvergütung abzüglich geleisteter Anzahlungen direkt an den Möbelspezialisten auszuzahlen.'],
        ['Sicherung besonders transportempfindlicher Güter', 'Der Auftraggeber ist verpflichtet, bewegliche oder elektronische Teile an hochempfindlichen Geräten, wie z. B. Waschmaschinen, Plattenspieler, Fernseh- Radio- und HiFi-Geräten, EDV-Anlagen fachgerecht für den Transport sichern zu lassen. Zur Überprüfung der fachgerechten Transportsicherung ist der Möbelspezialist nicht verpflichtet.'],
        ['Haftung', 'Die Transportversicherung ist im Preis der Transportleistung komplett mit inbegriffen. Für eventuelle Schäden, die während des Umzugs entstehen, greift die Versicherung der PremiumUmzüge. Schadensmeldungen werden nur anerkannt, wenn sie schriftlich innerhalb von einer Woche nach Umzugstermin mit entsprechenden Rechnungskopien des beschädigten Umzugsgutes eingereicht werden.'],
        ['Elektro- und Installationsarbeiten', 'Die Mitarbeiter des Möbelspezialisten sind, sofern nicht anders vereinbart ist, nicht zur Vornahme von Elektro-, Gas-, Dübel- und sonstigen Installationsarbeiten berechtigt.'],
        ['Versicherung', 'In allen unseren Angeboten ist selbstverständlich die Versicherung mit inbegriffen.'],
        ['Missverständnisse', 'Die Gefahr des Missverständnisses anderer als schriftlicher Auftragsbestätigungen, Weisungen und Mitteilungen des Absenders und solche an andere zu Ihrer Annahme nicht bevollmächtigte Personen des Möbelspezialisten hat der letztere nicht zu vertreten.'],
        ['Nachprüfung durch den Absender', 'Bei Abholung des Umzugsgutes ist der Auftraggeber verpflichtet, nachzuprüfen, dass kein Gegenstand oder keine Einrichtung irrtümlich mitgenommen oder stehengelassen wird.'],
        ['Fälligkeit des vereinbarten Entgelts', 'Der Betrag ist bei Transporten innerhalb Deutschlands nach dem Verladen fällig und in bar oder in Form gleichwertiger Zahlungsmittel zu bezahlen. Bei Auslandstransporten gelten dieselben Regelungen wie bei Inlandstransporten. Baraustagen in ausländischer Währung sind nach dem abgerechneten Wechselkurs zu entrichten. Kommt der Auftraggeber seiner Zahlungspflicht nicht nach, ist der Möbelspezialist berechtigt, das Umzugsgut anzuhalten oder nach Beginn der Beförderung auf Kosten des Auftraggebers einzulagern, gemäß § 419 HGB. Der Auftraggeber versichert durch seine Unterschrift, dass er zahlungsfähig und zahlungswillig ist.'],
        ['Kündigung oder Rücktritt vom Vertrag', 'Bei Kündigung oder Rücktritt vom Vertrag gelten die einschlägigen Bestimmungen der § 415 HGB, 346 ff BGB.'],
        ['Lagervertrag', 'Im Falle der Lagerung wird vereinbart, dass bei Nichtzahlung der Lagermiete für zwei Monate die eingelagerten Güter durch den Spediteur verkauft werden. Ansonsten gelten die Allgemeinen Lagerbedingungen des Deutschen Möbeltransport (ALB). Diese werden auf Verlangen des Auftraggebers zur Verfügung gestellt.'],
        ['Gerichtsstand', 'Für Rechtsstreitigkeiten mit Vollkaufleuten auf Grund dieses Vertrages und über Ansprüche aus anderen Rechtsgründen, die mit dem Transportauftrag zusammenhängen, ist das Gericht, in dessen Bezirk die sich vom Absender beauftragte Niederlassung des Möbelspezialisten befindet, ausschließlich zuständig. Für Rechtsstreitigkeiten mit anderen als Vollkaufleuten gilt die ausschließliche Zuständigkeit nur für den Fall, dass der Absender nach Vertragsabschluss seinen Wohnsitz oder gewöhnlichen Aufenthaltsort in das Ausland verlegt hat oder sein Wohnsitz oder persönlicher Aufenthalt zum Zeitpunkt der Klageerhebung nicht bekannt ist.'],
        ['Vereinbarung', 'Es gilt deutsches Recht'],
        ['Abtrageweg und Kubikmeter', 'Sollte der Abtrageweg mehr als 15 Meter betragen (vom LKW bis zur Haustür) oder die Anzahl der Kubikmeter höher sein als im Vertrag vereinbart, ist vom Auftraggeber darauf hinzuweisen und dies muss im Vertrag festgehalten werden. Sollte am Tag des Umzuges festgestellt werden, dass die Vertragsbedingungen missachtet wurden, wird der Auftrag nur gegen einen Aufpreis und/oder durch heranziehen von mehr Personal durchgeführt und wir sind nach dem HGB Schadensanspruchs berechtigt.'],
    ];
}

function pu_docx_para(string $text, array $opts = []): string
{
    $bold   = !empty($opts['bold']);
    $size   = isset($opts['size']) ? (int) $opts['size'] : 22; // half-points (22 = 11pt)
    $color  = isset($opts['color']) ? (string) $opts['color'] : '1F2933';
    $italic = !empty($opts['italic']);
    $align  = isset($opts['align']) ? (string) $opts['align'] : '';
    $spaceAfter = isset($opts['after']) ? (int) $opts['after'] : 60;

    $pPr = '<w:pPr>';
    if ($align !== '') {
        $pPr .= '<w:jc w:val="' . $align . '"/>';
    }
    $pPr .= '<w:spacing w:before="0" w:after="' . $spaceAfter . '"/>';
    $pPr .= '</w:pPr>';

    $rPr = '<w:rPr>'
        . '<w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>'
        . '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/>'
        . '<w:color w:val="' . $color . '"/>'
        . ($bold ? '<w:b/>' : '')
        . ($italic ? '<w:i/>' : '')
        . '</w:rPr>';

    $lines = preg_split('/\r\n|\r|\n/', $text);
    $runs = '';
    foreach ($lines as $i => $line) {
        $br = $i > 0 ? '<w:br/>' : '';
        $runs .= '<w:r>' . $rPr . $br . '<w:t xml:space="preserve">' . pu_docx_x($line) . '</w:t></w:r>';
    }

    return '<w:p>' . $pPr . $runs . '</w:p>';
}

/**
 * Tabelle aus Zeilen. Jede Zeile ist ein Array von Zellen; Zelle =
 * string ODER array{text:string,bold?:bool,width?:int(pct),color?:string,size?:int}.
 */
function pu_docx_table(array $rows, array $opts = []): string
{
    $border = isset($opts['border']) ? (bool) $opts['border'] : true;
    $bVal = $border ? 'single' : 'nil';

    $xml = '<w:tbl>';
    $xml .= '<w:tblPr>'
        . '<w:tblW w:w="0" w:type="auto"/>'
        . '<w:tblBorders>'
        . '<w:top w:val="' . ($border ? 'single' : 'nil') . '" w:sz="4" w:space="0" w:color="E2E0D8"/>'
        . '<w:left w:val="nil"/>'
        . '<w:bottom w:val="' . ($border ? 'single' : 'nil') . '" w:sz="4" w:space="0" w:color="E2E0D8"/>'
        . '<w:right w:val="nil"/>'
        . '<w:insideH w:val="' . ($border ? 'single' : 'nil') . '" w:sz="4" w:space="0" w:color="E2E0D8"/>'
        . '<w:insideV w:val="nil"/>'
        . '</w:tblBorders>'
        . '<w:tblCellMar><w:top w:w="60" w:type="dxa"/><w:bottom w:w="60" w:type="dxa"/>'
        . '<w:left w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tblCellMar>'
        . '</w:tblPr>';

    foreach ($rows as $row) {
        $xml .= '<w:tr>';
        foreach ($row as $cell) {
            if (is_string($cell)) {
                $cell = ['text' => $cell];
            }
            $text  = (string) ($cell['text'] ?? '');
            $bold  = !empty($cell['bold']);
            $color = (string) ($cell['color'] ?? '1F2933');
            $size  = isset($cell['size']) ? (int) $cell['size'] : 20;
            $width = isset($cell['width']) ? (int) $cell['width'] : 0;

            $tcPr = $width > 0
                ? '<w:tcPr><w:tcW w:w="' . $width . '" w:type="pct"/></w:tcPr>'
                : '<w:tcPr><w:tcW w:w="0" w:type="auto"/></w:tcPr>';

            $xml .= '<w:tc>' . $tcPr
                . pu_docx_para($text, ['bold' => $bold, 'color' => $color, 'size' => $size, 'after' => 0])
                . '</w:tc>';
        }
        $xml .= '</w:tr>';
    }
    $xml .= '</w:tbl>';
    return $xml;
}

function pu_docx_image_para(string $rid, int $wPx, int $hPx, int $id = 1): string
{
    $cx = $wPx * 9525;
    $cy = $hPx * 9525;
    return '<w:p><w:r><w:drawing>'
        . '<wp:inline distT="0" distB="0" distL="0" distR="0" '
        . 'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing">'
        . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
        . '<wp:effectExtent l="0" t="0" r="0" b="0"/>'
        . '<wp:docPr id="' . $id . '" name="Logo' . $id . '"/>'
        . '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
        . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
        . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:nvPicPr><pic:cNvPr id="' . $id . '" name="logo' . $id . '.png"/><pic:cNvPicPr/></pic:nvPicPr>'
        . '<pic:blipFill><a:blip r:embed="' . pu_docx_x($rid) . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
        . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm>'
        . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
        . '</pic:pic>'
        . '</a:graphicData></a:graphic>'
        . '</wp:inline></w:drawing></w:r></w:p>';
}

/* --------------------------------------------------------------------------
 * Dokument bauen
 * ------------------------------------------------------------------------ */

/**
 * @param array $d Angebotsdaten (siehe angebot.php)
 * @return array{content: string, logoPath: string}
 */
function pu_angebot_docx_document(array $d): string
{
    $body = '';

    // Logo
    $logoPath = dirname(__DIR__, 2) . '/assets/img/logo.png';
    if (is_file($logoPath)) {
        // 200px breit, Verhältnis ~3:1 → ~67px hoch (wie im Mail-Header)
        $body .= pu_docx_image_para('rIdLogo', 200, 67, 1);
    }

    $body .= pu_docx_para($d['firma'] ?? 'Premium Umzüge & Transporte', ['bold' => true, 'size' => 32, 'color' => '1E2227', 'after' => 20]);
    $body .= pu_docx_para($d['firma_sub'] ?? '', ['size' => 18, 'color' => '6C737B', 'after' => 120]);

    $kopfZeile = [];
    if ($d['angebot_nr'] !== '') {
        $kopfZeile[] = ['text' => 'Angebot Nr.: ' . $d['angebot_nr'], 'bold' => true, 'size' => 22];
    }
    $kopfZeile[] = ['text' => 'Datum: ' . $d['datum'], 'size' => 22];
    if (count($kopfZeile) === 1) {
        $kopfZeile[] = ['text' => '', 'size' => 22];
    }
    $body .= pu_docx_table([
        $kopfZeile,
        [
            ['text' => 'Vorgangsnummer: ' . $d['ref'], 'size' => 20, 'color' => '6C737B'],
            ['text' => 'Gültig bis: ' . ($d['gueltig_bis'] !== '' ? $d['gueltig_bis'] : '—'), 'size' => 20, 'color' => '6C737B'],
        ],
    ], ['border' => false]);

    $body .= pu_docx_para('', ['size' => 8, 'after' => 60]);

    // Leistung
    $body .= pu_docx_para('Leistung: ' . $d['leistung'], ['bold' => true, 'size' => 24, 'after' => 80]);

    // Strecke
    $body .= pu_docx_para('Strecke', ['bold' => true, 'size' => 24, 'color' => '1652D8', 'after' => 60]);
    $body .= pu_docx_table([
        [
            ['text' => "Beladestelle:", 'bold' => true, 'width' => 48],
            ['text' => "Entladestelle:", 'bold' => true, 'width' => 48],
        ],
        [
            ['text' => $d['belade_name'] . "\n" . $d['belade_adresse'], 'width' => 48],
            ['text' => $d['entlade_name'] . "\n" . $d['entlade_adresse'], 'width' => 48],
        ],
        [
            ['text' => 'Etage: ' . $d['belade_etage'] . "\nLaufweg: " . $d['belade_laufweg'] . "\nHalteverbot: " . $d['belade_halteverbot'], 'width' => 48, 'size' => 18, 'color' => '4B5563'],
            ['text' => 'Etage: ' . $d['entlade_etage'] . "\nLaufweg: " . $d['entlade_laufweg'] . "\nHalteverbot: " . $d['entlade_halteverbot'], 'width' => 48, 'size' => 18, 'color' => '4B5563'],
        ],
    ], ['border' => true]);
    $body .= pu_docx_para('Entfernung: ' . $d['entfernung_km'] . ' km     |     Volumen: ' . $d['volumen_m3'] . ' m³', ['bold' => true, 'size' => 20, 'after' => 100]);

    // Kundendaten
    $body .= pu_docx_para('Kontaktdaten des Kunden', ['bold' => true, 'size' => 24, 'color' => '1652D8', 'after' => 60]);
    $body .= pu_docx_table([
        [['text' => 'Name', 'width' => 28, 'color' => '6C737B'], ['text' => $d['kunde_name'], 'width' => 70]],
        [['text' => 'Telefon', 'width' => 28, 'color' => '6C737B'], ['text' => $d['kunde_telefon'], 'width' => 70]],
        [['text' => 'E-Mail', 'width' => 28, 'color' => '6C737B'], ['text' => $d['kunde_email'], 'width' => 70]],
    ], ['border' => true]);
    $body .= pu_docx_para('', ['size' => 8, 'after' => 60]);

    // Termine
    $body .= pu_docx_para('Geplante Termine', ['bold' => true, 'size' => 24, 'color' => '1652D8', 'after' => 60]);
    $body .= pu_docx_table([
        [['text' => 'Beladen am:', 'bold' => true, 'width' => 48], ['text' => $d['termin_beladen'] !== '' ? $d['termin_beladen'] : '—', 'width' => 48]],
        [['text' => 'Entladen am:', 'bold' => true, 'width' => 48], ['text' => $d['termin_entladen'] !== '' ? $d['termin_entladen'] : '—', 'width' => 48]],
        [['text' => 'Abbau Möbel:', 'bold' => true, 'width' => 48], ['text' => $d['abbau_moebel'], 'width' => 48]],
        [['text' => 'Aufbau Möbel:', 'bold' => true, 'width' => 48], ['text' => $d['aufbau_moebel'], 'width' => 48]],
        [['text' => 'Abbau Küche:', 'bold' => true, 'width' => 48], ['text' => $d['abbau_kueche'], 'width' => 48]],
        [['text' => 'Aufbau Küche:', 'bold' => true, 'width' => 48], ['text' => $d['aufbau_kueche'], 'width' => 48]],
        [['text' => 'Einpacken:', 'bold' => true, 'width' => 48], ['text' => $d['einpacken'], 'width' => 48]],
        [['text' => 'Auspacken:', 'bold' => true, 'width' => 48], ['text' => $d['auspacken'], 'width' => 48]],
    ], ['border' => true]);
    $body .= pu_docx_para('', ['size' => 8, 'after' => 60]);

    // Packmittel
    if (!empty($d['packmittel']) && is_array($d['packmittel'])) {
        $body .= pu_docx_para('Packmittel', ['bold' => true, 'size' => 24, 'color' => '1652D8', 'after' => 60]);
        $rows = [];
        foreach ($d['packmittel'] as $name => $qty) {
            if (trim((string) $qty) === '') {
                continue;
            }
            $rows[] = [
                ['text' => (string) $name, 'width' => 70],
                ['text' => (string) $qty, 'width' => 28],
            ];
        }
        if ($rows) {
            $body .= pu_docx_table($rows, ['border' => true]);
        }
        $body .= pu_docx_para('', ['size' => 8, 'after' => 60]);
    }

    // Leistungsvereinbarung
    if (trim($d['leistung_text']) !== '') {
        $body .= pu_docx_para('Leistungsvereinbarung', ['bold' => true, 'size' => 24, 'color' => '1652D8', 'after' => 60]);
        $body .= pu_docx_para($d['leistung_text'], ['size' => 20, 'after' => 100]);
    }

    // Nebenleistungen
    if (!empty($d['nebenleistungen']) && is_array($d['nebenleistungen'])) {
        $body .= pu_docx_para('Nebenleistungen', ['bold' => true, 'size' => 24, 'color' => '1652D8', 'after' => 60]);
        $n = 1;
        foreach ($d['nebenleistungen'] as $nl) {
            $nl = trim((string) $nl);
            if ($nl === '') {
                continue;
            }
            $body .= pu_docx_para($n . '. ' . $nl, ['size' => 20, 'after' => 20]);
            $n++;
        }
        $body .= pu_docx_para('', ['size' => 8, 'after' => 60]);
    }

    // Preisblock
    $netto = (float) $d['netto'];
    $mwstSatz = (float) $d['mwst_satz'];
    $mwst = round($netto * $mwstSatz / 100, 2);
    $summe = round($netto + $mwst, 2);

    $fmt = static fn (float $v): string => number_format($v, 2, ',', '.') . ' €';

    $body .= pu_docx_para('Preis', ['bold' => true, 'size' => 24, 'color' => '1652D8', 'after' => 60]);
    $body .= pu_docx_table([
        [['text' => 'Nettosumme', 'width' => 68], ['text' => $fmt($netto), 'width' => 28, 'bold' => true]],
        [['text' => 'zuzüglich ' . rtrim(rtrim(number_format($mwstSatz, 1, ',', ''), '0'), ',') . '% Mehrwertsteuer', 'width' => 68], ['text' => $fmt($mwst), 'width' => 28]],
        [['text' => 'Gesamtsumme', 'bold' => true, 'size' => 22, 'width' => 68], ['text' => $fmt($summe), 'bold' => true, 'size' => 22, 'width' => 28]],
    ], ['border' => true]);

    if (trim($d['befoerderung']) !== '') {
        $body .= pu_docx_para('Beförderung: ' . $d['befoerderung'], ['size' => 20, 'after' => 60]);
    }
    if (trim($d['zahlungsbedingungen']) !== '') {
        $body .= pu_docx_para('Zahlungsbedingungen: ' . $d['zahlungsbedingungen'], ['size' => 20, 'after' => 60]);
    }
    if (trim($d['versicherung']) !== '') {
        $body .= pu_docx_para('Versicherung: ' . $d['versicherung'], ['size' => 20, 'after' => 60]);
    }
    if (trim($d['zusatz_hinweis']) !== '') {
        $body .= pu_docx_para($d['zusatz_hinweis'], ['size' => 18, 'color' => '6C737B', 'after' => 120]);
    }

    $body .= pu_docx_para('', ['size' => 8, 'after' => 200]);
    $body .= pu_docx_table([
        [['text' => "_______________________________", 'width' => 48], ['text' => "_______________________________", 'width' => 48]],
        [['text' => $d['datum'] . '  ' . $d['firma_short'], 'size' => 18, 'width' => 48], ['text' => 'Datum / Unterschrift Auftraggeber/in', 'size' => 18, 'width' => 48]],
    ], ['border' => false]);

    // Fußzeile: Firma, Kontakt, Steuernummer, Bankverbindung (nur gefüllte Zeilen)
    $footLines = [];
    $footLines[] = ($d['firma_short'] ?? 'Premium Umzüge & Transporte') . ' · Wallstraße 1 · 32805 Horn-Bad Meinberg';
    $kontakt = 'Tel. 01511 8696630 · info@premium-umzuege-transporte.de';
    if (trim((string) ($d['firma_website'] ?? '')) !== '') {
        $kontakt .= ' · ' . trim((string) $d['firma_website']);
    }
    $footLines[] = $kontakt;
    if (trim((string) ($d['steuernummer'] ?? '')) !== '') {
        $footLines[] = 'Steuernummer: ' . trim((string) $d['steuernummer']);
    }
    $bankInhaber = trim((string) ($d['bank_inhaber'] ?? ''));
    $bankName    = trim((string) ($d['bank_name'] ?? ''));
    $iban        = trim((string) ($d['iban'] ?? ''));
    $bic         = trim((string) ($d['bic'] ?? ''));

    $bankParts = [];
    if ($bankInhaber !== '' && $bankName !== '') {
        $bankParts[] = $bankInhaber . ' – ' . $bankName;
    } elseif ($bankInhaber !== '') {
        $bankParts[] = $bankInhaber;
    } elseif ($bankName !== '') {
        $bankParts[] = $bankName;
    }
    if ($iban !== '') {
        $bankParts[] = 'IBAN ' . $iban;
    }
    if ($bic !== '') {
        $bankParts[] = 'BIC ' . $bic;
    }
    if ($bankParts) {
        $footLines[] = 'Bankverbindung: ' . implode(' · ', $bankParts);
    }

    $body .= pu_docx_para('', ['size' => 8, 'after' => 160]);
    $body .= pu_docx_para(implode("\n", $footLines), ['size' => 16, 'color' => '6C737B', 'after' => 0]);

    // --- Umzugsvertrag (neue Seite) -------------------------------------
    $body .= pu_docx_page_break();
    if (is_file($logoPath)) {
        $body .= pu_docx_image_para('rIdLogo', 160, 54, 2);
    }
    $body .= pu_docx_para('Umzugsvertrag', ['bold' => true, 'size' => 34, 'align' => 'center', 'after' => 200]);
    $body .= pu_docx_para(pu_docx_vertragstext($d), ['size' => 20, 'after' => 120]);
    $body .= pu_docx_para('Resultierende Summe: ' . $fmt($summe), ['bold' => true, 'size' => 22, 'after' => 260]);
    $body .= pu_docx_table([
        [['text' => "____________________________", 'width' => 48], ['text' => "____________________________", 'width' => 48]],
        [['text' => 'Ort, Datum', 'size' => 18, 'width' => 48], ['text' => 'Unterschrift', 'size' => 18, 'width' => 48]],
    ], ['border' => false]);

    // --- AGBs (neue Seite) ----------------------------------------------
    $body .= pu_docx_page_break();
    if (is_file($logoPath)) {
        $body .= pu_docx_image_para('rIdLogo', 160, 54, 3);
    }
    $body .= pu_docx_para('Allgemeine Geschäftsbedingungen (AGBs)', ['bold' => true, 'size' => 32, 'after' => 200]);
    foreach (pu_docx_agb_text() as $i => $klausel) {
        $body .= pu_docx_para(($i + 1) . '. ' . $klausel[0] . '  ' . $klausel[1], ['size' => 18, 'after' => 70]);
    }

    return $body;
}

/**
 * Baut die komplette .docx-Datei (ZIP-Bytes).
 */
function pu_angebot_docx(array $d): string
{
    $docBody = pu_angebot_docx_document($d);

    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<w:body>' . $docBody
        . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="708" w:footer="708"/></w:sectPr>'
        . '</w:body></w:document>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Default Extension="png" ContentType="image/png"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '</Types>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';

    $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rIdLogo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/logo.png"/>'
        . '</Relationships>';

    $files = [
        '[Content_Types].xml'            => $contentTypes,
        '_rels/.rels'                    => $rootRels,
        'word/document.xml'              => $documentXml,
        'word/_rels/document.xml.rels'   => $docRels,
    ];

    $logoPath = dirname(__DIR__, 2) . '/assets/img/logo.png';
    if (is_file($logoPath)) {
        $logo = @file_get_contents($logoPath);
        if ($logo !== false) {
            $files['word/media/logo.png'] = $logo;
        }
    }

    return pu_zip_build($files);
}
