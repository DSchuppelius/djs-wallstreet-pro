<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : sheet.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Laufzettel: der ganze Ratgeber auf einem Blatt zum Ausdrucken und Abhaken. Was gedruckt wird, ist genau
 * dieses Blatt - samt den Haken und Werten, die schon im Browser stehen (guides.js). Das Papier bleibt in
 * beiden Farbschemata hell. Der QR-Code fuehrt zurueck zum Ratgeber.
 * $args: post, guide, meta, views, view.
 */
defined("ABSPATH") || exit;

$post  = $args["post"] ?? null;
$guide = $args["guide"] ?? null;
if (!$post instanceof WP_Post || !is_array($guide)) {
    return;
}
$meta  = (array) ($args["meta"] ?? []);
$views = (array) ($args["views"] ?? []);
$url   = (string) get_permalink($post);
$needs = $guide["needs"] ? DJS_Guide_Text::items($guide["needs"]["html"]) : []; ?>
<article id="post-<?php echo (int) $post->ID; ?>" <?php post_class("entry entry--page surface-card", $post); ?> data-guide="<?php echo esc_attr(djs_guide_key(get_current_blog_id(), (int) $post->ID)); ?>" data-view="sheet">
    <div class="entry__body">
        <div class="catalog-head do-not-print">
            <button type="button" class="btn btn-primary btn-sm" data-action="print" data-guide-print data-script-only><?php esc_html_e("Print", "djs-wallstreet-pro"); ?></button>
            <?php get_template_part("template-parts/catalog/views", null, ["views" => $views, "view" => "sheet"]); ?>
        </div>
        <div class="entry-content">
            <div class="guide-sheet">
                <header class="guide-sheet__head">
                    <div>
                        <p class="guide-sheet__title"><?php echo esc_html(djs_tool_plain(get_the_title($post))); ?></p>
                        <p class="guide-sheet__meta"><?php echo esc_html(implode(" · ", array_merge([(string) wp_parse_url($url, PHP_URL_HOST)], $meta))); ?></p>
                        <p class="guide-sheet__lines"><span><?php esc_html_e("Date", "djs-wallstreet-pro"); ?></span><span><?php esc_html_e("Name", "djs-wallstreet-pro"); ?></span></p>
                    </div>
                    <?php echo djs_guide_qr($url); // SVG aus festen Teilen ?>
                </header>
                <?php if ($needs) { ?>
                    <h2 class="guide-sheet__needs"><?php echo wp_kses($guide["needs"]["title"], []); ?></h2>
                    <ul class="guide-sheet__boxes"><li><?php echo implode("</li><li>", array_map("esc_html", $needs)); ?></li></ul>
                <?php } ?>
                <ol class="guide-sheet__steps">
                    <?php foreach ($guide["steps"] as $n => $step) { ?>
                        <li class="guide-sheet__step" data-guide-step="<?php echo esc_attr($step["key"]); ?>" data-name="<?php echo esc_attr($step["name"]); ?>">
                            <?php if ($step["part"] !== "") { ?><h2 class="guide-sheet__part"><?php echo esc_html(DJS_Guide_Text::plain($step["part"])); ?></h2><?php } ?>
                            <button type="button" class="guide-sheet__tick" data-guide-tick aria-pressed="false" aria-label="<?php
                                /* translators: %s: number of the step - label of a button that ticks the step off */
                                echo esc_attr(sprintf(__("Step %s done", "djs-wallstreet-pro"), number_format_i18n($n + 1))); ?>"><span class="material-icons" aria-hidden="true">check</span></button>
                            <div class="guide-sheet__text">
                                <h3><?php echo esc_html(number_format_i18n($n + 1) . ". " . $step["name"]); ?></h3>
                                <?php echo djs_guide_brief_html($step["html"]); // dort maskiert ?>
                            </div>
                            <?php if ($step["values"] || $step["tools"]) { ?>
                                <div class="guide-sheet__notes">
                                    <?php foreach ($step["values"] as $value) { ?>
                                        <p><?php echo esc_html($value["label"]); ?><span data-guide-note="<?php echo esc_attr($value["key"]); ?>" data-type="<?php echo esc_attr($value["type"]); ?>"></span></p>
                                    <?php }
                                    if ($step["tools"]) { ?>
                                        <p class="guide-sheet__tools"><?php
                                            /* translators: %s: names of tools */
                                            echo esc_html(sprintf(__("Tools: %s", "djs-wallstreet-pro"), implode(", ", array_map(static fn(array $tool): string => djs_tool_plain((string) $tool["title"]), $step["tools"])))); ?></p>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </li>
                    <?php } ?>
                </ol>
            </div>
        </div>
    </div>
</article>
