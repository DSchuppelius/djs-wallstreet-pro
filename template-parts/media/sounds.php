<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : sounds.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tonaufnahmen zum Antippen, nach Thema. Mehrere koennen gleichzeitig laufen (media.js); ohne Skript fuehrt jede zu ihrer
 * Seite mit dem Abspieler des Browsers. $args: topic (Kurzname, "" = alle).
 */
defined("ABSPATH") || exit;

$groups = djs_media_by_topic(djs_media_of_topic(djs_media_sounds(), (string) ($args["topic"] ?? ""))); ?>
<article class="entry entry--page surface-card">
    <div class="entry__body media-sounds" data-media-sounds>
        <p class="media-sounds__stop" data-script-only><button type="button" class="media-link" data-media-quiet disabled><span class="material-icons" aria-hidden="true">stop_circle</span><?php esc_html_e("Stop all", "djs-wallstreet-pro"); ?></button></p>
        <?php foreach ($groups as $group) {
            $title_id = "media-sounds-" . $group["slug"]; ?>
            <section aria-labelledby="<?php echo esc_attr($title_id); ?>">
                <h2 class="media-sounds__title" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html((string) $group["name"]); ?></h2>
                <ul class="media-pads">
                    <?php foreach ($group["entries"] as $entry) {
                        get_template_part("template-parts/media/pad", null, ["entry" => $entry]);
                    } ?>
                </ul>
            </section>
        <?php } ?>
    </div>
</article>
