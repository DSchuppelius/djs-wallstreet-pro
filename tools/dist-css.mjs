/*
 * Nachlauf fuer assets/dist/theme.css und editor.css (npm run build:css, build:editor):
 * nimmt Regeln von daisyUI heraus, die das Theme nicht braucht und die den Browser teuer zu stehen
 * kommen: Aendert sich irgendwo eine Klasse (Header schrumpft, Karussell wechselt), berechnet er
 * ihretwegen weit mehr Stile neu als noetig - beim Scrollen war das als Stocken zu sehen.
 *
 *   .prose :where(a.btn:not(.btn-link)):not(:where([class~=not-prose],[class~=not-prose] *))
 *     Fuer das Tailwind-Typography-Plugin, das Theme nutzt .prose nicht. Wegen "[class~=...] *"
 *     haengt jedes Element an der Klassenliste aller Vorfahren: ein Klassenwechsel am body
 *     berechnete die ganze Seite neu (gemessen 14 ms, ohne die Regel 0,4 ms).
 *
 *   .dropdown>:not(:has(~[class*=dropdown-content])):focus
 *     Nimmt dem Panel eines Dropdowns den Fokusrahmen. Wegen ":has(~[class*=...])" prueft der
 *     Browser bei jedem Klassenwechsel irgendwo die Geschwister neu (gemessen 4 ms je Wechsel,
 *     ohne 0,02 ms). Dasselbe leistet in components.css ".dropdown > .dropdown-content:focus".
 *
 * Aufruf: node tools/dist-css.mjs <datei> [<datei> ...]
 * Test:   tests/style-recalc.test.mjs
 */
import { readFileSync, writeFileSync } from "node:fs";
import { pathToFileURL } from "node:url";

/** Selektoren, deren Regeln wegfallen (Begruendung oben). */
export const TEURE_SELEKTOREN = [/(?:\.|\[class[~*^$|]?=["']?)(?:not-)?prose(?![\w-])/, /:has\(~\s*\[class\*=["']?dropdown-content["']?\]\)/];

/** Selektorliste an den Kommas der obersten Ebene teilen. */
export function selektoren(liste) {
    const teile = [];
    let tiefe = 0;
    let teil = "";
    for (const zeichen of liste) {
        if (zeichen === "(" || zeichen === "[") tiefe++;
        if (zeichen === ")" || zeichen === "]") tiefe--;
        if (zeichen === "," && tiefe === 0) {
            teile.push(teil.trim());
            teil = "";
        } else {
            teil += zeichen;
        }
    }
    teile.push(teil.trim());
    return teile.filter(Boolean);
}

/**
 * Entfernt aus minifiziertem CSS jede Regel, deren Selektoren alle auf eines der Muster passen.
 * Passt nur ein Teil der Liste, bricht der Lauf ab: Dann hat sich die Regel der Bibliothek geaendert
 * und jemand muss hinsehen - lieber kein Build als eine halb entfernte Regel.
 */
export function ohneTeure(css, muster = TEURE_SELEKTOREN) {
    let entfernt = 0;
    const neu = String(css).replace(/([^{}@;]+)\{[^{}]*\}/g, (regel, kopf) => {
        const liste = selektoren(kopf);
        const treffer = liste.filter((selektor) => muster.some((eines) => eines.test(selektor)));
        if (treffer.length === 0) return regel;
        if (treffer.length !== liste.length) {
            throw new Error("Regel passt nur mit einem Teil ihrer Selektoren: " + kopf.trim().slice(0, 200));
        }
        entfernt++;
        return "";
    });
    return { css: neu, entfernt };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    for (const datei of process.argv.slice(2)) {
        try {
            writeFileSync(datei, ohneTeure(readFileSync(datei, "utf8")).css);
        } catch (fehler) {
            console.error("dist-css: " + datei + ": " + fehler.message);
            process.exit(1);
        }
    }
}
