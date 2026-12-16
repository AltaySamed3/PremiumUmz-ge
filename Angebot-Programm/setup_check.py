#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
setup_check.py — prüft die Voraussetzungen für das Angebots-Programm.

Prüft:
  - Python (läuft schon, da dieses Skript läuft)
  - PHP-CLI (php) im PATH oder typische XAMPP-Pfade
  - Microsoft Word / LibreOffice (für die PDF-Umwandlung)
  - Schreibrechte für den Ordner „ausgabe/"

Gibt einen Klartext-Status aus und Exit-Code 0 (alles ok) / 1 (etwas fehlt).
"""

import os
import shutil
import sys

BASE = os.path.dirname(os.path.abspath(__file__))


def find_php():
    php = shutil.which("php")
    if php:
        return php
    candidates = [
        r"C:\xampp\php\php.exe",
        r"C:\Xampp\php\php.exe",
        r"C:\Program Files\PHP\php.exe",
        r"C:\Php\php.exe",
        r"C:\laragon\bin\php\php.exe",
    ]
    for c in candidates:
        if os.path.isfile(c):
            return c
    return None


def find_word():
    for root in (os.environ.get("ProgramFiles", r"C:\Program Files"),
                 os.environ.get("ProgramFiles(x86)", r"C:\Program Files (x86)")):
        p = os.path.join(root, "Microsoft Office", "root", "Office16", "WINWORD.EXE")
        if os.path.isfile(p):
            return p
        # Office-Versionen können woanders liegen; suche grob
        office = os.path.join(root, "Microsoft Office")
        if os.path.isdir(office):
            for dp, _, files in os.walk(office):
                if "WINWORD.EXE" in files:
                    return os.path.join(dp, "WINWORD.EXE")
    return None


def find_soffice():
    sof = shutil.which("soffice")
    if sof:
        return sof
    candidates = [
        r"C:\Program Files\LibreOffice\program\soffice.exe",
        r"C:\Program Files (x86)\LibreOffice\program\soffice.exe",
    ]
    for c in candidates:
        if os.path.isfile(c):
            return c
    return None


def main():
    print("=== Voraussetzungen prüfen ===")
    ok = True

    php = find_php()
    print(("  PHP      : " + php) if php else "  PHP      : FEHLT! Bitte PHP installieren (z. B. XAMPP) und „php“ im PATH haben.")
    if not php:
        ok = False

    word = find_word()
    soff = find_soffice()
    print(("  Word     : " + word) if word else "  Word     : nicht gefunden (optional, für automatische PDF)")
    print(("  LibreOffice: " + soff) if soff else "  LibreOffice: nicht gefunden (optional, Alternative zu Word)")
    if not word and not soff:
        print("  → Ohne Word/LibreOffice entsteht nur die Word-Datei (.docx); die PDF muss manuell erstellt werden.")

    ausgabe = os.path.join(BASE, "ausgabe")
    try:
        os.makedirs(ausgabe, exist_ok=True)
        test = os.path.join(ausgabe, ".write_test")
        with open(test, "w", encoding="utf-8") as f:
            f.write("ok")
        os.remove(test)
        print("  ausgabe/ : beschreibbar")
    except Exception as e:
        print("  ausgabe/ : NICHT beschreibbar (" + str(e) + ")")
        ok = False

    print("==============================")
    if ok:
        print("Alles Wesentliche vorhanden.")
    else:
        print("Es fehlt noch etwas – siehe Meldungen oben / README.")
    return 0 if ok else 1


if __name__ == "__main__":
    sys.exit(main())
