/*
 * Titel der Seitenleiste (Symbole: functions/widget/widget-icons.php, Leseansicht: reading-toc.php): node tests/widget-icons.test.mjs
 *   - Der Titel des Inhaltsverzeichnisses ist einer wie die der Widgets: dieselbe Regel (Schrift aus dem
 *     Customizer, Linie), im Rahmen dasselbe Band - am Titel selbst, eigene Regel ohne :has. Die Beschriftung
 *     des Suchblocks ist in der Seitenleiste ebenso Titel: Band, volle Breite, Abstand der Titel.
 *   - Symbole in Themefarbe, Titel mit Symbol als Zeile (Symbol, daneben der umbrechende Text).
 *   - Laufen Widgets unter dem stehenden Verzeichnis, wirft es einen Schatten (is-over aus reading.js), als
 *     eigene Ebene, die nur ein- und ausblendet; ohne Bewegung ohne Uebergang.
 *   - Auswahl im Block-Editor: dasselbe Attribut wie in PHP, nur an der Widget-Gruppe, der Build kennt das Skript.
 *   - In keinem Stylesheet ein Pseudo-Element in :is()/:where()/:not()/:has() - die Regel verwirft jeder Browser.
 */
import { readFileSync, readdirSync } from "node:fs";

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
// Selektorliste an den Kommas der obersten Ebene teilen
const teileVon = (kopf) => {
    const teile = [];
    let tiefe = 0;
    let start = 0;
    [...kopf].forEach((z, i) => {
        if (z === "(") tiefe++;
        else if (z === ")") tiefe--;
        else if (z === "," && tiefe === 0) {
            teile.push(kopf.slice(start, i).trim());
            start = i + 1;
        }
    });
    return [...teile, kopf.slice(start).trim()];
};
const css = (datei) => regelnAus(ohneKommentare(lies("src/css/" + datei)));
const components = css("components.css");
const glass = css("glass.css");
const plugins = css("plugins.css");
const optionen = css("style-options.css");
const mit = (regeln, teil) => regeln.filter((r) => teileVon(r.kopf).includes(teil));

// --- Titel des Verzeichnisses wie die der Widgets ------------------------------------------------------
const titel = mit(components, ".reading-toc__title").find((r) => r.werte.has("font-size"));
pruefe("Verzeichnis-Titel in der Regel der Widget-Titel", titel && teileVon(titel.kopf).includes(".sidebar-widget .widget-title"), titel?.kopf);
pruefe("Verzeichnis-Titel: Schrift aus dem Customizer", titel?.werte.get("font-size") === "var(--widget-font-size, 1.125rem)" && titel?.werte.get("font-weight") === "var(--widget-font-weight, 600)");
const imRahmen = mit(glass, ".has-frame .page-shell .reading-toc__title").find((r) => r.werte.has("line-height"));
pruefe("Im Rahmen: Verzeichnis-Titel in der Regel der Widget-Titel", imRahmen && teileVon(imRahmen.kopf).some((t) => t.includes(".sidebar-widget :is(.widget-title")), imRahmen?.kopf);
const band = glass.find((r) => r.kopf.startsWith(".has-frame .page-shell .sidebar-widget:where(:has(") && r.kopf.endsWith("::before"));
const bandToc = glass.find((r) => r.kopf === ".has-frame .page-shell .reading-toc__title::before");
pruefe("Band der Widgets gefunden", !!band);
pruefe("Band auch hinter der Beschriftung des Suchblocks", band?.kopf.includes("> .wp-block-search > .wp-block-search__label:not(.screen-reader-text)"), band?.kopf);
// Folge-Widgets beginnen 8px tiefer, ihr Band rueckt mit (top 0 statt -0.5rem): Die Regel dafuer muss die des
// Bands ueberstimmen - mit dem Suchblock in seinem :has stand das Band bei allen Folge-Widgets 8px zu hoch (3.92.0)
const spezifitaet = (sel) => {
    const s = [0, 0, 0];
    const groesser = (x, y) => x[0] - y[0] || x[1] - y[1] || x[2] - y[2];
    const wort = (i) => {
        while (i < sel.length && /[\w-]/.test(sel[i])) i++;
        return i;
    };
    let i = 0;
    while (i < sel.length) {
        const z = sel[i];
        if (z === "#") (s[0]++, (i = wort(i + 1)));
        else if (z === ".") (s[1]++, (i = wort(i + 1)));
        else if (z === "[") (s[1]++, (i = sel.indexOf("]", i) + 1));
        else if (z === ":" && sel[i + 1] === ":") (s[2]++, (i = wort(i + 2)));
        else if (z === ":") {
            const ende = wort(i + 1);
            const name = sel.slice(i + 1, ende);
            i = ende;
            if (sel[i] === "(") {
                let tiefe = 1;
                let j = i + 1;
                while (j < sel.length && tiefe) {
                    if (sel[j] === "(") tiefe++;
                    if (sel[j] === ")") tiefe--;
                    j++;
                }
                const innen = sel.slice(i + 1, j - 1);
                i = j;
                if (["is", "not", "has"].includes(name)) {
                    const best = teileVon(innen).map((t) => spezifitaet(t.replace(/^[>+~\s]+/, ""))).reduce((m, t) => (groesser(t, m) > 0 ? t : m), [0, 0, 0]);
                    best.forEach((v, k) => (s[k] += v));
                } else if (name !== "where") s[1]++;
            } else if (["before", "after", "first-line", "first-letter"].includes(name)) s[2]++;
            else s[1]++;
        } else if (/[a-z*]/i.test(z)) {
            if (z !== "*") s[2]++;
            i = z === "*" ? i + 1 : wort(i);
        } else i++;
    }
    return s;
};
const vergleich = (x, y) => x[0] - y[0] || x[1] - y[1] || x[2] - y[2];
pruefe("Spezifitaet: :where zaehlt nicht", spezifitaet(".a:where(.b, #c) p::before").join() === "0,1,2");
pruefe("Spezifitaet: :has zaehlt sein staerkstes Argument", spezifitaet(".a:has(> .b, > .c > .d:not(.e))").join() === "0,4,0");
const folge = glass.find((r) => r.kopf === ".has-frame .page-shell .sidebar-widget + .sidebar-widget::before");
pruefe("Folge-Widgets: Band rueckt mit", folge?.werte.get("top") === "0" && band?.werte.get("top") === "-0.5rem");
pruefe("Folge-Widgets: ihre Regel ueberstimmt die des Bands", folge && band && vergleich(spezifitaet(folge.kopf), spezifitaet(band.kopf)) > 0, `${spezifitaet(folge?.kopf ?? "")} gegen ${spezifitaet(band?.kopf ?? "")}`);
pruefe("Band des Verzeichnisses: eigene Regel", !!bandToc && teileVon(bandToc.kopf).length === 1);
for (const name of ["content", "position", "top", "left", "right", "height", "background", "pointer-events"]) {
    pruefe(`Band des Verzeichnisses wie das der Widgets: ${name}`, band && bandToc && band.werte.get(name) === bandToc.werte.get(name), `${band?.werte.get(name)} / ${bandToc?.werte.get(name)}`);
}
pruefe("Band des Verzeichnisses unter der Schrift", bandToc?.werte.get("z-index") === "-1" && glass.some((r) => r.kopf === ".has-frame .page-shell .reading-toc__title" && r.werte.get("z-index") === "0"));
pruefe("Leseansicht setzt keine eigene Schrift mehr fuer den Titel", !optionen.some((r) => r.kopf.includes("reading-toc__title") && (r.werte.has("font-size") || r.werte.has("margin"))));
pruefe("Verzeichnis ohne Abstaende zwischen Titel und Liste (die gibt der Titel)", !optionen.some((r) => r.kopf === ".reading-contents .reading-toc" && r.werte.has("gap")));

// --- Suchblock in der Seitenleiste -------------------------------------------------------------------------
const suche = plugins.find((r) => r.kopf === ".sidebar-widget .wp-block-search.wp-block-search .wp-block-search__label:not(.screen-reader-text)" && r.kontext === "");
pruefe("Suche: Beschriftung als Zeile ueber die volle Breite", suche?.werte.get("display") === "flex" && suche?.werte.get("align-items") === "center");
pruefe("Suche: Abstand der Titel", suche?.werte.get("margin-bottom") === "1rem" && plugins.some((r) => r.kopf.startsWith(".has-frame .page-shell .sidebar-widget .wp-block-search") && r.werte.get("margin-bottom") === "1.5625rem"));

// --- Symbole ----------------------------------------------------------------------------------------------------
pruefe("Symbol in Themefarbe", components.some((r) => r.kopf === ".widget-icon" && r.werte.get("color") === "var(--primary-text)" && r.werte.get("flex") === "none"));
const zeile = optionen.find((r) => r.kopf.endsWith(":has(> .widget-icon)"));
pruefe("Widget-Titel mit Symbol als Zeile, nur mit der Einstellung", zeile?.kopf.startsWith(".sidebar-icons ") && zeile?.werte.get("display") === "flex" && zeile?.werte.get("align-items") === "center", zeile?.kopf);
pruefe("Regel mit :has steht allein", zeile && teileVon(zeile.kopf).length === 1);
const tocZeile = optionen.find((r) => r.kopf === ".reading-contents .reading-toc__title");
pruefe("Verzeichnis-Titel als Zeile wie die Widget-Titel", tocZeile?.werte.get("display") === "flex" && tocZeile?.werte.get("gap") === zeile?.werte.get("gap"));
pruefe("Verzeichnis-Symbol mit derselben Klasse, nur mit der Einstellung", lies("template-parts/content/reading-toc.php").includes('<?php if (djs_widget_icons_enabled()) { ?><span class="material-icons widget-icon" aria-hidden="true">toc</span><?php } ?>'));

// --- Schatten ueber den Widgets --------------------------------------------------------------------------------
const reading = lies("assets/js/reading.js");
const STEHT = ".reading-contents .layout__sidebar > .reading-side:has(~ :not(.columnfiller, script, style, template))";
const ebene = optionen.find((r) => r.kopf === STEHT + "::after");
const ueber = optionen.find((r) => r.kopf === STEHT.replace(".reading-side:", ".reading-side.is-over:") + "::after");
pruefe("Schatten als eigene Ebene unter dem Kasten", ebene?.werte.get("z-index") === "-1" && ebene?.werte.get("inset") === "0" && ebene?.werte.get("opacity") === "0");
pruefe("Schatten der verkleinerten Kopfleiste", ebene?.werte.get("box-shadow") === "0 14px 30px -16px rgb(0 0 0 / 0.75)" && lies("src/css/glass.css").includes("0 14px 30px -16px rgb(0 0 0 / 0.75)"));
pruefe("Schatten blendet ein (Uebergang des Themes)", ebene?.werte.get("transition") === "opacity 0.3s ease" && ueber?.werte.get("opacity") === "1");
pruefe("ohne Bewegung ohne Uebergang", optionen.some((r) => r.kontext.includes("prefers-reduced-motion") && teileVon(r.kopf).includes(".reading-contents .reading-side::after") && r.werte.get("transition") === "none"));
pruefe("Skript: is-over, solange Widgets unter dem Kasten liegen", reading.includes('side.classList.toggle("is-over", over)') && reading.includes("below.getBoundingClientRect().top < sideBox.bottom"));
pruefe("Skript: dasselbe Folgende wie im CSS (keine Fuellflaeche)", reading.includes('below.matches(".columnfiller, script, style, template")'));
pruefe("Skript: ausgeblendeter Kasten liegt ueber nichts", reading.includes("sideBox.height > 0"));

// --- Auswahl im Block-Editor --------------------------------------------------------------------------------------
const php = lies("functions/widget/widget-icons.php");
const editor = lies("assets/js/widget-icons-editor.js");
const attribut = php.match(/const DJS_WIDGET_ICON_ATTRIBUTE = "([^"]+)"/)?.[1];
pruefe("PHP gibt dem Editor das Attribut mit", !!attribut && php.includes('"attribute" => DJS_WIDGET_ICON_ATTRIBUTE'));
pruefe("Editor: Attribut aus PHP, nur an der Widget-Gruppe", editor.includes("const ATTRIBUTE = data.attribute") && editor.includes('const NAME = "core/widget-group"') && php.includes('$name === "core/widget-group"'));
pruefe("Editor: Attribut und Auswahl", editor.includes('"blocks.registerBlockType"') && editor.includes('"editor.BlockEdit"') && editor.includes("InspectorControls") && editor.includes("SelectControl"));
pruefe("Editor: Vorschau in der Icon-Schrift", editor.includes('fontFamily: \'"Material Icons"\''));
pruefe("Editor-Skript im Build", lies("package.json").includes("terser assets/js/widget-icons-editor.js -c -m -o assets/dist/widget-icons-editor.min.js"));
pruefe("Editor-Skript mit den WordPress-Paketen, die es nutzt", ["wp-hooks", "wp-compose", "wp-element", "wp-block-editor", "wp-components"].every((p) => php.includes(`"${p}"`)));
pruefe("Theme laedt die Symbole", lies("functions.php").includes("'widget/widget-icons',"));

// --- Kein Pseudo-Element in :is()/:where()/:not()/:has() -------------------------------------------------------------
const innen = (kopf) => {
    const out = [];
    const re = /:(is|where|not|has)\(/g;
    let m;
    while ((m = re.exec(kopf))) {
        let tiefe = 1;
        let j = m.index + m[0].length;
        while (j < kopf.length && tiefe) {
            if (kopf[j] === "(") tiefe++;
            if (kopf[j] === ")") tiefe--;
            j++;
        }
        out.push(kopf.slice(m.index + m[0].length, j - 1));
    }
    return out;
};
pruefe("Pseudo-Element in :is() wird erkannt", innen(".a :is(.b, .c::after)").some((x) => x.includes("::")));
for (const datei of readdirSync(new URL("../src/css/", import.meta.url)).filter((d) => d.endsWith(".css"))) {
    for (const r of css(datei)) {
        if (!r.kopf.startsWith("@") && innen(r.kopf).some((x) => /::|:(before|after|first-line|first-letter)\b/.test(x))) {
            pruefe(`${datei}: Pseudo-Element in einer Klammer verwirft die Regel: ${r.kopf}`, false);
        }
    }
}

if (fehler) {
    console.error(`widget-icons.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log("widget-icons.test.mjs: ok");
