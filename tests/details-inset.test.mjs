/*
 * Created on   : Fri Jan 01 2027
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : details-inset.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer den Innenabstand des Blocks "Details" (src/css/blocks.css). Aufruf:
 * node tests/details-inset.test.mjs (laeuft auch in npm run check).
 *   - Der Block selbst traegt den seitlichen Innenabstand, die Titelzeile reicht mit genau diesem
 *     Wert als negativem Rand bis an die Kante. Rueckten die Bloecke ueber ihren Aussenrand ein,
 *     schlug das ihren eigenen Rand: ein Bildpaar stand links statt mittig, ein umflossenes Bild
 *     verlor den Abstand zum Text.
 *   - Unten gibt der offene Block den Abstand als Innenabstand. Am letzten Block verlor ein
 *     unterer Aussenrand gegen WordPress (":root :where(.is-layout-flow) > :last-child" setzt ihn
 *     auf 0 und wiegt mehr als eine Regel mit :where) - der Text stiess an die Unterkante.
 */
import { cssRegeln, teileVon, spezifitaet, vergleich } from "./css-regeln.mjs";

let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

const regeln = cssRegeln("blocks.css").filter((r) => r.kontext === "");
const mit = (sel) => regeln.filter((r) => teileVon(r.kopf).includes(sel));
const wert = (sel, eig) => {
    const treffer = mit(sel).filter((r) => r.werte.has(eig));
    return treffer.length ? treffer[treffer.length - 1].werte.get(eig) : undefined;
};

const innen = wert(".entry-content .wp-block-details", "padding-inline");
pruefe("Details: seitlicher Innenabstand am Block", Boolean(innen), String(innen));
pruefe(
    "Titelzeile: negativer Rand gleich dem Innenabstand",
    wert(".entry-content .wp-block-details > summary", "margin-inline") === "-" + innen,
    String(wert(".entry-content .wp-block-details > summary", "margin-inline"))
);
pruefe("Titelzeile: Breite auto (100% liesse rechts den Innenabstand frei)", wert(".entry-content .wp-block-details > summary", "width") === "auto");
pruefe("Offener Block: Innenabstand unten", Boolean(wert(".entry-content .wp-block-details[open]", "padding-block-end")));

for (const r of regeln) {
    for (const sel of teileVon(r.kopf)) {
        const kind = /wp-block-details\)?\s*>\s*(?!summary)/.test(sel) && !/>\s*summary/.test(sel);
        const rand = [...r.werte.keys()].some((e) => /^margin(-inline|-left|-right)?$/.test(e) && e !== "margin-block-end");
        pruefe("Kein seitlicher Aussenrand an den Bloecken im Details", !(kind && rand), sel + " { " + JSON.stringify(Object.fromEntries(r.werte)) + " }");
    }
}

const letzter = ".entry-content :where(.wp-block-details > :last-child:not(summary))";
pruefe("Letzter Block: kein eigener Abstand unten", wert(letzter, "margin-block-end") === "0");

// Die Regel fuer den Innenabstand wiegt mehr als die Layout-Regeln von WordPress (:root + eine Klasse)
pruefe(
    "Innenabstand nicht in :where (muss gegen ungelayerte Regeln bestehen)",
    vergleich(spezifitaet(".entry-content .wp-block-details"), spezifitaet(":root :where(.is-layout-flow) > :last-child")) >= 0
);

if (fehler) {
    console.error(`details-inset.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log("details-inset.test.mjs: ok");
