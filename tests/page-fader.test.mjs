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
 * Seit 3.94.0 erscheint die Blende nur beim Ankommen von aussen und beim Wechsel zwischen den
 * Websites des Netzwerks (assets/js/arrival.js setzt die Klassen am <html>, tests/page-arrival.test.mjs):
 * Innen bleibt sie aus, ein Klick zur Schwesterseite blendet sie sofort ein, dort steht sie von
 * Anfang an. Die Uebernahme ueber den Speicher des Browsers gibt es nicht mehr.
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
for (const name of ["page-fader-in"]) {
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
// Wohin ein Klick fuehrt (leaveKind mit seinen Hilfen), steht davor
const zielStart = js.indexOf("    let networkHostList = null;");
const zielEnde = js.indexOf("\n    }\n", js.indexOf("    function leaveKind(event) {"));
pruefe(zielStart !== -1 && zielEnde > zielStart, "theme.js: Baustein leaveKind fehlt");
const zielQuelle = zielStart !== -1 && zielEnde > zielStart ? js.slice(zielStart, zielEnde + "\n    }".length) : "function leaveKind() { return \"\"; }";
pruefe(!/sessionStorage|djsFader/.test(quelle), "theme.js: Die Blende merkt sich nichts mehr im Speicher des Browsers");

// Nachgebauter Browser mit eigener Uhr. Animationen werden linear gerechnet - fuer Spruenge und
// Richtungswechsel genuegt das, jede Beschleunigungskurve (ease) steigt bzw. faellt ebenso.
const browser = ({ ankunft = "entry", geladen = false } = {}) => {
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
    // Klassen wie von arrival.js: innen fader-off, von der Schwesterseite fader-continue
    const root = { classList: klassen(["js", "arrive-" + ankunft, ...(ankunft === "switch" ? ["fader-continue"] : ankunft === "inside" ? ["fader-off"] : [])]), style: { werte: new Map(), setProperty(k, v) { this.werte.set(k, v); }, removeProperty(k) { this.werte.delete(k); } } };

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
        // layout.css: innen display: none (nichts laeuft), von der Schwesterseite nur die Freigabe
        // (die Blende steht mit voller Deckkraft), von aussen 0,3 s warten und einblenden
        if (root.classList.contains("fader-off")) return;
        if (!root.classList.contains("fader-continue")) animation({ animationName: "page-fader-in", von: 0, bis: 1, delay: 300, duration: 350, fuellen: "both" });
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
        if (faderKlassen.contains("is-hidden") || root.classList.contains("fader-off")) return 0;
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

    const klickHoerer = [];
    const doc = {
        readyState: geladen ? "complete" : "interactive",
        images: [],
        fonts: { ready: Promise.resolve() },
        getElementById: (id) => (id === "page_fader" ? fader : null),
        addEventListener: (typ, fn) => typ === "click" && klickHoerer.push(fn),
        querySelector: (s) => (s === "script[data-arrival]" ? { dataset: { hosts: "schwester.example,andere.example" } } : null),
    };
    const getComputedStyle = (el) => ({ opacity: String(el === fader ? deckkraft() : 1) });
    const mqReducedMotion = { matches: false };

    const init = new Function("doc", "root", "window", "mqReducedMotion", "getComputedStyle", `${zielQuelle}\n${quelle}\nreturn initPageFader;`)(doc, root, window, mqReducedMotion, getComputedStyle);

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
    return { init, warte, feuere, klick, fader, root, verlauf, istWeg: () => faderKlassen.contains("is-hidden"), deckkraft, laufendeDeckkraft, zeit: () => jetzt };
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

// c) Ankunft von einer Schwesterseite (fader-continue): Die Blende steht sofort ganz, ohne Wartezeit,
//    und geht mit dem load-Ereignis wie jede ganz sichtbare
{
    const b = browser({ ankunft: "switch" });
    b.init();
    await b.warte(16);
    pruefe(!b.istWeg() && b.deckkraft() === 1, `c) von der Schwesterseite: die Blende steht nicht sofort (Deckkraft ${b.deckkraft().toFixed(2)})`);
    await b.warte(80);
    const ab = b.zeit();
    b.feuere("load");
    await b.warte(800);
    pruefe(!steigtWieder(b.verlauf, ab), "c) von der Schwesterseite: die Deckkraft steigt nach dem load-Ereignis wieder an");
    pruefe(!mehrereAnimationen(b.verlauf, ab), "c) von der Schwesterseite: beim Ausblenden laufen zwei Animationen der Deckkraft");
    pruefe(b.fader.skriptAnimationen.length === 1 && b.fader.skriptAnimationen[0].delay === 200, "c) von der Schwesterseite: ganz sichtbar heisst 200 ms Halt, dann ausblenden");
    pruefe(b.istWeg() && !b.root.classList.contains("fader-continue"), "c) nach dem Ausblenden bleibt fader-continue stehen");
}

// d) Klick zu einer Schwesterseite, waehrend die Blende ausblendet: sie kehrt ohne Sprung um und bleibt
{
    const b = browser();
    b.init();
    await b.warte(2490);
    b.feuere("load");
    await b.warte(330); // 200 ms Halt, dann mitten im Ausblenden
    const mitte = b.deckkraft();
    pruefe(mitte > 0.2 && mitte < 0.9, `d) Aufbau: die Blende sollte gerade ausblenden (Deckkraft ${mitte.toFixed(2)})`);
    const ab = b.zeit();
    b.klick("https://www.schwester.example/weiter/");
    await b.warte(600);
    pruefe(groessterSprung(b.verlauf, ab) < 0.15, `d) Klick beim Ausblenden: die Blende springt (${groessterSprung(b.verlauf, ab).toFixed(2)} in einem Bild)`);
    pruefe(!b.istWeg() && b.deckkraft() === 1, "d) Klick beim Ausblenden: die Blende ist nicht wieder ganz da oder verschwindet trotzdem");
    pruefe(!mehrereAnimationen(b.verlauf, ab + 32), "d) nach dem Klick laufen zwei Animationen der Deckkraft");
}

// e) Klick auf einen Link der eigenen Website oder einer fremden: keine Blende
{
    const b = browser({ geladen: true });
    b.init();
    for (const ziel of ["https://example.org/weiter/", "https://fremd.example/", "https://example.org/jetzt/#abschnitt", "https://schwester.example/bild.jpg"]) {
        b.klick(ziel);
        await b.warte(700);
        pruefe(b.istWeg() && b.deckkraft() === 0 && b.fader.skriptAnimationen.length === 0, "e) die Blende erscheint beim Klick auf " + ziel);
    }
}

// f) Klick zu einer Schwesterseite, waehrend die Blende weg ist: sofort einblenden, ohne die 0,3 s
//    des Ankommens, ohne Sprung; folgt kein Seitenwechsel, gibt sie nach 8 s wieder frei
{
    const b = browser({ geladen: true });
    b.init();
    pruefe(b.istWeg(), "f) eine schon geladene Seite zeigt die Blende");
    const ab = b.zeit();
    b.klick("https://andere.example/");
    await b.warte(120);
    const frueh = b.deckkraft();
    pruefe(!b.istWeg() && frueh > 0.1 && frueh < 1, `f) nach dem Klick blendet die Blende nicht sofort ein (Deckkraft ${frueh.toFixed(2)} nach 120 ms)`);
    await b.warte(300);
    pruefe(b.deckkraft() === 1, "f) nach dem Klick steht die Blende nach 0,4 s nicht ganz");
    pruefe(groessterSprung(b.verlauf, ab) < 0.15 && !mehrereAnimationen(b.verlauf, ab + 32), "f) die Blende springt beim Einblenden oder es laufen zwei Animationen");
    await b.warte(8600);
    pruefe(b.istWeg(), "f) ohne Seitenwechsel gibt die Blende nach 8 s nicht wieder frei");
}

// g) Innerhalb der Website angekommen (fader-off): keine Blende, auch nicht mit dem load-Ereignis;
//    ein Klick zur Schwesterseite zeigt sie trotzdem
{
    const b = browser({ ankunft: "inside" });
    b.init();
    await b.warte(900);
    b.feuere("load");
    await b.warte(2600);
    pruefe(b.istWeg() && b.verlauf.every((p) => p.deckkraft === 0) && b.fader.skriptAnimationen.length === 0, "g) innen angekommen: die Blende erscheint");
    b.klick("https://schwester.example/");
    await b.warte(500);
    pruefe(!b.istWeg() && !b.root.classList.contains("fader-off") && b.deckkraft() === 1, "g) innen angekommen: der Klick zur Schwesterseite zeigt die Blende nicht");
}

if (fehler.length) {
    console.error("Ladeblende:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("Ladeblende: in Ordnung");
