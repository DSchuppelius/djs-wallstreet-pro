/*
 * Codepoints der Icon-Schrift "Material Icons": Name -> Zeichen.
 *
 * Auf den Seiten ist jeder Name eine Ligatur der Schrift (GSUB): Der Browser setzt "calculate" als
 * ein Zeichen. Wer ohne Ligaturen zeichnet - GD beim Vorschaubild fuer soziale Netzwerke
 * (functions/theme/share_image.php) -, braucht das Zeichen selbst. Die Ligatur zeigt auf eine Glyphe,
 * die cmap der Schrift auf ihr Zeichen (Private Use Area, z. B. calculate = U+EA5F).
 *
 *   node tools/material-icons.mjs   schreibt MaterialIcons-Regular.codepoints neben die Schrift
 *
 * Format wie die Datei "codepoints" von Google: je Zeile "name hex", nach Namen sortiert. Quelle ist
 * die WOFF2-Datei, die die Seiten laden. Kommt eine neue Fassung der Schrift, das Skript neu laufen
 * lassen und die TTF daneben aus derselben Fassung erzeugen; tests/material-icons.test.mjs prueft,
 * dass Liste, WOFF2 und TTF zusammenpassen. Gelesen werden WOFF2, WOFF und TTF/OTF.
 */
import { readFileSync, writeFileSync } from "node:fs";
import { dirname, join, relative } from "node:path";
import { fileURLToPath } from "node:url";
import { brotliDecompressSync, inflateSync } from "node:zlib";

const ROOT = join(dirname(fileURLToPath(import.meta.url)), "..");
export const FONT_DIR = join(ROOT, "assets", "css", "fonts", "icon-material-design");
export const FONT = join(FONT_DIR, "MaterialIcons-Regular.woff2");
export const OUT = join(FONT_DIR, "MaterialIcons-Regular.codepoints");

// Bekannte Tabellen einer WOFF2-Datei (Spezifikation, Abschnitt 4.1), Stelle = Kennzahl im Verzeichnis
const KNOWN = ["cmap", "head", "hhea", "hmtx", "maxp", "name", "OS/2", "post", "cvt ", "fpgm", "glyf", "loca", "prep", "CFF ", "VORG", "EBDT", "EBLC", "gasp", "hdmx", "kern", "LTSH", "PCLT", "VDMX", "vhea", "vmtx", "BASE", "GDEF", "GPOS", "GSUB", "EBSC", "JSTF", "MATH", "CBDT", "CBLC", "COLR", "CPAL", "SVG ", "sbix", "acnt", "avar", "bdat", "bloc", "bsln", "cvar", "fdsc", "feat", "fmtx", "fvar", "gvar", "hsty", "just", "lcar", "mort", "morx", "opbd", "prop", "trak", "Zapf", "Silf", "Glat", "Gloc", "Feat", "Sill"];

/** Tabellen einer Schrift: { tag: Buffer } (WOFF2 und WOFF entpackt, TTF/OTF direkt) */
export function tables(buffer) {
    const out = {};
    const signature = buffer.toString("latin1", 0, 4);
    if (signature === "wOF2") {
        if (buffer.toString("latin1", 4, 8) === "ttcf") throw new Error("WOFF2: Schriftsammlungen werden nicht gelesen");
        const count = buffer.readUInt16BE(12);
        const packed = buffer.readUInt32BE(20);
        let at = 48;
        const base128 = () => {
            let value = 0;
            for (let i = 0; i < 5; i++) {
                const byte = buffer[at++];
                value = value * 128 + (byte & 0x7f);
                if (!(byte & 0x80)) return value;
            }
            throw new Error("WOFF2: Zahl zu lang");
        };
        const list = [];
        for (let i = 0; i < count; i++) {
            const flags = buffer[at++];
            let tag = KNOWN[flags & 0x3f];
            if ((flags & 0x3f) === 63) {
                tag = buffer.toString("latin1", at, at + 4);
                at += 4;
            }
            const version = flags >> 6;
            const size = base128();
            // glyf und loca sind mit Version 0 umgeformt, alle anderen mit einer Version ungleich 0
            const transformed = tag === "glyf" || tag === "loca" ? version === 0 : version !== 0;
            list.push({ tag, size: transformed ? base128() : size });
        }
        const data = brotliDecompressSync(buffer.subarray(at, at + packed));
        let offset = 0;
        for (const table of list) {
            out[table.tag] = data.subarray(offset, offset + table.size);
            offset += table.size;
        }
        return out;
    }
    if (signature === "wOFF") {
        // Je Tabelle: Kennung, Stelle, gepackte Laenge, Laenge (gleich = ungepackt)
        const count = buffer.readUInt16BE(12);
        for (let i = 0; i < count; i++) {
            const entry = 44 + i * 20;
            const tag = buffer.toString("latin1", entry, entry + 4);
            const offset = buffer.readUInt32BE(entry + 4);
            const packed = buffer.readUInt32BE(entry + 8);
            const size = buffer.readUInt32BE(entry + 12);
            const raw = buffer.subarray(offset, offset + packed);
            out[tag] = packed < size ? inflateSync(raw) : raw;
        }
        return out;
    }
    const count = buffer.readUInt16BE(4);
    for (let i = 0; i < count; i++) {
        const entry = 12 + i * 16;
        const tag = buffer.toString("latin1", entry, entry + 4);
        const offset = buffer.readUInt32BE(entry + 8);
        out[tag] = buffer.subarray(offset, offset + buffer.readUInt32BE(entry + 12));
    }
    return out;
}

/** cmap: Glyphe -> Codepoint (Formate 4 und 12), je Glyphe der erste */
function codepointsByGlyph(cmap) {
    const byGlyph = new Map();
    const count = cmap.readUInt16BE(2);
    for (let i = 0; i < count; i++) {
        const sub = cmap.subarray(cmap.readUInt32BE(4 + i * 8 + 4));
        const format = sub.readUInt16BE(0);
        if (format === 4) {
            const segments = sub.readUInt16BE(6) / 2;
            const ends = 14, starts = ends + segments * 2 + 2, deltas = starts + segments * 2, ranges = deltas + segments * 2;
            for (let s = 0; s < segments; s++) {
                const end = sub.readUInt16BE(ends + s * 2), start = sub.readUInt16BE(starts + s * 2);
                const delta = sub.readInt16BE(deltas + s * 2), range = sub.readUInt16BE(ranges + s * 2);
                for (let code = start; code <= end && code !== 0xffff; code++) {
                    let glyph;
                    if (range === 0) glyph = (code + delta) & 0xffff;
                    else {
                        glyph = sub.readUInt16BE(ranges + s * 2 + range + (code - start) * 2);
                        if (glyph) glyph = (glyph + delta) & 0xffff;
                    }
                    if (glyph && !byGlyph.has(glyph)) byGlyph.set(glyph, code);
                }
            }
        } else if (format === 12) {
            const groups = sub.readUInt32BE(12);
            for (let g = 0; g < groups; g++) {
                const start = sub.readUInt32BE(16 + g * 12), end = sub.readUInt32BE(20 + g * 12), first = sub.readUInt32BE(24 + g * 12);
                for (let code = start; code <= end; code++) if (!byGlyph.has(first + code - start)) byGlyph.set(first + code - start, code);
            }
        }
    }
    return byGlyph;
}

/** Glyphen einer Coverage-Tabelle in ihrer Reihenfolge */
function coverage(table) {
    const format = table.readUInt16BE(0);
    const glyphs = [];
    if (format === 1) {
        for (let i = 0, n = table.readUInt16BE(2); i < n; i++) glyphs.push(table.readUInt16BE(4 + i * 2));
    } else if (format === 2) {
        for (let i = 0, n = table.readUInt16BE(2); i < n; i++) {
            const start = table.readUInt16BE(4 + i * 6), end = table.readUInt16BE(6 + i * 6);
            for (let g = start; g <= end; g++) glyphs.push(g);
        }
    }
    return glyphs;
}

/** Alle Icons der Schrift: Map Name -> Codepoint, nach Namen sortiert */
export function iconCodepoints(buffer) {
    const t = tables(buffer);
    if (!t.cmap || !t.GSUB) throw new Error("Schrift ohne cmap oder GSUB");
    const codes = codepointsByGlyph(t.cmap);
    const gsub = t.GSUB;
    const lookups = gsub.subarray(gsub.readUInt16BE(8));
    const icons = new Map();
    for (let l = 0, n = lookups.readUInt16BE(0); l < n; l++) {
        const lookup = lookups.subarray(lookups.readUInt16BE(2 + l * 2));
        const type = lookup.readUInt16BE(0);
        for (let s = 0, m = lookup.readUInt16BE(4); s < m; s++) {
            let sub = lookup.subarray(lookup.readUInt16BE(6 + s * 2));
            let kind = type;
            if (kind === 7) {
                // Erweiterung: dahinter steht die eigentliche Ersetzung
                kind = sub.readUInt16BE(2);
                sub = sub.subarray(sub.readUInt32BE(4));
            }
            if (kind !== 4) continue;
            const firsts = coverage(sub.subarray(sub.readUInt16BE(2)));
            firsts.forEach((first, i) => {
                const set = sub.subarray(sub.readUInt16BE(6 + i * 2));
                for (let k = 0, c = set.readUInt16BE(0); k < c; k++) {
                    // Ligatur: Ergebnis-Glyphe, Anzahl der Teile, die Teile ab dem zweiten
                    const lig = set.subarray(set.readUInt16BE(2 + k * 2));
                    const code = codes.get(lig.readUInt16BE(0));
                    let name = codes.has(first) ? String.fromCodePoint(codes.get(first)) : undefined;
                    for (let x = 1, parts = lig.readUInt16BE(2); x < parts && name !== undefined; x++) {
                        const part = codes.get(lig.readUInt16BE(4 + (x - 1) * 2));
                        name = part === undefined ? undefined : name + String.fromCodePoint(part);
                    }
                    if (name !== undefined && code !== undefined && /^[a-z0-9_]+$/.test(name) && !icons.has(name)) icons.set(name, code);
                }
            });
        }
    }
    return new Map([...icons].sort(([a], [b]) => (a < b ? -1 : a > b ? 1 : 0)));
}

/** Inhalt der Datei .codepoints: je Zeile "name hex" */
export function codepointsText(icons) {
    return [...icons].map(([name, code]) => name + " " + code.toString(16)).join("\n") + "\n";
}

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) {
    const icons = iconCodepoints(readFileSync(FONT));
    writeFileSync(OUT, codepointsText(icons));
    console.log(icons.size + " Icons aus " + relative(process.cwd(), FONT) + " -> " + relative(process.cwd(), OUT));
}
