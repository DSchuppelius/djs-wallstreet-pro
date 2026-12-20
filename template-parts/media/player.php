<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : player.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Platz fuer einen Player von aussen (Trailer, Playlist, Video eines eigenen Kanals): Er laedt erst auf Knopfdruck und,
 * wenn DJS-Wallstreet-Pro Extensions es verlangt, erst nach der Einwilligung - sie gilt dann fuer die ganze Website, und
 * jeder Player steht danach gleich da, ohne Knopf. media.js setzt den Player ein. Ohne Skript fuehrt der Link zur Seite des Eintrags, dort steht er im Text.
 * $args: url (Adresse des Players), title (Titel fuer Screenreader), page (Seite des Eintrags), kind ("wide": 16:9,
 * "list": Playlist), key (Schluessel des Eintrags: Nach dem Neuladen der Einwilligung laedt dieser Player gleich).
 */
defined("ABSPATH") || exit;

$url = (string) ($args["url"] ?? "");
if ($url === "") {
    return;
}
$kind    = ($args["kind"] ?? "") === "list" ? "list" : "wide";
$host    = djs_media_player_host($url);
$consent = djs_media_needs_consent(); ?>
<div class="media-player media-player--<?php echo esc_attr($kind); ?>" data-media-player="<?php echo esc_url($url); ?>" data-title="<?php echo esc_attr((string) ($args["title"] ?? "")); ?>" data-key="<?php echo esc_attr((string) ($args["key"] ?? "")); ?>" data-consent="<?php echo $consent ? "1" : "0"; ?>">
    <span class="material-icons media-player__icon" aria-hidden="true"><?php echo $kind === "list" ? "queue_music" : "smart_display"; ?></span>
    <p class="media-player__note"><?php
        $name = '<span data-media-host>' . esc_html($host) . "</span>";
        if ($consent) { ?><span data-media-ask><?php
            /* translators: %s: name of a provider, e.g. "YouTube" or "Spotify" */
            echo sprintf(esc_html__("This comes from %s and only loads once you agree.", "djs-wallstreet-pro"), $name); ?></span><?php } ?><span data-media-open<?php echo $consent ? " hidden" : ""; ?>><?php
            /* translators: %s: name of a provider, e.g. "YouTube" or "Spotify" */
            echo sprintf(esc_html__("This comes from %s and loads when you start it.", "djs-wallstreet-pro"), $name); ?></span></p>
    <button type="button" class="btn btn-primary btn-sm media-player__load" data-media-load data-script-only
        data-text-play="<?php esc_attr_e("Play", "djs-wallstreet-pro"); ?>"><?php echo esc_html($consent ? djs_media_consent_label() : __("Play", "djs-wallstreet-pro")); ?></button>
    <noscript><p><a href="<?php echo esc_url((string) ($args["page"] ?? "")); ?>"><?php
        /* translators: %s: name of a provider, e.g. "YouTube" */
        echo esc_html(sprintf(__("Play on the page of the entry (%s)", "djs-wallstreet-pro"), $host)); ?></a></p></noscript>
</div>
