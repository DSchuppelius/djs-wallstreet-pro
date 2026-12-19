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
 * Darunter je System eine Karte im Aufbau der Bereichskarten der Toolbox (sie traegt damit auch den
 * Akzentstil), in der Ansicht eines Systems dessen Eintraege als Liste. $args: entries, system, view.
 */
defined("ABSPATH") || exit;

$args    = (array) ($args ?? []);
$system  = $args["system"] ?? null;
$entries = (array) ($args["entries"] ?? []);
$catalog = djs_solutions_catalog();
$help    = djs_solution_help();
$limit   = max(1, (int) apply_filters("djs_solution_card_limit", 8)); ?>
<div class="tool-shelf solution-shelf" data-solutions>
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
        $systems = djs_solutions_by_system($entries);
        $accent  = djs_accent_style();
        $max     = max(array_map(static fn(array $item): int => count($item["entries"]), $systems));
        // Hoehe einer Karte in Zeilen: Kopf, ihre Eintraege und "Alle aus ..."
        $heights = array_map(static fn(array $item): int => 2 + min(count($item["entries"]), $limit) + (int) (count($item["entries"]) > $limit), $systems);
        $sizes   = djs_solution_columns($heights);
        $sums    = djs_solution_column_heights($heights, $sizes);
        // Ist nur fuer zwei Spalten Platz, stehen zwei der drei untereinander: die ersten oder die letzten beiden
        $grid    = " solution-systems--" . count($sizes) . (count($sizes) === 3 && max($sums[0], $sums[1] + $sums[2]) < max($sums[0] + $sums[1], $sums[2]) ? " solution-systems--first" : "");
        $total   = count($systems);
        $index   = 0;
        // Zaehler mittig (tools.js, initCountNudge)
        djs_use_script("tools"); ?>
        <div class="tool-hub">
            <div class="tool-area-grid solution-systems<?php echo esc_attr($grid); ?>">
                <?php foreach ($sizes as $size) { ?>
                <div class="solution-systems__column">
                <?php foreach (array_splice($systems, 0, $size) as $item) {
                    $count = count($item["entries"]);
                    $url   = djs_solution_view_url((string) $args["view"], $item["slug"]);
                    $facts = ["name" => $item["name"], "count" => $count, "index" => ++$index, "total" => $total, "max" => $max, "label" => __("Entries", "djs-wallstreet-pro")];
                    $glyph = djs_accent_card_markup($accent, "icon", $facts); ?>
                    <article class="tool-area-card tool-area-card--hub<?php echo esc_attr(djs_accent_card_class($accent, $facts)); ?> surface-card">
                        <header class="tool-area-card__head">
                            <span class="tool-area-card__icon" aria-hidden="true"><?php echo $glyph !== "" ? $glyph /* SVG aus festen Teilen */ : '<span class="material-icons">' . esc_html($item["icon"]) . "</span>"; ?></span>
                            <h2 class="tool-area-card__title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($item["name"]); ?></a></h2>
                            <span class="tool-box__count"><span aria-hidden="true"><?php echo esc_html(number_format_i18n($count)); ?></span><span class="screen-reader-text"><?php
                                /* translators: %s: number of entries */
                                echo esc_html(sprintf(_n("%s entry", "%s entries", $count, "djs-wallstreet-pro"), number_format_i18n($count))); ?></span></span>
                        </header>
                        <?php echo djs_accent_card_markup($accent, "head", $facts); // Texte darin sind maskiert ?>
                        <ul class="tool-area-card__list">
                            <?php foreach (array_slice($item["entries"], 0, $limit) as $entry) {
                                $code = djs_solution_codes((string) $entry["code"])[0] ?? "";
                                $host = djs_tool_link_host((string) $entry["url"]); ?>
                                <li><?php if ($code !== "") { ?><code class="solution-badge"><?php echo djs_solution_code_html($code); // maskiert ?></code><?php } ?><a href="<?php echo esc_url((string) $entry["url"]); ?>"><?php echo esc_html((string) $entry["title"]); ?></a><?php
                                    if ($host !== "") { ?><span class="tool-area-card__text"><?php echo esc_html($host); ?></span><?php } ?></li>
                            <?php } ?>
                        </ul>
                        <?php if ($count > $limit) { ?>
                            <a class="tool-area-card__more" href="<?php echo esc_url($url); ?>"><?php
                                /* translators: %s: name of a system, e.g. "Windows" */
                                echo esc_html(sprintf(__("All in %s", "djs-wallstreet-pro"), $item["name"])); ?><span class="material-icons" aria-hidden="true">arrow_forward</span></a>
                        <?php } ?>
                        <?php echo djs_accent_card_markup($accent, "foot", $facts); // Texte darin sind maskiert ?>
                    </article>
                <?php } ?>
                </div>
                <?php } ?>
            </div>
        </div>
    <?php }
    get_template_part("template-parts/catalog/foot", null, ["hub" => djs_solutions_hub()]); ?>
    <?php echo djs_catalog_json(["items" => djs_solution_search_items($catalog), "lookups" => djs_solution_lookup_items()], "data-solution-data"); // JSON, < > & maskiert ?>
</div>
