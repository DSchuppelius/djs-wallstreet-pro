/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : animations.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Animationen im gebauten Stylesheet (assets/dist/theme.css): Was nur Deckkraft und
 * Lage aendert (opacity, transform, translate, rotate, scale, filter), rechnet die Grafikkarte -
 * auch dann fluessig, wenn die Seite gerade laedt oder ein Skript rechnet. Alles andere malt der
 * Browser in jedem Bild neu, im Hauptthread. PageSpeed meldete im Dezember 2026 auf der Startseite
 * von daniel-schuppelius.de fuenf solche Animationen, darunter das Leuchten am Cookie-Kaestchen
 * (box-shadow, zehn Sekunden mitten im Laden).
 * Jede Animation mit anderen Eigenschaften steht deshalb unten mit Grund in AUSNAHMEN - eine neue
 * faellt hier auf, statt erst in der Messung. Eine Ausnahme, die es nicht mehr gibt, ebenfalls.
 * Aufruf: node tests/animations.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

// Eigenschaften, die Chrome, Firefox und Safari auf der Grafikkarte animieren
const GRAFIKKARTE = new Set(["opacity", "transform", "translate", "rotate", "scale", "filter"]);

// Bewusst anders - Name => [Eigenschaften, Grund]
const AUSNAHMEN = {
    "header-unveil": [["visibility"], "einmaliger Schritt nach 3 s, kein Verlauf"],
    "set-page-has-scroll": [["--page-has-scroll"], "Variable fuer eine Scroll-Zeitleiste, wird nicht gemalt"],
    "page-fader-release": [["visibility"], "Freigabe der Ladeblende nach 8 s ohne Skript, ein Schritt"],
    "page-fader-run": [["stroke-dashoffset"], "Glanz um die Karte der Ladeblende (SVG-Strich), nur solange sie steht"],
    "shade-shift": [["background-position-x"], "wandernder Schatten der Beitragskacheln, nur mit genug Leistung (theme.js), zweimal"],
    "led-blink": [["--led-on"], "Format-LED beim Darueberfahren: dimmt Schein (Verlauf) und Linse gestuft, nur solange der Zeiger auf der Karte ist"],
    "title-blink": [["color"], "Beitragstitel beim Darueberfahren"],
    "team-shine": [["left"], "Glanz ueber dem Teamfoto beim Darueberfahren, einmal"],
    "crt-text-shadow": [["text-shadow"], "Roehrenbild-Anzeige in Werkzeugen (.crt), gewollter Effekt"],
};

const css = lies("assets/dist/theme.css");

/** Alle @keyframes mit den Eigenschaften, die sie aendern */
const animationen = {};
const kopf = /@keyframes\s+([\w-]+)\s*\{/g;
let treffer;
while ((treffer = kopf.exec(css))) {
    let tiefe = 1;
    let i = kopf.lastIndex;
    for (; i < css.length && tiefe > 0; i++) {
        if (css[i] === "{") tiefe++;
        else if (css[i] === "}") tiefe--;
    }
    const rumpf = css.slice(kopf.lastIndex, i - 1);
    const eigenschaften = new Set();
    // Eigenschaften stehen in den Bloecken der Schritte (0%{...} 50%{...})
    for (const block of rumpf.matchAll(/\{([^{}]*)\}/g)) {
        for (const angabe of block[1].split(";")) {
            const doppelpunkt = angabe.indexOf(":");
            if (doppelpunkt > 0) eigenschaften.add(angabe.slice(0, doppelpunkt).trim());
        }
    }
    animationen[treffer[1]] = [...(animationen[treffer[1]] || []), ...eigenschaften];
}

pruefe(Object.keys(animationen).length >= 10, "kaum @keyframes gefunden - Stylesheet nicht gebaut oder Muster veraltet");
pruefe(animationen["consent-glow"]?.join(",") === "opacity", "consent-glow (Cookie-Kaestchen) aendert nur die Deckkraft: " + (animationen["consent-glow"] || ["fehlt"]).join(","));

for (const [name, eigenschaften] of Object.entries(animationen)) {
    const fremd = [...new Set(eigenschaften)].filter((e) => !GRAFIKKARTE.has(e)).sort();
    if (fremd.length === 0) {
        pruefe(!AUSNAHMEN[name], `${name}: steht in AUSNAHMEN, laeuft aber schon auf der Grafikkarte - Eintrag entfernen`);
        continue;
    }
    const ausnahme = AUSNAHMEN[name];
    if (!ausnahme) {
        fehler.push(`${name}: animiert ${fremd.join(", ")} im Hauptthread - auf opacity/transform umbauen oder mit Grund in AUSNAHMEN eintragen`);
        continue;
    }
    pruefe(ausnahme[0].slice().sort().join(",") === fremd.join(","), `${name}: animiert ${fremd.join(", ")}, AUSNAHMEN nennt ${ausnahme[0].join(", ")}`);
}
for (const name of Object.keys(AUSNAHMEN)) {
    pruefe(name in animationen, `${name}: steht in AUSNAHMEN, gibt es aber nicht mehr - Eintrag entfernen`);
}

// Das Leuchten liegt auf ::after des Kaestchens - nicht auf dem Kaestchen selbst
pruefe(/\.cookie-control\.is-pending:{1,2}after\{[^}]*animation:[^;}]*\bconsent-glow\b/.test(css), "consent-glow laeuft nicht auf .cookie-control.is-pending::after");
pruefe(!/\.cookie-control\.is-pending\{[^}]*animation:/.test(css), "das Cookie-Kaestchen selbst traegt noch eine Animation");

if (fehler.length) {
    console.error("animations: " + fehler.length + " Fehler\n  " + fehler.join("\n  "));
    process.exit(1);
}
console.log("animations: " + Object.keys(animationen).length + " Animationen geprueft, " + Object.keys(AUSNAHMEN).length + " begruendete Ausnahmen");
