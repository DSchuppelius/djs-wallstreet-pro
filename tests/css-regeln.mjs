/*
 * Gemeinsame Werkzeuge der CSS-Tests (kein eigener Test: tools/check.mjs fuehrt nur *.test.mjs aus).
 *   lies(pfad)          Datei relativ zum Theme, Zeilenenden vereinheitlicht
 *   cssRegeln(datei)    Regeln einer Datei aus src/css: { datei, kontext (@layer/@media), kopf, werte }
 *   regelnAus(text)     dasselbe aus CSS-Text
 *   teileVon(kopf)      Selektorliste an den Kommas der obersten Ebene teilen
 *   spezifitaet(sel)    [ids, Klassen, Typen] nach Selectors 4: :is/:not/:has zaehlen ihr staerkstes
 *                       Argument, :where nichts
 *   vergleich(a, b)     > 0, wenn a gewichtiger ist
 */
import { readFileSync } from "node:fs";

export const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
export const ohneKommentare = (css) => css.replace(/\/\*[\s\S]*?\*\//g, "");
export const eng = (text) => text.replace(/\s+/g, " ").trim();

// Regeln samt Zusammenhang (@layer/@media) aus dem CSS
export function regelnAus(text, kontext = []) {
    const regeln = [];
    let i = 0;
    while (i < text.length) {
        const auf = text.indexOf("{", i);
        if (auf < 0) break;
        const kopf = eng(text.slice(i, auf).split(/[;}]/).pop());
        let tiefe = 1;
        let j = auf + 1;
        while (j < text.length && tiefe > 0) {
            if (text[j] === "{") tiefe++;
            if (text[j] === "}") tiefe--;
            j++;
        }
        const rumpf = text.slice(auf + 1, j - 1);
        if (kopf.startsWith("@") && rumpf.includes("{")) {
            regeln.push(...regelnAus(rumpf, [...kontext, kopf]));
        } else {
            const werte = new Map();
            for (const teil of rumpf.split(";")) {
                const d = teil.indexOf(":");
                if (d > 0) werte.set(teil.slice(0, d).trim(), eng(teil.slice(d + 1)));
            }
            regeln.push({ kontext: kontext.join(" | "), kopf, werte });
        }
        i = j;
    }
    return regeln;
}
// Selektorliste an den Kommas der obersten Ebene teilen
export const teileVon = (kopf) => {
    const teile = [];
    let tiefe = 0;
    let start = 0;
    [...kopf].forEach((z, i) => {
        if (z === "(") tiefe++;
        else if (z === ")") tiefe--;
        else if (z === "," && tiefe === 0) {
            teile.push(kopf.slice(start, i).trim());
            start = i + 1;
        }
    });
    return [...teile, kopf.slice(start).trim()];
};
export const cssRegeln = (datei) => regelnAus(ohneKommentare(lies("src/css/" + datei))).map((r) => ({ ...r, datei }));

export const spezifitaet = (sel) => {
    const s = [0, 0, 0];
    const groesser = (x, y) => x[0] - y[0] || x[1] - y[1] || x[2] - y[2];
    const wort = (i) => {
        while (i < sel.length && /[\w-]/.test(sel[i])) i++;
        return i;
    };
    let i = 0;
    while (i < sel.length) {
        const z = sel[i];
        if (z === "#") (s[0]++, (i = wort(i + 1)));
        else if (z === ".") (s[1]++, (i = wort(i + 1)));
        else if (z === "[") (s[1]++, (i = sel.indexOf("]", i) + 1));
        else if (z === ":" && sel[i + 1] === ":") (s[2]++, (i = wort(i + 2)));
        else if (z === ":") {
            const ende = wort(i + 1);
            const name = sel.slice(i + 1, ende);
            i = ende;
            if (sel[i] === "(") {
                let tiefe = 1;
                let j = i + 1;
                while (j < sel.length && tiefe) {
                    if (sel[j] === "(") tiefe++;
                    if (sel[j] === ")") tiefe--;
                    j++;
                }
                const innen = sel.slice(i + 1, j - 1);
                i = j;
                if (["is", "not", "has"].includes(name)) {
                    const best = teileVon(innen).map((t) => spezifitaet(t.replace(/^[>+~\s]+/, ""))).reduce((m, t) => (groesser(t, m) > 0 ? t : m), [0, 0, 0]);
                    best.forEach((v, k) => (s[k] += v));
                } else if (name !== "where") s[1]++;
            } else if (["before", "after", "first-line", "first-letter"].includes(name)) s[2]++;
            else s[1]++;
        } else if (/[a-z*]/i.test(z)) {
            if (z !== "*") s[2]++;
            i = z === "*" ? i + 1 : wort(i);
        } else i++;
    }
    return s;
};
export const vergleich = (x, y) => x[0] - y[0] || x[1] - y[1] || x[2] - y[2];
