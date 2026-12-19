<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : views.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Wahl der Ansicht: Felder mit Symbol, die gewaehlte mit aria-current. Es sind Links, jede Ansicht hat ihre
 * Adresse; Skripte koennen sie ohne Neuladen umsetzen (data-view).
 * $args: views ([Name => [Symbol, Beschriftung, Adresse]]), view (die gewaehlte).
 */
defined("ABSPATH") || exit;

$views   = (array) ($args["views"] ?? []);
$current = (string) ($args["view"] ?? "");
if (!$views) {
    return;
} ?>
<nav class="catalog-views" aria-label="<?php esc_attr_e("View", "djs-wallstreet-pro"); ?>">
    <?php foreach ($views as $name => [$icon, $label, $url]) { ?>
        <a class="catalog-chip" data-view="<?php echo esc_attr((string) $name); ?>" href="<?php echo esc_url($url); ?>"<?php echo (string) $name === $current ? ' aria-current="true"' : ""; ?>><span class="material-icons" aria-hidden="true"><?php echo esc_html($icon); ?></span><?php echo esc_html($label); ?></a>
    <?php } ?>
</nav>
