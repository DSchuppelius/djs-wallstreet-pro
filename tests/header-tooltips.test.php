<?php
/*
 * Created on   : Fri Jan 01 2027
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : header-tooltips.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/header-tooltips.test.php
 * Kopfleiste: Jeder Menuepunkt und jedes Symbol traegt einen Tooltip (title) - im Menue das Titel-Attribut aus der
 * Menueverwaltung, sonst die Beschriftung ohne Auszeichnung (functions/menu/nav_walker.php), an den Symbolen der
 * Werkzeugleiste ihr Name. Der Sprachumschalter zeigt das Kuerzel der aktuellen Sprache als Marke am Symbol
 * (template-parts/global/header/language-switcher.php, .site-lang__badge in src/css/layout.css).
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

/* ---------- Nachbildungen ---------- */

class Walker_Nav_Menu {}
class Walker_Page {}
function apply_filters($hook, $value) { return $value; }
function __($text, $domain = "") { return ["Submenu: %s" => "Untermenü: %s", "Language" => "Sprache", "Search" => "Suchen", "Menu" => "Menü", "Home" => "Startseite"][$text] ?? $text; }
function _n($one, $many, $count, $domain = "") { return $count === 1 ? $one : $many; }
function esc_html__($text, $domain = "") { return esc_html(__($text)); }
function esc_attr__($text, $domain = "") { return esc_attr(__($text)); }
function esc_html_e($text, $domain = "") { echo esc_html(__($text)); }
function esc_attr_e($text, $domain = "") { echo esc_attr(__($text)); }
function esc_html($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8", false); }
function esc_attr($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8", false); }
function esc_url($url): string { return (string) $url; }
function wp_strip_all_tags($text): string { return trim(strip_tags((string) $text)); }
function get_permalink($id): string { return "https://a.test/?p=$id"; }
function get_bloginfo($key): string { return "de-DE"; }
function get_search_form($args = []): void {}
function get_template_part($slug, $name = ""): void {}
function djs_header_search_mode(): string { return $GLOBALS["search_mode"]; }
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static function instance(): self { return new self(); }
    public function get(string $key) { return null; }
}
$languages = [];
function djs_ml_switcher(): array { return $GLOBALS["languages"]; }

require __DIR__ . "/../functions/menu/nav_walker.php";

/** Alle Bedienelemente eines HTML-Stuecks: [Tag, title oder null, Text ohne Auszeichnung]. */
function controls(string $html): array {
    preg_match_all('~<(a|button|summary)\b([^>]*)>(.*?)</\1>~s', $html, $found, PREG_SET_ORDER);
    return array_map(static fn(array $hit): array => [
        $hit[1],
        preg_match('~\stitle="([^"]*)"~', $hit[2], $title) ? html_entity_decode($title[1], ENT_QUOTES, "UTF-8") : null,
        trim(preg_replace('~\s+~', " ", html_entity_decode(strip_tags($hit[3]), ENT_QUOTES, "UTF-8"))),
    ], $found);
}
function menu_item(int $id, string $title, string $url, array $classes = [], string $attr_title = ""): object {
    return (object) ["ID" => $id, "title" => $title, "url" => $url, "classes" => $classes, "attr_title" => $attr_title, "target" => "", "xfn" => ""];
}
function walk(object $item): string {
    $out = "";
    (new DJS_Walker_Nav_Menu())->start_el($out, $item, 0, []);
    return $out;
}
function part(string $file): string {
    ob_start();
    (static function () use ($file): void { include __DIR__ . "/../template-parts/global/header/" . $file; })();
    return (string) ob_get_clean();
}

/* ---------- Hauptmenue ---------- */

check("Eintrag ohne Titel-Attribut: Beschriftung", controls(walk(menu_item(1, "Blog", "/blog/"))), [["a", "Blog", "Blog"]]);
check("Titel-Attribut aus der Menueverwaltung geht vor", controls(walk(menu_item(2, "Kurz", "/lang/", [], "Der volle Titel"))), [["a", "Der volle Titel", "Kurz"]]);
check("Beschriftung mit Auszeichnung und Sonderzeichen", controls(walk(menu_item(3, "<em>Hilfe</em> &amp; Tools", "/hilfe/"))), [["a", "Hilfe & Tools", "Hilfe & Tools"]]);
check("Gruppe ohne Ziel: der Knopf traegt den Tooltip", controls(walk(menu_item(4, "Netzwerk", "#", ["menu-item-has-children"]))), [["button", "Netzwerk", "Netzwerk"]]);
check("Eltern mit Ziel: Link und Aufklapp-Knopf", controls(walk(menu_item(5, "Projekte", "/projekte/", ["menu-item-has-children"]))), [["a", "Projekte", "Projekte"], ["button", "Untermenü: Projekte", ""]]);

$page = (object) ["ID" => 7, "post_title" => "Über <b>mich</b>", "ancestors" => []];
$out  = "";
(new DJS_Walker_Page())->start_el($out, $page, 0, ["pages_with_children" => [7 => true]], 0);
check("Seitenliste ohne Menue: Link und Aufklapp-Knopf", controls($out), [["a", "Über mich", "Über mich"], ["button", "Untermenü: Über mich", "Untermenü: Über mich"]]);

// Nachgeladene Tools (theme.js): ohne vollen Titel gilt die Beschriftung
$theme = file_get_contents(__DIR__ . "/../assets/js/theme.js");
check("Nachgeladene Tools tragen immer einen Tooltip", strpos($theme, "link.title = title || label;") !== false, true);

/* ---------- Werkzeugleiste ---------- */

foreach (["overlay", "dropdown", "none"] as $mode) {
    $GLOBALS["search_mode"] = $mode;
    $missing = array_values(array_filter(controls(part("header-tools.php")), static fn(array $c): bool => (string) $c[1] === ""));
    check("Werkzeugleiste (Suche: $mode): kein Bedienelement ohne Tooltip", $missing, []);
}
$GLOBALS["search_mode"] = "overlay";
check("Werkzeugleiste: Suche und Menue", array_column(controls(part("header-tools.php")), 1), ["Suchen", "Menü"]);

/* ---------- Sprachumschalter ---------- */

$lang = static fn(string $code, string $name, bool $current, bool $available = true): array => ["code" => $code, "tag" => $code, "name" => $name, "url" => "https://a.test/$code/", "current" => $current, "available" => $available];

$languages = [$lang("de", "Deutsch", true)];
check("Eine Sprache: kein Umschalter", part("language-switcher.php"), "");

$languages = [$lang("de", "Deutsch", true), $lang("en", "English", false)];
$html      = part("language-switcher.php");
check("Deutsch: Kuerzel am Symbol", preg_match('~<span class="site-lang__badge" aria-hidden="true">([^<]*)</span>~', $html, $hit) ? $hit[1] : null, "de");
check("Tooltips: Knopf und jede Sprache", array_column(controls($html), 1), ["Sprache", "Deutsch", "English"]);

$languages = [$lang("de", "Deutsch", false), $lang("en", "English", true)];
check("Englisch: Kuerzel am Symbol", preg_match('~site-lang__badge" aria-hidden="true">([^<]*)<~', part("language-switcher.php"), $hit) ? $hit[1] : null, "en");

$languages = [$lang("de", "Deutsch", false), $lang("en", "English", false)];
check("Keine Sprache aktuell: keine leere Marke", strpos(part("language-switcher.php"), "site-lang__badge") === false, true);

// Die Marke braucht ihren Platz am Symbol und darf den Knopf nicht verdecken
$layout = str_replace("\r\n", "\n", file_get_contents(__DIR__ . "/../src/css/layout.css"));
$badge  = preg_match('~\n    \.site-lang__badge \{(.*?)\n    \}~s', $layout, $hit) ? $hit[1] : "";
foreach (["position: absolute", "background: var(--color-primary)", "color: var(--color-primary-content)", "text-transform: uppercase", "pointer-events: none"] as $rule) {
    check("layout.css, .site-lang__badge: $rule", strpos($badge, $rule) !== false, true);
}
check("layout.css: das Symbol ist der Bezug der Marke", (bool) preg_match('~\.site-lang__icon \{[^}]*position: relative~', $layout), true);

echo "$passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
