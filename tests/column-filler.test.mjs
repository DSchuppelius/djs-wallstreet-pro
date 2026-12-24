/*
 * Fuellflaechen am Spaltenende (src/css/components.css, Customizer "Fuellelemente hinzufuegen" und
 * "Vorhandene Elemente fuellen"): node tests/column-filler.test.mjs
 *   - Mit "Vorhandene Elemente fuellen" waechst das letzte Element der Hauptspalte, ihre Fuellflaeche bleibt schmal.
 *   - Die Seitenspalte fuellt mit Fuellflaeche immer diese: Die Widget-Flaeche endet nach dem letzten Widget
 *     (Wunsch des Nutzers 2026-12-24). Ohne Fuellflaeche waechst auch dort das letzte Element.
 *   - Das Inhaltsverzeichnis der Leseansicht ordnet seine Flaeche selbst: Allein in der Spalte reicht es bis
 *     zum Ende (sonst liefe es nicht ueber die ganze Laenge mit), die Fuellflaeche bleibt dann schmal.
 *   - Welche Regel gewinnt, entscheidet die Spezifitaet - der Test rechnet sie nach.
 */
import { cssRegeln, spezifitaet, vergleich } from "./css-regeln.mjs";

let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};
const components = cssRegeln("components.css");
const optionen = cssRegeln("style-options.css");
const regel = (regeln, kopf) => regeln.find((r) => r.kopf === kopf);
const gewinnt = (a, b) => a && b && vergleich(spezifitaet(a.kopf), spezifitaet(b.kopf)) > 0;
const zeige = (a, b) => `${a?.kopf} (${spezifitaet(a?.kopf ?? "")}) gegen ${b?.kopf} (${spezifitaet(b?.kopf ?? "")})`;

const fueller = regel(components, ".columnfiller");
const schmal = regel(components, ".layout--stretch .columnfiller");
const letztes = regel(components, ".layout--stretch > * > :not(.columnfiller):not(:has(~ :not(.columnfiller, script, style, template)))");
const widgets = regel(components, ".layout--stretch > .layout__sidebar:has(> .columnfiller) > :not(.columnfiller, .reading-side)");
const seitenFueller = regel(components, ".layout--stretch > .layout__sidebar > .columnfiller");
const tocAllein = regel(optionen, ".reading-contents .layout__sidebar > .reading-side:not(:has(~ :not(.columnfiller, script, style, template))) ~ *");
const toc = regel(optionen, ".reading-contents .layout__sidebar > .reading-side");

pruefe("Fuellflaeche waechst, mindestens 20px", fueller?.werte.get("flex") === "1 1 1.25rem" && fueller?.werte.get("min-height") === "1.25rem");
pruefe("Mit \"Vorhandene Elemente fuellen\": Fuellflaeche schmal", schmal?.werte.get("flex-grow") === "0");
pruefe("Mit \"Vorhandene Elemente fuellen\": letztes Element waechst", letztes?.werte.get("flex-grow") === "1");
pruefe("Seitenspalte: Widget-Flaeche waechst nicht", widgets?.werte.get("flex-grow") === "0");
pruefe("Seitenspalte: Fuellflaeche waechst", seitenFueller?.werte.get("flex-grow") === "1");
pruefe("Alle in derselben Breiten-Abfrage", [letztes, widgets, seitenFueller].every((r) => r?.kontext === letztes?.kontext && /62rem/.test(r?.kontext ?? "")), [letztes, widgets, seitenFueller].map((r) => r?.kontext).join(" / "));

pruefe("Widget-Flaeche: Ausnahme ueberstimmt \"letztes Element waechst\"", gewinnt(widgets, letztes), zeige(widgets, letztes));
pruefe("Seitenspalte: Fuellflaeche ueberstimmt \"Fuellflaeche schmal\"", gewinnt(seitenFueller, schmal), zeige(seitenFueller, schmal));
pruefe("Verzeichnis allein: seine Regel ueberstimmt die Fuellflaeche der Seitenspalte", tocAllein?.werte.get("flex-grow") === "0" && gewinnt(tocAllein, seitenFueller), zeige(tocAllein, seitenFueller));
pruefe("Verzeichnis waechst selbst und ist von der Ausnahme ausgenommen", toc?.werte.get("flex") === "1 0 auto" && widgets?.kopf.includes(".reading-side"));

if (fehler) {
    console.error(`column-filler.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log("column-filler.test.mjs: ok");
