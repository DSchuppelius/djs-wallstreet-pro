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
         *
         * @param mixed $default Standardwert
         * @param array $control Argumente fuer add_control() (label, section, type ...)
         * @param array $setting Abweichungen von den Vorgaben der Einstellung (sanitize_callback, capability ...)
         */
        protected function option($wp_customize, string $key, $default, array $control, array $setting = []): void {
            $id = $this->theme_options_name . "[" . $key . "]";

            $wp_customize->add_setting($id, $setting + [
                "default" => $default,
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
