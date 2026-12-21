<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : own.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Eigene Videos: oben das gewaehlte auf der Leinwand, darunter alle als Filmstreifen, neueste zuerst - oder nach dem
 * Ort, wenn es mehr als einen gibt. Eigene Dateien laufen gleich, ohne Einwilligung - sie liegen auf dieser Website;
 * Videos eines eigenen Kanals erst danach. Ohne Skript fuehrt jedes Bild im Streifen zur Seite des Videos.
 * $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$videos = djs_media_kind_entries("own", (string) ($args["topic"] ?? ""));
if (!$videos) {
    return;
}
$places = array_unique(array_filter(array_map(static fn(array $entry): string => (string) ($entry["place"] ?? ""), $videos))); ?>
<article class="entry entry--page surface-card">
    <div class="entry__body media-reel" data-media-reel>
        <?php foreach ($videos as $n => $entry) {
            get_template_part("template-parts/media/stage", null, ["entry" => $entry, "first" => $n === 0]);
        } ?>
        <div class="media-bar">
        <?php if (count($places) > 1) { ?>
            <div class="catalog-chips" role="group" aria-label="<?php esc_attr_e("Order", "djs-wallstreet-pro"); ?>" data-script-only>
                <button type="button" class="catalog-chip" data-media-order="new" aria-pressed="true"><span class="material-icons" aria-hidden="true">schedule</span><?php esc_html_e("Newest first", "djs-wallstreet-pro"); ?></button>
                <button type="button" class="catalog-chip" data-media-order="place" aria-pressed="false"><span class="material-icons" aria-hidden="true">place</span><?php esc_html_e("By place", "djs-wallstreet-pro"); ?></button>
            </div>
        <?php } else { ?>
            <p class="media-bar__note"><?php echo esc_html(djs_media_kind_note("own", $videos)); ?></p>
        <?php }
        get_template_part("template-parts/media/kept", null, ["entries" => $videos]); ?>
        </div>
        <ul class="media-strip" aria-label="<?php esc_attr_e("All own videos", "djs-wallstreet-pro"); ?>">
            <?php foreach ($videos as $n => $entry) { ?>
                <li data-place="<?php echo esc_attr((string) ($entry["place"] ?? "")); ?>"><?php
                    get_template_part("template-parts/media/frame", null, ["entry" => $entry, "strip" => true, "current" => $n === 0]); ?></li>
            <?php } ?>
        </ul>
    </div>
</article>
