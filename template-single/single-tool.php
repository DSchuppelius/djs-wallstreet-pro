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
 * kein Datum. Darunter weitere Tools aus demselben Bereich (der Bereich selbst steht in den
 * Brotkruemeln). Autor und Datum unter dem Inhalt nur, wenn es in den Toolbox-Einstellungen
 * eingeschaltet ist (siehe djs_show_post_meta).
 */

get_template_part("template-parts/index/index", "banner");

djs_layout_start(["sidebar" => "none", "class" => "page-full-width tool-detail"]);

while (have_posts()) {
    the_post();

    $tool_id = get_the_ID();
    $kind    = djs_tool_kind($tool_id);
    $path    = djs_tools_area_path($tool_id);

    get_template_part("template-parts/content/content", "complete");

    $related = djs_tools_related($tool_id, 4);
    if ($related && $path) { ?>
        <section class="tool-related surface-card" aria-labelledby="tool-related-title">
            <div class="tool-related__head">
                <h2 class="tool-related__title" id="tool-related-title"><?php
                    /* translators: %s: name of a tool area, e.g. "Netzwerk" */
                    echo esc_html(sprintf(__("More from %s", "djs-wallstreet-pro"), $path[0]["name"])); ?></h2>
                <a class="tool-related__all" href="<?php echo esc_url(djs_tool_archive_url($kind, $path[0]["slug"])); ?>"><?php
                    /* translators: %s: name of a tool area, e.g. "Netzwerk" */
                    echo esc_html(sprintf(__("All in %s", "djs-wallstreet-pro"), $path[0]["name"])); ?></a>
            </div>
            <div class="card-grid card-grid--4 tool-grid">
                <?php foreach ($related as $i => $tool) {
                    get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $i, "area" => false]);
                } ?>
            </div>
        </section>
    <?php }

    comments_template("", true);
}

djs_layout_end();
