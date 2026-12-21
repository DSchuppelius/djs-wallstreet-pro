<?php
/*
 * Created on   : Sat Dec 05 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : customizer-support.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Customizer: Globale Optionen > Unterstuetzung (Spenden-Abschnitt, functions/theme/support.php).
 */
defined("ABSPATH") || exit;

class theme_support_customizer extends DJS_Theme_Customizer {

    public function customize_register_panel($wp_customize) {
    }

    public function customize_register_section($wp_customize) {
        $wp_customize->add_section("support_section_settings", [
            "title" => esc_html__("Support (donations)", "djs-wallstreet-pro"),
            "panel" => "global_theme_settings",
            "description" => esc_html__("A small section with a sentence and up to three buttons, e.g. PayPal or a wish list. It only appears once it is enabled and at least one button has a label and an address. Elsewhere - a sidebar widget, a page - the shortcode [djs_support] shows it.", "djs-wallstreet-pro"),
        ]);
    }

    public function customize_register_settings_and_controls($wp_customize) {
        $section = "support_section_settings";

        $this->option($wp_customize, "support_enabled", [
            "label" => esc_html__("Enable the support section", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "checkbox",
        ]);

        $this->option($wp_customize, "support_on_tools", [
            "label" => esc_html__("Show below every single tool", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "checkbox",
        ]);

        $this->option($wp_customize, "support_on_posts", [
            "label" => esc_html__("Show below every single post", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "checkbox",
        ]);

        $this->option($wp_customize, "support_on_media", [
            "label" => esc_html__("In the media library", "djs-wallstreet-pro"),
            "description" => esc_html__("On the overview and below every single entry.", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "select",
            "choices" => [
                "none" => esc_html__("Do not show", "djs-wallstreet-pro"),
                "own" => esc_html__("Music and own videos", "djs-wallstreet-pro"),
                "all" => esc_html__("Everywhere, also with shows, films and sounds", "djs-wallstreet-pro"),
            ],
        ]);

        $this->option($wp_customize, "support_title", [
            "label" => esc_html__("Title", "djs-wallstreet-pro"),
            "description" => esc_html__("Empty: \"Support\".", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "text",
        ]);

        $this->option($wp_customize, "support_text", [
            "label" => esc_html__("Text", "djs-wallstreet-pro"),
            "description" => esc_html__("Empty: a default sentence.", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "textarea",
        ], ["sanitize_callback" => "wp_kses_post"]);

        $this->option($wp_customize, "support_text_music", [
            "label" => esc_html__("Text with music", "djs-wallstreet-pro"),
            "description" => esc_html__("Empty: the text above, or a sentence about music.", "djs-wallstreet-pro"),
            "section" => $section,
            "type" => "textarea",
        ], ["sanitize_callback" => "wp_kses_post"]);

        foreach ([1, 2, 3] as $n) {
            $this->option($wp_customize, "support_link{$n}_label", [
                /* translators: %d: number of the button (1-3) */
                "label" => sprintf(esc_html__("Button %d: label", "djs-wallstreet-pro"), $n),
                "section" => $section,
                "type" => "text",
            ]);

            $this->option($wp_customize, "support_link{$n}_url", [
                /* translators: %d: number of the button (1-3) */
                "label" => sprintf(esc_html__("Button %d: address", "djs-wallstreet-pro"), $n),
                "description" => $n === 1 ? esc_html__("A plain link, e.g. https://www.paypal.com/donate/?hosted_button_id=... - no script of the payment provider is loaded.", "djs-wallstreet-pro") : "",
                "section" => $section,
                "type" => "url",
            ], ["sanitize_callback" => "esc_url_raw"]);
        }
    }
}

djs_register_customizer("theme_support_customizer"); ?>
