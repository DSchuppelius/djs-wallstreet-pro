/*
 * Fuellflaechen am Spaltenende (src/css/components.css, Customizer "Fuellelemente hinzufuegen" und
 * "Vorhandene Elemente fuellen"): node tests/column-filler.test.mjs
 *   - Mit Fuellflaeche fuellt sie den Rest der Spalte, in beiden Spalten - die Fuellflaechen sind verschieden
 *     hoch (Wunsch des Nutzers 2026-12-24: Widget-Flaeche endet nach dem letzten Widget, "Ueber mich"
 *     streckt seinen Text nicht).
 *   - "Vorhandene Elemente fuellen" streckt das letzte Element nur in Spalten ohne Fuellflaeche.
 *   - Keine Regel haelt die Fuellflaeche schmal - ausser beim Inhaltsverzeichnis der Leseansicht: Allein in
 *     der Spalte reicht es bis zum Ende (sonst liefe es nicht ueber die ganze Laenge mit).
 */
import { readdirSync } from "node:fs";
import { cssRegeln, spezifitaet, vergleich } from "./css-regeln.mjs";

let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};
const alle = readdirSync(new URL("../src/css/", import.meta.url))
    .filter((d) => d.endsWith(".css") && d !== "print.css")
    .flatMap(cssRegeln);
const regel = (datei, kopf) => alle.find((r) => r.datei === datei && r.kopf === kopf);

const TOC_ALLEIN = ".reading-contents .layout__sidebar > .reading-side:not(:has(~ :not(.columnfiller, script, style, template))) ~ *";
const fueller = regel("components.css", ".columnfiller");
const strecken = regel("components.css", ".layout--stretch > :not(:has(> .columnfiller)) > :not(.columnfiller):not(:has(~ :not(.columnfiller, script, style, template)))");
const tocAllein = regel("style-options.css", TOC_ALLEIN);
const toc = regel("style-options.css", ".reading-contents .layout__sidebar > .reading-side");

pruefe("Fuellflaeche waechst, mindestens 20px", fueller?.werte.get("flex") === "1 1 1.25rem" && fueller?.werte.get("min-height") === "1.25rem");
pruefe("Strecken nur in Spalten ohne Fuellflaeche", strecken?.werte.get("flex-grow") === "1" && /62rem/.test(strecken?.kontext ?? ""));

// Niemand sonst nimmt der Fuellflaeche das Wachsen
for (const r of alle) {
    const trifftFueller = /\.columnfiller(?![\w-])\s*$/.test(r.kopf.split(",").pop()) || r.kopf.endsWith("~ *");
    const haelt = r.werte.get("flex-grow") === "0" || /^(none|0 )/.test(r.werte.get("flex") ?? "");
    if (trifftFueller && haelt) pruefe(`${r.datei}: nur das Inhaltsverzeichnis haelt die Fuellflaeche schmal`, r.kopf === TOC_ALLEIN, r.kopf);
}

pruefe("Verzeichnis allein: Fuellflaeche schmal, seine Regel gewinnt", tocAllein?.werte.get("flex-grow") === "0" && vergleich(spezifitaet(tocAllein.kopf), spezifitaet(fueller.kopf)) > 0);
pruefe("Verzeichnis allein: es waechst selbst", toc?.werte.get("flex") === "1 0 auto");

if (fehler) {
    console.error(`column-filler.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log("column-filler.test.mjs: ok");
