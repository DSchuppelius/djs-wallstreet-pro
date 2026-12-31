<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : sleeve.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Eine Platte in ihrer Huelle als Link auf ihre Seite, die Platte schaut heraus (unter "Passt dazu", related.php). In
 * einer Sammlung (collection.php) legt Antippen sie auf.
 * $args: record (djs_media_record), deck (nur in einer Sammlung: Liegt sie gerade auf?).
 */
defined("ABSPATH") || exit;

$record = $args["record"] ?? null;
if (!is_array($record)) {
    return;
} ?>
<a class="media-disc" href="<?php echo esc_url($record["url"]); ?>" style="--hue:<?php echo (int) $record["hue"]; ?>;--s:<?php echo (int) $record["sat"]; ?>%;--l:<?php echo (int) $record["light"]; ?>%"<?php if (isset($args["deck"])) { echo ($args["deck"] ? ' aria-current="true" ' : " ") . djs_media_record_data($record); /* maskiert */ } ?>>
    <span class="media-sleeve" aria-hidden="true">
        <span class="media-sleeve__series"><?php echo esc_html($record["crate"]); ?></span>
        <span class="media-sleeve__big"><?php echo esc_html($record["big"]); ?></span>
        <span class="media-sleeve__name"><?php echo esc_html($record["big"] === "" ? $record["name"] : ""); ?></span>
    </span>
    <span class="screen-reader-text"><?php echo esc_html($record["title"]); ?></span>
</a>
