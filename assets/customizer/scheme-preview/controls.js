/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : controls.js
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Customizer, Bedienseite: Vorschau in Hell oder Dunkel (Theme Style > "Vorschau im Farbschema").
 * Die Wahl gilt nur fuer die Vorschau in diesem Fenster. Aendert sich eine Einstellung eines
 * Schemas (Logo, Hintergrundbild, Hintergrundfarbe, Schleier), zeigt die Vorschau dieses Schema.
 * Die Vorschau liest die Wahl beim Laden aus dem sessionStorage (frame.php); laeuft sie unter einer
 * anderen Adresse als der Customizer, bekommt sie die Wahl nach jedem Neuladen als Nachricht.
 */
(function (api) {
    "use strict";

    const KEY = "djs-preview-scheme";
    const SCHEMES = ["dark", "light"];
    // Einstellungen je Schema: <name>_dark und <name>_light (functions/customizer/scheme-options.php)
    const SETTINGS = ["custom_logo", "page_fader_logo", "background_image", "background_color", "background_veil"];

    const read = () => {
        try {
            return sessionStorage.getItem(KEY) || "auto";
        } catch (e) {
            return "auto";
        }
    };
    let current = read();

    api.bind("ready", () => {
        const buttons = document.querySelectorAll("[data-djs-preview-scheme]");
        const mark = () => {
            buttons.forEach((button) => {
                const on = button.dataset.djsPreviewScheme === current;
                button.setAttribute("aria-pressed", String(on));
                // so zeichnet WordPress gedrueckte Knoepfe einer .button-group
                button.classList.toggle("active", on);
            });
        };
        const show = (scheme) => {
            const before = current;
            current = scheme;
            try {
                if (scheme === "auto") sessionStorage.removeItem(KEY);
                else sessionStorage.setItem(KEY, scheme);
            } catch (e) {
                // ohne sessionStorage bleibt die Nachricht nach jedem Neuladen
            }
            mark();
            if (scheme !== "auto") api.previewer.send(KEY, scheme);
            else if (before !== "auto") api.previewer.refresh();
        };

        buttons.forEach((button) => button.addEventListener("click", () => show(button.dataset.djsPreviewScheme)));
        SETTINGS.forEach((name) => {
            SCHEMES.forEach((scheme) => {
                api(name + "_" + scheme, (setting) => setting.bind(() => current !== scheme && show(scheme)));
            });
        });
        // Nach jedem Neuladen der Vorschau (auch unter anderer Adresse ohne gemeinsamen sessionStorage)
        api.previewer.bind("ready", () => current !== "auto" && api.previewer.send(KEY, current));
        mark();
    });
})(wp.customize);
