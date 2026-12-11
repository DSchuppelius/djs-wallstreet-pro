/*
 * Created on   : Fri Dec 11 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : theme-json.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer theme.json: Die Vorgaben von WordPress (Palette, Schriftgroessen, Abstaende, Schatten)
 * sind abgeschaltet, die Kennungen, auf die gespeicherte Inhalte verweisen, behalten trotzdem einen
 * Wert; jede CSS-Variable des Themes, auf die theme.json zeigt, gibt es in src/css; jeder Name, den
 * der Editor zeigt, steht in der Vorlage und ist ins Deutsche uebersetzt. Aufruf:
 * node tests/theme-json.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync, readdirSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8");
const json = JSON.parse(lies("theme.json"));
const s = json.settings;
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// 1. Vorgaben von WordPress abgeschaltet: Der Editor bietet nur die Werte des Themes an.
for (const [pfad, wert] of [
    ["color.defaultPalette", s.color?.defaultPalette],
    ["typography.defaultFontSizes", s.typography?.defaultFontSizes],
    ["spacing.defaultSpacingSizes", s.spacing?.defaultSpacingSizes],
    ["shadow.defaultPresets", s.shadow?.defaultPresets],
]) {
    pruefe(wert === false, "settings." + pfad + " muss false sein");
}

// 2. Kennungen der WordPress-Vorgaben, auf die gespeicherte Inhalte verweisen (has-large-font-size,
//    var:preset|spacing|50). Ohne die Vorgaben von WordPress bekommen sie ihren Wert nur hier.
//    Die Farben und Schatten von WordPress gibt WordPress weiter aus, nur nicht mehr zur Auswahl.
const slugs = (liste) => new Set((liste ?? []).map((e) => e.slug));
const schrift = slugs(s.typography?.fontSizes);
for (const slug of ["small", "medium", "large", "x-large"]) {
    pruefe(schrift.has(slug), "typography.fontSizes: Kennung " + slug + " fehlt");
}
const abstand = slugs(s.spacing?.spacingSizes);
for (const slug of ["20", "30", "40", "50", "60", "70", "80"]) {
    pruefe(abstand.has(slug), "spacing.spacingSizes: Kennung " + slug + " fehlt");
}

// 3. Jede Variable des Themes in theme.json ist in src/css deklariert.
const css = readdirSync(new URL("../src/css/", import.meta.url))
    .filter((d) => d.endsWith(".css"))
    .map((d) => lies("src/css/" + d))
    .join("\n");
const variablen = new Set([...JSON.stringify(json).matchAll(/var\(\s*(--[\w-]+)/g)].map((m) => m[1]));
for (const name of variablen) {
    if (name.startsWith("--wp--")) continue;
    pruefe(new RegExp("(^|[\\s;{])" + name + "\\s*:", "m").test(css), "theme.json nutzt " + name + ", src/css deklariert es nicht");
}
pruefe(variablen.size > 0, "theme.json: keine Variable des Themes gefunden - Test pruefen");

// 4. Namen, die WordPress aus theme.json uebersetzt (Kontext wie in wp-includes/theme-i18n.json).
const eintraege = (pfad) =>
    new Map([...lies(pfad).matchAll(/msgctxt "([^"]*)"\r?\nmsgid "([^"]*)"\r?\nmsgstr "([^"]*)"/g)].map((m) => [m[1] + "\u0004" + m[2], m[3]]));
const vorlage = eintraege("languages/djs-wallstreet-pro.pot");
const deutsch = eintraege("languages/de_DE.po");
const namen = [
    ["Color name", s.color?.palette],
    ["Font family name", s.typography?.fontFamilies],
    ["Font size name", s.typography?.fontSizes],
    ["Space size name", s.spacing?.spacingSizes],
    ["Shadow name", s.shadow?.presets],
];
let gezaehlt = 0;
for (const [kontext, liste] of namen) {
    for (const eintrag of liste ?? []) {
        // Ohne eigenen Namen nimmt WordPress den (uebersetzten) Namen seiner Vorgabe gleicher Kennung.
        if (!eintrag.name) continue;
        gezaehlt++;
        const schluessel = kontext + "\u0004" + eintrag.name;
        pruefe(vorlage.has(schluessel), 'languages/djs-wallstreet-pro.pot: "' + eintrag.name + '" (' + kontext + ") fehlt");
        pruefe(Boolean(deutsch.get(schluessel)), 'languages/de_DE.po: "' + eintrag.name + '" (' + kontext + ") fehlt oder ist leer");
    }
}

if (fehler.length) {
    console.error("theme-json: " + fehler.length + " Fehler\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("theme-json: Vorgaben, " + variablen.size + " Variablen und " + gezaehlt + " Namen geprueft");
