<?php
/*
 * Created on   : Sun Sep 25 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : customizer.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
if (!defined('ABSPATH')) exit;

if (!class_exists('Theme_Customizer')) {
    abstract class Theme_Customizer {
        protected string $theme_options_name;

        protected bool $register_section;
        protected bool $register_panel;

        public function __construct() {
            $this->theme_options_name = "wallstreet_pro_options";
            $this->register_section = true;
            $this->register_panel = false;
        }

        public function register() {
            if ($this->register_section)
                add_action("customize_register", [$this, "customize_register_section"]);
            if ($this->register_panel)
                add_action("customize_register", [$this, "customize_register_panel"]);

            add_action("customize_register", [$this, "customize_register_settings_and_controls"]);
        }

        abstract public function customize_register_panel($wp_customize);
        abstract public function customize_register_section($wp_customize);
        abstract public function customize_register_settings_and_controls($wp_customize);
    }
}

/*
 * Basis der Customizer-Klassen des Themes. Eine eigene Klasse, weil die DJS-Plugins
 * Theme_Customizer selbst mitbringen und vor dem Theme laden - was oben steht, gilt dann nicht,
 * Erweiterungen dort kaemen im Theme nie an.
 */
if (!class_exists('DJS_Theme_Customizer')) {
    abstract class DJS_Theme_Customizer extends Theme_Customizer {
        /**
         * Eine Theme-Option anmelden: Einstellung in wallstreet_pro_options[$key] plus ihr Bedienelement.
         * Die Vorgabe steht nur im Setup (theme_setup_data.php) - djs_customizer_setup_defaults() unten
         * traegt sie ein.
         *
         * @param array $control Argumente fuer add_control() (label, section, type ...)
         * @param array $setting Abweichungen von den Vorgaben der Einstellung (sanitize_callback, capability ...)
         */
        protected function option($wp_customize, string $key, array $control, array $setting = []): void {
            $id = $this->theme_options_name . "[" . $key . "]";

            $wp_customize->add_setting($id, $setting + [
                "capability" => "edit_theme_options",
                "sanitize_callback" => "sanitize_text_field",
                "type" => "option",
            ]);
            $wp_customize->add_control($id, $control);
        }
    }
}

/**
 * Meldet einen Bereich des Customizers an - jede Klasse genau einmal, auch wenn ihre Datei ein
 * zweites Mal geladen wird. Die Objekte bleiben hier und nicht mehr in globalen Variablen
 * ($customizer_blog ...).
 */
function djs_register_customizer(string $class): void {
    static $registered = [];
    if (isset($registered[$class]) || !class_exists($class)) {
        return;
    }
    $registered[$class] = new $class();
    $registered[$class]->register();
}

/**
 * Setups von Theme und DJS-Plugins, die Vorgaben fuer wallstreet_pro_options fuehren.
 */
function djs_customizer_setups(): array {
    $setups = [];
    foreach (["DJS_Wallstreet_Pro_Theme_Setup", "PostTypes_Plugin_Setup", "Extensions_Plugin_Setup", "AangularJS_Plugin_Setup"] as $class) {
        if (class_exists($class)) {
            $setups[$class] = $class::instance();
        }
    }
    return $setups;
}

/**
 * Traegt jeder Einstellung in wallstreet_pro_options die Vorgabe des Setups ein, das ihren Schluessel
 * fuehrt - der Wert, den die Website zeigt, solange nichts gespeichert ist. Gilt auch fuer die
 * Einstellungen der Plugins. Vorher brachte jede Anmeldung eine eigene Vorgabe mit, und der Customizer
 * zeigte oft etwas anderes als die Website (13 statt 16px Schrift, eine feste Skin, eine
 * E-Mail-Adresse als Vorgabe eines Schalters).
 *
 * Einstellungen ohne Setup-Schluessel (Hilfen nur fuer den Customizer) bleiben, wie sie sind. Fuehren
 * mehrere Setups einen Schluessel mit verschiedenen Werten, bleibt er ebenfalls und kommt zurueck.
 *
 * @param WP_Customize_Manager $wp_customize
 * @param object[] $setups Setups wie djs_customizer_setups(); die Vorgabe liefern __isset/__get (mit Uebersetzung)
 * @return string[] Schluessel mit widerspruechlichen Vorgaben
 */
function djs_customizer_apply_setup_defaults($wp_customize, array $setups, string $option = "wallstreet_pro_options"): array {
    $conflicts = [];
    foreach ($wp_customize->settings() as $id => $setting) {
        if (!preg_match('/^' . preg_quote($option, '/') . '\[([^\[\]]+)\]$/', $id, $match)) {
            continue;
        }
        $key = $match[1];
        $values = [];
        foreach ($setups as $setup) {
            if (isset($setup->$key)) {
                $values[] = $setup->$key;
            }
        }
        if (!$values) {
            continue;
        }
        if (count(array_unique(array_map("serialize", $values))) > 1) {
            $conflicts[] = $key;
            continue;
        }
        $setting->default = $values[0];
    }
    return $conflicts;
}

/**
 * Nach allen Anmeldungen von Theme und Plugins (die liegen auf Prioritaet 10).
 */
function djs_customizer_setup_defaults($wp_customize): void {
    foreach (djs_customizer_apply_setup_defaults($wp_customize, djs_customizer_setups()) as $key) {
        _doing_it_wrong(__FUNCTION__, esc_html(sprintf("wallstreet_pro_options[%s]: Setups mit verschiedenen Vorgaben", $key)), "3.48.2");
    }
}
add_action("customize_register", "djs_customizer_setup_defaults", 1000);
