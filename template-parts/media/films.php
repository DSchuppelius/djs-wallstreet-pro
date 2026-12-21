<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : films.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Filmtipps: eine Wand aus Plakaten ohne Luecke, getrennt nach Thema bzw. Unterthema. Jede Gruppe beginnt mit ihrer
 * Karte; deren Breite rechnet djs_media_wall() fuer jede Spaltenzahl so, dass jede Reihe voll ist. Ein Plakat fuehrt zur
 * Seite des Films - mit Skript oeffnet es darunter Text und Trailer (media.js). $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$topic = (string) ($args["topic"] ?? "");
$films = djs_media_kind_entries("films", $topic);
$kinds = djs_media_page_kinds();
$wall  = djs_media_wall($films); ?>
<article class="entry entry--page surface-card">
    <div class="entry__body media-wall-box">
        <div class="media-bar">
            <p class="media-bar__note"><?php echo esc_html(djs_media_kind_note("films", $films)); ?></p>
            <?php get_template_part("template-parts/media/kept", null, ["entries" => $films]); ?>
        </div>
        <div class="media-wall" data-media-wall>
            <?php foreach ($wall as $n => $group) {
                $title_id = "media-wall-" . $n;
                $spans    = implode(";", array_map(static fn(int $cols, int $span): string => "--s" . $cols . ":" . $span, array_keys($group["spans"]), $group["spans"])); ?>
                <div class="media-wall__card media-ink-<?php echo (int) $group["ink"]; ?>" style="<?php echo esc_attr($spans); ?>">
                    <span class="media-wall__count" data-of="<?php echo esc_attr(djs_media_part_of(count($group["entries"]))); ?>"><?php
                        /* translators: %s: number of film tips */
                        echo esc_html(sprintf(_n("%s tip", "%s tips", count($group["entries"]), "djs-wallstreet-pro"), number_format_i18n(count($group["entries"])))); ?></span>
                    <h2 class="media-wall__name" id="<?php echo esc_attr($title_id); ?>"><?php
                        // Gibt es nur eine Gruppe, zeigte ihre Seite dasselbe
                        echo count($wall) > 1 ? djs_media_collection_link($group, "films", $kinds, $topic) : esc_html($group["name"]); // maskiert ?></h2>
                    <span class="media-wall__dots" aria-hidden="true"><?php echo str_repeat("<i></i>", min(24, count($group["entries"]))); ?></span>
                </div>
                <?php foreach ($group["entries"] as $entry) {
                    get_template_part("template-parts/media/poster", null, ["entry" => $entry, "name" => $group["name"], "ink" => $group["ink"], "title_id" => $title_id]);
                }
            } ?>
        </div>
        <?php if ($topic !== "") {
            get_template_part("template-parts/media/collections", null, ["groups" => djs_media_film_groups(djs_media_kind_entries("films")), "kind" => "films", "topic" => $topic]);
        } ?>
    </div>
</article>
<template data-media-film-panel>
    <div class="media-film" role="region" aria-labelledby="media-film-title">
        <div class="media-film__screen" data-media-screen></div>
        <div class="media-film__body">
            <span class="media-film__group" data-fill="group"></span>
            <h3 class="media-film__title" id="media-film-title" tabindex="-1" data-fill="title"></h3>
            <p class="media-film__meta" data-fill="meta"></p>
            <p data-fill="text"></p>
            <p class="media-film__acts"><?php get_template_part("template-parts/media/marks"); ?>
                <a class="btn btn-primary btn-sm media-watch" data-fill="url"><?php esc_html_e("To the page of the film", "djs-wallstreet-pro"); ?></a>
                <button type="button" class="media-link" data-media-close><span class="material-icons" aria-hidden="true">close</span><?php esc_html_e("Close", "djs-wallstreet-pro"); ?></button></p>
        </div>
    </div>
</template>
<template data-media-player-template><?php get_template_part("template-parts/media/player", null, ["url" => "https://www.youtube-nocookie.com/embed/", "title" => "", "page" => "", "kind" => "wide"]); ?></template>
