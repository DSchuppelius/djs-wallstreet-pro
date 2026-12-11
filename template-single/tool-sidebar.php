<?php
/* Template Name: Tool: with sidebar
 * Template Post Type: wallstreet_tool
 * Created on   : Sun Nov 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tool-sidebar.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Layout "sidebar" fuer ein einzelnes Tool, unabhaengig vom Standard der Seite
 * (siehe template-parts/tool/single.php).
 */
defined("ABSPATH") || exit;

if (!function_exists("djs_tools_available") || !djs_tools_available()) {
    get_template_part("template-specials/not_loaded", "plugin");
    return;
}
get_header();
get_template_part("template-parts/tool/single", null, ["layout" => "sidebar"]);
get_footer();
