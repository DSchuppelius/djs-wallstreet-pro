/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : section-background.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Hintergrundbilder der Baender (Features, Testimonials): Sie laden erst kurz vor
 * dem Fenster. Die Vorlagen geben das Bild nur ueber djs_section_background_attributes() aus
 * (mit data-bg-lazy), sections.css haelt es mit Skript zurueck, theme.js (initLazyBackgrounds)
 * gibt es frei - hier mit nachgebildetem Fenster ausgefuehrt.
 * Aufruf: node tests/section-background.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";
import vm from "node:vm";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// 1. Vorlagen: das Bild nur ueber den Helfer, nirgends mehr von Hand
for (const datei of ["template-parts/index/index-features.php", "template-parts/testimonial/testimonial.php"]) {
    const php = lies(datei);
    pruefe(php.includes("djs_section_background_attributes($bg)"), datei + ": Hintergrund nicht ueber djs_section_background_attributes()");
    pruefe(!/--section-bg:\s*url\(/.test(php), datei + ": --section-bg von Hand gesetzt - dann laedt das Bild sofort");
}
pruefe(lies("functions.php").includes("'theme/section_background'"), "functions.php: theme/section_background wird nicht eingebunden");

// 2. CSS: mit Skript bleibt das Bild weg, solange data-bg-lazy steht (Quelle und Build)
pruefe(/:root\.js \.section--bleed\[data-bg-lazy\] \{\s*--section-bg: none !important;/.test(lies("src/css/sections.css")), "sections.css: Regel fuer data-bg-lazy fehlt");
pruefe(/:root\.js \.section--bleed\[data-bg-lazy\]\{--section-bg:none\s*!important\}/.test(lies("assets/dist/theme.css")), "assets/dist/theme.css: Regel fuer data-bg-lazy fehlt (npm run build?)");

// 3. theme.js: die Funktion laeuft beim Start ...
const theme = lies("assets/js/theme.js");
const start = theme.indexOf("function initLazyBackgrounds() {");
pruefe(start !== -1, "theme.js: function initLazyBackgrounds fehlt");
const init = theme.slice(theme.indexOf("const init = () => {"), theme.indexOf("};", theme.indexOf("const init = () => {")));
pruefe(/\binitLazyBackgrounds\(\);/.test(init), "theme.js: init() ruft initLazyBackgrounds() nicht auf");

// ... und gibt die Baender frei, sobald sie in die Naehe kommen
let tiefe = 0;
let ende = theme.indexOf("{", start);
do {
    tiefe += theme[ende] === "{" ? 1 : theme[ende] === "}" ? -1 : 0;
    ende++;
} while (tiefe > 0 && ende < theme.length);
const quelle = theme.slice(start, ende);

const band = (name) => {
    const attr = new Set(["data-bg-lazy"]);
    return { name, removeAttribute: (a) => attr.delete(a), lazy: () => attr.has("data-bg-lazy") };
};
const fenster = ({ mitBeobachter }) => {
    const welt = { baender: [], beobachter: null, partial: null };
    const doc = { querySelectorAll: (sel) => (sel === "[data-bg-lazy]" ? welt.baender.filter((b) => b.lazy()) : []) };
    const window = {
        wp: { customize: { selectiveRefresh: { bind: (name, fn) => name === "partial-content-rendered" && (welt.partial = fn) } } },
    };
    if (mitBeobachter) {
        window.IntersectionObserver = class {
            constructor(rueckruf, optionen) {
                this.rueckruf = rueckruf;
                this.optionen = optionen;
                this.beobachtet = new Set();
                welt.beobachter = this;
            }
            observe(el) { this.beobachtet.add(el); }
            unobserve(el) { this.beobachtet.delete(el); }
        };
    }
    // wie im Browser: window ist der globale Bereich (IntersectionObserver ohne "window.")
    window.window = window;
    window.doc = doc;
    welt.lauf = () => vm.runInNewContext(quelle + "\ninitLazyBackgrounds();", window);
    return welt;
};

{
    const w = fenster({ mitBeobachter: true });
    const a = band("features");
    const b = band("testimonial");
    w.baender.push(a, b);
    w.lauf();
    const io = w.beobachter;
    pruefe(io && io.optionen.rootMargin === "1250px 0px", "theme.js: Vorlauf soll 1250px sein (wie loading=lazy in Chrome)");
    pruefe(io && io.beobachtet.has(a) && io.beobachtet.has(b), "theme.js: nicht alle Baender beobachtet");
    pruefe(a.lazy() && b.lazy(), "theme.js: Baender vor dem Sichtbarwerden schon freigegeben");
    io.rueckruf([{ target: a, isIntersecting: false }, { target: b, isIntersecting: true }]);
    pruefe(a.lazy(), "theme.js: weit entferntes Band freigegeben");
    pruefe(!b.lazy(), "theme.js: Band in der Naehe nicht freigegeben");
    pruefe(!io.beobachtet.has(b) && io.beobachtet.has(a), "theme.js: freigegebenes Band weiter beobachtet (oder das andere nicht mehr)");
    // neu gerendertes Band im Customizer
    const c = band("neu");
    w.baender.push(c);
    pruefe(typeof w.partial === "function", "theme.js: keine Bindung an partial-content-rendered");
    w.partial?.();
    pruefe(io.beobachtet.has(c), "theme.js: neu gerendertes Band nicht beobachtet");
}
{
    const w = fenster({ mitBeobachter: false });
    const a = band("features");
    w.baender.push(a);
    w.lauf();
    pruefe(!a.lazy(), "theme.js: ohne IntersectionObserver muss das Bild sofort kommen");
}

if (fehler.length) {
    console.error("section-background.test.mjs:\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("section-background.test.mjs: alles in Ordnung");
