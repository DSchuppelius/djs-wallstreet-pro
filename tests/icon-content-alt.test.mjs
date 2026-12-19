/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : icon-content-alt.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer Icons aus CSS (::before/::after mit content): Ein Icon der Schrift "Material Icons" ist
 * ein Wort ("chevron_right"), das die Schrift als Ligatur zeichnet - Chrome nimmt erzeugten Inhalt
 * aber in den Namen des Links auf: "chevron_right GitHub", "dashboard Alle Beitraege anzeigen".
 * Jedes Icon im gebauten CSS hat deshalb einen leeren Vorlesetext (content: X / ""):
 *   - feste Werte ("expand_more", attr(symbol-name), Zeichen der Font-Awesome-Schrift): die zweite
 *     Deklaration im selben Block; ein Browser ohne die Schreibweise verwirft sie und behaelt die erste
 *   - Werte aus var() (--btn-glyph ...): nur in einem Block hinter @supports (content: "" / ""). Mit
 *     var() gilt die Deklaration beim Lesen immer als gueltig; ein Browser ohne die Schreibweise
 *     verwuerfe sie erst beim Berechnen und zeigte gar kein Icon.
 * Aufruf: node tests/icon-content-alt.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const wurzel = new URL("../", import.meta.url);
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);
const dateien = ["assets/dist/theme.css", "assets/dist/editor.css", "assets/dist/tiles.css", "assets/dist/solutions.css"];

/* Bloecke mit Deklarationen: Selektor, umgebende At-Regeln, Deklarationen (Kommentare und
   Zeichenketten beachtet - ein "{" in content bricht nichts) */
function bloecke(css) {
    const liste = [];
    const stapel = [];
    let start = 0;
    for (let i = 0; i < css.length; i++) {
        const z = css[i];
        if (z === '"' || z === "'") {
            for (i++; i < css.length && css[i] !== z; i++) if (css[i] === "\\") i++;
        } else if (z === "/" && css[i + 1] === "*") {
            i = css.indexOf("*/", i + 2) + 1;
        } else if (z === "{") {
            stapel.push({ kopf: css.slice(start, i).trim(), inhalt: i + 1 });
            start = i + 1;
        } else if (z === "}") {
            const b = stapel.pop();
            const text = css.slice(b.inhalt, i);
            if (!b.kopf.startsWith("@")) liste.push({ selektor: b.kopf, umgebung: stapel.map((s) => s.kopf), text });
            start = i + 1;
        } else if (z === ";" && stapel.length) {
            // Deklarationen vor verschachtelten Regeln gehoeren nicht zum naechsten Kopf
            start = i + 1;
        }
    }
    return liste;
}

/* content-Werte eines Blocks, nur die oberste Ebene (verschachtelte Regeln sind eigene Bloecke) */
const inhalte = (text) => {
    let flach = "";
    let tiefe = 0;
    for (let i = 0; i < text.length; i++) {
        const z = text[i];
        if (z === '"' || z === "'") {
            const ende = i;
            for (i++; i < text.length && text[i] !== z; i++) if (text[i] === "\\") i++;
            if (!tiefe) flach += text.slice(ende, i + 1);
            continue;
        }
        if (z === "{") tiefe++;
        else if (z === "}") tiefe--;
        else if (!tiefe) flach += z;
    }
    return [...flach.matchAll(/(?:^|[;{\s])content\s*:\s*([^;]+)/g)].map((m) => m[1].replace(/\s*!important\s*$/, "").trim());
};

const PUA = /[-]|\\f[0-9a-f]{3}\b/i;
const istIcon = (wert) =>
    /^var\(--[\w-]*glyph\)$/.test(wert) || /^attr\(symbol-name\)$/.test(wert) || /^"[a-z][a-z0-9_]{2,}"$/.test(wert) || (/^"[^"]*"$/.test(wert) && PUA.test(wert));
const mitAlt = (wert) => new RegExp("^" + wert.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + '\\s*/\\s*""$');
const STUETZE = /^@supports\s*\(\s*content\s*:\s*""\s*\/\s*""\s*\)$/;

let anzahl = 0;
for (const datei of dateien) {
    const alle = bloecke(readFileSync(new URL(datei, wurzel), "utf8"));
    for (const block of alle) {
        if (block.umgebung.some((u) => STUETZE.test(u))) continue;
        const werte = inhalte(block.text);
        for (const wert of werte.filter(istIcon)) {
            anzahl++;
            const ort = `${datei}: ${block.selektor.slice(0, 90)} { content: ${wert} }`;
            if (wert.startsWith("var(")) {
                pruefe(!werte.some((w) => mitAlt(wert).test(w)), `${ort} - mit var() nicht im selben Block, sondern hinter @supports (content: "" / "")`);
                const gestuetzt = alle.some((b) => b.selektor === block.selektor && b.umgebung.some((u) => STUETZE.test(u)) && inhalte(b.text).some((w) => mitAlt(wert).test(w)));
                pruefe(gestuetzt, `${ort} - ohne Vorlesetext: fehlt @supports (content: "" / "") { content: ${wert} / "" }`);
            } else {
                const i = werte.indexOf(wert);
                pruefe(werte.slice(i + 1).some((w) => mitAlt(wert).test(w)), `${ort} - ohne Vorlesetext: fehlt content: ${wert} / "" dahinter`);
            }
        }
    }
}
pruefe(anzahl >= 10, `Nur ${anzahl} Icons in content gefunden - erkennt der Test die Werte noch?`);

if (fehler.length) {
    console.error(`icon-content-alt.test: ${fehler.length} Fehler\n- ` + fehler.join("\n- "));
    process.exit(1);
}
console.log(`icon-content-alt.test: ${anzahl} Icons in content, alle ohne Vorlesetext`);
