<?php
/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : customizer-defaults.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Vorgaben des Customizers, ohne WordPress: php tests/customizer-defaults.test.php
 * Der Customizer soll zeigen, was die Website zeigt, solange nichts gespeichert ist. Bisher brachte
 * jede Einstellung eine eigene Vorgabe mit, und 21 wichen vom Setup ab.
 *   - Das Theme meldet seine Einstellungen ohne eigene Vorgabe an, jede hat eine im Theme-Setup, und
 *     nach djs_customizer_setup_defaults() ist es genau diese.
 *   - Schalter (checkbox) haben true/false als Vorgabe, Auswahlen (select, radio) eine ihrer Optionen.
 *   - Theme-Mods (Logo, verkleinerter Header) nehmen ihre Vorgabe aus djs_theme_mod_defaults().
 *   - Den Call-out-Bereich meldet das Theme selbst an, auch ohne Post-Types-Plugin, und sagt es dem
 *     Plugin per Theme-Support (sonst bietet das Plugin ihn an).
 *   - djs_customizer_apply_setup_defaults() mit den Setups der Plugins: Vorgabe des Setups, das den
 *     Schluessel fuehrt; gleiche Werte in zwei Setups; widerspruechliche Werte; ohne Setup.
 *   - Jede Typografie-Variable aus custom_style.php wird im CSS gelesen.
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");
define("THEME_FUNCTIONS_PATH", $wurzel . "/functions");

// --- WordPress-Ersatz -------------------------------------------------------------------------
$hooks = [];
$falsch = [];
function add_action(string $hook, $callback, int $priority = 10, int $args = 1): bool {
    $GLOBALS["hooks"][$hook][$priority][] = $callback;
    return true;
}
function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): bool {
    return add_action($hook, $callback, $priority, $args);
}
function apply_filters(string $hook, $value) { return $value; }
function __($text, $domain = "") { return $text; }
function esc_html__($text, $domain = "") { return $text; }
function esc_attr__($text, $domain = "") { return $text; }
function _x($text, $context, $domain = "") { return $text; }
function esc_html($text) { return $text; }
function esc_attr($text) { return $text; }
function esc_url($url) { return $url; }
function wp_kses_post($text) { return $text; }
function _doing_it_wrong($function, $message, $version) { $GLOBALS["falsch"][] = $message; }
function get_theme_mod($name, $default = false) { return $default; }
// Im Netzwerk: auch die Texte, die nur dort erscheinen (security.txt), laufen mit
function is_multisite(): bool { return true; }
function get_theme_support($feature, ...$args) { return $feature === "custom-logo" ? [["width" => 300, "height" => 50, "flex-width" => true, "flex-height" => true]] : false; }

// Setup-Basis aus dem Core-Plugin, verkleinert: Vorgaben samt Uebersetzung ueber __isset/__get
abstract class DJS_Setup {
    protected $data = [];
    protected function __construct() {}
    abstract protected function get_initial_setup();
    abstract protected function get_translated_setup();
    protected function load_current_setup() {
        $initial = $this->get_initial_setup();
        $this->data = array_merge($initial, array_intersect_key($this->get_translated_setup(), $initial));
    }
    public function __isset($key) { return isset($this->data[$key]); }
    public function __get($key) { return $this->data[$key] ?? null; }
    public function get($key) { return $this->__get($key); }
}

class WP_Customize_Control {
    public $id;
    public $args;
    public function __construct($manager, $id, $args = []) {
        $this->id = $id;
        $this->args = $args;
    }
}
class WP_Customize_Color_Control extends WP_Customize_Control {}
class WP_Customize_Media_Control extends WP_Customize_Control {}
class WP_Customize_Image_Control extends WP_Customize_Control {}
class WP_Customize_Cropped_Image_Control extends WP_Customize_Image_Control {}

// Nimmt auf, was angemeldet wird
class Customizer_Recorder {
    public $settings = [];
    public $setting_args = [];
    public $controls = [];
    public function add_setting($id, $args = []) {
        $setting = new stdClass();
        $setting->id = $id;
        $setting->default = $args["default"] ?? "";
        $this->settings[$id] = $setting;
        $this->setting_args[$id] = $args;
        return $setting;
    }
    public function settings() { return $this->settings; }
    public function add_control($id, $args = []) {
        if ($id instanceof WP_Customize_Control) {
            $this->controls[$id->id] = $id->args;
        } else {
            $this->controls[$id] = $args;
        }
    }
    public function __call($name, $args) { return null; } // add_section, add_panel, remove_control ...
}

$failed = 0;
$passed = 0;
function check(string $name, bool $ok, string $detail = ""): void {
    global $failed, $passed;
    if ($ok) {
        $passed++;
        return;
    }
    $failed++;
    echo "FEHLER: $name" . ($detail !== "" ? "\n  $detail" : "") . "\n";
}

// --- Theme laden wie functions.php: Setup, Ausgabe, die Customizer-Dateien in derselben Reihenfolge
require $wurzel . "/functions/theme/social_networks.php";
require $wurzel . "/theme_setup_data.php";
require $wurzel . "/functions/scripts/custom_style.php";
require $wurzel . "/functions/theme/accent_style.php";
require $wurzel . "/functions/theme/tile_style.php";
require $wurzel . "/functions/theme/style_options.php";
require $wurzel . "/functions/theme/color_schemes.php";
require $wurzel . "/functions/theme/console_greeting.php";
require $wurzel . "/functions/font/site_fonts.php";
preg_match_all("~'(customizer/[a-z0-9_/-]+)'~", file_get_contents($wurzel . "/functions.php"), $treffer);
check("functions.php nennt die Customizer-Dateien", count($treffer[1]) > 5, implode(", ", $treffer[1]));
foreach ($treffer[1] as $datei) {
    require_once THEME_FUNCTIONS_PATH . "/" . $datei . ".php";
}

$wp_customize = new Customizer_Recorder();
$register = $hooks["customize_register"] ?? [];
ksort($register);
foreach ($register as $callbacks) {
    foreach ($callbacks as $callback) {
        $callback($wp_customize);
    }
}
check("djs_customizer_setup_defaults() laeuft nach den Anmeldungen", isset($register[1000]) && in_array("djs_customizer_setup_defaults", $register[1000], true));
check("keine widerspruechlichen Vorgaben", $falsch === [], implode("\n  ", $falsch));

$setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
$optionen = 0;
foreach ($wp_customize->settings as $id => $setting) {
    $control = $wp_customize->controls[$id] ?? [];
    if (preg_match('/^wallstreet_pro_options\[(.+)\]$/', $id, $m)) {
        $key = $m[1];
        $optionen++;
        check("$key: ohne eigene Vorgabe angemeldet", !array_key_exists("default", $wp_customize->setting_args[$id]));
        check("$key: Vorgabe im Theme-Setup", isset($setup->$key));
        check("$key: Vorgabe des Setups eingetragen", $setting->default === $setup->$key, var_export($setting->default, true) . " statt " . var_export($setup->$key, true));
    } elseif (array_key_exists($id, djs_theme_mod_defaults())) {
        check("$id: Vorgabe aus djs_theme_mod_defaults()", $setting->default === djs_theme_mod_defaults()[$id], var_export($setting->default, true));
    } else {
        check("$id: Einstellung des Themes ist bekannt", false, "weder wallstreet_pro_options noch djs_theme_mod_defaults()");
        continue;
    }

    $typ = $control["type"] ?? "";
    if ($typ === "checkbox") {
        check("$id: Schalter mit true/false als Vorgabe", is_bool($setting->default), var_export($setting->default, true));
    }
    if (in_array($typ, ["select", "radio"], true) && isset($control["choices"])) {
        $werte = array_map("strval", array_keys($control["choices"]));
        check("$id: Vorgabe ist eine der Optionen", in_array((string) $setting->default, $werte, true), var_export($setting->default, true) . " nicht in " . implode(", ", $werte));
    }
}
check("Einstellungen des Themes gefunden", $optionen > 80, (string) $optionen);
check("Theme-Mods angemeldet", count(array_intersect_key($wp_customize->settings, djs_theme_mod_defaults())) === count(djs_theme_mod_defaults()));

// Call-out: Schluessel und Ausgabe gehoeren dem Theme - angemeldet auch ohne Post-Types-Plugin (das
// dieser Test nicht laedt), im eigenen Abschnitt; der Theme-Support haelt das Plugin davon ab
$callout = array_values(array_filter(array_keys($wp_customize->settings), static fn(string $id): bool => str_contains($id, "[call_out_")));
check("Call-out vom Theme angemeldet", count($callout) === 6, implode(", ", $callout));
foreach ($callout as $id) {
    check("$id: im Abschnitt des Call-outs", ($wp_customize->controls[$id]["section"] ?? "") === "callout_section");
}
check("Theme-Support fuer den Call-out", str_contains(file_get_contents($wurzel . "/functions.php"), "add_theme_support('djs-wallstreet-pro-callout');"));

// --- Setups der Plugins -----------------------------------------------------------------------
class Fake_Setup {
    private $werte;
    public function __construct(array $werte) { $this->werte = $werte; }
    public function __isset($key) { return isset($this->werte[$key]); }
    public function __get($key) { return $this->werte[$key] ?? null; }
}
$manager = new Customizer_Recorder();
foreach (["nur_theme", "nur_plugin", "beide_gleich", "beide_verschieden", "ohne_setup"] as $key) {
    $manager->add_setting("wallstreet_pro_options[$key]", ["default" => "alt"]);
}
$manager->add_setting("andere_option[nur_theme]", ["default" => "alt"]);
$konflikte = djs_customizer_apply_setup_defaults($manager, [
    new Fake_Setup(["nur_theme" => "Theme", "beide_gleich" => "100", "beide_verschieden" => "blog"]),
    new Fake_Setup(["nur_plugin" => false, "beide_gleich" => "100", "beide_verschieden" => "service,blog"]),
]);
$vorgabe = static fn(string $id) => $manager->settings[$id]->default;
check("Vorgabe aus dem Theme-Setup", $vorgabe("wallstreet_pro_options[nur_theme]") === "Theme");
check("Vorgabe aus dem Setup eines Plugins (auch false)", $vorgabe("wallstreet_pro_options[nur_plugin]") === false);
check("gleiche Vorgabe in zwei Setups", $vorgabe("wallstreet_pro_options[beide_gleich]") === "100");
check("widerspruechliche Vorgaben bleiben und werden gemeldet", $vorgabe("wallstreet_pro_options[beide_verschieden]") === "alt" && $konflikte === ["beide_verschieden"], json_encode($konflikte));
check("ohne Setup bleibt die Vorgabe", $vorgabe("wallstreet_pro_options[ohne_setup]") === "alt");
check("andere Optionen bleiben", $vorgabe("andere_option[nur_theme]") === "alt");

// --- Typografie: jede Variable aus custom_style.php liest das CSS --------------------------------
$quelle = file_get_contents($wurzel . "/functions/scripts/custom_style.php");
$css = "";
foreach (glob($wurzel . "/src/css/*.css") as $datei) {
    $css .= file_get_contents($datei);
}
check("Typografie-Gruppen in custom_style.php", preg_match('/\$groups\s*=\s*\[(.*?)\];/s', $quelle, $gruppen) === 1);
preg_match_all("/'([a-z-]+)'\s*=>\s*'[a-z_]+'/", $gruppen[1] ?? "", $namen);
check("Typografie-Gruppen gefunden", count($namen[1]) >= 9, implode(", ", $namen[1]));
foreach ($namen[1] as $name) {
    foreach (["font-size", "font-weight", "font-style"] as $teil) {
        check("--$name-$teil wird im CSS gelesen", strpos($css, "var(--$name-$teil") !== false);
    }
}

echo $failed === 0 ? "Alle $passed Pruefungen bestanden.\n" : "$failed von " . ($passed + $failed) . " Pruefungen fehlgeschlagen.\n";
exit($failed === 0 ? 0 : 1);
