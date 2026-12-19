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
$intro  = $system ? "" : trim((string) djs_pt()->get("solution_archive_intro"));
$views  = [
    "search" => ["search", __("Search field", "djs-wallstreet-pro")],
    "log"    => ["view_list", __("Event log", "djs-wallstreet-pro")],
]; ?>
<div class="solution-head">
    <?php if ($system) { ?>
        <p class="solution-head__back"><a class="btn btn-primary btn-sm" href="<?php echo esc_url(djs_solution_view_url((string) $args["view"])); ?>"><?php esc_html_e("Show all entries", "djs-wallstreet-pro"); ?></a></p>
    <?php } elseif ($intro !== "") { ?>
        <p class="solution-head__intro"><?php echo wp_kses_post($intro); ?></p>
    <?php } ?>
    <nav class="solution-views" aria-label="<?php esc_attr_e("View", "djs-wallstreet-pro"); ?>">
        <?php foreach ($views as $name => [$icon, $label]) { ?>
            <a class="solution-chip" href="<?php echo esc_url(djs_solution_view_url($name, $slug)); ?>"<?php echo $name === $args["view"] ? ' aria-current="true"' : ""; ?>><span class="material-icons" aria-hidden="true"><?php echo esc_html($icon); ?></span><?php echo esc_html($label); ?></a>
        <?php } ?>
    </nav>
</div>
