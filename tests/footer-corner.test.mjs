/*
 * Ecke unten rechts: "Nach oben" (footer.php: .page_scrollup) und das Info-Symbol des festen Footers
 * (.site-footer__peek): node tests/footer-corner.test.mjs
 *   - Das Info-Symbol steht mittig ueber "Nach oben": Beide nehmen Abstand zum rechten Rand und Breite aus
 *     denselben Variablen (--scrollup-right, --scrollup-width), keine Regel setzt sie mit eigenen Werten.
 *   - Font Awesome 7 gibt jedem Symbol 1.25em Breite - breiter als der Knopf; der Kreis bekommt seine eigene
 *     Breite und steht in der Mitte des Knopfs.
 *   - Schmale Telefone verkleinern "Nach oben" ueber die Variablen, nicht am Knopf.
 */
import { readdirSync } from "node:fs";
import { cssRegeln, teileVon } from "./css-regeln.mjs";
let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

const alle = readdirSync(new URL("../src/css/", import.meta.url))
    .filter((d) => d.endsWith(".css"))
    .flatMap(cssRegeln);
const layout = alle.filter((r) => r.datei === "layout.css");
const glass = alle.filter((r) => r.datei === "glass.css");
const plugins = alle.filter((r) => r.datei === "plugins.css");

// Variablen: Vorgabe in layout.css, Telefon in plugins.css
const vorgabe = layout.find((r) => r.kopf === ":root" && r.werte.has("--scrollup-right"));
pruefe("layout.css: Vorgabe fuer Abstand und Breite", vorgabe?.werte.get("--scrollup-right") === "1.25rem" && vorgabe?.werte.get("--scrollup-width") === "4.375rem");
const telefon = plugins.find((r) => r.kopf === ":root" && r.werte.has("--scrollup-right"));
pruefe("plugins.css: Telefon verkleinert ueber die Variablen", telefon?.kontext.includes("max-width: 30rem") && telefon.werte.get("--scrollup-right") === "0.5rem" && telefon.werte.get("--scrollup-width") === "2.75rem");

// "Nach oben" und Info-Symbol: rechts und Breite nur aus den Variablen
const knopf = layout.find((r) => r.kopf === ".page_scrollup");
pruefe("Nach oben: Abstand und Breite aus den Variablen", knopf?.werte.get("right") === "var(--scrollup-right)" && knopf?.werte.get("width") === "var(--scrollup-width)");
const peek = [...layout, ...glass].filter((r) => r.kopf === ".site-footer--fixed .site-footer__peek");
pruefe("Info-Symbol: Regeln in layout.css und glass.css", peek.length === 2, peek.map((r) => r.datei).join());
for (const r of peek) {
    pruefe(`Info-Symbol (${r.datei}): Abstand und Breite wie "Nach oben"`, r.werte.get("right") === "var(--scrollup-right)" && r.werte.get("width") === "var(--scrollup-width)");
}
// Trifft ein Selektor den Knopf selbst (nicht etwas darin, nicht nur in :not/:has)?
const ohneKlammern = (sel) => {
    let vorher;
    do {
        vorher = sel;
        sel = sel.replace(/\([^()]*\)/g, "");
    } while (sel !== vorher);
    return sel;
};
const trifftKnopf = (kopf) =>
    teileVon(kopf).some((teil) => {
        const letztes = ohneKlammern(teil).split(/[\s>+~]+/).pop();
        return /\.(page_scrollup|site-footer__peek)(?![\w-])/.test(letztes) && !letztes.includes("::");
    });
pruefe("Auswahl: Knopf selbst", trifftKnopf(".page_scrollup.is-visible") && trifftKnopf("a, .site-footer--fixed .site-footer__peek"));
pruefe("Auswahl: nicht darin, nicht nur in :not/:has", !trifftKnopf(".site-footer--fixed .site-footer__peek i") && !trifftKnopf(".site-footer > :first-child:not(.page_scrollup)") && !trifftKnopf(".site-footer--fixed:has(> .site-footer__peek:hover) > .site-footer__bar"));
for (const r of alle) {
    const betrifft = trifftKnopf(r.kopf);
    for (const eigenschaft of ["right", "width", "inset", "inset-inline", "inset-inline-end", "left"]) {
        const wert = r.werte.get(eigenschaft);
        if (!betrifft || wert === undefined) continue;
        pruefe(`${r.datei}: ${r.kopf} setzt ${eigenschaft} nur ueber die Variablen`, wert.startsWith("var(--scrollup-"), `${eigenschaft}: ${wert}`);
    }
}

// Der Kreis steht in der Mitte des Knopfs
const kreis = glass.find((r) => r.kopf === ".site-footer--fixed .site-footer__peek i");
pruefe("Kreis: eigene Breite statt der 1.25em von Font Awesome", kreis?.werte.get("--fa-width") === "auto");
pruefe("Kreis: mittig im Knopf", kreis?.werte.get("margin-inline") === "auto" && kreis?.werte.get("display") === "block");

if (fehler) {
    console.error(`footer-corner.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log("footer-corner.test.mjs: ok");
