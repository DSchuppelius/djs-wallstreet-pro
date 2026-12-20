<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Ratgeber (zwischen get_header und get_footer). Strecke und Werkbank sind dasselbe Markup, guides.js
 * wechselt ueber data-view zwischen ihnen; der Laufzettel (sheet.php) ist eine eigene Adresse. Neben den
 * Schritten: Stand der Haken, Merkzettel mit den notierten Werten, Weg zur Hilfe.
 * Autor und Veroeffentlichungsdatum stehen nicht da: Bei einer Anleitung zaehlt ihr Stand.
 * Ohne erkannte Schritte (oder hinter einem Passwort) bleibt es ein normaler Text ohne Bedienung.
 */
defined("ABSPATH") || exit;

get_template_part("template-parts/index/index", "banner");

djs_layout_start(["sidebar" => "none", "class" => "page-full-width guide-page"]);

while (have_posts()) {
    the_post();

    $post    = get_post();
    $post_id = (int) $post->ID;
    $view    = djs_guide_view();
    ["html" => $html, "guide" => $guide] = djs_guide_render($post);
    $steps   = $guide["steps"] ?? [];
    $values  = $steps ? array_merge(...array_column($steps, "values")) : [];
    $path    = djs_tools_area_path($post_id, GUIDE_TAXONOMY);
    $help    = djs_guide_help();
    $checked = djs_guide_checked($post);

    $views = [
        "route" => ["timeline", __("Route", "djs-wallstreet-pro"), djs_guide_view_url($post_id, "route")],
        "bench" => ["build", __("Workbench", "djs-wallstreet-pro"), djs_guide_view_url($post_id, "bench")],
        "sheet" => ["checklist", __("Checklist to print", "djs-wallstreet-pro"), djs_guide_view_url($post_id, "sheet")],
    ];
    $meta = array_filter([
        // Der Laufzettel nennt keine Tools
        $steps ? djs_guide_counts(count($steps), $view === "sheet" ? 0 : djs_guide_tool_count($guide)) : "",
        $guide ? djs_catalog_duration((int) djs_guide_get($post_id, "duration")) : "",
        djs_catalog_date($checked),
    ]);

    // Strukturierte Daten in der aufgerufenen Sprache; das Plugin ueberlaesst sie dem Theme (djs-guides)
    echo djs_tool_json_ld_tag(djs_guide_schema($post, $guide));

    $args = ["post" => $post, "guide" => $guide, "html" => $html, "meta" => $meta, "views" => $views, "view" => $view, "values" => $values, "help" => $help];
    if ($steps && $view === "sheet") {
        get_template_part("template-parts/guide/sheet", null, $args);
        continue;
    } ?>

    <div class="guide<?php echo $steps || $help ? " has-side" : ""; ?>" data-view="<?php echo esc_attr($view === "bench" ? "bench" : "route"); ?>"<?php if ($steps) { ?> data-guide="<?php echo esc_attr(djs_guide_key(get_current_blog_id(), $post_id)); ?>"<?php } ?>>
        <article id="post-<?php the_ID(); ?>" <?php post_class("entry entry--page surface-card guide__main"); ?>>
            <div class="entry__body">
                <div class="catalog-head">
                    <p class="guide-head__meta"><?php echo esc_html(implode(" · ", $meta)); ?></p>
                    <?php if ($steps) {
                        get_template_part("template-parts/catalog/views", null, ["views" => $views, "view" => $view]);
                    } ?>
                </div>
                <div class="entry-content guide__body"><?php
                    // Beitragsbild: neben der Einleitung, wie in einem Beitrag oben
                    if (has_post_thumbnail() && !post_password_required($post)) { ?>
                        <div class="guide__image"><?php the_post_thumbnail("medium_large", ["sizes" => "(min-width: 40rem) 18rem, 100vw"]); ?></div>
                    <?php }
                    echo $html; // Ausgabe von the_content ?></div>
                <?php wp_link_pages([
                    "before" => '<nav class="page-links" aria-label="' . esc_attr__("Page", "djs-wallstreet-pro") . '"><span>' . esc_html__("Page", "djs-wallstreet-pro") . ":</span>",
                    "after"  => "</nav>",
                ]); ?>
            </div>
        </article>
        <?php if ($steps || $help) {
            get_template_part("template-parts/guide/side", null, $args);
        } ?>
    </div>

    <?php $related = djs_guides_related($post_id, 3);
    if ($related && $path) {
        $title = (string) $path[0]["name"]; ?>
        <section class="tool-related surface-card" aria-labelledby="guide-related-title">
            <h2 class="tool-related__title" id="guide-related-title"><?php
                /* translators: %s: name of a system, e.g. "Windows" */
                echo esc_html(sprintf(__("More on %s", "djs-wallstreet-pro"), $title)); ?></h2>
            <ul class="catalog-hits catalog-hits--cards">
                <?php foreach ($related as $entry) {
                    djs_guide_pages()->show_hit($entry);
                } ?>
            </ul>
            <?php /* translators: %s: name of a system, e.g. "Windows" */
            the_show_all(djs_guide_pages()->box((string) $path[0]["slug"])["url"], sprintf(__("All in %s", "djs-wallstreet-pro"), $title), false, "project"); ?>
        </section>
    <?php }

    // Spenden-Abschnitt (Customizer: Globale Optionen > Unterstuetzung)
    echo djs_support_box("guide");

    comments_template("", true);
}

djs_layout_end();
