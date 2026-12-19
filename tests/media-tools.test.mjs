/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : media-tools.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer das Rechnen der Mediathek (Block mediaTools in assets/js/media.js): Gemerktes und Gesehenes, das
 * Abendprogramm, Uhrzeiten, Suche, Filter und Reihenfolge im Katalog - und dass ein beschaedigter Eintrag im
 * Speicher des Browsers nichts kaputt macht. Dazu: Was jemand merkt, bleibt im Browser.
 * Aufruf: node tests/media-tools.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";
import vm from "node:vm";

const quelle = readFileSync(new URL("../assets/js/media.js", import.meta.url), "utf8").replace(/\r\n/g, "\n");
const block = /const mediaTools = (\(\(\) => \{[\s\S]*?\n    \}\)\(\));/.exec(quelle);
if (!block) {
    console.error("media-tools: Block mediaTools in assets/js/media.js nicht gefunden");
    process.exit(1);
}
const m = vm.runInNewContext(block[1], {});

const fehler = [];
const pruefe = (name, ist, soll) => JSON.stringify(ist) === JSON.stringify(soll) || fehler.push(name + "\n  erwartet: " + JSON.stringify(soll) + "\n  erhalten: " + JSON.stringify(ist));

// Speicher
const leer = { keep: {}, seen: {} };
for (const [name, roh] of [["nichts", null], ["kein JSON", "{k:1"], ["Zahl", "5"], ["null", "null"], ["Liste", "[1]"], ["falsche Arten", '{"keep":["1:2"],"seen":"1:2"}'], ["fremde Schluessel", '{"keep":{"a":1,"1:2:3":1,"<b>":1}}']]) {
    pruefe("Speicher: " + name, m.parse(roh), leer);
}
pruefe("Speicher: was passt, bleibt", m.parse('{"keep":{"1:2":1,"x":1},"seen":{"3:4":"ja"},"fremd":1}'), { keep: { "1:2": 1 }, seen: { "3:4": 1 } });
const eins = m.toggle(leer, "keep", "1:2");
pruefe("Merken: an, der alte Stand bleibt unberuehrt", [eins, leer.keep, m.isEmpty(eins), m.isEmpty(leer)], [{ keep: { "1:2": 1 }, seen: {} }, {}, false, true]);
pruefe("Merken: wieder aus", m.isEmpty(m.toggle(eins, "keep", "1:2")), true);

// Abendprogramm: 200 Tage, drei Laengen
const next = m.random(1);
const pool = Array.from({ length: 300 }, (_, n) => ({ k: "1:" + n, m: 5 + Math.floor(next() * 70), g: "t" + (n % 7) }));
pruefe("Zufall: gleicher Anfang, gleiche Folge, zwischen 0 und 1", [m.random(5)() === m.random(5)(), m.random(5)() === m.random(6)(), [...Array(1000)].every(() => { const z = next(); return z >= 0 && z < 1; })], [true, false, true]);
const schlecht = [];
for (let tag = 1; tag <= 200; tag++) {
    for (const span of [60, 120, 240]) {
        const programm = m.plan(tag, pool, span);
        const summe = programm.reduce((alle, item) => alle + item.m, 0);
        if (Math.abs(span - summe) > 4 || programm.length > 5 || new Set(programm).size !== programm.length || programm.some((item, n) => n && item.g === programm[n - 1].g)) {
            schlecht.push([tag, span, summe, programm.length]);
        }
    }
}
pruefe("Programm: passt in die Zeit, nichts doppelt, nie zweimal dasselbe Thema hintereinander", schlecht, []);
pruefe("Programm: derselbe Tag, dasselbe Programm", m.plan(20261219, pool, 120), m.plan(20261219, pool, 120));
pruefe("Programm: ohne Auswahl leer, nur ein Thema geht auch", [m.plan(1, [], 120), m.plan(1, [{ m: 30, g: "a" }, { m: 31, g: "a" }], 60).length], [[], 2]);
pruefe("Programm: zu kurze Zeit fuer alles", m.plan(1, [{ m: 90, g: "a" }], 30), []);
pruefe("Anfang des Tages", m.daySeed(new Date(2026, 11, 19)), 20261219);

const programm = [pool[0], pool[1]];
const ersatz = m.replacement(pool, programm, pool[0], m.random(3));
pruefe("Ersatz: aehnlich lang und noch nicht dabei", [Math.abs(ersatz.m - pool[0].m) <= 6, programm.includes(ersatz)], [true, false]);
pruefe("Ersatz: gibt es keinen, bleibt das Programm", m.replacement([pool[0]], programm, pool[0], next), null);

pruefe("Uhr: hin und zurueck, ueber Mitternacht", [m.minutes("20:15"), m.clock(1215), m.clock(1445), m.clock(5)], [1215, "20:15", "00:05", "00:05"]);

// Katalog
pruefe("Suche: Akzente, Grossschreibung und ß stoeren nicht", m.words("  Größe UNIVERSITÄT "), ["grosse", "universitat"]);
const zeile = (n, rest) => ({ n, key: "1:" + n, topics: ["erde"], source: "Terra X", minutes: 44, gone: false, until: "", text: "film " + n, ...rest });
const zeilen = [zeile(0), zeile(1, { minutes: 12, source: "Quarks" }), zeile(2, { topics: ["erde", "meer"], minutes: 95, until: "2027-01-01" }), zeile(3, { gone: true, minutes: 0, source: "" }), zeile(4, { minutes: 0 })];
const saeulen = [{ from: 0, to: 10 }, { from: 10, to: 20 }, { from: 40, to: 50 }, { from: 90, to: 0 }];
const stand = { topic: "", source: "", words: [], keep: false, seen: false, bins: [] };
const filter = (rest, marks = leer) => { const { rows, counts } = m.filter(zeilen, { ...stand, ...rest }, saeulen, marks); return [rows.map((row) => row.n), counts]; };
pruefe("Filter: ohne Wahl alles, die Saeulen zaehlen nur, was eine Laufzeit hat", filter({}), [[0, 1, 2, 3, 4], [0, 1, 1, 1]]);
pruefe("Filter: Thema, auch das untergeordnete", filter({ topic: "meer" })[0], [2]);
pruefe("Filter: Sender ohne Verschwundenes", filter({ source: "Quarks" }), [[1], [0, 1, 0, 0]]);
pruefe("Filter: mehrere Saeulen; ihre Zahlen bleiben stehen", filter({ bins: [1, 3] }), [[1, 2], [0, 1, 1, 1]]);
pruefe("Filter: alle Woerter muessen vorkommen", [filter({ words: ["film", "2"] })[0], filter({ words: ["film", "fehlt"] })[0]], [[2], []]);
pruefe("Filter: nur Gemerktes, ohne Gesehenes", [filter({ keep: true }, { keep: { "1:2": 1 }, seen: {} })[0], filter({ seen: true }, { keep: {}, seen: { "1:0": 1 } })[0]], [[2], [1, 2, 3, 4]]);
const reihe = (art) => [...zeilen].sort(m.ORDER[art]).map((row) => row.n);
pruefe("Reihenfolge: ohne Laufzeit bzw. Frist ans Ende", [reihe("new"), reihe("short"), reihe("long"), reihe("end")], [[0, 1, 2, 3, 4], [1, 0, 2, 3, 4], [2, 0, 1, 3, 4], [2, 0, 1, 3, 4]]);

// Was jemand merkt, verlaesst den Browser nicht: geladen wird nur, gesendet nichts
const senden = quelle.match(/\b(sendBeacon|XMLHttpRequest|document\.cookie|doc\.cookie|method\s*:)/g) || [];
pruefe("Nichts wird gesendet", senden, []);

if (fehler.length) {
    console.error(fehler.join("\n"));
    process.exit(1);
}
console.log("media-tools: Stand, Programm, Suche, Filter und Reihenfolge in Ordnung");
