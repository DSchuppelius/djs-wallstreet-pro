/*
 * Nachlauf fuer assets/dist/theme.css (npm run build:css): Menue einklappen, wenn es nicht passt.
 *
 * Ab 70rem steht das Menue waagerecht in einer Zeile (@media (width >= 70rem)), darunter hinter dem
 * Menue-Button (@media (width < 70rem)). Passt es auch auf breitem Bildschirm nicht neben Logo und
 * Werkzeuge, setzt assets/js/header-fit.js die Klasse nav-compact an <html> - dann gilt der Aufbau
 * schmaler Bildschirme. Damit keine Regel doppelt im Quelltext steht, ergaenzt dieser Nachlauf:
 *   - Regeln im Block fuer breite Bildschirme gelten nur ohne nav-compact (davor steht
 *     :where(html:not(.nav-compact)); :where() aendert die Spezifitaet nicht),
 *   - hinter jedem Block fuer schmale Bildschirme stehen seine Regeln noch einmal fuer
 *     html.nav-compact - an derselben Stelle der Kaskade, also mit demselben Gewicht.
 * Lightning CSS schreibt die Bloecke als "@media (min-width:70rem)" und "@media not all and
 * (min-width:70rem)". Steht 70rem in einer anderen Bedingung, bricht der Lauf ab: Dann muss jemand
 * die Regel ansehen - lieber kein Build als ein Menue, das halb einklappt.
 *
 * Aufruf: node tools/nav-compact.mjs <datei>
 * Test:   tests/nav-compact.test.mjs
 */
import { readFileSync, writeFileSync } from "node:fs";
import { pathToFileURL } from "node:url";
import { selektoren } from "./dist-css.mjs";

export const KLASSE = "nav-compact";
export const BREIT = "@media (min-width:70rem){";
export const SCHMAL = "@media not all and (min-width:70rem){";
export const OHNE = ":not(." + KLASSE + ")";
export const MIT = "." + KLASSE;

/** Index der schliessenden Klammer zur oeffnenden bei start; Zeichenketten zaehlen nicht mit. */
export function schluss(css, start) {
    let tiefe = 0;
    let zitat = "";
    for (let i = start; i < css.length; i++) {
        const zeichen = css[i];
        if (zitat) {
            if (zeichen === "\\") i++;
            else if (zeichen === zitat) zitat = "";
        } else if (zeichen === '"' || zeichen === "'") {
            zitat = zeichen;
        } else if (zeichen === "{") {
            tiefe++;
        } else if (zeichen === "}" && --tiefe === 0) {
            return i;
        }
    }
    throw new Error("Block ohne Ende ab Zeichen " + start);
}

/** Selektor unter eine Bedingung an <html> stellen, ohne seine Spezifitaet zu aendern. */
export function unter(selektor, bedingung) {
    // Beginnt er mit html oder :root selbst, kommt die Bedingung an dieses Element
    const anfang = selektor.match(/^(html|:root)(?![\w-])/);
    if (anfang) return anfang[1] + ":where(" + bedingung + ")" + selektor.slice(anfang[1].length);
    return ":where(html" + bedingung + ") " + selektor;
}

/** Alle Regeln eines Blockinhalts unter die Bedingung stellen (verschachtelte Bloecke rekursiv). */
function regeln(inhalt, bedingung) {
    let aus = "";
    let i = 0;
    while (i < inhalt.length) {
        const auf = inhalt.indexOf("{", i);
        if (auf < 0) {
            aus += inhalt.slice(i);
            break;
        }
        const kopf = inhalt.slice(i, auf);
        const zu = schluss(inhalt, auf);
        const koerper = inhalt.slice(auf + 1, zu);
        const name = kopf.trim();
        if (/70rem/.test(name)) {
            throw new Error("Umbruchpunkt des Menues in einem Block am Umbruchpunkt: " + name);
        }
        if (/^@(-webkit-)?keyframes\b/.test(name)) {
            aus += kopf + "{" + koerper + "}";
        } else if (name.startsWith("@")) {
            aus += kopf + "{" + regeln(koerper, bedingung) + "}";
        } else {
            aus += selektoren(kopf).map((selektor) => unter(selektor, bedingung)).join(",") + "{" + koerper + "}";
        }
        i = zu + 1;
    }
    return aus;
}

/**
 * Ergaenzt das gebaute Stylesheet um den eingeklappten Zustand (siehe oben).
 * Rueckgabe: neues CSS und die Zahl der Bloecke fuer breite und fuer schmale Bildschirme.
 */
export function mitEinklappen(css) {
    css = String(css);
    if ([":where(html" + OHNE + ")", ":where(html" + MIT + ")"].some((marke) => css.includes(marke))) {
        throw new Error("Das Stylesheet traegt die Regeln fuer " + KLASSE + " schon - zweimal bearbeitet?");
    }
    for (const [bedingung] of css.matchAll(/@media[^{]*70rem[^{]*\{/g)) {
        if (bedingung !== BREIT && bedingung !== SCHMAL) {
            throw new Error("Unbekannte Bedingung am Umbruchpunkt des Menues: " + bedingung);
        }
    }

    let aus = "";
    let i = 0;
    let breit = 0;
    let schmal = 0;
    for (;;) {
        const b = css.indexOf(BREIT, i);
        const s = css.indexOf(SCHMAL, i);
        if (b < 0 && s < 0) {
            aus += css.slice(i);
            break;
        }
        const istBreit = s < 0 || (b >= 0 && b < s);
        const anfang = istBreit ? b : s;
        const kopf = istBreit ? BREIT : SCHMAL;
        const zu = schluss(css, anfang + kopf.length - 1);
        const inhalt = css.slice(anfang + kopf.length, zu);
        if (istBreit) {
            aus += css.slice(i, anfang) + kopf + regeln(inhalt, OHNE) + "}";
            breit++;
        } else {
            aus += css.slice(i, zu + 1) + regeln(inhalt, MIT);
            schmal++;
        }
        i = zu + 1;
    }
    return { css: aus, breit, schmal };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    for (const datei of process.argv.slice(2)) {
        try {
            const { css, breit, schmal } = mitEinklappen(readFileSync(datei, "utf8"));
            if (!breit || !schmal) throw new Error("keine Bloecke am Umbruchpunkt des Menues gefunden");
            writeFileSync(datei, css);
        } catch (fehler) {
            console.error("nav-compact: " + datei + ": " + fehler.message);
            process.exit(1);
        }
    }
}
