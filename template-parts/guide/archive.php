<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht der Ratgeber (Archiv des Inhaltstyps, Seiten der Bereiche): oben angefangene Ratgeber
 * (guides.js liest sie aus dem Browser), darunter alle als Karten, jeder Punkt auf der Linie ein Schritt. Mit
 * ?area=<Kurzname> oder auf der Seite eines Bereichs stehen nur dessen Ratgeber da.
 */
defined("ABSPATH") || exit;

get_template_parts(["template-parts/index/index", "banner"], true);

djs_layout_start(["sidebar" => "none", "class" => "page-full-width guide-overview"]);

$pages   = djs_guide_pages();
$area    = $pages->area();
$current = $area ? $area["slug"] : "";
$entries = $pages->entries($current);
$areas   = djs_guides_by_area(djs_guides_catalog());
$intro   = $area ? "" : $pages->intro(); ?>
<div class="guide-shelf" data-guides>
    <article class="entry entry--page surface-card">
        <div class="entry__body">
            <div class="entry-content guide-shelf__head">
                <?php if ($intro !== "") { ?><p class="catalog-head__intro"><?php echo wp_kses_post($intro); ?></p><?php } ?>
                <?php if (!$area) { ?>
                    <section class="guide-continue" aria-labelledby="guide-continue-title" data-guide-continue hidden
                        data-next="<?php /* translators: 1: number of the step, 2: its title */ esc_attr_e('Continue with step %1$s: %2$s', "djs-wallstreet-pro"); ?>">
                        <h2 id="guide-continue-title"><?php esc_html_e("Continue where you left off", "djs-wallstreet-pro"); ?></h2>
                        <ul class="guide-continue__list"></ul>
                    </section>
                    <?php echo djs_catalog_json(djs_guide_continue_items(), "data-guide-items"); // JSON, < > & maskiert ?>
                <?php } ?>
                <?php if (count($areas) > 1 || $area) { ?>
                    <nav class="catalog-chips" aria-label="<?php esc_attr_e("Areas", "djs-wallstreet-pro"); ?>">
                        <a class="catalog-chip" href="<?php echo esc_url(djs_guide_archive_url()); ?>"<?php echo $area ? "" : ' aria-current="true"'; ?>><?php esc_html_e("All", "djs-wallstreet-pro"); ?></a>
                        <?php foreach ($areas as $item) { ?>
                            <a class="catalog-chip" href="<?php echo esc_url(djs_guide_archive_url(rawurlencode((string) $item["slug"]))); ?>"<?php echo $current === $item["slug"] ? ' aria-current="true"' : ""; ?>><span class="material-icons" aria-hidden="true"><?php echo esc_html($item["icon"]); ?></span><?php echo esc_html($item["name"]); ?></a>
                        <?php } ?>
                    </nav>
                <?php } ?>
                <?php if (!$entries) { ?><p><?php esc_html_e("There is no guide in this area yet.", "djs-wallstreet-pro"); ?></p><?php } ?>
            </div>
        </div>
    </article>
    <?php if ($entries) { ?>
        <ul class="guide-cards">
            <?php foreach ($entries as $entry) {
                $host = djs_tool_link_host((string) $entry["url"]); ?>
                <li class="guide-card surface-card" data-guide-card="<?php echo esc_attr(djs_guide_key((int) $entry["blog_id"], (int) $entry["id"])); ?>">
                    <p class="guide-card__area"><span class="material-icons" aria-hidden="true"><?php echo esc_html($pages->icon($entry)); ?></span><?php echo esc_html(djs_guides_area_name($entry)); ?></p>
                    <h2 class="guide-card__title"><a href="<?php echo esc_url((string) $entry["url"]); ?>"><?php echo esc_html((string) $entry["title"]); ?></a></h2>
                    <?php if ($entry["text"] !== "") { ?><p class="guide-card__text"><?php echo esc_html((string) $entry["text"]); ?></p><?php } ?>
                    <div class="guide-card__foot">
                        <?php echo djs_guide_dots((int) $entry["steps"]); // festes Markup ?>
                        <p><?php echo esc_html(implode(" · ", array_filter([djs_guide_counts((int) $entry["steps"], (int) $entry["tools"]), djs_catalog_duration((int) $entry["duration"])]))); ?></p>
                        <p><?php echo esc_html(implode(" · ", array_filter([$host, djs_catalog_date((string) $entry["checked"])]))); ?></p>
                    </div>
                </li>
            <?php } ?>
        </ul>
    <?php }
    get_template_part("template-parts/catalog/foot", null, ["hub" => djs_guides_hub()]); ?>
</div>
<?php
// Strukturierte Daten: alle gezeigten Ratgeber (dieselbe Liste wie die der Toolbox)
djs_tool_overview_schema($entries, $pages->heading(), $pages->canonical());

djs_layout_end();
get_footer();
