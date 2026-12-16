<?php
/**
 * mail.php — E-Mail-Versand der Anfrage.
 *
 * Transport: bevorzugt SMTP (z. B. Gmail mit App-Passwort), Fallback PHP mail().
 * Enthält die interne Benachrichtigung und die Kundenbestätigung.
 */

declare(strict_types=1);

/**
 * Baut die MIME-Nachricht (Logoteil + Plaintext + HTML).
 *
 * Ist das Logo vorhanden, wird multipart/related mit eingebettetem Bild
 * (Content-ID logo-pu) geliefert; sonst reines multipart/alternative.
 *
 * @return array{0:string,1:string} [Content-Type-Header-Wert, Body]
 */
function pu_build_mime(string $text, string $html): array
{
    $altBoundary = 'pu-alt-' . bin2hex(random_bytes(12));

    // multipart/alternative-Teil (text + html)
    $alt = '';
    $alt .= '--' . $altBoundary . "\r\n";
    $alt .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $alt .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $alt .= chunk_split(base64_encode($text), 76, "\r\n") . "\r\n";

    $alt .= '--' . $altBoundary . "\r\n";
    $alt .= "Content-Type: text/html; charset=UTF-8\r\n";
    $alt .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $alt .= chunk_split(base64_encode($html), 76, "\r\n") . "\r\n";

    $alt .= '--' . $altBoundary . "--\r\n";

    // Logo laden (falls vorhanden & nicht zu groß)
    $logoPath = dirname(__DIR__, 2) . '/assets/img/logo.png';
    $logoBytes = null;
    if (is_file($logoPath)) {
        $logoSize = @filesize($logoPath);
        if ($logoSize !== false && $logoSize > 0 && $logoSize <= 1048576) {
            $bytes = @file_get_contents($logoPath);
            if ($bytes !== false) {
                $logoBytes = $bytes;
            }
        }
    }

    if ($logoBytes === null) {
        return ['multipart/alternative; boundary="' . $altBoundary . '"', $alt];
    }

    $relBoundary = 'pu-rel-' . bin2hex(random_bytes(12));
    $body = '--' . $relBoundary . "\r\n";
    $body .= 'Content-Type: multipart/alternative; boundary="' . $altBoundary . '"' . "\r\n\r\n";
    $body .= $alt . "\r\n";

    $body .= '--' . $relBoundary . "\r\n";
    $body .= "Content-Type: image/png; name=\"logo.png\"\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n";
    $body .= "Content-ID: <logo-pu>\r\n";
    $body .= "Content-Disposition: inline; filename=\"logo.png\"\r\n\r\n";
    $body .= chunk_split(base64_encode($logoBytes), 76, "\r\n") . "\r\n";

    $body .= '--' . $relBoundary . "--\r\n";

    $contentType = 'multipart/related; type="multipart/alternative"; boundary="' . $relBoundary . '"';

    return [$contentType, $body];
}

/**
 * HTML-Escaping für alle Nutzerwerte.
 */
function pu_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Wunschtermin formatieren: YYYY-MM-DD → d.m.Y, leer → „Flexibel…".
 */
function pu_format_termin(string $termin): string
{
    $termin = trim($termin);
    if ($termin === '') {
        return 'Flexibel / nach Absprache';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $termin);
    if ($dt instanceof DateTime) {
        return $dt->format('d.m.Y');
    }
    return $termin;
}

/**
 * Nur Ziffern, führende 0 → 49 (für wa.me).
 */
function pu_phone_digits(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    } elseif (str_starts_with($digits, '0')) {
        $digits = '49' . substr($digits, 1);
    }
    return $digits;
}

/**
 * Robustheit: Socketantwort lesen. Gibt den letzten Statuscode + Text zurück.
 * Wirft keine Exception – Fehler werden über die Rückgabe behandelt.
 *
 * @return array{0:int,1:string}
 */
function pu_smtp_read($fp): array
{
    $data = '';
    while (($line = fgets($fp, 515)) !== false) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($data, 0, 3);
    return [$code, $data];
}

/**
 * SMTP-Befehl senden und Antwort lesen.
 *
 * @return array{0:int,1:string}
 */
function pu_smtp_cmd($fp, string $cmd): array
{
    fwrite($fp, $cmd . "\r\n");
    return pu_smtp_read($fp);
}

/**
 * Versand über SMTP. Gibt true bei Erfolg zurück.
 *
 * $text = Plaintext-Fallback, $html = HTML-Variante. Beide werden als
 * multipart/alternative versendet.
 */
function pu_smtp_send(array $cfg, string $to, string $subject, string $text, string $html, string $replyTo = ''): bool
{
    $host   = trim((string) ($cfg['smtp_host'] ?? ''));
    $user   = trim((string) ($cfg['smtp_user'] ?? ''));
    $pass   = (string) ($cfg['smtp_pass'] ?? '');
    $port   = (int) ($cfg['smtp_port'] ?? 0);
    $secure = strtolower((string) ($cfg['smtp_secure'] ?? 'ssl'));
    $from   = trim((string) ($cfg['mail_from'] ?? '')) ?: $user;
    $fromName = (string) ($cfg['smtp_from_name'] ?? ($cfg['mail_from_name'] ?? 'Website'));

    if ($host === '' || $user === '' || $pass === '' || $to === '' || $from === '') {
        return false;
    }

    $useSsl = ($secure === 'ssl');
    $target = ($useSsl ? 'ssl://' : 'tcp://') . $host;
    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false,
        ],
    ]);

    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client(
        $target . ':' . $port,
        $errno,
        $errstr,
        10,
        STREAM_CLIENT_CONNECT,
        $context
    );
    if ($fp === false) {
        error_log('SMTP connect failed: ' . $errstr . ' (' . $errno . ')');
        return false;
    }

    stream_set_timeout($fp, 10);
    $ok = false;

    try {
        [$code] = pu_smtp_read($fp);
        if ($code !== 220) {
            throw new RuntimeException('SMTP greeting ' . $code);
        }

        [$code] = pu_smtp_cmd($fp, 'EHLO ' . (gethostname() ?: 'localhost'), 250);
        if ($code !== 250) {
            throw new RuntimeException('EHLO ' . $code);
        }

        if (!$useSsl) {
            [$code] = pu_smtp_cmd($fp, 'STARTTLS', 220);
            if ($code !== 220) {
                throw new RuntimeException('STARTTLS ' . $code);
            }
            $crypto = stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                throw new RuntimeException('TLS handshake failed');
            }
            [$code] = pu_smtp_cmd($fp, 'EHLO ' . (gethostname() ?: 'localhost'), 250);
            if ($code !== 250) {
                throw new RuntimeException('EHLO(tls) ' . $code);
            }
        }

        [$code] = pu_smtp_cmd($fp, 'AUTH LOGIN', 334);
        if ($code !== 334) {
            throw new RuntimeException('AUTH LOGIN ' . $code);
        }
        [$code] = pu_smtp_cmd($fp, base64_encode($user), 334);
        if ($code !== 334) {
            throw new RuntimeException('SMTP user ' . $code);
        }
        [$code] = pu_smtp_cmd($fp, base64_encode($pass), 235);
        if ($code !== 235) {
            throw new RuntimeException('SMTP auth ' . $code);
        }

        [$code] = pu_smtp_cmd($fp, 'MAIL FROM:<' . $from . '>', 250);
        if ($code !== 250) {
            throw new RuntimeException('MAIL FROM ' . $code);
        }
        [$code] = pu_smtp_cmd($fp, 'RCPT TO:<' . $to . '>', 250);
        if ($code !== 250 && $code !== 251) {
            throw new RuntimeException('RCPT TO ' . $code);
        }
        [$code] = pu_smtp_cmd($fp, 'DATA', 354);
        if ($code !== 354) {
            throw new RuntimeException('DATA ' . $code);
        }

        $headers = [
            'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $from . '>',
            'To: <' . $to . '>',
        ];
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: <' . $replyTo . '>';
        }
        $headers[] = 'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers[] = 'MIME-Version: 1.0';

        [$mimeType, $mimeBody] = pu_build_mime($text, $html);
        $headers[] = 'Content-Type: ' . $mimeType;
        $headers[] = 'Date: ' . date('r');

        // Punkt-Stuffing für Body-Zeilen
        $safeBody = preg_replace('/^\./m', '..', $mimeBody);
        $message = implode("\r\n", $headers) . "\r\n\r\n" . $safeBody;

        fwrite($fp, $message . "\r\n.\r\n");
        [$code] = pu_smtp_read($fp);
        if ($code !== 250) {
            throw new RuntimeException('Message ' . $code);
        }

        pu_smtp_cmd($fp, 'QUIT');
        $ok = true;
    } catch (Throwable $e) {
        error_log('SMTP send failed: ' . $e->getMessage());
        $ok = false;
    } finally {
        @fclose($fp);
    }

    return $ok;
}

/**
 * PHP-mail()-Fallback (bisheriger Weg), multipart/alternative.
 */
function pu_mail_fallback(array $cfg, string $to, string $subject, string $text, string $html, string $replyTo = ''): bool
{
    $from     = (string) ($cfg['mail_from'] ?? '');
    $fromName = (string) ($cfg['mail_from_name'] ?? 'Website');
    if ($to === '' || $from === '') {
        return false;
    }

    [$mimeType, $mimeBody] = pu_build_mime($text, $html);

    $headers = [
        'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: ' . $mimeType,
        'X-Mailer: Premium-Umzuege-Website',
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    return (bool) @mail($to, $encodedSubject, $mimeBody, implode("\r\n", $headers));
}

/**
 * Gemeinsamer Versand: SMTP zuerst, dann mail()-Fallback.
 */
function pu_send_mail(array $cfg, string $to, string $subject, string $text, string $html, string $replyTo = ''): bool
{
    $hasSmtp = trim((string) ($cfg['smtp_user'] ?? '')) !== ''
        && (string) ($cfg['smtp_pass'] ?? '') !== '';

    if ($hasSmtp && pu_smtp_send($cfg, $to, $subject, $text, $html, $replyTo)) {
        return true;
    }
    return pu_mail_fallback($cfg, $to, $subject, $text, $html, $replyTo);
}

/**
 * Sendet die interne Anfrage-Mail und gibt true bei Erfolg zurück.
 */
function pu_send_anfrage_mail(array $data, string $ref, string $ipHash, int $id = 0, string $token = ''): bool
{
    $cfg = pu_config();
    $to  = (string) ($cfg['mail_to'] ?? '');
    if ($to === '') {
        return false;
    }

    $subject = 'Neue Anfrage ' . $ref . ' – ' . $data['leistung'];

    $lines = [
        'Neue Anfrage über die Website',
        '================================',
        'Vorgangsnummer: ' . $ref,
        'Eingegangen: ' . date('d.m.Y H:i'),
        '',
        'Strecke:      ' . $data['auszug'] . ' -> ' . $data['einzug'],
        'Leistung:     ' . $data['leistung'],
        'Wohnfläche:   ' . ($data['flaeche'] !== '' ? $data['flaeche'] : 'nicht angegeben'),
        'Wunschtermin: ' . pu_format_termin($data['termin']),
        '',
        'Kontakt:',
        'Name:    ' . $data['name'],
        'Telefon: ' . $data['telefon'],
        'E-Mail:  ' . $data['email'],
        '',
        'Nachricht:',
        $data['nachricht'] !== '' ? $data['nachricht'] : '(keine)',
    ];

    $link = pu_angebot_link($id, $token);
    if ($link !== '') {
        $lines[] = '';
        $lines[] = 'Angebot erstellen: ' . $link;
    }

    $lines[] = '';
    $lines[] = '---';
    $lines[] = 'IP-Hash: ' . substr($ipHash, 0, 16);

    $text = implode("\r\n", $lines);
    $html = pu_render_internal_html($data, $ref, $id, $token);

    return pu_send_mail($cfg, $to, $subject, $text, $html, (string) $data['email']);
}

/**
 * Absolute Basis-URL der Website für Links in Mails.
 */
function pu_site_url(): string
{
    $cfg = pu_config();
    $base = trim((string) ($cfg['site_url'] ?? ''));
    if ($base !== '') {
        return rtrim($base, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') {
        return '';
    }
    return ($https ? 'https://' : 'http://') . $host;
}

/**
 * Direktlink ins Angebots-Formular (Token-geschützt); leer wenn id/token fehlt.
 */
function pu_angebot_link(int $id, string $token): string
{
    if ($id <= 0 || $token === '') {
        return '';
    }
    $base = pu_site_url();
    if ($base === '') {
        return '';
    }
    return $base . '/backend/admin/angebot.php?id=' . $id . '&token=' . rawurlencode($token);
}

/**
 * Sendet eine Bestätigung an den Kunden und gibt true bei Erfolg zurück.
 */
function pu_send_bestaetigung(array $data, string $ref): bool
{
    $cfg = pu_config();
    $to  = (string) ($data['email'] ?? '');
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $subject = 'Ihre Anfrage ist bei uns eingegangen – ' . $ref;

    $lines = [
        'Hallo ' . $data['name'] . ',',
        '',
        'vielen Dank für Ihre Anfrage. Wir haben Ihre Nachricht erhalten und',
        'melden uns in der Regel noch am selben Werktag bei Ihnen.',
        '',
        'Ihre Vorgangsnummer: ' . $ref,
        '',
        'Übersicht Ihrer Anfrage:',
        '  Von:          ' . $data['auszug'],
        '  Nach:         ' . $data['einzug'],
        '  Leistung:     ' . $data['leistung'],
        '  Wohnfläche:   ' . ($data['flaeche'] !== '' ? $data['flaeche'] : 'nicht angegeben'),
        '  Wunschtermin: ' . pu_format_termin($data['termin']),
    ];
    if (($data['nachricht'] ?? '') !== '') {
        $lines[] = '';
        $lines[] = 'Ihre Nachricht:';
        $lines[] = $data['nachricht'];
    }
    $lines[] = '';
    $lines[] = 'Mit freundlichen Grüßen';
    $lines[] = 'Premium Umzüge & Transporte';
    $lines[] = 'Wallstraße 1, 32805 Horn-Bad Meinberg';
    $lines[] = 'Telefon: 01511 8696630';

    $text = implode("\r\n", $lines);
    $html = pu_render_customer_html($data, $ref);

    return pu_send_mail($cfg, $to, $subject, $text, $html, (string) ($cfg['mail_to'] ?? ''));
}

/**
 * Gemeinsames HTML-Grundgerüst (Tabellen-Layout, inline CSS, mail-sicher).
 */
function pu_mail_shell(string $innerHtml): string
{
    return '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#f4f5f7;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f5f7;padding:24px 12px;">'
        . '<tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" '
        . 'style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e6e8eb;border-radius:14px;overflow:hidden;'
        . 'font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#1f2933;">'
        . $innerHtml
        . '</table>'
        . '</td></tr></table></body></html>';
}

/**
 * Kopf mit eingebettetem Hauptlogo (Content-ID logo-pu), Fallback alt-Text.
 */
function pu_mail_header(): string
{
    return '<tr><td style="padding:20px 26px;border-bottom:1px solid #eef0f2;">'
        . '<img src="cid:logo-pu" alt="Premium Umzüge &amp; Transporte" width="200" height="67" '
        . 'style="display:block;border:0;outline:none;text-decoration:none;width:200px;max-width:200px;height:auto;">'
        . '</td></tr>';
}

/**
 * KV-Zeile für die Karten-Tabelle. $valueHtml erlaubt bereits escaped HTML.
 */
function pu_mail_row(string $label, string $valueHtml, bool $borderBottom = true): string
{
    $bb = $borderBottom ? 'border-bottom:1px solid #f1f3f5;' : '';
    return '<tr>'
        . '<td style="width:42%;padding:7px 0;' . $bb . 'font-size:13.5px;color:#6b7480;vertical-align:top;">' . $label . '</td>'
        . '<td style="padding:7px 0;' . $bb . 'font-size:13.5px;color:#1f2933;font-weight:500;vertical-align:top;">' . $valueHtml . '</td>'
        . '</tr>';
}

function pu_mail_section_label(string $text): string
{
    return '<div style="font-size:10.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#8a9199;margin:18px 0 8px;">' . $text . '</div>';
}

/**
 * Interne Anfrage-Mail im Karten-Design.
 */
function pu_render_internal_html(array $data, string $ref, int $id = 0, string $token = ''): string
{
    $e = static fn (string $v) => pu_h($v);
    $leistung = (string) $data['leistung'];
    $name     = (string) $data['name'];
    $digits   = pu_phone_digits((string) $data['telefon']);
    $telHref  = $digits !== '' ? $digits : preg_replace('/[^0-9+]/', '', (string) $data['telefon']);
    $waHref   = $digits !== '' ? 'https://wa.me/' . $digits : '#';

    $rows = pu_mail_row('Leistung', $e($leistung))
        . pu_mail_row('Wunschtermin', $e(pu_format_termin((string) $data['termin'])))
        . pu_mail_row('Wohnfläche', $e(($data['flaeche'] !== '') ? (string) $data['flaeche'] : 'nicht angegeben'))
        . pu_mail_row('Von', $e((string) $data['auszug']))
        . pu_mail_row('Nach', $e((string) $data['einzug']), false);

    $contact = pu_mail_row('Name', $e($name))
        . pu_mail_row('Telefon', $e((string) $data['telefon']))
        . pu_mail_row('E-Mail', $e((string) $data['email']), false);

    $buttons = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:12px;"><tr>'
        . '<td style="padding-right:10px;">'
        . '<a href="tel:' . $e($telHref) . '" style="display:inline-block;padding:10px 16px;border:1px solid #bfe3cd;border-radius:9px;'
        . 'font-size:13px;font-weight:600;color:#12804a;text-decoration:none;">Anrufen</a></td>'
        . '<td>'
        . '<a href="' . $e($waHref) . '" style="display:inline-block;padding:10px 16px;border:1px solid #bfe3cd;border-radius:9px;'
        . 'font-size:13px;font-weight:600;color:#12804a;text-decoration:none;">WhatsApp</a></td>'
        . '</tr></table>';

    $nachricht = '';
    if (($data['nachricht'] ?? '') !== '') {
        $nachricht = pu_mail_section_label('Nachricht')
            . '<div style="font-size:13.5px;color:#1f2933;line-height:1.6;">' . nl2br($e((string) $data['nachricht'])) . '</div>';
    }

    $card = '<tr><td style="padding:0 26px 8px;">'
        . '<div style="margin:18px 0 0;border:1px solid #e6e8eb;border-radius:12px;padding:20px 22px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td style="vertical-align:top;">'
        . '<div style="font-size:16px;font-weight:700;color:#1f2933;margin-bottom:3px;">Anfrage: ' . $e($leistung) . '</div>'
        . '<div style="font-size:13px;color:#6b7480;">' . $e($name) . '</div>'
        . '</td>'
        . '<td align="right" style="vertical-align:top;">'
        . '<span style="display:inline-block;font-size:11.5px;font-weight:600;color:#166534;background:#eaf7ef;'
        . 'border:1px solid #cfe9d9;border-radius:999px;padding:4px 10px;white-space:nowrap;">Geprüft</span>'
        . '</td></tr></table>'
        . '<div style="height:1px;background:#eef0f2;margin:14px 0;"></div>'
        . pu_mail_section_label('Der Umzug')
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $rows . '</table>'
        . pu_mail_section_label('Kontaktdaten')
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $contact . '</table>'
        . $buttons
        . $nachricht
        . '</div>'
        . '</td></tr>';

    $link = pu_angebot_link($id, $token);
    $linkBlock = '';
    if ($link !== '') {
        $linkBlock = '<tr><td style="padding:0 26px 6px;">'
            . '<a href="' . $e($link) . '" style="display:inline-block;padding:12px 20px;background:#1652d8;color:#ffffff;'
            . 'border-radius:9px;font-size:14px;font-weight:600;text-decoration:none;">Angebot erstellen &rarr;</a>'
            . '</td></tr>';
    }

    $foot = '<tr><td style="padding:18px 26px 22px;font-size:12px;color:#8a9199;border-top:1px solid #eef0f2;line-height:1.6;">'
        . 'Vorgangsnummer <strong style="color:#4b5563;">' . $e($ref) . '</strong> · eingegangen am ' . $e(date('d.m.Y H:i')) . '<br>'
        . 'Verwaltung im <strong style="color:#4b5563;">Admin-Bereich</strong> · Antworten geht direkt an die Kundenadresse.'
        . '</td></tr>';
    return pu_mail_shell(
        pu_mail_header()
        . '<tr><td style="padding:22px 26px 6px;">'
        . '<div style="font-size:19px;font-weight:700;color:#1f2933;margin-bottom:6px;">Neue Anfrage über die Website</div>'
        . '<div style="font-size:14px;color:#4b5563;line-height:1.6;">Eine neue Umzugsanfrage ist eingegangen. Alle Angaben auf einen Blick:</div>'
        . '</td></tr>'
        . $card
        . $linkBlock
        . $foot
    );
}

/**
 * Kundenbestätigung im gleichen Design, ohne Kontakt-Buttons/Badge.
 */
function pu_render_customer_html(array $data, string $ref): string
{
    $e = static fn (string $v) => pu_h($v);
    $name = (string) $data['name'];

    $rows = pu_mail_row('Leistung', $e((string) $data['leistung']))
        . pu_mail_row('Wunschtermin', $e(pu_format_termin((string) $data['termin'])))
        . pu_mail_row('Wohnfläche', $e(($data['flaeche'] !== '') ? (string) $data['flaeche'] : 'nicht angegeben'))
        . pu_mail_row('Von', $e((string) $data['auszug']))
        . pu_mail_row('Nach', $e((string) $data['einzug']), false);

    $nachricht = '';
    if (($data['nachricht'] ?? '') !== '') {
        $nachricht = pu_mail_section_label('Ihre Nachricht')
            . '<div style="font-size:13.5px;color:#1f2933;line-height:1.6;">' . nl2br($e((string) $data['nachricht'])) . '</div>';
    }

    $card = '<tr><td style="padding:0 26px 8px;">'
        . '<div style="margin:18px 0 0;border:1px solid #e6e8eb;border-radius:12px;padding:20px 22px;">'
        . '<div style="font-size:16px;font-weight:700;color:#1f2933;margin-bottom:3px;">Ihre Anfrage ' . $e($ref) . '</div>'
        . '<div style="height:1px;background:#eef0f2;margin:14px 0;"></div>'
        . pu_mail_section_label('Ihr Umzug')
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $rows . '</table>'
        . $nachricht
        . '</div>'
        . '</td></tr>';

    $foot = '<tr><td style="padding:18px 26px 22px;font-size:12px;color:#8a9199;border-top:1px solid #eef0f2;line-height:1.6;">'
        . '<strong style="color:#4b5563;">Premium Umzüge &amp; Transporte</strong><br>'
        . 'Wallstraße 1, 32805 Horn-Bad Meinberg · Telefon 01511 8696630<br>'
        . 'Ihre Vorgangsnummer: <strong style="color:#4b5563;">' . $e($ref) . '</strong>'
        . '</td></tr>';

    return pu_mail_shell(
        pu_mail_header()
        . '<tr><td style="padding:22px 26px 6px;">'
        . '<div style="font-size:19px;font-weight:700;color:#1f2933;margin-bottom:6px;">Ihre Anfrage ist bei uns eingegangen</div>'
        . '<div style="font-size:14px;color:#4b5563;line-height:1.6;">Hallo ' . $e($name) . ',<br>'
        . 'vielen Dank für Ihre Anfrage. Wir melden uns in der Regel noch am selben Werktag bei Ihnen.</div>'
        . '</td></tr>'
        . $card
        . $foot
    );
}
