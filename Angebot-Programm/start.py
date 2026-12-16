#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
start.py — lokaler Server für das Angebots-Programm.

- liefert die Formularseite (app/public) im Browser aus
- ruft das kopierte PHP (angebot_docx.php) über die PHP-CLI auf, um die .docx zu erzeugen
- wandelt die .docx per Word (COM) oder LibreOffice headless in eine PDF um
- legt Ergebnisse in ./ausgabe/ ab

Starten:  python start.py     (oder start.bat doppelklicken)
Beenden :  Strg+C
"""

import http.server
import json
import os
import shutil
import socket
import subprocess
import sys
import threading
import urllib.parse

BASE = os.path.dirname(os.path.abspath(__file__))
APP_PUBLIC = os.path.join(BASE, "app", "public")
APP_LIB = os.path.join(BASE, "app", "lib")
AUSGABE = os.path.join(BASE, "ausgabe")
PORT = 8765

# --- Werkzeuge finden -------------------------------------------------------

def find_php():
    php = shutil.which("php")
    if php:
        return php
    for c in [r"C:\xampp\php\php.exe", r"C:\Xampp\php\php.exe",
              r"C:\Program Files\PHP\php.exe", r"C:\Php\php.exe",
              r"C:\laragon\bin\php\php.exe"]:
        if os.path.isfile(c):
            return c
    return None


def find_soffice():
    sof = shutil.which("soffice")
    if sof:
        return sof
    for c in [r"C:\Program Files\LibreOffice\program\soffice.exe",
              r"C:\Program Files (x86)\LibreOffice\program\soffice.exe"]:
        if os.path.isfile(c):
            return c
    return None


def find_word():
    for root in (os.environ.get("ProgramFiles", r"C:\Program Files"),
                 os.environ.get("ProgramFiles(x86)", r"C:\Program Files (x86)")):
        office = os.path.join(root, "Microsoft Office")
        if os.path.isdir(office):
            for dp, _, files in os.walk(office):
                if "WINWORD.EXE" in files:
                    return os.path.join(dp, "WINWORD.EXE")
    return None


# --- DOCX erzeugen (PHP-CLI) ------------------------------------------------

def make_docx(payload):
    """Ruft app/lib/generate.php via PHP-CLI auf. Gibt dict {ok, docxPath, ...} zurück."""
    php = find_php()
    if not php:
        return {"ok": False, "message": "PHP wurde nicht gefunden. Bitte installieren (z. B. XAMPP)."}
    php_script = os.path.join(APP_LIB, "generate.php")
    if not os.path.isfile(php_script):
        return {"ok": False, "message": "generate.php fehlt im Programm-Ordner."}

    # Formulardaten als JSON über stdin an PHP geben
    data_json = json.dumps(payload, ensure_ascii=False)
    try:
        proc = subprocess.run(
            [php, php_script],
            input=data_json.encode("utf-8"),
            stdout=subprocess.PIPE,
            stderr=subprocess.PIPE,
            timeout=60,
        )
    except Exception as e:
        return {"ok": False, "message": "Fehler beim Aufruf von PHP: " + str(e)}

    out = proc.stdout.decode("utf-8", "replace").strip()
    # generate.php gibt JSON aus; es könnte warning-vorspann geben -> json ab '{'
    start = out.find("{")
    if start > 0:
        out = out[start:]
    try:
        return json.loads(out)
    except Exception:
        return {"ok": False, "message": "Unerwartete PHP-Ausgabe: " + (out[:300] or proc.stderr.decode('utf-8','replace')[:300])}


# --- PDF-Umwandlung ---------------------------------------------------------

def convert_docx_to_pdf(docx_path):
    """Wandelt eine .docx in eine PDF (gleicher Ordner). Gibt pdf-Pfad oder None."""
    base, _ = os.path.splitext(docx_path)
    pdf_path = base + ".pdf"
    if os.path.exists(pdf_path):
        try:
            os.remove(pdf_path)
        except OSError:
            pass

    # 1) LibreOffice headless (robust, keine Word-COM-Risiken)
    soff = find_soffice()
    if soff:
        try:
            subprocess.run(
                [soff, "--headless", "--convert-to", "pdf", "--outdir", os.path.dirname(docx_path), docx_path],
                stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=120,
            )
            if os.path.isfile(pdf_path):
                return pdf_path
        except Exception:
            pass

    # 2) Microsoft Word via PowerShell COM
    word = find_word()
    if word:
        ps_script = (
            "$ErrorActionPreference='Stop';"
            "$word = New-Object -ComObject Word.Application;"
            "$word.Visible = $false;"
            "$doc = $word.Documents.Open('" + docx_path.replace("'", "''") + "');"
            "$doc.SaveAs([ref]'" + pdf_path.replace("'", "''") + "', 17);"  # 17 = wdFormatPDF
            "$doc.Close($false); $word.Quit();"
        )
        try:
            subprocess.run(["powershell", "-NoProfile", "-Command", ps_script],
                           stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=120)
            if os.path.isfile(pdf_path):
                return pdf_path
        except Exception:
            pass

    return None


# --- HTTP-Server ------------------------------------------------------------

class Handler(http.server.SimpleHTTPRequestHandler):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=APP_PUBLIC, **kwargs)

    def log_message(self, fmt, *args):
        # leise
        sys.stdout.write("[server] " + (fmt % args) + "\n")

    def _send_json(self, obj, code=200):
        data = json.dumps(obj, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(data)))
        self.send_header("Access-Control-Allow-Origin", "*")
        self.end_headers()
        self.wfile.write(data)

    def do_GET(self):
        # form_defaults.php → über PHP erzeugen und ausliefern
        if self.path.split("?")[0] == "/lib/form_defaults.php":
            php = find_php()
            if not php:
                self._send_json({"ok": False, "message": "PHP fehlt"}, 500)
                return
            script = os.path.join(APP_LIB, "form_defaults.php")
            try:
                proc = subprocess.run([php, script], stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=30)
                out = proc.stdout.decode("utf-8", "replace").strip()
                start = out.find("{")
                if start > 0:
                    out = out[start:]
                self.send_response(200)
                self.send_header("Content-Type", "application/json; charset=utf-8")
                self.end_headers()
                self.wfile.write(out.encode("utf-8"))
            except Exception as e:
                self._send_json({"ok": False, "message": str(e)}, 500)
            return

        # /ausgabe/... → Dateien (PDF/DOCX) zugreifbar machen (Download/Anzeige)
        if self.path.startswith("/ausgabe/"):
            rel = urllib.parse.unquote(self.path[len("/ausgabe/"):])
            full = os.path.normpath(os.path.join(AUSGABE, rel))
            if not full.startswith(os.path.abspath(AUSGABE)) or not os.path.isfile(full):
                self.send_error(404)
                return
            ctype = "application/pdf" if full.lower().endswith(".pdf") else "application/octet-stream"
            data = open(full, "rb").read()
            self.send_response(200)
            self.send_header("Content-Type", ctype)
            self.send_header("Content-Length", str(len(data)))
            self.end_headers()
            self.wfile.write(data)
            return

        # Normale statische Dateien aus app/public
        return super().do_GET()

    def do_POST(self):
        if self.path.split("?")[0] != "/api/generate":
            self.send_error(404)
            return
        length = int(self.headers.get("Content-Length", "0"))
        raw = self.rfile.read(length) if length else b"{}"
        try:
            payload = json.loads(raw.decode("utf-8"))
        except Exception:
            self._send_json({"ok": False, "message": "Ungültige Daten"}, 400)
            return

        mode = payload.pop("_mode", "pdf")
        res = make_docx(payload)
        if not res.get("ok"):
            self._send_json(res, 500)
            return

        docx_path = res.get("docxPath")
        docx_name = res.get("docxName", "")
        # URLs relativ zum Server
        res["docxUrl"] = "/ausgabe/" + urllib.parse.quote(docx_name)

        if mode == "pdf":
            pdf_path = convert_docx_to_pdf(docx_path)
            if pdf_path:
                res["pdfPath"] = pdf_path
                res["pdfUrl"] = "/ausgabe/" + urllib.parse.quote(os.path.basename(pdf_path))
            else:
                res["pdfPath"] = None
                res["message"] = "PDF konnte nicht automatisch erstellt werden (Word/LibreOffice nicht gefunden)."
        self._send_json(res)


def free_port(preferred=PORT):
    for p in range(preferred, preferred + 50):
        with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as s:
            if s.connect_ex(("127.0.0.1", p)) != 0:
                return p
    return 0


def main():
    os.makedirs(AUSGABE, exist_ok=True)
    if not find_php():
        print("WARNUNG: PHP wurde nicht gefunden. Das Formular öffnet trotzdem, aber \"Generieren\" braucht PHP.")
    port = free_port()
    if port == 0:
        print("Kein freier Port gefunden.")
        return 1

    server = http.server.ThreadingHTTPServer(("127.0.0.1", port), Handler)
    url = f"http://127.0.0.1:{port}/index.html"
    print("Angebots-Programm läuft:")
    print("  " + url)
    print("Beenden mit Strg+C. Fenster offen lassen, solange du es benutzt.")

    # Browser öffnen
    def open_browser():
        import webbrowser
        webbrowser.open(url)
    threading.Timer(0.8, open_browser).start()

    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nBeendet.")
        server.server_close()
    return 0


if __name__ == "__main__":
    sys.exit(main())
