<?php
/*
 * Created on   : Sun Nov 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : page.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Seitentemplates "Tools: list / tiles / tabs" (template-specials/tools-*.php): die Uebersicht
 * auf einer normalen Seite. Der Seiteninhalt steht als Einleitung darueber. Welche Art (Rechner
 * oder Tabellen) und ob nur ein Bereich gezeigt wird, legt der Kasten "Toolbox on this page" an
 * der Seite fest (functions/theme/tools.php). $args: style (list, tiles, tabs).
 */
defined("ABSPATH") || exit;

if (!djs_tools_available()) {
    get_template_part("template-specials/not_loaded", "plugin");
    return;
}

get_template_parts(["template-parts/index/index", "banner"], true);

djs_layout_start(["sidebar" => "none", "class" => "page-full-width tool-overview tool-overview--page"]);

while (have_posts()) {
    the_post();
    $page_id = get_the_ID();
    $kind    = get_post_meta($page_id, "_djs_tools_kind", true) === DJS_TOOL_KIND_DATA ? DJS_TOOL_KIND_DATA : DJS_TOOL_KIND_TOOL;
    $area    = (string) get_post_meta($page_id, "_djs_tools_area", true);
    $tab     = sanitize_title(djs_request_text("tab"));

    if (trim(get_the_content()) !== "") {
        get_template_part("template-parts/content/content", "complete");
    }

    // Ein fest gewaehlter Bereich zeigt nur dessen Tools (ohne "Alle zeigen"); sonst gilt ?tab=
    get_template_part("template-parts/tool/overview", null, [
        "kind"  => $kind,
        "style" => (string) ($args["style"] ?? "list"),
        "focus" => $area !== "" ? $area : $tab,
        "base"  => (string) get_permalink($page_id),
        "only"  => $area !== "",
    ]);
}

djs_layout_end();
get_footer();
