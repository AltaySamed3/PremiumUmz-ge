"""
build-images.py — Bild-Pipeline für Premium Umzüge & Transporte

Erzeugt aus den Rohfotos in ``bilder-eingang/`` kuratierte, farbangleichene
WebP-Dateien für die Website.

- Zuschnitt auf ein einheitliches 4:3-Format (Hero breiter), Center-Ziel pro Bild
  per ``crop_anchor`` (0.0 = oben/links, 0.5 = Mitte, 1.0 = unten/rechts).
- Leichte Begradigung schiefer Aufnahmen (``rotate``), danach Rand-Zuschnitt.
- Farbangleich: Sättigung/Weißabgleich auf eine ruhige, neutrale Bildsprache.
- Schärfen und WebP-Export (Qualität ~82).

Ausgabe: ``assets/img/gallery/<set>-<n>.webp`` plus Hero ``hero.webp``.

Ausführung (Projektwurzel)::

    python tools/build-images.py
"""

from __future__ import annotations

import os
import sys
from dataclasses import dataclass, field

from PIL import Image, ImageEnhance, ImageFilter, ImageOps

BASE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC_DIR = os.path.join(BASE, "assets", "img", "source")
OUT_DIR = os.path.join(BASE, "assets", "img", "gallery")

SET_SIZE = (1200, 900)        # 4:3 für Leistungs-Collagen
HERO_SIZE = (1800, 1350)      # 4:3 für Hero (größer für scharfe Darstellung)
WEBP_QUALITY = 84
UPSCALE_FACTOR = 1.6          # Quelle vor Zuschnitt vergrößern (gegen Pixeligkeit)


@dataclass
class Shot:
    src: str                       # Quelldatei in assets/img/source (siehe SOURCES)
    anchor: tuple[float, float] = (0.5, 0.5)  # crop center (x, y) in 0..1
    rotate: float = 0.0            # Grad (gegen den Uhrzeigersinn), optional


@dataclass
class Output:
    name: str                      # Ausgabename ohne Endung
    size: tuple[int, int]
    shots: list[Shot] = field(default_factory=list)


# ---------------------------------------------------------------------------
# Quelldateien — sprechende Namen statt WhatsApp-Dateinamen
# ---------------------------------------------------------------------------
WHATSAPP = os.path.join("bilder-eingang")
SOURCES = os.path.join("assets", "img", "source")

# (Quelle, Zielname) — wird beim ersten Lauf nach assets/img/source kopiert
SOURCE_FILES = {
    "team-transporter": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.25.00.jpeg"),
    "kunde-privatumzug": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.24.58.jpeg"),
    "montage-schrank": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.25.01 (1).jpeg"),
    "montage-regal": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.25.01 (2).jpeg"),
    "montage-bett": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.25.01 (3).jpeg"),
    "kueche-umbau": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.24.58 (8).jpeg"),
    "kueche-fertig-team": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.25.00 (2).jpeg"),
    "kueche-spuele": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.24.58 (1).jpeg"),
    "kueche-arbeitsplatte": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.24.58 (4).jpeg"),
    "kueche-wohnraum": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.24.58 (6).jpeg"),
    "kueche-teile": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.24.58 (3).jpeg"),
    "transport-decken": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.24.58 (5).jpeg"),
    "transport-decken-2": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.24.58 (2).jpeg"),
    "transport-lkw": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.25.01.jpeg"),
    "store-aufbau": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.25.00 (1).jpeg"),
    "store-schränke": ("bilder-eingang", "WhatsApp Image 2026-12-08 at 18.25.00 (3).jpeg"),

    # --- Transporte-Set (neu aus Ordner Transporte/) -------------------------
    "transporte-wohnzimmer": ("Transporte", "file_0000000091188243a5b56f33019e389f.png"),
    "transporte-lkw": ("Transporte", "file_00000000d9e081f48ce04e959829fed0.png"),
    "transporte-kueche": ("Transporte", "premiumumzuege_20261208_181514595.jpg"),

    # --- Montage-Set (neu aus Ordner Montage/) -------------------------------
    "montage-bett-neu": ("Montage", "20261208210436665.jpg"),
    "montage-schrank-neu": ("Montage", "bild_03_2x.jpg"),
    "montage-kueche-team": ("Montage", "bild_06_4k.jpg"),
    "montage-insel-team": ("Montage", "bild_09_4k.jpg"),
}


# ---------------------------------------------------------------------------
# Kuratierte Auswahl
# ---------------------------------------------------------------------------
# Reihenfolge je Set = Anzeige-Reihenfolge (1. Bild = Fokusbild).
OUTPUTS = [
    Output("hero", HERO_SIZE, [
        Shot("team-transporter.jpeg", anchor=(0.5, 0.42)),
    ]),
    Output("privatumzug", SET_SIZE, [
        Shot("kunde-privatumzug.jpeg", anchor=(0.5, 0.46)),
        Shot("kueche-teile.jpeg", anchor=(0.5, 0.5)),
        Shot("kueche-wohnraum.jpeg", anchor=(0.5, 0.5)),
    ]),
    Output("moebelmontage", SET_SIZE, [
        Shot("montage-kueche-team.jpeg", anchor=(0.5, 0.45)),
        Shot("montage-insel-team.jpeg", anchor=(0.5, 0.45)),
        Shot("montage-bett-neu.jpeg", anchor=(0.5, 0.55)),
        Shot("montage-schrank-neu.jpeg", anchor=(0.5, 0.4)),
    ]),
    Output("transporte", SET_SIZE, [
        Shot("transporte-lkw.jpeg", anchor=(0.5, 0.5)),
        Shot("transporte-wohnzimmer.jpeg", anchor=(0.5, 0.55)),
        Shot("transporte-kueche.jpeg", anchor=(0.5, 0.5)),
        Shot("transport-decken.jpeg", anchor=(0.45, 0.5)),
    ]),
    Output("firmenumzug", SET_SIZE, [
        Shot("store-aufbau.jpeg", anchor=(0.5, 0.5)),
        Shot("store-schränke.jpeg", anchor=(0.5, 0.5)),
        Shot("montage-regal.jpeg", anchor=(0.5, 0.5)),
    ]),
]

# Video-Poster nutzt das beste Sprechbild des Teams
VIDEO_POSTER_SIZE = (960, 600)
VIDEO_POSTER_SHOT = Shot("team-transporter.jpeg", anchor=(0.5, 0.45))


def ensure_sources() -> None:
    """Kopiert die Rohfotos einmalig in assets/img/source mit sprechenden Namen."""
    os.makedirs(SOURCES, exist_ok=True)
    for target, (src_folder, src_name) in SOURCE_FILES.items():
        dst = os.path.join(SOURCES, target + ".jpeg")
        if os.path.exists(dst):
            continue
        src = os.path.join(BASE, src_folder, src_name)
        if not os.path.exists(src):
            print(f"Quelle fehlt: {src}", file=sys.stderr)
            continue
        with open(src, "rb") as f_in, open(dst, "wb") as f_out:
            f_out.write(f_in.read())


def color_balance(im: Image.Image) -> Image.Image:
    """Ruhige, neutrale Farbsprache: Sättigung zähmen, Weißabgleich mildern."""
    im = ImageEnhance.Color(im).enhance(0.88)         # weniger Bonbon-Orange
    im = ImageEnhance.Contrast(im).enhance(1.04)
    # Warmshift mildern: Blau minimal anheben gleicht Gelb-/Orange-Stich aus
    r, g, b = im.split()
    r = r.point(lambda v: int(v * 0.985))
    b = b.point(lambda v: min(255, int(v * 1.03)))
    im = Image.merge("RGB", (r, g, b))
    im = ImageEnhance.Brightness(im).enhance(1.02)
    return im


def upscale(im: Image.Image, factor: float) -> Image.Image:
    """Quelle kontrolliert hochskalieren, damit der spätere Zuschnitt scharf bleibt."""
    if factor <= 1.0:
        return im
    w, h = im.size
    return im.resize((round(w * factor), round(h * factor)), Image.Resampling.LANCZOS)


def sharp(im: Image.Image) -> Image.Image:
    """Kräftigeres Schärfen für weiche Upscale-Ergebnisse."""
    return im.filter(ImageFilter.UnsharpMask(radius=1.9, percent=125, threshold=2))


def process(src_file: str, size: tuple[int, int], shot: Shot) -> Image.Image:
    path = os.path.join(SRC_DIR, src_file)
    im = Image.open(path)
    im = ImageOps.exif_transpose(im).convert("RGB")
    im = upscale(im, UPSCALE_FACTOR)

    if shot.rotate:
        # Sichtbare Ecken vermeiden: erst etwas größer zuschneiden, dann drehen
        im = ImageOps.fit(im, size, method=Image.Resampling.LANCZOS,
                          centering=shot.anchor)
        im = im.rotate(shot.rotate, resample=Image.Resampling.BICUBIC, expand=False)
        # Nach Rotation Ränder abschneiden (Scale ~3 %), dann exakt setzen
        w, h = im.size
        pad_x = int(w * 0.035)
        pad_y = int(h * 0.035)
        im = im.crop((pad_x, pad_y, w - pad_x, h - pad_y))
        im = ImageOps.fit(im, size, method=Image.Resampling.LANCZOS)
    else:
        im = ImageOps.fit(im, size, method=Image.Resampling.LANCZOS,
                          centering=shot.anchor)

    im = color_balance(im)
    im = sharp(im)
    return im


def save_webp(im: Image.Image, name: str) -> str:
    out = os.path.join(OUT_DIR, name + ".webp")
    im.save(out, "WEBP", quality=WEBP_QUALITY, method=6)
    return out


def main() -> int:
    if not os.path.isdir(os.path.join(BASE, "bilder-eingang")):
        print("Quellordner bilder-eingang/ fehlt.", file=sys.stderr)
        return 1
    ensure_sources()
    if not os.path.isdir(SOURCES):
        print(f"Quellordner fehlt: {SOURCES}", file=sys.stderr)
        return 1
    os.makedirs(OUT_DIR, exist_ok=True)

    written = []
    for out in OUTPUTS:
        for idx, shot in enumerate(out.shots, start=1):
            im = process(shot.src, out.size, shot)
            name = out.name if out.name == "hero" else f"{out.name}-{idx}"
            written.append(save_webp(im, name))

    poster = process(VIDEO_POSTER_SHOT.src, VIDEO_POSTER_SIZE, VIDEO_POSTER_SHOT)
    written.append(save_webp(poster, "video-poster"))

    for p in written:
        print("ok", os.path.relpath(p, BASE))
    print(f"\n{len(written)} Dateien nach {os.path.relpath(OUT_DIR, BASE)} geschrieben.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
