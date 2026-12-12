/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : style-recalc.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test gegen Stocken beim Scrollen durch unnoetige Stilberechnung: Manche Selektoren machen jedes
 * Element der Seite von Klassen anderer Elemente abhaengig. Aendert sich dann irgendwo eine Klasse
 * (Header schrumpft, Karussell wechselt), berechnet der Browser die halbe oder ganze Seite neu -
 * mitten im Scrollen faellt dabei ein Bild aus. Geprueft wird das gebaute Stylesheet auf diese
 * Selektorformen, der Nachlauf tools/dist-css.mjs und die Stellen im Skript, die beim Scrollen
 * schreiben. Aufruf: node tests/style-recalc.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";
import { ohneTeure, selektoren } from "../tools/dist-css.mjs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// ---- 1. Nachlauf: nimmt die teuren Regeln heraus, laesst alles andere stehen ----
{
    const prose = ".prose :where(a.btn:not(.btn-link)):not(:where([class~=not-prose],[class~=not-prose] *)){text-decoration-line:none}";
    const dropdown = ".dropdown>:not(:has(~[class*=dropdown-content])):focus{outline-style:none}";
    const rest = "@layer components{.btn{--tw-prose-links:var(--btn-fg);color:red}.prosecco{color:blue}@media (forced-colors:active){.dropdown-content{color:green}}}";
    const mitte = rest.replace(".prosecco", prose + dropdown + ".prosecco");
    const { css, entfernt } = ohneTeure(mitte);
    pruefe(entfernt === 2 && css === rest, "dist-css: entfernt nicht genau die beiden Regeln: " + css);
    pruefe(ohneTeure(rest).css === rest, "dist-css: aendert ein Stylesheet ohne teure Regeln");
    let abbruch = false;
    try {
        ohneTeure(".card,.prose a{color:red}");
    } catch (e) {
        abbruch = true;
    }
    pruefe(abbruch, "dist-css: Regel, die nur zum Teil passt, bricht den Lauf nicht ab");
    pruefe(selektoren("a:is(.b,.c),[data-x='1,2'] d").length === 2, "dist-css: Selektorliste wird falsch geteilt");
}

// ---- 2. Gebautes Stylesheet: keine Selektoren, die die ganze Seite von fremden Klassen abhaengig machen ----
// Geruest eines Selektors: :has(...) wird zur Marke - auch wenn es in :is() oder :where() steckt -,
// andere Klammerinhalte fallen weg
const geruest = (selektor) => {
    let text = selektor;
    for (let vorher = ""; vorher !== text; ) {
        vorher = text;
        text = text.replace(/:has\([^()]*\)/g, ":HAS").replace(/\(([^()]*)\)/g, (klammer, inhalt) => (inhalt.includes(":HAS") ? ":HAS" : ""));
    }
    return text;
};
const hinterHas = (selektor) => /:HAS.*(?:>|\s)\s*\*(?::{1,2}[\w-]+)*$/.test(geruest(selektor));
pruefe(hinterHas(".menu>li:is(.active,:has(>a:focus-visible))>.row>*") && !hinterHas(".menu>li:is(.active,:has(>a:focus-visible))>.row>:where(a,button)") && !hinterHas(".a:has(.b)+*"), 'Pruefung auf "*" hinter :has() greift nicht');
for (const datei of ["assets/dist/theme.css", "assets/dist/editor.css"]) {
    const css = lies(datei);
    const alle = [...css.matchAll(/([^{}@;]+)\{/g)].flatMap((treffer) => selektoren(treffer[1]));
    pruefe(alle.length > 1000, datei + ": Selektoren nicht gelesen");
    // a) Klassen-Attribut vor einem "*": jeder Klassenwechsel berechnet alle Nachfahren neu
    const klasseStern = alle.filter((selektor) => /\[class[~*^$|]?=[^\]]*\]\)*(?:\s*>\s*|\s+)\*(?![\w-])/.test(selektor));
    pruefe(klasseStern.length === 0, datei + ': "[class...] *" macht alle Nachfahren von der Klassenliste abhaengig: ' + klasseStern.join(" | ").slice(0, 300));
    // b) :has() mit Klassen-Attribut eines Geschwisters: jeder Klassenwechsel prueft die Geschwister neu
    const hasGeschwister = alle.filter((selektor) => /:has\(\s*[~+]\s*\[class/.test(selektor));
    pruefe(hasGeschwister.length === 0, datei + ': ":has(~ [class...])" kostet bei jedem Klassenwechsel: ' + hasGeschwister.join(" | ").slice(0, 300));
    // c) "*" als Ziel hinter einem :has(): jedes Element der Seite haengt an der Regel
    const hasStern = alle.filter(hinterHas);
    pruefe(hasStern.length === 0, datei + ': "*" hinter :has() - Kinder beim Namen nennen: ' + hasStern.join(" | ").slice(0, 300));
}
pruefe(lies("assets/dist/theme.css").includes(".dropdown>.dropdown-content:focus{"), "theme.css: Ersatz fuer die Dropdown-Regel von daisyUI fehlt");

// ---- 3. Skripte: beim Scrollen nur schreiben, was sich aendert ----
const karussell = lies("assets/js/carousel.js");
pruefe(/if \(dot\.classList\.contains\("is-active"\) === on\) return;/.test(karussell), "carousel.js: Punkte werden auch ohne Aenderung neu geschrieben");
pruefe(/IntersectionObserver\(\(entries\) => this\.hold\("offscreen"/.test(karussell), "carousel.js: Wechsel laeuft ausserhalb des Fensters weiter");
pruefe(!/slide\.inert = !active;\n/.test(karussell.replace(/if \(slide\.inert === active\) slide\.inert = !active;\n/g, "")), "carousel.js: inert wird auch ohne Aenderung gesetzt");

const theme = lies("assets/js/theme.js");
const kopf = theme.slice(theme.indexOf("function initStickyHeader"), theme.indexOf("mqNav.addEventListener(\"change\", measure)"));
pruefe(kopf.length > 500 && !/root\.style\.setProperty\(/.test(kopf), "theme.js: Header schreibt Variablen am <html> ungeprueft (jeder Wert = Stilberechnung der ganzen Seite)");
pruefe(/stickyTimer = window\.setTimeout\(writeSticky/.test(kopf), "theme.js: --sticky-offset wird waehrend des Header-Uebergangs geschrieben");

if (fehler.length) {
    console.error("Stilberechnung:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("Stilberechnung: in Ordnung");
