/*
 * Icon-Schrift Material Icons: Codepoint-Liste und Schriftdateien passen zusammen (tools/material-icons.mjs).
 *   - Die Liste MaterialIcons-Regular.codepoints ist genau die der WOFF2-Datei, die die Seiten laden
 *   - WOFF und TTF daneben haben dieselben Icons auf denselben Zeichen: Die TTF zeichnet das
 *     Vorschaubild fuer soziale Netzwerke (GD, ohne Ligaturen), WOFF und TTF sind Rueckfall im CSS.
 *     Eine aeltere TTF zeigte neuere Icons als leeres Kaestchen.
 *   - Die Standard-Symbole der Tools stehen in der Liste
 */
import { readFileSync } from "node:fs";
import { join } from "node:path";
import { codepointsText, FONT, FONT_DIR, iconCodepoints, OUT } from "../tools/material-icons.mjs";

const fehler = [];
const woff2 = iconCodepoints(readFileSync(FONT));
if (woff2.size < 2000) fehler.push("WOFF2: nur " + woff2.size + " Icons gelesen");
if (readFileSync(OUT, "utf8").replace(/\r\n/g, "\n") !== codepointsText(woff2)) {
    fehler.push("MaterialIcons-Regular.codepoints passt nicht zur WOFF2 - node tools/material-icons.mjs ausfuehren");
}
for (const datei of ["MaterialIcons-Regular.woff", "MaterialIcons-Regular.ttf"]) {
    const icons = iconCodepoints(readFileSync(join(FONT_DIR, datei)));
    const fehlt = [...woff2].filter(([name, code]) => icons.get(name) !== code).map(([name]) => name);
    const mehr = [...icons.keys()].filter((name) => !woff2.has(name));
    if (fehlt.length || mehr.length) {
        fehler.push(datei + ": " + fehlt.length + " Icons fehlen oder stehen anders (" + fehlt.slice(0, 5).join(", ") + "), " + mehr.length + " zusaetzlich");
    }
}
for (const name of ["calculate", "table_chart"]) {
    if (!woff2.has(name)) fehler.push("Standard-Symbol fehlt: " + name);
}

if (fehler.length) {
    console.error("material-icons.test.mjs:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("material-icons.test.mjs: ok (" + woff2.size + " Icons in WOFF2, WOFF und TTF)");
