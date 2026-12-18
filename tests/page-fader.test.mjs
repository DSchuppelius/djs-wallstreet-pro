/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : page-fader.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Ladeblende (Customizer "Fader"): Sie darf beim Ausblenden nicht zurueckspringen
 * und nicht stocken. Gemessen auf daniel-schuppelius.de (Dezember 2026, nach dem Umstieg auf
 * HTTP/2): Kam die Seite, waehrend die Blende noch einblendete, merkte sich das Skript die
 * Deckkraft, wartete 200 ms - in denen das CSS weiter bis 1 einblendete - und sprang dann auf den
 * alten Wert zurueck (0,78 -> 1 -> 0,78 -> 0). Kam die Freigabe nach 2,5 s vor dem load-Ereignis,
 * setzte der zweite Aufruf mitten im Ausblenden neu an. Und weil die Freigabe nach 8 s ebenfalls
 * die Deckkraft animierte, lief jede Ein- und Ausblendung im Hauptthread: Rechnete die Seite
 * gerade (Slider, Diagramme), stand die Blende still und verschwand dann hart.
 * Der Test laesst den Baustein initPageFader aus theme.js gegen einen nachgebauten Browser laufen,
 * der die Animationen aus layout.css und die per Skript nachbildet (Zeit in Schritten von 16 ms),
 * und prueft die Keyframes im gebauten Stylesheet.
 * Aufruf: node tests/page-fader.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

const js = lies("assets/js/theme.js");
const css = lies("assets/dist/theme.css");
const php = lies("template-parts/global/header/page-fader.php");

// 1. Keyframes im gebauten Stylesheet: Ein- und Ausblenden nur ueber die Deckkraft, die Freigabe
//    nach 8 s ohne Deckkraft - sonst kann der Browser keine davon auf der Grafikkarte ausfuehren
const keyframes = (name) => {
    const start = css.indexOf("@keyframes " + name + "{");
    if (start === -1) return null;
    let tiefe = 0;
    for (let i = css.indexOf("{", start); i < css.length; i++) {
        if (css[i] === "{") tiefe++;
        else if (css[i] === "}" && --tiefe === 0) return css.slice(start, i + 1);
    }
    return null;
};
const eigenschaften = (block) => [...new Set([...block.matchAll(/[{;]\s*([a-z-]+)\s*:/g)].map((m) => m[1]))].sort();
for (const name of ["page-fader-in", "page-fader-resume"]) {
    const block = keyframes(name);
    pruefe(block, `theme.css: @keyframes ${name} fehlt`);
    if (block) pruefe(eigenschaften(block).join() === "opacity", `theme.css: @keyframes ${name} darf nur die Deckkraft animieren, animiert ${eigenschaften(block).join(", ")}`);
}
const freigabe = keyframes("page-fader-release");
pruefe(freigabe, "theme.css: @keyframes page-fader-release fehlt");
if (freigabe) pruefe(eigenschaften(freigabe).join() === "visibility", `theme.css: die Freigabe nach 8 s darf nur visibility setzen, setzt ${eigenschaften(freigabe).join(", ")}`);
pruefe(/<div id="page_fader"[^>]*\binert\b/.test(php), "page-fader.php: die Blende braucht inert (ohne visibility im Einblenden waere der Logo-Link sonst per Tastatur erreichbar)");

// 2. Verhalten: Baustein aus theme.js herausloesen
const start = js.indexOf("    function initPageFader() {");
const ende = js.indexOf("\n    }\n", start);
pruefe(start !== -1 && ende !== -1, "theme.js: Baustein initPageFader fehlt");
const quelle = start !== -1 && ende !== -1 ? js.slice(start, ende + "\n    }".length) : "function initPageFader() {}";

// Nachgebauter Browser mit eigener Uhr. Animationen werden linear gerechnet - fuer Spruenge und
// Richtungswechsel genuegt das, jede Beschleunigungskurve (ease) steigt bzw. faellt ebenso.
const browser = ({ fortsetzen = null, geladen = false } = {}) => {
    let jetzt = 0;
    const timer = new Map();
    let naechsteId = 1;
    const window = {
        setTimeout: (fn, ms = 0) => (timer.set(naechsteId, { fn, zeit: jetzt + ms }), naechsteId++),
        clearTimeout: (id) => timer.delete(id),
        location: { href: "https://example.org/jetzt/", origin: "https://example.org", pathname: "/jetzt/", search: "" },
        hoerer: {},
        addEventListener(typ, fn) {
            (this.hoerer[typ] ||= []).push(fn);
        },
    };
    const klassen = (anfang = []) => {
        const menge = new Set(anfang);
        return { add: (...k) => k.forEach((x) => menge.add(x)), remove: (...k) => k.forEach((x) => menge.delete(x)), contains: (k) => menge.has(k) };
    };
    const root = { classList: klassen(["js", ...(fortsetzen !== null ? ["fader-continue"] : [])]), style: { werte: new Map(fortsetzen !== null ? [["--fader-from", String(fortsetzen)]] : []), setProperty(k, v) { this.werte.set(k, v); }, removeProperty(k) { this.werte.delete(k); } } };

    const linear = (von, bis, anteil) => von + (bis - von) * Math.min(1, Math.max(0, anteil));
    let animationen = []; // Reihenfolge = Rang: CSS zuerst (in der Reihenfolge der Eigenschaft), dann Skript
    const neuesErgebnis = () => {
        let erfuellen, abbrechen;
        const versprechen = new Promise((ja, nein) => ((erfuellen = ja), (abbrechen = nein)));
        versprechen.catch(() => {});
        return { versprechen, erfuellen, abbrechen };
    };
    const animation = (eigen) => {
        const ergebnis = neuesErgebnis();
        const a = {
            ...eigen,
            beginn: jetzt,
            zustand: "running",
            finished: ergebnis.versprechen,
            ende() {
                return this.beginn + this.delay + this.duration;
            },
            cancel() {
                if (this.zustand === "idle") return;
                this.zustand = "idle";
                animationen = animationen.filter((x) => x !== this);
                ergebnis.abbrechen(new Error("AbortError"));
            },
            pruefeEnde() {
                if (this.zustand === "running" && jetzt >= this.ende()) {
                    this.zustand = "finished";
                    ergebnis.erfuellen(this);
                }
            },
            // Wert der Deckkraft, den diese Animation gerade vorgibt (oder undefined)
            deckkraft() {
                if (this.von === undefined) return undefined;
                const t = jetzt - this.beginn - this.delay;
                if (t < 0) return this.fuellen === "both" || this.fuellen === "backwards" ? this.von : undefined;
                if (t >= this.duration) return this.fuellen === "both" || this.fuellen === "forwards" ? this.bis : undefined;
                return linear(this.von, this.bis, t / this.duration);
            },
        };
        animationen.push(a);
        return a;
    };
    const cssStarten = () => {
        const von = root.classList.contains("fader-continue") ? parseFloat(root.style.werte.get("--fader-from") ?? "1") : 0;
        if (root.classList.contains("fader-continue")) animation({ animationName: "page-fader-resume", von, bis: 1, delay: 0, duration: 250, fuellen: "both" });
        else animation({ animationName: "page-fader-in", von: 0, bis: 1, delay: 300, duration: 350, fuellen: "both" });
        animation({ animationName: "page-fader-release", delay: 8000, duration: 10, fuellen: "forwards" });
    };
    const fader = {
        id: "page_fader",
        classList: null,
        style: { werte: new Map(), setProperty(k, v) { this.werte.set(k, v); } },
        getAnimations: () => [...animationen],
        animate(frames, optionen) {
            this.skriptAnimationen.push(optionen);
            return animation({ von: frames[0].opacity, bis: frames[frames.length - 1].opacity, delay: optionen.delay || 0, duration: optionen.duration, fuellen: optionen.fill || "none" });
        },
        skriptAnimationen: [],
    };
    // display: none (is-hidden) beendet die CSS-Animationen, die Rueckkehr startet sie neu
    const faderKlassen = klassen(["page-fader"]);
    fader.classList = {
        ...faderKlassen,
        add: (...k) => {
            const vorher = faderKlassen.contains("is-hidden");
            faderKlassen.add(...k);
            if (!vorher && faderKlassen.contains("is-hidden")) animationen.filter((a) => a.animationName).forEach((a) => a.cancel());
        },
        remove: (...k) => {
            const vorher = faderKlassen.contains("is-hidden");
            faderKlassen.remove(...k);
            if (vorher && !faderKlassen.contains("is-hidden")) cssStarten();
        },
    };
    cssStarten();

    const deckkraft = () => {
        if (faderKlassen.contains("is-hidden")) return 0;
        let wert = 1;
        for (const a of animationen) {
            const w = a.deckkraft();
            if (w !== undefined) wert = w;
        }
        return wert;
    };
    // Animationen der Deckkraft, die gerade laufen (ohne die Freigabe) - mehr als eine haelt der
    // Browser im Hauptthread fest
    const laufendeDeckkraft = () => animationen.filter((a) => a.von !== undefined && a.zustand === "running").length;

    const speicher = new Map();
    const sessionStorage = { setItem: (k, v) => speicher.set(k, v), getItem: (k) => speicher.get(k) ?? null, removeItem: (k) => speicher.delete(k) };
    const klickHoerer = [];
    const doc = {
        readyState: geladen ? "complete" : "interactive",
        images: [],
        fonts: { ready: Promise.resolve() },
        getElementById: (id) => (id === "page_fader" ? fader : null),
        addEventListener: (typ, fn) => typ === "click" && klickHoerer.push(fn),
    };
    const getComputedStyle = (el) => ({ opacity: String(el === fader ? deckkraft() : 1) });
    const mqReducedMotion = { matches: false };

    const init = new Function("doc", "root", "window", "mqReducedMotion", "getComputedStyle", "sessionStorage", `${quelle}\nreturn initPageFader;`)(doc, root, window, mqReducedMotion, getComputedStyle, sessionStorage);

    const verlauf = [];
    // Uhr vorstellen, je Bild (16 ms) Zeitgeber, Animationsende und Versprechen abarbeiten
    const warte = async (ms) => {
        const ziel = jetzt + ms;
        while (jetzt < ziel) {
            jetzt = Math.min(ziel, jetzt + 16);
            for (const [id, t] of [...timer].sort((a, b) => a[1].zeit - b[1].zeit)) {
                if (t.zeit <= jetzt && timer.has(id)) {
                    timer.delete(id);
                    t.fn();
                }
            }
            for (const a of [...animationen]) a.pruefeEnde();
            for (let i = 0; i < 5; i++) await Promise.resolve();
            verlauf.push({ zeit: jetzt, deckkraft: deckkraft(), laufend: laufendeDeckkraft() });
        }
    };
    const feuere = (typ, ereignis = {}) => (window.hoerer[typ] || []).forEach((fn) => fn(ereignis));
    const klick = (href) => {
        const link = { href, target: "", hasAttribute: () => false };
        const ereignis = { defaultPrevented: false, button: 0, target: { closest: () => link } };
        klickHoerer.forEach((fn) => fn(ereignis));
    };
    return { init, warte, feuere, klick, fader, root, verlauf, speicher, istWeg: () => faderKlassen.contains("is-hidden"), deckkraft, laufendeDeckkraft, zeit: () => jetzt };
};

// Verlauf ab einem Zeitpunkt: steigt die Deckkraft irgendwo wieder (Rueckspringen, Flackern)?
const steigtWieder = (verlauf, ab) => {
    const teil = verlauf.filter((p) => p.zeit >= ab);
    return teil.some((p, i) => i > 0 && p.deckkraft > teil[i - 1].deckkraft + 0.001);
};
const groessterSprung = (verlauf, ab) => {
    const teil = verlauf.filter((p) => p.zeit >= ab);
    return Math.max(0, ...teil.map((p, i) => (i ? Math.abs(p.deckkraft - teil[i - 1].deckkraft) : 0)));
};
const mehrereAnimationen = (verlauf, ab) => verlauf.some((p) => p.zeit >= ab && p.laufend > 1);

// a) Die Seite kommt, waehrend die Blende noch einblendet (die gemessene Stelle)
{
    const b = browser();
    b.init();
    await b.warte(450);
    const vorher = b.deckkraft();
    pruefe(vorher > 0.2 && vorher < 0.8, `a) Aufbau: die Blende sollte gerade einblenden (Deckkraft ${vorher.toFixed(2)})`);
    const ab = b.zeit();
    b.feuere("load");
    await b.warte(800);
    pruefe(!steigtWieder(b.verlauf, ab), "a) Ausblenden mitten im Einblenden: die Deckkraft steigt wieder an (Rueckspringen)");
    pruefe(Math.max(...b.verlauf.filter((p) => p.zeit > ab).map((p) => p.deckkraft)) <= vorher + 0.001, "a) die Blende wird nach dem load-Ereignis noch deckender");
    pruefe(!mehrereAnimationen(b.verlauf, ab), "a) beim Ausblenden laeuft noch eine zweite Animation der Deckkraft (Einblendung nicht beendet)");
    pruefe(b.fader.skriptAnimationen.length === 1 && b.fader.skriptAnimationen[0].fill === "both" && !b.fader.skriptAnimationen[0].delay, "a) halb eingeblendet: sofort und mit fill \"both\" ausblenden, ohne Wartezeit");
    pruefe(b.istWeg(), "a) die Blende ist nach dem Ausblenden nicht weg (is-hidden)");
}

// b) Ganz sichtbar: den vollen Rahmen kurz zeigen, dann weich ausblenden; die Freigabe nach 2,5 s
//    und das spaetere load-Ereignis setzen nur einmal an
{
    const b = browser();
    b.init();
    await b.warte(2490);
    pruefe(b.deckkraft() === 1, "b) Aufbau: die Blende sollte ganz sichtbar sein");
    const ab = b.zeit();
    await b.warte(320); // Freigabe nach 2,5 s: Ausblenden beginnt nach 200 ms Halt
    pruefe(b.fader.skriptAnimationen.length === 1 && b.fader.skriptAnimationen[0].delay === 200 && b.fader.skriptAnimationen[0].duration === 350, "b) ganz sichtbar: 200 ms Halt, dann 350 ms ausblenden");
    b.feuere("load"); // mitten im Ausblenden
    await b.warte(600);
    pruefe(b.fader.skriptAnimationen.length === 1, `b) load mitten im Ausblenden setzt neu an (${b.fader.skriptAnimationen.length} Animationen)`);
    pruefe(!steigtWieder(b.verlauf, ab), "b) die Deckkraft steigt beim Ausblenden wieder an");
    pruefe(!mehrereAnimationen(b.verlauf, ab), "b) beim Ausblenden laufen zwei Animationen der Deckkraft");
    pruefe(b.istWeg() && b.fader.getAnimations().length === 0, "b) nach dem Ausblenden bleiben Animationen oder die Blende stehen");
}

// c) Uebernahme vom Seitenwechsel (fader-continue), load waehrend sie zu Ende einblendet
{
    const b = browser({ fortsetzen: 0.4 });
    b.init();
    await b.warte(96);
    const ab = b.zeit();
    b.feuere("load");
    await b.warte(800);
    pruefe(!steigtWieder(b.verlauf, ab), "c) Uebernahme: die Deckkraft steigt nach dem load-Ereignis wieder an");
    pruefe(!mehrereAnimationen(b.verlauf, ab), "c) Uebernahme: beim Ausblenden laeuft die Einblendung weiter");
    pruefe(b.istWeg() && !b.root.classList.contains("fader-continue") && !b.root.style.werte.has("--fader-from"), "c) nach dem Ausblenden bleiben fader-continue oder --fader-from stehen");
}

// d) Klick auf einen Link, waehrend die Blende ausblendet: sie kehrt ohne Sprung um und bleibt
{
    const b = browser();
    b.init();
    await b.warte(2490);
    b.feuere("load");
    await b.warte(330); // 200 ms Halt, dann mitten im Ausblenden
    const mitte = b.deckkraft();
    pruefe(mitte > 0.2 && mitte < 0.9, `d) Aufbau: die Blende sollte gerade ausblenden (Deckkraft ${mitte.toFixed(2)})`);
    const ab = b.zeit();
    b.klick("https://example.org/weiter/");
    await b.warte(600);
    pruefe(groessterSprung(b.verlauf, ab) < 0.15, `d) Klick beim Ausblenden: die Blende springt (${groessterSprung(b.verlauf, ab).toFixed(2)} in einem Bild)`);
    pruefe(!b.istWeg() && b.deckkraft() === 1, "d) Klick beim Ausblenden: die Blende ist nicht wieder ganz da oder verschwindet trotzdem");
    pruefe(!mehrereAnimationen(b.verlauf, ab + 32), "d) nach dem Klick laufen zwei Animationen der Deckkraft");
    b.feuere("pagehide");
    pruefe(/^\d+:1\.00$/.test(b.speicher.get("djsFader") || ""), "d) die naechste Seite uebernimmt die wieder sichtbare Blende nicht");
}

// e) Verlassen der Seite, waehrend die Blende ausblendet (ohne Klick, z. B. Adresszeile): nicht mitnehmen
{
    const b = browser();
    b.init();
    await b.warte(2490);
    b.feuere("load");
    await b.warte(330);
    b.feuere("pagehide");
    pruefe(!b.speicher.has("djsFader"), "e) eine ausblendende Blende geht auf die naechste Seite mit");
}

// f) Klick, waehrend die Blende weg ist: neu von vorn (0,3 s warten, einblenden); fertig geladene Seite
{
    const b = browser({ geladen: true });
    b.init();
    pruefe(b.istWeg(), "f) eine schon geladene Seite zeigt die Blende");
    b.klick("https://example.org/weiter/");
    await b.warte(32);
    pruefe(!b.istWeg() && b.deckkraft() === 0, "f) nach dem Klick muss die Blende erst warten (CSS: 0,3 s)");
    await b.warte(700);
    pruefe(b.deckkraft() === 1, "f) nach dem Klick blendet die Blende nicht ein");
}

if (fehler.length) {
    console.error("Ladeblende:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("Ladeblende: in Ordnung");
