<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : selector.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

$current_setup_posttypes = defined("DJS_POSTTYPE_PLUGIN") ? PostTypes_Plugin_Setup::instance() : DJS_Wallstreet_Pro_Theme_Setup::instance();

$data = is_array($current_setup_posttypes->get("front_page_data")) ? $current_setup_posttypes->get("front_page_data") : explode(",", $current_setup_posttypes->get("front_page_data"));

// Abschnitte der Startseite: Name in front_page_data = template-parts/index/index-<name>.php
$sections = ["service", "portfolio", "team", "testimonials", "blog", "features", "client", "content", "profile", "tools", "partner"];

// Die Bilder des ersten Abschnitts, der etwas zeigt, laden sofort - er steht unter dem Slider im
// ersten Bildschirm (functions/theme/image_priority.php). Ein abgeschalteter Abschnitt gibt nichts
// aus und zaehlt nicht; nach dem ersten sichtbaren laden alle weiteren Bilder lazy.
djs_eager_images((int) wp_omit_loading_attr_threshold());
foreach ((array) $data as $value) {
    if (!in_array($value, $sections, true)) {
        continue;
    }
    ob_start();
    get_template_part("template-parts/index/index", $value);
    $html = (string) ob_get_clean();
    echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Ausgabe der Abschnittsvorlage
    if (trim($html) !== "") {
        djs_eager_images(0);
    }
}
djs_eager_images(0);
