<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : customizer-copyright.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

class theme_copyright_customizer extends DJS_Theme_Customizer {

    public function __construct() {
        parent::__construct();
        $this->register_panel = true;
    }

    public function customize_register_panel($wp_customize) {
        $wp_customize->add_panel("wallstreet_copyright_setting", [
            "priority" => 900,
            "capability" => "edit_theme_options",
            "title" => esc_html__("Copyright and disclaimer settings", "djs-wallstreet-pro"),
        ]);
    }

    public function customize_register_section($wp_customize) {
        $wp_customize->add_section("copyright_section_one", [
            "title" => esc_html__("Footer copyright settings", "djs-wallstreet-pro"),
            "priority" => 35,
            "panel" => "wallstreet_copyright_setting",
        ]);
    }

    public function customize_register_settings_and_controls($wp_customize) {
        $this->option($wp_customize, "footer_link_enabled", [
            "label" => esc_html__("Enable Footer Link-text", "djs-wallstreet-pro"),
            "section" => "copyright_section_one",
            "type" => "checkbox",
        ]);

        $this->option($wp_customize, "footer_link", [
            "label" => esc_html__("Footer Link-text", "djs-wallstreet-pro"),
            "section" => "copyright_section_one",
            "type" => "textarea",
        ], ["sanitize_callback" => "sanitize_link_field"]);

        $this->option($wp_customize, "footerbar_enabled", [
            "label" => esc_html__("Enable Footer Copyright", "djs-wallstreet-pro"),
            "section" => "copyright_section_one",
            "type" => "checkbox",
        ]);

        $this->option($wp_customize, "footer_copyright", [
            "label" => esc_html__("Copyright text", "djs-wallstreet-pro"),
            "section" => "copyright_section_one",
            "type" => "textarea",
        ], ["sanitize_callback" => "sanitize_link_field"]);
    }
}

djs_register_customizer("theme_copyright_customizer"); ?>