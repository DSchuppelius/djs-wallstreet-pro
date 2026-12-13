/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : accent-style.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Akzentstile (functions/theme/accent_style.php, src/css/accent.css).
 * Aufruf: node tests/accent-style.test.mjs (laeuft auch in npm run check).
 *   - Jeder Selektor in accent.css beginnt mit einer .accent-Klasse: ohne gewaehlten Stil aendert
 *     die Datei nichts, der klassische Stil bleibt, wie er ist.
 *   - Die Liste in PHP und das CSS kennen dieselben Stile; jeder hat einen Namen fuer den Customizer.
 *   - Ein Stil der Familie "mark" liefert seine drei Bilder (linksbuendig, mittig, rechtsbuendig).
 *   - Die Vorgabe im Setup ist der erste Stil der Liste.
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8");
const php = lies("functions/theme/accent_style.php");
const css = lies("src/css/accent.css").replace(/\/\*[\s\S]*?\*\//g, "");
const setup = lies("theme_setup_data.php");

let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

// --- Stile aus PHP ---------------------------------------------------------------------------
const liste = php.match(/const DJS_ACCENT_STYLES = \[([\s\S]*?)\];/);
pruefe("DJS_ACCENT_STYLES gefunden", !!liste);
const stile = [...(liste ? liste[1] : "").matchAll(/'([a-z]+)'\s*=>\s*'([a-z]*)'/g)].map((t) => ({ name: t[1], familie: t[2] }));
pruefe("mindestens der klassische und ein neuer Stil", stile.length >= 2, String(stile.length));
pruefe("der erste Stil ist der klassische, ohne Familie", stile[0]?.name === "classic" && stile[0]?.familie === "");
for (const stil of stile.slice(1)) {
    pruefe(`Stil ${stil.name} hat eine bekannte Familie`, ["mark", "frame"].includes(stil.familie), stil.familie);
}
const namen = php.match(/function djs_accent_style_labels\(\)[\s\S]*?\n}/)?.[0] ?? "";
for (const stil of stile) {
    pruefe(`Stil ${stil.name} hat einen Namen fuer den Customizer`, new RegExp(`'${stil.name}'\\s*=>\\s*__\\(`).test(namen));
}
const vorgabe = setup.match(/"accent_style"\s*=>\s*"([a-z]+)"/)?.[1];
pruefe("Vorgabe im Setup ist der erste Stil", vorgabe === stile[0]?.name, String(vorgabe));

// --- Regeln aus dem CSS: Selektoren und Bloecke (ohne @keyframes) --------------------------------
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
const regeln = [];
(function lese(text) {
    let i = 0;
    while (i < text.length) {
        const auf = text.indexOf("{", i);
        if (auf < 0) break;
        const kopf = text.slice(i, auf).trim();
        let tiefe = 1;
        let j = auf + 1;
        while (j < text.length && tiefe > 0) {
            if (text[j] === "{") tiefe++;
            if (text[j] === "}") tiefe--;
            j++;
        }
        const rumpf = text.slice(auf + 1, j - 1);
        if (kopf.startsWith("@keyframes")) {
            // Schritte einer Animation sind keine Selektoren
        } else if (kopf.startsWith("@")) {
            lese(rumpf);
        } else {
            regeln.push({ selektoren: teile(kopf), rumpf });
        }
        i = j;
    }
})(css);
pruefe("accent.css enthaelt Regeln", regeln.length > 20, String(regeln.length));
for (const regel of regeln) {
    for (const selektor of regel.selektoren) {
        pruefe("Selektor beginnt mit einer .accent-Klasse", /^\.accent-[a-z]+(?![a-z-])/.test(selektor), selektor);
    }
}

// --- PHP und CSS kennen dieselben Stile ---------------------------------------------------------
const imCss = new Set(regeln.flatMap((r) => r.selektoren).map((s) => s.match(/^\.accent-([a-z]+)/)?.[1]).filter(Boolean));
const erlaubt = new Set(["new", "mark", "frame", ...stile.slice(1).map((s) => s.name)]);
for (const name of imCss) {
    pruefe(`Klasse .accent-${name} gehoert zu einem Stil der Liste`, erlaubt.has(name));
}
for (const stil of stile.slice(1)) {
    pruefe(`Stil ${stil.name} steht im CSS`, imCss.has(stil.name));
    if (stil.familie !== "mark") continue;
    const eigene = regeln.filter((r) => r.selektoren.includes(".accent-" + stil.name)).map((r) => r.rumpf).join("\n");
    for (const wert of ["--mark-start", "--mark-mid", "--mark-end"]) {
        pruefe(`Stil ${stil.name} liefert ${wert}`, new RegExp(wert + "\\s*:").test(eigene));
    }
}

if (fehler) {
    console.error(`accent-style.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log(`accent-style.test.mjs: ok (${stile.length} Stile, ${regeln.length} Regeln)`);
