<?php
/*
 * Created on   : Sun Nov 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : search-suggest.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Vorschlaege unter dem Suchfeld im Header: beim Tippen erscheinen passende Rechner und Tabellen
 * aus der Toolbox, Eintraege aus "Fehler & Loesungen" und Ratgeber (in einem Netzwerk die aller Seiten).
 * Enter sucht wie bisher in Beitraegen und Seiten. Die Liste fuellt theme.js (initSearchSuggest) aus
 * /wp-json/djs/v1/tools und den Listen der Inhaltstypen mit Verzeichnis (DJS_Catalog_Pages); ohne
 * Eintraege oder ohne das Post-Types-Plugin steht hier nichts.
 */
defined("ABSPATH") || exit;

// Adresse der Liste => woher die Vorschlaege kommen
$lists = [];
$tools_url = function_exists("djs_tool_suggest_url") ? djs_tool_suggest_url() : "";
if ($tools_url !== "") {
    $lists[$tools_url] = djs_tool_overview_title(DJS_TOOL_KIND_TOOL);
}
foreach (djs_catalogs() as $catalog) {
    $catalog_url = $catalog->suggest_url();
    if ($catalog_url !== "") {
        $lists[$catalog_url] = $catalog->title();
    }
}
if (!$lists) {
    return;
}
$suggest_title = array_keys($lists) === [$tools_url] ? __("Tools and tables", "djs-wallstreet-pro") : implode(" · ", $lists);
$list_id = wp_unique_id("search-suggest-"); ?>
<div class="search-suggest" data-search-suggest="<?php echo implode(" ", array_map("esc_url", array_keys($lists))); // Adressen ohne Leerzeichen ?>" hidden>
    <p class="search-suggest__title" id="<?php echo esc_attr($list_id); ?>-title"><?php echo esc_html($suggest_title); ?></p>
    <ul class="search-suggest__list" id="<?php echo esc_attr($list_id); ?>" role="listbox" aria-labelledby="<?php echo esc_attr($list_id); ?>-title"></ul>
    <p class="search-suggest__hint"><?php esc_html_e("Enter searches posts and pages.", "djs-wallstreet-pro"); ?></p>
</div>
