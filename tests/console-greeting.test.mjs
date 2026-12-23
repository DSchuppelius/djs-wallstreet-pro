/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : console-greeting.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer den Gruss in der Entwicklerkonsole (Baustein consoleGreeting in assets/js/theme.js,
 * functions/theme/console_greeting.php). Aufruf: node tests/console-greeting.test.mjs (laeuft auch
 * in npm run check). Was die Konsole kann, steht am Baustein; hier wird es fuer jeden Stil geprueft:
 *   - Format und Stile passen zusammen: je "%c" ein Stil, sonst kein Platzhalter.
 *   - Jedes "%" der Texte ist verdoppelt; zurueckgelesen ergibt sich der Text (Namen mit "100%",
 *     Adressen mit "%c3%a4").
 *   - Ein Zeilenumbruch steht allein in einem Abschnitt ohne Stil, nie in einem gestalteten.
 *   - Terminal: alle Zeilen gleich breit, lange Texte umbrochen, Adressen nie geteilt, keine Zeile
 *     beginnt mit Leerzeichen (in einer schmalen Konsole stuenden sie allein in einer Zeile), Links
 *     in der Schrift des Terminals (die helle DevTools-Oberflaeche faerbt sie sonst dunkelblau).
 *   - Unbekannter Stil = Terminal, "logo" ohne Logo = Glasschild, Warnung als eigene Zeile.
 *   - "logo" nimmt das Logo der Seite, nie das der Ladeblende (steht vor dem Kopf, kann ein eigenes sein).
 *   - Logo auf eigener Flaeche: Farbe der deckenden Ecke, sonst dunkel oder hell nach Kontrast.
 *   - PHP und JS kennen dieselben Stile, die Vorgabe im Setup ist der erste, Glasschild und
 *     DJS_CONSOLE_DARK_GROUND sind dieselbe Farbe.
 *   - Geschrieben wird nur im obersten Fenster oder in der Vorschau des Customizers, mit Angaben.
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

const js = lies("assets/js/theme.js");
const php = lies("functions/theme/console_greeting.php");
const klasse = lies("functions/theme/class-console-greeting.php");
const setup = lies("theme_setup_data.php");

// Baustein aus theme.js herausloesen und mit nachgebildetem Browser laden
const start = js.indexOf("const consoleGreeting = (() => {");
const ende = js.indexOf("\n    })();", start);
pruefe(start !== -1 && ende !== -1, "theme.js: Baustein consoleGreeting fehlt");
const quelle = js.slice(start + "const consoleGreeting = ".length, ende + "\n    })()".length);
const laden = (umgebung = {}) => {
    const geschrieben = [];
    const window = {
        top: null,
        self: null,
        location: { hostname: "www.example-site.de" },
        requestIdleCallback: (fn) => fn(),
        setTimeout: (fn) => fn(),
        ...umgebung.window,
    };
    if (!window.top) window.top = window;
    if (!window.self) window.self = window;
    const konsole = { log: (...args) => geschrieben.push(args) };
    const doc = umgebung.doc || { querySelectorAll: () => [] };
    const baustein = new Function("window", "doc", "console", "return " + quelle + ";")(window, doc, konsole);
    return { baustein, geschrieben, window };
};
const { baustein } = laden();

/** Format zurueck in Abschnitte: [{css, text}] - wirft bei anderen Platzhaltern als %c und %% */
const abschnitte = ([format, ...stile]) => {
    const teile = [];
    let text = null;
    for (let i = 0; i < format.length; i++) {
        if (format[i] !== "%") {
            if (text === null) throw new Error("Text vor dem ersten %c: " + format.slice(0, 40));
            text += format[i];
            continue;
        }
        const naechstes = format[++i];
        if (naechstes === "%") {
            text += "%";
        } else if (naechstes === "c") {
            if (text !== null) teile.push(text);
            text = "";
        } else {
            throw new Error("Platzhalter %" + naechstes + " im Format");
        }
    }
    if (text !== null) teile.push(text);
    if (teile.length !== stile.length) throw new Error(`${teile.length} Abschnitte, aber ${stile.length} Stile`);
    return teile.map((t, i) => ({ css: stile[i], text: t }));
};

const STILE = ["terminal", "glass", "banner", "button", "logo"];
const farben = { accent: "#ff8a00", on: "#000000", surface: "#ff9d2e", text: "#ff8a00" };
const angaben = (mehr = {}) => ({
    style: "terminal",
    name: "Daniel Jörg Schuppelius",
    tagline: "Das Leben aus der Sicht eines Nerds, IT-Futzis oder Inselbegabten",
    greeting: "Schön, dass du unter die Haube schaust.",
    file: "hallo.txt",
    links: [
        { label: "Quellcode des Themes", url: "https://github.com/DSchuppelius/djs-wallstreet-pro" },
        { label: "Sicherheitslücke gefunden?", url: "https://example-site.de/.well-known/security.txt" },
        { label: "Kontakt", url: "https://example-site.de/kontakt/" },
        { label: "Für KI-Agenten", url: "https://example-site.de/llms.txt" },
    ],
    warning: "",
    colors: farben,
    host: "www.example-site.de",
    ...mehr,
});
const logo = { url: "data:image/webp;base64,AAAA", width: 300, height: 66 };

// --- Jeder Stil: Format, Umbrueche, Prozentzeichen ------------------------------------------
for (const stil of STILE) {
    const prozent = angaben({ style: stil, name: "100% Nerd %c %s %o", greeting: "Zu 50 %d sicher", links: [{ label: "Datenschutz %s", url: "https://example-site.de/datenschutzerkl%c3%a4rung/" }] });
    for (const [name, daten] of [["normal", angaben({ style: stil })], ["Prozent", prozent], ["ohne Links", angaben({ style: stil, links: [], tagline: "", greeting: "" })]]) {
        let aufrufe;
        try {
            aufrufe = baustein.calls(daten, stil === "logo" ? logo : null);
        } catch (e) {
            pruefe(false, `${stil}/${name}: calls() wirft: ${e.message}`);
            continue;
        }
        pruefe(aufrufe.length === 1, `${stil}/${name}: ohne Warnung genau ein Aufruf, nicht ${aufrufe.length}`);
        for (const aufruf of aufrufe) {
            let teile = [];
            try {
                teile = abschnitte(aufruf);
            } catch (e) {
                pruefe(false, `${stil}/${name}: ${e.message}`);
                continue;
            }
            pruefe(aufruf.slice(1).every((css) => typeof css === "string"), `${stil}/${name}: jeder Stil ist ein Text`);
            for (const teil of teile) {
                if (teil.text.includes("\n")) {
                    pruefe(teil.text === "\n" && teil.css === "", `${stil}/${name}: Zeilenumbruch in einem gestalteten Abschnitt: ${JSON.stringify(teil)}`);
                }
            }
            pruefe(teile[0].css !== "" && !teile[0].text.includes("\n"), `${stil}/${name}: der erste Abschnitt ist der gestaltete Kopf`);
            const alles = teile.map((t) => t.text).join("");
            if (name === "Prozent") {
                pruefe(alles.includes("100% Nerd %c %s %o") || stil === "logo", `${stil}: Name mit Prozentzeichen kommt unveraendert an`);
                pruefe(alles.includes("Zu 50 %d sicher"), `${stil}: Gruss mit Prozentzeichen kommt unveraendert an`);
                pruefe(teile.some((t) => t.text.includes("https://example-site.de/datenschutzerkl%c3%a4rung/")), `${stil}: Adresse mit %c3%a4 kommt unveraendert an`);
            }
            if (name === "normal") {
                for (const link of daten.links) {
                    pruefe(teile.some((t) => t.text.includes(link.url)), `${stil}: Adresse ${link.url} steht ungeteilt in einem Abschnitt`);
                    pruefe(alles.includes(link.label), `${stil}: Beschriftung ${link.label} fehlt`);
                }
                pruefe(alles.includes(daten.tagline), `${stil}: Untertitel fehlt`);
                pruefe(alles.includes(daten.greeting), `${stil}: Gruss fehlt`);
                if (stil !== "logo") pruefe(alles.includes(daten.name), `${stil}: Name fehlt`);
            }
        }
    }
}

// --- Terminal -------------------------------------------------------------------------------
{
    const teile = abschnitte(baustein.calls(angaben())[0]);
    const zeilen = teile.filter((t) => t.css !== "");
    const breite = zeilen[0].text.length;
    pruefe(zeilen.every((z) => z.text.length === breite), "Terminal: alle Zeilen gleich breit: " + [...new Set(zeilen.map((z) => z.text.length))].join(", "));
    pruefe(zeilen[0].text.includes("example-site@www.example-site.de: ~"), "Terminal: Titelleiste nennt Benutzer und Host: " + zeilen[0].text.trim());
    pruefe(zeilen[0].css.includes("data:image/svg+xml"), "Terminal: Punkte der Titelleiste als SVG-Hintergrund");
    pruefe(zeilen.some((z) => z.text.startsWith("$ cat hallo.txt")), "Terminal: Dateiname aus den Angaben");
    pruefe(zeilen.at(-1).text.startsWith("$ █") && zeilen.at(-1).css.includes("border-radius:0 0 8px 8px"), "Terminal: letzte Zeile ist die Eingabe mit runden Ecken unten");
    pruefe(zeilen.filter((z) => z.text.startsWith("$ ")).every((z) => z.css.includes("color:#ff8a00")), "Terminal: Befehle in der Schriftfarbe auf dunklem Grund (colors.text)");
    const mitAdresse = zeilen.filter((z) => /https?:\/\//.test(z.text));
    pruefe(mitAdresse.length === 4 && mitAdresse.every((z) => z.css.includes("-webkit-text-fill-color:#c9d1d9")), "Terminal: Links in der Schrift des Terminals, nicht in der Linkfarbe der DevTools");

    const lang = abschnitte(baustein.calls(angaben({ tagline: "Wort ".repeat(60).trim(), links: [{ label: "Lang", url: "https://example-site.de/" + "a".repeat(150) }] }))[0]);
    const langZeilen = lang.filter((t) => t.css !== "");
    // Eingerueckte Zeilen: zwei Zeichen Innenabstand statt Leerzeichen
    const breite2 = (z) => z.text.length + (z.css.includes("padding-left:calc(14px + 2ch)") ? 2 : 0);
    const langBreite = breite2(langZeilen[0]);
    pruefe(langZeilen.every((z) => breite2(z) === langBreite), "Terminal: auch mit langen Texten alle Zeilen gleich breit: " + [...new Set(langZeilen.map(breite2))].join(", "));
    pruefe(langZeilen.some((z) => z.css.includes("padding-left:calc(14px + 2ch)") && z.text.startsWith("https://")), "Terminal: zu lange Adresse eingerueckt unter ihrer Beschriftung");
    pruefe(langZeilen.slice(1).every((z) => !z.text.startsWith(" ")), "Terminal: keine Zeile beginnt mit Leerzeichen");
    pruefe(langZeilen.filter((z) => z.text.startsWith("Wort")).length > 1, "Terminal: langer Untertitel bricht um");
    pruefe(langZeilen.some((z) => z.text.includes("https://example-site.de/" + "a".repeat(150))), "Terminal: lange Adresse bleibt ungeteilt");
    pruefe(langZeilen.filter((z) => z.text.startsWith("Wort")).every((z) => z.text.trimEnd().length <= 96), "Terminal: umbrochene Zeilen hoechstens 96 Zeichen");

    const ip = abschnitte(baustein.calls(angaben({ host: "192.168.1.5" }))[0]);
    pruefe(ip[0].text.includes("web@192.168.1.5"), "Terminal: Benutzer bei einer IP-Adresse ist web");
}

// --- Rueckfaelle und Warnung -----------------------------------------------------------------
{
    const unbekannt = abschnitte(baustein.calls(angaben({ style: "gibtsnicht" }))[0]);
    pruefe(unbekannt[0].text.includes("@www.example-site.de"), "Unbekannter Stil: Terminal");
    const ohneLogo = JSON.stringify(baustein.calls(angaben({ style: "logo" }), null));
    pruefe(ohneLogo === JSON.stringify(baustein.calls(angaben({ style: "glass" }))), "Logo ohne Bild: Glasschild");
    const mitLogo = abschnitte(baustein.calls(angaben({ style: "logo" }), logo)[0]);
    pruefe(mitLogo[0].css.includes('url("data:image/webp;base64,AAAA") no-repeat center/300px 66px') && mitLogo[0].css.includes("padding:43px 164px"), "Logo: Bild in seiner Groesse, mit Rand: " + mitLogo[0].css);
    pruefe(mitLogo[0].css.endsWith(",#1b2129"), "Logo ohne Angabe der Flaeche: dunkles Glas");
    const aufPapier = abschnitte(baustein.calls(angaben({ style: "logo" }), { ...logo, ground: "#fafafa" })[0]);
    pruefe(aufPapier[0].css.endsWith(",#fafafa"), "Logo: Flaeche aus plate()");

    // plate(): Pixel wie getImageData (RGBA)
    const pixel = (...werte) => Uint8ClampedArray.from(werte);
    pruefe(baustein.plate(pixel(255, 255, 255, 0, 255, 255, 255, 200, 230, 240, 250, 255)) === "#1b2129", "plate(): helles Logo auf dunklem Glas");
    pruefe(baustein.plate(pixel(0, 0, 0, 0, 20, 20, 20, 255, 0, 0, 0, 128)) === "#fafafa", "plate(): dunkles Logo auf hell");
    pruefe(baustein.plate(pixel(0, 0, 0, 0, 39, 147, 255, 255)) === "#1b2129", "plate(): Logo in Themeblau (#2793ff) auf dunklem Glas, 5,2:1 statt 3,0:1");
    pruefe(baustein.plate(pixel(18, 52, 86, 255, 255, 255, 255, 255)) === "#123456", "plate(): deckende Ecke - die eigene Flaeche des Logos");
    pruefe(baustein.plate(pixel(0, 0, 0, 0, 0, 0, 0, 0)) === "#1b2129", "plate(): ganz durchsichtig - Glas");
    pruefe(baustein.plate(pixel()) === "#1b2129", "plate(): ohne Pixel - Glas");

    const warnung = baustein.calls(angaben({ warning: "Vorsicht: 100% ernst" }));
    pruefe(warnung.length === 2, "Warnung: eigener zweiter Aufruf");
    const w = abschnitte(warnung[1]);
    pruefe(w.length === 1 && w[0].text.includes("Vorsicht: 100% ernst") && w[0].css.includes("background:#b42318") && w[0].css.includes("color:#ffffff"), "Warnung: weiss auf Rot, Text unveraendert");

    const kaputt = baustein.calls(angaben({ links: [{ label: "ohne Adresse" }, null, { url: "https://x.de/" }] }));
    pruefe(!abschnitte(kaputt[0]).some((t) => t.text.includes("ohne Adresse")), "Links ohne Adresse oder Beschriftung fallen weg");

    const ohneFarben = abschnitte(baustein.calls(angaben({ style: "glass", colors: undefined }))[0]);
    pruefe(/color:#[0-9a-f]{6}/.test(ohneFarben[0].css), "Ohne Farben: Vorgabe des Themes");
}

// --- Schreiben ------------------------------------------------------------------------------
{
    const oben = laden({ window: { djsConsole: angaben() } });
    oben.baustein.show();
    pruefe(oben.geschrieben.length === 1, "show(): im obersten Fenster ein Aufruf, nicht " + oben.geschrieben.length);

    const ohne = laden();
    ohne.baustein.show();
    pruefe(ohne.geschrieben.length === 0, "show(): ohne Angaben nichts");

    const eingebettet = laden({ window: { djsConsole: angaben(), top: {} } });
    eingebettet.baustein.show();
    pruefe(eingebettet.geschrieben.length === 0, "show(): in einem eingebetteten Fenster nichts");

    const vorschau = laden({ window: { djsConsole: angaben(), top: {}, _wpCustomizeSettings: {} } });
    vorschau.baustein.show();
    pruefe(vorschau.geschrieben.length === 1, "show(): in der Vorschau des Customizers ja");

    const logoOhneBild = laden({ window: { djsConsole: angaben({ style: "logo" }) } });
    logoOhneBild.baustein.show();
    await new Promise((fertig) => setImmediate(fertig));
    pruefe(logoOhneBild.geschrieben.length === 1, "show(): Stil Logo ohne Logo auf der Seite schreibt das Glasschild");

    // Beide Logos unsichtbar (Kopf eingeklappt): Rueckfall auf das erste - aber nie das der Ladeblende
    const bild = (blende) => ({
        getClientRects: () => [],
        closest: (wahl) => (blende && wahl === "#page_fader" ? {} : null),
        complete: false,
        gewartet: false,
        addEventListener(art) {
            if (art === "load") this.gewartet = true;
        },
    });
    const blendenBild = bild(true);
    const kopfBild = bild(false);
    const mitBlende = laden({ window: { djsConsole: angaben({ style: "logo" }) }, doc: { querySelectorAll: () => [blendenBild, kopfBild] } });
    mitBlende.baustein.show();
    await new Promise((fertig) => setImmediate(fertig));
    pruefe(kopfBild.gewartet && !blendenBild.gewartet && mitBlende.geschrieben.length === 1, "show(): Stil Logo nimmt das Logo der Seite, nie das der Ladeblende");

    pruefe(/initActionButtons\(\);\n\s*consoleGreeting\.show\(\);\n\s*\};/.test(js), "init() ruft consoleGreeting.show() auf");
}

// --- PHP und JS -----------------------------------------------------------------------------
{
    const liste = klasse.match(/public const STYLES = \[([^\]]*)\]/);
    const phpStile = liste ? [...liste[1].matchAll(/"([a-z]+)"/g)].map((m) => m[1]) : [];
    const jsStile = [...js.slice(start, ende).matchAll(/^ {12}([a-z]+)\(d(?:, image)?\) \{$/gm)].map((m) => m[1]);
    pruefe(JSON.stringify(phpStile) === JSON.stringify(jsStile), `Stile in PHP (${phpStile}) und theme.js (${jsStile}) gleich, in derselben Reihenfolge`);
    pruefe(JSON.stringify(phpStile) === JSON.stringify(STILE), "Stile: " + phpStile.join(", "));
    const labels = php.match(/function djs_console_greeting_style_labels\(\): array \{([\s\S]*?)\n\}/);
    const labelStile = labels ? [...labels[1].matchAll(/^\s*"([a-z]+)"\s*=>\s*__\(/gm)].map((m) => m[1]) : [];
    pruefe(JSON.stringify(labelStile) === JSON.stringify(phpStile), "Jeder Stil hat einen Namen im Customizer: " + labelStile.join(", "));
    const vorgabe = setup.match(/"console_greeting_style" => "([a-z]+)"/);
    pruefe(vorgabe && vorgabe[1] === phpStile[0], "Vorgabe im Setup ist der erste Stil (Terminal)");
    const grund = php.match(/const DJS_CONSOLE_DARK_GROUND = "(#[0-9a-f]{6})";/);
    const glas = js.match(/const GLASS = "(#[0-9a-f]{6})";/);
    pruefe(/const PAPER = "#fafafa";/.test(js), "Helle Flaeche unter dunklen Logos wie --glass-tile im hellen Schema");
    pruefe(grund && glas && grund[1] === glas[1], "Glasschild in theme.js und DJS_CONSOLE_DARK_GROUND sind dieselbe Farbe");
    const farbNamen = klasse.match(/public const COLORS = \[([^\]]*)\]/);
    const namen = farbNamen ? [...farbNamen[1].matchAll(/"([a-z]+)"/g)].map((m) => m[1]) : [];
    for (const name of namen) pruefe(new RegExp("d\\.colors\\." + name + "\\b").test(js.slice(start, ende)), `Farbe ${name} wird in theme.js benutzt`);
}

if (fehler.length) {
    console.error(fehler.map((f) => "FEHLER: " + f).join("\n"));
    process.exit(1);
}
console.log("console-greeting.test.mjs: alles in Ordnung");
