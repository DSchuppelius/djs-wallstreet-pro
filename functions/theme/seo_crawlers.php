<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : seo_crawlers.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Crawler von SEO-Werkzeugen aussperren (seo-crawlers.json). Customizer > Globale Optionen: "Keep
 * crawlers of SEO tools out" (Vorgabe: an). Sie lesen die ganze Website fuer Datenbanken, mit denen auch
 * Mitbewerber arbeiten; auf Suchmaschinen hat das keinen Einfluss. Wer selbst mit einem dieser Werkzeuge
 * arbeitet, schaltet es ab oder nimmt den Namen mit dem Filter heraus.
 *
 * Eine Ansage in der robots.txt, keine Sperre: Die Betreiber halten sich nach eigener Angabe daran.
 *
 * Filter: djs_seo_crawlers_refused (bool), djs_seo_crawlers (Namen). Tests: tests/ai-training.test.php.
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-robots-txt.php";

/** Sind Crawler von SEO-Werkzeugen ausgesperrt? Customizer "seo_crawlers_refused", Filter djs_seo_crawlers_refused. */
function djs_seo_crawlers_refused(): bool {
    $on = (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("seo_crawlers_refused");
    return (bool) apply_filters("djs_seo_crawlers_refused", $on);
}

// Zuletzt wie der Vorbehalt gegen KI-Training (ai_training.php), dahinter
add_filter("robots_txt", static function ($robots) {
    if (!djs_seo_crawlers_refused()) {
        return $robots;
    }
    $names = DJS_Robots_Txt::names(wp_json_file_decode(__DIR__ . "/seo-crawlers.json", ["associative" => true]));
    $names = DJS_Robots_Txt::names(["crawlers" => (array) apply_filters("djs_seo_crawlers", $names)]);
    return DJS_Robots_Txt::refuse((string) $robots, "Crawlers of SEO tools", $names);
}, PHP_INT_MAX);
