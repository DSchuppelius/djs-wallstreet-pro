/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : solution-search.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Suche in "Fehler und Loesungen" (Block solutionSearch in assets/js/solutions.js): Wer
 * eine Meldung oder einen Fehlercode einfuegt, bekommt den passenden Eintrag zuerst - und keinen, wenn
 * nichts passt. Dazu: Nachschlage-Tool zu einem Code, Daten des Suchfelds bleiben im Browser.
 * Aufruf: node tests/solution-search.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";
import vm from "node:vm";

const quelle = readFileSync(new URL("../assets/js/solutions.js", import.meta.url), "utf8").replace(/\r\n/g, "\n");
const block = /const solutionSearch = (\(\(\) => \{[\s\S]*?\n    \}\)\(\));/.exec(quelle);
if (!block) {
    console.error("solution-search: Block solutionSearch in assets/js/solutions.js nicht gefunden");
    process.exit(1);
}
const { prepare, find, lookup } = vm.runInNewContext(block[1], {});

const fehler = [];
const pruefe = (name, ist, soll) => JSON.stringify(ist) === JSON.stringify(soll) || fehler.push(name + "\n  erwartet: " + JSON.stringify(soll) + "\n  erhalten: " + JSON.stringify(ist));

// Schluessel wie djs_solution_search_items() (functions/theme/solutions.php)
const eintraege = [
    { t: "DFS-Replikation: Ereignis 4012 beheben", c: ["Ereignis 4012"], m: "Die Replikation eines Ordners wurde beendet, weil der Server laenger von seinen Partnern getrennt war", w: "DFSR Windows Server", f: "Den Wert MaxOfflineTimeInDays anheben." },
    { t: "Drucker: Der Vorgang konnte nicht abgeschlossen werden", c: ["0x00000709"], m: "Der Druckername ist ungültig. Überprüfen Sie den Namen.", w: "Windows Spooler", f: "RpcUseNamedPipeProtocol auf 1 setzen." },
    { t: "Windows: Ereignis 10016 (DistributedCOM)", c: ["Ereignis 10016"], m: "Einem Konto wird keine Berechtigung zum lokalen Start einer COM-Serveranwendung gewährt", w: "Windows DCOM" },
    { t: "Firefox: Zertifikat nicht vertrauenswürdig", c: ["SEC_ERROR_UNKNOWN_ISSUER", "MOZILLA_PKIX_ERROR_MITM_DETECTED"], m: "Mögliches Sicherheitsrisiko erkannt", w: "Browser" },
    { t: "Windows 10: Apps starten nicht mehr", m: "Apps schließen sich sofort wieder", w: "Windows", d: "Seit dem Update bleibt der Bildschirm nach dem Start der Kacheln leer." },
    { t: "Postfix: Mail abgewiesen", c: ["550 5.7.1"], m: "Relaying denied", w: "Linux" },
].map(prepare);
const titel = (text) => find(eintraege, text).map((treffer) => treffer.item.t.split(":")[0] + (treffer.code ? "*" : ""));
const erster = (text) => titel(text)[0] ?? "";

// Fehlercodes: ganz, in einem Protokoll, in anderer Schreibweise, beim Tippen
for (const [text, soll] of [
    ["0x00000709", "Drucker*"],
    ["0x709", "Drucker*"],
    ["Fehler: 0X00000709.", "Drucker*"],
    ["Ereignis 4012", "DFS-Replikation*"],
    ["Protokollname: DFS Replication\nQuelle: DFSR\nEreignis-ID: 4012\nEbene: Fehler\nComputer: SRV01.firma.local", "DFS-Replikation*"],
    ["10016", "Windows*"],
    ["100", "Windows"],
    ["sec_error_unknown_issuer", "Firefox*"],
    ["Fehlercode: MOZILLA_PKIX_ERROR_MITM_DETECTED", "Firefox*"],
    ["550 5.7.1 <a@b.example>: Relay access denied", "Postfix*"],
]) {
    pruefe("Code: " + text.split("\n")[0], erster(text), soll);
}
// Ein Code im Text schlaegt viele passende Woerter
pruefe("Code vor Woertern", erster("Windows Apps starten nicht mehr, im Protokoll steht 4012"), "DFS-Replikation*");
// Ziffernfolgen sind keine Teiltreffer ganzer Codes
pruefe("7090 ist nicht 709", titel("0x7090").includes("Drucker*"), false);
pruefe("24012 ist nicht 4012", titel("Ereignis 24012").includes("DFS-Replikation*"), false);

// Meldungen: im Wortlaut, als Bruchstueck, mit Beiwerk
for (const [text, soll] of [
    ["Der Druckername ist ungültig. Überprüfen Sie den Namen.", "Drucker"],
    ["druckername ungültig", "Drucker"],
    ["Mögliches Sicherheitsrisiko erkannt. Firefox hat ein Problem erkannt und die Seite nicht aufgerufen.", "Firefox"],
    ["apps schliessen sich sofort", "Windows 10"],
    ["RpcUseNamedPipeProtocol", "Drucker"],
    ["bildschirm kacheln leer", "Windows 10"],
]) {
    pruefe("Meldung: " + text, erster(text), soll);
}
// Langes Protokoll: Genug Woerter der Meldung stehen darin, auch wenn der Rest nicht passt
const protokoll = "2026-12-19 10:00 srv dfsr info xyz ".repeat(3) + "Replikation Ordners beendet Server laenger Partnern getrennt DFS beheben " + Array.from({ length: 60 }, (_, i) => "zeile" + i).join(" ");
pruefe("Langes Protokoll", erster(protokoll), "DFS-Replikation");

// Kein Treffer ist besser als ein falscher
for (const text of ["", "  ", "der die das nicht", "Kaffeemaschine entkalken", "...", "0x80070005", "Das Programm wurde wegen eines Problems in einer fremden Komponente beendet und neu geladen"]) {
    pruefe("Kein Treffer: " + JSON.stringify(text), titel(text), []);
}
// Gleich gute Treffer behalten die Reihenfolge der Liste
pruefe("Reihenfolge bei Gleichstand", find([{ t: "Alpha Absturz" }, { t: "Beta Absturz" }].map(prepare), "absturz").map((treffer) => treffer.index), [0, 1]);
pruefe("Eintrag ohne jede Angabe", find([{}].map(prepare), "absturz"), []);

// Nachschlage-Tools: Muster kommen vom Plugin, ein ungueltiges stoert die anderen nicht
const tools = [{ p: "(", t: "kaputt" }, { p: "\\b0x[0-9a-f]{8}\\b", t: "Windows-Fehlercodes" }];
pruefe("Nachschlagen: Code im Text", lookup(tools, "Fehler 0x80070005 beim Start"), { code: "0x80070005", lookup: tools[1] });
pruefe("Nachschlagen: nichts", [lookup(tools, "kein Code"), lookup(undefined, "0x80070005")], [null, null]);

// Was jemand einfuegt, bleibt im Browser: Das Modul fragt nirgends an und merkt sich nichts
const code = quelle.replace(/\/\*[\s\S]*?\*\/|^\s*\/\/.*$/gm, "");
for (const weg of ["fetch(", "XMLHttpRequest", "sendBeacon", "WebSocket", "localStorage", "sessionStorage", "document.cookie", "history.", "innerHTML", "insertAdjacentHTML"]) {
    pruefe("solutions.js ohne " + weg, code.includes(weg), false);
}

if (fehler.length) {
    console.error(fehler.map((f) => "FEHLER: " + f).join("\n"));
    process.exit(1);
}
console.log("solution-search: Codes, Meldungen und Nachschlage-Tools in Ordnung");
