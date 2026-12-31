/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : media-tools.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer das Rechnen der Mediathek (Block mediaTools in assets/js/media.js): Gemerktes und Gesehenes, das
 * Abendprogramm mit Uhrzeiten, Meldungen des Players und gemerktem Stand, Suche, Filter und Reihenfolge im Katalog,
 * Zitate, volle Reihen der Wand, offene und beiseite gerueckte Huellen - und dass ein beschaedigter Eintrag im Speicher des Browsers nichts kaputt macht. Dazu: Was jemand merkt, bleibt im Browser.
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

// Das laufende Programm
pruefe("Beginn: 20:15, spaeter die naechsten vollen fuenf Minuten, auch kurz vor Mitternacht", [600, 1215, 1216, 1260, 1439].map((jetzt) => m.clock(m.evening(jetzt))), ["20:15", "20:15", "20:20", "21:00", "00:00"]);
const drei = [{ m: 30 }, { m: 45 }, { m: 20 }];
pruefe("Laufend: das erste gerade begonnen", m.upcoming(drei, 0, 30, 1200), { starts: [null, 1230, 1275], end: 1295 });
pruefe("Laufend: im zweiten, noch zehn Minuten", m.upcoming(drei, 1, 10.4, 1200), { starts: [null, null, 1210], end: 1230 });
pruefe("Laufend: im letzten", m.upcoming(drei, 2, 0, 1200), { starts: [null, null, null], end: 1200 });

const yt = (event, info) => JSON.stringify({ event, info, id: "djs", channel: "widget" });
pruefe("Player: Stand, Zeit und Dauer", [m.heard(yt("infoDelivery", { currentTime: 12.5 })), m.heard(yt("initialDelivery", { playerState: 1, currentTime: 0, duration: 600, title: "x" })), m.heard(yt("onStateChange", 0)), m.heard(yt("onError", 150))], [{ time: 12.5 }, { state: 1, time: 0, length: 600 }, { state: 0 }, { error: 150 }]);
pruefe("Player: alles andere bleibt ohne Folgen", [null, "", "kein JSON", "5", "null", "[]", { event: "onError" }, yt("onReady", null), yt("infoDelivery", { volume: 100 }), yt("infoDelivery", "x"), yt("infoDelivery", { currentTime: "12" })].map(m.heard), Array(11).fill(null));

const merk = (mehr = {}) => JSON.stringify({ day: 20261221, page: "/mediathek/?view=evening", from: "20:15", span: "120", topics: ["erde"], mix: 2, keys: ["1:2", "1:3"], show: { keys: ["1:2", "1:3"], at: 1, time: 40 }, ...mehr });
const lies = (roh) => m.session(roh, 20261221, "/mediathek/?view=evening");
pruefe("Stand: kommt zurueck, wie er war", lies(merk()), JSON.parse(merk()));
pruefe("Stand: von einem anderen Tag, einer anderen Seite oder beschaedigt gilt nicht", [merk({ day: 20261220 }), merk({ page: "/mediathek/" }), merk({ keys: ["<b>"] }), merk({ keys: "1:2" }), "{", "null", null, "7"].map(lies), Array(8).fill(null));
pruefe("Stand: ohne brauchbares laufendes Programm bleibt die Auswahl", [merk({ show: null }), merk({ show: { keys: ["1:2"], at: "1" } }), merk({ show: { keys: [], at: 0 } }), merk({ show: { keys: ["1:2"], at: -1 } })].map((roh) => [lies(roh).show, lies(roh).keys.length]), Array(4).fill([null, 2]));
pruefe("Stand: eine Auswahl, zu der nichts passt, bleibt", [lies(merk({ keys: [] })).topics, lies(merk({ keys: [] })).keys], [["erde"], []]);
pruefe("Stand: ohne Themen eine leere Liste", lies(merk({ topics: "erde" })).topics, []);

// Ein Mehrteiler laeuft mit jedem Teil; gemerkt ist er einmal, die Stelle zaehlt die Teile
const mehrteiler = { k: "1:9", t: "Drei Teile", m: 136, a: "2 h 16 min", p: "a", q: [{ p: "a", m: 45, a: "45 min" }, { p: "b", m: 45, a: "45 min" }, { p: "c", m: 46, a: "46 min" }] };
const folge = m.clips([{ k: "1:2", m: 30, p: "x" }, mehrteiler]);
pruefe("Mehrteiler: jeder Teil mit eigenem Player und eigener Laufzeit", folge.map((item) => [item.k, item.p, item.m, item.part, item.of]), [["1:2", "x", 30, undefined, undefined], ["1:9", "a", 45, 1, 3], ["1:9", "b", 45, 2, 3], ["1:9", "c", 46, 3, 3]]);
pruefe("Mehrteiler: Das Programm dauert gleich lang", m.upcoming(folge, 0, 30, 1200).end, 1200 + 30 + 136);
pruefe("Stand: mitten in einem Mehrteiler", lies(merk({ show: { keys: ["1:2", "1:9"], at: 3 } })).show.at, 3);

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

// Schluessel in Kurzform (djs_media_keys) und was davon gemerkt ist
pruefe("Gemerkt zaehlen: je Website, ohne Verwechslung", [m.kept("1:12.13 5:3", { "1:12": 1, "5:3": 1, "5:12": 1, "1:3": 1 }), m.kept("", { "1:12": 1 }), m.kept("1:12", {})], [2, 0, 0]);

// Wand: dieselben Breiten wie djs_media_wall_spans() (tests/media.test.php), jede Reihe voll
pruefe("Wand: Breiten wie auf dem Server", [m.wallSpans([7], 8), m.wallSpans([8], 8), m.wallSpans([3, 3], 4), m.wallSpans([2, 2], 4), m.wallSpans([], 8)], [[1], [8], [1, 1], [2, 2], []]);
const luecken = [];
for (const spalten of [8, 6, 4, 3, 2]) {
    for (let lauf = 1; lauf <= 80; lauf++) {
        const gruppen = Array.from({ length: 1 + Math.floor(next() * 9) }, () => 1 + Math.floor(next() * 12));
        let stelle = 0;
        const breiten = m.wallSpans(gruppen, spalten);
        const passt = breiten.length === gruppen.length && breiten.every((breite, n) => {
            const frei = stelle + breite <= spalten;
            stelle = (stelle + breite + gruppen[n]) % spalten;
            return breite >= 1 && frei;
        });
        if (!passt || stelle) luecken.push([spalten, gruppen, breiten]);
    }
}
pruefe("Wand: keine Luecke und keine Karte ueber den Rand", luecken, []);

// Zitate
const zitate = [["1:1", "Fight Club", "Du bist nicht dein Job"], ["1:2", "", "Ich komm' wieder"], ["1:3", "Alien", "Im Weltall hoert dich niemand"], ["1:4", "Alien", "Der Job ist erledigt"]].map(([key, source, text]) => ({ key, source, text: m.plain(text + " " + source) }));
const suche = (rest, keep = {}) => { const { all, counts, rows } = m.quotes(zitate, { film: null, words: [], kept: false, ...rest }, keep); return [rows.map((row) => row.key), all, [...counts]]; };
pruefe("Zitate: ohne Wahl alle", suche({}), [["1:1", "1:2", "1:3", "1:4"], 4, [["Fight Club", 1], ["", 1], ["Alien", 2]]]);
pruefe("Zitate: ein Film, die Zahlen der anderen bleiben stehen", suche({ film: "Alien" }), [["1:3", "1:4"], 4, [["Fight Club", 1], ["", 1], ["Alien", 2]]]);
pruefe("Zitate: ohne Angabe ist eine eigene Wahl", suche({ film: "" })[0], [["1:2"]][0]);
pruefe("Zitate: Woerter in Text und Film, die Zahlen folgen der Suche", suche({ words: m.words("job alien") }), [["1:4"], 1, [["Alien", 1]]]);
pruefe("Zitate: Ein Apostroph stoert die Suche nicht", [suche({ words: m.words("komm wieder") })[0], suche({ words: m.words("komm’") })[0]], [["1:2"], ["1:2"]]);
pruefe("Zitate: nur Gemerkte", suche({ kept: true, film: "Alien" }, { "1:3": 1, "1:1": 1 })[0], ["1:3"]);

// Huellen und Kassetten: eine offene je Reihe, die folgenden derselben Reihe ruecken zur Seite
const reihen = [1, 1, 1, 1, 2, 2, 2];
pruefe("Faecher: nichts gewaehlt, nichts aufgelegt", m.fan(reihen, -1, -1), ["", "", "", "", "", "", ""]);
pruefe("Faecher: die gewaehlte steht offen, nur ihre Reihe rueckt", m.fan(reihen, 1, -1), ["", "open", "aside", "aside", "", "", ""]);
pruefe("Faecher: die letzte einer Reihe schiebt nichts", m.fan(reihen, 3, -1), ["", "", "", "open", "", "", ""]);
pruefe("Faecher: die aufgelegte steht ohne Maus offen", m.fan(reihen, -1, 5), ["", "", "", "", "", "open", "aside"]);
pruefe("Faecher: gewaehlt und aufgelegt in zwei Reihen", m.fan(reihen, 0, 4), ["open", "aside", "aside", "aside", "open", "aside", "aside"]);
pruefe("Faecher: in derselben Reihe gewinnt die gewaehlte (davor)", m.fan(reihen, 0, 2), ["open", "aside", "aside", "aside", "", "", ""]);
pruefe("Faecher: in derselben Reihe gewinnt die gewaehlte (dahinter)", m.fan(reihen, 3, 1), ["", "", "", "open", "", "", ""]);
pruefe("Faecher: gewaehlt ist die aufgelegte", m.fan(reihen, 5, 5), ["", "", "", "", "", "open", "aside"]);
pruefe("Faecher: verborgene Plaetze bleiben unberuehrt und trennen keine Reihe", m.fan([1, null, 1, null, 2], 0, -1), ["open", "", "aside", "", ""]);
pruefe("Faecher: eine verborgene steht nicht offen", m.fan([1, null, 1], 1, 1), ["", "", ""]);
pruefe("Faecher: Plaetze, die es nicht gibt", [m.fan(reihen, 99, -5), m.fan([], 0, 0)], [["", "", "", "", "", "", ""], []]);
// Je Reihe hoechstens eine offene - sonst reichte der freigehaltene Platz am Ende der Reihe nicht
const zuViele = [];
for (let hot = -1; hot < reihen.length; hot++) {
    for (let current = -1; current < reihen.length; current++) {
        const stand = m.fan(reihen, hot, current);
        for (const reihe of [1, 2]) if (stand.filter((wert, i) => reihen[i] === reihe && wert === "open").length > 1) zuViele.push([hot, current]);
    }
}
pruefe("Faecher: nie zwei offene in einer Reihe", zuViele, []);

// Was jemand merkt, verlaesst den Browser nicht: geladen wird nur, gesendet nichts
const senden = quelle.match(/\b(sendBeacon|XMLHttpRequest|document\.cookie|doc\.cookie|method\s*:)/g) || [];
pruefe("Nichts wird gesendet", senden, []);

if (fehler.length) {
    console.error(fehler.join("\n"));
    process.exit(1);
}
console.log("media-tools: Stand, Programm, Suche, Filter, Reihenfolge, Wand und Zitate in Ordnung");
