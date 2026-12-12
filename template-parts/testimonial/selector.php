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

if (!defined("DJS_POSTTYPE_PLUGIN")) {
    get_template_part("template-specials/not_loaded", "plugin");
    return;
}

$current_setup_posttypes = PostTypes_Plugin_Setup::instance();
$templates = ["template-parts/index/index", "banner"];

get_template_parts($templates, true);

// Hauptinhalt als Landmark (Screenreader, "Zum Inhalt springen")
echo '<main id="main">';

if ($current_setup_posttypes->get("testimonial_template_cta_section_show_hide") == true) {
    get_template_part("template-parts/testimonial/calltoaction_title");
}

if ($current_setup_posttypes->get("testimonial_template_testimonial_section_show_hide") == true) {
    $variant = (int) ltrim(filter_var(djs_loaded_template(), FILTER_SANITIZE_NUMBER_INT), "-");
    get_template_part("template-parts/testimonial/testimonial", (string) $variant, ["variant" => $variant]);
}

if ($current_setup_posttypes->get("testimonial_template_client_section_show_hide") == true) {
    get_template_part("template-parts/index/index", "client");
}
echo '</main>';

get_footer();
