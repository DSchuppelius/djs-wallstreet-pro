<?php
/*
 * Created on   : Sun Nov 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht der Toolbox bzw. Databox (Archiv des Inhaltstyps, Bereichsseiten). Die Darstellung
 * (Liste, Kacheln, Reiter) kommt aus Toolbox > Einstellungen; gebaut wird sie in overview.php.
 * Mit ?tab=<bereich> oder auf einer Bereichsseite steht nur dieser Bereich da.
 */
defined("ABSPATH") || exit;

get_template_parts(["template-parts/index/index", "banner"], true);

$kind = djs_tool_view_kind();

djs_layout_start(["sidebar" => "none", "class" => "page-full-width tool-overview"]);

get_template_part("template-parts/tool/overview", null, [
    "kind"  => $kind,
    "focus" => djs_tool_requested_tab(),
    "base"  => djs_tool_archive_url($kind),
    "intro" => (string) djs_pt()->get($kind === DJS_TOOL_KIND_DATA ? "tool_data_intro" : "tool_archive_intro"),
    "other" => true,
]);

djs_layout_end();
get_footer();
