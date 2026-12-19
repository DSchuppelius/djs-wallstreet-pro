<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : overview-search.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht "Fehler und Loesungen", Ansicht "Suchfeld": Wer hier landet, hat eine Meldung vor sich und
 * fuegt sie ein, ganz oder in Teilen; der passende Eintrag steht oben. Gesucht wird im Browser
 * (assets/js/solutions.js) in den Daten, die in der Seite stehen - die Meldung wird nicht uebertragen.
 * Gibt es keinen Eintrag, fuehrt ein erkannter Code zum Nachschlage-Tool der Toolbox.
 * Darunter die Systeme im Raster der Toolbox (template-parts/tool/area-grid.php), mit Kachelstil und
 * Akzentstil. In der Ansicht eines Systems - und wenn es nur eines gibt - seine Eintraege als Liste.
 * $args: entries, system, view.
 */
defined("ABSPATH") || exit;

$args    = (array) ($args ?? []);
$system  = $args["system"] ?? null;
$entries = (array) ($args["entries"] ?? []);
$catalog = djs_solutions_catalog();
$help    = djs_solution_help();
$systems = $system ? [] : djs_solutions_by_system($entries);
$system  = $system ?? (count($systems) === 1 ? reset($systems) : null);
$tile    = djs_tile_style();
// Das Stylesheet der Kachelstile steht davor, damit die Karten gleich richtig erscheinen
if (!$system) {
    djs_tile_stylesheet($tile);
} ?>
<div class="tool-shelf tool-hub solution-shelf<?php echo esc_attr($system ? "" : djs_tile_class($tile)); ?>" data-solutions>
    <article class="entry entry--page surface-card tool-shelf__head">
        <div class="entry__body">
            <div class="entry-content">
                <?php get_template_part("template-parts/solution/head", null, $args); ?>
                <div class="solution-ask" data-script-only>
                    <label for="solution-q"><?php esc_html_e("What does the error message say?", "djs-wallstreet-pro"); ?></label>
                    <textarea id="solution-q" rows="3" autocomplete="off" autocapitalize="off" spellcheck="false" data-solution-ask aria-describedby="solution-q-note" placeholder="<?php esc_attr_e("Paste the message or error code", "djs-wallstreet-pro"); ?>"></textarea>
                    <p class="solution-ask__note" id="solution-q-note"><?php esc_html_e("The search runs in your browser, the message is not transmitted.", "djs-wallstreet-pro"); ?></p>
                </div>
                <div class="solution-hits" data-solution-hits
                    data-one="<?php esc_attr_e("1 entry matches", "djs-wallstreet-pro"); ?>"
                    data-many="<?php /* translators: %s: number of entries, two or more */ esc_attr_e("%s entries match", "djs-wallstreet-pro"); ?>"
                    data-none="<?php esc_attr_e("No entry matches this message yet.", "djs-wallstreet-pro"); ?>"
                    data-lookup="<?php /* translators: %s: an error code */ esc_attr_e("Look up %s", "djs-wallstreet-pro"); ?>">
                    <p class="solution-hits__count" role="status" data-solution-count></p>
                    <ul class="catalog-hits" data-solution-list></ul>
                    <?php if ($help) { ?>
                        <p class="solution-hits__help" data-solution-help hidden><a class="btn btn-primary btn-sm catalog-help-btn" href="<?php echo esc_url($help["url"]); ?>"><?php esc_html_e("Ask for help", "djs-wallstreet-pro"); ?></a></p>
                    <?php } ?>
                </div>
            </div>
        </div>
    </article>

    <?php if ($system) { ?>
        <section class="solution-list surface-card" aria-label="<?php echo esc_attr($system["name"]); ?>">
            <ul class="catalog-hits">
                <?php foreach ($entries as $entry) {
                    get_template_part("template-parts/solution/hit", null, ["entry" => $entry, "heading" => "h2"]);
                } ?>
            </ul>
        </section>
    <?php } else {
        get_template_part("template-parts/tool/area-grid", null, [
            "areas" => array_map("djs_solution_area", $systems),
            "kind"  => DJS_TILE_KIND_ENTRY,
            "limit" => max(1, (int) apply_filters("djs_solution_card_limit", 4)),
            "url"   => static fn(string $slug): string => djs_solution_view_url((string) $args["view"], $slug),
            "fill"  => true,
        ]);
    }
    get_template_part("template-parts/catalog/foot", null, ["hub" => djs_solutions_hub()]); ?>
    <?php echo djs_catalog_json(["items" => djs_solution_search_items($catalog), "lookups" => djs_solution_lookup_items()], "data-solution-data"); // JSON, < > & maskiert ?>
</div>
