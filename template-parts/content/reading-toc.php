<?php
/*
 * Created on   : Thu Dec 24 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : reading-toc.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Leseansicht: Inhaltsverzeichnis eines Beitrags am Anfang der Seitenspalte (functions/theme/reading.php).
 * Die Flaeche reicht bis zu den Widgets, das Verzeichnis darin laeuft beim Lesen mit. assets/js/reading.js
 * hakt erledigte Abschnitte ab, hebt den aktuellen hervor (aria-current) und zeigt, wie viel gelesen ist;
 * ohne Skript bleiben die Verweise und die Lesezeit.
 * $args: toc (['id' => ..., 'text' => ...]), post.
 */
defined("ABSPATH") || exit;

$toc  = (array) ($args["toc"] ?? []);
$post = $args["post"] ?? null;
if (!$toc || !$post instanceof WP_Post) {
    return;
}
$info = djs_reading_info($post); ?>
<div class="sidebar-section reading-side">
    <nav class="reading-toc" aria-labelledby="reading-toc-title" data-reading-toc>
        <h2 class="reading-toc__title" id="reading-toc-title"><span class="material-icons" aria-hidden="true">toc</span><?php esc_html_e("Contents", "djs-wallstreet-pro"); ?></h2>
        <ol class="reading-toc__list">
            <?php foreach ($toc as $n => $entry) { ?>
                <li><a class="reading-toc__link" href="<?php echo esc_attr("#" . $entry["id"]); ?>"><span class="reading-toc__mark" aria-hidden="true"><span class="reading-toc__num"><?php echo esc_html(number_format_i18n($n + 1)); ?></span><span class="material-icons reading-toc__check">check</span></span><span class="reading-toc__text"><?php echo esc_html($entry["text"]); ?></span></a></li>
            <?php } ?>
        </ol>
        <p class="reading-toc__foot">
            <span><?php
                /* translators: %s: reading time in minutes */
                echo esc_html(sprintf(_n("%s min", "%s min", $info["minutes"], "djs-wallstreet-pro"), number_format_i18n($info["minutes"]))); ?></span>
            <span data-reading-progress data-script-only data-text="<?php
                /* translators: %s: share of the post already read, e.g. "53 %" */
                esc_attr_e("%s read", "djs-wallstreet-pro"); ?>"></span>
        </p>
    </nav>
</div>
