/*
 * Stehende Tabellenkoepfe (assets/js/table-head.js, src/css/plugins.css): node tests/table-head.test.mjs
 *   - Sticky ist die erste Kopfzeile - im thead, ohne thead eine erste Zeile nur aus th -, nicht in den
 *     Formular-Tabellen der alten Rechner (input, output). Skript und CSS waehlen dieselben Zellen.
 *   - Der Kopf steht unter der Kopfleiste (--sticky-offset), in einem rollenden Kasten oben in ihm
 *     (--table-head-top); ueber festen ersten Spalten (z-index 2), das Eckfeld darueber (3).
 *   - Regeln mit :has stehen allein: Ein Browser ohne :has verwirft sonst auch den Rest der Regel.
 *   - Flache Kaesten schneiden ab ohne zu rollen (clip), fensterhohe rollen; der Beitrag selbst ist kein
 *     Scroll-Container mehr (.entry: clip statt hidden), sonst hielte er jeden Kopf fest.
 *   - Im Druck steht nichts: kein sticky, kein Schatten, kein Kasten mit Hoehe.
 *   - Das Skript wird geladen, wo Tabellen sind: Inhalt mit Tabelle, Rechner der Toolbox; der Build kennt es.
 */
import { readFileSync } from "node:fs";

const lies = (pfad) => readFileSync(new URL("../" + pfad, import.meta.url), "utf8").replace(/\r\n/g, "\n");
const ohneKommentare = (css) => css.replace(/\/\*[\s\S]*?\*\//g, "");
const eng = (text) => text.replace(/\s+/g, " ").trim();
let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

// Regeln samt Zusammenhang (@layer/@media) aus dem CSS
function regelnAus(text, kontext = []) {
    const regeln = [];
    let i = 0;
    while (i < text.length) {
        const auf = text.indexOf("{", i);
        if (auf < 0) break;
        const kopf = eng(text.slice(i, auf).split(/[;}]/).pop());
        let tiefe = 1;
        let j = auf + 1;
        while (j < text.length && tiefe > 0) {
            if (text[j] === "{") tiefe++;
            if (text[j] === "}") tiefe--;
            j++;
        }
        const rumpf = text.slice(auf + 1, j - 1);
        if (kopf.startsWith("@") && rumpf.includes("{")) {
            regeln.push(...regelnAus(rumpf, [...kontext, kopf]));
        } else {
            const werte = new Map();
            for (const teil of rumpf.split(";")) {
                const d = teil.indexOf(":");
                if (d > 0) werte.set(teil.slice(0, d).trim(), eng(teil.slice(d + 1)));
            }
            regeln.push({ kontext: kontext.join(" | "), kopf, werte });
        }
        i = j;
    }
    return regeln;
}

const plugins = regelnAus(ohneKommentare(lies("src/css/plugins.css")));
const regel = (kopf) => plugins.find((r) => r.kopf === kopf && r.kontext === "");
const js = lies("assets/js/table-head.js");

// --- Auswahl: dieselben Zellen in Skript und CSS --------------------------------------------------
const MIT_KOPF = "> thead > tr:first-child > th";
const OHNE_KOPF = "> tbody:first-of-type > tr:first-child:not(:has(> td)) > th";
const stickyMit = regel(`.entry-content table:not(.input, .output) ${MIT_KOPF}`);
const stickyOhne = regel(`.entry-content table:not(.input, .output, :has(> thead)) ${OHNE_KOPF}`);
for (const [name, r] of [["mit thead", stickyMit], ["erste Zeile aus th", stickyOhne]]) {
    pruefe(`Kopf ${name}: sticky`, r?.werte.get("position") === "sticky");
    pruefe(`Kopf ${name}: unter der Kopfleiste, im Kasten oben`, r?.werte.get("top") === "var(--table-head-top, var(--sticky-offset, 0px))");
    pruefe(`Kopf ${name}: ueber festen Spalten`, r?.werte.get("z-index") === "2");
    pruefe(`Kopf ${name}: Eckfeld darueber`, regel(r?.kopf + ":first-child")?.werte.get("z-index") === "3");
}
pruefe("Skript waehlt dieselbe Kopfzeile (thead)", js.includes(`":scope ${MIT_KOPF}"`));
pruefe("Skript waehlt dieselbe Kopfzeile (ohne thead, nur wenn :has geht)", js.includes(`HAS ? table.querySelector(":scope ${OHNE_KOPF}")`) && js.includes('CSS?.supports?.("selector(:has(a))")'));
pruefe("Skript laesst die Formular-Tabellen aus", js.includes('table.matches(".input, .output")'));

// --- :has nie mit anderen Selektoren in einer Regel ------------------------------------------------
// Selektorliste an den Kommas der obersten Ebene teilen (nicht in :not(...) oder :has(...))
const teileVon = (kopf) => {
    const teile = [];
    let tiefe = 0;
    let start = 0;
    [...kopf].forEach((z, i) => {
        if (z === "(") tiefe++;
        else if (z === ")") tiefe--;
        else if (z === "," && tiefe === 0) {
            teile.push(kopf.slice(start, i));
            start = i + 1;
        }
    });
    return [...teile, kopf.slice(start)];
};
pruefe("Selektorliste richtig geteilt", teileVon("a:not(.b, :has(c)), d").length === 2);
for (const r of plugins) {
    const teile = teileVon(r.kopf);
    if (teile.length > 1 && teile.some((t) => t.includes(":has(")) && teile.some((t) => !t.includes(":has("))) {
        pruefe("Regel mit :has steht allein: " + r.kopf, false);
    }
}

// --- Zustaende aus dem Skript ----------------------------------------------------------------------
for (const name of ["table-flat", "table-box", "data-head-stuck", "--table-head-top"]) {
    pruefe(`Skript und CSS: ${name}`, js.includes(name) && plugins.some((r) => r.kopf.includes(name) || [...r.werte.values()].some((v) => v.includes(name))));
}
pruefe("Flacher Kasten schneidet ab, rollt nicht", regel(".entry-content .table-flat")?.werte.get("overflow") === "clip");
const kasten = regel(".entry-content .table-box");
pruefe("Hoher Kasten rollt, so hoch wie der sichtbare Platz", kasten?.werte.get("overflow") === "auto" && /100vh - var\(--sticky-offset/.test(kasten?.werte.get("max-height") ?? ""));
pruefe("Stehender Kopf der Rechner bekommt eine Flaeche", /rgb\(/.test(regel(`.entry-content .djs-pt[data-head-stuck] ${MIT_KOPF}`)?.werte.get("background") ?? ""));
pruefe("Stehend wandert die Linie unter dem thead mit", (regel(`.entry-content table[data-head-stuck] ${MIT_KOPF}`)?.werte.get("box-shadow") ?? "").includes("inset 0 -3px 0"));
pruefe("Stehend erkannt: Zelle tiefer als ihre Zeile", js.includes("state.cell.getBoundingClientRect().top > row.getBoundingClientRect().top"));

// --- Der Beitrag ist kein Scroll-Container ----------------------------------------------------------
const bauteile = regelnAus(ohneKommentare(lies("src/css/components.css")));
const eintrag = bauteile.find((r) => r.kopf === ".entry");
pruefe(".entry schneidet ab, ohne zu rollen", eintrag?.werte.get("overflow") === "clip", eintrag ? eintrag.werte.get("overflow") : "Regel fehlt");

// --- Druck ------------------------------------------------------------------------------------------
const druck = regelnAus(ohneKommentare(lies("src/css/print.css")));
const druckKopf = druck.find((r) => r.kopf === ".entry-content table th");
pruefe("Druck: Kopf steht nicht", druckKopf?.werte.get("position") === "static !important" && druckKopf?.werte.get("box-shadow") === "none !important");
pruefe("Druck: Kaesten ohne Hoehe", druck.some((r) => r.kopf.includes(".table-box") && r.kopf.includes(".table-flat") && r.werte.get("max-height") === "none !important"));

// --- Laden ------------------------------------------------------------------------------------------
pruefe("Inhalt mit Tabelle laedt das Skript", /stripos\(\$content, "<table"\) !== false\) \{\s*djs_use_script\("table-head"\);/.test(lies("functions/content/content.php")));
pruefe("Rechner laden das Skript", lies("template-parts/tool/single.php").includes('djs_use_script("table-head");'));
pruefe("Build erzeugt table-head.min.js", lies("package.json").includes("assets/js/table-head.js -c -m -o assets/dist/table-head.min.js"));

if (fehler) {
    console.error(`table-head.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log("table-head.test.mjs: ok");
