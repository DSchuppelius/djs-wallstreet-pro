<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : hit.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Eintrag der Mediathek als Zeile zwischen Beitraegen (Suche). $args: entry (Eintrag aus djs_media_all), sonst wie
 * template-parts/catalog/hit.php.
 */
defined("ABSPATH") || exit;

$args  = (array) ($args ?? []);
$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
djs_catalog_stylesheet("media");
$gone = $entry["state"] === "gone";
$kind = djs_media_kind_of($entry);
get_template_part("template-parts/catalog/hit", null, [
    "url"   => $entry["url"],
    "title" => $entry["title"],
    "icon"  => $gone ? "videocam_off" : ($kind !== "shows" ? djs_media_kind_names()[$kind]["icon"] : djs_media_pages()->icon($entry)),
    "text"  => esc_html((string) $entry["text"]),
    "meta"  => implode(" · ", array_filter([djs_media_topic_name($entry), djs_media_source($entry), djs_media_length($entry), $gone ? __("No longer available", "djs-wallstreet-pro") : djs_media_until($entry), djs_tool_link_host((string) $entry["url"])])),
] + $args);
