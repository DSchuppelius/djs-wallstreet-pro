<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : hit.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Ratgeber als Zeile: Titel, Kurztext, Strecke mit einem Punkt je Schritt, Umfang und Stand. Steht unter
 * einem Ratgeber ("Mehr zu ...") und zwischen Beitraegen in der Suche.
 * $args: entry (Eintrag aus djs_guides_catalog), sonst wie template-parts/catalog/hit.php.
 */
defined("ABSPATH") || exit;

$args  = (array) ($args ?? []);
$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
djs_catalog_stylesheet("guides");
djs_use_script("guides");
get_template_part("template-parts/catalog/hit", null, [
    "url"   => $entry["url"],
    "title" => $entry["title"],
    "icon"  => djs_guide_pages()->icon($entry),
    "text"  => esc_html((string) $entry["text"]),
    "extra" => djs_guide_dots((int) $entry["steps"]),
    "meta"  => implode(" · ", array_filter([djs_guides_area_name($entry), djs_guide_meta_line($entry)])),
    "data"  => ["data-guide-card" => djs_guide_key((int) $entry["blog_id"], (int) $entry["id"])],
] + $args);
