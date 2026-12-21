/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : submenu-side.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Hauptmenue: auf welcher Seite die Untermenues einer Spalte aufklappen (submenuSide in assets/js/theme.js). Keine
 * Ebene darf ueber einer davor liegen; passt neben die Spalte nichts mehr, klappen sie in der Liste auf (.is-inline).
 * Dazu: Was das Skript setzt, muss layout.css kennen, und in einer Liste geht der offene Bereich nicht schon zu, wenn
 * der Fokus zum naechsten Pfeil wandert - der rutschte sonst zwischen Druecken und Loslassen der Maustaste weg.
 * Aufruf: node tests/submenu-side.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const lies = (file) => readFileSync(new URL(`../${file}`, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const theme = lies("assets/js/theme.js");
const layout = lies("src/css/layout.css");
const glass = lies("src/css/glass.css");
let failed = 0;
let passed = 0;
const check = (name, actual, expected) => {
    if (actual === expected) return void passed++;
    failed++;
    console.log(`FEHLER: ${name}\n  erwartet: ${JSON.stringify(expected)}\n  erhalten: ${JSON.stringify(actual)}`);
};

const source = theme.match(/\n {4}(function submenuSide\([\s\S]*?\n {4}\})\n/)?.[1];
if (!source) {
    console.log("FEHLER: submenuSide steht nicht in assets/js/theme.js");
    process.exit(1);
}
const side = new Function(`${source}; return submenuSide;`)();

check("Rechts passt alles", side([246, 246, 358], 900, 900), "right");
check("Rechts passt nur ein Teil, links alles (1920 px)", side([246, 246, 358], 1084, 580), "left");
check("Auf beiden Seiten gleich viele Ebenen: rechts", side([246, 246, 358], 700, 560), "right");
check("Genau passend", side([246], 0, 246), "right");
check("Ein Pixel zu wenig", side([246], 0, 245), "");
check("Tiefere Spalte, die Seite der Spalte davor ist gesperrt (0)", side([358], 400, 0), "left");
check("Kein Platz auf der freien Seite: in der Liste", side([358], 300, 0), "");
check("Eine schmale Ebene hinter einer breiten zaehlt nicht mit", side([358, 100], 200, 300), "");

for (const name of ["is-scroll", "is-inline"]) {
    check(`Klasse ${name}: gesetzt und gestaltet`, theme.includes(`"${name}"`) && layout.includes(`.sub-menu.${name}`), true);
}
check("Untermenues in der Liste haben keine eigene Flaeche", glass.includes(".sub-menu:not(.is-inline) .sub-menu"), true);

check("Fokus innerhalb einer Liste schliesst nichts", /addEventListener\("focusout"[\s\S]{0,300}?li\.closest\("\.sub-menu\.is-inline"\) \?\? li\)\.contains\(event\.relatedTarget\)/.test(theme), true);

console.log(failed ? `submenu-side: ${failed} Fehler, ${passed} bestanden` : `submenu-side: ${passed} Pruefungen bestanden`);
process.exit(failed ? 1 : 0);
