<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : load_on_ready.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Skripte von Plugins, die mit window.load starten, obwohl sie nur die Seite brauchen: load kommt
 * erst, wenn alle Bilder, Schriften und der Slider da sind - mobil Sekunden nach dem Inhalt. Das
 * Theme startet sie schon mit DOMContentLoaded: assets/js/load-on-ready.js steht als Inline-Skript
 * unmittelbar davor, ein Einzeiler dahinter stellt das gewohnte addEventListener wieder her.
 * Ein Eingriff um fremden Code herum, deshalb eng gefasst: Umgelenkt wird nur der load-Hoerer, den
 * das Skript beim Ausfuehren selbst anmeldet. Startet ein Update des Plugins anders, bleibt er
 * wirkungslos.
 *   GDPR Framework (Cookie-Hinweis): Er kam als Letztes ins Bild und war fuer Lighthouse das
 *   groesste Element (LCP 10,2 s mobil auf daniel-schuppelius.de, Dezember 2026). Seine
 *   Bibliothek laeuft per defer vor DOMContentLoaded (theme_defer_plugin_scripts in scripts.php).
 *   Dazu erscheint er ohne Einblenden (assets/js/cookie-notice-instant.js): unsichtbar
 *   angelegt, zaehlte er fuer Chrome erst Sekunden spaeter als sichtbar. Dasselbe Skript gibt
 *   ihm echte Knoepfe mit Namen in der Sprache der Seite (djs_ready_script_data).
 * Liste anpassen: Filter djs_ready_script_handles (leeres Array schaltet es ab).
 */
defined("ABSPATH") || exit;

const DJS_LOAD_ON_READY_END = "window.djsLoadOnReadyEnd&&window.djsLoadOnReadyEnd();";

// Weitere eigene Inline-Skripte je Plugin-Skript, ebenfalls davor (nach load-on-ready.js)
const DJS_LOAD_ON_READY_EXTRAS = [
    "gdpr-framework-cookieconsent-js" => ["cookie-notice-instant"],
];

/**
 * Texte fuer ein Inline-Skript, das welche braucht - als Zuweisung davor (Uebersetzungen aus PHP).
 */
function djs_ready_script_data(string $name): string {
    $data = [
        // Name des Schliessen-Kreuzes und des Hinweises selbst (die Bibliothek: englisch)
        "cookie-notice-instant" => ["djsCookieNotice", ["close" => __("Close", "djs-wallstreet-pro"), "label" => __("Cookie notice", "djs-wallstreet-pro")]],
    ][$name] ?? null;
    return $data ? "window." . $data[0] . "=" . wp_json_encode($data[1], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ";" : "";
}

function theme_scripts_on_ready(): void {
    static $done = [];
    $code = djs_inline_script("load-on-ready");
    if ($code === "") {
        return;
    }
    $handles = (array) apply_filters("djs_ready_script_handles", [
        "gdpr-framework-cookieconsent-js", // GDPR Framework: baut den Cookie-Hinweis bei window.load
    ]);
    foreach ($handles as $handle) {
        if (!is_string($handle) || isset($done[$handle]) || !wp_script_is($handle, "registered")) {
            continue;
        }
        $done[$handle] = true;
        $before        = $code;
        foreach (DJS_LOAD_ON_READY_EXTRAS[$handle] ?? [] as $extra) {
            $extra_code = djs_inline_script($extra);
            if ($extra_code !== "") {
                $before .= "\n" . djs_ready_script_data($extra) . $extra_code;
            }
        }
        wp_add_inline_script($handle, $before, "before");
        wp_add_inline_script($handle, DJS_LOAD_ON_READY_END, "after");
    }
}
// spaet: nach den Plugins, die ihre Skripte auf diesem Hook anmelden (GDPR Framework: Prioritaet 10)
add_action("wp_enqueue_scripts", "theme_scripts_on_ready", 100);
