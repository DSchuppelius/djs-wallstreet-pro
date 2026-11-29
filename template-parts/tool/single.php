<?php
/*
 * Created on   : Sun Nov 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Einzelnes Tool (zwischen get_header und get_footer). $args: layout
 *   full     volle Breite, kein Datum - wie das Seitentemplate "Page Full Width (without date)",
 *            das die Rechner frueher als Seiten nutzten
 *   sidebar  mit der Sidebar der Seite
 *   narrow   schmale, mittige Spalte fuer kleine Rechner und Texte
 *   bare     ohne Innenabstand: der Inhalt (eingebettete Anwendung, breite Tabelle) fuellt die Flaeche
 * Ohne Angabe gilt Toolbox > Einstellungen; je Tool waehlbar ueber die Templates "Tool: ..."
 * (template-single/tool-*.php). Darunter weitere Tools aus demselben Bereich (der Bereich selbst
 * steht in den Brotkruemeln). Autor und Datum unter dem Inhalt nur, wenn es in den
 * Toolbox-Einstellungen eingeschaltet ist (siehe djs_show_post_meta).
 * Am Ende der Kachel: "Merken" (erscheint mit JavaScript, theme.js initToolFavorites). Darunter
 * der Weg zum vorherigen und naechsten Tool des Bereichs - im Aufbau der Beitragsnavigation.
 */

$layout = djs_tool_style("single", (string) ($args["layout"] ?? ""));

get_template_part("template-parts/index/index", "banner");

djs_layout_start([
    "sidebar" => $layout === "sidebar" ? "right" : "none",
    "class"   => ($layout === "sidebar" ? "" : "page-full-width ") . "tool-detail tool-detail--" . $layout,
]);

while (have_posts()) {
    the_post();

    $tool_id = get_the_ID();
    $kind    = djs_tool_kind($tool_id);
    $path    = djs_tools_area_path($tool_id);

    // "Merken" steht als Abschlusszeile in der Kachel des Tools (nicht lose zwischen den Kacheln)
    get_template_part("template-parts/content/content", "complete", ["footer" => static function (): void { ?>
        <p class="tool-actions" data-tool-actions hidden>
            <button type="button" class="btn btn-primary btn-sm tool-fav-btn" aria-pressed="false" data-tool-fav<?php echo djs_tool_fav_labels(); ?>
                data-on="<?php esc_attr_e("Remembered", "djs-wallstreet-pro"); ?>" data-url="<?php echo esc_url(get_permalink()); ?>" data-title="<?php echo esc_attr(wp_strip_all_tags(get_the_title())); ?>">
                <span class="material-icons" aria-hidden="true">star_border</span><span data-fav-label><?php esc_html_e("Remember", "djs-wallstreet-pro"); ?></span>
            </button>
        </p>
    <?php }]);

    $near = djs_tool_neighbors($tool_id);
    if ($near["prev"] || $near["next"]) {
        $is_data = $kind === DJS_TOOL_KIND_DATA;
        $labels  = [
            "prev" => $is_data ? __("Previous table", "djs-wallstreet-pro") : __("Previous tool", "djs-wallstreet-pro"),
            "next" => $is_data ? __("Next table", "djs-wallstreet-pro") : __("Next tool", "djs-wallstreet-pro"),
        ]; ?>
        <nav class="navigation post-nav tool-nav" aria-label="<?php echo esc_attr($path ? sprintf(__("More from %s", "djs-wallstreet-pro"), $path[0]["name"]) : $labels["next"]); ?>">
            <div class="nav-links">
                <?php foreach (["prev" => "nav-previous", "next" => "nav-next"] as $dir => $class) {
                    if ($near[$dir]) { ?>
                        <div class="<?php echo $class; ?>"><a href="<?php echo esc_url($near[$dir]["url"]); ?>" rel="<?php echo $dir; ?>"><span class="post-nav__label"><?php echo esc_html($labels[$dir]); ?></span><span class="post-nav__title"><?php echo esc_html($near[$dir]["title"]); ?></span></a></div>
                    <?php }
                } ?>
            </div>
        </nav>
    <?php }

    $related = djs_tools_related($tool_id, 4);
    if ($related && $path) { ?>
        <section class="tool-related surface-card" aria-labelledby="tool-related-title">
            <h2 class="tool-related__title" id="tool-related-title"><?php
                /* translators: %s: name of a tool area, e.g. "Netzwerk" */
                echo esc_html(sprintf(__("More from %s", "djs-wallstreet-pro"), $path[0]["name"])); ?></h2>
            <div class="card-grid card-grid--4 tool-grid">
                <?php // Die Kacheln teilen sich die Zeile: bei weniger als vier sind sie breiter als im Raster
                $sizes = count($related) < 4 ? "(min-width: 62rem) " . (int) ceil(72 / count($related)) . "rem, 100vw" : "";
                foreach ($related as $i => $tool) {
                    get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $i, "area" => false] + ($sizes !== "" ? ["sizes" => $sizes] : []));
                } ?>
            </div>
            <?php /* Wie unter den anderen Kachel-Abschnitten: der Theme-Button zur Gesamtansicht */
            /* translators: %s: name of a tool area, e.g. "Netzwerk" */
            the_show_all(djs_tool_archive_url($kind, $path[0]["slug"]), sprintf(__("All in %s", "djs-wallstreet-pro"), $path[0]["name"]), false, "project"); ?>
        </section>
    <?php }

    comments_template("", true);
}

djs_layout_end();
