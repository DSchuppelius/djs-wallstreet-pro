<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : index-tools.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Toolbox auf der Startseite: eine Auswahl aus dem Katalog, Tools mit Haekchen "im Menue zeigen"
 * zuerst. Customizer: tool_home_title, tool_home_description, tool_home_count.
 * Ohne Tools gibt der Abschnitt nichts aus.
 */

if (!djs_tools_available()) {
    return;
}
$pt    = djs_pt();
$tools = djs_tools_catalog();
if (!$tools) {
    return;
}

// usort ist stabil: innerhalb beider Gruppen bleibt die Reihenfolge des Katalogs erhalten.
usort($tools, static fn(array $a, array $b): int => (int) !empty($b["in_menu"]) <=> (int) !empty($a["in_menu"]));
$tools = array_slice($tools, 0, (int) $pt->get("tool_home_count") ?: 8); ?>

<section class="section tools-section site-wrap">
    <?php djs_section_heading($pt->get("tool_home_title"), $pt->get("tool_home_description")); ?>

    <div class="card-grid card-grid--4 tool-grid">
        <?php foreach ($tools as $i => $tool) {
            get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $i]);
        } ?>
    </div>

    <?php the_show_all(djs_tool_archive_url(), __("Show all tools", "djs-wallstreet-pro"), false, "project"); ?>
</section>
