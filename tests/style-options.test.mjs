/*
 * Created on   : Wed Dec 23 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : style-options.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Stil-Einstellungen (functions/theme/style_options.php, src/css/style-options.css,
 * Flaechenton in src/css/tokens.css). Aufruf: node tests/style-options.test.mjs (laeuft auch in
 * npm run check).
 *   - Liste in PHP, Vorgaben im Setup (= erster Wert), Texte fuer den Customizer je Einstellung und Wert.
 *   - Jeder Selektor in style-options.css beginnt mit der Klasse eines gewaehlten Werts: ohne Wahl
 *     aendert die Datei nichts. Jede Klasse hat ihr CSS, keine Klasse ist unbekannt. Regal und Kisten der
 *     Mediathek haben ihres in src/css/media.css: nur am Bildschirm, jede Regel mit der Klasse vorn.
 *   - Flaechenton: je Ton dieselben Tokens im dunklen, hellen und automatisch-dunklen Block, der
 *     automatisch-dunkle mit den Werten des dunklen; ebenso bei "Transparenz reduzieren". Nur Tokens,
 *     die es im klassischen Ton gibt (tokens.css oder die daisyUI-Farben aus theme.css, dazu --tone-edge).
 *   - Knoepfe: Fuer jeden Selektor einer Regel im Glanzstil (Glanzverlauf, Glanzkante) gibt es eine
 *     Regel je Knopfstil (.buttons-satin, .buttons-glass) - in style-options.css oder in der Datei der
 *     Stelle (tiles.css). Eine neue Stelle ohne Knopfstile faellt hier auf.
 *   - Jede Variable ohne Ersatzwert in style-options.css ist irgendwo im CSS gesetzt.
 *   - Der Lichtfleck aus theme.js heisst wie im CSS.
 *   - Regeln am Umbruchpunkt des Menues (70rem) beginnen mit html.<Klasse>: tools/nav-compact.mjs stellt
 *     sie unter html:not(.nav-compact) bzw. html.nav-compact - vor einer Klasse ohne html, die selbst am
 *     <html> steht, traefe der Selektor nie (eingeklapptes Menue am Desktop). Geprueft im gebauten
 *     theme.css: keine Bedingung an <html> vor einer Stil-Klasse.
 */
import { readFileSync, readdirSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const ohneKommentare = (css) => css.replace(/\/\*[\s\S]*?\*\//g, "");
const eng = (text) => text.replace(/\s+/g, " ").trim();
const php = lies("functions/theme/style_options.php");
const setup = lies("theme_setup_data.php");
const css = ohneKommentare(lies("src/css/style-options.css"));
const tokens = ohneKommentare(lies("src/css/tokens.css"));
// Regal und Kisten der Mediathek: ihr CSS steht im eigenen Stylesheet, das nur dort geladen wird
const mediathek = ohneKommentare(lies("src/css/media.css"));

let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

// --- Liste aus PHP, Vorgaben, Texte ---------------------------------------------------------------
const liste = php.match(/const DJS_STYLE_OPTIONS = \[([\s\S]*?)\n\];/)?.[1] ?? "";
const optionen = [...liste.matchAll(/'([a-z_]+)'\s*=>\s*\['prefix'\s*=>\s*'([a-z]+)',\s*'values'\s*=>\s*\[([^\]]*)\]\]/g)].map((t) => ({
    name: t[1],
    praefix: t[2],
    werte: [...t[3].matchAll(/'([a-z]+)'/g)].map((w) => w[1]),
}));
pruefe("DJS_STYLE_OPTIONS mit mindestens vier Einstellungen", optionen.length >= 4, String(optionen.length));
const texte = php.match(/function djs_style_option_texts\(\)[\s\S]*?\n}/)?.[0] ?? "";
for (const option of optionen) {
    pruefe(`${option.name}: mindestens zwei Werte`, option.werte.length >= 2, option.werte.join(", "));
    const vorgabe = setup.match(new RegExp(`"${option.name}"\\s*=>\\s*"([a-z]+)"`))?.[1];
    pruefe(`${option.name}: Vorgabe im Setup ist der erste Wert`, vorgabe === option.werte[0], String(vorgabe));
    const abschnitt = texte.split(new RegExp(`'${option.name}'\\s*=>\\s*\\[`))[1]?.split(/\n {8}\],/)[0] ?? "";
    pruefe(`${option.name}: Name und Beschreibung fuer den Customizer`, /'label'\s*=>\s*__\(/.test(abschnitt) && /'description'\s*=>\s*__\(/.test(abschnitt));
    for (const wert of option.werte) {
        pruefe(`${option.name}: Wert ${wert} hat einen Namen`, new RegExp(`'${wert}'\\s*=>\\s*__\\(`).test(abschnitt));
    }
}
const praefixe = optionen.map((o) => o.praefix);
pruefe("Praefixe eindeutig", new Set(praefixe).size === praefixe.length, praefixe.join(", "));
const klassen = new Set(optionen.flatMap((o) => o.werte.slice(1).map((w) => o.praefix + "-" + w)));
pruefe("Customizer legt die Einstellungen aus der Liste an", /djs_style_option_texts\(\)/.test(lies("functions/customizer/childs/customizer-theme_style.php")));
pruefe("Website setzt die Klassen am <html>", /djs_style_option_classes\(\)/.test(lies("functions/theme/frame.php")));
pruefe("Block-Editor setzt die Klassen", /djs_style_option_classes\(\)/.test(lies("functions/scripts/editor.php")));

// --- Regeln aus CSS (verschachtelt in @layer/@media) ----------------------------------------------
function teile(liste) {
    const out = [];
    let tiefe = 0;
    let akt = "";
    for (const z of liste) {
        if (z === "(") tiefe++;
        if (z === ")") tiefe--;
        if (z === "," && tiefe === 0) {
            out.push(akt.trim());
            akt = "";
        } else {
            akt += z;
        }
    }
    out.push(akt.trim());
    return out.filter(Boolean);
}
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
        if (kopf.startsWith("@keyframes")) {
            // keine Selektoren
        } else if (kopf.startsWith("@")) {
            regeln.push(...regelnAus(rumpf, [...kontext, kopf]));
        } else if (rumpf.includes("{")) {
            // verschachtelte Regel (z. B. @supports im Rumpf): die eigenen Werte zaehlen trotzdem
            regeln.push({ kontext: kontext.join(" | "), kopf, selektoren: teile(kopf), rumpf: rumpf.replace(/[^;{}]*\{[^{}]*\}/g, "") });
        } else {
            regeln.push({ kontext: kontext.join(" | "), kopf, selektoren: teile(kopf), rumpf });
        }
        i = j;
    }
    return regeln;
}
const werteAus = (rumpf) => {
    const werte = new Map();
    for (const teil of rumpf.split(";")) {
        const doppelpunkt = teil.indexOf(":");
        if (doppelpunkt < 0) continue;
        werte.set(teil.slice(0, doppelpunkt).trim(), eng(teil.slice(doppelpunkt + 1)));
    }
    return werte;
};

// --- style-options.css: jeder Selektor beginnt mit einer Stil-Klasse ------------------------------
const regeln = regelnAus(css);
pruefe("style-options.css enthaelt Regeln", regeln.length > 20, String(regeln.length));
const imCss = new Set();
for (const regel of regeln) {
    for (const selektor of regel.selektoren) {
        const vorn = selektor.match(/^(?:html)?(?::is\(([^)]*)\)|(\.[a-z]+-[a-z]+))(?![a-z-])/);
        const genannt = vorn ? (vorn[1] ? vorn[1].split(",").map((k) => k.trim()) : [vorn[2]]) : [];
        const gueltig = genannt.length > 0 && genannt.every((k) => k.startsWith(".") && klassen.has(k.slice(1)));
        pruefe("Selektor beginnt mit der Klasse eines gewaehlten Werts", gueltig, selektor);
        genannt.forEach((k) => imCss.add(k.slice(1)));
    }
}
for (const klasse of klassen) {
    const inTokens = new RegExp(`\\.${klasse}(?![a-z-])`).test(tokens);
    const inMediathek = new RegExp(`\\.${klasse}(?![a-z-])`).test(mediathek);
    pruefe(`Klasse .${klasse} hat ihr CSS`, imCss.has(klasse) || inTokens || inMediathek);
}
// Die Stile der Mediathek gelten nur am Bildschirm (der Druck hat eigene Regeln in derselben Ebene), und ohne Wahl
// aendert sich nichts: Jede Regel mit einer ihrer Klassen beginnt damit
const mediaKlassen = [...klassen].filter((klasse) => /^(shelf|crates)-/.test(klasse));
pruefe("Mediathek: Stile fuer Regal und Kisten in der Liste", mediaKlassen.length >= 4, mediaKlassen.join(", "));
for (const regel of regelnAus(mediathek)) {
    for (const selektor of regel.selektoren) {
        if (!mediaKlassen.some((klasse) => new RegExp(`\\.${klasse}(?![a-z-])`).test(selektor))) continue;
        pruefe("Mediathek: Stil-Regel nur am Bildschirm", /@media[^|]*\bscreen\b/.test(regel.kontext), selektor);
        pruefe("Mediathek: Selektor beginnt mit der Stil-Klasse", /^(:is\()?\.(shelf|crates)-/.test(selektor), selektor);
    }
}
// Die Vorderseite der Platten gibt es nur in den Stilen: sonst und im Druck ist sie nicht da
pruefe("Mediathek: Vorderseite ohne Stil verborgen", regelnAus(mediathek).some((regel) => regel.kopf === ".media-record__face" && !/@media/.test(regel.kontext) && werteAus(regel.rumpf).get("display") === "none"));
pruefe("Mediathek: Vorderseite steht in der Vorlage der Kisten", /class="media-record__face" aria-hidden="true"/.test(lies("template-parts/media/crates.php")));

// --- Flaechenton in tokens.css --------------------------------------------------------------------
const tokenRegeln = regelnAus(tokens);
const block = (kontext, kopf) => {
    const treffer = tokenRegeln.filter((r) => r.kontext === kontext && r.kopf === kopf);
    pruefe(`tokens.css: Block ${kontext ? kontext + " " : ""}${kopf} genau einmal`, treffer.length === 1, String(treffer.length));
    return werteAus(treffer[0]?.rumpf ?? "");
};
const klassisch = block("", ":root, [data-theme]");
const daisy = new Set([...lies("src/css/theme.css").matchAll(/^\s*(--color-[a-z0-9-]+)\s*:/gm)].map((t) => t[1]));
const ton = optionen.find((o) => o.name === "surface_tone");
pruefe("Einstellung surface_tone mit Praefix tone", ton?.praefix === "tone");
const reduziert = "@media (prefers-reduced-transparency: reduce)";
for (const wert of ton?.werte.slice(1) ?? []) {
    const k = ".tone-" + wert;
    const satz = [
        [block("", ":root" + k), block("", `[data-theme="wallstreet-light"]${k}, :root:not([data-theme])${k}`), block("@media (prefers-color-scheme: dark)", ":root:not([data-theme])" + k)],
        [block(reduziert, ":root" + k), block(reduziert, `[data-theme="wallstreet-light"]${k}, :root:not([data-theme])${k}`), block(reduziert + " and (prefers-color-scheme: dark)", ":root:not([data-theme])" + k)],
    ];
    satz.forEach(([dunkel, hell, auto], nr) => {
        const art = nr ? "reduziert" : "Grundblock";
        const schluessel = (m) => [...m.keys()].sort().join(" ");
        pruefe(`tone-${wert} (${art}): Tokens hell wie dunkel`, schluessel(dunkel) === schluessel(hell), schluessel(dunkel) + "\n  " + schluessel(hell));
        pruefe(`tone-${wert} (${art}): Tokens automatisch-dunkel wie dunkel`, schluessel(dunkel) === schluessel(auto), schluessel(auto));
        for (const [name, w] of dunkel) {
            pruefe(`tone-${wert} (${art}): ${name} automatisch-dunkel wie dunkel`, auto.get(name) === w, `${w} / ${auto.get(name)}`);
            pruefe(`tone-${wert}: ${name} gibt es im klassischen Ton`, klassisch.has(name) || daisy.has(name) || name === "--tone-edge");
        }
        if (nr) {
            const grund = satz[0][0];
            for (const name of dunkel.keys()) pruefe(`tone-${wert} (reduziert): ${name} steht auch im Grundblock`, grund.has(name));
        }
    });
}

// --- Knoepfe: jede Regel im Glanzstil hat ihre Selektoren in style-options.css --------------------
// Glanzverlauf, harte Glanzkante als Verlauf und als innerer Schatten (in jeder Groesse)
const GLANZ = [/var\(--btn-edge\) 60%, transparent\)/, /rgb\(255 255 255 \/ 0\.15\) 50%/, /inset 0 [\d.]+(?:em|rem|px) 0 -?[\d.]+(?:em|rem|px)? rgb\(255 255 255 \/ 0\.15\)/];
// Selektor => Grund, warum er beim Glanz bleibt
const AUSNAHMEN = new Map([
    ['.entry-content .btn.not:not([class*="btn-"])', "Altknopf mit eigener Farbe (okay, warn, fail) ohne Icon-Feld"],
    [".glass-dialog__close button", "roter Schliessen-Knopf der Fenster"],
    [".site-search__close button", "roter Schliessen-Knopf der Fenster"],
    ["#script_fullscreen .title_row button.close", "roter Schliessen-Knopf der Fenster"],
    [".cc-window .cc-close", "roter Schliessen-Knopf der Fenster"],
    [".cookie-control #cookie-settings", "Bedienknopf am Rand mit eigener Form (Kasten mit Cookie- und Schrift-Knoepfen)"],
    ["#cookie-settings", "Bedienknopf am Rand mit eigener Form (Kasten mit Cookie- und Schrift-Knoepfen)"],
    [".font-size-controls button", "Bedienknopf am Rand mit eigener Form (Kasten mit Cookie- und Schrift-Knoepfen)"],
    ['.font-size-controls .color_mode[aria-checked="true"]', "Bedienknopf am Rand mit eigener Form (Kasten mit Cookie- und Schrift-Knoepfen)"],
    [".pagination .join > .join-item.btn-primary", "Seitenzahlen: eigener Baustein mit Zustandsfarben je Schema"],
    [
        '.entry-content .wp-block-playlist:not(.has-text-color) .wp-block-playlist__waveform-player:not([data-waveform-player-color], [data-waveform-player-gradient]) .waveform-player:not(.has-play-button-artwork) .waveform-btn',
        "runder Abspielknopf der Playlist (nur Symbol)",
    ],
]);
const cssDateien = readdirSync(new URL("../src/css/", import.meta.url)).filter((d) => d.endsWith(".css") && d !== "editor.css");
const regelnJeDatei = new Map(cssDateien.map((d) => [d, regelnAus(ohneKommentare(lies("src/css/" + d)))]));
// nur Regeln, die selbst etwas zeichnen - die Listen, die nur Variablen setzen, zaehlen nicht
const knopfSelektoren = [...regelnJeDatei.values()]
    .flat()
    .filter((r) => [...werteAus(r.rumpf).keys()].some((name) => !name.startsWith("--")))
    .flatMap((r) => r.selektoren);
const hatStil = (stil, selektor) => knopfSelektoren.some((s) => /^(?:html)?\./.test(s) && s.replace(/^html/, "").startsWith(`.buttons-${stil} `) && s.includes(selektor));
let glanzStellen = 0;
for (const datei of cssDateien.filter((d) => d !== "style-options.css")) {
    for (const regel of regelnJeDatei.get(datei)) {
        const rumpf = eng(regel.rumpf);
        if (!GLANZ.some((g) => g.test(rumpf))) continue;
        for (const selektor of regel.selektoren) {
            glanzStellen++;
            if (AUSNAHMEN.has(selektor)) continue;
            for (const stil of ["satin", "glass"]) {
                pruefe(`${datei}: Glanz-Selektor hat eine Regel fuer .buttons-${stil}`, hatStil(stil, selektor), selektor);
            }
        }
    }
}
pruefe("Glanzstellen gefunden", glanzStellen >= 15, String(glanzStellen));

// --- Blocksatz: das Theme setzt ihn nur ueber das Token, "ueberall" trifft keine Ueberschrift -------
// Literaler Blocksatz erreichte "nirgends" nicht. Ausnahme: Zier-Lineale (text-align-last: justify
// verteilt Ziffern einer Skala, kein Fliesstext).
let blocksatzStellen = 0;
for (const datei of cssDateien.filter((d) => d !== "style-options.css")) {
    for (const regel of regelnJeDatei.get(datei)) {
        const werte = werteAus(regel.rumpf);
        const ausrichtung = werte.get("text-align") ?? "";
        if (!/justify/.test(ausrichtung)) continue;
        blocksatzStellen++;
        const zier = werte.get("text-align-last") === "justify";
        pruefe(`${datei}: Blocksatz ueber var(--prose-justify, justify)`, zier || ausrichtung === "var(--prose-justify, justify)", `${regel.kopf} { text-align: ${ausrichtung} }`);
    }
}
pruefe("Blocksatz-Stellen des Themes gefunden", blocksatzStellen >= 4, String(blocksatzStellen));
pruefe("justified-none setzt das Token", /html\.justified-none\s*\{\s*--prose-justify:\s*start;/.test(css));
const ueberall = regeln.filter((r) => r.selektoren.some((s) => s.startsWith("html.justified-all")));
pruefe("justified-all hat eine Regel", ueberall.length > 0);
for (const regel of ueberall) {
    pruefe("justified-all trifft keine Ueberschrift", !/(?<![\w-])h[1-6](?![\w-])|heading|__title/.test(regel.kopf), regel.kopf);
    pruefe("justified-all mit Silbentrennung", werteAus(regel.rumpf).get("hyphens") === "auto");
}

// --- Variablen ohne Ersatzwert sind gesetzt ------------------------------------------------------
const alleCss = readdirSync(new URL("../src/css/", import.meta.url))
    .filter((d) => d.endsWith(".css"))
    .map((d) => ohneKommentare(lies("src/css/" + d)))
    .join("\n");
const gesetzt = new Set([...alleCss.matchAll(/(--[a-z0-9-]+)\s*:/g)].map((t) => t[1]));
for (const [, name] of css.matchAll(/var\((--[a-z0-9-]+)\)/g)) {
    pruefe(`Variable ${name} ist im CSS gesetzt`, gesetzt.has(name) || /^--color-/.test(name));
}

// --- Umbruchpunkt des Menues: Stil-Klassen am <html> selbst ----------------------------------------
for (const regel of regeln) {
    if (!/\(width (?:>=|<) 70rem\)/.test(regel.kontext)) continue;
    for (const selektor of regel.selektoren) {
        pruefe("Regel am Umbruchpunkt des Menues beginnt mit html.<Klasse>", /^html[.:]/.test(selektor), selektor);
    }
}
const gebaut = lies("assets/dist/theme.css");
const klassenMuster = [...klassen].join("|");
const falsch = [...gebaut.matchAll(new RegExp(`:where\\(html[^ ]*\\) \\.(?:${klassenMuster})(?![\\w-])[^{,]*`, "g"))].map((t) => t[0]);
pruefe("theme.css: keine Bedingung an <html> vor einer Stil-Klasse (nav-compact)", falsch.length === 0, falsch.slice(0, 5).join("\n  "));

// --- Lichtfleck -----------------------------------------------------------------------------------
const js = lies("assets/js/theme.js");
pruefe("theme.js legt den Lichtfleck an", /function initLightSpot\(\)/.test(js) && /initLightSpot\(\);/.test(js) && /"light-spot"/.test(js) && /"light-rim"/.test(js));
pruefe("CSS kennt den Lichtfleck", /\.light-rim \.light-spot/.test(css) && /--spot-x/.test(css) && /--spot-y/.test(css));
pruefe("theme.js setzt --spot-x und --spot-y", /"--spot-x"/.test(js) && /"--spot-y"/.test(js));

if (fehler) {
    console.error(`style-options.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log(`style-options.test.mjs: ok (${optionen.length} Einstellungen, ${regeln.length} Regeln, ${glanzStellen} Glanzstellen)`);
