<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : poster.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Filmtipp als Plakat: an der Plakatwand (films.php) und unter "Passt dazu" (related.php).
 * $args: entry, name (Gruppe), ink (Farbe der Gruppe), title_id (nur an der Wand: Ueberschrift der Gruppe; media.js
 * oeffnet dann das Feld mit dem Trailer, sonst fuehrt das Plakat zur Seite des Tipps).
 */
defined("ABSPATH") || exit;

$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
$name  = (string) ($args["name"] ?? "");
$wall  = (string) ($args["title_id"] ?? "");
$title = (string) $entry["title"];
$year  = djs_media_year($entry);
/* translators: %s: year in which a film was recommended */
$tip   = $year !== "" ? sprintf(__("Tip %s", "djs-wallstreet-pro"), $year) : "";
$long  = mb_strlen($title) > 24; ?>
<a class="media-poster media-ink-<?php echo (int) ($args["ink"] ?? 0); ?>" href="<?php echo esc_url((string) $entry["url"]); ?>"
    style="--fit:<?php echo esc_attr(djs_media_poster_fit($title)); ?><?php echo $long ? ";--max:1.375rem" : ""; ?>"
    <?php if ($wall !== "") { ?>
        aria-describedby="<?php echo esc_attr($wall); ?>"
        data-media-film data-media="<?php echo esc_attr(djs_media_key($entry)); ?>"
        data-group="<?php echo esc_attr($name); ?>"
        data-meta="<?php echo esc_attr(implode(" · ", array_filter([djs_media_source($entry), djs_media_length($entry), $tip]))); ?>"
        data-text="<?php echo esc_attr((string) $entry["text"]); ?>"
        data-play="<?php echo esc_url((string) ($entry["play"] ?? "")); ?>"
    <?php } ?>>
    <span class="media-poster__mark" aria-hidden="true"><?php echo esc_html($name); ?></span>
    <span class="media-poster__title<?php echo preg_match('~\p{Ll}~u', $title) ? "" : " is-caps"; ?>"><?php echo esc_html($title); ?></span>
    <span class="media-poster__foot"><span><?php echo esc_html($tip); ?></span><?php if (!empty($entry["play"])) { ?><span class="material-icons" aria-hidden="true">play_circle</span><?php } ?></span>
</a>
