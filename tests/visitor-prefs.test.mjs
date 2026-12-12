/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : visitor-prefs.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Einstellungen des Besuchers (Schriftgroesse, Farbschema): Sie liegen in Cookies,
 * die fuer alle Sprachfassungen einer Website gelten. Im Speicher der Adresse (localStorage) hatte
 * jede Sprach-Subdomain ihre eigene Einstellung - dieselbe Seite war je Sprache verschieden breit.
 * Der Test laesst den Baustein "prefs" aus theme.js gegen einen nachgebauten Browser laufen.
 * Aufruf: node tests/visitor-prefs.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

const js = lies("assets/js/theme.js");
const php = lies("functions/theme/frame.php");

// Baustein aus theme.js herausloesen
const start = js.indexOf("const prefs = (() => {");
const ende = js.indexOf("\n    })();", start);
pruefe(start !== -1 && ende !== -1, "theme.js: Baustein prefs fehlt");
const quelle = start !== -1 && ende !== -1 ? js.slice(start + "const prefs = ".length, ende + "\n    })()".length) : "(() => ({}))()";

// Cookies eines Browsers: je Domain ein Topf; eine Adresse sieht ihren eigenen und die der Elterndomains
const browser = (annehmen = true) => {
    const toepfe = new Map();
    const speicher = new Map();
    const seite = (host, prefsDomain = "") => {
        const sichtbar = () => [...toepfe].filter(([domain]) => host === domain.replace(/^\./, "") || (domain.startsWith(".") && host.endsWith(domain))).flatMap(([, topf]) => [...topf]);
        const doc = {
            get cookie() {
                return sichtbar()
                    .map(([name, wert]) => `${name}=${wert}`)
                    .join("; ");
            },
            set cookie(text) {
                if (!annehmen) return;
                const [paar, ...teile] = text.split("; ");
                const [name, wert] = paar.split("=");
                const angaben = Object.fromEntries(teile.map((teil) => teil.split("=")));
                const domain = angaben.domain ? "." + angaben.domain : host;
                // Ein Browser nimmt kein Cookie fuer eine fremde Domain an
                if (angaben.domain && host !== angaben.domain && !host.endsWith("." + angaben.domain)) return;
                const topf = toepfe.get(domain) || toepfe.set(domain, new Map()).get(domain);
                if (angaben["max-age"] === "0") topf.delete(name);
                else topf.set(name, wert);
            },
        };
        const eigen = speicher.get(host) || speicher.set(host, new Map()).get(host);
        const storage = { get: (key) => (eigen.has(key) ? eigen.get(key) : null), set: (key, wert) => eigen.set(key, wert), remove: (key) => eigen.delete(key) };
        const prefs = new Function("doc", "root", "storage", "window", `return ${quelle};`)(doc, { dataset: prefsDomain ? { prefsDomain } : {} }, storage, { location: { hostname: host, protocol: "https:" } });
        return { prefs, storage, doc };
    };
    return { seite, toepfe };
};

// 1. Gemeinsame Domain: Die Einstellung der deutschen Fassung gilt in der englischen und umgekehrt
{
    const b = browser();
    const de = b.seite("example.org", "example.org");
    const en = b.seite("en.example.org", "example.org");
    de.prefs.set("djs-font-size", "19");
    pruefe(en.prefs.get("djs-font-size") === "19", "Schriftgroesse der deutschen Fassung gilt nicht in der englischen");
    en.prefs.set("djs-color-mode", "dark");
    pruefe(de.prefs.get("djs-color-mode") === "dark", "Farbschema der englischen Fassung gilt nicht in der deutschen");
    en.prefs.remove("djs-font-size");
    pruefe(de.prefs.get("djs-font-size") === null, "Zuruecksetzen in einer Fassung gilt nicht in der anderen");
}

// 2. Fruehere Eintraege im Speicher der Adresse ziehen um und kommen nach dem Zuruecksetzen nicht wieder
{
    const b = browser();
    const de = b.seite("example.org", "example.org");
    const en = b.seite("en.example.org", "example.org");
    de.storage.set("fontSize", "19");
    en.storage.set("fontSize", "14");
    pruefe(de.prefs.get("djs-font-size") === "19", "Eintrag im Speicher wird nicht uebernommen");
    pruefe(de.storage.get("fontSize") === null, "Eintrag im Speicher bleibt nach dem Umzug stehen");
    pruefe(en.prefs.get("djs-font-size") === "19", "englische Fassung nutzt ihren alten Eintrag statt der gemeinsamen Einstellung");
    de.prefs.remove("djs-font-size");
    pruefe(en.prefs.get("djs-font-size") === null, "alter Eintrag der englischen Fassung kommt nach dem Zuruecksetzen wieder");
}

// 3. Ein Cookie nur fuer die Adresse (Theme schon neu, gemeinsame Domain erst spaeter) widerspricht dem gemeinsamen nicht
{
    const b = browser();
    b.seite("en.example.org").prefs.set("djs-font-size", "14");
    const en = b.seite("en.example.org", "example.org");
    en.prefs.set("djs-font-size", "18");
    pruefe(en.doc.cookie === "djs-font-size=18", "Cookie der Adresse bleibt neben dem gemeinsamen stehen: " + en.doc.cookie);
}

// 4. Ohne gemeinsame Domain und mit einer fremden Domain bleibt die Einstellung bei der Adresse
{
    const b = browser();
    b.seite("example.org").prefs.set("djs-font-size", "18");
    pruefe(b.seite("en.example.org").prefs.get("djs-font-size") === null, "ohne gemeinsame Domain gilt die Einstellung fuer andere Adressen");
    const fremd = b.seite("example.org", "example.com");
    fremd.prefs.set("djs-color-mode", "light");
    pruefe(fremd.prefs.get("djs-color-mode") === "light" && b.toepfe.has("example.org") && !b.toepfe.has(".example.com"), "fremde Domain wird nicht verworfen");
}

// 5. Nimmt der Browser keine Cookies an, bleibt es beim Speicher der Adresse
{
    const seite = browser(false).seite("example.org", "example.org");
    seite.prefs.set("djs-font-size", "17");
    pruefe(seite.prefs.get("djs-font-size") === "17", "ohne Cookies geht die Einstellung verloren");
}

// 6. Knoepfe und fruehes Skript nutzen den Baustein bzw. dieselben Cookies
const knoepfe = js.slice(js.indexOf("function initDisplaySettings"), js.indexOf("function initFixedFooter"));
pruefe(!/\bstorage\./.test(knoepfe) && /prefs\.set\(FONT_KEY/.test(knoepfe) && /prefs\.set\(COLOR_KEY/.test(knoepfe), "theme.js: Schriftgroesse und Farbschema gehen am Baustein prefs vorbei");
pruefe(/p\("djs-font-size", "fontSize"\)/.test(php) && /p\("djs-color-mode", "djs-color-mode"\)/.test(php), "frame.php: fruehes Skript liest die Cookies nicht");
pruefe(/apply_filters\('djs_prefs_cookie_domain'/.test(php) && /data-prefs-domain="%s"/.test(php), "frame.php: gemeinsame Domain (Filter, data-prefs-domain) fehlt");

if (fehler.length) {
    console.error("Einstellungen des Besuchers:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("Einstellungen des Besuchers: in Ordnung");
