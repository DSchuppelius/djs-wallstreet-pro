<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : guides.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer functions/theme/guides.php ohne WordPress (die benutzten Funktionen von WordPress und des
 * Post-Types-Plugins sind unten nachgebildet): php tests/guides.test.php
 *   - Ansicht aus Adresse und Einstellung, Adressen
 *   - Schritte: Reihenfolge der Teile, Ebenen der Ueberschriften, Felder, Tools, alles Fremde maskiert
 *   - mit Passwort nichts ausser dem Formular
 *   - Listen: Umfang, Dauer, Punkte, "Weitermachen" nur von dieser Domain
 *   - welche Verzeichnisse es gibt (catalog.php)
 */

PHP_SAPI === "cli" || exit;
define("ABSPATH", __DIR__ . "/");
define("GUIDE_POST_TYPE", "wallstreet_guide");
define("GUIDE_TAXONOMY", "wallstreet_guide_area");
const DJS_GUIDES_NO_AREA = "sonstige";

/* ---------- Nachbildungen ---------- */

$filters  = [];
$settings = [];     // Einstellungen des Plugins
$query    = [];     // Parameter der Adresse
$catalog  = [];
$locked   = false;  // Passwort noch nicht eingegeben
$embed    = true;   // Tools dieser Seite lassen sich einbetten
$content  = "";     // gespeicherter Inhalt
$parts    = [];     // was das Plugin daraus liest (djs_guide_read)

class WP_Term {
    public function __construct(public string $slug, public string $name) {
    }
}
class WP_Post {
    public function __construct(public int $ID) {
    }
}
function add_action(string $hook, callable $callback, int $priority = 10, int $args = 1): void {
}
function add_filter(string $hook, callable $callback, int $priority = 10, int $args = 1): void {
    $GLOBALS["filters"][$hook][] = $callback;
}
function remove_filter(string $hook, callable $callback, int $priority = 10): void {
    $GLOBALS["filters"][$hook] = array_values(array_filter($GLOBALS["filters"][$hook] ?? [], static fn(callable $known): bool => $known !== $callback));
}
function apply_filters(string $hook, $value, ...$args) {
    foreach ($GLOBALS["filters"][$hook] ?? [] as $callback) {
        $value = $callback($value, ...$args);
    }
    return $value;
}
function the_content(): void {
    echo $GLOBALS["locked"] ? apply_filters("the_content", "<form></form>") : apply_filters("the_content", $GLOBALS["content"]);
}
function did_action(string $hook): int {
    return 1;
}
function __(string $text, string $domain = ""): string {
    return $text;
}
function _n(string $one, string $many, int $count, string $domain = ""): string {
    return $count === 1 ? $one : $many;
}
function number_format_i18n($number): string {
    return number_format((float) $number, 0, ",", ".");
}
function esc_html(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, "UTF-8");
}
function esc_attr(string $text): string {
    return esc_html($text);
}
function esc_url(string $url): string {
    return preg_match("~^https?://~", $url) ? str_replace(["&", '"', "<"], ["&#038;", "%22", "%3C"], $url) : "";
}
function esc_html__(string $text, string $domain = ""): string {
    return esc_html($text);
}
function esc_attr__(string $text, string $domain = ""): string {
    return esc_html($text);
}
function sanitize_key(string $text): string {
    return (string) preg_replace("/[^a-z0-9_\-]/", "", strtolower($text));
}
function add_query_arg(string $key, string $value, string $url): string {
    return $url . (str_contains($url, "?") ? "&" : "?") . $key . "=" . $value;
}
function trailingslashit(string $url): string {
    return rtrim($url, "/") . "/";
}
function mysql2date(string $format, string $date): string {
    return date($format, (int) strtotime($date));
}
function get_option(string $key) {
    return $key === "date_format" ? "d.m.Y" : "";
}
function get_permalink(int $id): string {
    return "https://eigene.example/ratgeber/$id/";
}
function get_the_ID(): int {
    return 1;
}
function get_current_blog_id(): int {
    return 1;
}
function is_post_type_archive(string $type): bool {
    return false;
}
function is_tax(string $taxonomy): bool {
    return false;
}
function is_singular(string $type): bool {
    return $type === GUIDE_POST_TYPE;
}
function post_password_required($post): bool {
    return $GLOBALS["locked"];
}
// Theme
function djs_request_text(string $key): string {
    return (string) ($GLOBALS["query"][$key] ?? "");
}
function djs_pt(): object {
    return new class {
        public function get(string $key) {
            return $GLOBALS["settings"][$key] ?? "";
        }
    };
}
function djs_use_script(string $name): void {
}
function djs_tool_plain(string $text): string {
    return html_entity_decode(strip_tags($text), ENT_QUOTES, "UTF-8");
}
function djs_tool_link_host(string $url): string {
    $host = (string) parse_url($url, PHP_URL_HOST);
    return $host === "eigene.example" ? "" : $host;
}
function djs_tool_default_icon(string $kind): string {
    return "calculate";
}
function djs_tool_embed_enabled(int $id): bool {
    return $GLOBALS["embed"];
}
// Post-Types-Plugin. Was es aus einem Text liest, ist dort getestet - hier zaehlt, was das Theme daraus macht.
class DJS_Guide_Text {
    public static function image(string $html): array {
        return preg_match("~^(.*?)(<figure>.*?</figure>)(.*)$~s", $html, $m) ? [$m[1] . $m[3], $m[2]] : [$html, ""];
    }
    public static function brief(string $html): array {
        return [["type" => "text", "text" => "a < b"], ["type" => "head", "text" => "Wenn <nicht>"], ["type" => "list", "items" => ["eins", "<zwei>"]], ["type" => "code", "text" => "cat <a"]];
    }
}
function djs_guide_read(WP_Post $post, string $html): array {
    return $GLOBALS["parts"];
}
function djs_guide_step_id(int $n): string {
    return "step-" . ($n + 1);
}
function djs_guides_catalog(string $scope = ""): array {
    return $GLOBALS["catalog"];
}
function djs_guides_area_name(array $entry): string {
    return (string) ($entry["area"]["name"] ?? "");
}
function djs_guide_default_icon(): string {
    return "checklist";
}
function djs_guide_get(int $id, string $key): string {
    return $key === "keywords" ? "Umzug, DNS" : "";
}

require dirname(__DIR__) . "/functions/theme/catalog.php";
require dirname(__DIR__) . "/functions/theme/solutions.php";
require dirname(__DIR__) . "/functions/theme/guides.php";
require dirname(__DIR__) . "/functions/theme/media.php";

$passed = 0;
$failed = 0;
function check(string $name, $actual, $expected): void {
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
        return;
    }
    $failed++;
    echo "FEHLER: $name\n  erwartet: " . var_export($expected, true) . "\n  erhalten: " . var_export($actual, true) . "\n";
}

/* ---------- Ansicht ---------- */

check("Ansicht: Vorgabe Strecke", djs_guide_view(), "route");
$settings["guide_view"] = "bench";
check("Ansicht: Einstellung", djs_guide_view(), "bench");
$query["view"] = "sheet";
check("Ansicht: der Besucher waehlt", djs_guide_view(), "sheet");
$query["view"] = "fenster";
check("Ansicht: Unbekanntes faellt auf die Einstellung", djs_guide_view(), "bench");
$settings["guide_view"] = "sheet";
check("Ansicht: der Laufzettel ist keine Vorgabe", djs_guide_view(), "route");
check("Adressen: die Vorgabe steht nicht darin", [djs_guide_view_url(7, "route"), djs_guide_view_url(7, "bench")], ["https://eigene.example/ratgeber/7/", "https://eigene.example/ratgeber/7/?view=bench"]);

/* ---------- Angaben in Listen ---------- */

check("Dauer", array_map("djs_catalog_duration", [0, 45, 60, 90, 1500]), ["", "45 min", "1 h", "1 h 30 min", "25 h"]);
check("Umfang", [djs_guide_counts(5, 2), djs_guide_counts(1, 1), djs_guide_counts(2, 0), djs_guide_counts(0, 0)], ["5 steps, 2 tools", "1 step, 1 tool", "2 steps", ""]);
check("Punkte: einer je Schritt, hoechstens 40", [substr_count(djs_guide_dots(3), "<i>"), substr_count(djs_guide_dots(99), "<i>"), djs_guide_dots(0)], [3, 40, ""]);
$entry = static fn(int $id, int $steps, string $host = "eigene.example"): array => [
    "id" => $id, "blog_id" => 1, "title" => "A &amp; B $id", "url" => "https://$host/ratgeber/$id/", "area" => ["slug" => "domain", "name" => "Domain", "icon" => "dns"], "sub" => null,
    "checked" => "2026-05-02", "steps" => $steps, "tools" => 0, "duration" => 20, "text" => "Text", "keywords" => "",
];
check("Zeile: Umfang, Dauer, Stand, fremde Adresse", djs_guide_meta_line($entry(2, 4, "andere.example")), "4 steps · 20 min · As of May 2026 · andere.example");
$catalog = [$entry(1, 5), $entry(2, 4, "andere.example"), $entry(3, 0)];
check("Weitermachen: nur Ratgeber mit Schritten von dieser Domain", djs_guide_continue_items(), [["k" => "1:1", "t" => "A & B 1", "u" => "https://eigene.example/ratgeber/1/", "n" => 5]]);
check("Suche im Header: Angaben", djs_guide_suggestion($catalog[1]), ["t" => "A & B 2", "d" => "Text", "u" => "https://andere.example/ratgeber/2/", "a" => "4 steps", "s" => "Domain", "h" => "andere.example", "i" => "dns", "w" => ""]);
check("Schlagwoerter: Bereich und Suchbegriffe", djs_guide_keywords($catalog[0]), ["Domain", "Umzug", "DNS"]);

/* ---------- Schritte ---------- */

$tool  = ["id" => 5, "blog_id" => 1, "title" => "TTL &lt;pruefen&gt;", "url" => "https://eigene.example/toolbox/ttl/", "icon" => "dns", "kind" => "rechner"];
$step  = static fn(string $name, array $extra = []): array => $extra + ["title" => "<em>$name</em>", "name" => $name, "key" => "k-" . strtolower($name), "part" => "", "lead" => "", "html" => "<p>$name</p>", "values" => [], "tools" => []];
$parts = [
    "intro" => "<p>Einleitung</p>", "needs" => ["title" => "Das brauchst du", "html" => "<ul><li>Zange</li></ul>"], "outro" => "<h3>Fazit</h3><p>Ende</p>", "skipped" => [], "level" => 3,
    "steps" => [
        $step("Sichern", ["html" => "<p>Text</p><figure><img></figure><h4>Wenn nicht</h4><pre>dig</pre>", "tools" => [$tool, ["id" => 6, "blog_id" => 2, "title" => "Zone", "url" => "https://andere.example/t/zone", "kind" => "rechner"] + $tool],
            "values" => [["key" => "v1", "label" => 'IP "alt"', "type" => "text", "choices" => []], ["key" => "v2", "label" => "Rest", "type" => "number", "choices" => []], ["key" => "v3", "label" => "Schema", "type" => "choice", "choices" => ["A", "<B>"]]]]),
        $step("Umziehen \"jetzt\""),
    ],
];
$post    = new WP_Post(1);
$content = "<p>gespeichert</p>";
["html" => $html, "guide" => $guide] = djs_guide_render($post);
$order  = array_map(static fn(string $part): int|false => strpos($html, $part), ["Einleitung", "Das brauchst du", "guide-segments", 'id="step-1"', "Sichern</em></h2>", "<figure>", "<p>Text</p>", "v1", "guide-step__tools", 'id="step-2"', "guide-nav", "Fazit"]);
$sorted = $order;
sort($sorted);
check("Schritte: alles da und in dieser Reihenfolge", [in_array(false, $order, true), $order === $sorted], [false, true]);
check("Schritte: der Filter bleibt nicht haengen", $filters["the_content"], []);
check("Ebenen: Schritt h2, darunter h3, auch im Schluss", [str_contains($html, "<h3>Wenn nicht</h3>"), str_contains($html, "<h2>Fazit</h2>"), str_contains($html, "<h4")], [true, true, false]);
check("Schritte: Kennung und Name fuer das Skript", str_contains($html, 'data-guide-step="k-umziehen &quot;jetzt&quot;" data-name="Umziehen &quot;jetzt&quot;"'), true);
check("Schritte: Befehl mit Knopf", substr_count($html, "data-copy-code"), 1);
check("Schritte: je ein Haken mit Namen", [substr_count($html, "data-guide-tick"), str_contains($html, 'aria-label="Step 2 done"')], [2, true]);
check("Schritte: Sprungziel je Abschnitt der Leiste", preg_match_all('~<a href="#step-(\d)" data-guide-go="(\d)">~', $html, $go) ? [$go[1], $go[2]] : null, [["1", "2"], ["0", "1"]]);

check("Felder: Beschriftung maskiert und verbunden", str_contains($html, '<label for="step-1-value-v1">IP &quot;alt&quot;</label><input id="step-1-value-v1"'), true);
check("Felder: Zahl und Auswahl", [str_contains($html, 'type="number" autocomplete="off" step="any"'), str_contains($html, "<option>&lt;B&gt;</option>")], [true, true]);
check("Felder und Knoepfe: ohne Skript weg", [str_contains($html, '<div class="guide-values" data-script-only>'), str_contains($html, '<div class="guide-nav" data-script-only>')], [true, true]);

check("Tool: Einbettung hier und auf einer anderen Seite", preg_match_all('~data-embed="([^"]*)"~', $html, $embeds) ? $embeds[1] : null, ["https://eigene.example/toolbox/ttl/embed/", "https://andere.example/t/zone/embed/"]);
check("Tool: Name maskiert, Link bleibt ohne Skript", [str_contains($html, 'data-title="TTL &lt;pruefen&gt;"'), str_contains($html, '<a href="https://eigene.example/toolbox/ttl/">Open “TTL &lt;pruefen&gt;” on its own page</a>')], [true, true]);
check("Tool: kein <iframe>, bevor jemand es aufklappt", str_contains($html, "<iframe"), false);
$embed = false;
check("Tool: ohne Einbettung nur der Link", [djs_guide_embed_url($tool), str_contains(djs_guide_tool_html($tool, "x"), "<button")], ["", false]);
$embed = true;
check("Tool: Adresse ohne schoene Links", djs_guide_embed_url(["url" => "https://eigene.example/?tool=ttl"] + $tool), "https://eigene.example/?tool=ttl&embed=true");

// Teile: H2 ueber den Schritten, die Schritte selbst h3
$parts["steps"][1] = $step("Testen", ["part" => "Teil 2", "lead" => "<p>Vorab</p>"]);
$html = djs_guide_compose($parts);
check("Teile: Ueberschrift und Text ueber dem Schritt, Schritte eine Ebene tiefer", [str_contains($html, '<div class="guide-step__part guide-flow"><h2>Teil 2</h2><p>Vorab</p></div>'), substr_count($html, '<h3 class="guide-step__title"'), str_contains($html, "<h4>Wenn nicht</h4>")], [true, 2, true]);

$minimal = djs_guide_compose(["intro" => "", "needs" => null, "outro" => "", "skipped" => [], "level" => 2, "steps" => [$step("A"), $step("B")]]);
check("Ohne Einleitung und Schluss keine leeren Rahmen", [str_contains($minimal, "guide-before"), str_contains($minimal, "guide-outro"), str_contains($minimal, "guide-values"), str_contains($minimal, "guide-step__tools")], [false, false, false, false]);

$parts = ["steps" => []] + $parts;
check("Ohne Schritte: der Text, wie er ist, Befehle mit Knopf", djs_guide_render($post)["html"], "<p>gespeichert</p>");
$parts  = ["steps" => [$step("Geheim")]] + $parts;
$locked = true;
check("Passwort: nur das Formular, keine Angaben", djs_guide_render($post), ["html" => "<form></form>", "guide" => []]);
$locked = false;

/* ---------- Laufzettel ---------- */

check("Laufzettel: Kurzfassung maskiert", djs_guide_brief_html("x"), "<p>a &lt; b</p><p><strong>Wenn &lt;nicht&gt;</strong></p><ul><li>eins</li><li>&lt;zwei&gt;</li></ul><pre>cat &lt;a</pre>");
check("Laufzettel: QR-Code zur Seite", str_starts_with(djs_guide_qr("https://eigene.example/ratgeber/1/"), '<svg class="qr-code"'), true);

/* ---------- Verzeichnisse ---------- */

check("Verzeichnisse: nur, was das Plugin kennt", array_keys(djs_catalogs()), ["guides"]);
check("Verzeichnisse: zu einem Beitragstyp", [djs_catalog_of("wallstreet_guide") === djs_guide_pages(), djs_catalog_of("post"), djs_catalog_single() === djs_guide_pages(), djs_catalog_overview()], [true, null, true, null]);

echo "guides: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
