<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : sounds.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tonaufnahmen zum Antippen, nach Thema; lange Aufnahmen bekommen eine doppelt breite Taste. Zitate aus Film und
 * Fernsehen (Themen dieser Art, Post-Types ab 1.31.0) stehen als eigenes Brett darunter, jedes mit seinem Film. Mehrere
 * koennen gleichzeitig laufen (media.js); ohne Skript fuehrt jede zu ihrer Seite mit dem Abspieler des Browsers.
 * Herunterladen bietet die Seite nicht an. $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$sounds = djs_media_kind_entries("sounds", (string) ($args["topic"] ?? ""));
$quotes = array_values(array_filter($sounds, static fn(array $entry): bool => !empty($entry["quote"])));
$groups = djs_media_by_topic(array_values(array_filter($sounds, static fn(array $entry): bool => empty($entry["quote"]))));
usort($quotes, static fn(array $a, array $b): int => strnatcasecmp((string) $a["title"], (string) $b["title"])); ?>
<article class="entry entry--page surface-card">
    <div class="entry__body media-sounds" data-media-sounds>
        <p class="media-sounds__stop" data-script-only><button type="button" class="media-link" data-media-quiet disabled><span class="material-icons" aria-hidden="true">stop_circle</span><?php esc_html_e("Stop all", "djs-wallstreet-pro"); ?></button></p>
        <?php foreach ($groups as $group) {
            $title_id = "media-sounds-" . $group["slug"]; ?>
            <section aria-labelledby="<?php echo esc_attr($title_id); ?>">
                <h2 class="media-sounds__title" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html((string) $group["name"]); ?> <span class="media-sounds__count"><?php
                    /* translators: %s: number of recordings */
                    echo esc_html(sprintf(_n("%s recording", "%s recordings", count($group["entries"]), "djs-wallstreet-pro"), number_format_i18n(count($group["entries"])))); ?></span></h2>
                <ul class="media-pads">
                    <?php foreach ($group["entries"] as $entry) {
                        get_template_part("template-parts/media/pad", null, ["entry" => $entry]);
                    } ?>
                </ul>
            </section>
        <?php }
        if ($quotes) { ?>
            <section class="media-quotes" aria-labelledby="media-quotes-title">
                <div class="media-quotes__head">
                    <h2 class="media-sounds__title" id="media-quotes-title"><?php esc_html_e("Film and television", "djs-wallstreet-pro"); ?> <span class="media-sounds__count"><?php
                        /* translators: %s: number of quotes from films and series */
                        echo esc_html(sprintf(_n("%s quote", "%s quotes", count($quotes), "djs-wallstreet-pro"), number_format_i18n(count($quotes)))); ?></span></h2>
                    <p class="media-quotes__note"><?php esc_html_e("Only to listen. The rights belong to the films and broadcasters.", "djs-wallstreet-pro"); ?></p>
                </div>
                <ul class="media-pads media-pads--quotes">
                    <?php foreach ($quotes as $entry) {
                        get_template_part("template-parts/media/pad", null, ["entry" => $entry, "quote" => true]);
                    } ?>
                </ul>
            </section>
        <?php } ?>
    </div>
</article>
