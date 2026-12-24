/*
 * Bilder im Inhalt (src/css/content.css): node tests/content-images.test.mjs
 *   - Ein Bildblock ohne eigene Ausrichtung steht mittig, wie seine Unterschrift (wie im alten Theme).
 *   - Die Bedingung "nicht in einer Galerie" steht an der Abbildung selbst: Ein Selektor wie
 *     ".entry-content :not(.wp-block-gallery) > .wp-block-image" verlangt ein Element ZWISCHEN dem Inhalt und
 *     der Abbildung und trifft Abbildungen direkt im Inhalt nie - so stand es zuerst da.
 *   - Galerien behalten ihre eigene Anordnung, die Unterschrift bleibt mittig.
 */
import { readFileSync } from "node:fs";

const css = readFileSync(new URL("../src/css/content.css", import.meta.url), "utf8")
    .replace(/\r\n/g, "\n")
    .replace(/\/\*[\s\S]*?\*\//g, "");
const eng = (text) => text.replace(/\s+/g, " ").trim();
let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};
const regeln = [...css.matchAll(/([^{}]+)\{([^{}]*)\}/g)].map((m) => ({ kopf: eng(m[1]), rumpf: eng(m[2]) }));
const regel = (kopf) => regeln.find((r) => r.kopf === kopf);

const mitte = regel(".entry-content .wp-block-image:not(.wp-block-gallery > *) :where(img)");
pruefe("Bildblock: Bild mittig", mitte?.rumpf.includes("margin-inline: auto"), mitte?.rumpf);
pruefe("Bildblock: als Block (sonst wirkt der Rand nicht)", regel(".entry-content .wp-block-image :where(img)")?.rumpf.includes("display: block"));
for (const r of regeln) {
    const falsch = /\.entry-content\s+:not\([^)]*\)\s*>\s*\.wp-block-image/.test(r.kopf);
    pruefe("Keine Bedingung, die ein Element zwischen Inhalt und Abbildung verlangt", !falsch, r.kopf);
}
const unterschrift = regel(".entry-content :where(figcaption, .wp-element-caption, .wp-caption-text)");
pruefe("Unterschrift mittig", unterschrift?.rumpf.includes("text-align: center"));

if (fehler) {
    console.error(`content-images.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log("content-images.test.mjs: ok");
