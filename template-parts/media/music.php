<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : music.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Musik: oben der Plattenteller mit der aufgelegten Platte (zuerst die neueste), darunter alle Platten in Kisten
 * (crates.php), auf der Seite einer einzelnen Sammlung jede in ihrer Huelle (collection.php). Antippen legt eine auf
 * (media.js); der Player von Spotify oder YouTube laedt erst auf Knopfdruck, eigene Mixe spielen gleich. Ohne Skript
 * fuehrt jede Platte zu ihrer Seite. Gemerkte tragen ein gelbes Band; der Schalter darueber zeigt nur sie.
 * Eintraege anderer Seiten des Netzwerks nennen ihre Herkunft. $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$topic   = (string) ($args["topic"] ?? "");
$entries = djs_media_kind_entries("music", $topic);
$shelves = djs_media_crates($entries);
if (!$shelves) {
    return;
}
// Die neueste Platte liegt zuerst auf
$records = djs_media_records($shelves);
$deck    = $records[djs_media_key($entries[0])];
$alone   = $topic !== "" && count($shelves) === 1 && count($shelves[0]["crates"]) === 1; ?>
<article class="entry entry--page surface-card">
    <div class="entry__body media-wall-box media-music" data-media-music>
        <div class="media-deck" data-media-deck>
            <span class="media-sleeve" data-media-sleeve style="--hue:<?php echo (int) $deck["hue"]; ?>;--s:<?php echo (int) $deck["sat"]; ?>%;--l:<?php echo (int) $deck["light"]; ?>%">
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
                <p class="media-deck__links"><?php get_template_part("template-parts/media/marks", null, ["key" => $deck["key"], "seen" => false]); ?><a class="media-link" href="<?php echo esc_url($deck["url"]); ?>" data-fill="url"><span class="material-icons" aria-hidden="true">arrow_forward</span><?php esc_html_e("To the page of the playlist", "djs-wallstreet-pro"); ?></a><?php
                    // Der Spenden-Abschnitt steht unter allen Kisten, am Handy weit unten: hier der Weg dorthin
                    if (djs_support_shown("media", "music")) { ?><a class="media-link" href="#support-box"><span class="material-icons" aria-hidden="true">volunteer_activism</span><?php esc_html_e("Say thank you", "djs-wallstreet-pro"); ?></a><?php } ?></p>
            </div>
        </div>
        <div class="media-bar">
            <?php // Auf der Seite einer Sammlung steht die Zahl schon auf ihrer Karte ?>
            <p class="media-bar__note"><?php echo esc_html($alone ? __("Tap a sleeve to play it above.", "djs-wallstreet-pro") : djs_media_kind_note("music", $entries)); ?></p>
            <?php get_template_part("template-parts/media/kept", null, ["entries" => $entries]); ?>
        </div>
        <?php get_template_part("template-parts/media/" . ($alone ? "collection" : "crates"), null, ["shelves" => $shelves, "records" => $records, "deck" => $deck["key"], "topic" => $topic]); ?>
    </div>
</article>
<template data-media-player-template><?php get_template_part("template-parts/media/player", null, ["url" => "https://open.spotify.com/embed/", "title" => "", "page" => "", "kind" => "list"]); ?></template>
<template data-media-from-text><?php
    /* translators: %s: domain of another website, e.g. "my-velo.net" */
    echo esc_html(__("From %s", "djs-wallstreet-pro")); ?></template>
