<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : overview-log.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht "Fehler und Loesungen", Ansicht "Ereignisprotokoll": links die Liste mit Fehlercode und
 * Titel, rechts die Vorschau des gewaehlten Eintrags, wie in der Ereignisanzeige von Windows. Auf
 * schmalen Bildschirmen klappt die Vorschau unter der Zeile auf. Ohne Skript sind die Zeilen normale
 * Links und die Systeme eigene Adressen; solutions.js (initLog) macht daraus Auswahl und Filter.
 * $args: entries, system, view.
 */
defined("ABSPATH") || exit;

$args    = (array) ($args ?? []);
$system  = $args["system"] ?? null;
$current = $system ? (string) $system["slug"] : "";
$catalog = djs_solutions_catalog();
$systems = djs_solutions_by_system($catalog);
$first   = (array) ($args["entries"][0] ?? []); ?>
<article class="entry entry--page surface-card solution-shelf" data-solution-log data-system="<?php echo esc_attr($current); ?>">
    <div class="entry__body">
        <div class="entry-content">
            <?php get_template_part("template-parts/solution/head", null, $args); ?>
            <div class="solution-bar">
                <div class="solution-bar__field" data-script-only>
                    <label class="screen-reader-text" for="solution-log-q"><?php esc_html_e("Filter entries", "djs-wallstreet-pro"); ?></label>
                    <input type="text" id="solution-log-q" autocomplete="off" autocapitalize="off" spellcheck="false" data-solution-filter placeholder="<?php esc_attr_e("Code, message or keyword", "djs-wallstreet-pro"); ?>">
                </div>
                <nav class="catalog-chips" aria-label="<?php esc_attr_e("Systems", "djs-wallstreet-pro"); ?>">
                    <a class="catalog-chip" data-solution-system="" href="<?php echo esc_url(djs_solution_view_url("log")); ?>"<?php echo $current === "" ? ' aria-current="true"' : ""; ?>><?php esc_html_e("All", "djs-wallstreet-pro"); ?></a>
                    <?php foreach ($systems as $item) { ?>
                        <a class="catalog-chip" data-solution-system="<?php echo esc_attr($item["slug"]); ?>" href="<?php echo esc_url(djs_solution_view_url("log", $item["slug"])); ?>"<?php echo $current === $item["slug"] ? ' aria-current="true"' : ""; ?>><?php echo esc_html($item["name"]); ?></a>
                    <?php } ?>
                </nav>
            </div>
            <p class="solution-log__count screen-reader-text" role="status" data-solution-count
                data-one="<?php esc_attr_e("1 entry matches", "djs-wallstreet-pro"); ?>"
                data-many="<?php /* translators: %s: number of entries, two or more */ esc_attr_e("%s entries match", "djs-wallstreet-pro"); ?>"
                data-none="<?php esc_attr_e("No entry matches this message yet.", "djs-wallstreet-pro"); ?>"></p>
            <div class="solution-log">
                <ul class="solution-log__rows" data-solution-rows>
                    <?php foreach ($catalog as $n => $entry) {
                        $codes = djs_solution_codes((string) $entry["code"]);
                        $slugs = djs_solution_pages()->slugs($entry);
                        $show  = $current === "" || in_array($current, $slugs, true);
                        $words = trim(implode(" ", array_filter([$entry["keywords"], $entry["service"], djs_solutions_system_name($entry)]))); ?>
                        <li<?php echo $show ? "" : " hidden"; echo $entry === $first ? ' class="is-open"' : ""; ?> data-systems="<?php echo esc_attr(implode(" ", $slugs)); ?>" data-codes="<?php echo esc_attr(implode("\n", $codes)); ?>" data-message="<?php echo esc_attr(DJS_Solution_Text::unmark((string) $entry["message"])); ?>" data-words="<?php echo esc_attr($words); ?>">
                            <a class="solution-log__row" href="<?php echo esc_url((string) $entry["url"]); ?>" data-detail="solution-detail-<?php echo (int) $n; ?>">
                                <span class="material-icons" aria-hidden="true"><?php echo esc_html(djs_solution_pages()->icon($entry)); ?></span>
                                <?php if ($codes) { ?><code><?php echo djs_solution_code_html($codes[0]); // maskiert ?></code><?php } else { ?><span class="solution-log__nocode"><?php esc_html_e("no code", "djs-wallstreet-pro"); ?></span><?php } ?>
                                <span class="solution-log__title"><?php echo esc_html((string) $entry["title"]); ?></span>
                            </a>
                            <div class="solution-log__detail solution-detail" id="solution-detail-<?php echo (int) $n; ?>"><?php get_template_part("template-parts/solution/detail", null, ["entry" => $entry]); ?></div>
                        </li>
                    <?php } ?>
                    <li class="solution-log__none" data-solution-none hidden><?php esc_html_e("No entry matches this message yet.", "djs-wallstreet-pro"); ?></li>
                </ul>
                <div class="solution-log__pane solution-detail" id="solution-pane" role="region" aria-label="<?php esc_attr_e("Preview", "djs-wallstreet-pro"); ?>" data-solution-pane data-script-only><?php get_template_part("template-parts/solution/detail", null, ["entry" => $first]); ?></div>
            </div>
            <?php get_template_part("template-parts/catalog/foot", null, ["hub" => djs_solutions_hub(), "inside" => true]); ?>
        </div>
    </div>
</article>
