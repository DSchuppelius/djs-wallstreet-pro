<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : marks.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Merken und als gesehen abhaken (media.js). Beides bleibt im Browser des Besuchers; ohne Skript gibt es die Knoepfe nicht.
 * $args: key (Schluessel des Eintrags; leer in den Vorlagen fuer Huelle und Zeilen), short (nur Symbole, fuer Listen).
 */
defined("ABSPATH") || exit;

$key   = (string) ($args["key"] ?? "");
$short = !empty($args["short"]);
$marks = [
    "keep" => ["bookmark_border", "bookmark", __("Save for later", "djs-wallstreet-pro")],
    "seen" => ["radio_button_unchecked", "check_circle", __("Mark as watched", "djs-wallstreet-pro")],
]; ?>
<span class="media-marks" data-media-marks="<?php echo esc_attr($key); ?>" data-script-only>
    <?php foreach ($marks as $mark => [$off, $on, $label]) { ?>
        <button type="button" class="<?php echo $short ? "media-mark" : "media-link"; ?>" data-media-mark="<?php echo esc_attr($mark); ?>" aria-pressed="false"<?php if ($short) { ?> aria-label="<?php echo esc_attr($label); ?>" title="<?php echo esc_attr($label); ?>"<?php } ?>><span class="material-icons" aria-hidden="true" data-off="<?php echo esc_attr($off); ?>" data-on="<?php echo esc_attr($on); ?>"><?php echo esc_html($off); ?></span><?php if (!$short) { echo esc_html($label); } ?></button>
    <?php } ?>
</span>
