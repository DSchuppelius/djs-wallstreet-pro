<?php
/*
 * Created on   : Wed Dec 23 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : style-options.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Stil-Einstellungen (functions/theme/style_options.php), ohne WordPress:
 * php tests/style-options.test.php
 *   - Gespeicherte Werte: unbekannte, leere und fremde gelten als die Vorgabe, auch beim Speichern.
 *   - Klassen: die Vorgabe setzt keine, jeder andere Wert <Praefix>-<Wert>, in der Reihenfolge der Liste.
 *   - Texte: je Einstellung Name, Beschreibung und je Wert ein Name, in der Reihenfolge der Werte.
 *   - Das <html> der Website traegt die Klassen (djs_html_theme_attr), ohne gewaehlte Einstellung keine.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
function __($text, $domain = "") { return $text; }
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static array $values = [];
    public static function instance(): self { return new self(); }
    public function get(string $name) { return self::$values[$name] ?? null; }
}

require dirname(__DIR__) . "/functions/theme/style_options.php";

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

// --- Gespeicherte Werte ---------------------------------------------------------------------------
foreach (DJS_STYLE_OPTIONS as $option => $entry) {
    $default = $entry['values'][0];
    foreach ([null, "", "gibt-es-nicht", "CLASSIC", " " . $entry['values'][1]] as $stored) {
        DJS_Wallstreet_Pro_Theme_Setup::$values = [$option => $stored];
        $shown = var_export($stored, true);
        check("$option: $shown gilt als die Vorgabe", djs_style_option($option) === $default, djs_style_option($option));
        check("$option: $shown wird als die Vorgabe gespeichert", djs_style_option_sanitize($option, $stored) === $default);
    }
    foreach ($entry['values'] as $value) {
        DJS_Wallstreet_Pro_Theme_Setup::$values = [$option => $value];
        check("$option: $value bleibt", djs_style_option($option) === $value && djs_style_option_sanitize($option, $value) === $value);
        $class = djs_style_option_class($option, $value);
        check("$option: Klasse fuer $value", $class === ($value === $default ? "" : $entry['prefix'] . "-" . $value), $class);
    }
    check("$option: fremder Wert ohne Klasse", djs_style_option_class($option, "gibt-es-nicht") === "");
}
check("unbekannte Einstellung: keine Klasse", djs_style_option_class("gibt_es_nicht", "x") === "");
check("unbekannte Einstellung: leerer Wert", djs_style_option("gibt_es_nicht") === "" && djs_style_option_sanitize("gibt_es_nicht", "x") === "");

// --- Klassen am <html> ----------------------------------------------------------------------------
DJS_Wallstreet_Pro_Theme_Setup::$values = [];
check("ohne Wahl keine Klassen", djs_style_option_classes() === []);
$all = [];
$expected = [];
foreach (DJS_STYLE_OPTIONS as $option => $entry) {
    $last = end($entry['values']);
    $all[$option] = $last;
    $expected[] = $entry['prefix'] . "-" . $last;
}
DJS_Wallstreet_Pro_Theme_Setup::$values = $all;
check("alle gewaehlt: Klassen in der Reihenfolge der Liste", djs_style_option_classes() === $expected, implode(" ", djs_style_option_classes()));

// --- Texte -----------------------------------------------------------------------------------------
$texts = djs_style_option_texts();
check("Texte fuer genau die Einstellungen der Liste", array_keys($texts) === array_keys(DJS_STYLE_OPTIONS), implode(", ", array_keys($texts)));
foreach (DJS_STYLE_OPTIONS as $option => $entry) {
    $text = $texts[$option] ?? [];
    check("$option: Name und Beschreibung", ($text['label'] ?? "") !== "" && ($text['description'] ?? "") !== "");
    check("$option: je Wert ein Name, in der Reihenfolge der Werte", array_keys($text['choices'] ?? []) === $entry['values'], implode(", ", array_keys($text['choices'] ?? [])));
}

// --- <html> der Website ----------------------------------------------------------------------------
$frame = (string) file_get_contents(dirname(__DIR__) . "/functions/theme/frame.php");
check("djs_html_theme_attr setzt die Klassen", (bool) preg_match('~function djs_html_theme_attr\(\).*?djs_style_option_classes\(\).*?class=~s', $frame));

echo $failed ? "$failed fehlgeschlagen, $passed bestanden\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
