/*
 * Created on   : Thu Dec 31 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : header-scroll.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test des festen Headers beim Scrollen (theme.js, initStickyHeader): Ob er verkleinert ist, haengt nur
 * von der Stelle ab, an der die Seite steht - nicht vom Weg dorthin. Bis 3.92.5 lag das Verkleinern eine
 * Header-Hoehe tiefer als das Vergroessern: Nach einem Schritt mit dem Mausrad (100px) war der Header
 * gross, nach zwei Schritten hinunter und einem zurueck an derselben Stelle klein.
 * initStickyHeader laeuft hier im nachgebauten Browser; geprueft werden
 *   - eine Schwelle fuer beide Richtungen (Topbar + 16px), mit und ohne Topbar
 *   - derselbe Zustand an jeder Stelle, hinunter wie hinauf, auch bei Spruengen
 *   - der Inhalt bleibt stehen: Was der Header an Hoehe verliert, steht als Abstand darunter, in jedem
 *     Bild des Uebergangs und in beide Richtungen; solange im Header ein Uebergang laeuft (nicht: eine
 *     Animation in Dauerschleife) und solange die Seite nahe der Schwelle steht, laeuft kein
 *     Scroll-Anchoring. Nur deshalb
 *     braucht es keinen Abstand zwischen zwei Schwellen (sonst kippte der Zustand hin und her - auf
 *     einer Seite mit animiertem Header bis zu 18-mal, gemessen in Chromium)
 *   - nach einer neuen Fensterbreite gilt die gemerkte Ausgangshoehe nicht mehr
 *   - ohne festen Header hoert niemand auf das Scrollen
 * Aufruf: node tests/header-scroll.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";
import vm from "node:vm";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// Quelltext einer Funktion ab ihrem Anfang bis zur passenden Klammer
const block = (quelle, anfang) => {
    const start = quelle.indexOf(anfang);
    if (start === -1) return "";
    let tiefe = 0;
    let i = quelle.indexOf("{", start);
    do {
        tiefe += quelle[i] === "{" ? 1 : quelle[i] === "}" ? -1 : 0;
        i++;
    } while (tiefe > 0 && i < quelle.length);
    return quelle.slice(start, i);
};

const theme = lies("assets/js/theme.js");
const quelle = block(theme, "const rafThrottle = (fn) => {") + ";\n" + block(theme, "function initStickyHeader() {") + "\ninitStickyHeader();";
pruefe(quelle.includes("function initStickyHeader") && quelle.includes("const rafThrottle"), "theme.js: initStickyHeader oder rafThrottle nicht gefunden");

const GROSS = 100;
const KLEIN = 70;
const FENSTER = 900;
// Weit genug unten: Dort gilt das Scroll-Anchoring, ausser waehrend eines Wechsels
const UNTEN = 3000;
const klassen = (liste) => {
    const set = new Set(liste);
    return { contains: (k) => set.has(k), toggle: (k, an) => (an ? set.add(k) : set.delete(k)) };
};

/**
 * Nachgebauter Browser: Header 100px hoch, verkleinert 70px. scroll(y) rollt die Seite und zeichnet ein Bild; wechselt
 * der Zustand, beginnt im Header ein Uebergang (ohne "springt"). hoehe(px) ist ein Bild davon (der ResizeObserver
 * meldet die neue Hoehe), breite(px) ein anders breites Fenster. warte() beendet die Uebergaenge und laesst die Bilder
 * danach vergehen (halten: Die zuletzt gesetzte Hoehe bleibt).
 */
const browser = ({ sticky = true, topbar = 48, springt = false } = {}) => {
    const bilder = [];
    const hoerer = [];
    const beobachter = [];
    const laufend = [];
    let uebergang = null;
    // Uebergang wie im Browser: laeuft, bis ende() sein Versprechen einloest; eine Animation in Dauerschleife
    // (kein CSSTransition) endet nie und darf nicht abgewartet werden
    class CSSTransition {
        playState = "running";
        pending = false;
        constructor() {
            this.finished = new Promise((fertig) => (this.ende = () => ((this.playState = "finished"), fertig())));
        }
    }
    const schleife = { playState: "running", pending: false, finished: new Promise(() => {}) };
    const kopf = {
        classList: klassen(sticky ? ["is-sticky"] : []),
        style: { marginBottom: "", setProperty() {} },
        offsetWidth: 1335,
        getAnimations: () => [schleife, ...laufend],
        get offsetHeight() {
            return uebergang ?? (this.classList.contains("is-scrolled") ? KLEIN : GROSS);
        },
    };
    const kopfHoehen = [];
    const doc = {
        documentElement: {
            style: {
                overflowAnchor: "",
                setProperty: (name, wert) => name === "--header-h" && kopfHoehen.push(wert),
            },
        },
        body: { classList: klassen([]), style: { overflowAnchor: "" } },
        querySelector: (sel) => (sel === "[data-site-header]" ? kopf : sel === ".site-topbar" && topbar ? { offsetHeight: topbar } : null),
    };
    const window = {
        scrollY: 0,
        innerHeight: FENSTER,
        requestAnimationFrame: (fn) => bilder.push(fn),
        addEventListener: (name, fn) => name === "scroll" && hoerer.push(fn),
        setTimeout: () => 0,
        clearTimeout() {},
        ResizeObserver: class {
            constructor(fn) {
                beobachter.push(fn);
            }
            observe() {}
        },
        djsHeaderMetrics: () => ({ width: 1335, top: kopf.offsetHeight, hide: 0, edge: kopf.offsetHeight, height: kopf.offsetHeight }),
    };
    const zeichne = () => bilder.splice(0).forEach((fn) => fn());
    const melde = () => (beobachter.forEach((fn) => fn()), zeichne());
    vm.runInNewContext(quelle, { window, doc, root: doc.documentElement, ResizeObserver: window.ResizeObserver, CSSTransition, PASSIVE: { passive: true }, mqNav: { addEventListener() {} } });
    melde();
    return {
        kopf,
        hoerer,
        kopfHoehen,
        // An <html> und <body>: Safari hoert nur auf <body>, Chromium und Firefox genuegt <html>
        anker: () => (doc.documentElement.style.overflowAnchor === doc.body.style.overflowAnchor ? doc.body.style.overflowAnchor : "ungleich"),
        hoehe(px) {
            uebergang = px;
            melde();
        },
        breite(px) {
            kopf.offsetWidth = px;
            melde();
        },
        async warte(halten = false) {
            if (!halten) uebergang = null;
            // Bilder und eingeloeste Versprechen wechseln sich ab, bis nichts mehr ansteht
            for (let i = 0; i < 6; i++) {
                zeichne();
                laufend.splice(0).forEach((lauf) => lauf.ende());
                await new Promise((weiter) => setImmediate(weiter));
            }
        },
        klein: () => kopf.classList.contains("is-scrolled"),
        scroll(y) {
            const vorher = kopf.classList.contains("is-scrolled");
            window.scrollY = y;
            hoerer.forEach((fn) => fn());
            zeichne();
            if (!springt && vorher !== kopf.classList.contains("is-scrolled")) laufend.push(new CSSTransition());
            return kopf.classList.contains("is-scrolled");
        },
    };
};

// ---- 1. Zwei Schritte hinunter, einer zurueck: an derselben Stelle derselbe Zustand ----
{
    const b = browser();
    const weg = [100, 200, 100, 0, 100].map((y) => b.scroll(y));
    pruefe(weg[0] === weg[2] && weg[2] === weg[4], "Header: bei 100px je nach Weg gross oder klein (hinunter, zurueck, wieder hinunter): " + weg.join(" "));
    pruefe(weg[3] === false, "Header: ganz oben nicht wieder gross");
}

// ---- 2. Eine Schwelle fuer beide Richtungen: Topbar + 16px ----
for (const topbar of [48, 0]) {
    const b = browser({ topbar });
    const schwelle = topbar + 16;
    const hinunter = new Map();
    for (let y = 0; y <= 320; y++) hinunter.set(y, b.scroll(y));
    const anders = [];
    for (let y = 320; y >= 0; y--) b.scroll(y) !== hinunter.get(y) && anders.push(y);
    pruefe(anders.length === 0, `Header (Topbar ${topbar}px): hinauf anders als hinunter bei ${anders[0]}px bis ${anders.at(-1)}px`);
    pruefe(hinunter.get(schwelle) === false && hinunter.get(schwelle + 1) === true, `Header (Topbar ${topbar}px): verkleinert nicht ab ${schwelle + 1}px`);
    // Spruenge (Sprungmarke, "Nach oben"): Es zaehlt nur das Ziel
    pruefe(b.scroll(2000) === true && b.scroll(schwelle) === false && b.scroll(schwelle + 1) === true && b.scroll(0) === false, `Header (Topbar ${topbar}px): nach einem Sprung falscher Zustand`);
}

// ---- 3. Der Inhalt bleibt stehen: Header + Abstand darunter sind in jedem Bild so hoch wie am Anfang ----
{
    const b = browser();
    const platz = () => b.kopf.offsetHeight + (parseFloat(b.kopf.style.marginBottom) || 0);
    const verlauf = [];
    const bild = (px) => (b.hoehe(px), verlauf.push(platz()), b.anker() === "none" || verlauf.push("Anker bei " + px));
    pruefe(b.anker() === "none", "Header: Oben auf der Seite laeuft das Scroll-Anchoring - Safari laesst einen gewaehlten Anker erst mit dem naechsten Layout fallen");
    b.scroll(UNTEN);
    pruefe(b.anker() === "none", "Header: Beim Wechsel laeuft das Scroll-Anchoring weiter - es zieht scrollY hinterher, der Zustand kippt");
    // Die Hoehe bleibt zwischendurch viele Bilder lang gleich (das Logo schrumpft noch): Der Wechsel laeuft weiter
    [100, 91, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 78, 74, 70].forEach(bild);
    await b.warte();
    pruefe(platz() === GROSS && b.kopf.style.marginBottom === GROSS - KLEIN + "px", "Header: verkleinert fehlt der Ausgleich darunter (margin-bottom " + (GROSS - KLEIN) + "px): " + b.kopf.style.marginBottom);
    pruefe(b.anker() === "", "Header: Scroll-Anchoring bleibt weit unten nach dem Uebergang aus");
    pruefe([64 + FENSTER + 1, 64 + FENSTER, 500, 64 + FENSTER + 1].map((y) => (b.scroll(y), b.anker())).join() === ",none,none,", "Header: Scroll-Anchoring nicht genau bis eine Fensterhoehe ueber der Schwelle aus");
    const vorher = b.kopfHoehen.length;
    b.scroll(0);
    pruefe(b.anker() === "none" && platz() === GROSS, "Header: Beim Zurueckwachsen faellt der Ausgleich sofort weg - der Inhalt springt um " + (GROSS - platz()) + "px nach oben");
    [70, 78, 91, 100].forEach(bild);
    pruefe(verlauf.every((wert) => wert === GROSS), "Header: Waehrend des Uebergangs rueckt der Inhalt nach (Platz je Bild, Soll " + GROSS + "): " + verlauf.join(" "));
    pruefe(b.kopfHoehen.length === vorher, "Header: --header-h wird waehrend des Zurueckwachsens mit Zwischenhoehen geschrieben: " + b.kopfHoehen.slice(vorher).join(" "));
    await b.warte();
    pruefe(b.kopf.style.marginBottom === "" && b.anker() === "none", "Header: oben bleibt ein Ausgleich stehen oder das Anchoring laeuft: " + b.kopf.style.marginBottom);
    pruefe(b.kopfHoehen.at(-1) === GROSS + "px", "Header: Zurueck oben wird --header-h nicht neu gemessen: " + b.kopfHoehen.at(-1));
}
// Gescrollt schmaler geworden (Menue eingeklappt): Oben ist der Header so hoch wie verkleinert, der ResizeObserver
// meldet beim Zurueckscrollen nichts - --header-h muss trotzdem neu gemessen werden
{
    const b = browser();
    b.scroll(200);
    await b.warte();
    b.breite(390);
    b.hoehe(KLEIN);
    b.scroll(0);
    await b.warte(true);
    pruefe(b.kopfHoehen.at(-1) === KLEIN + "px", "Header: --header-h bleibt nach dem Zurueckscrollen auf dem alten Wert, wenn sich die Hoehe nicht aendert: " + b.kopfHoehen.at(-1));
    pruefe(b.kopf.style.marginBottom === "", "Header: Ausgleich zur alten Ausgangshoehe bleibt stehen: " + b.kopf.style.marginBottom);
}
// Fenster verkleinert anders breit: Die gemerkte Ausgangshoehe stimmt nicht mehr, oben zaehlt die neue
{
    const b = browser();
    b.scroll(200);
    await b.warte();
    b.breite(900);
    b.scroll(0);
    b.hoehe(126);
    pruefe(b.kopf.style.marginBottom === "", "Header: Nach neuer Fensterbreite gleicht er weiter zur alten Ausgangshoehe aus: " + b.kopf.style.marginBottom);
    await b.warte();
    b.hoehe(126);
    b.scroll(200);
    b.hoehe(77);
    pruefe(b.kopf.style.marginBottom === "49px", "Header: neue Ausgangshoehe 126 nicht gemerkt (verkleinert 77, Ausgleich 49px): " + b.kopf.style.marginBottom);
}
pruefe(/header\.classList\.toggle\("is-scrolled", scrolled\);\s*doc\.body\.classList\.toggle\("body-fixed-top", scrolled\);\s*keepFlow\(\);/.test(quelle), "theme.js: Nach dem Wechsel folgt nicht sofort keepFlow() - der Inhalt rueckte ein Bild lang nach");

// Header ohne Uebergang (springt): Der Wechsel ist nach zwei Bildern vorbei, das Anchoring gilt wieder
{
    const b = browser({ springt: true });
    b.scroll(UNTEN);
    pruefe(b.anker() === "none" && b.kopf.style.marginBottom === GROSS - KLEIN + "px", "Header ohne Uebergang: kein Ausgleich oder Anchoring an beim Wechsel");
    await b.warte();
    pruefe(b.anker() === "", "Header ohne Uebergang: Scroll-Anchoring bleibt aus");
}
// Wechsel zurueck, bevor der erste vorbei ist: Der alte Lauf gibt das Anchoring nicht mitten im neuen frei
{
    const b = browser();
    b.scroll(200);
    b.hoehe(85);
    b.scroll(0);
    b.hoehe(92);
    pruefe(b.anker() === "none" && b.kopf.offsetHeight + parseFloat(b.kopf.style.marginBottom) === GROSS, "Header: Wechsel zurueck mitten im Uebergang - Anchoring an oder Platz falsch: " + b.kopf.style.marginBottom);
    await b.warte();
    pruefe(b.kopf.style.marginBottom === "", "Header: nach dem Wechsel zurueck bleibt ein Ausgleich stehen");
    b.scroll(UNTEN);
    b.scroll(64 + FENSTER + 1);
    pruefe(b.anker() === "none", "Header: Ein abgebrochener Wechsel gibt das Anchoring mitten im naechsten frei");
    await b.warte();
    pruefe(b.anker() === "", "Header: Scroll-Anchoring bleibt nach abgebrochenem und neuem Wechsel aus");
}

// ---- 4. Ohne festen Header: kein Zustand, kein Zuhoerer ----
{
    const b = browser({ sticky: false });
    pruefe(b.hoerer.length === 0 && b.scroll(500) === false, "Header: nicht fest, verkleinert sich aber beim Scrollen");
}

if (fehler.length) {
    console.error("header-scroll: FEHLER\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("header-scroll: ok");
