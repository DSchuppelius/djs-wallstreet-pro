<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : share_description.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") or die("Hm, Are you ok?");

/*
 * Beschreibung eines Beitrags in geteilten Links und strukturierten Daten.
 *
 * Die Plugins "OG" und "Schema & Structured Data" nehmen ohne Textauszug den Anfang des gespeicherten Inhalts. Beginnt er
 * mit einem eingebetteten Video, ist das dessen nackte Adresse; besteht er nur aus einem Kurzbefehl, bleibt der Titel ein
 * zweites Mal. In beiden Faellen gilt die Meta-Beschreibung des Themes (djs_meta_description): Sie kommt aus dem
 * aufbereiteten Inhalt, bei Mediathek, Toolbox und Loesungen aus deren Kurztext. Ein guter Text bleibt, wie er ist.
 */

/** $given: was ein Plugin als Beschreibung des gerade gezeigten Beitrags gebildet hat. */
function djs_share_post_description(string $given): string {
    static $own = [];

    $post = is_singular() && !is_front_page() ? get_queried_object() : null;
    if (!$post instanceof WP_Post || has_excerpt($post) || post_password_required($post)) {
        return $given;
    }
    $plain = static fn(string $text): string => trim((string) preg_replace('/\s+/u', " ", html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, "UTF-8")));
    $text  = $plain($given);
    if ($text !== "" && $text !== $plain(get_the_title($post)) && !preg_match('~https?://~i', $text)) {
        return $given;
    }
    // Die Sprache gehoert dazu: Der Beitrag ist derselbe, sein Text nicht
    $key = $post->ID . " " . get_locale();
    $own[$key] ??= trim((string) preg_replace('~\s*https?://\S+~i', "", djs_meta_description()));
    return $own[$key] !== "" ? $own[$key] : $given;
}

// Plugin "OG": sein Ergebnis fuer Facebook, X und schema.org-Angaben - nach dem Bild (share_image.php) und der Fassung in
// einer weiteren Sprache (Multilingual), beide 20
add_filter("og_array", static function ($og) {
    foreach (is_array($og) ? ["og", "twitter", "schema"] : [] as $part) {
        if (is_string($og[$part]["description"] ?? null)) {
            $og[$part]["description"] = djs_share_post_description($og[$part]["description"]);
        }
    }
    return $og;
}, 30);

// Jetpack, wenn "OG" nicht aktiv ist
add_filter("jetpack_open_graph_tags", static function ($tags) {
    if (is_array($tags) && is_string($tags["og:description"] ?? null)) {
        $tags["og:description"] = djs_share_post_description($tags["og:description"]);
    }
    return $tags;
}, 20);

// "Schema & Structured Data for WP": description der Seite und ihres Videos; in einer Liste gilt der Text jedes Beitrags
add_filter("saswp_the_excerpt", static function ($excerpt) {
    return is_string($excerpt) && is_singular() && get_the_ID() === get_queried_object_id() ? djs_share_post_description($excerpt) : $excerpt;
}, 30);
