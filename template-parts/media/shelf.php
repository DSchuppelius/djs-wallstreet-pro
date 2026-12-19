<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : shelf.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Regal: ein Brett je Thema, die groessten zuerst; die uebrigen stehen mit ?all=1 da (media.js holt sie, ohne neu zu
 * laden). Jeder Ruecken ist der Link auf die Seite des Videos - mit Skript zeigt er zuerst die Huelle unter dem Brett.
 * $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$topic  = (string) ($args["topic"] ?? "");
$boards = djs_media_boards($topic);
$total  = count($boards);
$more   = $topic === "" && $total > DJS_MEDIA_BOARDS && djs_request_text(DJS_MEDIA_ALL_VAR) === "";
$shown  = $more ? array_slice($boards, 0, DJS_MEDIA_BOARDS) : $boards; ?>
<div class="media-case" data-media-shelf data-source="<?php echo esc_url(djs_media_pages()->suggest_url()); ?>" data-text-keep="<?php esc_attr_e("saved", "djs-wallstreet-pro"); ?>" data-text-seen="<?php esc_attr_e("watched", "djs-wallstreet-pro"); ?>">
    <?php foreach ($shown as $board) {
        $title_id = "media-board-" . $board["slug"]; ?>
        <section class="media-board" aria-labelledby="<?php echo esc_attr($title_id); ?>">
            <div class="media-plank">
                <h2 class="media-plank__title" id="<?php echo esc_attr($title_id); ?>"><?php if ($topic === "") { ?><a href="<?php echo esc_url(djs_media_view_url(djs_media_default_view(), $board["slug"])); ?>"><?php echo esc_html($board["name"]); ?></a><?php } else { echo esc_html($board["name"]); } ?></h2>
                <p class="media-plank__count"><?php echo esc_html(djs_media_count($board["entries"])); ?></p>
                <div class="media-plank__move" data-script-only>
                    <button type="button" class="media-plank__button" data-media-move="-1" aria-label="<?php esc_attr_e("Scroll back", "djs-wallstreet-pro"); ?>"><span class="material-icons" aria-hidden="true">chevron_left</span></button>
                    <button type="button" class="media-plank__button" data-media-move="1" aria-label="<?php esc_attr_e("Scroll on", "djs-wallstreet-pro"); ?>"><span class="material-icons" aria-hidden="true">chevron_right</span></button>
                </div>
            </div>
            <ul class="media-row" data-media-row>
                <?php foreach ($board["entries"] as $entry) {
                    echo djs_media_spine($entry); // maskiert
                }
                if ($board["gone"]) { ?>
                    <li><a class="media-gap" href="<?php echo esc_url(djs_media_view_url("catalog", $board["slug"], DJS_MEDIA_GONE_VAR)); ?>"><?php
                        /* translators: %s: number of videos, in large type */
                        echo sprintf(esc_html(_n("%s video no longer exists. See which", "%s videos no longer exist. See which", $board["gone"], "djs-wallstreet-pro")), "<strong>" . esc_html(number_format_i18n($board["gone"])) . "</strong>"); ?></a></li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>
</div>
<?php if ($more) { ?>
    <p class="media-more"><a class="btn btn-primary btn-sm" data-media-all href="<?php echo esc_url(djs_media_view_url("shelf", "", DJS_MEDIA_ALL_VAR)); ?>"><?php
        /* translators: %s: number of topics */
        echo esc_html(sprintf(__("Show all %s topics", "djs-wallstreet-pro"), number_format_i18n($total))); ?></a></p>
<?php }
get_template_part("template-parts/media/cover");
