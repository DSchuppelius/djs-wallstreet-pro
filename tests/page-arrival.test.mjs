/*
 * Created on   : Thu Dec 31 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : page-arrival.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer Ankommen und Seitenwechsel: Die Ladeblende erscheint nur von aussen und beim Wechsel zwischen den
 * Websites des Netzwerks, innerhalb der Website blendet der Inhalt der neuen Seite ein.
 *   - assets/dist/arrival.min.js (so, wie es inline auf der Seite steht) im nachgebauten Browser: Klassen am
 *     <html> je Herkunft (von aussen, Schwesterseite mit und ohne "www.", eigene Website, Neuladen, Vor/Zurueck),
 *     Einstellungen (Blende, weicher Uebergang); nichts wird gespeichert oder gelesen.
 *   - theme.js leaveKind: wohin ein Klick fuehrt.
 *   - theme.js: kein Baustein mehr fuer den Uebergang (bis 3.94.1 zog sich beim Klick ein Schleier zu).
 *   - theme.css: Innen bleibt die Blende aus; der Inhalt der neuen Seite blendet nur ueber die Deckkraft ein,
 *     beginnt ueber null, haelt danach nichts fest, und faellt mit "Bewegung reduzieren" und im Druck weg;
 *     die verlassene Seite aendert sich nicht; die Ueberblendung des Browsers steht nur im <head>
 *     (tests/page-arrival.test.php), mit ihr entfaellt das Einblenden (page-crossfade).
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
    const hoerer = {};
    kontext.addEventListener = (typ, fn) => (hoerer[typ] ||= []).push(fn);
    kontext.window = kontext;
    if (!ohneMessung) kontext.performance = { getEntriesByType: (typ) => (typ === "navigation" ? [{ type: art }] : []) };
    vm.runInNewContext(skript, kontext);
    const zuerst = klassen.join(" ");
    // pagereveal: mit und ohne Ueberblendung des Browsers
    const zeige = (viewTransition) => {
        const vorher = klassen.length;
        (hoerer.pagereveal || []).forEach((fn) => fn({ viewTransition }));
        return klassen.slice(vorher).join(" ");
    };
    return { klassen: zuerst, ab: stil.get("--soft-page-reached") ?? null, rest: lager.has("djsSoft"), ohne: zeige(null), mit: zeige({}), ereignisse: Object.keys(hoerer).join() };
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
// Nichts wird zwischen den Seiten uebergeben (bis 3.94.1: Stand des Schleiers in sessionStorage)
const innen = { soft: "1", herkunft: "https://www.eigene.example/" };
pruefe("Uebergang: kein Wert am <html>, der Speicher des Tabs bleibt unberuehrt", (({ klassen, ab, rest }) => ({ klassen, ab, rest }))(ankunft({ ...innen, speicher: JETZT - 300 + ":0.42" })), { klassen: "js arrive-inside has-page-fader fader-off soft-pages", ab: null, rest: true });
pruefe("Uebergang: blendet der Browser selbst ueber, kommt page-crossfade dazu - sonst nicht", [ankunft(innen).ohne, ankunft(innen).mit, ankunft(innen).ereignisse], ["", "page-crossfade", "pagereveal"]);
pruefe("Uebergang: ohne den Schalter hoert das Skript auf nichts", [ankunft({ herkunft: "https://www.eigene.example/" }).ereignisse, ankunft({ herkunft: "https://www.eigene.example/" }).mit], ["", ""]);
pruefe("Uebergang: gesperrter Speicher stoert nicht", ankunft({ ...innen, speicherKaputt: true }).klassen, "js arrive-inside has-page-fader fader-off soft-pages");
pruefe("arrival.js: fasst den Speicher nicht an", /sessionStorage|localStorage/.test(skript), false);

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

// --- 3. theme.js: kein Skript fuer den Uebergang ---------------------------------------------------
pruefe("theme.js: kein Baustein fuer den Uebergang, keine Klasse beim Verlassen, nichts im Speicher", [/initSoftPages/.test(js), /is-leaving/.test(js), /djsSoft/.test(js)], [false, false, false]);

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
pruefe("CSS: Einblenden aendert nur die Deckkraft und nennt nur den Anfang", [eigenschaften(keyframes("soft-page-in")), /\bto\b|100%/.test(keyframes("soft-page-in"))], ["opacity", false]);
const einblenden = regel(".soft-pages.arrive-inside:not(.page-crossfade) .site-content");
pruefe("CSS: nur auf der neuen Seite und nur ohne Ueberblendung des Browsers, 0.35s, haelt danach nichts fest (kein forwards/both)", [/^animation:[^;]*soft-page-in/.test(einblenden), /\.35s/.test(einblenden), /backwards/.test(einblenden), /forwards|both/.test(einblenden)], [true, true, true, false]);
const anfang = parseFloat((regel(".soft-pages").match(/--soft-page-from:([\d.]+)/) || [])[1]);
pruefe("CSS: beginnt ueber null (das groesste Element zaehlt vom ersten Bild an) und deutlich unter eins", anfang > 0 && anfang <= 0.3, true);
pruefe("CSS: die verlassene Seite aendert sich nicht, kein Schleier mehr", [/is-leaving/.test(css), /soft-page-out/.test(css), /\.soft-pages[^{}]*:after/.test(css), regel(".soft-pages .site-content")], [false, false, false, ""]);
pruefe("CSS: mit \"Bewegung reduzieren\" und im Druck kein Einblenden", [/@media \(prefers-reduced-motion:reduce\)\{[^@]*\.soft-pages\.arrive-inside:not\(\.page-crossfade\) \.site-content\{animation:none\}/.test(css), /@media print\{[^@]*\.soft-pages\.arrive-inside:not\(\.page-crossfade\) \.site-content\{animation:none\}/.test(css)], [true, true]);
pruefe("CSS: die Ueberblendung des Browsers steht nicht im Stylesheet (nur im <head>, mit dem Schalter: page_arrival.php)", /@view-transition/.test(css.replace(/\/\*[\s\S]*?\*\//g, "")), false);

if (fehler.length) {
    console.error("Ankommen und Seitenwechsel:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("Ankommen und Seitenwechsel: in Ordnung");
