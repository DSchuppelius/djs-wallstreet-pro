<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : support.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer functions/theme/support.php ohne WordPress: php tests/support.test.php
 *   - wo der Spenden-Abschnitt steht: Tools, Beitraege, Mediathek je Art, Shortcode
 *   - welcher Satz dort steht, eigene Texte gehen vor
 *   - Sprungmarke der Mediathek und der Link dorthin am Plattenteller
 */

PHP_SAPI === "cli" || exit;
define("ABSPATH", __DIR__ . "/");

/* ---------- Nachbildungen ---------- */

$options = [];
$filters = [];

class DJS_Wallstreet_Pro_Theme_Setup {
    public static function instance(): self {
        return new self();
    }
    public function get(string $key) {
        return $GLOBALS["options"][$key] ?? null;
    }
}
function apply_filters(string $hook, $value, ...$args) {
    return isset($GLOBALS["filters"][$hook]) ? $GLOBALS["filters"][$hook]($value, ...$args) : $value;
}
function add_shortcode(string $tag, callable $callback): void {
    $GLOBALS["shortcode"] = $callback;
}
function shortcode_atts(array $pairs, array $atts, string $tag = ""): array {
    return array_merge($pairs, array_intersect_key($atts, $pairs));
}
function sanitize_html_class(string $class): string {
    return (string) preg_replace("/[^A-Za-z0-9_-]/", "", $class);
}
function __(string $text, string $domain = ""): string {
    return $text;
}
function esc_html(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES);
}
function esc_attr(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES);
}
function esc_url(string $url): string {
    return htmlspecialchars($url, ENT_QUOTES);
}
function wp_kses_post(string $html): string {
    return $html;
}

require dirname(__DIR__) . "/functions/theme/support.php";

$passed = $failed = 0;
function check(string $name, $is, $should): void {
    if ($is === $should) {
        $GLOBALS["passed"]++;
        return;
    }
    $GLOBALS["failed"]++;
    echo "FEHLER $name\n  ist:  " . var_export($is, true) . "\n  soll: " . var_export($should, true) . "\n";
}

$setup  = (string) file_get_contents(dirname(__DIR__) . "/theme_setup_data.php");
$preset = preg_match('~"support_on_media" => "(\w+)"~', $setup, $m) ? $m[1] : "";
$on     = ["support_enabled" => true, "support_on_tools" => true, "support_on_posts" => false, "support_on_media" => $preset, "support_link1_label" => "PayPal", "support_link1_url" => "https://example.org/spende"];
$kinds  = ["shows", "films", "own", "music", "sounds"];
$shown  = static fn(): array => array_values(array_filter($kinds, static fn(string $kind): bool => djs_support_box("media", "surface-card", $kind) !== ""));

/* ---------- Wo er steht ---------- */

$options = $on;
check("Vorgabe: in der Mediathek bei Musik und eigenen Videos", $shown(), ["own", "music"]);
check("Tools und Beitraege haengen an ihren eigenen Schaltern", [djs_support_shown("tool"), djs_support_shown("post"), djs_support_shown("guide")], [true, false, false]);
$options = ["support_on_media" => "all"] + $on;
check("Mediathek: ueberall", $shown(), $kinds);
$options = ["support_on_media" => "none"] + $on;
check("Mediathek: nirgends, Shortcode bleibt", [$shown(), djs_support_shown("shortcode")], [[], true]);
$options = ["support_on_media" => "none", "support_on_posts" => true] + $on;
check("Der Schalter der Beitraege gilt nicht fuer die Mediathek", [$shown(), djs_support_shown("post")], [[], true]);
$options = ["support_enabled" => false] + $on;
check("Ausgeschaltet", $shown(), []);
$options = ["support_link1_url" => ""] + $on;
check("Ohne vollstaendigen Knopf kein Abschnitt", $shown(), []);
$options = $on;
$filters["djs_support_shown"] = static fn(bool $shown, string $where, string $kind): bool => $where === "media" ? $kind === "films" : $shown;
check("Filter kennt die Art", $shown(), ["films"]);
$filters = [];

/* ---------- Was dort steht ---------- */

$options = $on;
check("Ein Satz je Art, keiner spricht von Tools", [count(array_unique(array_map(static fn(string $kind): string => djs_support_text("media", $kind), ["music", "own", "shows"]))), str_contains(djs_support_text("media", "music"), "music"), str_contains(djs_support_text("media", "own"), "videos"), str_contains(implode(" ", array_map(static fn(string $kind): string => djs_support_text("media", $kind), $kinds)), "tool"), str_contains(djs_support_text("tool"), "tool")], [3, true, true, false, true]);
$options = ["support_text" => "Allgemein"] + $on;
check("Eingestellter Text gilt ueberall", [djs_support_text("tool"), djs_support_text("media", "music"), djs_support_text("media", "own")], ["Allgemein", "Allgemein", "Allgemein"]);
$options = ["support_text" => "Allgemein", "support_text_music" => "Musik"] + $on;
check("Text bei der Musik nur dort", [djs_support_text("media", "music"), djs_support_text("media", "own"), djs_support_text("tool"), djs_support_text("shortcode")], ["Musik", "Allgemein", "Allgemein", "Allgemein"]);

/* ---------- Sprungmarke ---------- */

$options = $on;
check("Sprungmarke nur in der Mediathek, dort genau eine", [substr_count(djs_support_box("media", "surface-card", "music"), 'id="support-box"'), str_contains(djs_support_box("tool"), "id="), str_contains($shortcode([]), "id=")], [1, false, false]);
check("Abschnitt der Musik", djs_support_box("media", "surface-card", "music"), '<section id="support-box" class="support-box surface-card" aria-label="Support"><span class="material-icons support-box__icon" aria-hidden="true">volunteer_activism</span><div class="support-box__body"><p class="support-box__title">Support</p><p class="support-box__text">Do you like my music? I would be happy about a small thank-you.</p></div><p class="support-box__links"><a class="btn btn-primary btn-sm" href="https://example.org/spende" target="_blank" rel="noopener noreferrer">PayPal</a></p></section>');
$music = (string) file_get_contents(dirname(__DIR__) . "/template-parts/media/music.php");
check("Der Link am Plattenteller steht nur da, wo der Abschnitt steht", (bool) preg_match('~if \(djs_support_shown\("media", "music"\)\) \{ \?><a class="media-link" href="#support-box">~', $music), true);

echo "support: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
