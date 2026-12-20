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

$wall = djs_media_wall(djs_media_kind_entries("films", (string) ($args["topic"] ?? ""))); ?>
<article class="entry entry--page surface-card">
    <div class="entry__body media-wall-box">
        <div class="media-wall" data-media-wall>
            <?php foreach ($wall as $n => $group) {
                $title_id = "media-wall-" . $n;
                $spans    = implode(";", array_map(static fn(int $cols, int $span): string => "--s" . $cols . ":" . $span, array_keys($group["spans"]), $group["spans"])); ?>
                <div class="media-wall__card media-ink-<?php echo (int) $group["ink"]; ?>" style="<?php echo esc_attr($spans); ?>">
                    <span class="media-wall__count"><?php
                        /* translators: %s: number of film tips */
                        echo esc_html(sprintf(_n("%s tip", "%s tips", count($group["entries"]), "djs-wallstreet-pro"), number_format_i18n(count($group["entries"])))); ?></span>
                    <h2 class="media-wall__name" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html($group["name"]); ?></h2>
                    <span class="media-wall__dots" aria-hidden="true"><?php echo str_repeat("<i></i>", min(24, count($group["entries"]))); ?></span>
                </div>
                <?php foreach ($group["entries"] as $entry) {
                    $title = (string) $entry["title"];
                    $year  = djs_media_year($entry);
                    /* translators: %s: year in which a film was recommended */
                    $tip   = $year !== "" ? sprintf(__("Tip %s", "djs-wallstreet-pro"), $year) : "";
                    $long  = mb_strlen($title) > 24; ?>
                    <a class="media-poster media-ink-<?php echo (int) $group["ink"]; ?>" href="<?php echo esc_url((string) $entry["url"]); ?>" aria-describedby="<?php echo esc_attr($title_id); ?>"
                        style="--fit:<?php echo esc_attr(djs_media_poster_fit($title)); ?><?php echo $long ? ";--max:1.375rem" : ""; ?>"
                        data-media-film="<?php echo esc_attr(djs_media_key($entry)); ?>"
                        data-group="<?php echo esc_attr($group["name"]); ?>"
                        data-meta="<?php echo esc_attr(implode(" · ", array_filter([djs_media_source($entry), djs_media_length($entry), $tip]))); ?>"
                        data-text="<?php echo esc_attr((string) $entry["text"]); ?>"
                        data-play="<?php echo esc_url((string) ($entry["play"] ?? "")); ?>">
                        <span class="media-poster__mark" aria-hidden="true"><?php echo esc_html($group["name"]); ?></span>
                        <span class="media-poster__title<?php echo preg_match('~\p{Ll}~u', $title) ? "" : " is-caps"; ?>"><?php echo esc_html($title); ?></span>
                        <span class="media-poster__foot"><span><?php echo esc_html($tip); ?></span><?php if (!empty($entry["play"])) { ?><span class="material-icons" aria-hidden="true">play_circle</span><?php } ?></span>
                    </a>
                <?php }
            } ?>
        </div>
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
            <p class="media-film__acts"><a class="btn btn-primary btn-sm media-watch" data-fill="url"><?php esc_html_e("To the page of the film", "djs-wallstreet-pro"); ?></a>
                <button type="button" class="media-link" data-media-close><span class="material-icons" aria-hidden="true">close</span><?php esc_html_e("Close", "djs-wallstreet-pro"); ?></button></p>
        </div>
    </div>
</template>
<template data-media-player-template><?php get_template_part("template-parts/media/player", null, ["url" => "https://www.youtube-nocookie.com/embed/", "title" => "", "page" => "", "kind" => "wide"]); ?></template>
