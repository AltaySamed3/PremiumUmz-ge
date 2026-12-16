# Angebots-Programm (lokal, für den Firmeninhaber)

Dieses Programm ist **ausserhalb** der Website nutzbar. Damit lassen sich
Angebote wie über die Website erstellen und als **PDF im selben Design**
ausgeben (Angebot + Umzugsvertrag + AGBs, Logo, Fusszeile mit Steuernummer/Bank).

Es läuft **lokal** auf dem PC – keine Internetverbindung nötig, nichts wird
gesendet.

## Was wird gebraucht?

1. **Python 3** (für das kleine Startprogramm)
   - Download: https://www.python.org/downloads/
   - Bei der Installation **„Add Python to PATH"** anhakeln.
2. **PHP** (erzeugt das Word-Dokument – wie auf der Website)
   - Einfachste Variante: **XAMPP** installieren (https://www.apachefriends.org)
     → darin ist PHP enthalten. Wenn PHP nicht automatisch gefunden wird, liegt es
     z. B. unter `C:\xampp\php\php.exe`.
   - Alternativ php.net (Windows-Zip).
3. **Word oder LibreOffice** (für die automatische PDF-Ausgabe)
   - Microsoft Word **oder** LibreOffice (https://www.libreoffice.org).
   - Ist keines installiert, wird trotzdem die Word-Datei (`.docx`) erzeugt –
     die PDF kann man dann manuell in Word/LibreOffice speichern.

## Starten

1. Ordner `Angebot-Programm` auf den PC kopieren (z. B. auf den Desktop).
2. Doppelklick auf **`start.bat`**.
3. Ein Browserfenster öffnet das Formular (gleicher Look wie im Admin).
4. Felder ausfüllen (Kunde, Strecke, Termine, Preis, …).
5. **„PDF generieren"** klicken.

## Wo sind die Ergebnisse?

Im Unterordner **`ausgabe/`** – dort liegen:
- `Angebot_<Nummer>_<Datum>.pdf` (fertige PDF)
- `Angebot_<Nummer>_<Datum>.docx` (Word-Datei)

Ohne Word/LibreOffice bleibt nur die `.docx`: diese in Word öffnen und als PDF
speichern.

## Prüfen, ob alles da ist

`python setup_check.py` (in der Eingabeaufforderung) zeigt, ob Python/PHP/Word/
LibreOffice gefunden werden und ob `ausgabe/` beschreibbar ist.

## Hinweis

Diesen Ordner **nicht** auf den Webserver hochladen – er gehört nur auf den
PC des Inhabers. Die Website bleibt davon unberührt.
