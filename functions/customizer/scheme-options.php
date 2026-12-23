<?php
/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : scheme-options.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Customizer: Einstellungen je Farbschema (functions/theme/color_schemes.php). Sie stehen neben
 * ihrem gemeinsamen Gegenstueck von WordPress - Logo unter "Website-Informationen", Bild und
 * Schleier unter "Hintergrundbild", Farbe unter "Farben" - bzw. des Themes: Logo der Ladeblende
 * unter "Globale Einstellungen > Ladeanimation". Dazu unter "Theme Style" eine Vorschau
 * in Hell oder Dunkel, auch ohne den Umschalter fuer Besucher. Vorgaben: djs_theme_mod_defaults().
 */
defined("ABSPATH") || exit;

if (class_exists("WP_Customize_Control") && !class_exists("DJS_Scheme_Preview_Control")) {
    /**
     * Knoepfe "Wie eingestellt / Hell / Dunkel" fuer die Vorschau. Ohne eigene Einstellung: Die Wahl
     * gilt nur fuer die Vorschau dieses Fensters (assets/customizer/scheme-preview).
     */
    class DJS_Scheme_Preview_Control extends WP_Customize_Control {
        public $type = "djs_scheme_preview";

        public function render_content() {
            $modes = [
                "auto"  => __("As set", "djs-wallstreet-pro"),
                "light" => __("Light", "djs-wallstreet-pro"),
                "dark"  => __("Dark", "djs-wallstreet-pro"),
            ]; ?>
            <span class="customize-control-title"><?php echo esc_html($this->label); ?></span>
            <span class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
            <span class="button-group" role="group" aria-label="<?php echo esc_attr($this->label); ?>">
                <?php foreach ($modes as $mode => $label) { ?>
                    <button type="button" class="button" data-djs-preview-scheme="<?php echo esc_attr($mode); ?>" aria-pressed="<?php echo $mode === "auto" ? "true" : "false"; ?>"><?php echo esc_html($label); ?></button>
                <?php } ?>
            </span>
            <?php
        }
    }
}

/** @param WP_Customize_Manager $wp_customize */
function djs_scheme_customizer($wp_customize): void {
    $defaults = djs_theme_mod_defaults();
    $labels   = [
        "dark"  => [
            "logo"  => __("Logo in the dark color scheme", "djs-wallstreet-pro"),
            "fader" => __("Logo in the loading animation in the dark color scheme", "djs-wallstreet-pro"),
            "image" => __("Background image in the dark color scheme", "djs-wallstreet-pro"),
            "color" => __("Background color in the dark color scheme", "djs-wallstreet-pro"),
            "veil"  => __("Veil over the background in the dark color scheme (%)", "djs-wallstreet-pro"),
        ],
        "light" => [
            "logo"  => __("Logo in the light color scheme", "djs-wallstreet-pro"),
            "fader" => __("Logo in the loading animation in the light color scheme", "djs-wallstreet-pro"),
            "image" => __("Background image in the light color scheme", "djs-wallstreet-pro"),
            "color" => __("Background color in the light color scheme", "djs-wallstreet-pro"),
            "veil"  => __("Veil over the background in the light color scheme (%)", "djs-wallstreet-pro"),
        ],
    ];
    $logo = get_theme_support("custom-logo")[0] ?? [];

    foreach (DJS_COLOR_SCHEMES as $at => $scheme) {
        // Logo: wie das Logo von WordPress (gleiche Masse und Zuschnitt), gespeichert als Mediathek-ID
        $wp_customize->add_setting("custom_logo_{$scheme}", [
            "default"           => $defaults["custom_logo_{$scheme}"],
            "sanitize_callback" => "absint",
        ]);
        $wp_customize->add_control(new WP_Customize_Cropped_Image_Control($wp_customize, "custom_logo_{$scheme}", [
            "label"       => $labels[$scheme]["logo"],
            "description" => __("Only needed if the logo above does not suit this color scheme.", "djs-wallstreet-pro"),
            "section"     => "title_tagline",
            "priority"    => 9,
            "height"      => $logo["height"] ?? null,
            "width"       => $logo["width"] ?? null,
            "flex_height" => $logo["flex-height"] ?? false,
            "flex_width"  => $logo["flex-width"] ?? false,
        ]));

        // Logo der Ladeblende: Mediathek-ID ohne Zuschnitt wie das gemeinsame (customizer-global.php)
        $wp_customize->add_setting("page_fader_logo_{$scheme}", [
            "default"           => $defaults["page_fader_logo_{$scheme}"],
            "sanitize_callback" => "absint",
        ]);
        $wp_customize->add_control(new WP_Customize_Media_Control($wp_customize, "page_fader_logo_{$scheme}", [
            "label"       => $labels[$scheme]["fader"],
            "description" => __("Only needed if the logo above does not suit this color scheme.", "djs-wallstreet-pro"),
            "section"     => "page_fader_section",
            "priority"    => 21 + $at,
            "mime_type"   => "image",
        ]));

        // Hintergrundbild: Adresse wie bei WordPress; Lage, Groesse und Wiederholung gelten fuer alle Bilder
        $wp_customize->add_setting("background_image_{$scheme}", [
            "default"           => $defaults["background_image_{$scheme}"],
            "sanitize_callback" => "esc_url_raw",
        ]);
        $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, "background_image_{$scheme}", [
            "label"       => $labels[$scheme]["image"],
            "description" => __("Only needed if the background image above does not suit this color scheme. Position, size and repeat apply to every image.", "djs-wallstreet-pro"),
            "section"     => "background_image",
            "priority"    => 100 + $at,
        ]));

        // Schleier: Prozent, 0 = keiner
        $wp_customize->add_setting("background_veil_{$scheme}", [
            "default"           => $defaults["background_veil_{$scheme}"],
            "sanitize_callback" => static fn($value): int => max(0, min(100, (int) $value)),
        ]);
        $wp_customize->add_control(new Wallsteet_Slider_Custom_Control($wp_customize, "background_veil_{$scheme}", [
            "label"       => $labels[$scheme]["veil"],
            "description" => __("Covers the background where content without a frame lies directly on it, so that text stays readable. 0 = no veil.", "djs-wallstreet-pro"),
            "section"     => "background_image",
            "priority"    => 110 + $at,
            "input_attrs" => ["min" => 0, "max" => 100, "step" => 1],
        ]));

        // Hintergrundfarbe: ohne "#" gespeichert wie die von WordPress
        $wp_customize->add_setting("background_color_{$scheme}", [
            "default"              => $defaults["background_color_{$scheme}"],
            "sanitize_callback"    => "sanitize_hex_color_no_hash",
            "sanitize_js_callback" => "maybe_hash_hex_color",
        ]);
        $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, "background_color_{$scheme}", [
            "label"       => $labels[$scheme]["color"],
            "description" => __("Only needed if the background color above does not suit this color scheme.", "djs-wallstreet-pro"),
            "section"     => "colors",
            "priority"    => 100 + $at,
        ]));
    }

    // Vorschau im Schema, ohne Einstellung (gilt nur fuer dieses Fenster)
    $wp_customize->add_control(new DJS_Scheme_Preview_Control($wp_customize, "djs_scheme_preview", [
        "label"       => __("Preview in the color scheme", "djs-wallstreet-pro"),
        "description" => __("Shows the preview light or dark, also without the switch for visitors. Changing a setting of one color scheme switches the preview to it. Visitors are not affected.", "djs-wallstreet-pro"),
        "section"     => "theme_style",
        "settings"    => [],
        "priority"    => 20,
    ]));
}
add_action("customize_register", "djs_scheme_customizer", 20);

/** Skripte der Vorschau-Knoepfe: Bedienseite und Vorschau. */
function djs_scheme_preview_script(string $name): void {
    $file = "customizer/scheme-preview/{$name}.js";
    wp_enqueue_script("djs-scheme-preview-{$name}", djs_asset_uri($file), [$name === "controls" ? "customize-controls" : "customize-preview"], djs_asset_version($file), true);
}
add_action("customize_controls_enqueue_scripts", static fn() => djs_scheme_preview_script("controls"));
add_action("customize_preview_init", static fn() => djs_scheme_preview_script("preview"));
