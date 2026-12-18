/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : font-faces.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Stylesheets der Schriften (assets/css/fonts/site_font-faces*.css, local-families.css):
 * Jede genannte Schriftdatei liegt im Theme. Fuer die nach Zeichenbereichen geteilten Schriften
 * (tools/font-ranges.json) gilt ausserdem: Die Bereiche ueberschneiden sich nicht, zu jeder
 * Schrift und jedem Bereich gibt es die Datei, das Stylesheet nennt zu ihr genau diesen Bereich,
 * keine Regel zeigt mehr auf die ungeteilte WOFF2-Datei, und je Familie und Staerke steht der
 * erste Bereich ("latin") vorn - diese Datei laedt das Theme vorab. Aufruf:
 * node tests/font-faces.test.mjs (laeuft auch in npm run check).
 */
import { existsSync, readFileSync, readdirSync } from "node:fs";
import { basename, dirname } from "node:path";

const wurzel = new URL("../", import.meta.url);
const lies = (pfad) => readFileSync(new URL(pfad, wurzel), "utf8");
const gibtEs = (pfad) => existsSync(new URL(pfad, wurzel));
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);
const ordner = "assets/css/fonts/";

/* @font-face-Regeln eines Stylesheets: Familie, Staerke, Dateien, Zeichenbereich */
const regeln = (datei) =>
    [...lies(datei).replace(/\/\*[\s\S]*?\*\//g, "").matchAll(/@font-face\s*{([^}]*)}/g)].map(([, inhalt]) => {
        const wert = (name) => (inhalt.match(new RegExp("(?:^|;)\\s*" + name + "\\s*:\\s*([^;]+)")) || [])[1]?.trim() ?? "";
        return {
            familie: wert("font-family").replace(/["']/g, ""),
            staerke: wert("font-weight") || "400",
            stil: wert("font-style") || "normal",
            dateien: [...wert("src").matchAll(/url\(\s*["']?([^"')]+)["']?\s*\)/g)].map((m) => m[1]),
            bereich: wert("unicode-range").replace(/\s+/g, " "),
        };
    });

// 1. Jede Schriftdatei, die ein Stylesheet nennt, liegt im Theme
// local-families.css: die Schriften unter ihrem Google-Namen (Customizer, Plugins wie der Slider) -
// eine geteilte Schrift muss dort dieselben Dateien nennen, sonst laedt sie zweimal
const stylesheets = readdirSync(new URL(ordner, wurzel)).filter((d) => /^(site_font-faces.*|local-families)\.css$/.test(d));
pruefe(stylesheets.length > 0, "Keine Stylesheets site_font-faces*.css gefunden");
for (const datei of stylesheets) {
    for (const regel of regeln(ordner + datei)) {
        for (const pfad of regel.dateien) {
            pruefe(/^(https?:)?\/\//.test(pfad) || gibtEs(ordner + pfad.replace(/[?#].*$/, "")), datei + ": Schriftdatei fehlt: " + pfad);
        }
    }
}

// 2. Zeichenbereiche ueberschneiden sich nicht
const plan = JSON.parse(lies("tools/font-ranges.json"));
const grenzen = (bereich) =>
    bereich.split(",").map((teil) => {
        const [von, bis] = teil.trim().replace(/^U\+/i, "").split("-");
        return [parseInt(von, 16), parseInt(bis ?? von, 16)];
    });
const namen = Object.keys(plan.ranges);
for (let i = 0; i < namen.length; i++) {
    for (let j = i + 1; j < namen.length; j++) {
        const trifft = grenzen(plan.ranges[namen[i]]).some(([a, b]) => grenzen(plan.ranges[namen[j]]).some(([c, d]) => a <= d && c <= b));
        pruefe(!trifft, "Zeichenbereiche " + namen[i] + " und " + namen[j] + " ueberschneiden sich");
    }
}

// 3. Geteilte Schriften: Datei je Bereich vorhanden, Stylesheet nennt genau diesen Bereich
const alle = stylesheets.flatMap((datei) => regeln(ordner + datei).map((regel) => ({ ...regel, datei })));
for (const schrift of plan.fonts) {
    pruefe(gibtEs(schrift), "tools/font-ranges.json: Schrift fehlt: " + schrift);
    const stamm = basename(schrift).replace(/\.ttf$/, "");
    const unterordner = basename(dirname(schrift)) + "/";
    for (const [name, bereich] of Object.entries(plan.ranges)) {
        const teil = unterordner + stamm + "-" + name + ".woff2";
        pruefe(gibtEs(ordner + teil), "Datei fehlt (tools/font-ranges.py ausfuehren): " + ordner + teil);
        const treffer = alle.filter((regel) => regel.dateien.includes(teil));
        pruefe(treffer.length > 0, "Kein Stylesheet nennt " + teil);
        for (const regel of treffer) {
            pruefe(regel.bereich === bereich, regel.datei + ": " + teil + " braucht unicode-range: " + bereich + " (steht: " + (regel.bereich || "nichts") + ")");
        }
    }
    const ganz = alle.filter((regel) => regel.dateien.includes(unterordner + stamm + ".woff2"));
    pruefe(ganz.length === 0, "Ungeteilte Datei " + stamm + ".woff2 steht noch in: " + [...new Set(ganz.map((r) => r.datei))].join(", "));
}

// 4. Je Familie, Staerke und Stil steht der erste Bereich vorn und jeder Bereich genau einmal
const gruppen = new Map();
for (const regel of alle.filter((r) => r.bereich !== "")) {
    const schluessel = [regel.datei, regel.familie, regel.staerke, regel.stil].join(" | ");
    gruppen.set(schluessel, [...(gruppen.get(schluessel) ?? []), regel.bereich]);
}
pruefe(gruppen.size > 0, "Keine Regel mit unicode-range gefunden");
for (const [schluessel, bereiche] of gruppen) {
    pruefe(bereiche[0] === plan.ranges[namen[0]], schluessel + ": Bereich " + namen[0] + " muss vorn stehen (wird vorab geladen)");
    pruefe(bereiche.length === namen.length && namen.every((name) => bereiche.includes(plan.ranges[name])), schluessel + ": jeder Bereich genau einmal (" + namen.join(", ") + ")");
}

if (fehler.length) {
    console.error("font-faces.test: " + fehler.length + " Fehler\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("font-faces.test: " + alle.length + " Regeln in " + stylesheets.length + " Stylesheets, " + plan.fonts.length + " geteilte Schriften in Ordnung");
