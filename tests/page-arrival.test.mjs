/*
 * Created on   : Thu Dec 31 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : page-arrival.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer Ankommen und Seitenwechsel: Die Ladeblende erscheint nur von aussen und beim Wechsel zwischen den
 * Websites des Netzwerks, innerhalb der Website blendet der Inhalt weich ueber.
 *   - assets/dist/arrival.min.js (so, wie es inline auf der Seite steht) im nachgebauten Browser: Klassen am
 *     <html> je Herkunft (von aussen, Schwesterseite mit und ohne "www.", eigene Website, Neuladen, Vor/Zurueck),
 *     Einstellungen (Blende, weicher Uebergang), Uebergabe des Schleiers aus dem Speicher des Tabs.
 *   - theme.js leaveKind: wohin ein Klick fuehrt.
 *   - theme.js initSoftPages: Schleier mit dem Klick, Stand fuer die naechste Seite, Rueckkehr ohne Seitenwechsel.
 *   - theme.css: Innen bleibt die Blende aus, der Schleier animiert nur die Deckkraft, faengt keine Klicks,
 *     liegt unter dem Kopf und faellt mit "Bewegung reduzieren" weg; keine Ueberblendung des Browsers.
 * Die Blende selbst prueft tests/page-fader.test.mjs. Aufruf: node tests/page-arrival.test.mjs (laeuft auch in
 * npm run check).
 */
import { readFileSync } from "node:fs";
import vm from "node:vm";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (name, ist, soll) => JSON.stringify(ist) === JSON.stringify(soll) || fehler.push(name + "\n  erwartet: " + JSON.stringify(soll) + "\n  erhalten: " + JSON.stringify(ist));

// --- 1. arrival.min.js ---------------------------------------------------------------------------
const skript = lies("assets/dist/arrival.min.js");
const JETZT = 1_800_000_000_000;
const ankunft = ({ herkunft = "", art = "navigate", fader = "1", soft = "0", hosts = "my-velo.net,schwester.example", speicher = null, speicherKaputt = false, ohneMessung = false } = {}) => {
    const klassen = [];
    const stil = new Map();
    const lager = new Map(speicher === null ? [] : [["djsSoft", speicher]]);
    const kontext = {
        document: {
            referrer: herkunft,
            currentScript: { getAttribute: (name) => ({ "data-fader": fader, "data-soft": soft, "data-hosts": hosts })[name] ?? null },
            documentElement: { classList: { add: (...k) => klassen.push(...k) }, style: { setProperty: (k, v) => stil.set(k, v) } },
        },
        location: { origin: "https://www.eigene.example" },
        URL,
        Date: { now: () => JETZT },
        sessionStorage: {
            getItem: (k) => {
                if (speicherKaputt) throw new Error("gesperrt");
                return lager.get(k) ?? null;
            },
            removeItem: (k) => lager.delete(k),
        },
    };
    kontext.window = kontext;
    if (!ohneMessung) kontext.performance = { getEntriesByType: (typ) => (typ === "navigation" ? [{ type: art }] : []) };
    vm.runInNewContext(skript, kontext);
    return { klassen: klassen.join(" "), ab: stil.get("--soft-page-reached") ?? null, rest: lager.has("djsSoft") };
};
pruefe("Adresszeile, Lesezeichen: von aussen", ankunft().klassen, "js arrive-entry has-page-fader");
pruefe("Suchmaschine: von aussen", ankunft({ herkunft: "https://www.google.com/" }).klassen, "js arrive-entry has-page-fader");
pruefe("Eigene Website: innen, Blende aus", ankunft({ herkunft: "https://www.eigene.example/blog/" }).klassen, "js arrive-inside has-page-fader fader-off");
pruefe("Gleiche Domain, anderer Ursprung (http, andere Subdomain): von aussen", [ankunft({ herkunft: "http://www.eigene.example/" }).klassen, ankunft({ herkunft: "https://en.eigene.example/" }).klassen], ["js arrive-entry has-page-fader", "js arrive-entry has-page-fader"]);
pruefe("Schwesterseite: Wechsel, Blende steht sofort", ankunft({ herkunft: "https://my-velo.net/tour/" }).klassen, "js arrive-switch has-page-fader fader-continue");
pruefe("Schwesterseite mit www und Grossbuchstaben", ankunft({ herkunft: "https://WWW.Schwester.example/" }).klassen, "js arrive-switch has-page-fader fader-continue");
pruefe("Aehnliche fremde Domain ist keine Schwesterseite", ankunft({ herkunft: "https://my-velo.net.boese.example/" }).klassen, "js arrive-entry has-page-fader");
pruefe("Neuladen und Vor/Zurueck: innen, auch mit fremder Herkunft", [ankunft({ art: "reload", herkunft: "https://www.google.com/" }).klassen, ankunft({ art: "back_forward" }).klassen], ["js arrive-inside has-page-fader fader-off", "js arrive-inside has-page-fader fader-off"]);
pruefe("Unlesbare Herkunft: von aussen", ankunft({ herkunft: "keine adresse" }).klassen, "js arrive-entry has-page-fader");
pruefe("Browser ohne Messung der Navigation", ankunft({ ohneMessung: true, herkunft: "https://www.eigene.example/" }).klassen, "js arrive-inside has-page-fader fader-off");
pruefe("Ohne Schwesterseiten gibt es keinen Wechsel", ankunft({ hosts: "", herkunft: "https://my-velo.net/" }).klassen, "js arrive-entry has-page-fader");
pruefe("Ohne Ladeblende keine ihrer Klassen", [ankunft({ fader: "0", soft: "1" }).klassen, ankunft({ fader: "0", soft: "1", herkunft: "https://www.eigene.example/" }).klassen], ["js arrive-entry soft-pages", "js arrive-inside soft-pages"]);
pruefe("Beides an, innen", ankunft({ soft: "1", herkunft: "https://www.eigene.example/" }).klassen, "js arrive-inside has-page-fader fader-off soft-pages");
// Uebergabe des Schleiers
const innen = { soft: "1", herkunft: "https://www.eigene.example/" };
pruefe("Schleier: frischer Stand wird uebernommen und geloescht", ankunft({ ...innen, speicher: JETZT - 300 + ":0.42" }), { klassen: "js arrive-inside has-page-fader fader-off soft-pages", ab: "0.42", rest: false });
pruefe("Schleier: Safari hielt die Seite an", ankunft({ ...innen, speicher: JETZT - 300 + ":0.00" }).ab, "0");
pruefe("Schleier: alter Stand zaehlt nicht", ankunft({ ...innen, speicher: JETZT - 20000 + ":0.60" }), { klassen: "js arrive-inside has-page-fader fader-off soft-pages", ab: "0", rest: false });
pruefe("Schleier: ohne Stand, Unsinn, zu grosse Werte", [ankunft(innen).ab, ankunft({ ...innen, speicher: "abc" }).ab, ankunft({ ...innen, speicher: JETZT + ":x" }).ab, ankunft({ ...innen, speicher: JETZT + ":7" }).ab, ankunft({ ...innen, speicher: JETZT + ":-3" }).ab], ["0", "0", "0", "1", "0"]);
pruefe("Schleier: gesperrter Speicher stoert nicht", ankunft({ ...innen, speicherKaputt: true }), { klassen: "js arrive-inside has-page-fader fader-off soft-pages", ab: "0", rest: false });
pruefe("Schleier: von aussen kein Stand, der Speicher bleibt unberuehrt", ankunft({ soft: "1", speicher: JETZT + ":0.60" }), { klassen: "js arrive-entry has-page-fader soft-pages", ab: null, rest: true });
pruefe("Schleier: ohne weichen Uebergang kein Stand", ankunft({ herkunft: "https://www.eigene.example/", speicher: JETZT + ":0.60" }).ab, null);

// --- 2. theme.js: leaveKind -----------------------------------------------------------------------
const js = lies("assets/js/theme.js");
const stueck = (anfang, kopf = anfang) => {
    const start = js.indexOf(anfang);
    const ende = js.indexOf("\n    }\n", js.indexOf(kopf));
    return start !== -1 && ende > start ? js.slice(start, ende + "\n    }".length) : "";
};
const zielQuelle = stueck("    let networkHostList = null;", "    function leaveKind(event) {");
pruefe("theme.js: Baustein leaveKind gefunden", zielQuelle !== "", true);
const fenster = () => ({ location: { href: "https://www.eigene.example/jetzt/?a=1", origin: "https://www.eigene.example", pathname: "/jetzt/", search: "?a=1" } });
const leaveKind = new Function("doc", "window", `${zielQuelle}\nreturn leaveKind;`)({ querySelector: (s) => (s === "script[data-arrival]" ? { dataset: { hosts: "my-velo.net,schwester.example" } } : null) }, fenster());
const klick = (href, { attribute = [], target = "", ...ereignis } = {}) => {
    const link = href === null ? null : { href, target, hasAttribute: (name) => attribute.includes(name) };
    return leaveKind({ defaultPrevented: false, button: 0, target: { closest: () => link }, ...ereignis });
};
pruefe("Klick: andere Seite der Website", [klick("https://www.eigene.example/blog/"), klick("/blog/"), klick("https://www.eigene.example/jetzt/?a=2")], ["inside", "inside", "inside"]);
pruefe("Klick: dieselbe Seite, Sprungmarke", [klick("https://www.eigene.example/jetzt/?a=1"), klick("https://www.eigene.example/jetzt/?a=1#unten"), klick("#unten")], ["", "", ""]);
pruefe("Klick: Schwesterseite, mit www und Grossbuchstaben", [klick("https://my-velo.net/"), klick("https://WWW.My-Velo.net/tour/"), klick("http://schwester.example/")], ["switch", "switch", "switch"]);
pruefe("Klick: fremde Website, aehnliche Domain", [klick("https://example.org/"), klick("https://my-velo.net.boese.example/"), klick("https://en.eigene.example/")], ["", "", ""]);
pruefe("Klick: Dateien und Verwaltung", [klick("/bild.JPG"), klick("https://my-velo.net/datei.pdf"), klick("/wp-admin/"), klick("/wp-admin/post.php?post=1")], ["", "", "", ""]);
pruefe("Klick: andere Protokolle", [klick("mailto:a@example.org"), klick("tel:+491"), klick("javascript:void(0)")], ["", "", ""]);
pruefe("Klick: neues Fenster, Download, Bausteine", [klick("/blog/", { target: "_blank" }), klick("/blog/", { target: "_self" }), klick("/blog/", { attribute: ["download"] }), klick("/blog/", { attribute: ["data-lightbox"] }), klick("/blog/", { attribute: ["data-no-fader"] }), klick("/blog/", { attribute: ["data-carousel-extra"] })], ["", "inside", "", "", "", ""]);
pruefe("Klick: mit Taste, andere Maustaste, schon abgefangen, kein Link", [klick("/blog/", { ctrlKey: true }), klick("/blog/", { metaKey: true }), klick("/blog/", { shiftKey: true }), klick("/blog/", { altKey: true }), klick("/blog/", { button: 1 }), klick("/blog/", { defaultPrevented: true }), klick(null)], ["", "", "", "", "", "", ""]);

// --- 3. theme.js: initSoftPages -------------------------------------------------------------------
const softQuelle = stueck("    function initSoftPages() {");
pruefe("theme.js: Baustein initSoftPages gefunden und aufgerufen", [softQuelle !== "", /\n        initSoftPages\(\);/.test(js)], [true, true]);
const seite = ({ soft = true, deckkraft = "0.37" } = {}) => {
    const klassen = new Set(soft ? ["soft-pages"] : []);
    const root = { classList: { add: (k) => klassen.add(k), remove: (k) => klassen.delete(k), contains: (k) => klassen.has(k) } };
    const timer = new Map();
    let id = 1;
    let jetzt = 0;
    const hoerer = {};
    const window = { setTimeout: (fn, ms = 0) => (timer.set(id, { fn, zeit: jetzt + ms }), id++), clearTimeout: (n) => timer.delete(n), addEventListener: (typ, fn) => (hoerer[typ] ||= []).push(fn), location: fenster().location };
    const inhalt = {};
    const doc = { getElementById: (name) => (name === "site-content" ? inhalt : null), addEventListener: (typ, fn) => (hoerer[typ] ||= []).push(fn), querySelector: () => null };
    const lager = new Map();
    const sessionStorage = { setItem: (k, v) => lager.set(k, v) };
    const gefragt = [];
    const getComputedStyle = (el, pseudo) => (gefragt.push([el === inhalt, pseudo]), { opacity: deckkraft });
    new Function("doc", "root", "window", "getComputedStyle", "sessionStorage", "Date", `${zielQuelle}\n${softQuelle}\ninitSoftPages();`)(doc, root, window, getComputedStyle, sessionStorage, { now: () => JETZT });
    const warte = (ms) => {
        jetzt += ms;
        for (const [n, t] of [...timer]) if (t.zeit <= jetzt && timer.delete(n)) t.fn();
    };
    const klicke = (href, spaeterAbgefangen = false) => {
        const ereignis = { defaultPrevented: false, button: 0, target: { closest: () => ({ href, target: "", hasAttribute: () => false }) } };
        (hoerer.click || []).forEach((fn) => fn(ereignis));
        if (spaeterAbgefangen) ereignis.defaultPrevented = true;
        warte(0);
    };
    return { klicke, warte, feuere: (typ, e = {}) => (hoerer[typ] || []).forEach((fn) => fn(e)), geht: () => klassen.has("is-leaving"), lager, gefragt, hoerer };
};
{
    const s = seite();
    s.klicke("https://my-velo.net/");
    s.klicke("https://example.org/");
    s.klicke("#unten");
    pruefe("Schleier: nicht bei Schwesterseite, fremder Website, Sprungmarke", s.geht(), false);
    s.feuere("pagehide");
    pruefe("Schleier: ohne Klick kein Stand fuer die naechste Seite", s.lager.size, 0);
    s.klicke("/blog/", true);
    pruefe("Schleier: nicht, wenn ein spaeteres Skript den Klick abfaengt", s.geht(), false);
    s.klicke("/blog/");
    pruefe("Schleier: mit dem Klick auf einen Link der Website", s.geht(), true);
    s.feuere("pagehide");
    pruefe("Schleier: Stand fuer die naechste Seite (Zeit:Deckkraft am ::after des Inhalts)", [s.lager.get("djsSoft"), s.gefragt], [JETZT + ":0.37", [[true, "::after"]]]);
    s.feuere("pageshow", { persisted: false });
    pruefe("Schleier: bleibt beim gewoehnlichen pageshow", s.geht(), true);
    s.feuere("pageshow", { persisted: true });
    pruefe("Schleier: weg nach Zurueck aus dem Zwischenspeicher des Browsers", s.geht(), false);
    s.klicke("/blog/");
    s.warte(3900);
    const noch = s.geht();
    s.warte(200);
    pruefe("Schleier: ohne Seitenwechsel (Download, 204) nach 4 s wieder auf", [noch, s.geht()], [true, false]);
}
{
    const s = seite({ soft: false });
    s.klicke("/blog/");
    pruefe("Ohne die Einstellung: kein Schleier, keine Ereignisse", [s.geht(), Object.keys(s.hoerer).length], [false, 0]);
}

// --- 4. Stylesheet --------------------------------------------------------------------------------
const css = lies("assets/dist/theme.css");
const regel = (selektor) => {
    const start = css.indexOf(selektor + "{");
    return start === -1 ? "" : css.slice(start + selektor.length + 1, css.indexOf("}", start));
};
const keyframes = (name) => {
    const start = css.indexOf("@keyframes " + name + "{");
    if (start === -1) return "";
    let tiefe = 0;
    for (let i = css.indexOf("{", start); i < css.length; i++) {
        if (css[i] === "{") tiefe++;
        else if (css[i] === "}" && --tiefe === 0) return css.slice(start, i + 1);
    }
    return "";
};
const eigenschaften = (block) => [...new Set([...block.matchAll(/[{;]\s*([a-z-]+)\s*:/g)].map((m) => m[1]))].sort().join();
pruefe("CSS: innen bleibt die Blende aus", regel(".js.fader-off .page-fader"), "display:none");
pruefe("CSS: von der Schwesterseite nur die Freigabe, keine Einblendung", /^animation:[^;]*page-fader-release[^;,]*$/.test(regel(".js.fader-continue .page-fader")), true);
pruefe("CSS: Schleier animiert nur die Deckkraft", [eigenschaften(keyframes("soft-page-in")), eigenschaften(keyframes("soft-page-out"))], ["opacity", "opacity"]);
pruefe("CSS: Schleier loest sich vom uebergebenen Stand aus auf, zwischen Mindestwert und Dichte", /opacity:clamp\(var\(--soft-page-floor\), ?var\(--soft-page-reached, ?0\), ?var\(--soft-page-veil\)\)/.test(keyframes("soft-page-in")), true);
const schleier = regel(".soft-pages.arrive-inside .site-content:after,.soft-pages.is-leaving .site-content:after");
pruefe("CSS: Schleier faengt keine Klicks und liegt am Inhalt", [/pointer-events:none/.test(schleier), /position:absolute/.test(schleier), /inset:0/.test(schleier), regel(".soft-pages .site-content")], [true, true, true, "position:relative"]);
const ebene = +(schleier.match(/z-index:(\d+)/) || [])[1];
const kopf = +((css.match(/\.site-header\{[^}]*z-index:(\d+)/) || [])[1] || 0);
pruefe("CSS: Schleier unter dem Kopf (dessen Menues gehen darueber auf)", ebene > 0 && kopf > ebene, true);
pruefe("CSS: mit \"Bewegung reduzieren\" kein Schleier", /@media \(prefers-reduced-motion:reduce\)\{[^@]*\.soft-pages\.arrive-inside \.site-content:after,\.soft-pages\.is-leaving \.site-content:after\{content:none\}/.test(css), true);
pruefe("CSS: keine Ueberblendung des Browsers zwischen Seiten (dabei gingen Klicks verloren)", /@view-transition/.test(css.replace(/\/\*[\s\S]*?\*\//g, "")), false);

if (fehler.length) {
    console.error("Ankommen und Seitenwechsel:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("Ankommen und Seitenwechsel: in Ordnung");
