/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : topbar-compact.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer das Einklappen der Symbole in der Topbar (Social Media und andere externe Dienste):
 * Passen sie nicht neben die Kontaktdaten in eine Zeile, stehen sie hinter einem Knopf, der sie als
 * Pop-over mit Namen zeigt. Geprueft werden das Template (Knopf und Namen nur mit "collapse"), die
 * Messung in assets/js/header-fit.js, die Regeln im gebauten Stylesheet und die Uebersetzungen.
 * Aufruf: node tests/topbar-compact.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync, readdirSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// 1. Template: Knopf (Pop-over wie Suche und Sprache) vor der Liste, Namen nur zum Einklappen
const vorlage = lies("template-parts/global/social-media.php");
pruefe(/\$collapse\s*= !empty\(\$args\["collapse"\]\);/.test(vorlage), "social-media.php: Option collapse fehlt");
const knopf = vorlage.match(/<\?php if \(\$collapse\) \{ \?>\s*(<details[\s\S]*?<\/details>)\s*<\?php \} \?>\s*<ul class="social-links/);
pruefe(knopf, "social-media.php: Knopf nur mit collapse und direkt vor der Liste (das Pop-over ist ihr Nachbar)");
if (knopf) {
    pruefe(/<details class="site-popover social-links__more" data-popover>/.test(knopf[1]), "social-media.php: Knopf als <details data-popover> - schliesst per Klick daneben und Escape");
    pruefe(/<summary[^>]*>[\s\S]*<span class="screen-reader-text"><\?php esc_html_e\("Social networks", "djs-wallstreet-pro"\); \?><\/span>/.test(knopf[1]), "social-media.php: Knopf ohne Namen fuer Screenreader");
}
pruefe(/<\?php if \(\$collapse\) \{ \?>\s*<span class="social-links__name" aria-hidden="true"><\?php echo esc_html\(\$network\["label"\]\); \?><\/span>/.test(vorlage), "social-media.php: Name je Symbol nur mit collapse, fuer Screenreader verborgen (aria-label nennt ihn schon)");
pruefe(/"context" => "head", "collapse" => true/.test(lies("template-parts/global/header/topbar.php")), "topbar.php: Symbole der Topbar ohne collapse");

// Andere Stellen (Footer, Ueber uns) klappen nicht ein - gesucht im ganzen Theme ausser Fremdcode
const phpDateien = readdirSync(new URL("..", import.meta.url), { recursive: true })
    .map((d) => String(d).replaceAll("\\", "/"))
    .filter((d) => d.endsWith(".php") && !/^(node_modules|vendor|\.git|tests)\//.test(d));
let aufrufe = 0;
for (const datei of phpDateien) {
    for (const aufruf of lies(datei).match(/get_template_part\("template-parts\/global\/social-media"[^;]*;/g) || []) {
        aufrufe++;
        pruefe(datei === "template-parts/global/header/topbar.php" === aufruf.includes('"collapse" => true'), datei + ": collapse nur in der Topbar");
    }
}
pruefe(aufrufe >= 3, "Aufrufe von social-media.php nicht gefunden (" + aufrufe + ")");

// 2. Messung: alles in je einer Zeile, auch der Text darin; Schwelle wie beim Menue; Pop-over zu
const fit = lies("assets/js/header-fit.js");
const topbar = fit.match(/function fitTopbar\(fresh\) \{[\s\S]*?\n {4}\}\n/);
pruefe(topbar, "header-fit.js: fitTopbar() fehlt");
if (topbar) {
    const f = topbar[0];
    pruefe(/bar\.classList\.remove\("site-topbar--compact"\)/.test(f) && /bar\.classList\.toggle\("site-topbar--compact", compact\)/.test(f), "header-fit.js: im ausgeklappten Aufbau messen, dann site-topbar--compact setzen");
    pruefe(/set\(line, "flex-wrap", "nowrap"\)/.test(f) && /set\(line, "white-space", "nowrap"\)/.test(f), "header-fit.js: Topbar mit Zeilen ohne Umbruch messen - sonst bricht eine Telefonnummer an den Bindestrichen, und nichts ragt heraus");
    pruefe(/if \(was && !fresh\) \{\s*set\(bar, "max-width"/.test(f), "header-fit.js: Topbar mit Schwelle wie das Menue");
    pruefe(/overflows\(row, "\.social-links > li, \.site-topbar__contact > li"\)/.test(f), "header-fit.js: Symbole und Kontaktdaten einzeln pruefen");
    pruefe(/if \(compact !== was\) \{\s*more\.open = false;/.test(f), "header-fit.js: Pop-over schliesst mit dem Aufbau");
}
pruefe(/window\.djsFitHeader = function \(fresh\) \{\s*fitTopbar\(fresh\);\s*var compact = fitNav\(fresh\);[\s\S]*?return compact;/.test(fit), "header-fit.js: djsFitHeader() passt Topbar und Menue ein");
// Erst eingepasst, dann sichtbar: Zeichnet der Browser, bevor das ganze Menue da ist, sah man sonst Logo und halbes Menue springen
pruefe(/querySelectorAll\("\[data-site-header\], \.site-topbar"\)[\s\S]{0,80}setAttribute\("data-fitted", ""\)/.test(fit), "header-fit.js: setzt data-fitted an Header und Topbar");

// 3. Gebautes Stylesheet
const dist = lies("assets/dist/theme.css");
const regel = (selektor, inhalt) => {
    const i = dist.indexOf(selektor + "{");
    return i >= 0 && inhalt.every((teil) => dist.slice(i, dist.indexOf("}", i)).includes(teil));
};
pruefe(regel(".social-links__more,.social-links__name", ["display:none"]), "theme.css: Knopf und Namen ohne Einklappen versteckt");
pruefe(regel(".js :is([data-site-header],.site-topbar):not([data-fitted])", ["visibility:hidden", "header-unveil"]), "theme.css: Header und Topbar bis zum Einpassen unsichtbar, mit Sicherheitsnetz");
pruefe(regel(".site-topbar--compact .social-links__more", ["display:block"]), "theme.css: eingeklappt erscheint der Knopf");
pruefe(regel(".site-topbar--compact .social-links--head", ["display:none"]), "theme.css: eingeklappt ist die Liste zu");
pruefe(regel(".site-topbar--compact .social-links__more[open]+.social-links--head", ["display:grid", "position:absolute", "inset-block-start:100%"]), "theme.css: offen steht die Liste als Pop-over unter dem Knopf");
pruefe(regel(".site-topbar--compact .social-links__name", ["display:inline"]), "theme.css: im Pop-over stehen die Namen");
pruefe(regel(".site-popover__panel,.site-topbar--compact .social-links--head", ["z-index:60"]) && regel(".site-popover__panel--lang,.site-topbar--compact .social-links--head", ["width:max-content"]), "theme.css: Pop-over im Aufbau der anderen (.site-popover__panel, --lang)");
pruefe(dist.includes(".site-popover__panel,.site-topbar--compact .social-links--head{background:var(--glass-popover)"), "theme.css: Pop-over im Glas der anderen");
pruefe(regel(".site-topbar:not(.site-topbar--compact) .social-links__link,.site-topbar .social-links__more>summary", ["width:2.875rem", "height:3rem"]), "theme.css: Kaestchen nur ausgeklappt, der Knopf im selben Mass");
pruefe(!/\.site-topbar \.social-links__link[{,:]/.test(dist), "theme.css: Regel fuer die Kaestchen ohne :not(.site-topbar--compact) - sie gaelte auch im Pop-over");

// 4. Uebersetzungen: der neue Text in allen Sprachen
const sprachen = readdirSync(new URL("../languages", import.meta.url)).filter((d) => d.endsWith(".po"));
pruefe(sprachen.length >= 12, "languages: nur " + sprachen.length + " Sprachen");
for (const datei of sprachen) {
    const po = lies("languages/" + datei);
    for (const text of ["Social networks", "Contact and social networks"]) {
        const m = po.match(new RegExp('msgid "' + text + '"\\nmsgstr "([^"]*)"'));
        pruefe(m && m[1] !== "", datei + ": \"" + text + "\" fehlt oder ist leer");
    }
}
pruefe(lies("languages/djs-wallstreet-pro.pot").includes('msgid "Social networks"'), "djs-wallstreet-pro.pot: \"Social networks\" fehlt");

if (fehler.length) {
    console.error("topbar-compact.test.mjs:\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("topbar-compact.test.mjs: ok");
