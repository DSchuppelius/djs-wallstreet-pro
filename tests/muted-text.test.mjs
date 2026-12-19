/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : muted-text.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer gedaempfte Schrift (Token --text-muted-share in src/css/tokens.css).
 * Aufruf: node tests/muted-text.test.mjs (laeuft auch in npm run check).
 *   - Das Token steht genau einmal in tokens.css und ist mindestens 92 %: Weniger hielt live auf
 *     den helleren Glasflaechen des dunklen Schemas die 4,5:1 nicht.
 *   - Keine Regel in src/css daempft mit einem festen Wert unter 92 % - weder per opacity noch per
 *     Textfarbe mit Durchsicht (color-mix(..., transparent), rgb(... / Alpha)). Gedaempfte Schrift
 *     nimmt das Token; feste Werte darunter nur fuer die Liste AUSNAHMEN (Symbole brauchen 3:1,
 *     Zierde und deaktivierte Felder sind von WCAG 1.4.3 ausgenommen), je mit Grund.
 *   - Das Token wird nur fuer Schrift benutzt: in color, -webkit-text-fill-color oder opacity.
 *   - Jede Ausnahme trifft noch eine Regel - sonst ist sie veraltet und faellt aus der Liste.
 */
import { readFileSync, readdirSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);
const GRENZE = 0.92;

// Feste Daempfung unter GRENZE ist hier erlaubt. Muster gegen den ganzen Selektor einer Regel.
const AUSNAHMEN = [
    // Symbole (WCAG 1.4.11: 3:1)
    { muster: /\.material-icons\b/, grund: "Symbol" },
    { muster: /^\.social-links__link$/, grund: "Symbol-Link ohne Schrift" },
    { muster: /^\.tool-fav$/, grund: "Stern-Symbol" },
    { muster: /^\.tool-notice-btn$/, grund: "Schliessen-Symbol" },
    { muster: /\.table-sort(:is\([^)]*\))?::after$/, grund: "Sortierpfeil" },
    { muster: /a\[target="_blank"\].*::after$/, grund: "Symbol fuer externe Ziele" },
    { muster: /^\.page_scrollup\.is-visible$/, grund: "Nach-oben-Symbol" },
    { muster: /\.carousel__(prev|next|pause)\b/, grund: "Pfeil- und Pause-Symbol des Karussells" },
    { muster: /\.tool-area-card__icon$/, grund: "Symbol der Bereichskarte" },
    // Zierde (aria-hidden oder ohne Inhalt)
    { muster: /^\.media-wave > path$/, grund: "Wellenform einer Aufnahme, aria-hidden" },
    { muster: /^\.accent-[a-z]+ .*::before$/, grund: "Muster des Akzentstils" },
    { muster: /^\.accent-titleblock \.card-plate small$/, grund: "Schriftfeld des Akzentstils, aria-hidden" },
    { muster: /^\.accent-binary \.card-bits > span$/, grund: "Binaerzaehler des Akzentstils, aria-hidden" },
    { muster: /^\.accent-zones \.card-zones i/, grund: "Koordinaten des Akzentstils, aria-hidden" },
    { muster: /^\.accent-constellation \.star-sign polyline$/, grund: "Sternbild des Akzentstils" },
    { muster: /^\.quote-card__name::before$/, grund: "Gedankenstrich vor dem Namen" },
    { muster: /^\.quote-card--v4::before$/, grund: "Anfuehrungszeichen als Zierde" },
    { muster: /\.wp-block-separator/, grund: "Trennlinie" },
    { muster: /^\.logo-strip__img$/, grund: "Logo-Bild" },
    { muster: /^\.team-card__placeholder$/, grund: "Platzhalter ohne Foto" },
    // Deaktivierte Bedienelemente (WCAG 1.4.3 nimmt sie aus)
    { muster: /:disabled\b|\.btn-disabled|aria-disabled/, grund: "deaktiviert" },
];

// Kommentare weg, ihre Zeilenumbrueche bleiben (Zeilennummern in den Meldungen)
const ohneKommentare = (css) => css.replace(/\/\*[\s\S]*?\*\//g, (kommentar) => kommentar.replace(/[^\n]/g, ""));

// Deklarationen je Regel: Datei, Zeile, umgebende @-Regeln, Selektor, Eigenschaft, Wert
const deklarationen = [];
const dateien = readdirSync(new URL("../src/css/", import.meta.url)).filter((d) => d.endsWith(".css") && d !== "theme.css");
for (const datei of dateien) {
    const css = ohneKommentare(lies("src/css/" + datei).replace(/\r\n/g, "\n"));
    const stapel = [];
    let anfang = 0;
    for (let i = 0; i < css.length; i++) {
        if (css[i] === "{") {
            stapel.push(css.slice(anfang, i).replace(/\s+/g, " ").trim());
            anfang = i + 1;
        } else if (css[i] === "}" || css[i] === ";") {
            const text = css.slice(anfang, i);
            const doppelpunkt = text.indexOf(":");
            if (doppelpunkt > 0 && stapel.length && !stapel.at(-1).startsWith("@")) {
                const zeile = css.slice(0, anfang + text.search(/\S/)).split("\n").length;
                deklarationen.push({
                    ort: "src/css/" + datei + ":" + zeile,
                    huellen: stapel.slice(0, -1),
                    selektor: stapel.at(-1),
                    eigenschaft: text.slice(0, doppelpunkt).trim().toLowerCase(),
                    wert: text.slice(doppelpunkt + 1).replace(/\s+/g, " ").replace(/\s*!important$/, "").trim(),
                });
            }
            if (css[i] === "}") {
                stapel.pop();
            }
            anfang = i + 1;
        }
    }
}
pruefe(deklarationen.length > 1000, "CSS nicht gelesen: nur " + deklarationen.length + " Deklarationen");

const anteil = (text) => (text.endsWith("%") ? parseFloat(text) / 100 : parseFloat(text));
const benutzt = new Set();
const erlaubt = (d) => {
    const treffer = AUSNAHMEN.find((a) => a.muster.test(d.selektor));
    treffer && benutzt.add(treffer);
    return Boolean(treffer);
};

// 1. Das Token
const definitionen = deklarationen.filter((d) => d.eigenschaft === "--text-muted-share");
pruefe(definitionen.length === 1, "--text-muted-share soll genau einmal gesetzt sein, gefunden: " + definitionen.map((d) => d.ort).join(", "));
for (const d of definitionen) {
    pruefe(d.ort.startsWith("src/css/tokens.css:"), d.ort + ": --text-muted-share gehoert nach tokens.css");
    pruefe(/^\d+(\.\d+)?%$/.test(d.wert) && anteil(d.wert) >= GRENZE, d.ort + ": --text-muted-share ist " + d.wert + ", mindestens " + GRENZE * 100 + " %");
}

// 2. Feste Daempfung unter der Grenze
const SCHRIFTFARBE = ["color", "-webkit-text-fill-color"];
for (const d of deklarationen) {
    if (d.huellen.some((h) => h.startsWith("@keyframes"))) {
        continue;
    }
    const werte = [];
    if (d.eigenschaft === "opacity" && /^(\d*\.?\d+%?)$/.test(d.wert)) {
        werte.push(anteil(d.wert));
    }
    if (SCHRIFTFARBE.includes(d.eigenschaft)) {
        for (const m of d.wert.matchAll(/(\d*\.?\d+)%\s*,\s*transparent\s*\)/g)) {
            werte.push(parseFloat(m[1]) / 100);
        }
        for (const m of d.wert.matchAll(/transparent\s+(\d*\.?\d+)%\s*,/g)) {
            werte.push(1 - parseFloat(m[1]) / 100);
        }
        for (const m of d.wert.matchAll(/\/\s*(\d*\.?\d+%?)\s*\)/g)) {
            werte.push(anteil(m[1]));
        }
    }
    const zuBlass = werte.find((w) => w > 0 && w < GRENZE);
    if (zuBlass !== undefined && !erlaubt(d)) {
        fehler.push(d.ort + " " + d.selektor + " { " + d.eigenschaft + ": " + d.wert + " } - gedaempfte Schrift mit var(--text-muted-share), Symbole/Zierde in AUSNAHMEN");
    }
}

// 3. Das Token nur fuer Schrift
for (const d of deklarationen.filter((d) => d.wert.includes("--text-muted-share"))) {
    pruefe([...SCHRIFTFARBE, "opacity"].includes(d.eigenschaft), d.ort + ": --text-muted-share in " + d.eigenschaft + " - nur fuer Schrift gedacht");
}

// 4. Veraltete Ausnahmen
for (const a of AUSNAHMEN.filter((a) => !benutzt.has(a))) {
    fehler.push("Ausnahme " + a.muster + " (" + a.grund + ") trifft keine Regel mehr - aus der Liste nehmen");
}

if (fehler.length) {
    console.error(fehler.join("\n"));
    process.exit(1);
}
console.log("muted-text: OK (" + deklarationen.length + " Deklarationen, " + AUSNAHMEN.length + " Ausnahmen)");
