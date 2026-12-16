# Premium Umzüge & Transporte — Website + Anfragen-Backend

Professionelle Struktur: statische Frontend-Seite + PHP/SQLite-Backend mit
Anfragen-Cockpit (Admin-Login).

## Ordnerstruktur

```
index.html                 Startseite (nur HTML, Styles/JS extern)
index.old.html             alte Ein-Datei-Version (Sicherung, kann gelöscht werden)
assets/
  css/  base.css · layout.css · components.css
  js/   main.js · form.js · media.js
  img/  Logo, Fotos, Favicon, Video-Poster
  media/ Praxis-Video
backend/
  api/anfrage.php          Formular-Endpunkt (POST, JSON)
  admin/                   Anfragen-Cockpit (Login, Liste, Detail, Status, setup.php)
  lib/                     bootstrap, db, validate, mail, auth
  data/                    SQLite-Datenbank (gesperrt per .htaccess)
  config.php               Konfiguration (nicht ins Git!)
  config.example.php       Vorlage
.htaccess                  Root-Sicherheit/Cache
```

## Voraussetzungen auf dem Webspace

- PHP **8.1 oder neuer**
- Erweiterungen: `pdo_sqlite`, `mbstring`
- Schreibrechte für `backend/data/` und `backend/config.php` (zum Setzen des Passworts)
- Eine funktionierende `mail()`-Funktion (oder SMTP-Erweiterung, siehe unten)

## Inbetriebnahme (Schritt für Schritt)

1. **Dateien hochladen** – kompletten Ordnerinhalt per FTP in den Webroot legen.
2. **Config anlegen** (falls nicht vorhanden):
   `backend/config.example.php` → kopieren als `backend/config.php`.
   Empfängeradresse (`mail_to`) und Absender (`mail_from`) prüfen.
3. **Admin-Passwort setzen** – einmal `backend/admin/setup.php` im Browser öffnen,
   Benutzername + Passwort (min. 10 Zeichen) vergeben.
   **Danach `setup.php` unbedingt vom Server löschen!**
4. **Login** – `backend/admin/login.php` aufrufen. Anfragen landen in der Übersicht.
5. **Schreibrechte prüfen**, falls Speichern fehlschlägt: Ordner `backend/data/`
   braucht Schreibrecht (z. B. `755`/`775`).

## Formular

Das Frontend (`assets/js/form.js`) sendet per `fetch` an
`backend/api/anfrage.php`. Ablauf:
Validierung → Speichern in SQLite → E-Mail an `mail_to` (Reply-To = Kunde) →
JSON-Antwort mit echter Vorgangsnummer (`PUT-JAHR-NNNN`).

Sicherheit: Honeypot, Zeit-Heuristik, Rate-Limit pro IP (Standard 5/Stunde),
Eingabe-Längenbegrenzung, nur `POST`.

## Angebots-Erstellung (Admin)

- Die interne Anfrage-Mail enthält unten den Button **„Angebot erstellen"** mit
  einem **Token-Link** (`backend/admin/angebot.php?id=<id>&token=<token>`).
  Der Link öffnet das vorbefüllte Angebots-Formular **ohne** Admin-Login.
  Der Token wird pro Anfrage zufällig erzeugt (Spalte `angebot_token`).
- Im Formular sind die Anfragedaten vorausgefüllt; Preis (Netto + MwSt),
  Termine, Packmittel, Nebenleistungen, Versicherung, Zahlungsbedingungen usw.
  können ergänzt werden. **Speichern** legt die Eingaben als JSON
  (`angebot_json`) ab; **„Word (.docx) herunterladen"** erzeugt eine Word-Datei
  im Aufbau der Vorlage (eigenes Premium-Design, Hauslogo, keine Fremd-AGB).
- Die .docx wird in reinem PHP gebaut (eigener ZIP-Writer in
  `backend/lib/angebot_docx.php`) – kein Server-Office/Composer nötig.
  Danach in Word/LibreOffice frei weiter bearbeitbar.
- Die Fußzeile des Angebots enthält Firma/Kontakt, **Steuernummer** und
  **Bankverbindung** (Kontoinhaber, Bank, IBAN, BIC) – pflegbar im Abschnitt
  „Fußzeile / Bank" des Formulars. Die Angebots-Nr. wird **nicht** automatisch
  erzeugt; das Feld ist optional/manuell (z. B. `AG0320_15.12.2026`).
- Nach dem Angebot folgen im Word-Dokument automatisch zwei weitere Seiten:
  **Umzugsvertrag** (inkl. „Resultierende Summe" + Unterschriftszeile) und
  **Allgemeine Geschäftsbedingungen (AGBs)**. Die Texte sind fest im Code
  hinterlegt (`pu_docx_vertragstext()` / `pu_docx_agb_text()` in
  `backend/lib/angebot_docx.php`).
- Zugriff nur per gültigem Token ODER eingeloggtem Admin
  (`detail.php` hat dafür einen „Angebot erstellen"-Button).
- `site_url` in `backend/config.php` setzen (z. B.
  `https://premium-umzuege-transporte.de`), damit der Link in der Mail zur
  richtigen Domain zeigt. Leer = wird aus der Anfrage abgeleitet.

## Angebots-Programm (lokal, ohne Website)

Unterordner `Angebot-Programm/` – zum Erstellen von Angeboten **außerhalb** der
Website (z. B. für Anfragen über andere Kanäle). Der Inhaber füllt im lokalen
Browser-Formular aus und erhält per Klick eine **PDF im selben Design** wie die
Website (gleiche `angebot_docx.php`-Kopie, Logo, Umzugsvertrag, AGBs).

- Start: `Angebot-Programm/start.bat` (Python). Voraussetzungen: Python 3, PHP
  (z. B. XAMPP), Word oder LibreOffice für die PDF-Umwandlung.
- Ergebnis in `Angebot-Programm/ausgabe/` (.docx + .pdf).
- **Nicht** auf den Webserver hochladen – nur für den PC des Inhabers.
- Details siehe `Angebot-Programm/README.md`.

## E-Mail-Zustellung

Formular-Einsendungen werden per E-Mail an `mail_to` geschickt und zusätzlich in
SQLite gespeichert (immer, auch wenn der Versand scheitert).

**Transport:** Zuerst SMTP, sonst Fallback auf PHP `mail()`.
Empfohlen: Gmail-SMTP mit **App-Passwort**.

Die Mails gehen als **HTML (Karten-Design) mit Plaintext-Fallback**
(`multipart/alternative`) raus; das Hauptlogo (`assets/img/logo.png`) wird als
eingebettetes Bild (`Content-ID: logo-pu`, multipart/related) mitgesendet, damit
es ohne „Bilder laden" erscheint:
- Interne Benachrichtigung: Karte mit „Der Umzug / Kontaktdaten / Nachricht",
  Buttons Anrufen/WhatsApp.
- Kundenbestätigung: gleiche Karte ohne Buttons, mit Zusammenfassung des Auftrags.

1. Google-Konto → **Sicherheit** → **2-Schritt-Verifizierung** aktivieren.
2. Danach **App-Passwörter** → neues App-Passwort „Mail" erzeugen (16 Zeichen).
3. In `backend/config.php` eintragen:
   ```php
   'smtp_user' => 'dein.name@gmail.com',
   'smtp_pass' => 'das app-passwort',
   'mail_from' => 'dein.name@gmail.com',
   ```
   (Bei Gmail muss der Absender = angemeldetes Konto sein.)
4. Port: `465` + `smtp_secure = 'ssl'` (Standard) oder `587` + `'tls'`
   (falls Hoster Port 465 blockiert).

**Test:** `mail_to` steht für den Test auf `jjajja048@gmail.com` – vor dem
Livegang auf die echte Adresse zurückstellen. Formular absenden, dann Posteingang
**und Spam-Ordner** prüfen; im Admin-Detail stehen „E-Mail" und „Kunde"
(Versandstatus).

Bei der Kundenbestätigung geht eine kurze Bestätigung an die eingegebene
Kunden-E-Mail (Reply-To = Betreiber).

## Bilder

- **Quelle**: Rohfotos liegen in `bilder-eingang/`. Das Build-Skript kopiert sie
  einmalig sprechend benannt nach `assets/img/source/`.
- Die Leistungs-Sets **Transporte & Beiladungen** und **Möbel- & Küchenmontage**
  kommen aus den Ordnern `Transporte/` und `Montage/` (je 4 Slides; Transporte
  ergänzt um ein Motiv aus `bilder-eingang/`).
- **Ausgabe**: `assets/img/gallery/*.webp` sind die einzigen Bilder, die die Seite
  referenziert (Hero, vier Leistungs-Collagen à 3 Motive, Video-Poster).
- **Pipeline**: `python tools/build-images.py` (benötigt Python + Pillow).
  - einheitlicher 4:3-Zuschnitt, Center pro Bild konfigurierbar,
  - **Upscale Stufe 1** vor dem Zuschnitt + kräftiges Schärfen gegen Pixeligkeit,
  - Begradigung schiefer Aufnahmen, Farbangleich (neutrale, warme Bildsprache),
  - WebP-Export, idempotent.
- **Hero** ist ein fester 4:3-Rahmen (`aspect-ratio`), Bild `object-fit: cover`
  (keine Verzerrung), Ausgabe 1800×1350.
- **Auswahl/Rollen** stehen oben im Skript (`SOURCE_FILES`, `OUTPUTS`). Neue
  Fotos einfach dort ergänzen und das Skript erneut laufen lassen.
- **Rotation**: Leistungsbilder rotieren per CSS/JS (`assets/js/media.js`,
  `data-rotate`). Hover/Fokus pausiert, `prefers-reduced-motion` deaktiviert.

## Video

- `assets/media/praxis-video.mp4` ist ein H.264-Clip (~14 s) aus `bilder-eingang/`.
- Poster: `assets/img/gallery/video-poster.webp` (aus dem Build-Skript).
- Anderes Video? Datei ersetzen (MP4/H.264) und Poster-Motiv im Skript anpassen.

## Google-Rezensionen (live)

- Frontend lädt `backend/api/reviews.php` per JS (`assets/js/reviews.js`) und
  aktualisiert Sternschnitt, Anzahl und Zitate automatisch.
- **Ohne API-Key** wird der Fallback aus `backend/config.php` → `reviews_fallback`
  ausgeliefert (die Seite zeigt die fest hinterlegten Werte, `source:fallback`).
- **Live schalten**: in Google Cloud Console die **Places API (New)** aktivieren,
  API-Key erstellen und die **Place-ID** ermitteln (Place-ID-Finder / Maps-URL).
  Dann in `backend/config.php` eintragen:
  ```php
  'google_places_api_key' => 'DEIN_KEY',
  'google_place_id'       => 'ChIJ...',
  ```
  Ergebnis wird in `backend/data/reviews-cache.json` zwischengespeichert
  (`reviews_cache_ttl`, Standard 12 h). Der Ordner ist per `.htaccess` gesperrt.
- Karten sind anonym („Google-Rezension" + neutraler Avatar), verlinken aufs
  Profil: `https://share.google/YWrGh3XSs36jwxYkx`. Die Sternverteilung (Balken)
  ist eine **Näherung** (exakte 5★–1★-Zahlen liefert die API nur begrenzt).
- Statisches JSON-LD `aggregateRating` im HTML bei Bedarf manuell mitziehen
  (Crawler führen kein JS aus).

## Vor dem Livegang

- [ ] Impressum & Datenschutz: alle `[PLATZHALTER]` ersetzen (Inhaber, USt-IdNr., Hoster)
- [ ] `backend/admin/setup.php` löschen
- [ ] Standard-Passwort geändert
- [ ] Google-Rezensionen: API-Key + Place-ID in `backend/config.php` (sonst Fallback)
- [ ] E-Mail-Versand testen (Anfrage absenden → Mail prüfen)

