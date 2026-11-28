<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single-tool.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Einzelnes Tool (Header/Footer laedt single.php). Aufbau wie das Seitentemplate
 * "Page Full Width (without date)", das die Rechner bisher als Seiten nutzten: volle Breite,
 * kein Datum. Darunter weitere Tools aus demselben Bereich.
 */

get_template_part("template-parts/index/index", "banner");

djs_layout_start(["sidebar" => "none", "class" => "page-full-width tool-detail"]);

while (have_posts()) {
    the_post();
    get_template_part("template-parts/content/content", "complete");

    $related = djs_tools_available() ? djs_tools_related(get_the_ID(), 4) : [];
    if ($related) {
        $area = djs_tools_area_path(get_the_ID())[0]["name"] ?? ""; ?>
        <section class="tool-related" aria-labelledby="tool-related-title">
            <h2 class="tool-related__title" id="tool-related-title"><?php
                /* translators: %s: name of a tool area, e.g. "Netzwerk" */
                echo esc_html(sprintf(__("More from %s", "djs-wallstreet-pro"), $area)); ?></h2>
            <div class="card-grid card-grid--4 tool-grid">
                <?php foreach ($related as $i => $tool) {
                    get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $i]);
                } ?>
            </div>
        </section>
    <?php }

    comments_template("", true);
}

djs_layout_end();
