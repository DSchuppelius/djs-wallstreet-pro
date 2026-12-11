<?php
/*
 * Created on   : Fri Dec 11 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : theme-colors.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Linkfarbe (functions/theme/theme_colors.php), ohne WordPress: php tests/theme-colors.test.php
 *   - djs_theme_hex_color(): gespeicherte Werte werden zu "#rrggbb" oder "".
 *   - djs_theme_sanitize_hex_color(): was der Customizer speichert, zuruecksetzt oder abweist.
 *   - get_theme_link_color(): leere oder kaputte Werte fallen auf die Voreinstellung zurueck, nie auf Schwarz.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
function add_filter(...$args): bool { return true; }
// Wie wp-includes/formatting.php
function sanitize_hex_color($color) {
    if ("" === $color) {
        return "";
    }
    return preg_match("|^#([A-Fa-f0-9]{3}){1,2}$|", $color) ? $color : null;
}

/** Ersatz fuer die Setup-Klasse: gespeicherte Optionen und Voreinstellungen frei setzbar */
class DJS_Wallstreet_Pro_Theme_Setup {
    public static array $stored = [];
    public static array $defaults = [];
    public static function instance(): self { return new self(); }
    public function get(string $key) { return array_key_exists($key, self::$stored) ? self::$stored[$key] : (self::$defaults[$key] ?? null); }
    public function get_default(string $key) { return self::$defaults[$key] ?? null; }
}

require dirname(__DIR__) . "/functions/theme/theme_colors.php";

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

// Die echte Voreinstellung aus theme_setup_data.php muss selbst eine gueltige Farbe sein
preg_match('/"link_color"\s*=>\s*"([^"]*)"/', file_get_contents(dirname(__DIR__) . "/theme_setup_data.php"), $m);
$default = $m[1] ?? "";
check("Voreinstellung link_color ist eine Hex-Farbe", preg_match('/^#[0-9a-f]{6}$/i', $default) === 1, var_export($default, true));
DJS_Wallstreet_Pro_Theme_Setup::$defaults = ["stylesheet" => "default.css", "link_color" => $default];

// djs_theme_hex_color(): gespeicherter Wert => Ausgabe
foreach ([
    ""         => "",
    "   "      => "",
    "kaputt"   => "",
    "#12345"   => "",
    "#1234567" => "",
    "#ggg"     => "",
    "#2793ff"  => "#2793ff",
    "2793ff"   => "#2793ff",
    " #2793FF "=> "#2793FF",
    "#abc"     => "#aabbcc",
    "ABC"      => "#AABBCC",
] as $in => $out) {
    $got = djs_theme_hex_color($in);
    check("djs_theme_hex_color(" . var_export($in, true) . ")", $got === $out, "erwartet " . var_export($out, true) . ", erhalten " . var_export($got, true));
}
check("djs_theme_hex_color(null)", djs_theme_hex_color(null) === "");

// djs_theme_sanitize_hex_color(): leer => Voreinstellung, ungueltig => null (Customizer weist ab)
$setting = (object) ["default" => $default];
foreach ([
    ""        => $default,
    "  "      => $default,
    "#abc"    => "#aabbcc",
    "2793ff"  => "#2793ff",
    "kaputt"  => null,
    "#12345"  => null,
] as $in => $out) {
    $got = djs_theme_sanitize_hex_color($in, $setting);
    check("djs_theme_sanitize_hex_color(" . var_export($in, true) . ")", $got === $out, "erwartet " . var_export($out, true) . ", erhalten " . var_export($got, true));
}

// get_theme_link_color(): Linkfarbe bei den Grundschemata, sonst die Skin-Farbe aus "stylesheet"
foreach ([
    "dunkel, leere Linkfarbe"        => [["stylesheet" => "default.css", "link_color" => ""], $default],
    "hell, kaputte Linkfarbe"        => [["stylesheet" => "light.css", "link_color" => "kaputt"], $default],
    "Linkfarbe nicht gespeichert"    => [["stylesheet" => "default.css"], $default],
    "Linkfarbe ohne #"               => [["stylesheet" => "light.css", "link_color" => "2793ff"], "#2793ff"],
    "Linkfarbe dreistellig"          => [["stylesheet" => "default.css", "link_color" => "#abc"], "#aabbcc"],
    "dunkle Skin"                    => [["stylesheet" => "#ffc400", "link_color" => "#2793ff"], "#ffc400"],
    "helle Skin (ohne #)"            => [["stylesheet" => "ffc400"], "#ffc400"],
    "unbekanntes Stylesheet"         => [["stylesheet" => "quatsch.css"], $default],
    "leeres Stylesheet"              => [["stylesheet" => ""], $default],
] as $name => [$stored, $out]) {
    DJS_Wallstreet_Pro_Theme_Setup::$stored = $stored;
    $got = get_theme_link_color();
    check("get_theme_link_color(): $name", $got === $out, "erwartet " . var_export($out, true) . ", erhalten " . var_export($got, true));
}

echo $failed ? "\n$failed von " . ($failed + $passed) . " Pruefungen fehlgeschlagen.\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
