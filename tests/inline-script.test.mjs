/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : inline-script.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die gebauten Skripte, die das Theme inline ausgibt (DJS_INLINE_SCRIPTS in
 * functions/scripts/inline_script.php): Jedes ist gueltiges JavaScript und enthaelt kein "<script"
 * oder "</script" vor Leerraum, "/" oder ">" - der Build (terser) schreibt sie in Zeichenketten
 * schon als "<\/script". Damit gibt PHP sie unveraendert aus (tests/inline-script.test.php prueft
 * das), und was hier gilt, gilt fuer die Seite. Anlass: Ein blindes "</" -> "<\/" in PHP machte
 * aus /</g einen SyntaxError; der Hinweis lief live ohne das Skript (PageSpeed, Dezember 2026).
 * Aufruf: node tests/inline-script.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";
import vm from "node:vm";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

const php = lies("functions/scripts/inline_script.php");
const liste = [...((php.match(/const DJS_INLINE_SCRIPTS = \[([\s\S]*?)\];/) || [])[1] || "").matchAll(/"([\w-]+)"/g)].map((m) => m[1]);
pruefe(liste.includes("cookie-notice-instant") && liste.includes("header-fit"), "inline_script.php: Liste DJS_INLINE_SCRIPTS nicht gefunden");

for (const name of liste) {
    const datei = "assets/dist/" + name + ".min.js";
    let code = "";
    try {
        code = lies(datei);
    } catch {
        fehler.push(datei + ": fehlt (npm run build)");
        continue;
    }
    try {
        new vm.Script(code, { filename: datei });
    } catch (e) {
        fehler.push(datei + ": kein gueltiges JavaScript - " + e.message);
    }
    const tag = code.match(/<\/?script[ \t\f\r\n/>]/i);
    pruefe(!tag, datei + ": " + (tag && tag[0]) + " wuerde den <script>-Block beenden oder verschieben");
}

// Gegenprobe: Die Pruefung erkennt den Fehler von damals
const damals = lies("assets/dist/cookie-notice-instant.min.js").replaceAll("</", "<\\/");
let erkannt = false;
try {
    new vm.Script(damals);
} catch {
    erkannt = true;
}
pruefe(erkannt, "Gegenprobe: blindes </ -> <\\/ im Cookie-Hinweis haette als Fehler auffallen muessen");

if (fehler.length) {
    console.error(fehler.map((f) => "FEHLER: " + f).join("\n"));
    process.exit(1);
}
console.log("inline-script: " + liste.length + " Inline-Skripte gueltig, ohne Zeichenfolge, die den Block beendet");
