<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : crawler_trap.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Falle fuer Programme, die die robots.txt missachten. Customizer > Globale Optionen: "Trap for
 * programs that ignore robots.txt" (Vorgabe: an).
 *
 *   1. Die robots.txt verbietet /djs-index/ in jeder Gruppe.
 *   2. Zwei Tage spaeter (Crawler duerfen die robots.txt zwischenspeichern) steht im Fuss jeder Seite
 *      ein unsichtbarer Link dorthin, mit einer eigenen Adresse je Seite - auch in Seiten aus dem
 *      Zwischenspeicher.
 *   3. Wer ihm folgt, bekommt 403 und steht im Zugriffsprotokoll des Servers.
 *   4. Dort liest fail2ban mit und sperrt nach mehreren Treffern (server/README.md). Das Theme
 *      speichert keine Adressen und sperrt niemanden: Seiten aus dem Zwischenspeicher erreichen es
 *      gar nicht.
 *
 * Kommt die robots.txt nicht von WordPress (echte Datei im Hauptverzeichnis, Website in einem
 * Unterordner), gibt es keinen Link: Niemand soll in eine Falle gehen, die ihm nicht genannt wurde.
 *
 * Filter: djs_crawler_trap_enabled (bool). Action: djs_crawler_trap_hit.
 * Tests: tests/crawler-trap.test.php.
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-robots-txt.php";
require_once __DIR__ . "/class-crawler-trap.php";

/** Option: seit wann und bis wann zuletzt die robots.txt die Falle verboten hat */
const DJS_CRAWLER_TRAP_SEEN = "djs_crawler_trap_seen";

/** Ist die Falle an? Customizer "crawler_trap_enabled", Filter djs_crawler_trap_enabled. */
function djs_crawler_trap_enabled(): bool {
    $on = (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("crawler_trap_enabled");
    return (bool) apply_filters("djs_crawler_trap_enabled", $on);
}

// Vor dem Abschnitt gegen KI-Training, nach den Gruppen der Plugins (WP-Optimize haengt seine mit 99 an)
add_filter("robots_txt", static function ($robots) {
    $on = djs_crawler_trap_enabled();
    // Nur ein echter Abruf zaehlt, nicht die Vorschau eines Plugins
    if (is_robots()) {
        if (!$on) {
            delete_option(DJS_CRAWLER_TRAP_SEEN);
        } elseif (($seen = DJS_Crawler_Trap::seen(get_option(DJS_CRAWLER_TRAP_SEEN), time())) !== null) {
            update_option(DJS_CRAWLER_TRAP_SEEN, $seen, true);
        }
    }
    return $on ? DJS_Crawler_Trap::robots((string) $robots) : $robots;
}, PHP_INT_MAX - 1);

add_action("wp_footer", static function (): void {
    if (djs_host_root() === "" || !djs_crawler_trap_enabled() || !DJS_Crawler_Trap::announced(get_option(DJS_CRAWLER_TRAP_SEEN), time())) {
        return;
    }
    $path = (string) wp_parse_url((string) wp_unslash($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH);
    echo DJS_Crawler_Trap::link(wp_hash("djs-crawler-trap" . $path)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fester Aufbau, der Schluessel nur aus a-z und 0-9
}, 99);

add_action("parse_request", static function (): void {
    $trap = DJS_Crawler_Trap::route(
        (string) wp_parse_url((string) wp_unslash($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH),
        (string) wp_parse_url((string) get_option("home"), PHP_URL_PATH)
    );
    if (!$trap || !djs_crawler_trap_enabled()) {
        return;
    }
    defined("DONOTCACHEPAGE") || define("DONOTCACHEPAGE", true);
    do_action("djs_crawler_trap_hit");
    header("X-Robots-Tag: noindex, nofollow");
    wp_die(
        "<h1>" . esc_html__("This address is not meant for visitors", "djs-wallstreet-pro") . "</h1><p>"
            . esc_html__("Only a hidden link leads here. People do not see it, and robots.txt tells programs to stay away. Programs that come here again and again are blocked for a while. Opening the address once has no consequences.", "djs-wallstreet-pro") . "</p>",
        esc_html__("This address is not meant for visitors", "djs-wallstreet-pro"),
        ["response" => 403, "link_url" => esc_url(home_url("/")), "link_text" => esc_html__("Back to homepage", "djs-wallstreet-pro")]
    );
}, 0);
