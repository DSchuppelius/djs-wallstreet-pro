<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : line.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Video als Zeile im Katalog: Titel, Thema, Sender, Frist, Laufzeit als Balken. Die data-Angaben liest
 * media.js zum Filtern und Sortieren; es setzt auch die Knoepfe fuer Merken und Gesehen dazu.
 * $args: entry (Eintrag aus djs_media_all), hidden (gehoert nicht zum gewaehlten Thema).
 */
defined("ABSPATH") || exit;

$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
$gone    = $entry["state"] === "gone";
$minutes = djs_media_minutes($entry);
$meta    = implode(" · ", array_filter([djs_media_topic_name($entry), djs_media_source($entry), djs_media_parts($entry), $gone ? "" : djs_media_until($entry), djs_tool_link_host((string) $entry["url"])])); ?>
<li class="media-line media-ink-<?php echo (int) djs_media_ink((string) $entry["source"]); ?><?php echo $gone ? " is-gone" : ""; ?>" data-media="<?php echo esc_attr(djs_media_key($entry)); ?>" data-topic="<?php echo esc_attr(implode(" ", djs_media_pages()->slugs($entry))); ?>" data-source="<?php echo esc_attr((string) $entry["source"]); ?>" data-minutes="<?php echo (int) $minutes; ?>"<?php if ($entry["until"] !== "") { ?> data-until="<?php echo esc_attr((string) $entry["until"]); ?>"<?php } ?><?php echo !empty($args["hidden"]) ? " hidden" : ""; ?>>
    <div>
        <h2 class="media-line__title"><a href="<?php echo esc_url((string) $entry["url"]); ?>"><?php echo esc_html((string) $entry["title"]); ?></a></h2>
        <p><?php echo esc_html($meta); ?></p>
    </div>
    <?php if ($gone) { ?>
        <p class="media-line__length"><?php esc_html_e("No longer available", "djs-wallstreet-pro"); ?></p>
    <?php } else { ?>
        <p class="media-line__length"><?php if ($minutes) { echo esc_html(djs_media_length($entry)); ?><span class="media-line__bar" aria-hidden="true"><i style="--p:<?php echo (int) min(100, round($minutes / 1.2)); ?>%"></i></span><?php } ?></p>
    <?php } ?>
</li>
