/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : icon-box.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Grundregel der Symbole (Material Icons, src/css/base.css): Bis die Schrift geladen
 * ist, darf das Ersatzwort ("home_work") nicht breiter sein als das Symbol - sonst rueckt alles
 * daneben nach. Das leistet contain: inline-size mit min-width: 1em. Eine feste Breite oder Hoehe
 * darf die Regel nicht setzen: Sie hob auf, was Bausteine selbst vorgeben - von 3.60.1 bis 3.63.0
 * standen die Symbole im Feld der Buttons oben statt in der Mitte (inset-block: 0 wirkte nicht mehr)
 * und in der Barrierefreiheits-Leiste neben der Mitte. Aufruf: node tests/icon-box.test.mjs
 * (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// Deklarationen einer Regel als Map; die Regel steht genau so (Selektorliste ueber drei Zeilen)
const deklarationen = (css, selektor) => {
    const start = css.indexOf(selektor);
    if (start === -1) return null;
    const block = css.slice(css.indexOf("{", start) + 1, css.indexOf("}", start));
    const map = new Map();
    for (const zeile of block.replace(/\/\*[\s\S]*?\*\//g, "").split(";")) {
        const i = zeile.indexOf(":");
        if (i > 0) map.set(zeile.slice(0, i).trim(), zeile.slice(i + 1).trim());
    }
    return map;
};

const quelle = deklarationen(lies("src/css/base.css"), ".material-symbols-outlined,\n    .material-icons,\n    .material-icons-outlined {");
pruefe(quelle, "src/css/base.css: Grundregel der Symbole nicht gefunden");
if (quelle) {
    pruefe(quelle.get("contain") === "inline-size", "base.css: Symbole brauchen contain: inline-size (Ersatzwort zaehlt nicht zur Breite)");
    pruefe(quelle.get("min-width") === "1em", "base.css: Symbole brauchen min-width: 1em");
    pruefe(quelle.get("line-height") === "1", "base.css: Symbole brauchen line-height: 1 (ergibt die Hoehe von 1em)");
    pruefe(quelle.get("overflow") === "clip", "base.css: Symbole brauchen overflow: clip (Ersatzwort abschneiden, kein Scrollbereich)");
    pruefe(quelle.get("display") === "inline-block", "base.css: Symbole brauchen display: inline-block");
    for (const feste of ["width", "height", "inline-size", "block-size", "max-width", "max-height"]) {
        pruefe(!quelle.has(feste), `base.css: Grundregel der Symbole darf kein ${feste} setzen - Bausteine geben die Groesse selbst vor (Feld im Button, Raster)`);
    }
}

// Der Build enthaelt dieselbe Regel (minifiziert); npm run check prueft ausserdem, dass er frisch ist
const gebaut = lies("assets/dist/theme.css").match(/\.material-icons-outlined\{([^}]*)\}/);
pruefe(gebaut, "assets/dist/theme.css: Grundregel der Symbole nicht gefunden");
if (gebaut) {
    pruefe(/(^|;)contain:inline-size(;|$)/.test(gebaut[1]) && /(^|;)min-width:1em(;|$)/.test(gebaut[1]), "theme.css: contain/min-width der Symbole fehlen");
    pruefe(!/(^|;)(width|height):/.test(gebaut[1]), "theme.css: feste Breite oder Hoehe in der Grundregel der Symbole");
}

// Das Feld der Buttons streckt das Symbol auf die volle Hoehe und zentriert es dort
const feld = deklarationen(lies("src/css/plugins.css"), ".btn-primary:not(.btn-ghost, .btn-outline, .btn-soft, .btn-link, .btn-circle, .btn-square, .join-item) > .material-icons,\n.comment-reply-link > .material-icons {");
pruefe(feld && feld.get("inset-block") === "0" && feld.get("align-items") === "center", "plugins.css: Feld der Buttons muss das Symbol strecken (inset-block: 0) und zentrieren");

if (fehler.length) {
    console.error("icon-box.test.mjs:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("icon-box.test.mjs: ok (Grundregel und Feld der Buttons)");
