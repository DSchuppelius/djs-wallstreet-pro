<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : customizer-typography.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

class plugin_theme_typography_customizer extends DJS_Theme_Customizer {
    private $font_size;
    private $font_family;
    private $font_style;

    public function __construct() {
        parent::__construct();
        $this->register_panel = true;

        $this->font_size = [];
        for ($i = 9; $i <= 100; $i++) {
            $this->font_size[$i] = $i;
        }

        $this->font_family = [
            "400" => "GoogleFont Regular",
            "300" => "GoogleFont Light",
            "600" => "GoogleFont Bold",
            "700" => "GoogleFont Black",
            "500" => "GoogleFont Medium",
            "200" => "GoogleFont Thin",
        ];

        $this->font_style = ["normal" => "Normal", "italic" => "Italic"];
    }

    public function customize_register_panel($wp_customize) {
        $wp_customize->add_panel("wallstreet_typography_setting", [
            "priority" => 930,
            "capability" => "edit_theme_options",
            "title" => esc_html__("Typography settings", "djs-wallstreet-pro"),
        ]);
    }

    public function customize_register_section($wp_customize) {
        //Local typography section
        $wp_customize->add_section("wallstreet_localfont_section", [
            "title" => esc_html__("Local font", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 0,
            "description" => esc_html__("if typography is disabled", "djs-wallstreet-pro"),
        ]);

        //Enable/Disable typography section
        $wp_customize->add_section("wallstreet_typography_section", [
            "title" => esc_html__("Typography enable / disable", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 5,
        ]);

        //General typography section
        $wp_customize->add_section("wallstreet_general_typography", [
            "title" => esc_html__("General Paragraph", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 10,
        ]);

        //Menus typography section
        $wp_customize->add_section("wallstreet_menus_typography", [
            "title" => esc_html__("Menus", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 20,
        ]);

        //Post and page title typography section
        $wp_customize->add_section("wallstreet_post_page_title_typography", [
            "title" => esc_html__("Post / Page title", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 30,
        ]);

        if (defined("DJS_POSTTYPE_PLUGIN")) {
            //Service typography section
            $wp_customize->add_section("service_typography", [
                "title" => esc_html__("Service title", "djs-wallstreet-pro"),
                "panel" => "wallstreet_typography_setting",
                "priority" => 40,
            ]);

            //Portfolio title typography section
            $wp_customize->add_section("portfolio_typography", [
                "title" => esc_html__("Portfolio title", "djs-wallstreet-pro"),
                "panel" => "wallstreet_typography_setting",
                "priority" => 50,
            ]);
        }

        //Widget heading title typography section
        $wp_customize->add_section("wallstreet_widget_title_typography", [
            "title" => esc_html__("Widget heading title", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 60,
        ]);

        //Call Out Area title typography section
        $wp_customize->add_section("wallstreet_site_intro_typography", [
            "title" => esc_html__("Call-to-Action title", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 70,
        ]);

        //Call Out Area description typography section
        $wp_customize->add_section("wallstreet_callout_desc_typography", [
            "title" => esc_html__("Call-to-Action description", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 80,
        ]);

        //Call Out Area button typography section
        $wp_customize->add_section("wallstreet_callout_button_typography", [
            "title" => esc_html__("Call-to-Action button", "djs-wallstreet-pro"),
            "panel" => "wallstreet_typography_setting",
            "priority" => 90,
        ]);
    }

    public function customize_register_settings_and_controls($wp_customize) {
        $this->customize_register_normal($wp_customize);

        if (defined("DJS_POSTTYPE_PLUGIN")) {
            $this->customize_register_special($wp_customize);
        }
    }

    /**
     * Schriftgroesse, -schnitt und -stil eines Bereichs: Optionen <prefix>_fontsize / _fontfamily / _fontstyle.
     */
    private function font_options($wp_customize, string $prefix, string $section): void {
        $this->option($wp_customize, $prefix . "_fontsize", [
            "label" => esc_html__("Font size", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "select",
            "choices" => $this->font_size,
            "description" => esc_html__("Pixels", "djs-wallstreet-pro"),
        ]);

        $this->option($wp_customize, $prefix . "_fontfamily", [
            "label" => esc_html__("Font family", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "select",
            "choices" => $this->font_family,
        ]);

        $this->option($wp_customize, $prefix . "_fontstyle", [
            "label" => esc_html__("Font style", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "select",
            "choices" => $this->font_style,
        ]);
    }

    private function customize_register_normal($wp_customize) {
        $this->option($wp_customize, "enable_custom_typography", [
            "label" => esc_html__("Enable custom typography", "djs-wallstreet-pro"),
            "section" => "wallstreet_typography_section",
            "type" => "checkbox",
        ]);

        $this->option($wp_customize, "google_font", [
            "label" => esc_html__("Name of GoogleFont", "djs-wallstreet-pro"),
            "section" => "wallstreet_typography_section",
            "type" => "text",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "local_font_style", [
            "label" => esc_html__("Font style", "djs-wallstreet-pro"),
            "section" => "wallstreet_localfont_section",
            "type" => "select",
            // Die Seitenschriften stehen in functions/font/site-fonts.json
            "choices" => djs_site_font_choices(),
        ]);

        // Schrift der Ueberschriften: eine der Seitenschriften, Vorgabe wie der Schriftstil
        // (functions/font/site_fonts.php)
        $this->option($wp_customize, "local_heading_font", [
            "label" => esc_html__("Heading font", "djs-wallstreet-pro"),
            "description" => esc_html__("Headings only. A second font is loaded only if a different one is chosen here.", "djs-wallstreet-pro"),
            "section" => "wallstreet_localfont_section",
            "type" => "select",
            "choices" => ["" => esc_html__("Same as the font style", "djs-wallstreet-pro")] + djs_site_font_choices(),
        ]);

        $this->option($wp_customize, "remove_googlefonts", [
            "label" => esc_html__("Remove GoogleFonts (Works only, if custom typography is disabled)", "djs-wallstreet-pro"),
            "section" => "wallstreet_localfont_section",
            "type" => "checkbox",
        ]);

        $this->font_options($wp_customize, "general_typography", "wallstreet_general_typography");
        $this->font_options($wp_customize, "menu_title", "wallstreet_menus_typography");
        $this->font_options($wp_customize, "post_title", "wallstreet_post_page_title_typography");
        $this->font_options($wp_customize, "widget_title", "wallstreet_widget_title_typography");
        $this->font_options($wp_customize, "calloutarea_title", "wallstreet_site_intro_typography");
        $this->font_options($wp_customize, "calloutarea_description", "wallstreet_callout_desc_typography");
        $this->font_options($wp_customize, "calloutarea_purches", "wallstreet_callout_button_typography");
    }

    private function customize_register_special($wp_customize) {
        $this->font_options($wp_customize, "service_title", "service_typography");
        $this->font_options($wp_customize, "portfolio_title", "portfolio_typography");
    }
}

djs_register_customizer("plugin_theme_typography_customizer");
?>