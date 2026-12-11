/*
 * Created on   : Fri Dec 11 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : csv.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer den CSV-Export der Tool-Tabellen (assets/js/tools.js): Zellen, die Excel als Formel
 * ausfuehren wuerde, werden mit ' entschaerft; Zahlen bleiben Zahlen. Aufruf: node tests/csv.test.mjs
 * (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const quelle = readFileSync(new URL("../assets/js/tools.js", import.meta.url), "utf8");
const block = quelle.match(/const quote = \(cell\) => \{[\s\S]*?\n\s*\};/);
if (!block) {
    console.error("FEHLER: quote() in assets/js/tools.js nicht gefunden");
    process.exit(1);
}
const quote = new Function(block[0] + "\nreturn quote;")();
const zelle = (text) => quote({ innerText: text });

const faelle = [
    ["Text", '"Text"'],
    ["12", '"12"'],
    ["-12,5", '"-12,5"'],
    ["-12,5 %", '"-12,5 %"'],
    ["+3 EUR", '"+3 EUR"'],
    ["-1.234,56 €", '"-1.234,56 €"'],
    ["-", '"-"'],
    ['Sagt "Hallo"', '"Sagt ""Hallo"""'],
    ["  mehrere   Leerzeichen \n ", '"mehrere Leerzeichen"'],
    ["=1+1", `"'=1+1"`],
    ["-2+3", `"'-2+3"`],
    ["+cmd|x", `"'+cmd|x"`],
    ["@SUMME(A1)", `"'@SUMME(A1)"`],
    ["-cmd|' /C calc'!A0", `"'-cmd|' /C calc'!A0"`],
    ['=HYPERLINK("http://evil.example";"Klick")', `"'=HYPERLINK(""http://evil.example"";""Klick"")"`],
    ["\t=1", `"'=1"`],
];
let fehler = 0;
for (const [eingabe, erwartet] of faelle) {
    const erhalten = zelle(eingabe);
    if (erhalten !== erwartet) {
        fehler++;
        console.error("FEHLER: " + JSON.stringify(eingabe) + "\n  erwartet: " + erwartet + "\n  erhalten: " + erhalten);
    }
}
console.log(fehler ? fehler + " von " + faelle.length + " CSV-Pruefungen fehlgeschlagen." : "CSV: alle " + faelle.length + " Pruefungen bestanden.");
process.exit(fehler ? 1 : 0);
