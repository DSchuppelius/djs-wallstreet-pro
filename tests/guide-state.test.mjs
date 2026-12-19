/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : guide-state.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer den Stand eines Ratgebers (Block guideState in assets/js/guides.js): Haken, Werte, naechster
 * offener Schritt, "Weitermachen" in der Uebersicht - und dass ein beschaedigter Eintrag im Speicher des
 * Browsers nichts kaputt macht. Dazu: Was jemand eintraegt, bleibt im Browser.
 * Aufruf: node tests/guide-state.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";
import vm from "node:vm";

const quelle = readFileSync(new URL("../assets/js/guides.js", import.meta.url), "utf8").replace(/\r\n/g, "\n");
const block = /const guideState = (\(\(\) => \{[\s\S]*?\n    \}\)\(\));/.exec(quelle);
if (!block) {
    console.error("guide-state: Block guideState in assets/js/guides.js nicht gefunden");
    process.exit(1);
}
const stand = vm.runInNewContext(block[1], {});

const fehler = [];
const pruefe = (name, ist, soll) => JSON.stringify(ist) === JSON.stringify(soll) || fehler.push(name + "\n  erwartet: " + JSON.stringify(soll) + "\n  erhalten: " + JSON.stringify(ist));

const schritte = [{ key: "aa", name: "Sichern" }, { key: "bb", name: "Umziehen" }, { key: "cc", name: "Testen" }];
const leer = stand.empty();

// Speicher: unbrauchbare Eintraege werden leer, brauchbare Teile bleiben
for (const [name, roh] of [["nichts", null], ["kein JSON", "{d:1"], ["Zahl", "5"], ["Liste", "[1]"], ["null", "null"], ["falsche Arten", '{"d":"aa","v":[1],"a":3,"m":"12","x":{"i":"1"},"s":"x"}']]) {
    pruefe("Speicher: " + name, stand.parse(roh), leer);
}
pruefe("Speicher: was passt, bleibt", stand.parse('{"d":["aa",1,"aa"],"v":{"p":"8080","q":5,"r":""},"a":"bb","m":"100","x":{"i":1,"t":"Umziehen","z":9},"s":7,"fremd":1}'),
    { d: ["aa"], v: { p: "8080" }, a: "bb", m: "100", x: { i: 1, t: "Umziehen" }, s: 7 });

// Haken
const eins = stand.tick(leer, "bb", true);
pruefe("Haken: gesetzt, der alte Stand bleibt unberuehrt", [eins.d, leer.d, stand.has(eins, "bb"), stand.has(eins, "aa")], [["bb"], [], true, false]);
pruefe("Haken: zweimal gesetzt zaehlt einmal", stand.tick(eins, "bb", true).d, ["bb"]);
pruefe("Haken: entfernt", stand.isEmpty(stand.tick(eins, "bb", false)), true);
pruefe("Zahl: ein Haken eines geloeschten Schritts zaehlt nicht", stand.count(stand.tick(eins, "weg", true), schritte), 1);
pruefe("Naechster offener Schritt", [stand.nextOpen(eins, schritte), stand.nextOpen(stand.tick(eins, "aa", true), schritte)], [0, 2]);

// Werte
const wert = stand.note(leer, "p", "8080");
pruefe("Werte: gemerkt, leer geloescht", [wert.v, stand.isEmpty(wert), stand.isEmpty(stand.note(wert, "p", ""))], [{ p: "8080" }, false, true]);

// Uebersicht: Punkte und naechster Schritt
const gestempelt = stand.stamp(stand.tick(eins, "aa", true), schritte, 1000);
pruefe("Uebersicht: ein Zeichen je Schritt, dazu der naechste", [gestempelt.m, gestempelt.x, gestempelt.s], ["110", { i: 2, t: "Testen" }, 1000]);
const fertig = stand.stamp(stand.tick(gestempelt, "cc", true), schritte, 3000);
pruefe("Uebersicht: fertig, kein naechster", [fertig.m, fertig.x], ["111", null]);
pruefe("Speicher: hin und zurueck", stand.parse(JSON.stringify(gestempelt)), gestempelt);
pruefe("Weitermachen: angefangen, zuletzt benutzt zuerst",
    stand.started([
        { item: "alt", state: gestempelt }, { item: "fertig", state: fertig }, { item: "neu", state: { ...gestempelt, s: 2000 } },
        { item: "nur Werte", state: stand.stamp(wert, schritte, 4000) }, { item: "nie", state: leer },
    ]).map(({ item }) => item),
    ["neu", "alt"]);

// Was jemand eintraegt, verlaesst den Browser nicht
const anfragen = quelle.match(/\b(?:fetch|XMLHttpRequest|sendBeacon|WebSocket|EventSource)\b/g) || [];
pruefe("Datenschutz: keine Anfrage an einen Server", anfragen, []);

if (fehler.length) {
    console.error("guide-state: " + fehler.length + " Fehler\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("guide-state: in Ordnung");
