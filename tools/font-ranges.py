#
# Created on   : Sat Dec 12 2026
# Author       : Daniel Jörg Schuppelius
# Author Uri   : https://schuppelius.org
# Filename     : font-ranges.py
# License      : GNU General Public License v3 or later
# License Uri  : http://www.gnu.org/licenses/gpl.html
#
# Teilt die Seitenschrift nach Zeichenbereichen auf: Aus jeder TTF-Datei in tools/font-ranges.json
# entsteht je Bereich eine WOFF2-Datei (ElMessiri-Regular.ttf -> ElMessiri-Regular-latin.woff2,
# ElMessiri-Regular-ext.woff2). Das Stylesheet nennt zu jeder Datei ihren Bereich (unicode-range),
# der Browser laedt dann nur die Dateien, deren Zeichen auf der Seite vorkommen - eine deutsche
# Seite also nur "latin". Es geht kein Zeichen verloren: Das Skript bricht ab, wenn ein Zeichen
# der Schrift in keinem Bereich liegt. Die vollstaendigen Dateien (.ttf, .woff2) bleiben liegen.
#
# Nur noetig, wenn eine Schrift dazukommt oder sich die Bereiche aendern - die erzeugten Dateien
# sind eingecheckt. Voraussetzung: Python 3 mit fonttools und brotli
#   python3 -m venv .venv && .venv/bin/pip install fonttools brotli
#   .venv/bin/python tools/font-ranges.py
# Danach die Bereiche in assets/css/fonts/site_font-faces.css und local-families.css (El Messiri
# unter ihrem Google-Namen, dieselben Dateien) nachziehen;
# tests/font-faces.test.mjs vergleicht Stylesheet, Bereiche und Dateien.

import json
import sys
from pathlib import Path

from fontTools import subset
from fontTools.ttLib import TTFont

ROOT = Path(__file__).resolve().parent.parent
CONFIG = json.loads((ROOT / "tools" / "font-ranges.json").read_text(encoding="utf-8"))


def codepoints(ranges: str) -> set[int]:
    """ "U+0000-024F, U+20AC" -> Menge der Codepunkte """
    found: set[int] = set()
    for part in ranges.split(","):
        first, _, last = part.strip().removeprefix("U+").partition("-")
        found.update(range(int(first, 16), int(last or first, 16) + 1))
    return found


def main() -> int:
    areas = {name: codepoints(ranges) for name, ranges in CONFIG["ranges"].items()}
    names = list(areas)
    for i, one in enumerate(names):
        for other in names[i + 1:]:
            if areas[one] & areas[other]:
                print(f"Bereiche {one} und {other} ueberschneiden sich", file=sys.stderr)
                return 1

    for relative in CONFIG["fonts"]:
        source = ROOT / relative
        in_font = set(TTFont(source).getBestCmap())
        missing = in_font - set().union(*areas.values())
        if missing:
            print(f"{relative}: Zeichen in keinem Bereich: " + " ".join(f"U+{cp:04X}" for cp in sorted(missing)), file=sys.stderr)
            return 1

        for name, wanted in areas.items():
            target = source.with_name(f"{source.stem}-{name}.woff2")
            options = subset.Options()
            options.flavor = "woff2"
            options.layout_features = ["*"]  # Ligaturen, Kerning und die arabischen Formen bleiben
            options.name_IDs = ["*"]
            options.notdef_outline = True
            font = subset.load_font(str(source), options)
            subsetter = subset.Subsetter(options)
            subsetter.populate(unicodes=sorted(wanted & in_font))
            subsetter.subset(font)
            subset.save_font(font, str(target), options)
            print(f"{target.relative_to(ROOT)}: {len(wanted & in_font)} Zeichen, {target.stat().st_size} Bytes")
    return 0


if __name__ == "__main__":
    sys.exit(main())
