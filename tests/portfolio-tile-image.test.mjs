/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : portfolio-tile-image.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer das Bild der Projektseite (gebautes CSS): Die Kacheln dort haben eine feste Hoehe je
 * Vorlage (--tile-h), das Bild ist quadratisch. Der Browser waehlt die Datei nach der Breite des
 * Elements (sizes="auto") - das Element ist deshalb so breit wie das Quadrat, das die Kachel zeigt:
 * mindestens so breit wie die Bildflaeche hoch, mittig, die Kachel schneidet den Rest ab. Mit
 * width: 100% und object-fit: cover nahm der Browser in hohen Kacheln eine zu kleine Fassung.
 *   - die Hoehe der Bildflaeche steht an einer Stelle (--tile-img an der Kachel)
 *   - Bildflaeche und Bild (auch ohne Zeiger) nutzen sie, das Bild ist mindestens so breit und mittig
 * Aufruf: node tests/portfolio-tile-image.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync } from "node:fs";

const css = readFileSync(new URL("../assets/dist/theme.css", import.meta.url), "utf8");
const fehler = [];
const pruefe = (bedingung, text) => bedingung || fehler.push(text);

/* Regeln: Selektor -> Deklarationen (alle Vorkommen, auch in @media) */
const regeln = [...css.matchAll(/([^{}]+)\{([^{}]*)\}/g)].map(([, selektor, inhalt]) => ({ selektor: selektor.trim(), inhalt }));
const mit = (text) => regeln.filter((r) => r.inhalt.includes(text));
const projekt = ":is(.portfolio-pane,.portfolio-page)";

const definitionen = mit("--tile-img:");
pruefe(definitionen.length === 1, `--tile-img ist ${definitionen.length}-mal festgelegt statt einmal`);
pruefe(definitionen[0]?.selektor === `${projekt} .portfolio-card`, `--tile-img gehoert an die Kachel der Projektseite, steht an: ${definitionen[0]?.selektor}`);
pruefe(/--tile-img:calc\(var\(--tile-h\) - 2 \* var\(--tile-edge,0px\)\)/.test(definitionen[0]?.inhalt ?? ""), "--tile-img: Kachelhoehe ohne die Kante oben und unten");
pruefe((css.match(/var\(--tile-h\)/g) || []).length === 1, "var(--tile-h) nur in --tile-img - sonst laufen Flaeche und Bild auseinander");

const flaeche = regeln.filter((r) => r.selektor === `${projekt} .portfolio-card__media`);
pruefe(flaeche.some((r) => /(^|;)height:var\(--tile-img\)/.test(r.inhalt)), "Bildflaeche der Projektseite: height: var(--tile-img)");

const bild = regeln.filter((r) => r.selektor === `${projekt} .portfolio-card__media>img`);
const alles = bild.map((r) => r.inhalt).join(";");
pruefe(/(^|;)width:max\(100%, ?var\(--tile-img\)\)/.test(alles), "Bild: width: max(100%, var(--tile-img))");
pruefe(/(^|;)max-width:none/.test(alles), "Bild: max-width: none (sonst begrenzt die Vorgabe fuer Bilder auf 100 %)");
pruefe(/(^|;)margin-inline:calc\(\(100% - max\(100%, ?var\(--tile-img\)\)\) \/ 2\)/.test(alles), "Bild: mittig - margin-inline: calc((100% - max(100%, var(--tile-img))) / 2)");
pruefe(bild.some((r) => /(^|;)height:var\(--tile-img\)/.test(r.inhalt)), "Bild ohne Zeiger (hover: none): height: var(--tile-img)");

if (fehler.length) {
    console.error(`portfolio-tile-image.test: ${fehler.length} Fehler\n- ` + fehler.join("\n- "));
    process.exit(1);
}
console.log("portfolio-tile-image.test: Bildflaeche und Bild der Projektseite in Ordnung");
