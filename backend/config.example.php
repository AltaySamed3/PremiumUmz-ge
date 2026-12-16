<?php
/**
 * config.example.php  →  als config.php kopieren und anpassen.
 *
 * WICHTIG:
 *  1. admin_password_hash mit einem echten Passwort-Hash ersetzen.
 *     Hash erzeugen:  php -r "echo password_hash('DEIN_PASSWORT', PASSWORD_DEFAULT), PHP_EOL;"
 *  2. config.php NICHT ins Git-Repo committen (siehe .gitignore).
 *  3. Auf dem Webspace nach Möglichkeit eine Ebene ÜBER dem Webroot ablegen
 *     und in backend/lib/bootstrap.php den Pfad anpassen.
 */

// Direktaufruf über den Browser sperren (nur per require einbinden).
if (!defined('BACKEND_DIR')) {
    http_response_code(403);
    exit('Zugriff verweigert.');
}

return [
    // Empfänger der Anfrage-Mails (kommagetrennt möglich)
    'mail_to'      => 'jjajja048@gmail.com',

    // Absender-/From-Adresse (muss beim Hoster meist eine Domain-Postfach-Adresse sein)
    'mail_from'    => 'website@premium-umzuege-transporte.de',
    'mail_from_name' => 'Premium Umzüge & Transporte – Website',

    // --- SMTP-Versand (Gmail) ------------------------------------------------
    // Leer lassen = nur PHP mail(). Für zuverlässigen Versand ausfüllen.
    // WICHTIG: Bei Gmail ein APP-PASSWORT eintragen (16 Zeichen), NICHT das
    // normale Kontopasswort. Voraussetzung: 2-Faktor-Authentifizierung aktiv.
    // Google-Konto → Sicherheit → 2-Schritt-Verifizierung → App-Passwörter.
    'smtp_host'      => 'smtp.gmail.com',
    'smtp_port'      => 465,          // 465 = SSL, alternativ 587 + STARTTLS
    'smtp_secure'    => 'ssl',        // 'ssl' | 'tls'
    'smtp_user'      => '',           // Gmail-Adresse des Absenders
    'smtp_pass'      => '',           // Gmail-App-Passwort (16 Zeichen)
    'smtp_from_name' => 'Premium Umzüge & Transporte – Website',

    // Benutzername für den Admin-Login
    'admin_user'   => 'admin',

    // Passwort-Hash (NICHT das Klartext-Passwort).
    // Wird beim ersten Aufruf von backend/admin/setup.php automatisch gesetzt.
    // Alternativ manuell erzeugen:  php -r "echo password_hash('DEIN_PASSWORT', PASSWORD_DEFAULT), PHP_EOL;"
    'admin_password_hash' => '',

    // SQLite-Datenbankdatei (absoluter oder relativer Pfad)
    'db_path'      => __DIR__ . '/data/anfragen.sqlite',

    // Rate-Limit: max. Anfragen pro IP innerhalb des Zeitfensters
    'rate_limit_max'    => 5,
    'rate_limit_window' => 3600, // Sekunden

    // --- Google-Rezensionen (Live-Bridge, backend/api/reviews.php) -----------
    // Bleibt 'google_places_api_key' leer, zeigt die Seite die Fallback-Werte.
    // Mit Key + Place-ID werden Bewertungen automatisch live abgerufen.
    // Key erzeugen: Google Cloud Console → "Places API (New)" aktivieren →
    // API-Key erstellen. Place-ID z. B. über den Place-ID-Finder ermitteln.
    'google_places_api_key' => '',
    'google_place_id'       => '',

    // Cache: wie lange Live-Daten zwischengespeichert werden (Sekunden).
    'reviews_cache_ttl'     => 43200, // 12 Stunden

    // Fallback, solange kein Live-Zugang eingerichtet ist (Stand siehe updated).
    'reviews_fallback'      => [
        'rating'  => 4.7,
        'count'   => 71,
        'updated' => '2026-12-08',
        'reviews' => [
            ['author' => 'Google-Rezension', 'rating' => 5, 'text' => 'Super pünktlich, alles perfekt erledigt, nettes Personal.'],
            ['author' => 'Google-Rezension', 'rating' => 5, 'text' => 'Auch der Umzug an sich war eine unglaublich schnelle und ordentliche Sache.'],
            ['author' => 'Google-Rezension', 'rating' => 5, 'text' => 'Der Umzug ging schneller als gedacht und man musste sich um fast nichts kümmern.'],
        ],
    ],

    // Zeitzone
    'timezone'     => 'Europe/Berlin',

    // Basis-URL der Website (für absolute Links in E-Mails, z. B. Angebots-Link).
    // Leer = wird aus der aktuellen Anfrage abgeleitet.
    'site_url'     => '',
];
