/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : table-tools.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Auswahl der Tabellen-Werkzeuge (tableUsable in assets/js/tools.js) an nachgebauten
 * Tabellen. Aufruf: node tests/table-tools.test.mjs (laeuft auch in npm run check).
 *   - Werkzeuge nur fuer schlichte Tabellen: eine Kopfzeile, mindestens drei Zeilen, nichts verbunden.
 *   - Keine Tabelle mit eigenen Bedienelementen: Der Sortierknopf umschliesst die Kopfzelle, ein Knopf
 *     oder Link darin waere ein Bedienelement im Bedienelement. Links im Rumpf stoeren nicht.
 *   - Hat das Post-Types-Plugin die Tabelle schon ausgeruestet (Merker djsTools), bleibt sie; das
 *     Theme setzt den Merker selbst, damit das Plugin umgekehrt dasselbe tut.
 * Der Nachbau versteht nur die Selektoren, die er kennt - ein neuer in tableUsable faellt hier auf.
 */
import { readFileSync } from "node:fs";

const quelle = readFileSync(new URL("../assets/js/tools.js", import.meta.url), "utf8").replace(/\r\n/g, "\n");
const block = quelle.match(/const tableUsable = \(table\) => \{[\s\S]*?\n\s*\};/);
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);
if (!block) {
    console.error("FEHLER: tableUsable in assets/js/tools.js nicht gefunden");
    process.exit(1);
}
const tableUsable = new Function(block[0] + "\nreturn tableUsable;")();
pruefe(/\.filter\(tableUsable\)/.test(quelle), "initTableTools waehlt die Tabellen nicht mit tableUsable");
pruefe(/\.filter\(tableUsable\)\s*\.map\(\(table\) => \{\s*table\.djsTools = true;/.test(quelle), "initTableTools setzt den Merker djsTools nicht an jeder ausgeruesteten Tabelle");

// Nachbau: Elemente als { tag, attrs, kopf }, Vorfahren als Liste von Selektoren
const EINFACH = /^(thead\s+)?([a-z]*)((?:\[[a-z-]+\])*)$/;
const tabelle = ({ kopfzeilen = 1, zeilen = 3, elemente = [], klassen = [], vorfahren = [], djsTools = false, ohneKopf = false } = {}) => ({
    tHead: ohneKopf ? null : { rows: Array(kopfzeilen).fill({}) },
    tBodies: [{ rows: Array(zeilen).fill({}) }],
    classList: { contains: (k) => klassen.includes(k) },
    djsTools,
    querySelector(selektor) {
        for (const teil of selektor.split(",").map((t) => t.trim())) {
            const m = teil.match(EINFACH);
            if (!m) throw new Error("Selektor kennt der Nachbau nicht: " + teil);
            const attrs = [...m[3].matchAll(/\[([a-z-]+)\]/g)].map((a) => a[1]);
            const treffer = elemente.find((e) => (!m[2] || e.tag === m[2]) && attrs.every((a) => a in (e.attrs || {})) && (!m[1] || e.kopf));
            if (treffer) return treffer;
        }
        return null;
    },
    closest: (selektor) => (selektor.split(",").some((t) => vorfahren.includes(t.trim())) ? {} : null),
});

const faelle = [
    ["schlichte Tabelle", {}, true],
    ["zwei Zeilen", { zeilen: 2 }, false],
    ["zwei Kopfzeilen", { kopfzeilen: 2 }, false],
    ["ohne Kopf", { ohneKopf: true }, false],
    ["vom Plugin ausgeruestet", { djsTools: true }, false],
    ["Knopf im Kopf (Sortierknopf des Plugins)", { elemente: [{ tag: "button", kopf: true }] }, false],
    ["Knopf im Rumpf", { elemente: [{ tag: "button" }] }, false],
    ["Link im Kopf", { elemente: [{ tag: "a", attrs: { href: "#" }, kopf: true }] }, false],
    ["Link im Rumpf", { elemente: [{ tag: "a", attrs: { href: "#" } }] }, true],
    ["Anker ohne Ziel im Kopf", { elemente: [{ tag: "a", kopf: true }] }, true],
    ["fokussierbares Element im Kopf", { elemente: [{ tag: "span", attrs: { tabindex: "0" }, kopf: true }] }, false],
    ["Eingabefeld", { elemente: [{ tag: "input" }] }, false],
    ["Auswahl", { elemente: [{ tag: "select" }] }, false],
    ["verbundene Zellen", { elemente: [{ tag: "td", attrs: { colspan: "2" } }] }, false],
    ["Tabelle in der Tabelle", { elemente: [{ tag: "table" }] }, false],
    ["Klasse no-tools", { klassen: ["no-tools"] }, false],
    ["in .no-tools", { vorfahren: [".no-tools"] }, false],
    ["in AngularJS", { vorfahren: ["[ng-app]"] }, false],
];
for (const [name, aufbau, erwartet] of faelle) {
    let ergebnis;
    try {
        ergebnis = tableUsable(tabelle(aufbau));
    } catch (e) {
        ergebnis = e.message;
    }
    pruefe(ergebnis === erwartet, `${name}: erwartet ${erwartet}, erhalten ${ergebnis}`);
}

if (fehler.length) {
    console.error(fehler.join("\n"));
    process.exit(1);
}
console.log("table-tools: OK (" + faelle.length + " Faelle)");
