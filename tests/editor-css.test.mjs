/*
 * Created on   : Fri Dec 11 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : editor-css.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer den Nachlauf des Editor-Stylesheets (tools/editor-css.mjs): Regeln fuer den
 * Beitragsinhalt (.entry-content) gelten im Editor fuer .is-root-container - auch in
 * Pseudoklassen und Ebenen; aehnlich benannte Klassen bleiben. Aufruf: node tests/editor-css.test.mjs
 * (laeuft auch in npm run check).
 */
import { editorCss } from "../tools/editor-css.mjs";

const faelle = [
    [".entry-content p{color:red}", ".is-root-container p{color:red}"],
    [".entry-content>*+*{margin-top:1em}", ".is-root-container>*+*{margin-top:1em}"],
    [".a_underlined :where(.entry-content,.widget) a{color:red}", ".a_underlined :where(.is-root-container,.widget) a{color:red}"],
    [":is(.entry-content,.wpcf7) input{color:red}", ":is(.is-root-container,.wpcf7) input{color:red}"],
    [".x>:not(.entry-content){color:red}", ".x>:not(.is-root-container){color:red}"],
    [".entry:has(>.entry-content:only-child){color:red}", ".entry:has(>.is-root-container:only-child){color:red}"],
    ["@layer utilities{.entry-content h2{color:red}}", "@layer utilities{.is-root-container h2{color:red}}"],
    ["@media (width>=40rem){.entry-content h2{color:red}}", "@media (width>=40rem){.is-root-container h2{color:red}}"],
    // aehnliche Namen bleiben unberuehrt
    [".entry-content p{color:red}.entry-content--untitled{margin:0}", ".is-root-container p{color:red}.entry-content--untitled{margin:0}"],
];

let fehler = 0;
for (const [ein, erwartet] of faelle) {
    let ist;
    try {
        ist = editorCss(ein);
    } catch (e) {
        ist = "Fehler: " + e.message;
    }
    if (ist !== erwartet) {
        console.error(`FEHLER: ${ein}\n  erwartet ${erwartet}\n  erhalten ${ist}`);
        fehler++;
    }
}

// Ohne .entry-content ist der Nachlauf falsch angeschlossen: kein stiller Erfolg.
try {
    editorCss(".widget p{color:red}");
    console.error("FEHLER: CSS ohne .entry-content muss abbrechen");
    fehler++;
} catch {
    // erwartet
}

if (fehler) {
    process.exit(1);
}
console.log(`editor-css: ${faelle.length + 1} Faelle bestanden`);
