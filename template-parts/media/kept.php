<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : kept.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Schalter "Gemerkt" einer Uebersicht: zeigt nur, was sich jemand gemerkt hat, und wie viel das ist (media.js, onlyKept).
 * Beides kennt nur der Browser des Besuchers; ohne Skript gibt es den Schalter nicht. $args: entries (alles, was die
 * Uebersicht zeigt).
 */
defined("ABSPATH") || exit; ?>
<button type="button" class="catalog-chip media-only" aria-pressed="false" data-script-only data-media-only="<?php echo esc_attr(djs_media_keys((array) ($args["entries"] ?? []))); ?>" data-none="<?php esc_attr_e("Nothing saved here yet.", "djs-wallstreet-pro"); ?>"><span class="media-band is-on" aria-hidden="true"></span><?php esc_html_e("Saved for later", "djs-wallstreet-pro"); ?> <span data-media-number>0</span></button>
