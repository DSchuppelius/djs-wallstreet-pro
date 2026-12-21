<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : ai_training.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * KI-Training ablehnen, Suche und KI-Suche erlauben. Customizer > Globale Optionen: "Refuse the
 * training of AI models" (Vorgabe: an). Was wo steht und warum, erklaert class-ai-training.php.
 *
 * Alles entsteht je Website des Netzwerks beim Abruf, ohne Dateien und ohne Rewrite-Regeln:
 *   - robots.txt ueber den Filter von WordPress. Liegt im Hauptverzeichnis eine echte robots.txt,
 *     liefert der Server diese aus; der Customizer weist darauf hin
 *   - /.well-known/tdmrep.json und /tdm-policy.json, nur an der Wurzel des Hosts
 *   - Kopfzeilen und <meta> auf jeder Seite; ein Hinweis in /llms.txt (agent_discovery.php)
 *
 * Das ist eine Ansage, keine Sperre: Wer sie missachtet, laeuft in die Falle (crawler_trap.php).
 *
 * Filter: djs_ai_training_refused (bool), djs_ai_training_crawlers (Namen der Crawler).
 * Tests: tests/ai-training.test.php.
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-robots-txt.php";
require_once __DIR__ . "/class-ai-training.php";

/** Wird KI-Training abgelehnt? Customizer "ai_training_refused", Filter djs_ai_training_refused. */
function djs_ai_training_refused(): bool {
    $on = (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("ai_training_refused");
    return (bool) apply_filters("djs_ai_training_refused", $on);
}

/**
 * Crawler, die Trainingsdaten sammeln (ai-training-crawlers.json).
 *
 * @return list<string>
 */
function djs_ai_training_crawlers(): array {
    $names = DJS_AI_Training::crawlers(wp_json_file_decode(__DIR__ . "/ai-training-crawlers.json", ["associative" => true]));
    return DJS_AI_Training::crawlers(["crawlers" => (array) apply_filters("djs_ai_training_crawlers", $names)]);
}

/**
 * Adresse der Website an der Wurzel ihres Hosts, mit Schraegstrich - "", wenn sie in einem Unterordner
 * liegt. Bewusst die gespeicherte Adresse: home_url() zeigt auf uebersetzten Seiten nach /en/.
 */
function djs_host_root(): string {
    $home = set_url_scheme((string) get_option("home"));
    return trim((string) wp_parse_url($home, PHP_URL_PATH), "/") === "" ? trailingslashit($home) : "";
}

/** Adresse der Bedingungen, "" bei einer Website in einem Unterordner */
function djs_ai_training_policy_url(): string {
    $root = djs_host_root();
    return $root === "" ? "" : untrailingslashit($root) . DJS_AI_Training::POLICY_PATH;
}

// Ganz zuletzt, damit auch die Gruppen der Plugins schon da sind (WP-Optimize haengt seine mit 99 an)
add_filter("robots_txt", static function ($robots) {
    return djs_ai_training_refused() ? DJS_AI_Training::robots((string) $robots, djs_ai_training_crawlers()) : $robots;
}, PHP_INT_MAX);

add_action("send_headers", static function (): void {
    if (headers_sent() || !djs_ai_training_refused()) {
        return;
    }
    header("tdm-reservation: 1");
    $policy = djs_ai_training_policy_url();
    if ($policy !== "") {
        header("tdm-policy: " . esc_url_raw($policy));
    }
});

add_action("wp_head", static function (): void {
    if (djs_ai_training_refused()) {
        echo DJS_AI_Training::meta(djs_ai_training_policy_url()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- die Klasse maskiert die Adresse
    }
}, 1);

add_action("parse_request", static function (): void {
    $route = DJS_AI_Training::route(
        (string) wp_parse_url((string) wp_unslash($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH),
        (string) wp_parse_url((string) get_option("home"), PHP_URL_PATH)
    );
    if ($route === "" || !djs_ai_training_refused()) {
        return;
    }
    $data = $route === "rules"
        ? DJS_AI_Training::rules(djs_ai_training_policy_url())
        : DJS_AI_Training::policy(
            djs_ai_training_policy_url(),
            djs_host_root(),
            wp_specialchars_decode((string) get_option("blogname"), ENT_QUOTES),
            djs_security_txt_contact_page()
        );
    status_header(200);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: public, max-age=86400");
    header("X-Robots-Tag: noindex");
    header("Access-Control-Allow-Origin: *");
    if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "HEAD") {
        echo wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
    }
    exit;
}, 0);
