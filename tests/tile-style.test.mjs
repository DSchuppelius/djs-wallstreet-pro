/*
 * Created on   : Wed Dec 16 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tile-style.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Kachelstile (functions/theme/tile_style.php, src/css/tiles.css).
 * Aufruf: node tests/tile-style.test.mjs (laeuft auch in npm run check).
 *   - Jeder Selektor in tiles.css enthaelt .tool-tiles: Der bisherige Aufbau traegt die Klasse nicht.
 *   - Die Liste in PHP und das CSS kennen dieselben Stile; jeder hat einen Namen fuer den Customizer,
 *     die Vorgabe im Setup ist der erste.
 *   - ::before und ::after der Bereichskarte gehoeren dem Akzentstil: Nur Regeln mit .accent- fassen
 *     sie an, sonst waeren Kachelstil und Akzent nicht frei kombinierbar.
 *   - Die Karten der Tools bekommen kein display: Der Filter blendet sie mit [hidden] aus.
 *   - tiles.css ist ein eigenes Stylesheet, theme.css traegt davon nichts.
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8");
const php = lies("functions/theme/tile_style.php");
const css = lies("src/css/tiles.css").replace(/\/\*[\s\S]*?\*\//g, "");
const setup = lies("theme_setup_data.php");

let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

// --- Stile aus PHP ---------------------------------------------------------------------------
const liste = php.match(/const DJS_TILE_STYLES = \[([\s\S]*?)\n\];/);
pruefe("DJS_TILE_STYLES gefunden", !!liste);
const stile = [...(liste ? liste[1] : "").matchAll(/^\s*'([a-z]+)'\s*=>\s*\[/gm)].map((t) => t[1]);
pruefe("der erste Stil ist der bisherige Aufbau", stile[0] === "classic", String(stile[0]));
pruefe("mindestens ein weiterer Stil", stile.length >= 2, String(stile.length));
const namen = php.match(/function djs_tile_style_labels\(\)[\s\S]*?\n}/)?.[0] ?? "";
for (const stil of stile) {
    pruefe(`Stil ${stil} hat einen Namen fuer den Customizer`, new RegExp(`'${stil}'\\s*=>\\s*__\\(`).test(namen));
}
const vorgabe = setup.match(/"tile_style"\s*=>\s*"([a-z]+)"/)?.[1];
pruefe("Vorgabe im Setup ist der erste Stil", vorgabe === stile[0], String(vorgabe));

// --- Regeln aus dem CSS: Selektoren und Bloecke (ohne @keyframes) --------------------------------
function teile(text) {
    const out = [];
    let tiefe = 0;
    let akt = "";
    for (const z of text) {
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
        // "@layer a, b;" vor einer Regel gehoert nicht zu ihrem Kopf
        const kopf = text.slice(i, auf).split(";").pop().trim();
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
pruefe("tiles.css enthaelt Regeln", regeln.length > 50, String(regeln.length));

const imCss = new Set();
for (const regel of regeln) {
    for (const selektor of regel.selektoren) {
        pruefe("Selektor enthaelt .tool-tiles", /\.tool-tiles(?![a-z-])/.test(selektor) || /\.tool-tiles--[a-z]+/.test(selektor), selektor);
        for (const treffer of selektor.matchAll(/\.tool-tiles--([a-z]+)/g)) imCss.add(treffer[1]);
        if (/\.tool-area-card--(?:hub|x\d)[^\s>+~]*::(?:before|after)$/.test(selektor)) {
            pruefe("::before/::after der Karte nur in Regeln eines Akzents", /\.accent-[a-z]+/.test(selektor), selektor);
        }
        if (/\.tool-hub__cards[^\s>]*\s*>\s*li[^\s>+~]*$/.test(selektor) && !/::/.test(selektor)) {
            pruefe("Karte eines Tools ohne display", !/(?:^|[\s;])display\s*:/.test(regel.rumpf), selektor);
        }
    }
}
for (const name of imCss) {
    pruefe(`Klasse .tool-tiles--${name} gehoert zu einem Stil der Liste`, stile.slice(1).includes(name));
}
for (const stil of stile.slice(1)) {
    pruefe(`Stil ${stil} steht im CSS`, imCss.has(stil));
}

// Farbfelder tragen immer weisse Schrift: ihre Farbe rechnet PHP aus der Themefarbe (4,5:1)
pruefe("custom_style.php liefert die Farbe der Felder", /'--link-color-field'\s*=>\s*djs_theme_surface_color\(\$link\)/.test(lies("functions/scripts/custom_style.php")));
pruefe("tokens.css nimmt sie fuer --field-shine", /--field-shine:\s*var\(--link-color-field\s*,/.test(lies("src/css/tokens.css")));

// --- Eigenes Stylesheet -----------------------------------------------------------------------
pruefe("theme.css bindet tiles.css nicht ein", !/@import[^;]*tiles\.css/.test(lies("src/css/theme.css").replace(/\/\*[\s\S]*?\*\//g, "")));
pruefe("die gebaute theme.css traegt keine Kachelstile", !lies("assets/dist/theme.css").includes(".tool-tiles--"));
const gebaut = lies("assets/dist/tiles.css");
for (const stil of stile.slice(1)) {
    pruefe(`Stil ${stil} steht in der gebauten tiles.css`, gebaut.includes(".tool-tiles--" + stil));
}

if (fehler) {
    console.error(`tile-style.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log(`tile-style.test.mjs: ok (${stile.length} Stile, ${regeln.length} Regeln)`);
