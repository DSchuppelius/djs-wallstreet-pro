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
 * aus der Toolbox (in einem Netzwerk die aller Seiten). Enter sucht wie bisher in Beitraegen und
 * Seiten. Die Liste fuellt theme.js (initSearchSuggest) aus /wp-json/djs/v1/tools; ohne Tools oder
 * ohne das Post-Types-Plugin steht hier nichts.
 */
defined("ABSPATH") || exit;

$suggest_url = function_exists("djs_tool_suggest_url") ? djs_tool_suggest_url() : "";
if ($suggest_url === "") {
    return;
}
$list_id = wp_unique_id("search-suggest-"); ?>
<div class="search-suggest" data-search-suggest="<?php echo esc_url($suggest_url); ?>" hidden>
    <p class="search-suggest__title" id="<?php echo esc_attr($list_id); ?>-title"><?php esc_html_e("Tools and tables", "djs-wallstreet-pro"); ?></p>
    <ul class="search-suggest__list" id="<?php echo esc_attr($list_id); ?>" role="listbox" aria-labelledby="<?php echo esc_attr($list_id); ?>-title"></ul>
    <p class="search-suggest__hint"><?php esc_html_e("Enter searches posts and pages.", "djs-wallstreet-pro"); ?></p>
</div>
