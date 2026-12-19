<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : head.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Kopf der Uebersicht, in beiden Ansichten gleich: Einleitung (in der Ansicht eines Systems der Weg
 * zurueck) und die Wahl der Ansicht. $args: view, system.
 */
defined("ABSPATH") || exit;

$args   = (array) ($args ?? []);
$system = $args["system"] ?? null;
$slug   = $system ? (string) $system["slug"] : "";
$intro  = $system ? "" : djs_solution_pages()->intro();
$views  = [
    "search" => ["search", __("Search field", "djs-wallstreet-pro"), djs_solution_view_url("search", $slug)],
    "log"    => ["view_list", __("Event log", "djs-wallstreet-pro"), djs_solution_view_url("log", $slug)],
]; ?>
<div class="catalog-head">
    <?php if ($system) { ?>
        <p class="catalog-head__back"><a class="btn btn-primary btn-sm" href="<?php echo esc_url(djs_solution_view_url((string) $args["view"])); ?>"><?php esc_html_e("Show all entries", "djs-wallstreet-pro"); ?></a></p>
    <?php } elseif ($intro !== "") { ?>
        <p class="catalog-head__intro"><?php echo wp_kses_post($intro); ?></p>
    <?php }
    get_template_part("template-parts/catalog/views", null, ["views" => $views, "view" => $args["view"]]); ?>
</div>
