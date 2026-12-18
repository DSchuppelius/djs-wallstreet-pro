/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tool-embed.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer das Einbetten von Tools (functions/theme/tool_embed.php):
 *   - embedKit aus tools.js: Wo laesst der Server Einbettungen zu (X-Frame-Options,
 *     Content-Security-Policy frame-ancestors)? Code zum Einbetten: Rahmen und Skript, das nur
 *     Nachrichten aus seinem Rahmen mit seinem secret annimmt und die Hoehe begrenzt.
 *   - assets/js/tool-embed.js gegen einen nachgebauten Browser: meldet die Hoehe des Rahmens mit
 *     dem secret aus der Adresse, antwortet auf "ready", oeffnet Links im neuen Fenster bzw. bittet
 *     im Rahmen ohne eigene Rechte die Seite darueber.
 * Aufruf: node tests/tool-embed.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
let geprueft = 0;
const pruefe = (bedingung, text) => {
    geprueft++;
    if (!bedingung) fehler.push(text);
};
const gleich = (ist, soll, text) => pruefe(JSON.stringify(ist) === JSON.stringify(soll), `${text}: erwartet ${JSON.stringify(soll)}, erhalten ${JSON.stringify(ist)}`);

/* ---------- embedKit aus tools.js ---------- */

const tools = lies("assets/js/tools.js");
const start = tools.indexOf("const embedKit = (() => {");
const ende = tools.indexOf("\n    })();", start);
pruefe(start !== -1 && ende !== -1, "tools.js: Baustein embedKit fehlt");
const kit = new Function(`return ${tools.slice(start + "const embedKit = ".length, ende + "\n    })()".length)};`)();
pruefe(tools.includes("initToolEmbed();"), "tools.js: initToolEmbed wird nicht aufgerufen");

// Wo zeigt ein Browser die Einbettung?
const host = "daniel-schuppelius.de";
gleich(kit.frameRule(null, null, host), { mode: "any" }, "Ohne Kopfzeilen ueberall");
gleich(kit.frameRule("", "SAMEORIGIN", host), { mode: "self" }, "X-Frame-Options SAMEORIGIN");
gleich(kit.frameRule("", "deny", host), { mode: "none" }, "X-Frame-Options DENY (klein geschrieben)");
gleich(kit.frameRule("", "SAMEORIGIN, SAMEORIGIN", host), { mode: "self" }, "X-Frame-Options doppelt, gleicher Wert");
gleich(kit.frameRule("", "SAMEORIGIN, DENY", host), { mode: "none" }, "X-Frame-Options mit zwei Werten sperrt");
gleich(kit.frameRule("", "ALLOW-FROM https://a.example", host), { mode: "any" }, "X-Frame-Options ALLOW-FROM kennen Browser nicht mehr");
gleich(kit.frameRule("frame-ancestors *", "SAMEORIGIN", host), { mode: "any" }, "frame-ancestors * geht vor X-Frame-Options");
gleich(kit.frameRule("frame-ancestors https:", "DENY", host), { mode: "any" }, "frame-ancestors mit Schema allein");
gleich(kit.frameRule("frame-ancestors 'none'", "", host), { mode: "none" }, "frame-ancestors 'none'");
gleich(kit.frameRule("frame-ancestors 'self'", "", host + ":443"), { mode: "self" }, "frame-ancestors 'self' (Port am Host)");
gleich(
    kit.frameRule("upgrade-insecure-requests; frame-ancestors 'self' https://daniel-schuppelius.de https://schuppelius.org https://*.schuppelius.org; object-src 'none'", "SAMEORIGIN", host),
    { mode: "list", hosts: ["daniel-schuppelius.de", "schuppelius.org", "*.schuppelius.org"] },
    "Liste der Websites (wie live), 'self' und gleiche Adresse nur einmal",
);
gleich(kit.frameRule("FRAME-ANCESTORS HTTPS://Example.ORG:8443/pfad", "", host), { mode: "list", hosts: ["example.org"] }, "Gross geschrieben, mit Port und Pfad");
gleich(kit.frameRule("frame-ancestors https://a.example https://b.example, frame-ancestors https://b.example", "", host), { mode: "list", hosts: ["b.example"] }, "Zwei Richtlinien: Schnittmenge");
gleich(kit.frameRule("frame-ancestors https://a.example, frame-ancestors https://b.example", "", host), { mode: "none" }, "Zwei Richtlinien ohne gemeinsame Website");
gleich(kit.frameRule("frame-ancestors *, frame-ancestors 'self'", "", host), { mode: "self" }, "Zwei Richtlinien: eine offen, eine eng");
gleich(kit.frameRule("default-src 'self'", "SAMEORIGIN", host), { mode: "self" }, "CSP ohne frame-ancestors: X-Frame-Options gilt");

// Kennung des Rahmens
const kennung = kit.secret(new Uint8Array([0, 25, 26, 51, 52, 61, 62, 255, 7, 100]));
gleich(kennung.length, 10, "secret: Laenge");
pruefe(/^[A-Za-z0-9]+$/.test(kennung), "secret: nur Buchstaben und Ziffern (wp-embed.js verwirft alles andere): " + kennung);

// Code zum Einbetten
const url = "https://daniel-schuppelius.de/toolbox/leiter/embed/?scheme=dark";
const code = kit.snippet({ url, title: 'Leiter "Rechner" <neu> & mehr', height: 640, secret: "AbC123xyZ0", radius: 16 });
const iframe = /^<iframe ([^>]*)><\/iframe>\n<script>([\s\S]*)<\/script>$/.exec(code);
pruefe(iframe, "Code: Rahmen und Skript in dieser Reihenfolge");
const attrs = iframe ? Object.fromEntries([...iframe[1].matchAll(/([\w-]+)="([^"]*)"/g)].map((m) => [m[1], m[2]])) : {};
gleich(attrs.src, url + "#?secret=AbC123xyZ0", "Code: Adresse mit secret im Anker");
gleich(attrs.title, "Leiter &quot;Rechner&quot; &lt;neu&gt; &amp; mehr", "Code: Titel maskiert");
gleich(attrs["data-djs-embed"], "AbC123xyZ0", "Code: Kennung am Rahmen (nicht data-secret - das gehoert wp-embed.js)");
pruefe(/height:640px/.test(attrs.style || "") && /border-radius:16px/.test(attrs.style || ""), "Code: Anfangshoehe und Rundung");
pruefe(!/border-radius/.test(kit.snippet({ url, title: "", height: 640, secret: "x", radius: 0 })), "Code: ohne Rundung keine Angabe");

// Das Skript im Code gegen eine nachgebaute Seite
const seite = () => {
    const rahmen = { contentWindow: {}, style: { height: "640px" } };
    const hoerer = [];
    const win = { addEventListener: (typ, fn) => typ === "message" && hoerer.push(fn) };
    const doc = { querySelector: (sel) => (sel === 'iframe[data-djs-embed="AbC123xyZ0"]' ? rahmen : null) };
    new Function("window", "document", iframe ? iframe[2] : "")(win, doc);
    const sende = (source, data) => hoerer.forEach((fn) => fn({ source, data, origin: "https://daniel-schuppelius.de" }));
    return { rahmen, sende };
};
{
    const { rahmen, sende } = seite();
    sende(rahmen.contentWindow, { message: "height", value: 1234, secret: "AbC123xyZ0" });
    gleich(rahmen.style.height, "1234px", "Skript: uebernimmt die gemeldete Hoehe");
    sende(rahmen.contentWindow, { message: "height", value: 99999, secret: "AbC123xyZ0" });
    gleich(rahmen.style.height, "5000px", "Skript: Hoehe nach oben begrenzt");
    sende(rahmen.contentWindow, { message: "height", value: "50", secret: "AbC123xyZ0" });
    gleich(rahmen.style.height, "200px", "Skript: Hoehe nach unten begrenzt");
    sende({}, { message: "height", value: 800, secret: "AbC123xyZ0" });
    gleich(rahmen.style.height, "200px", "Skript: Nachricht aus einem anderen Fenster zaehlt nicht");
    sende(rahmen.contentWindow, { message: "height", value: 800, secret: "anderes" });
    gleich(rahmen.style.height, "200px", "Skript: anderes secret zaehlt nicht");
    sende(rahmen.contentWindow, { message: "link", value: "https://evil.example/", secret: "AbC123xyZ0" });
    sende(rahmen.contentWindow, null);
    sende(rahmen.contentWindow, { message: "height", value: "abc", secret: "AbC123xyZ0" });
    gleich(rahmen.style.height, "200px", "Skript: andere Nachrichten und Unsinn aendern nichts");
}

/* ---------- assets/js/tool-embed.js ---------- */

const einbettung = lies("assets/js/tool-embed.js");
const browser = ({ hash = "#?secret=Q1w2E3r4T5", origin = "https://daniel-schuppelius.de", gerahmt = true, hoehe = 812.4 } = {}) => {
    const gesendet = [];
    const hoerer = {};
    const parent = { postMessage: (data, ziel) => gesendet.push({ data, ziel }) };
    const rahmen = { getBoundingClientRect: () => ({ height: hoehe }) };
    const doc = { body: rahmen, querySelector: (sel) => (sel === "[data-embed-frame]" ? rahmen : null), addEventListener: (typ, fn) => (hoerer["doc:" + typ] = fn) };
    const win = {
        origin,
        location: { hash, href: "https://daniel-schuppelius.de/toolbox/leiter/embed/" + hash },
        addEventListener: (typ, fn) => (hoerer[typ] = fn),
    };
    win.parent = gerahmt ? parent : win;
    class Element {}
    new Function("window", "document", "Element", "ResizeObserver", einbettung)(win, doc, Element, undefined);
    return { gesendet, hoerer, win, parent, Element, setzeHoehe: (h) => (hoehe = h) };
};
{
    const b = browser();
    gleich(b.gesendet[0]?.data, { message: "height", value: 813, secret: "Q1w2E3r4T5" }, "Einbettung: meldet die Hoehe des Rahmens (aufgerundet) mit secret");
    gleich(b.gesendet[0]?.ziel, "*", "Einbettung: an jede Seite (die Hoehe verraet nichts)");
    b.hoerer.resize();
    gleich(b.gesendet.length, 1, "Einbettung: gleiche Hoehe wird nicht noch einmal gemeldet");
    b.setzeHoehe(1500);
    b.hoerer.resize();
    gleich(b.gesendet.at(-1)?.data.value, 1500, "Einbettung: neue Hoehe wird gemeldet");
    b.hoerer.message({ source: b.parent, data: { message: "ready", secret: "Q1w2E3r4T5" } });
    gleich(b.gesendet.length, 3, "Einbettung: antwortet auf ready von wp-embed.js");
    b.hoerer.message({ source: {}, data: { message: "ready", secret: "Q1w2E3r4T5" } });
    b.hoerer.message({ source: b.parent, data: { message: "ready", secret: "falsch" } });
    gleich(b.gesendet.length, 3, "Einbettung: ready aus anderem Fenster oder mit anderem secret zaehlt nicht");

    // Link im Rahmen mit eigener Herkunft: neues Fenster
    const link = Object.assign(new b.Element(), { protocol: "https:", hash: "", href: "https://daniel-schuppelius.de/toolbox/leiter/", target: "", relList: new Set() });
    link.closest = () => link;
    let verhindert = false;
    b.hoerer["doc:click"]({ target: link, button: 0, defaultPrevented: false, preventDefault: () => (verhindert = true) });
    pruefe(link.target === "_blank" && !verhindert, "Einbettung: Link oeffnet ein neues Fenster");
    pruefe(link.relList.has("noopener"), "Einbettung: neues Fenster ohne Zugriff zurueck (noopener)");
}
{
    // Rahmen ohne eigene Rechte (oEmbed von WordPress): die Seite darueber oeffnet den Link
    const b = browser({ origin: "null" });
    const link = Object.assign(new b.Element(), { protocol: "https:", hash: "", href: "https://daniel-schuppelius.de/toolbox/leiter/", target: "", relList: new Set() });
    link.closest = () => link;
    let verhindert = false;
    b.hoerer["doc:click"]({ target: link, button: 0, defaultPrevented: false, preventDefault: () => (verhindert = true) });
    pruefe(verhindert, "Sandbox: Link wird nicht im Rahmen geoeffnet");
    gleich(b.gesendet.at(-1)?.data, { message: "link", value: "https://daniel-schuppelius.de/toolbox/leiter/", secret: "Q1w2E3r4T5" }, "Sandbox: Bitte an die Seite darueber");
    const anker = Object.assign(new b.Element(), { protocol: "https:", hash: "#ergebnis", href: "https://daniel-schuppelius.de/toolbox/leiter/embed/#ergebnis", target: "" });
    anker.closest = () => anker;
    const vorher = b.gesendet.length;
    b.hoerer["doc:click"]({ target: anker, button: 0, defaultPrevented: false, preventDefault: () => {} });
    gleich(b.gesendet.length, vorher, "Sandbox: Sprungmarke in der Einbettung bleibt im Rahmen");
}
{
    const b = browser({ hash: "" });
    gleich(b.gesendet[0]?.data.secret, "", "Ohne secret: meldet trotzdem (wp-embed.js haengt es spaeter an)");
    b.win.location.hash = "#?secret=Spaeter123";
    b.hoerer.hashchange();
    gleich(b.gesendet.at(-1)?.data, { message: "height", value: 813, secret: "Spaeter123" }, "secret kommt spaeter: neue Meldung mit secret");
}
{
    const b = browser({ gerahmt: false });
    gleich(b.gesendet.length, 0, "Nicht eingebettet: keine Nachrichten");
}

if (fehler.length) {
    console.error("tool-embed: " + fehler.length + " von " + geprueft + " Pruefungen fehlgeschlagen\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("tool-embed: " + geprueft + " Pruefungen bestanden");
