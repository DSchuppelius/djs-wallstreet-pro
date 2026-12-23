<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : customizer_theme_style.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

class theme_style_customizer extends DJS_Theme_Customizer {

    public function customize_register_panel($wp_customize) {}

    public function customize_register_section($wp_customize) {
        $wp_customize->add_section("theme_style", [
            "title" => esc_html__("Theme Style settings", "djs-wallstreet-pro"),
            "priority" => 0,
        ]);
    }

    public function customize_register_settings_and_controls($wp_customize) {
        $wp_customize->remove_control("header_textcolor");

        // Vorgaben wie bei option(): aus dem Setup (djs_customizer_setup_defaults())
        $wp_customize->add_setting($this->theme_options_name . "[stylesheet]", [
            "capability" => "edit_theme_options",
            "sanitize_callback" => "sanitize_text_field",
            "type" => "option",
        ]);

        $wp_customize->add_control(
            new WP_Color_Customize_Control($wp_customize, $this->theme_options_name . "[stylesheet]", [
                "section" => "theme_style",
                "type" => "radio",
                "choices" => [
                    "#ffc400" => "yellow-dark.jpg",
                    "#ff8a00" => "orange-dark.jpg",
                    "#ee1d24" => "red-dark.jpg",
                    "#88be4c" => "papaya-dark.jpg",
                    "#00c2a9" => "turquoise-dark.jpg",
                    "#22a1c4" => "blue-dark.jpg",
                    "#c1c1c1" => "gray-dark.jpg",
                    "ffc400" => "yellow-light.jpg",
                    "ff8a00" => "orange-light.jpg",
                    "ee1d24" => "red-light.jpg",
                    "88be4c" => "papaya-light.jpg",
                    "00c2a9" => "turquoise-light.jpg",
                    "22a1c4" => "blue-light.jpg",
                    "c1c1c1" => "gray-light.jpg",

                    "default.css" => "dark.png",
                    "light.css" => "light.png",
                ],
            ])
        );

        $wp_customize->add_setting($this->theme_options_name . "[link_color]", [
            "capability" => "edit_theme_options",
            "sanitize_callback" => "djs_theme_sanitize_hex_color",
            "type" => "option",
        ]);

        $wp_customize->add_control(
            new WP_Customize_Color_Control($wp_customize, $this->theme_options_name . "[link_color]", [
                "label" => esc_html__("Change skin color for light and dark background", "djs-wallstreet-pro"),
                "section" => "theme_style",
            ])
        );

        // Farbmodus: wie oben gewaehlt oder automatisch nach Systemeinstellung
        $this->option($wp_customize, "color_mode", [
            "label" => esc_html__("Color mode", "djs-wallstreet-pro"),
            "description" => esc_html__("Automatic follows the light/dark setting of the visitor's operating system.", "djs-wallstreet-pro"),
            "section" => "theme_style",
            "type" => "radio",
            "choices" => [
                "scheme" => esc_html__("As selected above (dark or light)", "djs-wallstreet-pro"),
                "auto" => esc_html__("Automatic (system setting)", "djs-wallstreet-pro"),
            ],
        ], ["sanitize_callback" => static fn($value) => in_array($value, ["scheme", "auto"], true) ? $value : "scheme"]);

        $this->option($wp_customize, "color_mode_toggle", [
            "label" => esc_html__("Let visitors switch between light and dark", "djs-wallstreet-pro"),
            // Einstellungen je Farbschema: functions/customizer/scheme-options.php
            "description" => esc_html__("Logo, background image, background color and veil can be set for each color scheme (Site Identity, Background Image, Colors).", "djs-wallstreet-pro"),
            "section" => "theme_style",
            "type" => "checkbox",
        ], ["sanitize_callback" => "wp_validate_boolean"]);

        $this->option($wp_customize, "accent_style", [
            "label" => esc_html__("Accent style", "djs-wallstreet-pro"),
            "description" => esc_html__("How boxes, cards and headings are marked in the theme color.", "djs-wallstreet-pro"),
            "section" => "theme_style",
            "type" => "select",
            "choices" => djs_accent_style_labels(),
        ], ["sanitize_callback" => static fn($value) => isset(DJS_ACCENT_STYLES[(string) $value]) ? (string) $value : (string) array_key_first(DJS_ACCENT_STYLES)]);

        $this->option($wp_customize, "tile_style", [
            "label" => esc_html__("Tile style", "djs-wallstreet-pro"),
            "description" => esc_html__("How the cards of the toolbox and databox are built. Applies to the layout \"Hub\" (Toolbox > Settings), to the overviews of errors and solutions and of the guides, and can be combined with any accent style. From \"Pegboard\" on, the cards have a shape of their own: the accent style then shows at the headings of the page.", "djs-wallstreet-pro"),
            "section" => "theme_style",
            "type" => "select",
            "choices" => djs_tile_style_labels(),
        ], ["sanitize_callback" => static fn($value) => isset(DJS_TILE_STYLES[(string) $value]) ? (string) $value : (string) array_key_first(DJS_TILE_STYLES)]);

        // Stil-Einstellungen: Liste und Texte in functions/theme/style_options.php
        foreach (djs_style_option_texts() as $key => $texts) {
            $this->option($wp_customize, $key, [
                "label" => $texts["label"],
                "description" => $texts["description"],
                "section" => "theme_style",
                "type" => "select",
                "choices" => $texts["choices"],
            ], ["sanitize_callback" => static fn($value) => djs_style_option_sanitize($key, $value)]);

            // Rubriken des Kopfs "Gross mit Kennung" direkt darunter - nur sichtbar, wenn er gewaehlt ist
            if ($key === "section_head") {
                $head  = $this->theme_options_name . "[section_head]";
                $first = true;
                foreach (djs_section_kicker_defaults() as $kicker => $name) {
                    $this->option($wp_customize, "section_kicker_" . $kicker, [
                        /* translators: %s: default label of a section, e.g. "Blog" */
                        "label" => sprintf(__("Label for “%s”", "djs-wallstreet-pro"), $name),
                        "description" => $first ? __("Shown with the running number above the large title. Leave a field empty to use the name shown in gray.", "djs-wallstreet-pro") : "",
                        "section" => "theme_style",
                        "type" => "text",
                        "input_attrs" => ["placeholder" => $name],
                        "active_callback" => static fn($control): bool => djs_style_option_sanitize("section_head", $control->manager->get_setting($head)?->value()) === "kicker",
                    ]);
                    $first = false;
                }
            }
        }

        $this->option($wp_customize, "font_size_controls_enabled", [
            "label" => esc_html__("Show font size controls in the header", "djs-wallstreet-pro"),
            "section" => "theme_style",
            "type" => "checkbox",
        ], ["sanitize_callback" => "wp_validate_boolean"]);
    }
}

djs_register_customizer("theme_style_customizer");
?>