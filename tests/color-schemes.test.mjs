/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : color-schemes.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Farbschemata: Schema-Unterschiede stehen nur in src/css/tokens.css. Im Modus
 * "Automatisch" fehlt data-theme am <html>; dann gilt der helle Block, bei dunkler Systemeinstellung
 * zusaetzlich der automatisch-dunkle Block. Der muss jeden hellen Wert mit dem Wert des dunklen
 * Grundblocks zuruecksetzen - sonst bleibt bei dunklem System ein heller Wert stehen. Ein Baustein,
 * der selbst nach [data-theme="wallstreet-light"] fragt, griffe im Modus "Automatisch" nie (und mit
 * :root:not([data-theme]) auch bei dunklem System). Dazu der Kontrast fester Schema-Farben auf
 * deckendem Grund (Liste KONTRAST). Aufruf: node tests/color-schemes.test.mjs (laeuft auch in
 * npm run check).
 */
import { readFileSync, readdirSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8");
// Kommentare weg, ihre Zeilenumbrueche bleiben (Zeilennummern in den Meldungen)
const ohneKommentare = (css) => css.replace(/\/\*[\s\S]*?\*\//g, (kommentar) => kommentar.replace(/[^\n]/g, ""));
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// Regeln aus tokens.css: je Deklarationsblock die umgebenden @-Regeln, der Selektor und die Werte.
const regeln = [];
{
    const css = ohneKommentare(lies("src/css/tokens.css"));
    const stapel = [];
    let anfang = 0;
    for (let i = 0; i < css.length; i++) {
        const zeichen = css[i];
        if (zeichen === "{") {
            stapel.push({ kopf: css.slice(anfang, i).replace(/\s+/g, " ").trim(), inhalt: i + 1 });
            anfang = i + 1;
        } else if (zeichen === "}") {
            const offen = stapel.pop();
            const text = css.slice(offen.inhalt, i);
            if (!text.includes("{")) {
                const werte = new Map();
                for (const teil of text.split(";")) {
                    const doppelpunkt = teil.indexOf(":");
                    if (doppelpunkt < 0) continue;
                    werte.set(teil.slice(0, doppelpunkt).trim(), teil.slice(doppelpunkt + 1).replace(/\s+/g, " ").trim());
                }
                regeln.push({ kontext: stapel.map((s) => s.kopf).join(" | "), kopf: offen.kopf, werte });
            }
            anfang = i + 1;
        } else if (zeichen === ";") {
            anfang = i + 1;
        }
    }
}
const block = (kontext, kopf) => {
    const treffer = regeln.filter((r) => r.kontext === kontext && r.kopf === kopf);
    pruefe(treffer.length === 1, "tokens.css: Block " + (kontext ? kontext + " " : "") + kopf + " " + treffer.length + "x gefunden");
    return treffer[0]?.werte ?? new Map();
};

const DUNKEL = ":root, [data-theme]";
const HELL = '[data-theme="wallstreet-light"], :root:not([data-theme])';
const AUTO = ":root:not([data-theme])";
const RT = "@media (prefers-reduced-transparency: reduce)";

// 1. Der automatisch-dunkle Block setzt genau die Werte des hellen Blocks, und zwar auf die Werte
//    des dunklen Grundblocks. Den Wert gibt es auch im dunklen Block: Eine Flaeche mit eigenem
//    data-theme="wallstreet-dark" in einer hellen Seite bekaeme sonst den hellen Wert.
let gezaehlt = 0;
for (const [name, hell, auto, dunkel] of [
    ["Farbschema", block("", HELL), block("@media (prefers-color-scheme: dark)", AUTO), [block("", DUNKEL)]],
    [
        "Transparenz reduzieren",
        block(RT, HELL),
        block(RT + " and (prefers-color-scheme: dark)", AUTO),
        [block(RT, DUNKEL), block("", DUNKEL)],
    ],
]) {
    for (const [token, wert] of hell) {
        gezaehlt++;
        const soll = dunkel.find((d) => d.has(token))?.get(token);
        pruefe(soll !== undefined, name + ": " + token + " ist hell gesetzt (" + wert + "), im dunklen Block fehlt es");
        pruefe(auto.has(token), name + ": " + token + " ist hell gesetzt, der automatisch-dunkle Block setzt es nicht zurueck");
        if (soll !== undefined && auto.has(token)) {
            pruefe(auto.get(token) === soll, name + ": " + token + " automatisch-dunkel " + auto.get(token) + ", dunkel " + soll);
        }
    }
    for (const token of auto.keys()) {
        pruefe(hell.has(token), name + ": " + token + " steht im automatisch-dunklen Block, im hellen nicht");
    }
}
pruefe(gezaehlt > 40, "tokens.css: nur " + gezaehlt + " helle Werte gefunden - Test pruefen");

// 2. Bausteine fragen nicht selbst nach dem Schema: kein data-theme, kein prefers-color-scheme
//    ausserhalb von tokens.css und theme.css (Schemata von daisyUI).
const dateien = readdirSync(new URL("../src/css/", import.meta.url)).filter((d) => d.endsWith(".css") && !["tokens.css", "theme.css"].includes(d));
for (const datei of dateien) {
    const zeilen = ohneKommentare(lies("src/css/" + datei)).split("\n");
    zeilen.forEach((zeile, i) => {
        if (/data-theme|prefers-color-scheme/.test(zeile)) {
            fehler.push("src/css/" + datei + ":" + (i + 1) + " fragt nach dem Farbschema - Wert als Token in tokens.css: " + zeile.trim());
        }
    });
}

// 3. Kontrast fester Schema-Farben auf deckendem Grund: Schrift 4,5:1, Symbole 3:1. Glas und
//    Verlaeufe misst die Pixel-Pruefung (tools/a11y.mjs pixel) auf der Seite.
const KONTRAST = [
    ["hell", "--team-card-text", "--team-card-fill", 4.5],
    ["hell", "--card-title", "--team-card-fill", 4.5],
    ["hell", "--team-card-social", "--team-card-fill", 3],
    ["hell", "--pager-idle-text", "--pager-idle-face", 4.5],
    ["hell", "--tag-text", "--tag-fill", 4.5],
    ["dunkel", "--tag-text", "--tag-fill", 4.5],
    ["hell", "--search-field-text", "--search-field", 4.5],
    ["dunkel", "--search-field-text", "--search-field", 4.5],
    ["hell", "--table-text", "--table-row", 4.5],
    ["hell", "--table-text", "--table-row-alt", 4.5],
    ["dunkel", "--table-text", "--table-row", 4.5],
    ["dunkel", "--table-text", "--table-row-alt", 4.5],
];
const schema = { dunkel: block("", DUNKEL), hell: new Map([...block("", DUNKEL), ...block("", HELL)]) };
const farbe = (wert) => {
    let m = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(wert ?? "");
    if (m) {
        const h = m[1].length === 3 ? [...m[1]].map((z) => z + z).join("") : m[1];
        return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16));
    }
    m = /^rgb\((\d+)\s+(\d+)\s+(\d+)(?:\s*\/\s*([\d.]+))?\)$/.exec(wert ?? "");
    return m && (m[4] === undefined || Number(m[4]) === 1) ? [m[1], m[2], m[3]].map(Number) : null;
};
const leuchtdichte = (rgb) => {
    const [r, g, b] = rgb.map((k) => (k /= 255) <= 0.04045 ? k / 12.92 : ((k + 0.055) / 1.055) ** 2.4);
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};
for (const [name, vorn, grund, mindestens] of KONTRAST) {
    const a = farbe(schema[name].get(vorn)), b = farbe(schema[name].get(grund));
    if (!a || !b) {
        fehler.push("Kontrast " + name + ": " + vorn + " (" + schema[name].get(vorn) + ") oder " + grund + " (" + schema[name].get(grund) + ") ist keine deckende Farbe");
        continue;
    }
    const [hoch, tief] = [leuchtdichte(a), leuchtdichte(b)].sort((x, y) => y - x);
    const wert = (hoch + 0.05) / (tief + 0.05);
    pruefe(wert >= mindestens, "Kontrast " + name + ": " + vorn + " auf " + grund + " " + wert.toFixed(2) + ":1, noetig " + mindestens + ":1");
}

if (fehler.length) {
    console.error("color-schemes: " + fehler.length + " Fehler\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("color-schemes: " + gezaehlt + " helle Werte, " + dateien.length + " Dateien und " + KONTRAST.length + " Kontraste geprueft");
