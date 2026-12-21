<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : marks.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Merken und als gesehen abhaken (media.js). Beides bleibt im Browser des Besuchers; ohne Skript gibt es die Knoepfe nicht.
 * $args: key (Schluessel des Eintrags; leer in Vorlagen, dann setzt ihn das Skript), short (nur Symbole, fuer Listen),
 * seen (auch "Gesehen", voreingestellt ja).
 */
defined("ABSPATH") || exit;

$key  = (string) ($args["key"] ?? "");
$seen = (bool) ($args["seen"] ?? true);
$keep = __("Save for later", "djs-wallstreet-pro"); ?>
<span class="media-marks" data-media-marks="<?php echo esc_attr($key); ?>" data-script-only>
    <?php if (!empty($args["short"])) {
        foreach (["keep" => ["bookmark_border", "bookmark", $keep]] + ($seen ? ["seen" => ["radio_button_unchecked", "check_circle", __("Mark as watched", "djs-wallstreet-pro")]] : []) as $mark => [$off, $on, $label]) { ?>
            <button type="button" class="media-mark" data-media-mark="<?php echo esc_attr($mark); ?>" aria-pressed="false" aria-label="<?php echo esc_attr($label); ?>" title="<?php echo esc_attr($label); ?>"><span class="material-icons" aria-hidden="true" data-off="<?php echo esc_attr($off); ?>" data-on="<?php echo esc_attr($on); ?>"><?php echo esc_html($off); ?></span></button>
        <?php }
    } else {
        // Beide Woerter liegen uebereinander: Der Knopf bleibt gleich breit, zu sehen und zu hoeren ist immer eines ?>
        <button type="button" class="catalog-chip media-keep" data-media-mark="keep" aria-pressed="false"><span class="media-band" aria-hidden="true"></span><span class="media-keep__text"><span><?php echo esc_html($keep); ?></span><span><?php esc_html_e("Saved for later", "djs-wallstreet-pro"); ?></span></span></button>
        <?php if ($seen) { ?>
            <button type="button" class="catalog-chip" data-media-mark="seen" aria-pressed="false"><span class="material-icons" aria-hidden="true" data-off="radio_button_unchecked" data-on="check_circle">radio_button_unchecked</span><?php esc_html_e("Watched", "djs-wallstreet-pro"); ?></button>
        <?php }
    } ?>
</span>
