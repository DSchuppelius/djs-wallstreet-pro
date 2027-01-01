/*
 * Created on   : Thu Dec 24 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : print.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Druckansicht (src/css/print.css). Aufruf: node tests/print.test.mjs (laeuft auch in
 * npm run check).
 *   - Kompakter Satz: Grundschrift 10pt statt der Bildschirmschrift, im Verhaeltnis zur Schrift, die
 *     der Besucher am Bildschirm gewaehlt hat (--reader-font-size). Das fruehe Kopfskript (frame.php)
 *     und die Schriftknoepfe (theme.js) setzen die Variable stets zusammen mit der Schriftgroesse.
 *   - Felder der Rechner nur so hoch wie ihr Wert, Ergebniszeilen und Tabellenzellen eng.
 *   - Tabellen: die ersten und die letzten drei Zeilen beisammen - nie eine Zeile allein.
 *   - "Nicht trennen" vor einer Zeichnung oder einem Diagramm nur fuer Ueberschriften: An einem
 *     ganzen Block davor zog das unteilbare Diagramm das Ende einer Tabelle auf die naechste Seite.
 *   - Engere Ueberschriften nur direkt im Fliesstext: Die Schritte der Ratgeber setzen ihren Titel
 *     buendig neben den Kreis mit der Nummer.
 *   - Diagramme (Chart.js) zeichnet ihr Skript bei "beforeprint" noch in den Massen des Bildschirms:
 *     Ihr Kasten darf im Druck keine feste Hoehe behalten (die Legende lief aus dem Rahmen), die
 *     Zeichenflaeche wird nur im eigenen Seitenverhaeltnis kleiner.
 *   - Der Tabellenkopf bleibt bei seinen ersten Zeilen: Weil die ersten drei Zeilen beisammen
 *     bleiben, rutschte der Koerper sonst ganz auf die naechste Seite und der Kopf blieb allein.
 *   - Tools: schmalerer Rand ueber eine benannte Seite (@page kennt keine Klassen), kleine
 *     Ergebniskarten paarweise nebeneinander, jede waechst in eine freie Zeile.
 *   - Kein :has() in :has(): Der Browser verwirft sonst die ganze Regel, ohne Meldung.
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const ohneKommentare = (css) => css.replace(/\/\*[\s\S]*?\*\//g, "");
const eng = (text) => text.replace(/\s+/g, " ").trim();
let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

// Regeln samt Zusammenhang (@layer/@media) aus dem CSS
function regelnAus(text, kontext = []) {
    const regeln = [];
    let i = 0;
    while (i < text.length) {
        const auf = text.indexOf("{", i);
        if (auf < 0) break;
        const kopf = eng(text.slice(i, auf).split(/[;}]/).pop());
        let tiefe = 1;
        let j = auf + 1;
        while (j < text.length && tiefe > 0) {
            if (text[j] === "{") tiefe++;
            if (text[j] === "}") tiefe--;
            j++;
        }
        const rumpf = text.slice(auf + 1, j - 1);
        if (kopf.startsWith("@") && rumpf.includes("{")) {
            regeln.push(...regelnAus(rumpf, [...kontext, kopf]));
        } else {
            const werte = new Map();
            for (const teil of rumpf.split(";")) {
                const d = teil.indexOf(":");
                if (d > 0) werte.set(teil.slice(0, d).trim(), eng(teil.slice(d + 1)));
            }
            regeln.push({ kontext: kontext.join(" | "), kopf, werte });
        }
        i = j;
    }
    return regeln;
}

const druck = regelnAus(ohneKommentare(lies("src/css/print.css")));
// Der kompakte Satz steht ohne Ebene: Er schlaegt die Ebenen des Themes ohne !important
const frei = druck.filter((r) => r.kontext === "@media print");
pruefe("print.css: Regeln ohne Ebene in @media print", frei.length > 50, String(frei.length));
const regel = (kopf) => frei.find((r) => r.kopf === kopf);
const wert = (kopf, name) => regel(kopf)?.werte.get(name) ?? "";

// --- Grundschrift ---------------------------------------------------------------------------------
pruefe("Grundschrift 10pt im Verhaeltnis zur Schrift des Besuchers", wert("html", "font-size") === "calc(var(--reader-font-size, var(--general-font-size, 16px)) * 5 / 6) !important", wert("html", "font-size"));
const zeilen = (k) => parseFloat(wert(k, "line-height"));
pruefe("Zeilenabstand im Druck eng (body)", zeilen("body") > 1.2 && zeilen("body") <= 1.45, wert("body", "line-height"));
pruefe("Zeilenabstand im Druck eng (.entry-content)", zeilen(".entry-content") > 1.2 && zeilen(".entry-content") <= 1.5, wert(".entry-content", "line-height"));

const kopfskript = lies("functions/theme/frame.php").match(/function djs_head_prefs_script\(\)[\s\S]*?\n}/)?.[0] ?? "";
pruefe("Kopfskript setzt --reader-font-size mit der Schriftgroesse", /d\.style\.fontSize = f \+ "px"; d\.style\.setProperty\("--reader-font-size", f \+ "px"\);/.test(kopfskript));
const js = lies("assets/js/theme.js");
const knoepfe = js.match(/function initDisplaySettings\(\)[\s\S]*?\n    }\n/)?.[0] ?? "";
const anzahl = (muster) => (knoepfe.match(muster) ?? []).length;
pruefe("Schriftknoepfe setzen --reader-font-size mit der Schriftgroesse", anzahl(/root\.style\.fontSize = /g) === 1 && anzahl(/root\.style\.setProperty\("--reader-font-size", /g) === 1);
pruefe("Zuruecksetzen entfernt beides", anzahl(/root\.style\.removeProperty\("font-size"\)/g) === 1 && anzahl(/root\.style\.removeProperty\("--reader-font-size"\)/g) === 1);

// --- Rechner und Tabellen eng ---------------------------------------------------------------------
const feld = frei.find((r) => r.kopf.startsWith(".entry-content :is(input:not(") && r.kopf.includes("select"));
pruefe("Eingabefelder nur so hoch wie ihr Wert", feld?.werte.get("height") === "auto !important" && feld?.werte.get("min-height") === "0 !important", feld?.kopf ?? "keine Regel");
pruefe("Ergebniszeilen eng", /^0\.\d+rem 0\.\d+rem !important$/.test(wert(".djs-sb__row", "padding")) && wert(".djs-sb__row", "margin-top") === "0 !important", wert(".djs-sb__row", "padding"));
pruefe("Tabellenzellen eng", regel(".entry-content table:not(.input, .output) :is(th, td)")?.werte.get("padding")?.endsWith("!important"));

// --- Tabellen: nie eine Zeile allein --------------------------------------------------------------
pruefe("Erste drei Zeilen beisammen", wert(".entry-content tbody > tr:nth-child(-n + 2)", "break-after") === "avoid");
pruefe("Tabellenkopf nie allein am Seitenende", wert(".entry-content thead > tr", "break-after") === "avoid" && wert(".entry-content thead > tr", "break-inside") === "avoid" && wert(".entry-content thead + tbody", "break-before") === "avoid");
pruefe("Letzte drei Zeilen beisammen", wert(".entry-content tbody > tr:nth-last-child(-n + 2)", "break-before") === "avoid");

// --- "Nicht trennen" vor Zeichnungen nur fuer Ueberschriften --------------------------------------
for (const r of druck) {
    // Ein :has() direkt nach einem Leerzeichen meint jedes Element - auch einen ganzen Ergebnisblock
    pruefe("Kein :has(+ ...) ohne Element davor", !/(?:^|[\s>+~,(]):has\(\+/.test(r.kopf), r.kopf);
}
pruefe("Ueberschrift vor Zeichnung oder Diagramm bleibt bei ihr", druck.some((r) => r.kopf.includes(":has(+ :is(.djs-draw, .djs-chart))") && r.werte.get("break-after") === "avoid"));

// --- Diagramme: Kasten waechst mit der Zeichenflaeche ---------------------------------------------
pruefe("Diagrammkasten ohne feste Hoehe", wert(".djs-chart__plot", "height") === "auto !important" && wert(".djs-chart__plot", "max-width") === "100% !important");
const flaeche = regel(":is(.djs-chart__plot > canvas, canvas[data-djs-chart])");
pruefe("Zeichenflaeche nur im eigenen Seitenverhaeltnis kleiner", flaeche?.werte.get("max-width") === "100% !important" && flaeche?.werte.get("height") === "auto !important");

// --- Tools: schmaler Rand, kleine Karten paarweise -----------------------------------------------
const seite = druck.find((r) => r.kopf === "@page werkzeug");
pruefe("Tools: benannte Seite mit schmalem Rand", seite?.werte.get("margin") === "10mm 12mm 12mm", seite ? seite.werte.get("margin") : "keine Regel");
pruefe("Tools: Seite der Tools ist die benannte", wert("body.single-wallstreet_tool", "page") === "werkzeug", wert("body.single-wallstreet_tool", "page"));
const reihe = ".djs-sb__out:has(> .djs-sb__card + .djs-sb__card)";
pruefe("Ergebnis mit zwei Karten hintereinander wird flexible Reihe", wert(reihe, "display") === "flex !important" && wert(reihe, "flex-wrap") === "wrap", wert(reihe, "display"));
pruefe("In der Reihe nimmt jedes Kind die ganze Breite und waechst", wert(reihe + " > *", "flex") === "1 1 100%" && wert(reihe + " > *", "min-width") === "0", wert(reihe + " > *", "flex"));
const klein = frei.find((r) => r.kopf.startsWith(reihe + " > .djs-sb__card:not(:has("));
pruefe("Kleine Karte: halbe Breite abzueglich halber Luecke", klein?.werte.get("flex-basis") === "calc(50% - 0.45rem)", klein ? klein.werte.get("flex-basis") : "keine Regel");
for (const teil of ["table tr > :nth-child(3)", "pre", "textarea", "svg", "canvas", "> :nth-child(9)"]) {
    pruefe("Kleine Karte: ohne " + teil, klein?.kopf.includes(teil), klein?.kopf ?? "");
}
const spalt = /gap: *0\.5rem 0\.9rem/.test(regel(reihe) ? "gap: " + wert(reihe, "gap") : "");
pruefe("Luecke der Reihe passt zur halben Breite (0.9rem)", spalt, wert(reihe, "gap"));

// --- Kein :has() in :has() ------------------------------------------------------------------------
const geschachtelt = (kopf) => {
    const stapel = [];
    for (let i = 0; i < kopf.length; i++) {
        if (kopf.startsWith(":has(", i)) {
            if (stapel.includes(true)) return true;
            stapel.push(true);
            i += 4;
        } else if (kopf[i] === "(") stapel.push(false);
        else if (kopf[i] === ")") stapel.pop();
    }
    return false;
};
pruefe("Pruefung erkennt :has() in :has()", geschachtelt(".a:has(> .b:not(:has(c)))") && !geschachtelt(".a:has(> .b) > .c:not(:has(d))"));
for (const r of druck) {
    pruefe("Kein :has() in :has()", !geschachtelt(r.kopf), r.kopf);
}

// --- Engere Ueberschriften nur direkt im Fliesstext -----------------------------------------------
for (const r of frei) {
    if (!r.werte.has("margin-top")) continue;
    pruefe("Ueberschriften-Abstand nur fuer Kinder von .entry-content", !/\.entry-content :is\(h1/.test(r.kopf), r.kopf);
}
pruefe("Engere Ueberschriften im Fliesstext", frei.some((r) => r.kopf.startsWith(".entry-content > :is(h1, h2, h3, h4, h5, h6)") && r.werte.has("margin-top")));

if (fehler) {
    console.error(`print.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log(`print.test.mjs: ok (${druck.length} Regeln)`);
