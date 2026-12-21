<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : music.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Musik: oben der Plattenteller mit der aufgelegten Platte (zuerst die neueste), darunter je Thema ein Regal mit
 * Kisten (Unterthemen), darin die Platten als Ruecken. Antippen legt eine auf (media.js); der Player von Spotify oder
 * YouTube laedt erst auf Knopfdruck, eigene Mixe spielen gleich. Ohne Skript fuehrt jeder Ruecken zur Seite der Platte.
 * Eintraege anderer Seiten des Netzwerks nennen ihre Herkunft. $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$entries = djs_media_kind_entries("music", (string) ($args["topic"] ?? ""));
$shelves = djs_media_crates($entries);
if (!$shelves) {
    return;
}
// Die neueste Platte liegt zuerst auf
$records = djs_media_records($shelves);
$deck    = $records[djs_media_key($entries[0])]; ?>
<article class="entry entry--page surface-card">
    <div class="entry__body media-music" data-media-music>
        <div class="media-deck" data-media-deck>
            <span class="media-sleeve" data-media-sleeve style="--hue:<?php echo (int) $deck["hue"]; ?>;--l:<?php echo (int) $deck["light"]; ?>%">
                <span class="media-sleeve__series" data-fill="crate"><?php echo esc_html($deck["crate"]); ?></span>
                <span class="media-sleeve__big" data-fill="big"><?php echo esc_html($deck["big"]); ?></span>
                <span class="media-sleeve__name" data-fill="sleeve"><?php echo esc_html($deck["big"] === "" ? $deck["name"] : ""); ?></span>
            </span>
            <div class="media-deck__body">
                <span class="media-deck__label"><?php esc_html_e("On the turntable", "djs-wallstreet-pro"); ?></span>
                <h2 class="media-deck__title" data-fill="title" tabindex="-1"><?php echo esc_html($deck["title"]); ?></h2>
                <p class="media-deck__line" data-fill="line"><?php echo esc_html($deck["line"]); ?></p>
                <p class="media-deck__from" data-fill="from"<?php echo $deck["from"] === "" ? " hidden" : ""; ?>><?php
                    /* translators: %s: domain of another website, e.g. "my-velo.net" */
                    echo esc_html(sprintf(__("From %s", "djs-wallstreet-pro"), $deck["from"])); ?></p>
                <div class="media-deck__screen" data-media-screen>
                    <?php if ($deck["play"] !== "") {
                        get_template_part("template-parts/media/player", null, ["url" => $deck["play"], "title" => $deck["title"], "page" => $deck["url"], "kind" => $deck["list"] ? "list" : "wide", "key" => $deck["key"]]);
                    } elseif ($deck["file"] !== "") { ?>
                        <audio controls preload="none" src="<?php echo esc_url($deck["file"]); ?>"></audio>
                    <?php } ?>
                </div>
                <p class="media-deck__links"><a class="media-link" href="<?php echo esc_url($deck["url"]); ?>" data-fill="url"><span class="material-icons" aria-hidden="true">arrow_forward</span><?php esc_html_e("To the page of the playlist", "djs-wallstreet-pro"); ?></a><?php
                    // Der Spenden-Abschnitt steht unter allen Kisten, am Handy weit unten: hier der Weg dorthin
                    if (djs_support_shown("media", "music")) { ?><a class="media-link" href="#support-box"><span class="material-icons" aria-hidden="true">volunteer_activism</span><?php esc_html_e("Say thank you", "djs-wallstreet-pro"); ?></a><?php } ?></p>
            </div>
        </div>
        <?php foreach ($shelves as $s => $shelf) {
            $title_id = "media-shelf-" . $s;
            // Ein Thema ohne Unterthemen ist Regal und Kiste zugleich: Der Name steht dann nur an der Kiste
            $solo = count($shelf["crates"]) === 1 && $shelf["crates"][0]["slug"] === $shelf["slug"]; ?>
            <section class="media-records" aria-labelledby="<?php echo esc_attr($title_id); ?>">
                <h2 class="media-records__title<?php echo $solo ? " screen-reader-text" : ""; ?>" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html($shelf["name"]); ?></h2>
                <div class="media-crates">
                    <?php foreach ($shelf["crates"] as $crate) { ?>
                        <div class="media-crate" style="--hue:<?php echo (int) $crate["hue"]; ?>;--n:<?php echo count($crate["entries"]); ?>">
                            <div class="media-crate__head">
                                <h3 class="media-crate__name"><?php echo esc_html($crate["name"]); ?></h3>
                                <span class="media-crate__count"><?php
                                    /* translators: %s: number of playlists or sets in a crate */
                                    echo esc_html(sprintf(_n("%s record", "%s records", count($crate["entries"]), "djs-wallstreet-pro"), number_format_i18n(count($crate["entries"])))); ?></span>
                            </div>
                            <ul class="media-crate__row">
                                <?php foreach ($crate["entries"] as $entry) {
                                    $record = $records[djs_media_key($entry)]; ?>
                                    <li><a class="media-record" href="<?php echo esc_url($record["url"]); ?>" style="--l:<?php echo (int) $record["light"]; ?>%;--j:<?php echo (int) $record["lift"]; ?>px" title="<?php echo esc_attr($record["title"]); ?>"
                                        <?php echo $record["key"] === $deck["key"] ? 'aria-current="true"' : ""; ?>
                                        <?php foreach (["key", "title", "crate", "name", "big", "line", "play", "file", "from"] as $field) { ?> data-<?php echo esc_attr($field); ?>="<?php echo esc_attr((string) $record[$field]); ?>"<?php } ?>
                                        data-list="<?php echo $record["list"] ? "1" : "0"; ?>" data-hue="<?php echo (int) $crate["hue"]; ?>" data-light="<?php echo (int) $record["light"]; ?>" data-media-record><span><?php echo esc_html($record["spine"]); ?></span></a></li>
                                <?php } ?>
                            </ul>
                            <div class="media-crate__foot"><span><?php echo esc_html($crate["years"]); ?></span><span><?php echo esc_html($crate["service"]); ?></span></div>
                        </div>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>
    </div>
</article>
<template data-media-player-template><?php get_template_part("template-parts/media/player", null, ["url" => "https://open.spotify.com/embed/", "title" => "", "page" => "", "kind" => "list"]); ?></template>
<template data-media-from-text><?php
    /* translators: %s: domain of another website, e.g. "my-velo.net" */
    echo esc_html(__("From %s", "djs-wallstreet-pro")); ?></template>
