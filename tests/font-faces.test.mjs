/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : font-faces.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer die Stylesheets der Schriften (assets/css/fonts/site_font-faces*.css, local-families.css):
 * Jede genannte Schriftdatei liegt im Theme. Fuer die nach Zeichenbereichen geteilten Schriften
 * (tools/font-ranges.json) gilt ausserdem: Die Bereiche ueberschneiden sich nicht, zu jeder
 * Schrift und jedem Bereich gibt es die Datei, das Stylesheet nennt zu ihr genau diesen Bereich,
 * keine Regel zeigt mehr auf die ungeteilte WOFF2-Datei, und je Familie und Staerke steht der
 * erste Bereich ("latin") vorn - diese Datei laedt das Theme vorab.
 * Seitenschriften aus tools/site-fonts.py (functions/font/site-fonts.json, Eintraege mit "build"):
 * Regeln fuer "SiteFont" in jeder Staerke, je Regel WOFF2 und dieselbe TTF; die Bereiche
 * ueberschneiden sich nicht und nennen nur Zeichen, die die Schrift hat (gelesen aus der cmap der
 * TTF); geschnittene Schriften verlieren kein Zeichen und beginnen mit genau ihren latin-Zeichen,
 * jede Schrift mit dem Teil, der "A" enthaelt. Alte Familiennamen und local-families.css nennen
 * dieselben Teile, beide Ersatzschriften sind da, im Ordner liegt nichts Ungenutztes. Aufruf:
 * node tests/font-faces.test.mjs (laeuft auch in npm run check).
 */
import { existsSync, readFileSync, readdirSync } from "node:fs";
import { basename, dirname } from "node:path";

const wurzel = new URL("../", import.meta.url);
const lies = (pfad) => readFileSync(new URL(pfad, wurzel), "utf8");
const gibtEs = (pfad) => existsSync(new URL(pfad, wurzel));
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);
const ordner = "assets/css/fonts/";

/* @font-face-Regeln eines Stylesheets: Familie, Staerke, Dateien, Zeichenbereich */
const regeln = (datei) =>
    [...lies(datei).replace(/\/\*[\s\S]*?\*\//g, "").matchAll(/@font-face\s*{([^}]*)}/g)].map(([, inhalt]) => {
        const wert = (name) => (inhalt.match(new RegExp("(?:^|;)\\s*" + name + "\\s*:\\s*([^;]+)")) || [])[1]?.trim() ?? "";
        return {
            familie: wert("font-family").replace(/["']/g, ""),
            staerke: wert("font-weight") || "400",
            stil: wert("font-style") || "normal",
            dateien: [...wert("src").matchAll(/url\(\s*["']?([^"')]+)["']?\s*\)/g)].map((m) => m[1]),
            bereich: wert("unicode-range").replace(/\s+/g, " "),
        };
    });

// 1. Jede Schriftdatei, die ein Stylesheet nennt, liegt im Theme
// local-families.css: die Schriften unter ihrem Google-Namen (Customizer, Plugins wie der Slider) -
// eine geteilte Schrift muss dort dieselben Dateien nennen, sonst laedt sie zweimal
const stylesheets = readdirSync(new URL(ordner, wurzel)).filter((d) => /^(site_font-faces.*|local-families)\.css$/.test(d));
pruefe(stylesheets.length > 0, "Keine Stylesheets site_font-faces*.css gefunden");
for (const datei of stylesheets) {
    for (const regel of regeln(ordner + datei)) {
        for (const pfad of regel.dateien) {
            pruefe(/^(https?:)?\/\//.test(pfad) || gibtEs(ordner + pfad.replace(/[?#].*$/, "")), datei + ": Schriftdatei fehlt: " + pfad);
        }
    }
}

// 2. Zeichenbereiche ueberschneiden sich nicht
const plan = JSON.parse(lies("tools/font-ranges.json"));
const grenzen = (bereich) =>
    bereich.split(",").map((teil) => {
        const [von, bis] = teil.trim().replace(/^U\+/i, "").split("-");
        return [parseInt(von, 16), parseInt(bis ?? von, 16)];
    });
const namen = Object.keys(plan.ranges);
for (let i = 0; i < namen.length; i++) {
    for (let j = i + 1; j < namen.length; j++) {
        const trifft = grenzen(plan.ranges[namen[i]]).some(([a, b]) => grenzen(plan.ranges[namen[j]]).some(([c, d]) => a <= d && c <= b));
        pruefe(!trifft, "Zeichenbereiche " + namen[i] + " und " + namen[j] + " ueberschneiden sich");
    }
}

// 3. Geteilte Schriften: Datei je Bereich vorhanden, Stylesheet nennt genau diesen Bereich
const alle = stylesheets.flatMap((datei) => regeln(ordner + datei).map((regel) => ({ ...regel, datei })));
for (const schrift of plan.fonts) {
    pruefe(gibtEs(schrift), "tools/font-ranges.json: Schrift fehlt: " + schrift);
    const stamm = basename(schrift).replace(/\.ttf$/, "");
    const unterordner = basename(dirname(schrift)) + "/";
    for (const [name, bereich] of Object.entries(plan.ranges)) {
        const teil = unterordner + stamm + "-" + name + ".woff2";
        pruefe(gibtEs(ordner + teil), "Datei fehlt (tools/font-ranges.py ausfuehren): " + ordner + teil);
        const treffer = alle.filter((regel) => regel.dateien.includes(teil));
        pruefe(treffer.length > 0, "Kein Stylesheet nennt " + teil);
        for (const regel of treffer) {
            pruefe(regel.bereich === bereich, regel.datei + ": " + teil + " braucht unicode-range: " + bereich + " (steht: " + (regel.bereich || "nichts") + ")");
        }
    }
    const ganz = alle.filter((regel) => regel.dateien.includes(unterordner + stamm + ".woff2"));
    pruefe(ganz.length === 0, "Ungeteilte Datei " + stamm + ".woff2 steht noch in: " + [...new Set(ganz.map((r) => r.datei))].join(", "));
}

// 4. Je Familie, Staerke und Stil steht der erste Bereich vorn und jeder Bereich genau einmal
const geteilteTeile = new Set(
    plan.fonts.flatMap((schrift) => namen.map((name) => basename(dirname(schrift)) + "/" + basename(schrift).replace(/\.ttf$/, "") + "-" + name + ".woff2")),
);
const gruppen = new Map();
for (const regel of alle.filter((r) => r.bereich !== "" && r.dateien.some((d) => geteilteTeile.has(d)))) {
    const schluessel = [regel.datei, regel.familie, regel.staerke, regel.stil].join(" | ");
    gruppen.set(schluessel, [...(gruppen.get(schluessel) ?? []), regel.bereich]);
}
pruefe(gruppen.size > 0, "Keine Regel mit unicode-range gefunden");
for (const [schluessel, bereiche] of gruppen) {
    pruefe(bereiche[0] === plan.ranges[namen[0]], schluessel + ": Bereich " + namen[0] + " muss vorn stehen (wird vorab geladen)");
    pruefe(bereiche.length === namen.length && namen.every((name) => bereiche.includes(plan.ranges[name])), schluessel + ": jeder Bereich genau einmal (" + namen.join(", ") + ")");
}

// 5. Seitenschriften aus tools/site-fonts.py
/* Codepunkte eines unicode-range */
const punkte = (bereich) => {
    const menge = new Set();
    for (const [von, bis] of grenzen(bereich)) for (let c = von; c <= bis; c++) menge.add(c);
    return menge;
};
const hex = (c) => "U+" + c.toString(16).toUpperCase().padStart(4, "0");
/* Zeichen einer TTF: alle Codepunkte mit Glyphe aus der cmap (Format 12 oder 4, Unicode) */
const zeichenDerTtf = (pfad) => {
    const b = readFileSync(new URL(pfad, wurzel));
    const u16 = (o) => b.readUInt16BE(o);
    const u32 = (o) => b.readUInt32BE(o);
    let cmap = -1;
    for (let i = 0; i < u16(4); i++) if (b.toString("latin1", 12 + 16 * i, 16 + 16 * i) === "cmap") cmap = u32(20 + 16 * i);
    const zeichen = new Set();
    if (cmap < 0) return zeichen;
    const tabellen = [];
    for (let i = 0; i < u16(cmap + 2); i++) tabellen.push([u16(cmap + 4 + 8 * i), u16(cmap + 6 + 8 * i), cmap + u32(cmap + 8 + 8 * i)]);
    const wahl = [[3, 10], [0, 6], [0, 4], [3, 1], [0, 3]].map(([p, k]) => tabellen.find((t) => t[0] === p && t[1] === k)).find(Boolean);
    if (!wahl) return zeichen;
    const o = wahl[2];
    if (u16(o) === 12) {
        for (let g = 0; g < u32(o + 12); g++) {
            const [von, bis, glyphe] = [u32(o + 16 + 12 * g), u32(o + 20 + 12 * g), u32(o + 24 + 12 * g)];
            for (let c = von; c <= bis; c++) if (glyphe + c - von !== 0) zeichen.add(c);
        }
    } else if (u16(o) === 4) {
        const n = u16(o + 6) / 2;
        const [ende, anfang] = [o + 14, o + 16 + 2 * n];
        const [delta, versatz] = [anfang + 2 * n, anfang + 4 * n];
        for (let s = 0; s < n; s++) {
            for (let c = u16(anfang + 2 * s); c <= u16(ende + 2 * s) && c !== 0xffff; c++) {
                const r = u16(versatz + 2 * s);
                const roh = r === 0 ? c : u16(versatz + 2 * s + r + 2 * (c - u16(anfang + 2 * s)));
                if ((r !== 0 && roh === 0) || ((roh + u16(delta + 2 * s)) & 0xffff) === 0) continue;
                zeichen.add(c);
            }
        }
    }
    return zeichen;
};
const gleicheTeile = (a = [], b = []) => a.length > 0 && a.length === b.length && a.every((r, i) => r.dateien.join("|") === b[i].dateien.join("|") && r.bereich === b[i].bereich);
const liste = JSON.parse(lies("functions/font/site-fonts.json"));
const latein = punkte(plan.ranges[namen[0]]);
const familien = regeln(ordner + "local-families.css");
const gebaut = Object.entries(liste.fonts).filter(([, schrift]) => schrift.build);
pruefe(gebaut.length > 0, "site-fonts.json: keine Schrift mit build");
for (const [kuerzel, schrift] of gebaut) {
    const vorn = kuerzel + ": ";
    const blatt = ordner + schrift.stylesheet;
    if (!gibtEs(blatt)) {
        pruefe(false, vorn + "Stylesheet fehlt (tools/site-fonts.py ausfuehren): " + blatt);
        continue;
    }
    const css = lies(blatt);
    const eigene = regeln(blatt);
    const genutzt = new Set(["OFL.txt"]);
    const teileJe = {};
    pruefe(gibtEs(ordner + kuerzel + "/OFL.txt"), vorn + "Lizenz fehlt: " + kuerzel + "/OFL.txt");
    for (const staerke of Object.keys(liste.weights)) {
        const teile = eigene.filter((r) => r.familie === "SiteFont" && r.staerke === staerke && r.stil === "normal");
        teileJe[staerke] = teile;
        const ttf = teile[0]?.dateien[1] ?? "";
        const vollstaendig = teile.length > 0 && ttf.endsWith(".ttf") && teile.every((r) => r.dateien.length === 2 && r.dateien[0].endsWith(".woff2") && r.dateien[1] === ttf);
        pruefe(vollstaendig, vorn + "SiteFont " + staerke + ": jede Regel nennt eine WOFF2 und dieselbe TTF");
        if (!vollstaendig || !gibtEs(ordner + ttf)) continue;
        const inTtf = zeichenDerTtf(ordner + ttf);
        pruefe(inTtf.size > 0, vorn + ttf + ": keine Zeichen gelesen");
        genutzt.add(basename(ttf));
        const zusammen = new Set();
        for (const regel of teile) {
            genutzt.add(basename(regel.dateien[0]));
            const bereich = punkte(regel.bereich);
            const doppelt = [...bereich].filter((c) => zusammen.has(c));
            const fremd = [...bereich].filter((c) => !inTtf.has(c));
            pruefe(bereich.size > 0, vorn + regel.dateien[0] + ": ohne unicode-range");
            pruefe(doppelt.length === 0, vorn + regel.dateien[0] + ": Bereich ueberschneidet sich mit einem anderen Teil (" + doppelt.slice(0, 3).map(hex).join(", ") + ")");
            pruefe(fremd.length === 0, vorn + regel.dateien[0] + ": " + fremd.length + " Zeichen im Bereich hat die Schrift nicht (" + fremd.slice(0, 3).map(hex).join(", ") + ")");
            bereich.forEach((c) => zusammen.add(c));
        }
        pruefe(punkte(teile[0].bereich).has(0x41), vorn + "SiteFont " + staerke + ': der Teil mit "A" muss vorn stehen (wird vorab geladen)');
        if (!schrift.build.prebuilt) {
            const verloren = [...inTtf].filter((c) => !zusammen.has(c));
            pruefe(verloren.length === 0, vorn + "SiteFont " + staerke + ": " + verloren.length + " Zeichen der Schrift in keinem Bereich (" + verloren.slice(0, 3).map(hex).join(", ") + ")");
            const erster = [...punkte(teile[0].bereich)];
            const sollte = [...inTtf].filter((c) => latein.has(c));
            pruefe(erster.length === sollte.length && erster.every((c) => latein.has(c)), vorn + "SiteFont " + staerke + ": erster Teil = Zeichen der Schrift im Bereich latin");
        }
    }
    for (const [familie, staerke] of [["SiteFontLight", "300"], ["SiteFontMedium", "500"], ["SiteFontSemi", "600"], ["SiteFontBold", "700"]]) {
        const alias = eigene.filter((r) => r.familie === familie);
        pruefe(gleicheTeile(alias, teileJe[staerke]) && alias.every((r) => r.staerke === "400"), vorn + familie + ": dieselben Teile wie Staerke " + staerke + ", unter font-weight 400");
    }
    for (const familie of ["SiteFont Fallback", "SiteFont Fallback Roboto"]) {
        const block = css.match(new RegExp('@font-face\\s*{[^}]*font-family:\\s*"' + familie + '";[^}]*}'))?.[0] ?? "";
        const groesse = parseFloat(block.match(/size-adjust:\s*([\d.]+)%/)?.[1] ?? "0");
        pruefe(groesse >= 80 && groesse <= 125 && /ascent-override:\s*[\d.]+%/.test(block), vorn + familie + ": fehlt oder size-adjust ausserhalb 80-125 % (" + groesse + ")");
    }
    for (const staerke of ["400", "700"]) {
        const eigenerName = familien.filter((r) => r.familie === schrift.name && r.staerke === staerke);
        pruefe(gleicheTeile(eigenerName, teileJe[staerke]), vorn + 'local-families.css: "' + schrift.name + '" ' + staerke + " mit denselben Teilen wie das Stylesheet");
    }
    for (const datei of gibtEs(ordner + kuerzel + "/") ? readdirSync(new URL(ordner + kuerzel + "/", wurzel)) : []) {
        pruefe(genutzt.has(datei), vorn + "Datei wird nicht genutzt: " + kuerzel + "/" + datei);
    }
}

if (fehler.length) {
    console.error("font-faces.test: " + fehler.length + " Fehler\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("font-faces.test: " + alle.length + " Regeln in " + stylesheets.length + " Stylesheets, " + plan.fonts.length + " geteilte Schriften, " + gebaut.length + " Seitenschriften aus tools/site-fonts.py in Ordnung");
