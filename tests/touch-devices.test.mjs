/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : touch-devices.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer Telefone und Tablets (Safari auf iPhone und iPad): Ein festes Hintergrundbild liegt auf
 * einer eigenen festen Ebene, weil Safari dort background-attachment: fixed nicht kennt und das Bild
 * sonst auf die ganze Seitenhoehe aufzieht. Ohne Zeiger steht der Text der Portfolio-Kacheln unter
 * dem Bild statt darauf. Aufruf: node tests/touch-devices.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync, readdirSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// Inhalt aller Bloecke "@media (hover: none) { ... }" einer Datei
const ohneZeiger = (css) => {
    let text = "";
    for (let start = css.indexOf("@media (hover: none)"); start !== -1; start = css.indexOf("@media (hover: none)", start + 1)) {
        let tiefe = 0;
        let i = css.indexOf("{", start);
        const anfang = i;
        do {
            tiefe += css[i] === "{" ? 1 : css[i] === "}" ? -1 : 0;
            i++;
        } while (tiefe > 0 && i < css.length);
        text += css.slice(anfang, i);
    }
    return text;
};
const regel = (css, selektor) => {
    const start = css.indexOf(selektor + " {");
    return start === -1 ? "" : css.slice(start, css.indexOf("}", start));
};

// 1. background-attachment: fixed nur dort, wo dieselbe Regel ohne Zeiger wieder mitlaeuft -
//    und nie am body: dessen festes Bild traegt die Ebene .page-backdrop.
for (const datei of readdirSync(new URL("../src/css/", import.meta.url)).filter((d) => d.endsWith(".css"))) {
    const css = lies("src/css/" + datei).replace(/\/\*[\s\S]*?\*\//g, "");
    const touch = ohneZeiger(css);
    for (const treffer of css.matchAll(/([^{}]+)\{[^{}]*background-attachment:\s*fixed/g)) {
        const selektor = treffer[1].trim();
        pruefe(!/(^|[\s,])(html|body)\b/.test(selektor), datei + ": background-attachment: fixed an " + selektor + " - Safari auf dem iPhone kennt das nicht, die Ebene .page-backdrop nutzen");
        pruefe(/background-attachment:\s*scroll/.test(regel(touch, selektor)), datei + ": " + selektor + " braucht in @media (hover: none) background-attachment: scroll");
    }
}

// 2. Die Ebene: fest, hinter dem Inhalt, so hoch wie das Fenster mit eingefahrenen Leisten
const ebene = regel(lies("src/css/base.css"), ".page-backdrop");
pruefe(/position:\s*fixed/.test(ebene), "base.css: .page-backdrop muss position: fixed sein");
pruefe(/z-index:\s*-\d/.test(ebene), "base.css: .page-backdrop braucht einen negativen z-index");
pruefe(/height:\s*100lvh/.test(ebene), "base.css: .page-backdrop braucht height: 100lvh");
pruefe(/isolation:\s*isolate/.test(regel(lies("src/css/base.css"), "body.fixed-background")), "base.css: body.fixed-background braucht isolation: isolate, sonst liegt die Ebene unter der Farbe des body");

// 3. PHP: WordPress gibt das feste Bild nicht am body aus, die Ebene bekommt Element, Klasse und Bild
pruefe(/'wp-head-callback'\s*=>\s*'djs_custom_background_cb'/.test(lies("functions.php")), "functions.php: custom-background braucht den wp-head-callback djs_custom_background_cb");
// Der Hintergrund kann je Farbschema ein anderes Bild haben, darum baut color_schemes.php die Ebene.
const schemata = lies("functions/theme/color_schemes.php");
for (const teil of ["function djs_background_is_fixed(", "function djs_custom_background_cb(", 'class="page-backdrop"', '".page-backdrop{']) {
    pruefe(schemata.includes(teil), "color_schemes.php: " + teil + " fehlt");
}
pruefe(lies("functions/theme/frame.php").includes("'fixed-background'"), "frame.php: Klasse fixed-background fehlt");
pruefe(lies("functions/scripts/custom_style.php").includes("djs_page_background_css()"), "custom_style.php: djs_page_background_css() fehlt, die Regel fuer .page-backdrop");
pruefe(lies("assets/js/theme.js").includes('doc.querySelector(".page-backdrop")'), "theme.js: der Parallax-Versatz muss die Ebene .page-backdrop bewegen");
// Der Versatz verschiebt die Ebene (transform), er aendert nicht die Bildposition: Das liesse den
// Browser die fenstergrosse Flaeche bei jedem Scroll-Ereignis neu malen, das Scrollen ruckelte.
pruefe(!/backdrop\.style\.backgroundPosition/.test(lies("assets/js/theme.js")), "theme.js: die Ebene .page-backdrop per transform verschieben, nicht per background-position");
pruefe(/will-change:\s*transform/.test(ebene), "base.css: .page-backdrop braucht will-change: transform");
pruefe(/animation-timeline:\s*scroll\(/.test(regel(lies("src/css/base.css"), ".page-backdrop--parallax")), "base.css: .page-backdrop--parallax muss an den Scrollweg gekoppelt sein (animation-timeline: scroll())");

// 3b. Kopfbild ("Parallax Header"): an die Lage seines Rahmens im Fenster gekoppelt. Der Banner
//     darf dafuer kein Scrollbereich sein (overflow: clip statt hidden), sonst steht das Bild still.
const layout = lies("src/css/layout.css");
pruefe(/view-timeline:\s*--parallax-frame/.test(regel(layout, ".parallax-frame")), "layout.css: .parallax-frame braucht view-timeline: --parallax-frame");
pruefe(/view-timeline-inset:\s*0/.test(regel(layout, ".parallax-frame")), "layout.css: .parallax-frame braucht view-timeline-inset: 0 (sonst zaehlt scroll-padding des html)");
pruefe(/animation-timeline:\s*--parallax-frame/.test(regel(layout, ".parallax-frame > .is-scroll-linked")), "layout.css: das Bild im .parallax-frame muss an --parallax-frame gekoppelt sein");
pruefe(/overflow:\s*clip/.test(regel(layout, ".page-banner--parallax")), "layout.css: .page-banner--parallax braucht overflow: clip");
pruefe(lies("assets/js/theme.js").includes('CSS.supports("animation-timeline: view()")'), "theme.js: Kopfbild nur ohne animation-timeline per Skript nachschieben");

// 4. Portfolio-Kacheln ohne Zeiger: Text als Fuss unter dem Bild, nicht darauf
const kachel = ohneZeiger(lies("src/css/glass.css"));
pruefe(/position:\s*static/.test(regel(kachel, ".portfolio-card__overlay")), "glass.css: .portfolio-card__overlay muss in @media (hover: none) position: static sein");

if (fehler.length) {
    console.error("touch-devices.test.mjs:\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("touch-devices.test.mjs: ok");
