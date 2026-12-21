<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : quotes.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Brett der Zitate aus Film und Fernsehen: oben die Anzeige mit dem, was gerade laeuft, darunter Suche, Wahl nach Film
 * und Gemerktes, dann die Tasten, stueckweise (media.js, initQuotes). Ohne Skript stehen alle Tasten da, jede fuehrt zu
 * ihrer Seite. $args: quotes (Eintraege, nach Titel sortiert), kinds (djs_media_page_kinds), topic (Kurzname des Themas der
 * Seite; auf der eigenen der Zitate ist die Ueberschrift kein Link).
 */
defined("ABSPATH") || exit;

$quotes = (array) ($args["quotes"] ?? []);
if (!$quotes) {
    return;
}
$films = djs_media_quote_films($quotes);
$total = number_format_i18n(count($quotes)); ?>
<section class="media-quotes" aria-labelledby="media-quotes-title" data-media-quotes>
    <div class="media-quotes__head">
        <h2 class="media-sounds__title" id="media-quotes-title"><?php echo djs_media_collection_link(["slug" => DJS_MEDIA_QUOTES_TOPIC, "name" => __("Film and television", "djs-wallstreet-pro")], "sounds", (array) ($args["kinds"] ?? []), (string) ($args["topic"] ?? "")); // maskiert ?> <span class="media-sounds__count"><?php
            /* translators: %s: number of quotes from films and series */
            echo esc_html(sprintf(_n("%s quote", "%s quotes", count($quotes), "djs-wallstreet-pro"), $total)); ?></span></h2>
        <p class="media-quotes__note"><?php esc_html_e("Only to listen. The rights belong to the films and broadcasters.", "djs-wallstreet-pro"); ?></p>
    </div>
    <div class="media-now" data-script-only>
        <span class="media-now__wave" data-now="wave"><?php echo djs_media_wave_svg(array_fill(0, 44, 6)); // festes Markup ?></span>
        <p class="media-now__text" role="status"><span class="media-now__title" data-now="title"><?php esc_html_e("Tap a quote", "djs-wallstreet-pro"); ?></span> <span class="media-now__line" data-now="line"><?php esc_html_e("or let chance decide", "djs-wallstreet-pro"); ?></span></p>
        <button type="button" class="catalog-chip media-now__random" data-media-random><span class="material-icons" aria-hidden="true">casino</span><?php esc_html_e("Surprise me", "djs-wallstreet-pro"); ?></button>
        <button type="button" class="catalog-chip" data-media-hush disabled><span class="material-icons" aria-hidden="true">stop</span><?php esc_html_e("Stop", "djs-wallstreet-pro"); ?></button>
    </div>
    <div class="media-quotes__filter" role="search" aria-label="<?php esc_attr_e("Search the quotes", "djs-wallstreet-pro"); ?>" data-script-only>
        <p class="media-find"><span class="material-icons" aria-hidden="true">search</span><input type="search" data-media-find aria-label="<?php esc_attr_e("Quote or film", "djs-wallstreet-pro"); ?>" placeholder="<?php esc_attr_e("Quote or film", "djs-wallstreet-pro"); ?>" autocomplete="off"></p>
        <?php if (count($films) > 1) { ?>
            <button type="button" class="catalog-chip media-films__open" aria-expanded="false" aria-controls="media-films" data-media-films><span data-media-chosen><?php esc_html_e("Film or series", "djs-wallstreet-pro"); ?></span><span class="material-icons" aria-hidden="true">expand_more</span></button>
        <?php } ?>
        <button type="button" class="catalog-chip media-only" aria-pressed="false" data-media-kept-quotes><span class="media-band is-on" aria-hidden="true"></span><?php esc_html_e("Saved for later", "djs-wallstreet-pro"); ?> <span data-media-number>0</span></button>
        <?php if (count($films) > 1) { ?>
            <div class="media-films" id="media-films" role="group" aria-label="<?php esc_attr_e("Film or series", "djs-wallstreet-pro"); ?>" hidden>
                <button type="button" class="media-films__item" aria-pressed="true" data-media-film-all><span><?php esc_html_e("All films and series", "djs-wallstreet-pro"); ?></span> <span data-media-number><?php echo esc_html($total); ?></span></button>
                <?php foreach ($films as $film => $count) { ?>
                    <button type="button" class="media-films__item" aria-pressed="false" data-media-source="<?php echo esc_attr((string) $film); ?>"><span><?php echo esc_html((string) $film !== "" ? (string) $film : __("Not specified", "djs-wallstreet-pro")); ?></span> <span data-media-number><?php echo esc_html(number_format_i18n($count)); ?></span></button>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <div class="media-quotes__none" data-media-none data-kept="<?php esc_attr_e("Nothing saved here yet.", "djs-wallstreet-pro"); ?>" data-hits="<?php esc_attr_e("No quote matches.", "djs-wallstreet-pro"); ?>" hidden>
        <p role="status"></p>
        <button type="button" class="catalog-chip" data-media-reset><?php esc_html_e("Show all", "djs-wallstreet-pro"); ?></button>
    </div>
    <ul class="media-pads media-pads--quotes" data-media-quote-list>
        <?php foreach ($quotes as $entry) {
            get_template_part("template-parts/media/pad", null, ["entry" => $entry, "quote" => true]);
        } ?>
    </ul>
    <p class="media-more media-quotes__more" data-script-only>
        <button type="button" class="btn btn-primary btn-sm" data-media-next data-text="<?php
            /* translators: %s: number of further quotes */
            esc_attr_e("Show %s more", "djs-wallstreet-pro"); ?>"></button>
        <span class="media-quotes__shown" aria-live="polite" data-media-shown data-text="<?php
            /* translators: 1: number of a part, 2: number of all */
            esc_attr_e('%1$s of %2$s', "djs-wallstreet-pro"); ?>"></span>
    </p>
</section>
