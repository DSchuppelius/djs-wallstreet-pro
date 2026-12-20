/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : forced-reflow.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test gegen erzwungene Stilberechnungen beim Start (PageSpeed: "Erzwungener dynamischer Umbruch"):
 * Eine neue Variable am <html> macht die Stile der ganzen Seite ungueltig, jede Messung danach
 * rechnet sie sofort neu. Geprueft werden
 *   - header-fit.js: misst den Header mit djsHeaderMetrics() und setzt die Variablen beim Parsen
 *     (nachgebautes DOM) - theme.js schreibt beim Start dieselben Werte, die nichts kosten
 *   - theme.js: initStickyHeader misst ueber djsHeaderMetrics, erst alles, dann geschrieben;
 *     die Ladeblende beendet ihre Animationen, bevor sie <html> aendert
 *   - carousel.js: --per-view gemerkt bis zur naechsten Groessenaenderung, vom Browser gerechnet
 *     (@property, sonst kam "min(2, 3)" an)
 * Aufruf: node tests/forced-reflow.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";
import vm from "node:vm";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// Quelltext einer Funktion oder Methode ab ihrem Anfang bis zur passenden Klammer
const block = (quelle, anfang) => {
    const start = quelle.indexOf(anfang);
    if (start === -1) return "";
    let tiefe = 0;
    let i = quelle.indexOf("{", start);
    do {
        tiefe += quelle[i] === "{" ? 1 : quelle[i] === "}" ? -1 : 0;
        i++;
    } while (tiefe > 0 && i < quelle.length);
    return quelle.slice(start, i);
};

// ---- 1. header-fit.js im nachgebauten Browser ----
const fit = lies("assets/js/header-fit.js");
const stil = () => {
    const werte = new Map();
    return { werte, setProperty: (k, v) => werte.set(k, v), removeProperty: (k) => werte.delete(k), getPropertyValue: (k) => werte.get(k) ?? "" };
};
const klassen = (liste) => {
    const set = new Set(liste);
    return { contains: (k) => set.has(k), add: (k) => set.add(k), remove: (k) => set.delete(k), toggle: (k, an) => (an ? set.add(k) : set.delete(k)) };
};
const browser = ({ header = true, sticky = true, stacked = true, breit = true, toolbar = 0 }) => {
    const root = { classList: klassen([]), style: stil(), clientWidth: 1335 };
    const bar = { offsetHeight: 64 };
    const kopf = header
        ? {
              classList: klassen([...(sticky ? ["is-sticky"] : []), ...(stacked ? ["site-header--stacked"] : [])]),
              style: stil(),
              offsetHeight: 150,
              querySelector: (sel) => (sel === ".site-header__bar" ? bar : null),
              setAttribute() {},
          }
        : null;
    const doc = {
        documentElement: root,
        querySelector: (sel) => (sel === "[data-site-header]" ? kopf : null),
        querySelectorAll: () => [],
    };
    const window = { matchMedia: () => ({ matches: breit }) };
    // "top" wie layout.css: Toolbar minus --header-hide, dem zuletzt gesetzten Wert
    const hide = () => parseFloat(kopf?.style.werte.get("--header-hide") ?? "0");
    const wert = (k) => ({ "margin-top": "12.4px", top: sticky ? `${toolbar - hide()}px` : "auto", "--header-hide": `${hide()}px`, "--adminbar-h": `${toolbar}px` })[k] ?? "0px";
    const kontext = { window, document: doc, getComputedStyle: () => ({ getPropertyValue: wert, position: "static" }) };
    vm.runInNewContext(fit, kontext);
    return { root, kopf, window };
};
{
    const b = browser({});
    const r = b.root.style.werte;
    pruefe(r.get("--page-w") === "1335px", "header-fit.js: --page-w beim Parsen fehlt oder falsch: " + r.get("--page-w"));
    pruefe(r.get("--header-h") === "162px", "header-fit.js: --header-h = Hoehe + Abstand oben (150 + 12,4 -> 162): " + r.get("--header-h"));
    pruefe(b.kopf.style.werte.get("--header-hide") === "64px", "header-fit.js: --header-hide am festen, gestapelten Header = Logo-Zeile");
    pruefe(r.get("--sticky-offset") === "86px", "header-fit.js: --sticky-offset = Hoehe - Logo-Zeile (150 - 64): " + r.get("--sticky-offset"));
    pruefe(b.window.djsHeaderMetrics().edge === 86, "header-fit.js: edge bleibt gleich, wenn --header-hide schon gesetzt ist: " + b.window.djsHeaderMetrics().edge);
    b.root.classList.add("nav-compact");
    pruefe(b.window.djsHeaderMetrics().hide === 0, "header-fit.js: eingeklapptes Menue - die Logo-Zeile scrollt nicht weg (hide 0)");
}
{
    const r = browser({ toolbar: 32 }).root.style.werte;
    pruefe(r.get("--sticky-offset") === "118px", "header-fit.js: mit WordPress-Toolbar klebt der Header unter ihr (86 + 32): " + r.get("--sticky-offset"));
}
pruefe(browser({ breit: false }).window.djsHeaderMetrics().hide === 0, "header-fit.js: schmal - hide 0");
pruefe(browser({ stacked: false }).window.djsHeaderMetrics().hide === 0, "header-fit.js: nicht gestapelt - hide 0");
{
    const b = browser({ sticky: false });
    pruefe(b.root.style.werte.has("--header-h") && b.root.style.werte.has("--page-w"), "header-fit.js: ohne festen Header fehlen --header-h/--page-w");
    pruefe(b.root.style.werte.get("--sticky-offset") === "0px" && !b.kopf.style.werte.has("--header-hide"), "header-fit.js: ohne festen Header verdeckt nichts den Inhalt");
    const angemeldet = browser({ sticky: false, toolbar: 32 }).root.style.werte.get("--sticky-offset");
    pruefe(angemeldet === "32px", "header-fit.js: ohne festen Header bleibt die WordPress-Toolbar stehen: " + angemeldet);
}
{
    const b = browser({ header: false });
    pruefe(b.window.djsHeaderMetrics() === null && b.root.style.werte.size === 0, "header-fit.js: ohne Header null und keine Variablen");
}

// ---- 2. theme.js: dieselbe Messung, erst alles messen, dann schreiben ----
const theme = lies("assets/js/theme.js");
const kopfFest = block(theme, "function initStickyHeader() {");
const messen = block(kopfFest, "const measure = () => {");
pruefe(/const m = window\.djsHeaderMetrics\?\.\(\);/.test(messen), "theme.js: measure() misst nicht ueber window.djsHeaderMetrics");
pruefe(messen.includes("setVar(") && !/offsetHeight|getComputedStyle|clientWidth|djsHeaderMetrics/.test(messen.slice(messen.indexOf("setVar("))), "theme.js: measure() misst nach dem ersten Schreiben - das erzwingt eine volle Neuberechnung");
for (const name of ["--page-w", "--header-h", "--header-hide", "--sticky-offset"]) {
    pruefe(messen.includes(`"${name}"`) && fit.includes(`"${name}"`), `theme.js/header-fit.js: ${name} nicht an beiden Stellen`);
}
pruefe(/keepFlow\(measure\(\)\);/.test(kopfFest), "theme.js: keepFlow beim Start mit der Hoehe aus measure() - eine eigene Messung kaeme nach dem Schreiben");
const ausblenden = block(theme, "const finishHide = () => {");
pruefe(ausblenden.indexOf("getAnimations()") !== -1 && ausblenden.indexOf("getAnimations()") < ausblenden.indexOf('classList.add("is-hidden")') && ausblenden.indexOf("getAnimations()") < ausblenden.indexOf("root."), "theme.js: finishHide fragt getAnimations() erst nach den Aenderungen an <html>");

// ---- 3. carousel.js: --per-view gemerkt, vom Browser gerechnet ----
const karussell = lies("assets/js/carousel.js");
const methode = block(karussell, "perView() {");
{
    let abfragen = 0;
    const perView = new Function("getComputedStyle", "return function " + methode)(() => {
        abfragen++;
        return { getPropertyValue: () => "2" };
    });
    const k = { effect: "slide", vertical: false, root: {} };
    const werte = [perView.call(k), perView.call(k), perView.call(k)];
    pruefe(werte.every((w) => w === 2) && abfragen === 1, `carousel.js: perView() fragt das Stylesheet bei jedem Aufruf (${abfragen}x fuer 3 Aufrufe)`);
    k.perViewCache = undefined;
    perView.call(k);
    pruefe(abfragen === 2, "carousel.js: perView() misst nach dem Zuruecksetzen nicht neu");
}
pruefe(/"resize",\s*\(\) => \{\s*this\.perViewCache = undefined;/.test(karussell), "carousel.js: die Groessenaenderung setzt den gemerkten Wert nicht zurueck");
const gehe = block(karussell, "go(index, smooth = true, start = false) {");
pruefe(/this\.go\(0, false, true\);/.test(karussell) && /\} else if \(!start\) \{\s*const target = this\.slides\[this\.index\];\s*const left = target\.offsetLeft/.test(gehe), "carousel.js: der Start misst und scrollt die Spur, die schon am Anfang steht");
pruefe(/@property --per-view\{syntax:"<integer>";inherits:true;initial-value:1\}/.test(lies("assets/dist/theme.css")), 'assets/dist/theme.css: @property --per-view (<integer>) fehlt - sonst liest das Skript "min(2, 3)"');

if (fehler.length) {
    console.error("forced-reflow.test.mjs:\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("forced-reflow.test.mjs: alles in Ordnung");
