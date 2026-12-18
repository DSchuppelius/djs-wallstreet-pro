/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : load-on-ready.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer das Inline-Skript, das ein Plugin-Skript mit DOMContentLoaded statt mit window.load
 * starten laesst (assets/js/load-on-ready.js, functions/scripts/load_on_ready.php). Anlass: Der
 * Cookie-Hinweis des GDPR Framework entstand erst bei window.load und war fuer Lighthouse das
 * groesste Element (LCP 10,2 s mobil auf daniel-schuppelius.de).
 * Der Test fuehrt das gebaute Skript (so, wie es inline ausgeliefert wird), ein Plugin-Skript und
 * den Abschluss dahinter in einem nachgebauten Browser aus. Dazu der Cookie-Hinweis (assets/js/
 * cookie-notice-instant.js): ohne Einblenden, echte Knoepfe statt <a role=button> (per Tastatur
 * nicht bedienbar), Namen in der Sprache der Seite statt englischer aria-label.
 * Aufruf: node tests/load-on-ready.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

const inline = lies("assets/dist/load-on-ready.min.js");
const sofort = lies("assets/dist/cookie-notice-instant.min.js");
const php = lies("functions/scripts/load_on_ready.php");
const ende = (php.match(/const DJS_LOAD_ON_READY_END = "([^"]+)";/) || [])[1] || "";
pruefe(ende, "load_on_ready.php: Abschluss (DJS_LOAD_ON_READY_END) fehlt");
pruefe(!/\/\*/.test(inline) && !/\/\*/.test(sofort), "load-on-ready.min.js / cookie-notice-instant.min.js: Kommentare gehen mit in jede Seite (Build ohne /*! ... */)");

// Nachgebauter Browser: Hoerer je Ziel und Ereignis, Zeitgeber
const browser = (readyState) => {
    const hoerer = { window: {}, document: {} };
    const timer = [];
    const ziel = (name) =>
        function (typ, fn, optionen) {
            (hoerer[name][typ] ||= []).push({ fn, optionen, ziel: this });
        };
    const window = { setTimeout: (fn) => timer.push(fn) };
    window.addEventListener = ziel("window");
    const original = window.addEventListener;
    const document = { readyState, addEventListener: ziel("document") };
    globalThis.Event = class {
        constructor(type) {
            this.type = type;
        }
    };
    const fuehreAus = (code) => new Function("window", "document", code)(window, document);
    const feuere = (name, typ) => (hoerer[name][typ] || []).forEach((h) => (typeof h.fn === "function" ? h.fn.call(window, { type: typ }) : h.fn.handleEvent({ type: typ })));
    return { window, document, hoerer, timer, original, fuehreAus, feuere };
};

// a) Seite wird noch gelesen: der load-Hoerer des Plugins laeuft mit DOMContentLoaded
{
    const b = browser("loading");
    b.fuehreAus(inline);
    b.fuehreAus(`window.addEventListener("load", function (e) { window.gestartet = (window.gestartet || 0) + 1; window.typ = e.type; });
                 window.addEventListener("resize", function () {});`);
    b.fuehreAus(ende);
    pruefe(!b.hoerer.window.load, "a) der load-Hoerer des Plugins haengt noch an window.load");
    pruefe(b.hoerer.document.DOMContentLoaded?.length === 1 && b.hoerer.document.DOMContentLoaded[0].optionen?.once === true, "a) der Hoerer haengt nicht (einmalig) an DOMContentLoaded");
    pruefe(b.hoerer.window.resize?.length === 1, "a) andere Ereignisse des Plugins gehen nicht mehr an window");
    pruefe(b.window.addEventListener === b.original, "a) nach dem Plugin-Skript gilt nicht wieder das gewohnte addEventListener");
    pruefe(b.window.djsLoadOnReadyEnd === undefined, "a) der Abschluss bleibt als globale Funktion stehen");
    b.feuere("document", "DOMContentLoaded");
    pruefe(b.window.gestartet === 1, "a) mit DOMContentLoaded startet das Plugin nicht genau einmal");
    // Spaetere Skripte (nach dem Abschluss) haengen ihren load-Hoerer wieder an window.load
    b.fuehreAus(`window.addEventListener("load", function () { window.spaeter = 1; });`);
    pruefe(b.hoerer.window.load?.length === 1, "b) ein load-Hoerer nach dem Abschluss wird ebenfalls umgelenkt");
}

// c) Schon gelesen (Skript async oder spaet eingefuegt): gleich danach starten, als Objekt mit handleEvent
{
    const b = browser("interactive");
    b.fuehreAus(inline);
    b.fuehreAus(`window.addEventListener("load", { handleEvent: function (e) { window.typ = e.type; } });`);
    b.fuehreAus(ende);
    pruefe(b.timer.length === 1 && !b.hoerer.window.load, "c) nach DOMContentLoaded startet der Hoerer nicht ueber einen Zeitgeber");
    b.timer.forEach((fn) => fn());
    pruefe(b.window.typ === "load", "c) Hoerer als Objekt (handleEvent) wird nicht aufgerufen");
}

// d) Ein anderes Skript hat addEventListener inzwischen selbst ersetzt: der Abschluss laesst es stehen
{
    const b = browser("loading");
    b.fuehreAus(inline);
    const fremd = function () {};
    b.window.addEventListener = fremd;
    b.fuehreAus(ende);
    pruefe(b.window.addEventListener === fremd, "d) der Abschluss ueberschreibt ein fremdes addEventListener");
}

// e) Abschluss ohne vorheriges Inline-Skript (Build fehlt) bricht nicht ab
{
    const b = browser("loading");
    let ok = true;
    try {
        b.fuehreAus(ende);
    } catch {
        ok = false;
    }
    pruefe(ok, "e) der Abschluss wirft ohne das Inline-Skript davor");
}

// f) Cookie-Hinweis ohne Einblenden: Vor dem Start des Plugins (DOMContentLoaded, sein Hoerer kommt
//    danach) ist hasTransition der Bibliothek aus - sonst legt sie ihn unsichtbar an (cc-invisible)
{
    const b = browser("loading");
    b.fuehreAus(inline + "\n" + sofort);
    // Bibliothek (defer) und Plugin wie im GDPR Framework: initialise() liest hasTransition
    b.fuehreAus(`window.addEventListener("load", function () { window.cookieconsent.initialise(); });`);
    b.fuehreAus(ende);
    b.window.cookieconsent = { hasTransition: true, initialise() { b.window.unsichtbar = this.hasTransition; } };
    b.feuere("document", "DOMContentLoaded");
    pruefe(b.window.unsichtbar === false, "f) der Cookie-Hinweis startet mit hasTransition (unsichtbar angelegt, eingeblendet)");
}
{
    const b = browser("interactive");
    b.window.cookieconsent = { hasTransition: true };
    b.fuehreAus(sofort);
    pruefe(b.window.cookieconsent.hasTransition === false, "f) nach DOMContentLoaded wird hasTransition nicht gleich ausgeschaltet");
    const c = browser("loading");
    let ok = true;
    try {
        c.fuehreAus(sofort);
        c.feuere("document", "DOMContentLoaded"); // ohne Bibliothek (Plugin aus)
    } catch {
        ok = false;
    }
    pruefe(ok, "f) ohne Bibliothek bricht das Skript ab");
}

// g) Cookie-Hinweis mit echten Knoepfen: die Vorlagen, die das Plugin der Bibliothek uebergibt
//    (Layouts wie in GDPR Framework 2.5.4, assets/ajax-cookieconsent.js), kommen umgebaut an
const layoutsDesPlugins = () => ({
    "gdpr-cool-layout": '{{header}}{{message}}{{link}}{{compliance}}<span aria-label="dismiss cookie message" role="button" tabindex="0" class="gdpr-close"><span class="emoji gdpr-close-popup  cc-close">&#10005;</span></span>',
    "gdpr-cool-layout-wlink": '{{header}}{{message}}{{compliance}}<span aria-label="dismiss cookie message" role="button" tabindex="0" class="gdpr-close"><span class="emoji gdpr-close-popup cc-close">&#10005;</span></span>',
});
const starte = (texte, optionen) => {
    const b = browser("loading");
    if (texte) {
        b.window.djsCookieNotice = texte;
    }
    b.fuehreAus(sofort);
    let angekommen = null;
    b.window.cookieconsent = { hasTransition: true, initialise(o) { angekommen = o; return this === b.window.cookieconsent; } };
    b.feuere("document", "DOMContentLoaded");
    const rueckgabe = b.window.cookieconsent.initialise(optionen);
    return { b, angekommen, rueckgabe };
};
{
    const optionen = { layout: "gdpr-cool-layout", layouts: layoutsDesPlugins(), elements: { eigenes: "<i>x</i>" }, content: { allow: "Akzeptieren" } };
    const { b, angekommen, rueckgabe } = starte({ close: "Schließen", label: "Cookie-Hinweis" }, optionen);
    pruefe(angekommen === optionen && rueckgabe === true, "g) die Bibliothek bekommt nicht dieselben Optionen bzw. nicht sich selbst als this");
    const el = angekommen.elements || {};
    pruefe(el.allow === '<button type="button" class="cc-btn cc-allow">{{allow}}</button>', "g) Akzeptieren ist kein <button> mit der Beschriftung als Namen: " + el.allow);
    pruefe(el.deny === '<button type="button" class="cc-btn cc-deny">{{deny}}</button>', "g) Ablehnen ist kein <button> mit der Beschriftung als Namen: " + el.deny);
    pruefe(el.dismiss === '<button type="button" class="cc-btn cc-dismiss">{{dismiss}}</button>', "g) Verstanden ist kein <button>: " + el.dismiss);
    pruefe(el.close === '<button type="button" class="cc-close" aria-label="Schließen">{{close}}</button>', "g) das Kreuz der Bibliothek ist kein <button> mit Namen: " + el.close);
    pruefe(el.link === '<a class="cc-link" href="{{href}}" rel="noopener noreferrer nofollow" target="{{target}}">{{link}}</a>', "g) der Link zur Datenschutzerklaerung ist kein schlichter Link: " + el.link);
    pruefe(el.messagelink?.includes('class="cc-message"') && el.messagelink.includes(el.link), "g) messagelink ohne den schlichten Link");
    pruefe(el.eigenes === "<i>x</i>", "g) eigene Vorlagen des Plugins gehen verloren");
    const alles = JSON.stringify(angekommen);
    pruefe(!/role=\\?"?button|tabindex|deny cookies|allow cookies|learn more|dismiss cookie/.test(alles), "g) noch role=button, tabindex oder englische Namen in den Vorlagen: " + alles);
    pruefe(angekommen.layouts["gdpr-cool-layout"] === '{{header}}{{message}}{{link}}{{compliance}}<span class="gdpr-close"><button type="button" class="emoji gdpr-close-popup  cc-close" aria-label="Schließen">&#10005;</button></span>', "g) Kreuz im Layout des Plugins: " + angekommen.layouts["gdpr-cool-layout"]);
    pruefe(angekommen.layouts?.["gdpr-cool-layout-wlink"]?.endsWith('<span class="gdpr-close"><button type="button" class="emoji gdpr-close-popup cc-close" aria-label="Schließen">&#10005;</button></span>'), "g) Kreuz im zweiten Layout des Plugins");
    pruefe(/^<div role="dialog" aria-live="polite" aria-label="Cookie-Hinweis" aria-describedby="cookieconsent:desc" class="cc-window \{\{classes\}\}">.*\{\{children\}\}.*<\/div>$/.test(angekommen.window), "g) der Hinweis heisst nicht Cookie-Hinweis: " + angekommen.window);
    pruefe(angekommen.revokeBtn === '<button type="button" class="cc-revoke {{classes}}">{{policy}}</button>', "g) Widerrufen ist kein <button>: " + angekommen.revokeBtn);
    pruefe(b.window.cookieconsent.hasTransition === false, "g) hasTransition ist wieder an");
}
{
    // Texte maskiert (in Attributen), ohne Texte englisch; ohne Optionen kein Abbruch
    const { angekommen } = starte({ close: 'Sch"ließen <b>', label: "A & B" }, { layouts: layoutsDesPlugins() });
    pruefe(angekommen.elements?.close?.includes('aria-label="Sch&quot;ließen &lt;b>"') && angekommen.layouts["gdpr-cool-layout"].includes('aria-label="Sch&quot;ließen &lt;b>"'), "g) Name des Kreuzes nicht maskiert");
    pruefe(angekommen.window?.includes('aria-label="A &amp; B"'), "g) Name des Hinweises nicht maskiert");
    const ohne = starte(null, {});
    pruefe(ohne.angekommen.elements?.close?.includes('aria-label="Close"') && ohne.angekommen.window?.includes('aria-label="Cookie notice"'), "g) ohne Texte nicht die englischen Namen");
    let ok = true;
    try {
        starte(null, undefined);
    } catch {
        ok = false;
    }
    pruefe(ok, "g) ohne Optionen bricht das Skript ab");
}
{
    // Zweimal ausgefuehrt (Skript doppelt eingebunden): die Bibliothek wird nur einmal umhuellt
    const b = browser("interactive");
    let aufrufe = 0;
    b.window.cookieconsent = { initialise() { aufrufe++; } };
    b.fuehreAus(sofort);
    b.fuehreAus(sofort);
    b.window.cookieconsent.initialise({ layouts: layoutsDesPlugins() });
    pruefe(aufrufe === 1, "g) doppelt umhuellt: " + aufrufe + " Aufrufe");
}

if (fehler.length) {
    console.error("load-on-ready:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("load-on-ready: in Ordnung");
