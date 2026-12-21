<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : sounds.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tonaufnahmen zum Antippen, nach Thema; lange Aufnahmen bekommen eine doppelt breite Taste. Mehrere koennen
 * gleichzeitig laufen (media.js); ohne Skript fuehrt jede zu ihrer Seite mit dem Abspieler des Browsers. Zitate aus Film
 * und Fernsehen (Themen dieser Art, Post-Types ab 1.31.0) stehen als eigenes Brett darunter (quotes.php). Eine Leiste
 * oben fuehrt zu den Gruppen. Herunterladen bietet die Seite nicht an. $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$topic  = (string) ($args["topic"] ?? "");
$sounds = djs_media_kind_entries("sounds", $topic);
$kinds  = djs_media_page_kinds();
$quotes = array_values(array_filter($sounds, static fn(array $entry): bool => !empty($entry["quote"])));
$groups = djs_media_by_topic(array_values(array_filter($sounds, static fn(array $entry): bool => empty($entry["quote"]))));
usort($quotes, static fn(array $a, array $b): int => strnatcasecmp((string) $a["title"], (string) $b["title"]));

// Leiste: Sprungmarke => [Name, Zahl]
$jumps = [];
foreach ($groups as $group) {
    $jumps["media-sounds-" . $group["slug"]] = [(string) $group["name"], count($group["entries"])];
}
if ($quotes) {
    $jumps["media-quotes-title"] = [(string) $quotes[0]["area"]["name"], count($quotes)];
} ?>
<article class="entry entry--page surface-card">
    <div class="entry__body media-sounds" data-media-sounds>
        <?php if (count($jumps) > 1 || $groups) { ?>
            <div class="media-bar media-bar--jumps">
                <?php if (count($jumps) > 1) { ?>
                    <nav class="catalog-chips media-jumps" aria-label="<?php esc_attr_e("On this page", "djs-wallstreet-pro"); ?>">
                        <?php foreach ($jumps as $id => [$name, $count]) { ?>
                            <a class="catalog-chip" href="#<?php echo esc_attr($id); ?>"><?php echo esc_html($name); ?> <span class="media-jumps__count"><?php echo esc_html(number_format_i18n($count)); ?></span></a>
                        <?php } ?>
                    </nav>
                <?php }
                if ($groups) { ?>
                    <button type="button" class="media-link" data-media-quiet data-script-only disabled><span class="material-icons" aria-hidden="true">stop_circle</span><?php esc_html_e("Stop all", "djs-wallstreet-pro"); ?></button>
                <?php } ?>
            </div>
        <?php }
        foreach ($groups as $group) {
            $title_id = "media-sounds-" . $group["slug"]; ?>
            <section aria-labelledby="<?php echo esc_attr($title_id); ?>">
                <h2 class="media-sounds__title" id="<?php echo esc_attr($title_id); ?>"><?php echo djs_media_collection_link($group, "sounds", $kinds, $topic); // maskiert ?> <span class="media-sounds__count"><?php
                    /* translators: %s: number of recordings */
                    echo esc_html(sprintf(_n("%s recording", "%s recordings", count($group["entries"]), "djs-wallstreet-pro"), number_format_i18n(count($group["entries"])))); ?></span></h2>
                <ul class="media-pads">
                    <?php foreach ($group["entries"] as $entry) {
                        get_template_part("template-parts/media/pad", null, ["entry" => $entry]);
                    } ?>
                </ul>
            </section>
        <?php }
        if ($quotes) {
            get_template_part("template-parts/media/quotes", null, ["quotes" => $quotes, "kinds" => $kinds, "topic" => $topic]);
        }
        if ($topic !== "") {
            get_template_part("template-parts/media/collections", null, ["groups" => djs_media_by_topic(djs_media_kind_entries("sounds")), "kind" => "sounds", "topic" => $topic]);
        } ?>
    </div>
</article>
<template data-media-pad-mark><span class="media-pad__marks" data-media-marks=""><button type="button" class="media-pad__keep" data-media-mark="keep" aria-pressed="false" aria-label="<?php
    /* translators: %s: title of a recording or quote */
    esc_attr_e("Save for later: %s", "djs-wallstreet-pro"); ?>"><span class="media-band" aria-hidden="true"></span></button></span></template>
