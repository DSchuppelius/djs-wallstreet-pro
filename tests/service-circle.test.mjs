/*
 * Created on   : Fri Dec 25 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : service-circle.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer runde Bilder mit weissem Rand und den Kreis der Service-Karten (Stil 1), Issue #289.
 * Aufruf: node tests/service-circle.test.mjs (laeuft auch in npm run check).
 *   - Der Kreis ragt ueber die Kachelkante und liegt ueber Kantenlicht (outline) und Lichtfleck
 *     (.light-spot): eigene Ebene mit hoeherem z-index, nur innerhalb der Karte (isolation).
 *   - Runde Bilder bekommen ihren weissen Rand aus der gemeinsamen Regel (--ring). Ein weisser border
 *     endet am selben Kreis wie das Bild, dazwischen scheint der Grund als feine Linie durch.
 *   - Keine andere Regel setzt an diesen Bildern border oder den Hintergrund zurueck.
 */
import { readdirSync } from "node:fs";
import { cssRegeln, teileVon } from "./css-regeln.mjs";

let fehler = 0;
const pruefe = (name, ok, detail = "") => {
    if (!ok) {
        console.error("FEHLER: " + name + (detail ? "\n  " + detail : ""));
        fehler++;
    }
};

const regeln = readdirSync(new URL("../src/css", import.meta.url))
    .filter((d) => d.endsWith(".css") && d !== "print.css")
    .flatMap(cssRegeln);
const regel = (kopf) => regeln.find((r) => r.kopf === kopf)?.werte ?? new Map();

// --- Der Kreis liegt ueber Kante und Lichtfleck -----------------------------------------------------
const KARTE = ".service-card--v1:is(.has-image, .has-icon)";
const kreis = regel(`${KARTE} .service-card__visual`);
const fleck = Number(regel(".light-rim .light-spot").get("z-index"));
pruefe("Lichtfleck hat eine Ebene", fleck > 0, String(fleck));
pruefe("Kreis mit Bild oder Symbol liegt ueber dem Lichtfleck", kreis.get("position") === "relative" && Number(kreis.get("z-index")) > fleck, `${kreis.get("position")}, z-index ${kreis.get("z-index")}, Lichtfleck ${fleck}`);
pruefe("Kreis ragt ueber die Kachelkante", /^calc\(-/.test(kreis.get("margin") ?? ""), kreis.get("margin"));
pruefe("Die Ebene gilt nur innerhalb der Karte", regel(KARTE).get("isolation") === "isolate");
for (const r of regeln.filter((r) => /service-card--v1.*service-card__visual$/.test(r.kopf) && r.werte !== kreis)) {
    pruefe("Keine andere Regel aendert die Ebene des Kreises", !r.werte.has("z-index") && !r.werte.has("position"), r.kopf);
}

// --- Der weisse Rand runder Bilder ------------------------------------------------------------------
const ringe = regeln.filter((r) => /var\(--ring/.test(r.werte.get("background-image") ?? ""));
pruefe("Eine gemeinsame Regel zeichnet den Rand", ringe.length === 1, ringe.map((r) => r.kopf).join(" | "));
const ring = ringe[0] ?? { kopf: "", werte: new Map() };
pruefe("Der border haelt nur den Platz frei", ring.werte.get("border") === "var(--ring, 2px) solid transparent", ring.werte.get("border"));
const rand = ring.werte.get("background-image") ?? "";
const innen = [...rand.matchAll(/calc\(100% - var\(--ring, 2px\) - ([\d.]+)px\)/g)].map((t) => Number(t[1]));
pruefe("Das Weiss laeuft unter dem Bild weiter (mindestens 0.75px)", innen.length === 2 && innen[1] >= 0.75 && innen[0] > innen[1], rand);
pruefe("Der Verlauf beginnt an der Aussenkante", ring.werte.get("background-origin") === "border-box");
pruefe("Der Bildhintergrund bleibt innerhalb des Rands", /, none$/.test(rand) && ring.werte.get("background-clip") === "border-box, padding-box", ring.werte.get("background-clip"));
for (const teil of [".service-card--v1.has-image", ".service-card--v2", ".service-card--v3", ".service-card--v6", ".team-card--3"]) {
    pruefe(`Der Rand gilt fuer ${teil}`, ring.kopf.includes(teil), ring.kopf);
}

// Ein weisser border an einem runden Bild (oder einem Kreis, der es abschneidet) braechte die Linie zurueck
const bild = (sel) => /(?:img|__img|__avatar)\)?$/.test(sel);
for (const r of regeln) {
    const weiss = [...r.werte].some(([name, wert]) => /^border(-color)?$/.test(name) && /(?:#fff(?:fff)?|white|rgb\(255 255 255\))$/.test(wert));
    if (weiss && r.werte.get("border-radius") === "50%") {
        pruefe("Runde Bilder ohne weissen border (stattdessen --ring)", r.werte.get("overflow") !== "hidden" && !teileVon(r.kopf).some(bild), `${r.datei}: ${r.kopf}`);
    }
}
// An den Bildern der Service-Karten setzen nur die eckigen Stile 4 und 5 border oder background
const zuruecksetzend = ["border", "border-color", "border-width", "background", "background-image", "background-clip", "background-origin"];
const kreise = /\.service-card__img|\.service-card__visual img|\.service-card--v1\.has-image \.service-card__visual$|\.team-card--3 \.team-card__media$/;
for (const r of regeln.filter((r) => r !== ring && kreise.test(r.kopf) && zuruecksetzend.some((n) => r.werte.has(n)))) {
    pruefe("Nur Stil 4 und 5 mit eigenem Rand oder Hintergrund", /^\.service-card\.service-card--v[45] /.test(r.kopf), `${r.datei}: ${r.kopf}`);
}

if (fehler) {
    console.error(`service-circle.test.mjs: ${fehler} Fehler`);
    process.exit(1);
}
console.log("service-circle.test.mjs: ok");
