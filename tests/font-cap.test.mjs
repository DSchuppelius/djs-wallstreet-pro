/*
 * Created on   : Fri Jan 01 2027
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : font-cap.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */

/**
 * Versalhoehe der Seitenschriften: node tests/font-cap.test.mjs
 *
 * Runde Zaehler, Knoten und Titel stutzen ihre Zeile mit text-box: trim-both cap auf die Versalhoehe,
 * die die Schriftdatei meldet (OS/2 sCapHeight). Overlock meldet 0.154 statt 0.666 der
 * Schriftgroesse - die Ziffern sassen damit 2,5 px zu hoch. Geprueft wird:
 *   - Je Seitenschrift (functions/font/site-fonts.json) und je TTF von "SiteFont": Weicht die
 *     gemeldete Versalhoehe um mehr als 0.02 von der Hoehe des H ab, nennt das Stylesheet die wahre
 *     als --cap-site (auf 0.01 genau). Stimmt sie, steht dort kein --cap-site.
 *   - Das CSS rechnet an jeder Stelle mit text-box: trim-both cap mit var(--cap-site, 1cap) bzw.
 *     --cap-head und gleicht den Unterschied zu 1cap oben aus.
 */

import { readFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const fonts = join(root, "assets", "css", "fonts");
let failed = 0;
const check = (name, ok, detail = "") => {
    if (ok) return;
    failed += 1;
    console.error("FEHLER: " + name + (detail ? " - " + detail : ""));
};

/* Aus einer TTF: gemeldete Versalhoehe und Hoehe des H, beide durch die Groesse des Gevierts */
function capOf(file) {
    const b = readFileSync(file);
    const tables = {};
    for (let i = 0; i < b.readUInt16BE(4); i++) tables[b.toString("latin1", 12 + 16 * i, 16 + 16 * i)] = b.readUInt32BE(20 + 16 * i);
    const em = b.readUInt16BE(tables.head + 18);
    const long = b.readInt16BE(tables.head + 50) === 1;
    const os2 = tables["OS/2"];
    const reported = b.readUInt16BE(os2) >= 2 ? b.readInt16BE(os2 + 88) / em : null;
    // Glyphe des H aus der cmap (Format 4, Unicode)
    let glyph = 0;
    const cmap = tables.cmap;
    for (let i = 0; i < b.readUInt16BE(cmap + 2) && !glyph; i++) {
        const sub = cmap + b.readUInt32BE(cmap + 8 + 8 * i);
        if (b.readUInt16BE(sub) !== 4) continue;
        const seg = b.readUInt16BE(sub + 6) / 2;
        const ends = sub + 14, starts = ends + 2 * seg + 2, deltas = starts + 2 * seg, offsets = deltas + 2 * seg;
        for (let s = 0; s < seg; s++) {
            if (b.readUInt16BE(ends + 2 * s) < 0x48) continue;
            if (b.readUInt16BE(starts + 2 * s) > 0x48) break;
            const offset = b.readUInt16BE(offsets + 2 * s);
            glyph = offset === 0 ? (0x48 + b.readUInt16BE(deltas + 2 * s)) & 0xffff : b.readUInt16BE(offsets + 2 * s + offset + 2 * (0x48 - b.readUInt16BE(starts + 2 * s)));
            break;
        }
    }
    if (!glyph || tables.glyf === undefined) return { reported, real: null };
    const at = long ? b.readUInt32BE(tables.loca + 4 * glyph) : 2 * b.readUInt16BE(tables.loca + 2 * glyph);
    return { reported, real: b.readInt16BE(tables.glyf + at + 8) / em };
}

const list = JSON.parse(readFileSync(join(root, "functions", "font", "site-fonts.json"), "utf8")).fonts;
let files = 0;
const special = [];
for (const [slug, font] of Object.entries(list)) {
    const css = readFileSync(join(fonts, font.stylesheet), "utf8").replace(/\/\*[^]*?\*\//g, "");
    const declared = (css.match(/--cap-site\s*:\s*([^;}]+)/) || [])[1];
    const ttfs = new Set();
    for (const rule of css.match(/@font-face\s*\{[^{}]*\}/g) || []) {
        if (!/font-family\s*:\s*["']?SiteFont["']?\s*;/.test(rule)) continue;
        for (const url of rule.matchAll(/url\(\s*['"]?([^'")]+\.ttf)['"]?\s*\)/g)) ttfs.add(url[1]);
    }
    check(slug + ": TTF-Dateien von SiteFont gefunden", ttfs.size > 0);
    let wrong = null;
    for (const ttf of ttfs) {
        const cap = capOf(join(fonts, ttf));
        files += 1;
        check(slug + " " + ttf + ": Hoehe des H lesbar", cap.real > 0.4 && cap.real < 0.9, String(cap.real));
        if (cap.reported === null || Math.abs(cap.reported - cap.real) > 0.02) wrong = cap.real;
        if (declared !== undefined) check(slug + " " + ttf + ": --cap-site nennt die Hoehe des H", /^0?\.\d{1,4}em$/.test(declared.trim()) && Math.abs(parseFloat(declared) - cap.real) <= 0.01, declared + " statt " + cap.real);
    }
    if (wrong !== null) {
        special.push(slug);
        check(slug + ": Datei meldet eine falsche Versalhoehe, Stylesheet nennt die wahre als --cap-site", declared !== undefined, "H = " + wrong.toFixed(3));
    } else {
        check(slug + ": Datei meldet die Versalhoehe richtig, kein --cap-site", declared === undefined, String(declared));
    }
}
check("Overlock ist die Schrift mit falscher Versalhoehe", special.join() === "overlock", special.join());

// Das CSS: keine Stelle stutzt oder rechnet mit cap, ohne die wahre Hoehe auszugleichen
const src = join(root, "src", "css");
const sheet = (name) => readFileSync(join(src, name), "utf8").replace(/\/\*[^]*?\*\//g, "");
let spots = 0;
for (const name of ["sections.css", "guides.css", "solutions.css", "base.css", "components.css", "layout.css", "glass.css", "tiles.css", "media.css", "accent.css"]) {
    const css = sheet(name);
    const trims = (css.match(/text-box\s*:\s*trim-both cap/g) || []).length - (css.match(/@supports (?:not )?\(text-box: trim-both cap alphabetic\)/g) || []).length;
    const fixes = (css.match(/padding-(?:top|block)\s*:[^;]*var\(--cap-(?:site|head)[^;]*- 1cap/g) || []).length;
    spots += trims;
    check(name + ": jede Stelle mit text-box: trim-both cap gleicht die wahre Versalhoehe aus", trims === fixes, trims + " Stellen, " + fixes + " Ausgleiche");
    check(name + ": 1cap nur zusammen mit --cap-site oder --cap-head", (css.match(/[^;{}]*\b1cap\b[^;{}]*/g) || []).every((decl) => /--cap-(?:site|head)/.test(decl)));
}
check("Stellen gefunden", spots === 4, String(spots));
const built = ["theme.css", "guides.css", "solutions.css"].map((name) => readFileSync(join(root, "assets", "dist", name), "utf8")).join("\n");
check("gebaut: Ausgleich steht im ausgelieferten CSS", (built.match(/var\(--cap-(?:site|head)/g) || []).length >= 6);

if (failed) {
    console.error(failed + " Pruefung(en) fehlgeschlagen");
    process.exit(1);
}
console.log("font-cap.test: " + files + " Schriftdateien in " + Object.keys(list).length + " Seitenschriften, " + spots + " Stellen im CSS in Ordnung");
