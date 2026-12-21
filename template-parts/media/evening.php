<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : evening.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Abendprogramm: Videos, die zusammen in die verfuegbare Zeit passen, fuer heute und die zwei Tage danach. Es entsteht im
 * Browser (media.js) aus djs/v1/media; an einem Tag steht fuer alle Besucher dasselbe da. "Jetzt starten" oeffnet die
 * Leinwand (show.php) und spielt es der Reihe nach. Ohne Skript fuehrt ein Satz zum Katalog.
 * $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$topic  = (string) ($args["topic"] ?? "");
$skip   = djs_media_evening_skip();
$topics = array_filter(djs_media_by_topic(djs_media_shows()), static fn(array $group): bool => !in_array($group["slug"], $skip, true));
// Auf einer Seite, die nur ihre eigenen Eintraege zeigt, kann die Liste fuer die Suche auch fremde enthalten
$own    = djs_media_scope() === "own";
$spans  = [60 => __("1 hour", "djs-wallstreet-pro"), 90 => __("1½ hours", "djs-wallstreet-pro"), 120 => __("2 hours", "djs-wallstreet-pro"), 180 => __("3 hours", "djs-wallstreet-pro")];
$texts  = [
    /* translators: %s: date, e.g. "Saturday, 19 December" */
    "today" => __("Today, %s", "djs-wallstreet-pro"),
    /* translators: %s: time of day, e.g. "22:15" */
    "end"   => __("Ends at %s", "djs-wallstreet-pro"),
    "none"  => __("No video on these topics fits into this time.", "djs-wallstreet-pro"),
    "swap"  => __("Swap", "djs-wallstreet-pro"),
    "start" => __("Start now", "djs-wallstreet-pro"),
    /* translators: %s: number of videos */
    "one"   => _n("%s video", "%s videos", 1, "djs-wallstreet-pro"),
    /* translators: %s: number of videos */
    "many"  => _n("%s video", "%s videos", 5, "djs-wallstreet-pro"),
]; ?>
<article class="entry entry--page surface-card">
    <div class="entry__body">
        <noscript><p><?php
            /* translators: %s: link to the catalog */
            printf(esc_html__("The programme is put together in the browser and needs JavaScript. All videos are in the %s.", "djs-wallstreet-pro"),
                '<a href="' . esc_url(djs_media_view_url("catalog", $topic)) . '">' . esc_html__("Catalog", "djs-wallstreet-pro") . "</a>"); ?></p></noscript>
        <div class="media-evening" data-media-evening data-script-only
            data-source="<?php echo esc_url(djs_media_pages()->suggest_url()); ?>"
            data-blog="<?php echo $own ? (int) get_current_blog_id() : ""; ?>"
            data-skip="<?php echo esc_attr(implode(" ", $skip)); ?>"
            <?php foreach ($texts as $name => $text) { ?> data-text-<?php echo esc_attr($name); ?>="<?php echo esc_attr($text); ?>"<?php } ?>>
            <?php get_template_part("template-parts/media/show"); ?>
            <div class="media-evening__form" data-media-choose>
                <p class="media-field"><label for="media-from"><?php esc_html_e("Start", "djs-wallstreet-pro"); ?></label><input type="time" id="media-from" value="20:15" step="300"></p>
                <div class="media-field" role="group" aria-labelledby="media-span"><span id="media-span"><?php esc_html_e("Time at hand", "djs-wallstreet-pro"); ?></span>
                    <span class="catalog-chips"><?php foreach ($spans as $minutes => $label) { ?><button type="button" class="catalog-chip" data-media-span="<?php echo (int) $minutes; ?>" aria-pressed="<?php echo $minutes === 120 ? "true" : "false"; ?>"><?php echo esc_html($label); ?></button><?php } ?></span></div>
                <button type="button" class="btn btn-primary btn-sm media-mix" data-media-mix><?php esc_html_e("Shuffle", "djs-wallstreet-pro"); ?></button>
                <div class="media-field media-field--wide" role="group" aria-labelledby="media-topics"><span id="media-topics"><?php esc_html_e("Topics", "djs-wallstreet-pro"); ?></span>
                    <span class="catalog-chips"><?php foreach ($topics as $group) { ?><button type="button" class="catalog-chip" data-media-topic="<?php echo esc_attr((string) $group["slug"]); ?>" aria-pressed="<?php echo $group["slug"] === $topic ? "true" : "false"; ?>"><?php echo esc_html((string) $group["name"]); ?></button><?php } ?></span></div>
            </div>
            <div class="media-days" data-media-days aria-live="polite"></div>
        </div>
    </div>
</article>
<template data-media-player-template><?php get_template_part("template-parts/media/player", null, ["url" => "https://www.youtube-nocookie.com/embed/", "title" => "", "page" => "", "kind" => "wide"]); ?></template>
