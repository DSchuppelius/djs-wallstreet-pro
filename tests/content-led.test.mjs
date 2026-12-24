/*
 * Created on   : Thu Dec 24 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : content-led.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Format-LED an Beitraegen (template-parts/content/content-led.php, src/css/glass.css).
 * Aufruf: node tests/content-led.test.mjs (laeuft auch in npm run check).
 *   - Jedes Beitragsformat von WordPress hat seine eigene Farbe als --led, und keine zwei gleichen.
 *   - Weich eingelassen, ohne harte Kante: das Element traegt den Schein als Verlauf, ::before die Mulde
 *     mit auslaufendem Rand (Maske), ::after die Linse. Kein Rahmen, kein harter Ring.
 *   - Linse und Schein rechnen nur aus --led: Eine feste Farbe in der Linse passte zu einem Format
 *     nicht (frueher blauer Koerper mit gruenem Schein bei "Status").
 *   - Der Schein folgt dem Farbschema (--glow-share); --led-on dimmt Linse und Schein zusammen, die
 *     Animation aendert nur sie. Nur die Linse nimmt die Maus an.
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const css = lies("src/css/glass.css").replace(/\/\*[\s\S]*?\*\//g, "");
let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

const FORMATE = ["aside", "gallery", "link", "image", "quote", "status", "video", "audio", "chat"];
// Rumpf der eigenen Regel eines Selektors (nicht einer Liste, in der er als letzter steht)
const rumpf = (selektor) => css.match(new RegExp(`(?<!,\\s*)\\n\\s*${selektor.replace(/[.*+?^${}()|[\]\\]/g, "\\$&")}\\s*\\{([^}]*)\\}`))?.[1] ?? null;

const grund = rumpf(".content-led");
const mulde = rumpf(".content-led::before");
const linse = rumpf(".content-led::after");
pruefe("Drei Lagen: Element, ::before, ::after", grund !== null && mulde !== null && linse !== null);
pruefe("Grundregel setzt eine Ersatzfarbe --led", /--led:\s*#[0-9a-f]{6};/i.test(grund ?? ""));
const nurLed = (r) => /var\(--led\)/.test(r ?? "") && !/#(?!fff\b|000\b)[0-9a-f]{3,6}\b/i.test((r ?? "").replace(/--led:\s*#[0-9a-f]{6};/i, "").replace(/rgb\((?:255 255 255|0 0 0)[^)]*\)/g, ""));
for (const [name, r] of [["Schein", grund], ["Mulde", mulde], ["Linse", linse]]) {
    pruefe(`${name}: Farbe nur aus --led`, nurLed(r), r ?? "");
    pruefe(`${name}: kein harter Rand (border, Ring als Schatten ohne Unschaerfe)`, !/border:|box-shadow:[^;]*\b0 0 0 [\d.]+px/.test(r ?? ""), r ?? "");
}
pruefe("Schein als Verlauf, der ausläuft", /background:\s*radial-gradient\([\s\S]*transparent 100%/.test(grund ?? ""), grund ?? "");
pruefe("Schein folgt dem Farbschema und --led-on", /var\(--glow-share, 1\) \* var\(--led-on\)/.test(grund ?? ""));
pruefe("Mulde mit auslaufendem Rand (Maske)", /(?:^|\s)mask:\s*radial-gradient\([^;]*transparent 100%\)/.test(mulde ?? ""), mulde ?? "");
pruefe("Linse folgt --led-on", /filter:\s*brightness\(calc\([^;]*var\(--led-on\)/.test(linse ?? ""));
pruefe("Nur die Linse nimmt die Maus an", /pointer-events:\s*none/.test(grund ?? "") && /pointer-events:\s*auto/.test(linse ?? ""));
pruefe("--led-on registriert", /@property --led-on\s*\{[^}]*syntax:\s*"<number>"[^}]*initial-value:\s*1;/.test(css));
pruefe("Beim Ueberfahren blinkt die LED", /:hover \.content-led\s*\{\s*animation:\s*led-blink/.test(css));

const farben = new Map();
for (const format of FORMATE) {
    const r = rumpf(`.content-led.${format}`);
    const farbe = r?.match(/--led:\s*(#[0-9a-f]{6});/i)?.[1]?.toLowerCase();
    pruefe(`Format ${format} hat eine Farbe --led`, Boolean(farbe), r ?? "keine Regel");
    pruefe(`Format ${format} setzt nur --led`, r !== null && r.trim().replace(/--led:\s*#[0-9a-f]{6};/i, "").trim() === "", r ?? "");
    if (farbe) farben.set(farbe, [...(farben.get(farbe) ?? []), format]);
}
for (const [farbe, formate] of farben) {
    pruefe("Jedes Format mit eigener Farbe", formate.length === 1, `${farbe}: ${formate.join(", ")}`);
}

const aus = css.match(/@keyframes led-blink\s*\{([\s\S]*?)\n {4}\}/)?.[1] ?? "";
pruefe("Aus-Zustand aendert nur --led-on", /--led-on:\s*0;/.test(aus) && !/(?:^|[\s{;])(?!--)[a-z-]+:/.test(aus.replace(/--led-on:\s*0;/, "")), aus);
pruefe("Vorlage gibt das Format als Klasse aus", /class="content-led <\?php echo esc_attr\(\$format\); \?>"/.test(lies("template-parts/content/content-led.php")));

if (fehler) {
    console.error(`content-led.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log(`content-led.test.mjs: ok (${FORMATE.length} Formate)`);
