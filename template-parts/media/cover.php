<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : cover.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Vorlage der Huelle, die media.js unter das Brett setzt: Titel, Laufzeit, Sender, Frist, Kurztext, Merken und Gesehen.
 * Die Angaben kommen aus djs/v1/media (djs_media_suggestion).
 */
defined("ABSPATH") || exit; ?>
<template data-media-cover>
    <div class="media-cover">
        <span class="media-front"><b class="media-front__title" data-fill="title"></b><span class="media-dial" aria-hidden="true"></span><span class="media-front__foot"><span data-fill="series"></span><strong data-fill="prime"></strong></span></span>
        <div class="media-cover__body">
            <h3 class="media-cover__title" data-fill="title" tabindex="-1"></h3>
            <ul class="media-facts">
                <li><span class="material-icons" aria-hidden="true">schedule</span><span data-fill="length"></span></li>
                <li><span class="material-icons" aria-hidden="true">live_tv</span><span data-fill="source"></span></li>
                <li data-label="<?php /* translators: %s: date on which a video is taken offline */ esc_attr_e("Available until %s", "djs-wallstreet-pro"); ?>"><span class="material-icons" aria-hidden="true">event</span><span data-fill="until"></span></li>
            </ul>
            <p data-fill="text"></p>
            <div class="media-acts">
                <a class="btn btn-primary btn-sm media-watch" data-fill="url"><?php esc_html_e("Watch", "djs-wallstreet-pro"); ?></a>
                <?php get_template_part("template-parts/media/marks"); ?>
            </div>
            <p><button type="button" class="media-link" data-media-close><span class="material-icons" aria-hidden="true">expand_less</span><?php esc_html_e("Back to the shelf", "djs-wallstreet-pro"); ?></button></p>
        </div>
    </div>
</template>
