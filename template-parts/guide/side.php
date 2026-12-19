<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : side.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Neben den Schritten: wie viele erledigt sind, der Merkzettel mit den notierten Werten und der Weg zur Hilfe.
 * Stand und Merkzettel fuellt guides.js, ohne Skript gibt es beide nicht.
 * $args: guide, values (Werte aller Schritte), help (djs_guide_help).
 */
defined("ABSPATH") || exit;

$total  = count($args["guide"]["steps"] ?? []);
$values = (array) ($args["values"] ?? []);
$help   = (array) ($args["help"] ?? []); ?>
<aside class="guide__side surface-card" aria-label="<?php esc_attr_e("Progress and help", "djs-wallstreet-pro"); ?>">
    <div class="guide__sticky">
        <?php if ($total) { ?>
            <section class="catalog-box guide-progress" data-script-only>
                <h2 class="catalog-box__title" tabindex="-1" aria-live="polite" data-guide-count
                    data-text="<?php /* translators: 1: number of steps done, 2: number of all steps */ esc_attr_e('%1$s of %2$s steps done', "djs-wallstreet-pro"); ?>"><?php
                    echo esc_html(sprintf(__('%1$s of %2$s steps done', "djs-wallstreet-pro"), number_format_i18n(0), number_format_i18n($total))); ?></h2>
                <div class="guide-progress__bar" aria-hidden="true"><span data-guide-bar></span></div>
                <p class="guide-progress__note"><?php esc_html_e("Ticks and values stay in this browser and are not transmitted.", "djs-wallstreet-pro"); ?></p>
                <p data-guide-reset hidden><button type="button" class="guide-link"><?php esc_html_e("Remove all ticks", "djs-wallstreet-pro"); ?></button></p>
            </section>
        <?php }
        if ($values) { ?>
            <section class="catalog-box guide-notes" aria-labelledby="guide-notes-title" data-script-only>
                <h2 class="catalog-box__title" id="guide-notes-title" tabindex="-1"><?php esc_html_e("Notes", "djs-wallstreet-pro"); ?></h2>
                <dl class="catalog-facts">
                    <?php foreach (array_column($values, null, "key") as $key => $value) { ?>
                        <div><dt><?php echo esc_html($value["label"]); ?></dt><dd data-guide-note="<?php echo esc_attr((string) $key); ?>" data-type="<?php echo esc_attr($value["type"]); ?>" data-empty="<?php esc_attr_e("still open", "djs-wallstreet-pro"); ?>"><?php esc_html_e("still open", "djs-wallstreet-pro"); ?></dd></div>
                    <?php } ?>
                </dl>
                <p data-guide-clear hidden><button type="button" class="guide-link"><?php esc_html_e("Delete values", "djs-wallstreet-pro"); ?></button></p>
            </section>
        <?php }
        if ($help) { ?>
            <section class="catalog-box guide-help"<?php echo $help["title"] !== "" ? ' aria-labelledby="guide-help-title"' : ""; ?>>
                <?php if ($help["title"] !== "") { ?><h2 class="catalog-box__title" id="guide-help-title"><?php echo esc_html($help["title"]); ?></h2><?php } ?>
                <?php if ($help["text"] !== "") { ?><p><?php echo esc_html($help["text"]); ?></p><?php } ?>
                <p><a class="btn btn-primary btn-sm catalog-help-btn" href="<?php echo esc_url($help["url"]); ?>"><?php echo esc_html($help["button"] !== "" ? $help["button"] : __("Ask for help", "djs-wallstreet-pro")); ?></a></p>
            </section>
        <?php } ?>
    </div>
</aside>
