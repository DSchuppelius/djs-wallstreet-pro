<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : show.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Leinwand des Abendprogramms (evening.php): der Player des laufenden Videos, darunter Titel und Bedienung, darunter das
 * Programm als Leiste - je laenger ein Video, desto breiter sein Feld. Nach einem Video folgt das naechste; das laesst sich
 * anhalten. Nur YouTube meldet, wann ein Video zu Ende ist. Bei den anderen zaehlt die Laufzeit, und es geht erst auf
 * Knopfdruck weiter. Verborgen, bis jemand startet; alles Bewegliche fuellt media.js (initShow).
 */
defined("ABSPATH") || exit;

$texts = [
    "now"    => __("Now", "djs-wallstreet-pro"),
    /* translators: 1: number of a part, 2: number of all */
    "part"   => __('%1$s of %2$s', "djs-wallstreet-pro"),
    /* translators: 1: number of a video, 2: number of all videos that belong together */
    "piece"  => __('Part %1$s of %2$s', "djs-wallstreet-pro"),
    /* translators: %s: title of a video */
    "next"   => __("Up next: %s", "djs-wallstreet-pro"),
    /* translators: %s: title of a video */
    "guess"  => __("Finished? Up next: %s", "djs-wallstreet-pro"),
    "last"   => __("That was your evening.", "djs-wallstreet-pro"),
    "broken" => __("This video cannot be played here.", "djs-wallstreet-pro"),
    "hold"   => __("Hold", "djs-wallstreet-pro"),
    "later"  => __("Not yet", "djs-wallstreet-pro"),
    /* translators: %s: time of day, e.g. "22:15" */
    "end"    => __("Ends at %s", "djs-wallstreet-pro"),
]; ?>
<section class="media-show" aria-labelledby="media-show-title" data-media-show hidden<?php foreach ($texts as $name => $text) { ?> data-text-<?php echo esc_attr($name); ?>="<?php echo esc_attr($text); ?>"<?php } ?>>
    <div class="media-show__screen" data-show="screen">
        <div class="media-show__player" data-show="player"></div>
        <div class="media-show__next" data-show="next" hidden>
            <p class="media-show__say" role="status" data-show="say"></p>
            <p class="media-show__count" aria-hidden="true" data-show="count"></p>
            <p class="media-show__acts">
                <button type="button" class="btn btn-primary btn-sm media-go" data-show-do="next"><?php esc_html_e("Play now", "djs-wallstreet-pro"); ?></button>
                <button type="button" class="catalog-chip" data-show-do="hold"></button>
                <button type="button" class="catalog-chip" data-show-do="end"><?php esc_html_e("End the programme", "djs-wallstreet-pro"); ?></button>
            </p>
        </div>
    </div>
    <div class="media-show__bar">
        <div class="media-show__now">
            <p class="media-show__kicker" data-show="part"></p>
            <h2 class="media-show__title" id="media-show-title" tabindex="-1" data-show="title"></h2>
            <p class="media-show__line" data-show="line"></p>
        </div>
        <div class="media-show__acts" role="group" aria-label="<?php esc_attr_e("Programme", "djs-wallstreet-pro"); ?>">
            <button type="button" class="catalog-chip" data-show-do="back"><span class="material-icons" aria-hidden="true">skip_previous</span><?php esc_html_e("Back", "djs-wallstreet-pro"); ?></button>
            <button type="button" class="catalog-chip" data-show-do="next"><span class="material-icons" aria-hidden="true">skip_next</span><?php esc_html_e("Next", "djs-wallstreet-pro"); ?></button>
            <button type="button" class="catalog-chip" data-show-do="full"><span class="material-icons" aria-hidden="true">fullscreen</span><?php esc_html_e("Full screen", "djs-wallstreet-pro"); ?></button>
            <button type="button" class="catalog-chip" data-show-do="end"><span class="material-icons" aria-hidden="true">close</span><?php echo esc_html_x("End", "programme", "djs-wallstreet-pro"); ?></button>
        </div>
    </div>
    <ol class="media-show__plan" data-show="plan"></ol>
    <div class="media-show__foot">
        <p class="media-show__end" data-show="end"></p>
        <p class="media-show__more"><?php get_template_part("template-parts/media/marks"); ?><a class="media-link" href="#" data-show="page"><span class="material-icons" aria-hidden="true">arrow_forward</span><?php esc_html_e("To the page of the video", "djs-wallstreet-pro"); ?></a></p>
    </div>
</section>
