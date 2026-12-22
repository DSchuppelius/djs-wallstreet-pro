#
# Created on   : Tue Dec 22 2026
# Author       : Daniel Jörg Schuppelius
# Author Uri   : https://schuppelius.org
# Filename     : site-fonts.py
# License      : GNU General Public License v3 or later
# License Uri  : http://www.gnu.org/licenses/gpl.html
#
# Baut die Seitenschriften, die in functions/font/site-fonts.json einen Abschnitt "build" haben.
# Die anderen Eintraege der Liste stammen aus der Zeit vor diesem Werkzeug und bleiben, wie sie sind.
# Jede Quelle ist an einen festen Stand gebunden, ihre sha256 wird geprueft.
#
# Je Schrift und Staerke aus "weights" (300 bis 700) entstehen im Ordner assets/css/fonts/<kuerzel>/
#   - <file>-<Staerke>.ttf: alle Zeichen - fuer das Vorschaubild zum Teilen (GD liest nur TTF)
#   - WOFF2 nach Zeichenbereich (unicode-range): Der Browser laedt nur die Teile, deren Zeichen auf
#     der Seite vorkommen. Jeder Bereich nennt genau die Zeichen seiner Datei, der Teil mit den
#     lateinischen Grossbuchstaben steht vorn (er wird vorab geladen, functions/scripts/scripts.php).
#   - OFL.txt: die Lizenz der Schrift (SIL Open Font License, muss beiliegen)
# Zwei Arten von Quellen:
#   - "variable" (eine variable Schrift, Achsen ausser wght fest nach "axes") oder "static" (je
#     Staerke eine Datei): Das Werkzeug schneidet daraus feste Schriften (ohne Hinting, ueberlappende
#     Konturen zusammengefuehrt) und teilt sie in "latin" (Bereich latin aus tools/font-ranges.json)
#     und "ext" (alle uebrigen Zeichen der Schrift). Geht nur bei Schriften ohne "Reserved Font
#     Name": Die OFL verbietet veraenderten Fassungen den reservierten Namen (OFL-FAQ 2.5, 2.6).
#   - "prebuilt": Der Hersteller liefert TTF und geteilte WOFF2 selbst (IBM Plex). Die Dateien
#     kommen unveraendert ins Theme, die Bereiche liest das Werkzeug aus den WOFF2.
# Dazu je Schrift assets/css/fonts/<stylesheet> ("SiteFont" je Staerke, die alten Familiennamen
# SiteFontLight usw., die Ersatzschriften in den Massen der Schrift) und in local-families.css
# der Block zwischen den Markierungen: die Schriften unter ihrem eigenen Namen (400 und 700).
# Dateien im Ordner einer Schrift, die nicht mehr entstehen, loescht das Werkzeug.
#
# Ersatzschrift ("SiteFont Fallback" = Arial, "SiteFont Fallback Roboto"): size-adjust ist das
# Verhaeltnis der Breiten eines deutschen Mustertexts (SAMPLE) in der Seitenschrift (400) und in
# der Systemschrift, ascent/descent/line-gap-override die Werte aus hhea durch size-adjust. Arial
# misst das Werkzeug an Arimo (gleiche Laufweiten, frei), Roboto an der Datei im Theme.
#
# Aufruf (Python 3.10+ mit fonttools, brotli und skia-pathops):
#   python3 -m venv .venv && .venv/bin/pip install fonttools brotli skia-pathops
#   .venv/bin/python tools/site-fonts.py [kuerzel ...] [--cache ORDNER]
# Ohne Kuerzel baut es alle Schriften mit "build". Geladene Quellen bleiben im Zwischenspeicher
# (Vorgabe: Temp-Ordner des Systems). Gleiche Quellen ergeben dieselben Dateien, Byte fuer Byte.
# tests/font-faces.test.mjs prueft Stylesheets, Dateien und Bereiche gegen die TTF.

import argparse
import hashlib
import io
import json
import re
import sys
import tempfile
import urllib.request
from pathlib import Path

from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

ROOT = Path(__file__).resolve().parent.parent
LIST = ROOT / "functions" / "font" / "site-fonts.json"
RANGES = ROOT / "tools" / "font-ranges.json"
FONTS = ROOT / "assets" / "css" / "fonts"
FAMILIES = FONTS / "local-families.css"
BEGIN = "/* Anfang: erzeugt von tools/site-fonts.py - nicht von Hand aendern */"
END = "/* Ende: tools/site-fonts.py */"

# Arial-Laufweiten: Arimo (google/fonts, ofl/arimo) - metrisch gleich Arial, frei verfuegbar
ARIMO = {
    "url": "https://raw.githubusercontent.com/google/fonts/ba5b6e57f9ba58c967fbe54dafb5eaa12fcc77c9/ofl/arimo/Arimo%5Bwght%5D.ttf",
    "sha256": "e43898b143ec826ac8cb4034816458a7047fbe0836558de2a1f8c6223ae3e0ca",
}
ROBOTO = FONTS / "roboto" / "Roboto-Regular.ttf"
FALLBACKS = [
    ("SiteFont Fallback", 'local("Arial"), local("Helvetica Neue"), local("Helvetica"), local("Liberation Sans"), local("Arimo")', "arial"),
    ("SiteFont Fallback Roboto", 'local("Roboto"), local("Roboto Regular")', "roboto"),
]
# Deutscher Mustertext wie auf den Seiten: Beitrag, Tool-Beschreibung, Werte mit Einheiten
SAMPLE = (
    "Ich arbeite seit Jahren als IT-Dienstleister und Microsoft Partner. Microsoft 365 ist in diesem "
    "Kontext kein Experiment und kein Komfort-Tool, sondern zentrale Geschäftsgrundlage: "
    "E-Mail-Kommunikation, administrativer Zugriff auf Kundentenants, Partnerstatus sowie der Vertrieb "
    "und die Verlängerung von Lizenzen und Abonnements hängen unmittelbar daran. "
    "Mit diesem Skriptgenerator könnt ihr euren 3D-Drucker bzw. euren Extruder kalibrieren "
    "(E-Steps-Kalibrierung). Hierfür benötigt ihr erstmal eine Konsole zu eurem 3D-Drucker. "
    "Treppe planen auf einer Seite: neun Formen von gerade bis Sambatreppe, mit Regeln, Deckenöffnung, "
    "Wangen, Geländer und Zeichnungen in 3D. Geschosshöhe 2750 mm, 15 Steigungen à 183,3 mm, "
    "Neigung 34,8°, Schrittmaß 630 mm. Übersicht für das ganze Portfolio – Größe, Maße & Gewicht."
)
# Alte Familiennamen (vor 3.0): Name -> Staerke, deren Datei sie unter font-weight 400 zeigen
ALIASES = [("SiteFontLight", 300), ("SiteFontMedium", 500), ("SiteFontSemi", 600), ("SiteFontBold", 700)]
# Diese Merkmale bleiben in den WOFF2 (Vorgabe von fontTools plus Ziffern und Hoch-/Tiefstellung -
# das Theme nutzt tabular-nums und lining-nums); die TTF behaelt alle
WEB_FEATURES = subset.Options().layout_features + ["tnum", "lnum", "pnum", "onum", "zero", "case", "sups", "subs", "sinf", "ordn"]


def codepoints(ranges: str) -> set[int]:
    """ "U+0000-024F, U+20AC" -> Menge der Codepunkte """
    found: set[int] = set()
    for part in ranges.split(","):
        first, _, last = part.strip().removeprefix("U+").partition("-")
        found.update(range(int(first, 16), int(last or first, 16) + 1))
    return found


def unicode_range(points: set[int]) -> str:
    """ Codepunkte -> "U+0370-0373, U+0376" (lueckenlose Folgen als Bereich) """
    parts: list[str] = []
    ordered = sorted(points)
    start = prev = ordered[0]
    for cp in ordered[1:] + [None]:
        if cp is not None and cp == prev + 1:
            prev = cp
            continue
        parts.append(f"U+{start:04X}" if start == prev else f"U+{start:04X}-{prev:04X}")
        if cp is not None:
            start = prev = cp
    return ", ".join(parts)


def fetch(source: dict, cache: Path) -> bytes:
    """ Datei laden oder aus dem Zwischenspeicher nehmen - nur mit passender sha256 """
    target = cache / source["sha256"]
    if target.exists():
        data = target.read_bytes()
    else:
        request = urllib.request.Request(source["url"], headers={"User-Agent": "site-fonts.py"})
        with urllib.request.urlopen(request, timeout=60) as response:
            data = response.read()
    digest = hashlib.sha256(data).hexdigest()
    if digest != source["sha256"]:
        raise SystemExit(f"{source['url']}: sha256 {digest}, erwartet {source['sha256']}")
    target.write_bytes(data)
    return data


def static_instance(data: bytes, weight: int, axes: dict) -> TTFont:
    """ Feste Schrift in der Staerke weight aus einer variablen; andere Achsen auf axes oder Vorgabe """
    font = TTFont(io.BytesIO(data))
    where = {axis.axisTag: axes.get(axis.axisTag, axis.defaultValue) for axis in font["fvar"].axes}
    where["wght"] = weight
    return instancer.instantiateVariableFont(font, where, overlap=instancer.OverlapMode.REMOVE)


def set_names(font: TTFont, family: str, style: str, weight: int) -> None:
    """ Namen wie bei festen Schriften ueblich: Familie + Staerke, Regular und Bold als Grundpaar """
    ribbi = style in ("Regular", "Bold")
    postscript = family.replace(" ", "") + "-" + style
    table = font["name"]
    for name_id in (1, 2, 3, 4, 6, 16, 17, 21, 22, 25):
        table.removeNames(nameID=name_id)
    names = {
        1: family if ribbi else f"{family} {style}",
        2: style if ribbi else "Regular",
        3: postscript,
        4: f"{family} {style}",
        6: postscript,
    }
    if not ribbi:
        names.update({16: family, 17: style})
    for name_id, text in names.items():
        table.setName(text, name_id, 3, 1, 0x409)
    font["OS/2"].usWeightClass = weight
    selection = font["OS/2"].fsSelection & ~(1 | 1 << 5 | 1 << 6)  # kursiv, fett, normal aus
    font["OS/2"].fsSelection = selection | (1 << 5 if style == "Bold" else 1 << 6 if style == "Regular" else 0)
    font["head"].macStyle = 1 if style == "Bold" else 0
    if "STAT" in font:
        del font["STAT"]


def to_bytes(font: TTFont) -> bytes:
    buffer = io.BytesIO()
    font.recalcTimestamp = False
    font.save(buffer)
    return buffer.getvalue()


def save_subset(font: TTFont, unicodes: set[int], target: Path, flavor: str | None) -> None:
    """ Kopie der Schrift mit genau diesen Zeichen (dazu Glyphen, die Ligaturen usw. erreichen) """
    copy = TTFont(io.BytesIO(to_bytes(font)))
    copy.recalcTimestamp = False
    opts = subset.Options()
    opts.flavor = flavor
    opts.notdef_outline = True
    opts.hinting = False
    if flavor is None:  # TTF: alles behalten, was die Schrift kann
        opts.layout_features = ["*"]
        opts.name_IDs = ["*"]
        opts.name_languages = ["*"]
    else:  # WOFF2: Merkmale fuer Webseiten, Namen mit Copyright (Lizenz liegt als OFL.txt bei)
        opts.layout_features = WEB_FEATURES
    subsetter = subset.Subsetter(opts)
    subsetter.populate(unicodes=sorted(unicodes))
    subsetter.subset(copy)
    copy.flavor = flavor
    copy.save(str(target))


def width(font: TTFont) -> float:
    """ Breite des Mustertexts in em """
    cmap = font.getBestCmap()
    advances = font["hmtx"]
    missing = sorted({ch for ch in SAMPLE if ord(ch) not in cmap})
    if missing:
        raise SystemExit(f"Mustertext: Zeichen fehlen in der Schrift: {''.join(missing)}")
    return sum(advances[cmap[ord(ch)]][0] for ch in SAMPLE) / font["head"].unitsPerEm


def fallback_faces(regular: TTFont, references: dict[str, float]) -> str:
    upm = regular["head"].unitsPerEm
    hhea = regular["hhea"]
    own = width(regular)
    blocks = []
    for family, local, reference in FALLBACKS:
        adjust = own / references[reference]
        blocks.append(
            "@font-face {\n"
            f'    font-family: "{family}";\n'
            f"    src: {local};\n"
            f"    size-adjust: {adjust * 100:.2f}%;\n"
            f"    ascent-override: {hhea.ascent / upm / adjust * 100:.2f}%;\n"
            f"    descent-override: {abs(hhea.descent) / upm / adjust * 100:.2f}%;\n"
            f"    line-gap-override: {hhea.lineGap / upm / adjust * 100:.2f}%;\n"
            "}\n"
        )
    return "\n".join(blocks)


def face(family: str, weight: int, woff2: str, ttf: str, ranges: str) -> str:
    return (
        "@font-face {\n"
        f'    font-family: "{family}";\n'
        "    font-style: normal;\n"
        f"    font-weight: {weight};\n"
        f"    src: url('{woff2}') format('woff2'), url('{ttf}') format('truetype');\n"
        "    font-display: swap;\n"
        f"    unicode-range: {ranges};\n"
        "}\n"
    )


def cut(recipe: dict, value: str, style: str, name: str, latin: set[int], folder: Path,
        stem: str, cache: Path) -> list[tuple[str, set[int]]]:
    """ Feste Schrift schneiden, TTF und WOFF2 (latin, ext) schreiben; Rueckgabe: [(Datei, Zeichen)] """
    weight = int(value)
    if "variable" in recipe:
        font = static_instance(fetch(recipe["variable"], cache), weight, recipe.get("axes", {}))
        set_names(font, name, style, weight)
    else:
        font = TTFont(io.BytesIO(fetch(recipe["static"][value], cache)))
        if font["OS/2"].usWeightClass != weight:
            raise SystemExit(f"{stem}: Datei hat Staerke {font['OS/2'].usWeightClass}, erwartet {weight}")
    font.recalcTimestamp = False
    cmap = set(font.getBestCmap())
    save_subset(font, cmap, folder / f"{stem}.ttf", None)
    parts = []
    for area, points in (("latin", cmap & latin), ("ext", cmap - latin)):
        if points:
            save_subset(font, points, folder / f"{stem}-{area}.woff2", "woff2")
            parts.append((f"{stem}-{area}.woff2", points))
    return parts


def prebuilt(recipe: dict, value: str, folder: Path, stem: str, cache: Path) -> list[tuple[str, set[int]]]:
    """ TTF und geteilte WOFF2 des Herstellers unveraendert uebernehmen; Rueckgabe: [(Datei, Zeichen)] """
    source = recipe["prebuilt"]
    ttf = fetch({"url": source["ttf"] + f"{stem}.ttf", "sha256": source["sha256"][f"{stem}.ttf"]}, cache)
    weight = TTFont(io.BytesIO(ttf))["OS/2"].usWeightClass
    if weight != int(value):
        raise SystemExit(f"{stem}.ttf: Staerke {weight}, erwartet {value}")
    (folder / f"{stem}.ttf").write_bytes(ttf)
    parts = []
    for part in source["parts"]:
        file = f"{stem}-{part}.woff2"
        data = fetch({"url": source["woff2"] + file, "sha256": source["sha256"][file]}, cache)
        (folder / file).write_bytes(data)
        parts.append((file, set(TTFont(io.BytesIO(data)).getBestCmap())))
    return parts


def build(slug: str, entry: dict, weights: dict[str, str], latin: set[int], cache: Path,
          references: dict[str, float]) -> list[str]:
    """ Dateien und Stylesheet einer Schrift; Rueckgabe: ihr Block fuer local-families.css """
    recipe = entry["build"]
    folder = FONTS / slug
    folder.mkdir(exist_ok=True)
    written = {"OFL.txt"}
    (folder / "OFL.txt").write_bytes(fetch(recipe["license"], cache))

    files: dict[int, dict] = {}  # Staerke -> TTF und [(WOFF2, unicode-range)]
    for value, style in weights.items():
        stem = f"{recipe['file']}-{style}"
        if "prebuilt" in recipe:
            parts = prebuilt(recipe, value, folder, stem, cache)
        else:
            parts = cut(recipe, value, style, entry["name"], latin, folder, stem, cache)
        ttf = TTFont(folder / f"{stem}.ttf")
        in_ttf = set(ttf.getBestCmap())
        seen: set[int] = set()
        for file, points in parts:
            if points & seen or not points <= in_ttf:
                raise SystemExit(f"{file}: Bereich ueberschneidet sich mit einem anderen Teil oder fehlt in der TTF")
            seen |= points
        # Der Teil mit "A" zuerst: ihn laedt scripts.php vorab
        parts.sort(key=lambda part: ord("A") not in part[1])
        if ord("A") not in parts[0][1]:
            raise SystemExit(f"{stem}: kein Teil enthaelt lateinische Buchstaben")
        written |= {f"{stem}.ttf"} | {file for file, _ in parts}
        files[int(value)] = {
            "ttf": f"{slug}/{stem}.ttf",
            "parts": [(f"{slug}/{file}", unicode_range(points)) for file, points in parts],
            "font": ttf,
        }
        for file, points in parts:
            print(f"{slug}/{file}: {len(points)} Zeichen, {(folder / file).stat().st_size} Bytes")
    if 400 not in files:
        raise SystemExit(f"{slug}: ohne Staerke 400 keine Masse fuer die Ersatzschrift")
    for stale in sorted(path for path in folder.iterdir() if path.name not in written):
        print(f"{slug}/{stale.name}: entsteht nicht mehr, geloescht")
        stale.unlink()

    origin = (
        " * Die Dateien sind unveraendert die des Herstellers; jeder Teil nennt genau seine Zeichen.\n"
        if "prebuilt" in recipe else
        ' * Jede Staerke liegt nach Zeichenbereich in "latin" (lateinische Buchstaben, Ziffern,\n'
        ' * Satzzeichen) und "ext" (alle uebrigen Zeichen dieser Schrift); jeder Teil nennt genau seine Zeichen.\n'
    )
    sheet = [
        "/*\n"
        f" * Seitenschrift {entry['name']} ({slug}) - erzeugt von tools/site-fonts.py aus\n"
        " * functions/font/site-fonts.json, nicht von Hand aendern. WOFF2 zuerst, TTF fuer das Vorschaubild.\n"
        ' * "SiteFont" ist eine Familie mit echten Staerken; font-weight waehlt die Datei.\n'
        " *\n"
        + origin +
        " * Der Browser laedt nur die Teile, deren Zeichen auf der Seite vorkommen. Der lateinische Teil\n"
        " * steht je Staerke vorn: Die erste Datei der normalen Staerke wird vorab geladen\n"
        " * (functions/scripts/scripts.php).\n"
        " */\n"
    ]
    for weight, info in files.items():
        sheet += [face("SiteFont", weight, woff2, info["ttf"], ranges) for woff2, ranges in info["parts"]]
    sheet.append("\n/* Alte Familiennamen (vor 3.0) - fuer gespeicherte Inhalte und Plugins */\n")
    for family, weight in ALIASES:
        info = files[weight]
        sheet += [face(family, 400, woff2, info["ttf"], ranges) for woff2, ranges in info["parts"]]
    sheet.append(
        "/*\n"
        " * Ersatzschrift in den Massen der Seitenschrift: Bis die Seitenschrift geladen ist, zeigt der\n"
        " * Browser eine Systemschrift - mit anderer Laufweite und Zeilenhoehe, sodass beim Wechsel Zeilen\n"
        " * umbrechen und alles darunter verrutscht. Diese beiden Familien nehmen Arial bzw. Roboto\n"
        " * (Android) und strecken sie auf Laufweite und Zeilenhoehe der Seitenschrift (berechnet aus den\n"
        " * Schriftdateien). Fehlt die Systemschrift, ist die Familie ungueltig und die naechste gilt.\n"
        " */\n" + fallback_faces(files[400]["font"], references)
    )
    write_crlf(FONTS / entry["stylesheet"], "\n".join(sheet))
    print(f"{(FONTS / entry['stylesheet']).relative_to(ROOT)} geschrieben")

    return [face(entry["name"], weight, woff2, files[weight]["ttf"], ranges)
            for weight in (400, 700) for woff2, ranges in files[weight]["parts"]]


def existing_family_blocks(slug: str, entry: dict) -> list[str]:
    """ Block einer nicht neu gebauten Schrift aus ihrem Stylesheet (400 und 700 von "SiteFont") """
    path = FONTS / entry["stylesheet"]
    if not path.exists():
        raise SystemExit(f"{slug}: Stylesheet fehlt - ganz bauen: tools/site-fonts.py {slug}")
    css = path.read_text(encoding="utf-8").replace("\r\n", "\n")
    blocks = []
    for weight in (400, 700):
        for block in re.findall(r"@font-face \{\n[^}]*\}\n", css):
            if 'font-family: "SiteFont";' in block and f"font-weight: {weight};" in block:
                blocks.append(block.replace('"SiteFont"', f'"{entry["name"]}"'))
    return blocks


def write_crlf(path: Path, text: str) -> None:
    path.write_bytes(text.replace("\r\n", "\n").replace("\n", "\r\n").encode("utf-8"))


def update_families(blocks: list[str]) -> None:
    """ Block zwischen BEGIN und END in local-families.css ersetzen (oder anhaengen) """
    text = FAMILIES.read_bytes().decode("utf-8").replace("\r\n", "\n")
    generated = (
        BEGIN + "\n"
        "/* Die Seitenschriften aus functions/font/site-fonts.json unter ihrem eigenen Namen, mit denselben\n"
        "   Dateien wie ihr site_font-faces_*.css (ist sie Seitenschrift, laedt der Browser sie nur einmal). */\n\n"
        + "\n".join(blocks) + END + "\n"
    )
    if BEGIN in text:
        head, _, rest = text.partition(BEGIN)
        _, _, tail = rest.partition(END + "\n")
        text = head + generated + tail
    else:
        text = text.rstrip("\n") + "\n\n" + generated
    write_crlf(FAMILIES, text)


def main() -> int:
    parser = argparse.ArgumentParser(description="Seitenschriften aus functions/font/site-fonts.json bauen")
    parser.add_argument("slugs", nargs="*", help="nur diese Schriften (Vorgabe: alle mit build)")
    parser.add_argument("--cache", type=Path, default=Path(tempfile.gettempdir()) / "djs-site-fonts")
    args = parser.parse_args()
    args.cache.mkdir(parents=True, exist_ok=True)

    plan = json.loads(LIST.read_text(encoding="utf-8"))
    latin = codepoints(json.loads(RANGES.read_text(encoding="utf-8"))["ranges"]["latin"])
    references = {
        "arial": width(instancer.instantiateVariableFont(TTFont(io.BytesIO(fetch(ARIMO, args.cache))), {"wght": 400})),
        "roboto": width(TTFont(ROBOTO)),
    }
    built = {slug: entry for slug, entry in plan["fonts"].items() if "build" in entry}
    unknown = [slug for slug in args.slugs if slug not in built]
    if unknown:
        print("Ohne build in site-fonts.json: " + ", ".join(unknown), file=sys.stderr)
        return 1

    blocks: list[str] = []
    for slug, entry in built.items():
        if args.slugs and slug not in args.slugs:
            # local-families.css nennt alle - die anderen aus ihrem vorhandenen Stylesheet
            blocks += existing_family_blocks(slug, entry)
        else:
            blocks += build(slug, entry, plan["weights"], latin, args.cache, references)
    update_families(blocks)
    print(f"{FAMILIES.relative_to(ROOT)} geschrieben")
    return 0


if __name__ == "__main__":
    sys.exit(main())
