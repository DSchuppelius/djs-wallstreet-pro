/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : preview.js
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Customizer, Vorschau: zeigt die Seite im Schema, das die Bedienseite schickt (controls.js).
 * Beim Laden hat das fruehe Skript im <head> (frame.php) die Wahl schon gesetzt.
 */
(function (api) {
    "use strict";

    api.bind("preview-ready", () => {
        api.preview.bind("djs-preview-scheme", (scheme) => {
            if (scheme === "light" || scheme === "dark") {
                document.documentElement.setAttribute("data-theme", "wallstreet-" + scheme);
            }
        });
    });
})(wp.customize);
