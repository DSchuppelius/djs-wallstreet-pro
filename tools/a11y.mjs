/*
 * Pruefdurchgang Barrierefreiheit gegen eine laufende Installation (siehe ACCESSIBILITY.md).
 * Nicht Teil von npm run check: Er braucht eine Website mit Inhalten und einen Browser.
 *
 *   axe   axe-core mit den Regeln fuer WCAG 2.0 bis 2.2, Stufe A und AA, je Seite
 *   keys  Tab durch die erste Seite: Reihenfolge, sichtbarer Fokus, nichts verdeckt oder unsichtbar
 *   zoom  400 % Zoom (320 x 256 CSS-Pixel): kein waagerechtes Scrollen
 *
 * Einmalig: npm i --no-save playwright-core axe-core   und ein Chromium (npx playwright install chromium
 *           oder CHROME=/pfad/zum/browser)
 * Aufruf:   BASE=https://example.org node tools/a11y.mjs [axe] [keys] [zoom]
 *           PAGES=/,/ein-beitrag/,/?s=test   Seiten (Standard: Startseite, Suche, eine fehlende Seite)
 *           STEPS=40                          Tab-Schritte fuer keys
 * Ergebnis: Bericht auf der Konsole; Exit-Code 1, sobald etwas gefunden wurde.
 */
import { readFileSync } from "node:fs";
import { createRequire } from "node:module";
import { chromium } from "playwright-core";

const BASE = (process.env.BASE || "").replace(/\/$/, "");
if (!BASE) {
    console.error("BASE fehlt, z. B. BASE=https://example.org node tools/a11y.mjs");
    process.exit(2);
}
const PAGES = (process.env.PAGES || "/,/?s=test,/diese-seite-gibt-es-nicht/").split(",");
const MODI = process.argv.slice(2).length ? process.argv.slice(2) : ["axe", "keys", "zoom"];
const axeQuelle = readFileSync(createRequire(import.meta.url).resolve("axe-core/axe.min.js"), "utf8");
const adresse = (pfad) => BASE + pfad + (pfad.includes("?") ? "&" : "?") + "a11y=" + Date.now();

const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
let funde = 0;

if (MODI.includes("axe")) {
    const seite = await (await browser.newContext({ viewport: { width: 1400, height: 1000 } })).newPage();
    for (const pfad of PAGES) {
        await seite.goto(adresse(pfad));
        await seite.waitForTimeout(800);
        await seite.addScriptTag({ content: axeQuelle });
        const verstoesse = await seite.evaluate(async () => {
            const tags = ["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa"];
            const r = await window.axe.run(document, { runOnly: { type: "tag", values: tags }, resultTypes: ["violations"] });
            return r.violations.map((v) => ({
                id: v.id,
                hilfe: v.help,
                stellen: v.nodes.map((n) => {
                    const d = n.any[0]?.data;
                    return n.target.join(" ") + (d?.contrastRatio ? ` (${d.contrastRatio}:1, ${d.fgColor} auf ${d.bgColor}, noetig ${d.expectedContrastRatio})` : "");
                }),
            }));
        });
        funde += verstoesse.length;
        console.log(`axe ${pfad}: ${verstoesse.length ? verstoesse.map((v) => v.id + " x" + v.stellen.length).join(", ") : "nichts gefunden"}`);
        for (const v of verstoesse) {
            console.log(`   ${v.id}: ${v.hilfe}\n      ${v.stellen.slice(0, 5).join("\n      ")}`);
        }
    }
}

if (MODI.includes("keys")) {
    const seite = await (await browser.newContext({ viewport: { width: 1400, height: 1000 } })).newPage();
    await seite.goto(adresse(PAGES[0]));
    await seite.waitForTimeout(800);
    const zeilen = [];
    for (let i = 1; i <= +(process.env.STEPS || 40); i++) {
        await seite.keyboard.press("Tab");
        await seite.waitForTimeout(700); // das Theme scrollt weich
        const f = await seite.evaluate(() => {
            const e = document.activeElement;
            if (!e || e === document.body) {
                return null;
            }
            const cs = getComputedStyle(e);
            const r = e.getBoundingClientRect();
            const ring = (cs.outlineStyle !== "none" && parseFloat(cs.outlineWidth) > 0) || cs.boxShadow !== "none";
            const sichtbar = r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < innerHeight && cs.visibility !== "hidden" && cs.opacity !== "0";
            const oben = sichtbar ? document.elementFromPoint(Math.min(Math.max(r.left + r.width / 2, 0), innerWidth - 1), Math.min(Math.max(r.top + Math.min(r.height / 2, 10), 0), innerHeight - 1)) : null;
            const verdeckt = oben && !(oben === e || e.contains(oben) || oben.contains(e));
            // Name ohne Teile, die Bildschirmleser nicht lesen (aria-hidden, z. B. Namen von Symbolen)
            const kopie = e.cloneNode(true);
            kopie.querySelectorAll("[aria-hidden='true']").forEach((x) => x.remove());
            const name = (e.getAttribute("aria-label") || kopie.textContent || e.value || e.getAttribute("href") || "").trim().replace(/\s+/g, " ").slice(0, 40);
            return { was: e.tagName.toLowerCase() + ' "' + name + '"', ring, sichtbar, verdeckt: verdeckt ? oben.tagName.toLowerCase() + "." + String(oben.className).split(" ")[0] : "" };
        });
        if (!f) {
            zeilen.push(`${i}. (Seite verlassen)`);
            continue;
        }
        const probleme = [f.ring ? "" : "kein Fokusrahmen", f.sichtbar ? "" : "nicht im Bild", f.verdeckt ? "verdeckt von " + f.verdeckt : ""].filter(Boolean);
        funde += probleme.length ? 1 : 0;
        zeilen.push(`${i}. ${f.was}${probleme.length ? "  <- " + probleme.join(", ") : ""}`);
    }
    console.log(`Tastatur ${PAGES[0]}:\n   ${zeilen.join("\n   ")}`);
}

if (MODI.includes("zoom")) {
    // 400 % Zoom eines 1280 x 1024 grossen Fensters (WCAG 1.4.10 Umbruch)
    const seite = await (await browser.newContext({ viewport: { width: 320, height: 256 } })).newPage();
    for (const pfad of PAGES) {
        await seite.goto(adresse(pfad));
        await seite.waitForTimeout(800);
        const r = await seite.evaluate(() => ({ breite: document.documentElement.scrollWidth, fenster: document.documentElement.clientWidth }));
        const zuBreit = r.breite > r.fenster;
        funde += zuBreit ? 1 : 0;
        console.log(`Zoom 400 % ${pfad}: ${zuBreit ? `waagerecht scrollbar (${r.breite} > ${r.fenster} px)` : "kein waagerechtes Scrollen"}`);
    }
}

await browser.close();
console.log(funde ? `${funde} Fund(e)` : "Nichts gefunden");
process.exit(funde ? 1 : 0);
