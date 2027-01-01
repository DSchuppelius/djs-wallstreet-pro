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
import { cssRegeln, spezifitaet, vergleich } from "./css-regeln.mjs";

const lies = (file) => readFileSync(new URL(`../${file}`, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const theme = lies("assets/js/theme.js");
const layout = lies("src/css/layout.css");
const glass = lies("src/css/glass.css");
let failed = 0;
let passed = 0;
const check = (name, actual, expected, deep = false) => {
    if (deep ? JSON.stringify(actual) === JSON.stringify(expected) : actual === expected) return void passed++;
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

// Pfeile: Sie zeigen, ob das Untermenue zu sehen ist. Mit der Maus geht es beim Zeigen auf - dort gibt es nichts
// zu klicken, also auch keinen Handzeiger; in Listen (.is-inline) klappt der Klick auf, sie bleiben ausgenommen
const regeln = cssRegeln("layout.css");
const regel = (kopf, ...kontext) => regeln.find((r) => r.kopf.replace(/\s*>\s*/g, ">") === kopf && kontext.every((teil) => String(r.kontext).includes(teil)));
const maus = ["width >=70rem", "(hover: hover) and (pointer: fine)"];
const zeile = ":is(.site-menu__row, .site-menu__parent) .site-menu__chevron";
check("Maus: Pfeil der obersten Ebene dreht sich beim Zeigen", regel(`.site-menu>li:hover>${zeile}`, ...maus)?.werte.get("rotate"), "180deg");
const ohneKlick = regel(".site-menu li:not(.sub-menu.is-inline li)>.site-menu__parent, .site-menu li:not(.sub-menu.is-inline li)>.site-menu__row>.site-menu__toggle", ...maus);
check("Maus: kein Handzeiger an Pfeil und Eintrag ohne Ziel, Listen ausgenommen", ohneKlick?.werte.get("cursor"), "default");
check("Maus: keine Flaeche unter dem Pfeil", regel(".site-menu li:not(.sub-menu.is-inline li)>.site-menu__row>.site-menu__toggle:hover", ...maus)?.werte.get("background-color"), "transparent");
const seite = regel(`.site-menu .sub-menu li.is-open>${zeile}`, "width >=70rem");
const seiteFlip = regel(`.site-menu .sub-menu li.flip.is-open>${zeile}`, "width >=70rem");
check("Daneben aufklappend: Pfeil bleibt zur Seite, auch offen", [seite?.werte.get("rotate"), seiteFlip?.werte.get("rotate")], ["-90deg", "90deg"], true);
check("... und nicht nur mit der Maus (Tastatur, Touch)", [seite, seiteFlip].some((r) => !r || String(r.kontext).includes("hover")), false);
// Gewicht: ueber der allgemeinen Regel fuer offene Eintraege, unter der fuer Listen
const offen = ".site-menu li.is-open>.site-menu__row .site-menu__chevron";
const liste = `.site-menu .sub-menu.is-inline li:is(li, .flip).is-open>${zeile}`;
check("Listen drehen den Pfeil weiter nach oben", regel(liste, "width >=70rem")?.werte.get("rotate"), "180deg");
for (const kopf of [`.site-menu .sub-menu li.is-open>${zeile}`, `.site-menu .sub-menu li.flip.is-open>${zeile}`]) {
    check(`Gewicht von ${kopf}`, vergleich(spezifitaet(kopf), spezifitaet(offen)) > 0 && vergleich(spezifitaet(liste), spezifitaet(kopf)) > 0, true);
}

check("Fokus innerhalb einer Liste schliesst nichts", /addEventListener\("focusout"[\s\S]{0,300}?li\.closest\("\.sub-menu\.is-inline"\) \?\? li\)\.contains\(event\.relatedTarget\)/.test(theme), true);

console.log(failed ? `submenu-side: ${failed} Fehler, ${passed} bestanden` : `submenu-side: ${passed} Pruefungen bestanden`);
process.exit(failed ? 1 : 0);
