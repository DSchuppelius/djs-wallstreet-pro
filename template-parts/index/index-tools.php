<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : index-tools.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Toolbox auf der Startseite. Toolbox > Einstellungen: tool_home_title, tool_home_description,
 * tool_home_count und die Darstellung tool_home_style:
 *   tiles     eine Auswahl aus dem Katalog als Kacheln, Tools mit Haekchen "im Menue zeigen" zuerst
 *   carousel  dieselbe Auswahl als Karussell (vier nebeneinander, ohne automatischen Wechsel)
 *   areas     je Bereich eine Karte mit seinen ersten Tools - tool_home_count zaehlt dann Bereiche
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

$style = djs_tool_style("home");
$count = (int) $pt->get("tool_home_count") ?: 8;
$areas = [];
if ($style === "areas") {
    $areas = array_slice(djs_tools_by_area(djs_tools_of_kind($tools, DJS_TOOL_KIND_TOOL)), 0, $count, true);
    $style = $areas ? "areas" : "tiles";
}
// usort ist stabil: innerhalb beider Gruppen bleibt die Reihenfolge des Katalogs erhalten.
usort($tools, static fn(array $a, array $b): int => (int) !empty($b["in_menu"]) <=> (int) !empty($a["in_menu"]));
$tools = array_slice($tools, 0, $count);
// Ein Karussell lohnt erst, wenn nicht ohnehin alles nebeneinander passt
if ($style === "carousel" && count($tools) <= 4) {
    $style = "tiles";
}
if ($style === "carousel") {
    djs_use_script("carousel");
} ?>

<section class="section tools-section tools-section--<?php echo esc_attr($style); ?> site-wrap">
    <?php djs_section_heading($pt->get("tool_home_title"), $pt->get("tool_home_description")); ?>

    <?php if ($style === "areas") { ?>
        <div class="card-grid card-grid--<?php echo count($areas) % 3 === 0 || count($areas) > 4 ? 3 : min(4, max(2, count($areas))); ?> tool-area-grid">
            <?php $i = 0;
            foreach ($areas as $area) {
                get_template_part("template-parts/tool/area-card", null, ["area" => $area, "index" => $i++]);
            } ?>
        </div>
    <?php } elseif ($style === "carousel") { ?>
        <div class="carousel carousel--tools" data-carousel data-effect="slide" data-per-view="4" data-autoplay="0"
            aria-roledescription="carousel" aria-label="<?php echo esc_attr((string) $pt->get("tool_home_title") ?: __("Toolbox", "djs-wallstreet-pro")); ?>">
            <div class="carousel__viewport">
                <div class="carousel__track">
                    <?php foreach ($tools as $i => $tool) { ?>
                        <div class="carousel__slide" role="group" aria-roledescription="slide">
                            <?php get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $i]); ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
            <?php get_template_part("template-parts/global/carousel", "controls"); ?>
        </div>
    <?php } else { ?>
        <div class="card-grid card-grid--4 tool-grid">
            <?php foreach ($tools as $i => $tool) {
                get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $i]);
            } ?>
        </div>
    <?php } ?>

    <?php the_show_all(djs_tool_archive_url(), __("Show all tools", "djs-wallstreet-pro"), false, "project"); ?>
</section>
