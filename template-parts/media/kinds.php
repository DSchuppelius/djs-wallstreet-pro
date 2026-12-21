<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : kinds.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Leiste der Arten oben auf jeder Seite der Mediathek: Sendungen, Filmtipps, Eigene Videos, Musik, Geraeusche - jede
 * mit Symbol, Namen und was darin steht, dazu am gelben Band, wie viel sich der Besucher davon gemerkt hat (media.js).
 * Nur Arten mit Eintraegen; gibt es nur eine, fehlt die Leiste.
 * $args: kind (die aufgerufene Art), topic (Kurzname eines Themas, "" = keins).
 */
defined("ABSPATH") || exit;

$kinds   = djs_media_kinds();
$current = (string) ($args["kind"] ?? "");
if (!$kinds) {
    return;
} ?>
<nav class="media-kinds" aria-label="<?php esc_attr_e("Kinds of media", "djs-wallstreet-pro"); ?>">
    <?php foreach ($kinds as $kind => $item) {
        $here = $kind === $current ? (($args["topic"] ?? "") === "" ? "page" : "true") : ""; ?>
        <a class="media-kind" href="<?php echo esc_url($item["url"]); ?>"<?php echo $here !== "" ? ' aria-current="' . esc_attr($here) . '"' : ""; ?>>
            <span class="material-icons" aria-hidden="true"><?php echo esc_html($item["icon"]); ?></span>
            <span class="media-kind__name"><?php echo esc_html($item["label"]); ?></span>
            <span class="media-kind__note"><?php echo esc_html($item["note"]); ?></span>
            <span class="media-kind__kept" data-media-kept="<?php echo esc_attr($item["keys"]); ?>" data-text="<?php
                /* translators: %s: number of entries a visitor has saved for later */
                esc_attr_e("%s saved", "djs-wallstreet-pro"); ?>" hidden></span>
        </a>
    <?php } ?>
</nav>
