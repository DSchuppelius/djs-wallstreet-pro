/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : nav-compact.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer das Einklappen des Menues, wenn es auf breitem Bildschirm nicht neben Logo und Werkzeuge
 * passt: der Nachlauf tools/nav-compact.mjs an einem Beispiel (Ebenen, @supports, html/:root,
 * Selektorlisten, Keyframes, Abbruch bei unbekannten Bedingungen), das gebaute Stylesheet, das
 * Inline-Skript assets/js/header-fit.js und sein Zusammenspiel mit header.php und theme.js, dazu den
 * Reiterabstand, der an der Breite der Kopfzeile haengt.
 * Aufruf: node tests/nav-compact.test.mjs (laeuft auch in npm run check).
 */
import { existsSync, readFileSync } from "node:fs";
import { BREIT, MIT, OHNE, SCHMAL, mitEinklappen, schluss, unter } from "../tools/nav-compact.mjs";
import { selektoren } from "../tools/dist-css.mjs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);
const wirft = (aufruf, muster, text) => {
    try {
        aufruf();
        fehler.push(text + ": kein Abbruch");
    } catch (e) {
        pruefe(muster.test(e.message), text + ": falsche Meldung: " + e.message);
    }
};
const AUS = ":where(html" + OHNE + ")";
const EIN = ":where(html" + MIT + ")";

// Selektoren aller Regeln eines Blockinhalts, auch in verschachtelten Bloecken (ohne Keyframes)
const alleSelektoren = (inhalt) => {
    const liste = [];
    for (let i = 0; i < inhalt.length; ) {
        const auf = inhalt.indexOf("{", i);
        if (auf < 0) break;
        const kopf = inhalt.slice(i, auf).trim();
        const zu = schluss(inhalt, auf);
        if (kopf.startsWith("@")) {
            if (!/^@(-webkit-)?keyframes\b/.test(kopf)) liste.push(...alleSelektoren(inhalt.slice(auf + 1, zu)));
        } else {
            liste.push(...selektoren(kopf));
        }
        i = zu + 1;
    }
    return liste;
};
// Inhalte aller Bloecke mit diesem Kopf
const bloecke = (css, kopf) => {
    const liste = [];
    for (let i = css.indexOf(kopf); i !== -1; i = css.indexOf(kopf, i + 1)) {
        liste.push(css.slice(i + kopf.length, schluss(css, i + kopf.length - 1)));
    }
    return liste;
};

// 1. Selektor unter die Bedingung: Spezifitaet bleibt, html und :root tragen sie selbst
pruefe(unter(".a .b", OHNE) === AUS + " .a .b", "unter(): Klassenselektor");
pruefe(unter("html .a", OHNE) === "html:where(" + OHNE + ") .a", "unter(): html am Anfang");
pruefe(unter(":root", MIT) === ":root:where(" + MIT + ")", "unter(): :root allein");
pruefe(unter("html.dark .a", MIT) === "html:where(" + MIT + ").dark .a", "unter(): html mit Klasse");
pruefe(unter("htmlx .a", OHNE) === AUS + " htmlx .a", "unter(): htmlx ist nicht html");

// 2. Beispiel: breite Regeln nur ohne nav-compact, schmale Regeln danach noch einmal mit
const beispiel =
    ".a{color:red}@layer utilities{" +
    BREIT + ".nav,.x:is(.y,.z){display:flex}html .h{top:0}@supports (display:grid){.g{display:grid}}@keyframes k{0%{opacity:0}to{opacity:1}}.s::before{content:\"{\"}}" +
    SCHMAL + ".toggle{display:block}:root .r{gap:0}}" +
    ".danach{color:blue}}";
const { css: aus, breit, schmal } = mitEinklappen(beispiel);
pruefe(breit === 1 && schmal === 1, "mitEinklappen(): Bloecke gezaehlt " + breit + "/" + schmal);
pruefe(aus.startsWith(".a{color:red}"), "mitEinklappen(): Regeln ausserhalb bleiben");
pruefe(aus.includes(BREIT + AUS + " .nav," + AUS + " .x:is(.y,.z){display:flex}"), "mitEinklappen(): Selektorliste im breiten Block");
pruefe(aus.includes("html:where(" + OHNE + ") .h{top:0}"), "mitEinklappen(): html im breiten Block");
pruefe(aus.includes("@supports (display:grid){" + AUS + " .g{display:grid}}"), "mitEinklappen(): @supports im breiten Block");
pruefe(aus.includes("@keyframes k{0%{opacity:0}to{opacity:1}}"), "mitEinklappen(): Keyframes bleiben unberuehrt");
pruefe(aus.includes(AUS + " .s::before{content:\"{\"}"), "mitEinklappen(): Klammer in Zeichenkette");
pruefe(aus.includes(SCHMAL + ".toggle{display:block}:root .r{gap:0}}" + EIN + " .toggle{display:block}:root:where(" + MIT + ") .r{gap:0}.danach"), "mitEinklappen(): Kopie direkt hinter dem schmalen Block, in derselben Ebene");
wirft(() => mitEinklappen(aus), /schon/, "mitEinklappen(): zweiter Lauf");
wirft(() => mitEinklappen("@media (min-width:70rem) and (hover:hover){.a{b:c}}"), /Unbekannte Bedingung/, "mitEinklappen(): unbekannte Bedingung");
wirft(() => mitEinklappen(BREIT + "@supports (x:y){@media (max-width:70rem){.a{b:c}}}}"), /Unbekannte Bedingung|Umbruchpunkt/, "mitEinklappen(): verschachtelter Umbruchpunkt");
wirft(() => schluss(".a{b:c", 2), /ohne Ende/, "schluss(): offener Block");

// 3. Gebautes Stylesheet: jede breite Regel traegt die Bedingung, jede schmale hat ihre Kopie
const dist = lies("assets/dist/theme.css");
pruefe(!/@media[^{]*70rem[^{]*\{/.test(dist.replace(/@media \(min-width:70rem\)\{|@media not all and \(min-width:70rem\)\{/g, "")), "theme.css: Umbruchpunkt in einer anderen Schreibweise");
const breite = bloecke(dist, BREIT);
const schmale = bloecke(dist, SCHMAL);
pruefe(breite.length >= 5 && schmale.length >= 5, "theme.css: zu wenige Bloecke am Umbruchpunkt (" + breite.length + "/" + schmale.length + ") - Nachlauf nicht gelaufen?");
const ohneBedingung = breite.flatMap(alleSelektoren).filter((s) => !s.startsWith(AUS + " ") && !/^(html|:root):where\(:not\(\.nav-compact\)\)/.test(s));
pruefe(ohneBedingung.length === 0, "theme.css: breite Regeln ohne " + AUS + ": " + ohneBedingung.slice(0, 5).join(" | "));
for (const inhalt of schmale) {
    const kopie = alleSelektoren(inhalt).map((s) => unter(s, MIT));
    const fehlt = kopie.filter((s) => !dist.includes(s));
    pruefe(fehlt.length === 0, "theme.css: schmale Regel ohne Kopie fuer nav-compact: " + fehlt.slice(0, 3).join(" | "));
}
pruefe(dist.includes(AUS + " .site-header__toggle{display:none}"), "theme.css: Menue-Button breit nur ohne nav-compact versteckt");
pruefe(dist.includes(EIN + " .site-nav{display:none}"), "theme.css: eingeklappt ist das Menue zu");
pruefe(dist.includes(EIN + " .site-a11y{"), "theme.css: eingeklappt steht die Barrierefreiheit in der Knopfreihe");
pruefe(!lies("assets/dist/editor.css").includes("nav-compact"), "editor.css: der Editor hat keinen Header, also kein Einklappen");

// 4. Platz fuer die Kaestchen am Rand (plugins.css): Werkzeuge und Logo liegen nie darunter
const plugins = lies("src/css/plugins.css");
const breitPlugins = plugins.slice(plugins.indexOf("@media (width >= 70rem) {\n    .js body > .cookie-control"));
pruefe(/--header-side:\s*calc\(5px \+ 46px/.test(breitPlugins) && /--header-margin:\s*max\(var\(--frame-gutter\)/.test(breitPlugins), "plugins.css: --header-side/--header-margin fehlen im breiten Block");
pruefe(/\.site-header__inner:has\(\.site-a11y\) \{\s*padding-inline-end:/.test(breitPlugins), "plugins.css: Platz fuer die Barrierefreiheit rechts");
pruefe(/body:has\(> \.cookie-control\), \.site-header__bar:has\(> \.cookie-control\)\) \.site-header__inner \{\s*padding-inline-start:/.test(breitPlugins), "plugins.css: Platz fuer den Cookie-Knopf links, auch solange er noch unten links steht");
pruefe(/--frame-gutter:\s*clamp\(0\.5rem, 2\.5vw, 2rem\)/.test(lies("src/css/tokens.css")), "tokens.css: --frame-gutter fehlt");
pruefe(!lies("src/css/glass.css").includes("clamp(0.5rem, 2.5vw, 2rem)"), "glass.css: Rand als Zahl statt var(--frame-gutter)");

// 5. Inline-Skript: gebaut, ohne </script, hinter dem Header ausgegeben
pruefe(existsSync(new URL("../assets/dist/header-fit.min.js", import.meta.url)), "assets/dist/header-fit.min.js fehlt (npm run build:js)");
const fitMin = existsSync(new URL("../assets/dist/header-fit.min.js", import.meta.url)) ? lies("assets/dist/header-fit.min.js") : "";
pruefe(fitMin.includes("djsFitHeader") && fitMin.includes("nav-compact") && !/<\/script/i.test(fitMin), "header-fit.min.js: unvollstaendig oder mit </script");
pruefe(!existsSync(new URL("../assets/dist/nav-fit.min.js", import.meta.url)), "assets/dist/nav-fit.min.js: Ueberbleibsel, heisst jetzt header-fit.min.js");
const kopf = lies("template-parts/global/header/header.php");
const inline = kopf.indexOf('djs_inline_script("header-fit")');
pruefe(inline > kopf.indexOf("</header>"), "header.php: header-fit hinter </header>");
// Die Header-Hoehe misst header-fit.js selbst, nach dem Einpassen (tests/forced-reflow.test.mjs)
pruefe(!/setProperty\("--header-h"/.test(kopf), "header.php: misst die Header-Hoehe selbst - das macht header-fit.js nach dem Einpassen");
// Ausgabe genau wie gebaut, nur "<script"/"</script" entschaerft: tests/inline-script.test.php/.mjs
pruefe(/const DJS_INLINE_SCRIPTS = \[[^\]]*"header-fit"/.test(lies("functions/scripts/inline_script.php")), "inline_script.php: header-fit fehlt in DJS_INLINE_SCRIPTS (djs_inline_script liefert sonst nichts)");

// 6. Skripte: dieselbe Grenze, frische Messung nach neuem Inhalt, Schwelle nur bei neuer Breite
const fit = lies("assets/js/header-fit.js");
const theme = lies("assets/js/theme.js");
pruefe(fit.includes('matchMedia("(min-width: 70rem)")') && theme.includes('matchMedia("(min-width: 70rem)")'), "header-fit.js/theme.js: Grenze 70rem wie im Stylesheet");
pruefe(/var FLOOR = 0\.6;/.test(fit), "header-fit.js: Logo gibt bis 60 % nach");
pruefe(/if \(was && !fresh\) \{\s*set\(header, "max-width"/.test(fit), "header-fit.js: Schwelle nur ohne fresh, als schmalerer Header");
pruefe(!/scrollWidth/.test(fit.replace(/\/\/.*$/gm, "")), "header-fit.js: scrollWidth zaehlt versteckte Untermenues mit und nicht den Innenabstand");
pruefe(/overflows\(row, "\.site-menu > li"\)/.test(fit), "header-fit.js: Menuepunkte einzeln pruefen");
pruefe(/doc\.fonts\?\.ready\.then\(remeasure\)/.test(theme) && /bind\("partial-content-rendered", remeasure\)/.test(theme), "theme.js: nach Schriften und Customizer frisch messen");
pruefe(/window\.djsFitHeader\(fresh\)/.test(theme), "theme.js: djsFitHeader(fresh)");
pruefe(/!root\.classList\.contains\("nav-compact"\)|classList\.contains\("nav-compact"\)/.test(theme), "theme.js: mqNav beachtet nav-compact");
// Gemessen wird, sobald der Header nach dem Wechsel steht (settled) - das Verhalten prueft tests/header-scroll.test.mjs
pruefe(/const settled = \(\) => \{[^}]*if \(!header\.classList\.contains\("is-scrolled"\)\) \{\s*keepFlow\(measure\(\)\);/.test(theme), "theme.js: --header-h nach dem Zurueckscrollen neu messen");

// 7. Reiterabstand nach der Zeile, nicht nach dem Fenster (glass.css): Waechst die Zeile nicht mehr,
//    waechst auch das Menue nicht - sonst klappte ein knappes Menue bei 1440px ein, bei 1366px nicht
const glas = lies("src/css/glass.css");
const reiter = glas.match(/\.site-header--tab \.site-menu > li > \.site-menu__row > \.site-menu__link \{([^}]*)\}/);
const abstand = reiter && reiter[1].match(/padding-inline: clamp\(([\d.]+)rem, ([\d.]+)rem - \(var\(--container-site\) - ([\d.]+)rem - 100cqi\) \/ (\d+), ([\d.]+)rem\);/);
pruefe(abstand, "glass.css: Reiterabstand nicht als clamp(min, max - (Seitenbreite - Einzug - 100cqi) / n, max)");
pruefe(reiter && !/\dvw\b/.test(reiter[1]), "glass.css: Reiterabstand haengt am Fenster (vw)");
if (abstand) {
    const [, min, max, einzug, teiler, max2] = abstand.map(Number);
    pruefe(max === 1.1875 && max2 === max && min === 0.75, "glass.css: Reiterabstand 19px bei voller Zeile wie bisher, mindestens 12px");
    pruefe((2 * 12) / teiler < 1, "glass.css: Reiter wachsen schneller als ihre Zeile (bis 12 Reiter muss 2 * 12 / " + teiler + " < 1 sein)");
    const innen = glas.match(/\n {4}\.site-header__inner \{\s*padding-inline-start: ([\d.]+)rem;/);
    pruefe(innen && Number(innen[1]) === einzug, "glass.css: Einzug im Reiterabstand (" + einzug + "rem) passt nicht zu .site-header__inner");
}
pruefe(dist.includes(AUS + " .site-header--tab.site-header--inline .site-header__inner," + AUS + " .site-header--tab .site-header__menubar>.site-wrap{container-type:inline-size}"), "theme.css: Zeilen mit Reitern sind keine Container (100cqi)");
const reiterDist = dist.match(new RegExp(AUS.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + " \\.site-header--tab \\.site-menu>li>\\.site-menu__link,[^{]*\\{([^}]*)\\}"));
pruefe(reiterDist && /padding-inline:clamp\([^;]*100cqi[^;]*\)/.test(reiterDist[1]), "theme.css: Reiterabstand ohne 100cqi");

// 8. Build: Nachlauf und Minifizierung haengen im npm-Skript
const pakete = JSON.parse(lies("package.json"));
pruefe(/node \.\/tools\/nav-compact\.mjs assets\/dist\/theme\.css/.test(pakete.scripts["build:css"]), "package.json: build:css ohne nav-compact.mjs");
pruefe(/assets\/js\/header-fit\.js -c -m -o assets\/dist\/header-fit\.min\.js/.test(pakete.scripts["build:js"]), "package.json: build:js ohne header-fit.js");

if (fehler.length) {
    console.error("nav-compact.test.mjs:\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("nav-compact.test.mjs: ok");
