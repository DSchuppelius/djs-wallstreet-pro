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
 * Es laeuft beim Lesen mit; folgen Widgets, laufen sie unter ihm durch (style-options.css). Unterueberschriften
 * stehen eingerueckt in einer Liste unter ihrer Ueberschrift, nur die oberste Ebene ist nummeriert. Das Symbol vor
 * dem Titel folgt der Stil-Einstellung "Symbole in der Seitenspalte" wie die der Widgets (widget-icons.php).
 * assets/js/reading.js hakt erledigte Abschnitte ab, hebt den aktuellen hervor (aria-current) und zeigt, wie
 * viel gelesen ist; ohne Skript bleiben die Verweise und die Lesezeit.
 * $args: toc (['id' => ..., 'text' => ..., 'level' => 2..6]), post.
 */
defined("ABSPATH") || exit;

$toc  = (array) ($args["toc"] ?? []);
$post = $args["post"] ?? null;
if (!$toc || !$post instanceof WP_Post) {
    return;
}
$info   = djs_reading_info($post);
$depths = djs_reading_depths($toc);
$number = 0;
$before = 0; ?>
<div class="sidebar-section reading-side">
    <nav class="reading-toc" aria-labelledby="reading-toc-title" data-reading-toc>
        <h2 class="reading-toc__title" id="reading-toc-title"><?php if (djs_widget_icons_enabled()) { ?><span class="material-icons widget-icon" aria-hidden="true">toc</span><?php } ?><?php esc_html_e("Contents", "djs-wallstreet-pro"); ?></h2>
        <ol class="reading-toc__list">
            <?php foreach (array_values($toc) as $n => $entry) {
                $depth = $depths[$n];
                // Tiefer: Liste im offenen Eintrag. Gleich oder hoeher: Eintrag schliessen, dazu je Stufe Liste und Eintrag darueber.
                if ($n > 0) {
                    echo $depth > $before ? '<ol class="reading-toc__sub">' : "</li>" . str_repeat("</ol></li>", $before - $depth);
                }
                $before = $depth; ?>
                <li><a class="reading-toc__link" href="<?php echo esc_attr("#" . $entry["id"]); ?>"><span class="reading-toc__mark" aria-hidden="true"><?php if ($depth === 0) { ?><span class="reading-toc__num"><?php echo esc_html(number_format_i18n(++$number)); ?></span><?php } ?><span class="material-icons reading-toc__check">check</span></span><span class="reading-toc__text"><?php echo esc_html($entry["text"]); ?></span></a>
            <?php }
            echo "</li>" . str_repeat("</ol></li>", $before); ?>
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
