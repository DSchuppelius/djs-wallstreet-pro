<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : collections.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Die anderen Sammlungen einer Art unter der Seite einer einzelnen: Kisten mit Playlists, Gruppen der Filmtipps, Themen
 * der Geraeusche, je mit ihrer Zahl. $args: groups (je "slug", "name", "entries"), kind, topic (Kurzname der gezeigten).
 */
defined("ABSPATH") || exit;

$kinds  = djs_media_page_kinds();
$others = array_filter((array) ($args["groups"] ?? []), static fn(array $group): bool => $group["slug"] !== ($args["topic"] ?? "") && ($kinds[$group["slug"]] ?? "") === ($args["kind"] ?? ""));
if (!$others) {
    return;
} ?>
<nav class="media-others" aria-labelledby="media-others-title">
    <h2 class="media-records__title" id="media-others-title"><?php esc_html_e("More collections", "djs-wallstreet-pro"); ?></h2>
    <div class="catalog-chips media-jumps">
        <?php foreach ($others as $group) { ?>
            <a class="catalog-chip" href="<?php echo esc_url(djs_media_archive_url(rawurlencode((string) $group["slug"]))); ?>"><?php echo esc_html((string) $group["name"]); ?> <span class="media-jumps__count"><?php echo esc_html(number_format_i18n(count($group["entries"]))); ?></span></a>
        <?php } ?>
    </div>
</nav>
