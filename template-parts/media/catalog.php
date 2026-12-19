<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : catalog.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Katalog: alle Videos als Liste, neueste zuerst. Suche, Laufzeit, Thema und Sender filtert media.js in der Seite; ohne
 * Skript bleibt die Liste, das Thema waehlt dann das Formular. Mit ?gone=1 stehen auch die Videos da, die es nicht mehr
 * gibt. $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$topic   = (string) ($args["topic"] ?? "");
$gone    = djs_request_text(DJS_MEDIA_GONE_VAR) !== "";
$videos  = djs_media_videos();
$lost    = array_values(array_filter(djs_media_vanished(), static fn(array $entry): bool => $entry["kind"] !== "sound"));
$entries = $gone ? array_values(array_filter(djs_media_all(), static fn(array $entry): bool => $entry["kind"] !== "sound")) : $videos;
$shown   = count(djs_media_of_topic($videos, $topic));
$topics  = djs_media_choices($entries, static fn(array $entry): array => [djs_media_pages()->slugs($entry)[0], (string) ($entry["area"]["name"] ?? "") ?: __("Other", "djs-wallstreet-pro")]);
$sources = djs_media_choices($videos, static fn(array $entry): array => [(string) $entry["source"], (string) $entry["source"]]);
$bins    = array_fill(0, count(DJS_MEDIA_BINS), 0);
foreach (djs_media_of_topic($videos, $topic) as $entry) {
    if (($bin = djs_media_bin(djs_media_minutes($entry))) >= 0) {
        $bins[$bin]++;
    }
}
// Adresse ohne Parameter: Sie stehen im Formular
$action = strtok(djs_media_archive_url(), "?"); ?>
<article class="entry entry--page surface-card">
    <div class="entry__body">
        <form class="media-catalog" method="get" action="<?php echo esc_url((string) $action); ?>" data-media-catalog data-source="<?php echo esc_url(djs_media_pages()->suggest_url()); ?>">
            <?php wp_parse_str((string) wp_parse_url(djs_media_view_url("catalog"), PHP_URL_QUERY), $fixed);
            foreach ($fixed as $name => $value) { ?><input type="hidden" name="<?php echo esc_attr((string) $name); ?>" value="<?php echo esc_attr((string) $value); ?>"><?php } ?>
            <p class="media-find" data-script-only><span class="material-icons" aria-hidden="true">search</span><input type="search" data-media-find aria-label="<?php esc_attr_e("Title, channel or keyword", "djs-wallstreet-pro"); ?>" placeholder="<?php esc_attr_e("Title, channel or keyword", "djs-wallstreet-pro"); ?>" autocomplete="off"></p>
            <div class="media-catalog__filter">
                <div class="media-field" role="group" aria-labelledby="media-length" data-script-only><span id="media-length"><?php esc_html_e("Running time in minutes", "djs-wallstreet-pro"); ?></span>
                    <span class="media-bins"><?php foreach ($bins as $n => $count) {
                        $from  = DJS_MEDIA_BINS[$n];
                        $to    = DJS_MEDIA_BINS[$n + 1] ?? 0; ?>
                        <button type="button" class="media-bin" data-media-bin="<?php echo (int) $n; ?>" data-from="<?php echo (int) $from; ?>" data-to="<?php echo (int) $to; ?>" aria-pressed="false" aria-label="<?php
                            /* translators: 1: number of minutes, 2: number of minutes */
                            echo esc_attr($to ? sprintf(__('%1$s to %2$s minutes', "djs-wallstreet-pro"), $from, $to)
                                /* translators: %s: number of minutes */
                                : sprintf(__("%s minutes and more", "djs-wallstreet-pro"), $from)); ?>"><i style="--p:<?php echo (int) round($count / max(1, ...$bins) * 100); ?>%"></i><span><?php echo esc_html($to ? (string) $from : $from . "+"); ?></span></button>
                    <?php } ?></span></div>
                <p class="media-field"><label for="media-topic"><?php esc_html_e("Topic", "djs-wallstreet-pro"); ?></label>
                    <select id="media-topic" name="<?php echo esc_attr(DJS_MEDIA_AREA_VAR); ?>" data-media-select="topic">
                        <option value=""><?php esc_html_e("All topics", "djs-wallstreet-pro"); ?></option>
                        <?php foreach ($topics as $slug => [$name, $count]) { ?><option value="<?php echo esc_attr((string) $slug); ?>"<?php selected((string) $slug, $topic); ?>><?php echo esc_html($name . " (" . number_format_i18n($count) . ")"); ?></option><?php } ?>
                    </select></p>
                <p class="media-field" data-script-only><label for="media-source"><?php esc_html_e("Channel or series", "djs-wallstreet-pro"); ?></label>
                    <select id="media-source" data-media-select="source">
                        <option value=""><?php esc_html_e("All channels", "djs-wallstreet-pro"); ?></option>
                        <?php foreach ($sources as $name => [$label, $count]) { ?><option value="<?php echo esc_attr((string) $name); ?>"><?php echo esc_html($label . " (" . number_format_i18n($count) . ")"); ?></option><?php } ?>
                    </select></p>
                <div class="media-checks" data-script-only>
                    <label><input type="checkbox" data-media-check="keep"><?php esc_html_e("Only saved ones", "djs-wallstreet-pro"); ?></label>
                    <label><input type="checkbox" data-media-check="seen"><?php esc_html_e("Hide watched ones", "djs-wallstreet-pro"); ?></label>
                </div>
                <noscript><p><button type="submit" class="btn btn-primary btn-sm"><?php esc_html_e("Show", "djs-wallstreet-pro"); ?></button></p></noscript>
                <?php if ($lost) { ?>
                    <p class="media-lost"><a class="media-link" href="<?php echo esc_url(djs_media_view_url("catalog", $topic, $gone ? "" : DJS_MEDIA_GONE_VAR)); ?>" data-media-lost><span class="material-icons" aria-hidden="true"><?php echo $gone ? "visibility_off" : "videocam_off"; ?></span><?php
                        /* translators: %s: number of videos */
                        echo esc_html($gone ? __("Hide videos that no longer exist", "djs-wallstreet-pro") : sprintf(__("Also show the %s videos that no longer exist", "djs-wallstreet-pro"), number_format_i18n(count($lost)))); ?></a></p>
                <?php } ?>
            </div>
            <div class="media-catalog__list">
                <div class="media-catalog__bar">
                    <p aria-live="polite" data-media-count
                        data-one="<?php /* translators: %s: number of videos */ echo esc_attr(_n("%s video", "%s videos", 1, "djs-wallstreet-pro")); ?>"
                        data-many="<?php /* translators: %s: number of videos */ echo esc_attr(_n("%s video", "%s videos", 5, "djs-wallstreet-pro")); ?>"><?php
                        /* translators: %s: number of videos */
                        echo esc_html(sprintf(_n("%s video", "%s videos", $shown, "djs-wallstreet-pro"), number_format_i18n($shown))); ?></p>
                    <p data-script-only><select aria-label="<?php esc_attr_e("Order", "djs-wallstreet-pro"); ?>" data-media-select="sort">
                        <option value="new"><?php esc_html_e("Newest first", "djs-wallstreet-pro"); ?></option>
                        <option value="short"><?php esc_html_e("Shortest first", "djs-wallstreet-pro"); ?></option>
                        <option value="long"><?php esc_html_e("Longest first", "djs-wallstreet-pro"); ?></option>
                        <option value="end"><?php esc_html_e("Gone soon first", "djs-wallstreet-pro"); ?></option>
                    </select></p>
                </div>
                <ul class="media-list" data-media-list>
                    <?php foreach ($entries as $entry) {
                        get_template_part("template-parts/media/line", null, ["entry" => $entry, "hidden" => $topic !== "" && !in_array($topic, djs_media_pages()->slugs($entry), true)]);
                    } ?>
                </ul>
                <p data-media-none hidden><?php esc_html_e("There is no video for this. Remove a filter or search for another word.", "djs-wallstreet-pro"); ?></p>
                <p class="media-more" data-script-only><button type="button" class="btn btn-primary btn-sm" data-media-next hidden><?php esc_html_e("Show more", "djs-wallstreet-pro"); ?></button></p>
            </div>
        </form>
    </div>
</article>
<template data-media-line-marks><?php get_template_part("template-parts/media/marks", null, ["short" => true]); ?></template>
