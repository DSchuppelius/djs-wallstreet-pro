<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Eintrag aus "Fehler und Loesungen" (zwischen get_header und get_footer), in voller Breite auf einer
 * Flaeche: oben je zwei gleich hohe Felder nebeneinander - Meldung mit Fehlercode, kurze Loesung, Ursache,
 * Eckdaten -, darunter die Schritte und "Worauf achten?" (djs_solution_content), die Herkunft, am Ende passende Tools und der
 * Weg zur Hilfe. Eine Spalte daneben gibt es nicht: Die Schritte sind mal drei, mal hundert Zeilen lang, neben
 * ihnen bliebe immer ein leeres Stueck. Unter dem Eintrag weitere zum selben System.
 * Autor und Veroeffentlichungsdatum stehen nicht da: Bei einer Loesung zaehlt ihr Stand.
 */
defined("ABSPATH") || exit;

get_template_part("template-parts/index/index", "banner");

djs_layout_start(["sidebar" => "none", "class" => "page-full-width solution-page"]);

while (have_posts()) {
    the_post();

    $post_id = (int) get_the_ID();
    $post    = get_post($post_id);
    $locked  = post_password_required($post_id);
    $path    = djs_tools_area_path($post_id, SOLUTION_TAXONOMY);
    $tools   = $locked ? [] : djs_solution_tools($post_id);
    $help    = djs_solution_help();
    $related = djs_solutions_related($post_id, 4); ?>

    <article id="post-<?php the_ID(); ?>" <?php post_class("entry entry--page surface-card"); ?>>
        <div class="entry__body solution">
            <div class="solution-panels"><?php echo djs_solution_case($post); // Texte darin sind maskiert ?></div>
            <div class="entry-content solution__body"><?php
                // Beitragsbild: neben den Schritten, wie in einem Ratgeber
                if (has_post_thumbnail() && !$locked) { ?>
                    <div class="solution__image"><?php the_post_thumbnail("medium_large", ["sizes" => "(min-width: 48rem) 22rem, 100vw"]); ?></div>
                <?php }
                djs_solution_content($post_id); ?></div>
            <?php echo djs_solution_source($post_id); // maskiert ?>
            <?php wp_link_pages([
                "before" => '<nav class="page-links" aria-label="' . esc_attr__("Page", "djs-wallstreet-pro") . '"><span>' . esc_html__("Page", "djs-wallstreet-pro") . ":</span>",
                "after"  => "</nav>",
            ]);
            if ($tools || $help) { ?>
                <div class="solution-panels"><?php
                    if ($tools) {
                        $links = array_map(static fn(array $tool): string => '<li><a class="catalog-chip" href="' . esc_url((string) $tool["url"]) . '"><span class="material-icons" aria-hidden="true">'
                            . esc_html((string) ($tool["icon"] ?? "") !== "" ? (string) $tool["icon"] : djs_tool_default_icon((string) $tool["kind"])) . "</span>" . esc_html((string) $tool["title"]) . "</a></li>", $tools);
                        echo djs_solution_panel("tools", "construction", __("Matching tools", "djs-wallstreet-pro"), '<ul class="catalog-chips">' . implode("", $links) . "</ul>");
                    }
                    if ($help) {
                        echo djs_solution_panel("help", "support_agent", __("Still not working?", "djs-wallstreet-pro"), ($help["text"] !== "" ? "<p>" . esc_html($help["text"]) . "</p>" : "")
                            . '<a class="btn btn-primary btn-sm catalog-help-btn" href="' . esc_url($help["url"]) . '">' . esc_html__("Ask for help", "djs-wallstreet-pro") . "</a>");
                    } ?></div>
            <?php } ?>
        </div>
    </article>

    <?php if ($related && $path) {
        $title = (string) $path[0]["name"]; ?>
        <section class="tool-related surface-card" aria-labelledby="solution-related-title">
            <h2 class="tool-related__title" id="solution-related-title"><?php
                /* translators: %s: name of a system, e.g. "Windows" */
                echo esc_html(sprintf(__("More on %s", "djs-wallstreet-pro"), $title)); ?></h2>
            <ul class="catalog-hits catalog-hits--cards">
                <?php foreach ($related as $entry) {
                    get_template_part("template-parts/solution/hit", null, ["entry" => $entry]);
                } ?>
            </ul>
            <?php /* translators: %s: name of a system, e.g. "Windows" */
            the_show_all(djs_solution_pages()->box((string) $path[0]["slug"])["url"], sprintf(__("All in %s", "djs-wallstreet-pro"), $title), false, "project"); ?>
        </section>
    <?php }

    // Spenden-Abschnitt (Customizer: Globale Optionen > Unterstuetzung)
    echo djs_support_box("solution");

    comments_template("", true);
}

djs_layout_end();
