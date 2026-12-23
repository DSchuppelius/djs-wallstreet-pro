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
 *   carousel  dieselbe Auswahl als Karussell (vier nebeneinander); tool_home_autoplay ("4s", "6s",
 *             "10s", sonst aus) laesst es von selbst blaettern - carousel.js haelt bei Hover, Fokus,
 *             per Pause-Knopf und bei "Bewegung reduzieren" an
 *   areas     je Bereich eine Karte mit seinen ersten Tools - tool_home_count zaehlt dann Bereiche
 * tool_home_order (Kacheln und Karussell): "popular" stellt die meistaufgerufenen Tools nach vorn
 * (Aufrufe zaehlt das Post-Types-Plugin ab 1.10.0); Tools ohne Aufrufe folgen wie bisher.
 * Ohne Tools gibt der Abschnitt nichts aus.
 */
defined("ABSPATH") || exit;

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
// Rang je Tool: [Aufrufe, Haekchen "im Menue zeigen"] - die Aufrufe zaehlen nur mit der Einstellung
// "Meistaufgerufene zuerst". usort ist stabil: bei gleichem Rang bleibt die Reihenfolge des Katalogs.
$by_hits = (string) $pt->get("tool_home_order") === "popular" && function_exists("djs_tools_hits_of") && djs_tools_hits_enabled();
foreach ($tools as $i => $tool) {
    $tools[$i]["rank"] = [$by_hits ? djs_tools_hits_of($tool) : 0, (int) !empty($tool["in_menu"])];
}
usort($tools, static fn(array $a, array $b): int => $b["rank"] <=> $a["rank"]);
$tools = array_slice($tools, 0, $count);
// Ein Karussell lohnt erst, wenn nicht ohnehin alles nebeneinander passt
if ($style === "carousel" && count($tools) <= 4) {
    $style = "tiles";
}
$autoplay = 0;
if ($style === "carousel") {
    djs_use_script("carousel");
    // Sekunden aus der Einstellung ("6s"); alles andere - auch ein aelteres Plugin ohne sie - heisst aus
    $seconds  = (int) $pt->get("tool_home_autoplay");
    $autoplay = in_array($seconds, [4, 6, 10], true) ? $seconds * 1000 : 0;
} ?>

<section class="section tools-section tools-section--<?php echo esc_attr($style); ?> site-wrap">
    <?php // Link zur Gesamtansicht: im Kopf oder als Knopf darunter (Stil-Einstellung "Abschnittskopf")
    $more         = ["link" => djs_tool_archive_url(), "text" => __("Show all tools", "djs-wallstreet-pro"), "class" => "project"];
    $more_in_head = djs_section_heading($pt->get("tool_home_title"), $pt->get("tool_home_description"), "h2", ["kicker" => "tools", "more" => $more]); ?>

    <?php if ($style === "areas") { ?>
        <div class="card-grid card-grid--<?php echo count($areas) % 3 === 0 || count($areas) > 4 ? 3 : min(4, max(2, count($areas))); ?> tool-area-grid">
            <?php $i = 0;
            foreach ($areas as $area) {
                get_template_part("template-parts/tool/area-card", null, ["area" => $area, "index" => $i++]);
            } ?>
        </div>
    <?php } elseif ($style === "carousel") { ?>
        <div class="carousel carousel--tools" data-carousel data-effect="slide" data-per-view="4" data-autoplay="<?php echo (int) $autoplay; ?>"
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

    <?php djs_section_more($more, $more_in_head); ?>
</section>
