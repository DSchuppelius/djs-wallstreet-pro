<?php
/*
 * Created on   : Wed Dec 23 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : service-card.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/service-card.test.php
 *   - Bildhintergrund der Services (Feld "service_image_bg" des Post-Types-Plugins): djs_service_item()
 *     liest nur Hex-Farben, immer sechsstellig; alles andere heisst keine Farbe.
 *   - template-parts/service/card.php setzt die Farbe als --service-image-bg an die Karte, nur wenn ein
 *     Bild gezeigt wird (nicht beim Symbol) - auch wenn ein Aufrufer einen ungeprueften Wert uebergibt.
 *   - Die Stile nehmen die Farbe: alle Bilder der Karten, Stil 4 statt seines weissen Felds.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");

$failed = 0;
$passed = 0;
function check(string $name, $actual, $expected): void {
    global $failed, $passed;
    if ($actual === $expected) {
        $passed++;
        return;
    }
    $failed++;
    echo "FEHLER: $name\n  erwartet: " . var_export($expected, true) . "\n  erhalten: " . var_export($actual, true) . "\n";
}

// WordPress, so weit die Dateien beim Laden, djs_service_item() und die Karte es brauchen
$meta = [];       // [Post-ID => [Schluessel => Wert]]
$thumbnail = [];  // [Post-ID => bool]
function add_filter($hook, $callback, $priority = 10, $args = 1) {}
function add_action($hook, $callback, $priority = 10, $args = 1) {}
function __($text, $domain = "") { return $text; }
function get_the_ID() { return 0; }
function get_post_meta(int $post_id, string $key = "", bool $single = false) { return $GLOBALS["meta"][$post_id][$key] ?? ""; }
function get_the_title($post_id = 0): string { return "Die Firma"; }
function get_permalink($post_id = 0): string { return "https://example.de/service/" . $post_id . "/"; }
function has_post_thumbnail($post_id = null): bool { return $GLOBALS["thumbnail"][$post_id] ?? false; }
function get_the_post_thumbnail($post_id = null, $size = "", $attr = []): string { return '<img class="service-card__img" src="logo.svg" alt="">'; }
function djs_card_image_loading(): array { return ["loading" => "lazy"]; }
function djs_image_loading_attrs(array $attrs): string { return ' loading="lazy"'; }
define("THEME_ASSETS_PATH_URI", "https://example.de/wp-content/themes/djs-wallstreet-pro/assets");
function djs_link_context_html(string $title): string { return ""; }
function sanitize_text_field($text): string { return trim(strip_tags((string) $text)); }
function wp_kses_post($text): string { return (string) $text; }
function esc_html($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8"); }
function esc_attr($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8"); }
function esc_url($url): string { return (string) $url; }
// Wie in WordPress (wp-includes/formatting.php)
function sanitize_hex_color($color) {
    if ("" === $color) {
        return "";
    }
    return preg_match("|^#([A-Fa-f0-9]{3}){1,2}$|", $color) ? $color : null;
}

$wurzel = dirname(__DIR__);
require $wurzel . "/functions/theme/theme_colors.php";
require $wurzel . "/functions/theme/posttypes.php";

// Rendert die Karte wie die Abschnitte (get_template_part mit $args)
function karte(array $item, int $variant = 1): string {
    $args = ["item" => $item, "variant" => $variant, "index" => 2];
    ob_start();
    include dirname(__DIR__) . "/template-parts/service/card.php";
    return (string) ob_get_clean();
}
function stil(string $html): string {
    return preg_match('/<article [^>]*style="([^"]*)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : "?";
}

/* djs_service_item(): nur Hex-Farben, sechsstellig */

$thumbnail[7] = true;
foreach ([
    "#20364B" => "#20364B",
    " #20364b " => "#20364b",
    "#abc" => "#aabbcc",
    "20364B" => "#20364B",
    "" => "",
    "red" => "",
    "#12345" => "",
    "#fff; background:url(x)" => "",
    "#fff\"><b>" => "",
] as $gespeichert => $erwartet) {
    $meta[7] = ["service_image_bg" => $gespeichert];
    check("Item: aus " . var_export($gespeichert, true), djs_service_item(7)["image_bg"], $erwartet);
}
check("Demo-Karten haben das Feld (leer)", array_unique(array_column(djs_service_demo(), "image_bg")), [""]);

/* Karte: Variable nur mit Bild und gueltiger Farbe */

$meta[7] = ["service_image_bg" => "#20364B"];
$item = djs_service_item(7);
check("Karte: Farbe an der Karte", stil(karte($item)), "--i: 2; --service-image-bg: #20364B");
check("Karte: in jedem Stil", array_unique(array_map(static fn(int $v): string => stil(karte($item, $v)), range(1, 6))), ["--i: 2; --service-image-bg: #20364B"]);
check("Karte: Bild hat die Klasse has-image", str_contains(karte($item), "reveal has-image"), true);

$meta[7] = [];
check("Karte: ohne Farbe wie bisher", stil(karte(djs_service_item(7))), "--i: 2");

$meta[8] = ["service_image_bg" => "#20364B", "service_icon_target" => "on", "service_icon_image" => "fa-bolt"];
$thumbnail[8] = true;
check("Karte: mit Symbol keine Farbe", stil(karte(djs_service_item(8))), "--i: 2");

$meta[9] = ["service_image_bg" => "#20364B"];
check("Karte: ohne Bild keine Farbe", stil(karte(djs_service_item(9))), "--i: 2");

// Ein Aufrufer, der das Item selbst baut: ungepruefte Werte kommen nicht in das Attribut
$fremd = ["image_bg" => "red; background-image: url(https://evil.example/x)"] + djs_service_item(7);
$fremd["image"] = '<img class="service-card__img" src="x.png" alt="">';
check("Karte: ungepruefter Wert faellt weg", stil(karte($fremd)), "--i: 2");
$fremd["image_bg"] = "#ABC";
check("Karte: Kurzform wird sechsstellig", stil(karte($fremd)), "--i: 2; --service-image-bg: #AABBCC");
$alt = $fremd;
unset($alt["image_bg"]);
check("Karte: Item ohne Feld (aeltere Aufrufer)", stil(karte($alt)), "--i: 2");

/* Stile */

$css = (string) file_get_contents($wurzel . "/src/css/sections.css");
check(
    "CSS: Bilder der Karten nehmen die Farbe",
    preg_match('/\.service-card__visual img \{\s*background-color: var\(--service-image-bg, transparent\);/', $css),
    1
);
check(
    "CSS: Stil 4 nimmt die Farbe statt Weiss",
    preg_match('/\.service-card--v4 :is\(\.service-card__img, \.service-card__visual img\) \{[^}]*background: var\(--service-image-bg, #fff\);/', $css),
    1
);
check("CSS: kein festes Weiss mehr hinter den Bildern von Stil 4", preg_match('/\.service-card--v4 :is\([^)]*\) \{[^}]*background: #fff;/', $css), 0);

echo "$passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
