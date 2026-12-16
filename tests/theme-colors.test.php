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
 *   - djs_theme_luminance(), djs_theme_contrast(), djs_theme_mix(): Rechnung nach WCAG 2 bzw. color-mix().
 *   - djs_theme_surface_color(): Themefarbe als Flaeche erreicht 4,5:1 (auch unter dem Glanz), behaelt
 *     den Farbton und wird nicht dunkler (bzw. heller) als noetig.
 *   - djs_theme_text_color(): Themefarbe als Text erreicht 4,5:1 auf der unguenstigsten hellen bzw.
 *     dunklen Flaeche (auch auf einer Kachel darauf), und diese Flaechen passen zu den Glas-Tokens
 *     in tokens.css.
 *   - Feste Farben in tokens.css (--action-*) haben die Flaechen, die djs_theme_surface_color() rechnet,
 *     und keine Regel setzt --color-primary lokal ohne die Flaechen (sie sind am :root aufgeloest).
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

// Rechnung nach WCAG 2
$near = static fn(float $a, float $b, float $eps = 0.005): bool => abs($a - $b) < $eps;
check("Leuchtdichte Weiss", $near(djs_theme_luminance("#ffffff"), 1.0));
check("Leuchtdichte Schwarz", $near(djs_theme_luminance("#000000"), 0.0));
check("Leuchtdichte #777777", $near(djs_theme_luminance("#777777"), 0.1845));
check("Kontrast Weiss/Schwarz 21:1", $near(djs_theme_contrast("#ffffff", "#000000"), 21.0));
check("Kontrast ist symmetrisch", $near(djs_theme_contrast("#00c2a9", "#ffffff"), djs_theme_contrast("#ffffff", "#00c2a9"), 1e-9));
check("Kontrast #777777 auf Weiss 4,48:1", $near(djs_theme_contrast("#777777", "#ffffff"), 4.48));
check("Mischung 0 %", djs_theme_mix("#00c2a9", "#000000", 0.0) === "#00c2a9");
check("Mischung 100 %", djs_theme_mix("#00c2a9", "#000000", 1.0) === "#000000");
check("Mischung 50 % zu Weiss", djs_theme_mix("#ff0000", "#ffffff", 0.5) === "#ff8080");

// Themefarbe als Flaeche: Werte, die CHANGELOG und Doku nennen
check("Flaeche #00c2a9", djs_theme_surface_color("#00c2a9") === "#008674", djs_theme_surface_color("#00c2a9"));
check("Flaeche #00c2a9 unter dem Glanz", djs_theme_surface_color("#00c2a9", "#ffffff", 4.5, DJS_THEME_SHINE) === "#006e60", djs_theme_surface_color("#00c2a9", "#ffffff", 4.5, DJS_THEME_SHINE));

// Fuer viele Farben: 4,5:1, gleicher Farbton, nicht weiter gemischt als noetig
$rgb = static fn(string $hex): array => sscanf($hex, "#%02x%02x%02x");
foreach (["#00c2a9", "#2793ff", "#ffc400", "#c1c1c1", "#ff0000", "#7fff00", "#ffffff", "#e91e63", "#1c1d22", "#5a5a5a"] as $color) {
    foreach (["#ffffff", "#000000"] as $text) {
        foreach ([0.0, DJS_THEME_SHINE] as $shine) {
            $name    = "djs_theme_surface_color($color, $text" . ($shine ? ", Glanz" : "") . ")";
            $surface = djs_theme_surface_color($color, $text, 4.5, $shine);
            $light   = $text === "#ffffff";
            // unguenstigster Teil der Flaeche: bei heller Schrift die aufgehellte Glanzkante
            $worst   = $light && $shine ? djs_theme_mix($surface, "#ffffff", $shine) : $surface;
            check("$name erreicht 4,5:1", djs_theme_contrast($text, $worst) >= 4.5, "$surface: " . round(djs_theme_contrast($text, $worst), 2) . ":1");
            check("$name ist eine Hex-Farbe", preg_match('/^#[0-9a-f]{6}$/', $surface) === 1, $surface);
            if ($surface === $color) {
                continue; // reichte schon
            }
            // Farbton: Mischung zu Schwarz (helle Schrift) bzw. Weiss - ein Anteil t fuer alle Kanaele
            $to = $light ? 0 : 255;
            [$o, $s] = [$rgb($color), $rgb($surface)];
            $k = array_search(max(array_map(static fn($a, $b) => abs($a - $b), $o, $s)), array_map(static fn($a, $b) => abs($a - $b), $o, $s), true);
            $t = ($o[$k] - $s[$k]) / ($o[$k] - $to);
            $same_hue = true;
            foreach ([0, 1, 2] as $i) {
                $same_hue = $same_hue && abs($o[$i] + ($to - $o[$i]) * $t - $s[$i]) <= 1;
            }
            check("$name behaelt den Farbton", $same_hue, "$color -> $surface");
            // Etwas weniger gemischt reicht nicht mehr
            $less       = djs_theme_mix($color, $light ? "#000000" : "#ffffff", max(0, $t - 0.02));
            $less_worst = $light && $shine ? djs_theme_mix($less, "#ffffff", $shine) : $less;
            check("$name nicht weiter als noetig", djs_theme_contrast($text, $less_worst) < 4.5, "$color -> $surface, mit 2 % weniger $less: " . round(djs_theme_contrast($text, $less_worst), 2) . ":1");
        }
    }
}
check("Flaeche, die schon reicht, bleibt", djs_theme_surface_color("#1c1d22") === "#1c1d22");

// Themefarbe als Text: 4,5:1 auf dem unguenstigsten Grund, nicht weiter gemischt als noetig
foreach (["#00c2a9", "#2793ff", "#ffc400", "#c1c1c1", "#e91e63", "#7fff00", "#1c1d22", "#ffffff"] as $color) {
    foreach (["hell" => DJS_THEME_LIGHT_GROUND, "dunkel" => DJS_THEME_DARK_GROUND, "dunkle Kachel" => DJS_THEME_DARK_TILE] as $schema => $ground) {
        $text = djs_theme_text_color($color, $ground);
        check("Textfarbe $color ($schema) erreicht 4,5:1", djs_theme_contrast($text, $ground) >= 4.5, "$text: " . round(djs_theme_contrast($text, $ground), 2) . ":1");
        if ($text !== $color) {
            $to = $schema === "hell" ? "#000000" : "#ffffff";
            // Anteil t aus dem Kanal mit der groessten Aenderung, 2 % weniger reicht nicht
            [$o, $s] = [sscanf($color, "#%02x%02x%02x"), sscanf($text, "#%02x%02x%02x")];
            $diff = array_map(static fn($a, $b) => abs($a - $b), $o, $s);
            $k    = array_search(max($diff), $diff, true);
            $t    = ($o[$k] - $s[$k]) / ($o[$k] - ($schema === "hell" ? 0 : 255));
            check("Textfarbe $color ($schema) nicht weiter als noetig", djs_theme_contrast(djs_theme_mix($color, $to, max(0, $t - 0.02)), $ground) < 4.5, $text);
        }
    }
}

// Die Gruende passen zu tokens.css: helle Kachel ueber Schwarz, dunkle Inhaltsflaeche deckend
$css    = dirname(__DIR__) . "/src/css";
$tokens = file_get_contents("$css/tokens.css");
$block  = static function (string $kopf) use ($tokens): string {
    return preg_match('/' . $kopf . '\s*\{(.*?)\r?\n\}/s', $tokens, $m) ? $m[1] : "";
};
$rgba = static function (string $block, string $name): ?array {
    return preg_match('/' . $name . ':\s*rgb\((\d+) (\d+) (\d+) \/ ([\d.]+)\)/', $block, $m) ? array_map("floatval", array_slice($m, 1)) : null;
};
$hell   = $rgba($block('\[data-theme="wallstreet-light"\],\s*:root:not\(\[data-theme\]\)'), "--glass-tile");
$dunkel = $rgba($block(':root,\s*\[data-theme\]'), "--glass-panel");
check("tokens.css: helles --glass-tile gefunden", $hell !== null);
check("tokens.css: dunkles --glass-panel gefunden", $dunkel !== null);
if ($hell && $dunkel) {
    $ueberSchwarz = vsprintf("#%02x%02x%02x", array_map(static fn($c) => (int) round($c * $hell[3]), array_slice($hell, 0, 3)));
    $deckend      = vsprintf("#%02x%02x%02x", array_slice($dunkel, 0, 3));
    check("DJS_THEME_LIGHT_GROUND = --glass-tile hell ueber Schwarz", DJS_THEME_LIGHT_GROUND === $ueberSchwarz, "steht " . DJS_THEME_LIGHT_GROUND . ", aus tokens.css $ueberSchwarz");
    check("DJS_THEME_DARK_GROUND = --glass-panel dunkel deckend", DJS_THEME_DARK_GROUND === $deckend, "steht " . DJS_THEME_DARK_GROUND . ", aus tokens.css $deckend");

    // Kachel ueber der deckenden Inhaltsflaeche; mit weniger Transparenz (eigene Werte) nicht heller
    $kacheln = array_map(static fn(array $k): string => vsprintf("#%02x%02x%02x", array_map(static fn($c, $d) => (int) round($c * $k[3] + $d * (1 - $k[3])), array_slice($k, 0, 3), array_slice($dunkel, 0, 3))), array_values(array_filter(
        array_map(static fn(string $wert): array => array_map("floatval", preg_split('/[\s\/]+/', $wert)), preg_match_all('/--glass-tile:\s*rgb\(([^)]+)\)/', $tokens, $m) ? $m[1] : []),
        static fn(array $k): bool => $k[0] < 128
    )));
    check("tokens.css: dunkle --glass-tile gefunden", count($kacheln) >= 2, implode(", ", $kacheln));
    check("DJS_THEME_DARK_TILE = --glass-tile dunkel ueber der Inhaltsflaeche", ($kacheln[0] ?? "") === DJS_THEME_DARK_TILE, "steht " . DJS_THEME_DARK_TILE . ", aus tokens.css " . ($kacheln[0] ?? "-"));
    foreach ($kacheln as $kachel) {
        check("dunkle Kachel $kachel ist nicht heller als DJS_THEME_DARK_TILE", djs_theme_luminance($kachel) <= djs_theme_luminance(DJS_THEME_DARK_TILE) + 0.0001);
    }
}

// Kacheln der Toolbox auf der Inhaltsflaeche tragen Links: Sie nehmen die Textfarbe fuer Kacheln
$sections = file_get_contents("$css/sections.css");
foreach ([".tool-box__group", ".entry-content .tool-favs__list li"] as $selektor) {
    check("$selektor nimmt --primary-text-on-tile", preg_match('/^\s*' . preg_quote($selektor, "/") . '\s*\{[^}]*background:\s*var\(--glass-tile\);[^}]*--primary-text:\s*var\(--primary-text-on-tile\)/m', $sections) === 1);
}

// Feste Farben in tokens.css: Flaechen wie gerechnet
preg_match_all('/--action-([a-z]+):\s*(#[0-9a-f]{6});/i', $tokens, $farben, PREG_SET_ORDER);
check("tokens.css: Farben fuer data-action gefunden", count($farben) >= 2, (string) count($farben));
foreach ($farben as [, $name, $farbe]) {
    foreach (["surface" => 0.0, "surface-shine" => DJS_THEME_SHINE] as $stufe => $shine) {
        preg_match('/--action-' . $name . '-' . $stufe . ':\s*(#[0-9a-f]{6});/i', $tokens, $m);
        $soll = djs_theme_surface_color($farbe, "#ffffff", 4.5, $shine);
        check("--action-$name-$stufe = djs_theme_surface_color($farbe)", strtolower($m[1] ?? "") === $soll, "steht: " . ($m[1] ?? "fehlt") . ", gerechnet: $soll");
    }
}

// Lokales --color-primary nur zusammen mit den Flaechen (ausser in den Schema-Definitionen)
foreach (glob("$css/*.css") as $datei) {
    if (in_array(basename($datei), ["tokens.css", "theme.css"], true)) {
        continue;
    }
    preg_match_all('/([^{}]*)\{([^{}]*)\}/', preg_replace('#/\*.*?\*/#s', "", file_get_contents($datei)), $regeln, PREG_SET_ORDER);
    foreach ($regeln as [, $wer, $was]) {
        if (preg_match('/--color-primary\s*:/', $was)) {
            check(basename($datei) . ": " . trim(preg_replace('/\s+/', " ", $wer)) . " setzt mit --color-primary auch --primary-surface und --primary-surface-shine",
                preg_match('/--primary-surface\s*:/', $was) && preg_match('/--primary-surface-shine\s*:/', $was));
        }
    }
}

echo $failed ? "\n$failed von " . ($failed + $passed) . " Pruefungen fehlgeschlagen.\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
