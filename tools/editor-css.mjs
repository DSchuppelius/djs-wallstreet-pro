/*
 * Nachlauf fuer assets/dist/editor.css (npm run build:editor):
 * Der Beitragsinhalt heisst auf der Website .entry-content, im Block-Editor .is-root-container.
 * Jede Regel des Themes fuer den Inhalt gilt so auch im Editor - auch in :is(), :where(),
 * :not() und :has(). Alles andere bleibt, wie Tailwind es gebaut hat.
 *
 * Aufruf: node tools/editor-css.mjs [datei]   (Standard: assets/dist/editor.css)
 * Test:   tests/editor-css.test.mjs
 */
import { readFileSync, writeFileSync } from "node:fs";
import { pathToFileURL } from "node:url";
import { transform } from "lightningcss";

export const AUF_DER_WEBSITE = "entry-content";
export const IM_EDITOR = "is-root-container";

/**
 * Haengt jede Regel fuer .entry-content auf .is-root-container um und gibt das CSS minifiziert
 * zurueck. Bricht ab, wenn danach noch .entry-content vorkommt (z. B. in einer Selektorform, die
 * lightningcss anders ablegt) - lieber kein Build als ein Editor, der stillschweigend abweicht.
 */
export function editorCss(code, filename = "editor.css") {
    let ersetzt = 0;
    const umhaengen = (selector) =>
        selector.map((teil) => {
            if (teil.type === "class" && teil.name === AUF_DER_WEBSITE) {
                ersetzt++;
                return { ...teil, name: IM_EDITOR };
            }
            // Selektorlisten in Pseudoklassen (:is, :where, :not, :has ...) besucht lightningcss
            // nicht eigens - sie werden hier durchlaufen.
            if (Array.isArray(teil.selectors)) {
                return { ...teil, selectors: teil.selectors.map(umhaengen) };
            }
            return teil;
        });

    const css = transform({
        filename,
        code: Buffer.from(code),
        minify: true,
        visitor: { Selector: umhaengen },
    }).code.toString();

    if (ersetzt === 0 || new RegExp("\\." + AUF_DER_WEBSITE + "(?![\\w-])").test(css)) {
        throw new Error(`.${AUF_DER_WEBSITE} nicht vollstaendig umgehaengt (${ersetzt} ersetzt)`);
    }
    return css;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    const datei = process.argv[2] || "assets/dist/editor.css";
    try {
        writeFileSync(datei, editorCss(readFileSync(datei), datei));
    } catch (fehler) {
        console.error("editor-css: " + fehler.message);
        process.exit(1);
    }
}
