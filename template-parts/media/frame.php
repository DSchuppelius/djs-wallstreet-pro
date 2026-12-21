<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : frame.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein eigenes Video als Bild auf dem Filmstreifen: unter der Leinwand (own.php) und unter "Passt dazu" (related.php).
 * Eigene Dateien zeigen ein Standbild; ein Video des eigenen Kanals laedt erst nach der Einwilligung und zeigt keins.
 * $args: entry, strip (true: auf dem Streifen, media.js legt es auf die Leinwand), current (liegt gerade auf).
 */
defined("ABSPATH") || exit;

$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
$file  = (string) ($entry["file"] ?? ""); ?>
<a class="media-frame<?php echo $file === "" ? " media-frame--channel" : ""; ?>" href="<?php echo esc_url((string) $entry["url"]); ?>"<?php
    if (!empty($args["strip"])) { ?> data-media-frame data-media="<?php echo esc_attr(djs_media_key($entry)); ?>"<?php echo !empty($args["current"]) ? ' aria-current="true"' : "";
    } ?>>
    <span class="media-frame__pic"><?php if ($file !== "") { ?><video muted playsinline preload="metadata" src="<?php echo esc_url($file . "#t=0.5"); ?>" tabindex="-1" aria-hidden="true"></video><?php } else { ?><span class="material-icons" aria-hidden="true">smart_display</span><?php } ?></span>
    <span class="media-frame__title"><?php echo esc_html((string) $entry["title"]); ?></span>
    <span class="media-frame__length"><?php echo esc_html($file !== "" ? djs_media_length($entry) : (string) $entry["sender"]); ?></span>
</a>
