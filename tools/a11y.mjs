/*
 * Pruefdurchgang Barrierefreiheit gegen eine laufende Installation (siehe ACCESSIBILITY.md).
 * Nicht Teil von npm run check: Er braucht eine Website mit Inhalten und einen Browser.
 *
 *   axe   axe-core mit den Regeln fuer WCAG 2.0 bis 2.2, Stufe A und AA, je Seite
 *   keys  Tab durch die erste Seite: Reihenfolge, sichtbarer Fokus, nichts verdeckt oder unsichtbar
 *   zoom  400 % Zoom (320 x 256 CSS-Pixel): kein waagerechtes Scrollen
 *   namen Namen von Links und Buttons, wie Chrome sie Bildschirmlesern gibt: kein Symbolname darin
 *         ("chevron_right GitHub" - aus CSS ohne content: X / "" oder ein Symbol ohne aria-hidden);
 *         gleiche Namen mit verschiedenen Zielen (WCAG 2.4.9, AAA) werden zum Pruefen gelistet
 *   pixel Kontrast jedes Textes aus den Bildpunkten dahinter - auch auf Verlaeufen, Glanzkanten, Glas
 *         und Bildern, wo axe nicht messen kann (nicht im Standard-Durchgang)
 *
 * Einmalig: npm i --no-save playwright-core axe-core   und ein Chromium (npx playwright install chromium
 *           oder CHROME=/pfad/zum/browser)
 * Aufruf:   BASE=https://example.org node tools/a11y.mjs [axe] [keys] [zoom] [pixel]
 *           PAGES=/,/ein-beitrag/,/?s=test   Seiten (Standard: Startseite, Suche, eine fehlende Seite)
 *           STEPS=40                          Tab-Schritte fuer keys
 *           SCHEME=dark                       Farbschema des Systems (Modus "Automatisch"), Standard light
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
const MODI = process.argv.slice(2).length ? process.argv.slice(2) : ["axe", "keys", "zoom", "namen"];
const axeQuelle = MODI.includes("axe") ? readFileSync(createRequire(import.meta.url).resolve("axe-core/axe.min.js"), "utf8") : "";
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

if (MODI.includes("pixel")) {
    // Je Element mit eigenem Text: die Schrift unsichtbar machen, den Grund darunter fotografieren und
    // je Bildpunkt den Kontrast rechnen; es zaehlt der unguenstigste ohne die aeussersten 2 % fuer
    // Kantenglaettung. 3:1 fuer grosse Schrift und Symbole, sonst 4,5:1. Halbdurchsichtige Schrift
    // (color-mix(... 60%, transparent), opacity am Element oder darueber) wird vorher mit dem
    // Bildpunkt gemischt, wie der Browser sie zeichnet - als volle Farbe gerechnet waere sie zu gut.
    const FENSTER = { width: 1280, height: 900 };
    const seite = await (await browser.newContext({ viewport: FENSTER, colorScheme: process.env.SCHEME || "light", reducedMotion: "reduce" })).newPage();
    // Ausgewertet wird in einer leeren Seite: Die Content-Security-Policy der geprueften Seite
    // (connect-src) verbietet dort oft das Laden des Bildschirmfotos als data:-Adresse
    const rechner = await seite.context().newPage();
    for (const pfad of PAGES) {
        await seite.goto(adresse(pfad), { waitUntil: "networkidle" });
        // ohne Uebergaenge, eingeblendete Inhalte gleich sichtbar
        // Initialen und erste Zeilen haben eigene Farben, die der Inline-Stil nicht erreicht: beim Verstecken mit weg
        await seite.addStyleTag({ content: "*, *::before, *::after { transition: none !important; animation: none !important; caret-color: transparent !important; } .reveal { opacity: 1 !important; transform: none !important; } [data-a11y-stil]::first-letter, [data-a11y-stil]::first-line { color: transparent !important; -webkit-text-fill-color: transparent !important; text-shadow: none !important; }" });
        const kandidaten = await seite.evaluate(() => {
            const liste = [];
            // jede CSS-Farbe (auch oklch(), color-mix()) als sRGB mit Deckkraft 0 bis 255
            const punkt = new OffscreenCanvas(1, 1).getContext("2d", { willReadFrequently: true });
            const srgb = (farbe) => {
                punkt.clearRect(0, 0, 1, 1);
                punkt.fillStyle = farbe;
                punkt.fillRect(0, 0, 1, 1);
                return [...punkt.getImageData(0, 0, 1, 1).data];
            };
            for (const e of document.querySelectorAll("body *")) {
                if (e.closest("math, script, style, noscript, svg, [aria-hidden='true'], .screen-reader-text, .sr-only, #wpadminbar")) {
                    continue;
                }
                const texte = [...e.childNodes].filter((t) => t.nodeType === 3 && t.textContent.trim());
                const cs = getComputedStyle(e);
                const farbe = srgb(cs.color);
                if (!texte.length || cs.visibility !== "visible" || farbe[3] < 128) {
                    continue;
                }
                let deckkraft = 1;
                for (let a = e; a; a = a.parentElement) {
                    deckkraft *= +getComputedStyle(a).opacity;
                }
                if (deckkraft < 0.5) {
                    continue;
                }
                const nr = liste.length;
                e.dataset.a11yPixel = nr;
                const groesse = parseFloat(cs.fontSize);
                const symbol = /material|font ?awesome|dashicons/i.test(cs.fontFamily);
                liste.push({
                    nr,
                    farbe: farbe.slice(0, 3),
                    deckung: (farbe[3] / 255) * deckkraft,
                    gross: symbol || groesse >= 24 || (groesse >= 18.66 && +cs.fontWeight >= 700),
                    was: e.tagName.toLowerCase() + (typeof e.className === "string" && e.className.trim() ? "." + e.className.trim().split(/\s+/).slice(0, 2).join(".") : "") + ' "' + texte.map((t) => t.textContent.trim()).join(" ").slice(0, 30) + '"',
                });
            }
            return liste;
        });
        // Schrift des Elements und seiner Kinder per Inline-Stil mit !important verstecken (schlaegt
        // auch !important in Ebenen) bzw. den alten Inline-Stil zurueckgeben
        const verstecken = (nr, an) =>
            seite.evaluate(([nr, an]) => {
                const e = document.querySelector(`[data-a11y-pixel="${nr}"]`);
                // Der Link um den Text gehoert dazu: Seine Unterstreichung laeuft darunter durch
                const link = e.parentElement?.closest("a");
                for (const x of [...(link ? [link] : []), e, ...e.querySelectorAll("*")]) {
                    if (an) {
                        x.dataset.a11yStil = x.getAttribute("style") ?? "\u0000";
                        for (const k of ["color", "-webkit-text-fill-color", "text-decoration-color"]) {
                            x.style.setProperty(k, "transparent", "important");
                        }
                        x.style.setProperty("text-shadow", "none", "important");
                    } else {
                        x.dataset.a11yStil === "\u0000" ? x.removeAttribute("style") : x.setAttribute("style", x.dataset.a11yStil);
                        delete x.dataset.a11yStil;
                    }
                }
                if (!an) {
                    return null;
                }
                // Text ins Bild holen, dann neu vermessen (Kopf und Inhalte koennen sich verschieben)
                // Gemessen wird je Zeile: Das Rechteck um alle Zeilen enthielte neben kurzen Zeilen
                // fremde Bildpunkte (ein umflossenes Bild, den Link davor in derselben Zeile)
                const rahmen = () => {
                    // Gekuerzte Zeilen (text-overflow) sind in ganzer Laenge gesetzt: nur der sichtbare Teil zaehlt.
                    // Die Flaeche der Glyphen ragt bei grosser Schrift in knapper Zeilenhoehe ueber das
                    // Element hinaus (Tag der Datums-Plakette) - dort liegt nicht der Grund der Schrift
                    const rand = { left: -Infinity, top: -Infinity, right: Infinity, bottom: Infinity };
                    for (let x = e; x && x !== document.body; x = x.parentElement) {
                        if (x === e ? getComputedStyle(x).display !== "contents" : getComputedStyle(x).overflow !== "visible") {
                            const q = x.getBoundingClientRect();
                            rand.left = Math.max(rand.left, q.left);
                            rand.top = Math.max(rand.top, q.top);
                            rand.right = Math.min(rand.right, q.right);
                            rand.bottom = Math.min(rand.bottom, q.bottom);
                        }
                    }
                    const r = [...e.childNodes].filter((t) => t.nodeType === 3 && t.textContent.trim()).flatMap((t) => {
                        const b = document.createRange();
                        b.selectNodeContents(t);
                        return [...b.getClientRects()].map((q) => ({ left: Math.max(q.left, rand.left), top: Math.max(q.top, rand.top), right: Math.min(q.right, rand.right), bottom: Math.min(q.bottom, rand.bottom) }));
                    }).filter((q) => q.right - q.left > 2 && q.bottom - q.top > 4);
                    return r.length ? { x: Math.min(...r.map((q) => q.left)), y: Math.min(...r.map((q) => q.top)), r: Math.max(...r.map((q) => q.right)), u: Math.max(...r.map((q) => q.bottom)), zeilen: r } : null;
                };
                const vorher = rahmen();
                if (!vorher) {
                    return null;
                }
                scrollTo({ top: scrollY + vorher.y - 300, behavior: "instant" });
                const r = rahmen();
                // nur, was obenauf liegt (nicht unter einem Popover, einem anderen Reiter ...)
                // (in der ersten Zeile: Die Mitte aller Zeilen laege bei umflossenem Text auf dem Bild)
                const z = r.zeilen[0];
                const oben = document.elementFromPoint((z.left + z.right) / 2, (z.top + z.bottom) / 2);
                return oben && (oben === e || e.contains(oben)) ? r : null;
            }, [nr, an]);
        const zuSchwach = [];
        let gemessen = 0;
        for (const k of kandidaten) {
            const r = await verstecken(k.nr, true);
            const ausschnitt = r && { x: Math.max(0, Math.round(r.x)), y: Math.max(0, Math.round(r.y)), width: Math.round(r.r - r.x), height: Math.round(r.u - r.y) };
            const bild = ausschnitt && ausschnitt.width > 0 && ausschnitt.height > 0 && ausschnitt.x + ausschnitt.width <= FENSTER.width && ausschnitt.y + ausschnitt.height <= FENSTER.height ? await seite.screenshot({ clip: ausschnitt }) : null;
            await verstecken(k.nr, false);
            if (!bild) {
                continue;
            }
            gemessen++;
            // die Zeilen im Ausschnitt
            const zeilen = r.zeilen.map((q) => [Math.floor(q.left - ausschnitt.x), Math.floor(q.top - ausschnitt.y), Math.ceil(q.right - ausschnitt.x), Math.ceil(q.bottom - ausschnitt.y)]);
            const kontrast = await rechner.evaluate(
                async ([png, farbe, deckung, zeilen]) => {
                    const lin = (c) => ((c /= 255) <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
                    const leucht = (r, g, b) => 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
                    const b = await createImageBitmap(await (await fetch("data:image/png;base64," + png)).blob());
                    const leinwand = new OffscreenCanvas(b.width, b.height).getContext("2d");
                    leinwand.drawImage(b, 0, 0);
                    const d = leinwand.getImageData(0, 0, b.width, b.height).data;
                    const werte = [];
                    for (let i = 0; i < d.length; i += 4) {
                        const x = (i / 4) % b.width;
                        const y = Math.floor(i / 4 / b.width);
                        if (!zeilen.some(([l, o, re, u]) => x >= l && x < re && y >= o && y < u)) {
                            continue;
                        }
                        // Schrift wie gezeichnet: ueber diesem Bildpunkt gemischt (im sRGB-Raum wie der Browser)
                        const grund = leucht(d[i], d[i + 1], d[i + 2]);
                        const schrift = leucht(...farbe.map((c, k) => deckung * c + (1 - deckung) * d[i + k]));
                        werte.push((Math.max(schrift, grund) + 0.05) / (Math.min(schrift, grund) + 0.05));
                    }
                    werte.sort((x, y) => x - y);
                    return werte.length ? werte[Math.floor(werte.length * 0.02)] : Infinity;
                },
                [bild.toString("base64"), k.farbe, k.deckung, zeilen],
            );
            const noetig = k.gross ? 3 : 4.5;
            if (kontrast < noetig) {
                zuSchwach.push(`${kontrast.toFixed(2)}:1 (noetig ${noetig})  ${k.was}`);
            }
        }
        funde += zuSchwach.length;
        console.log(`Pixel ${pfad}: ${gemessen} Texte gemessen, ${zuSchwach.length ? zuSchwach.length + " zu schwach" : "alle lesbar"}`);
        for (const z of zuSchwach) {
            console.log(`   ${z}`);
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

if (MODI.includes("namen")) {
    const kontext = await browser.newContext({ viewport: { width: 1400, height: 1000 } });
    const seite = await kontext.newPage();
    const cdp = await kontext.newCDPSession(seite);
    for (const pfad of PAGES) {
        await seite.goto(adresse(pfad));
        await seite.waitForTimeout(800);
        // Symbole im Namen: Pseudoelement in einer Symbolschrift ohne leeren Vorlesetext, oder ein
        // Symbol-Element, das nicht in einem aria-hidden-Teil steht
        const symbole = await seite.evaluate(() => {
            const schrift = /Material Icons|Font Awesome|FontAwesome/i;
            const liste = [];
            for (const e of document.querySelectorAll("a[href], button, summary, [role='button'], [role='tab']")) {
                if (e.closest("[aria-hidden='true']") || !e.getClientRects().length) {
                    continue;
                }
                const funde = [];
                for (const pseudo of ["::before", "::after"]) {
                    const cs = getComputedStyle(e, pseudo);
                    if (schrift.test(cs.fontFamily) && !/^(none|normal|"\s*")$/.test(cs.content) && !/\/\s*""\s*$/.test(cs.content)) {
                        funde.push(pseudo + " " + cs.content);
                    }
                }
                for (const s of e.querySelectorAll(".material-icons, .material-icons-outlined, [class*='fa-']")) {
                    if (!s.closest("[aria-hidden='true']") && s.textContent.trim()) {
                        funde.push(s.className + ' "' + s.textContent.trim() + '"');
                    }
                }
                if (funde.length) {
                    liste.push(`${e.tagName.toLowerCase()} "${e.textContent.trim().replace(/\s+/g, " ").slice(0, 40)}": ${funde.join(", ")}`);
                }
            }
            return liste;
        });
        // gleiche Namen, verschiedene Ziele - aus dem Barrierefreiheitsbaum von Chrome
        const { nodes } = await cdp.send("Accessibility.getFullAXTree");
        const ziele = new Map();
        for (const n of nodes.filter((k) => k.role?.value === "link" && !k.ignored && k.name?.value && k.backendDOMNodeId)) {
            const { object } = await cdp.send("DOM.resolveNode", { backendNodeId: n.backendDOMNodeId });
            const { result } = await cdp.send("Runtime.callFunctionOn", { objectId: object.objectId, functionDeclaration: "function () { return this.href || ''; }", returnByValue: true });
            const ziel = String(result.value).replace(/#.*$/, "").replace(/\/$/, "");
            ziele.set(n.name.value, (ziele.get(n.name.value) || new Set()).add(ziel));
        }
        const gleich = [...ziele].filter(([, z]) => z.size > 1);
        funde += symbole.length;
        console.log(`Namen ${pfad}: ${symbole.length ? symbole.length + " mit Symbolname" : "kein Symbolname"}${gleich.length ? `, ${gleich.length} gleich bei verschiedenen Zielen (pruefen)` : ""}`);
        for (const z of symbole.slice(0, 10)) {
            console.log(`   ${z}`);
        }
        for (const [name, z] of gleich) {
            console.log(`   pruefen: "${name}" -> ${[...z].join(" , ")}`);
        }
    }
}

await browser.close();
console.log(funde ? `${funde} Fund(e)` : "Nichts gefunden");
process.exit(funde ? 1 : 0);
