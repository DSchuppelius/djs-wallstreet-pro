<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : solutions.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer functions/theme/solutions.php ohne WordPress (die benutzten Funktionen von WordPress und
 * des Post-Types-Plugins sind unten nachgebildet): php tests/solutions.test.php
 *   - Eintrag: Felder ueber dem Inhalt (Meldung mit Codes, kurze Loesung, Ursache, Eckdaten) und danach,
 *     Ueberschrift "Loesung" nur wo noetig, Quelle, alles maskiert, mit Passwort nichts ausser Stand und Formular
 *   - Befehle: Rahmen mit Knopf um jeden <pre>, vorhandene Knoepfe bleiben
 *   - Uebersicht: Ansicht aus Adresse und Einstellung, Eintraege eines Systems samt Unterbegriff,
 *     Canonical ohne Ansicht, Adressen
 *   - Systeme als Bereiche der Toolbox: Kennung, kurze Loesung, Merkmal, Unterbegriffe
 *   - Daten des Suchfelds: kurze Schluessel, kein Wert beendet das <script>
 */

PHP_SAPI === "cli" || exit;
define("ABSPATH", __DIR__ . "/");
define("SOLUTION_POST_TYPE", "wallstreet_solution");
define("SOLUTION_TAXONOMY", "wallstreet_solution_system");
const DJS_SOLUTIONS_NO_SYSTEM = "sonstige";

/* ---------- Nachbildungen ---------- */

$actions  = [];
$filters  = [];
$settings = [];     // Einstellungen des Plugins
$query    = [];     // Parameter der Adresse
$values   = [];     // Felder des Eintrags
$locked   = false;  // Passwort noch nicht eingegeben
$catalog  = [];
$overview = true;
$scripts  = [];     // eingebundene Skripte
$path     = [];     // System des Eintrags, oberste Ebene zuerst
$origin   = ["kind" => "", "label" => "", "name" => "", "url" => ""];

class WP_Post {
    public function __construct(public int $ID) {
    }
}
class WP_Term {
    public function __construct(public string $slug, public string $name) {
    }
}
function add_action(string $hook, callable $callback, int $priority = 10, int $args = 1): void {
    $GLOBALS["actions"][$hook][] = $callback;
}
function add_filter(string $hook, callable $callback, int $priority = 10, int $args = 1): void {
    $GLOBALS["filters"][$hook][] = $callback;
}
function apply_filters(string $hook, $value, ...$args) {
    foreach ($GLOBALS["filters"][$hook] ?? [] as $callback) {
        $value = $callback($value, ...$args);
    }
    return $value;
}
/** Wie in WordPress, waehrend es die Dateien anmeldet: wp_head laeuft schon, gedruckt ist noch nichts. */
function did_action(string $hook): int {
    return $hook === "wp_print_styles" ? (int) $GLOBALS["styles_printed"] : 1;
}
$styles_printed = true;
$styles         = [];
function djs_asset_uri(string $file): string {
    return "https://eigene.example/assets/" . $file;
}
function djs_asset_version(string $file): ?string {
    return "1";
}
function wp_register_style(string $handle, string $src, array $deps = [], $ver = false, string $media = "all"): bool {
    return true;
}
function wp_enqueue_style(string $handle): void {
    $GLOBALS["styles"][] = "angemeldet $handle";
}
function wp_print_styles(string $handle): void {
    $GLOBALS["styles"][] = "gedruckt $handle";
}
function __(string $text, string $domain = ""): string {
    return $text;
}
function esc_html(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, "UTF-8");
}
function esc_attr(string $text): string {
    return esc_html($text);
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
function sanitize_title(string $text): string {
    return trim((string) preg_replace("/[^a-z0-9%]+/", "-", strtolower($text)), "-");
}
function wp_json_encode($data, int $flags = 0) {
    return json_encode($data, $flags);
}
function add_query_arg(string $key, string $value, string $url): string {
    return $url . (str_contains($url, "?") ? "&" : "?") . $key . "=" . $value;
}
function mysql2date(string $format, string $date): string {
    return date($format, (int) strtotime($date));
}
function get_option(string $key) {
    return $key === "date_format" ? "d.m.Y" : "";
}
function is_post_type_archive(string $type): bool {
    return $GLOBALS["overview"];
}
function is_tax(string $taxonomy): bool {
    return false;
}
function is_singular(string $type): bool {
    return false;
}
function post_password_required(int|WP_Post $post): bool {
    return $GLOBALS["locked"];
}
function esc_url(string $url): string {
    return esc_html(preg_match("~^https?://~", $url) ? $url : "");
}
function _x(string $text, string $context, string $domain = ""): string {
    return $text;
}
function _n(string $one, string $many, int $count, string $domain = ""): string {
    return $count === 1 ? $one : $many;
}
// Wie WordPress in Deutsch: gerade Anfuehrungszeichen werden typografisch, in <code> nicht
function wptexturize(string $text): string {
    return implode("", array_map(
        static fn(string $part): string => str_starts_with($part, "<code>") ? $part : (string) preg_replace('/(?<=\w)"/u', "“", $part),
        preg_split('~(<code>.*?</code>)~s', $text, -1, PREG_SPLIT_DELIM_CAPTURE)
    ));
}
// Theme
function djs_tools_area_path(int $id, string $taxonomy): array {
    return $GLOBALS["path"];
}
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
    $GLOBALS["scripts"][] = $name;
}
function djs_tool_plain(string $text): string {
    return html_entity_decode(strip_tags($text), ENT_QUOTES, "UTF-8");
}
function djs_tool_link_host(string $url): string {
    $host = (string) parse_url($url, PHP_URL_HOST);
    return $host === "eigene.example" ? "" : $host;
}
// Post-Types-Plugin
class DJS_Solution_Text {
    public static function format(string $text): string {
        return (string) preg_replace('/`([^`\n]+)`/', "<code>$1</code>", esc_html($text));
    }
    public static function unmark(string $text): string {
        return str_replace("`", "", $text);
    }
}
function djs_solutions_catalog(string $scope = ""): array {
    return $GLOBALS["catalog"];
}
function djs_solutions_hub(): array {
    return [];
}
function djs_solution_values(int $id): array {
    return $GLOBALS["values"] + array_fill_keys(["message", "code", "service", "fix", "cause", "note", "keywords"], "");
}
function djs_solution_origin(int $id): array {
    return $GLOBALS["origin"];
}
function djs_solution_checked(WP_Post $post): string {
    return "2024-05-02";
}
function djs_solution_codes(string $code): array {
    return array_values(array_filter(array_map("trim", explode(",", $code))));
}
function djs_solution_default_icon(): string {
    return "report_problem";
}
function djs_solution_archive_url(string $system = ""): string {
    return "https://eigene.example/loesungen/" . ($system !== "" ? "?system=" . $system : "");
}
function djs_solutions_system_name(array $entry): string {
    return (string) ($entry["sub"]["name"] ?? $entry["area"]["name"] ?? "");
}
function djs_solutions_by_system(array $entries): array {
    $systems = [];
    foreach ($entries as $entry) {
        $area = $entry["area"] ?? ["slug" => DJS_SOLUTIONS_NO_SYSTEM, "name" => "Other", "icon" => ""];
        $systems[$area["slug"]] ??= $area + ["entries" => []];
        $systems[$area["slug"]]["entries"][] = $entry;
    }
    return $systems;
}

require dirname(__DIR__) . "/functions/theme/catalog.php";
require dirname(__DIR__) . "/functions/theme/tile_style.php";
require dirname(__DIR__) . "/functions/theme/solutions.php";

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

/* ---------- Eintrag ---------- */

$values = ["message" => "Fehler <b>1</b> \"so\"", "code" => "0x709, SEC_A", "service" => "Drucker <x>", "fix" => "`net \"stop\"` nach „Plan\" ausfuehren.", "cause" => "„Voll\"", "note" => "Nur als „Admin\"", "keywords" => "geheim"];
$path   = [["slug" => "windows", "name" => "Windows"], ["slug" => "server", "name" => "Windows & Server"]];
$post   = new WP_Post(1);
$places = static function (string $html, array $parts): array {
    $order  = array_map(static fn(string $part): int|false => strpos($html, $part), $parts);
    $sorted = $order;
    sort($sorted);
    return [in_array(false, $order, true), $order === $sorted];
};
$case = djs_solution_case($post);
check("Felder: alles da und in dieser Reihenfolge", $places($case, ["solution-panel--message", "Error message", "0x709", "SEC_<wbr>A", "Fehler", "solution-panel--fix", "Solution in brief", "net", "solution-panel--cause", "Cause", "Voll", "solution-panel--facts", "At a glance", "System", "Service", "As of"]), [false, true]);
check("Felder: vier, jedes mit Symbol und Ueberschrift", [substr_count($case, 'class="solution-panel '), substr_count($case, "material-icons"), substr_count($case, "<h2 ")], [4, 4, 4]);
check("Felder: maskiert", [str_contains($case, "Fehler &lt;b&gt;1&lt;/b&gt;"), str_contains($case, "Drucker &lt;x&gt;"), str_contains($case, "Windows &amp; Server")], [true, true, true]);
check("Felder: Meldung woertlich, Text mit richtigen Anfuehrungszeichen, Befehl unveraendert", [str_contains($case, "&quot;so&quot;"), str_contains($case, "„Plan“ ausfuehren"), str_contains($case, "„Voll“"), str_contains($case, '<code>net "stop"</code>')], [true, true, true, true]);
check("Felder: System fuehrt zur obersten Ebene", str_contains($case, '<a href="https://eigene.example/loesungen/?system=windows">Windows &amp; Server</a>'), true);
check("Felder: Suchbegriffe und Hinweis stehen nicht darin", [str_contains($case, "geheim"), str_contains($case, "Admin")], [false, false]);
$html = djs_solution_compose(1, "<p>Schritt</p>");
check("Eintrag: Ueberschrift, Schritte, Hinweis", $places($html, ["<h2>Solution</h2>", "<p>Schritt</p>", "solution-panel--note", "What to watch out for", "Nur als „Admin“"]), [false, true]);
check("Eintrag: Meldung, Loesung und Ursache stehen nur oben", [str_contains($html, "Fehler"), str_contains($html, "net"), str_contains($html, "Voll")], [false, false, false]);

// Was fehlt, hinterlaesst kein leeres Feld
$values = ["code" => "0x709"];
$case   = djs_solution_case($post);
check("Felder: nur ein Code", [substr_count($case, 'class="solution-panel '), str_contains($case, "Error code</h2>"), str_contains($case, "Error message"), substr_count($case, "0x709")], [2, true, false, 1]);
$values = ["message" => "Nur die Meldung"];
$case   = djs_solution_case($post);
check("Felder: Meldung ohne Code", [str_contains($case, "Error message</h2></div>"), str_contains($case, "solution-codes")], [true, false]);
$values = [];
$path   = [];
$case   = djs_solution_case($post);
check("Felder: ohne Angaben nur der Stand", [substr_count($case, 'class="solution-panel '), substr_count($case, "<dt>"), str_contains($case, "02.05.2024")], [1, 1, true]);

// Herkunft: eine Zeile unter dem Inhalt
check("Quelle: keine Angabe", djs_solution_source(1), "");
$origin = ["kind" => "own", "label" => "Selbst geloest", "name" => "", "url" => ""];
check("Herkunft: selbst geloest", [str_contains(djs_solution_source(1), "<span>Origin: Selbst geloest</span>"), str_contains(djs_solution_case($post), "Selbst geloest")], [true, false]);
$origin = ["kind" => "source", "label" => "Nach Quelle", "name" => "Wiki <b> „a\"", "url" => "https://quelle.example/?a=1&b=2"];
check("Quelle: Name und Link maskiert", str_contains(djs_solution_source(1), '<span>Nach Quelle: <a href="https://quelle.example/?a=1&amp;b=2" rel="noopener">Wiki &lt;b&gt; „a“</a></span>'), true);
check("Quelle: nicht in den Eckdaten", str_contains(djs_solution_case($post), "Nach Quelle"), false);
$origin["url"] = "";
check("Quelle: ohne Adresse nur der Name", [str_contains(djs_solution_source(1), "Wiki"), str_contains(djs_solution_source(1), "<a")], [true, false]);

$values = ["fix" => "Neu starten"];
foreach (["<h2>Schritte</h2><p>a</p>", "<!-- wp:heading -->\n<h3 class=\"x\">Schritte</h3>", "<div class=\"a\"><div>\n<h2>Schritte</h2></div></div>"] as $content) {
    check("Eintrag: eigene Ueberschrift genuegt: $content", substr_count(djs_solution_compose(1, $content), "<h2>Solution</h2>"), 0);
}
check("Eintrag: ohne Inhalt keine leere Ueberschrift", str_contains(djs_solution_compose(1, " \n"), "<h2>Solution</h2>"), false);
$values = [];
check("Eintrag: freier Text bleibt, wie er ist", djs_solution_compose(1, "<p>Text</p>"), "<p>Text</p>");
$values = ["message" => "Interna", "fix" => "Interna", "cause" => "Interna", "note" => "Interna"];
$locked = true;
$path   = [["slug" => "windows", "name" => "Windows"]];
check("Passwort: nur das Formular", [djs_solution_compose(1, "<form></form>"), djs_solution_source(1)], ["<form></form>", ""]);
$case = djs_solution_case($post);
check("Passwort: oben nur System und Stand", [str_contains($case, "Interna"), substr_count($case, 'class="solution-panel '), substr_count($case, "<dt>")], [false, 1, 2]);
$locked = false;
$origin = ["kind" => "", "label" => "", "name" => "", "url" => ""];

/* ---------- Befehle ---------- */

$code = djs_catalog_code_blocks("<p>a</p><pre class=\"x\">eins\n&lt;b&gt;</pre><p>b</p><pre>zwei</pre>");
check("Befehle: ein Rahmen und ein Knopf je Block", [substr_count($code, "<div class=\"catalog-code\">"), substr_count($code, "data-copy-code")], [2, 2]);
check("Befehle: Inhalt unveraendert", str_contains($code, "<pre class=\"x\">eins\n&lt;b&gt;</pre></div><p>b</p>"), true);
check("Befehle: ohne Skript kein Knopf", substr_count($code, "data-script-only"), 2);
check("Befehle: nur das Symbol ist zu sehen, der Name bleibt", [substr_count($code, '<span class="screen-reader-text" data-label>Copy</span></button>'), substr_count($code, ' title="Copy"')], [2, 2]);
check("Befehle: das Skript dazu ist eingebunden", $scripts, ["copy-code"]);
check("Befehle: vorhandener Knopf bleibt allein", djs_catalog_code_blocks("<pre><button>x</button></pre>"), "<pre><button>x</button></pre>");
check("Befehle: ohne <pre> unveraendert", djs_catalog_code_blocks("<p>preis</p>"), "<p>preis</p>");
check("Befehle: offener Block unveraendert", djs_catalog_code_blocks("<pre>a"), "<pre>a");
check("Befehle: ohne Knopf kein Skript", $scripts, ["copy-code"]);
check("Code: maskiert, Umbruch hinter dem Unterstrich", djs_solution_code_html("SEC_A<b>"), "SEC_<wbr>A&lt;b&gt;");

/* ---------- Uebersicht ---------- */

check("Ansicht: Vorgabe Suchfeld", djs_solution_view(), "search");
$settings["solution_overview_style"] = "log";
check("Ansicht: Einstellung", djs_solution_view(), "log");
$query["view"] = "search";
check("Ansicht: der Besucher waehlt", djs_solution_view(), "search");
$query["view"] = "window";
check("Ansicht: Unbekanntes faellt auf die Einstellung", djs_solution_view(), "log");
$settings["solution_overview_style"] = "fenster";
check("Ansicht: unbekannte Einstellung", djs_solution_view(), "search");
check("Adresse: die Vorgabe steht nicht darin", djs_solution_view_url("search"), "https://eigene.example/loesungen/");
check("Adresse: andere Ansicht mit System", djs_solution_view_url("log", "windows"), "https://eigene.example/loesungen/?system=windows&view=log");

$windows = ["slug" => "windows", "name" => "Windows", "icon" => "laptop"];
$entry   = static fn(int $id, ?array $area, ?array $sub = null, array $extra = []): array => $extra + [
    "id" => $id, "blog_id" => 1, "title" => "Eintrag $id", "url" => "https://eigene.example/loesungen/$id/", "area" => $area, "sub" => $sub, "checked" => "2024-05-02",
    "message" => "", "code" => "", "service" => "", "fix" => "", "cause" => "", "keywords" => "", "text" => "",
];
$catalog = [$entry(1, $windows), $entry(2, $windows, ["slug" => "outlook", "name" => "Outlook", "icon" => ""]), $entry(3, null)];
$ids     = static fn(string $system): array => array_column(djs_solution_pages()->entries($system), "id");
check("System: oberste Ebene mit Unterbegriffen", $ids("windows"), [1, 2]);
check("System: Unterbegriff", $ids("outlook"), [2]);
check("System: ohne System", $ids("sonstige"), [3]);
check("System: unbekannt, ohne Angabe", [$ids("mac"), $ids("")], [[], [1, 2, 3]]);
check("Symbol: Unterbegriff, oberste Ebene, Standard", array_map([djs_solution_pages(), "icon"], $catalog), ["laptop", "laptop", "report_problem"]);

// Ein System als Bereich fuer das Raster der Toolbox
$area = djs_solution_area(["slug" => "windows", "name" => "Windows", "icon" => "laptop", "entries" => [
    $entry(1, $windows, ["slug" => "server", "name" => "Windows Server"], ["code" => "0x709, 0x70A", "fix" => "Erst `gpupdate /force`, dann neu starten", "text" => "Der Drucker `fehlt`"]),
    $entry(2, $windows, ["slug" => "server", "name" => "Windows Server"], ["text" => "Nur die Meldung"]),
    $entry(3, $windows, null, ["code" => "<b>", "fix" => "Dasselbe `tun`", "text" => "Dasselbe tun"]),
]]);
check("Bereich: Name, Kurzname, Symbol", [$area["slug"], $area["name"], $area["icon"], $area["desc"]], ["windows", "Windows", "laptop", ""]);
check("Bereich: jeder Unterbegriff einmal", $area["subs"], ["server" => "Windows Server"]);
check("Bereich: Art und Adresse der Eintraege", [array_unique(array_column($area["tools"], "kind")), $area["tools"][1]["url"]], [["entry"], "https://eigene.example/loesungen/2/"]);
check("Bereich: kurze Loesung ohne Zeichen fuer Befehle, sonst die Meldung", array_column($area["tools"], "text"), ["Erst gpupdate /force, dann neu starten", "Nur die Meldung", "Dasselbe tun"]);
check("Bereich: Merkmal nur, wenn es mehr sagt als die Loesung", array_column($area["tools"], "lead"), ["Der Drucker fehlt", "", ""]);
check("Bereich: erster Code als Kennung, maskiert", array_column($area["tools"], "badge"), ["0x709", "", "&lt;b&gt;"]);

$query = ["view" => "log", "system" => "outlook"];
check("System aus der Adresse", djs_solution_pages()->area(), ["slug" => "outlook", "name" => "Outlook", "icon" => "laptop"]);
check("Canonical: mit System, ohne Ansicht", djs_solution_pages()->canonical(), "https://eigene.example/loesungen/?system=outlook");
check("Titel: mit System", djs_solution_pages()->heading(), "Errors & Solutions – Outlook");
$settings["solution_archive_title"] = "Hilfe";
check("Titel: aus den Einstellungen", djs_solution_pages()->heading(), "Hilfe – Outlook");
$hreflang = apply_filters("djs_ml_hreflang_query_args", []);
check("Sprachverweise: System ja, Ansicht nein", $hreflang, ["system"]);
$overview = false;
check("Ausserhalb der Uebersicht: kein Canonical", djs_solution_pages()->canonical(), "");
$overview = true;
check("Sitemap: Seiten der Systeme nicht", apply_filters("wp_sitemaps_taxonomies", ["category" => 1, SOLUTION_TAXONOMY => 1]), ["category" => 1]);

check("Stand: Monat in Listen, Tag am Eintrag, leer", [djs_catalog_date("2024-05-02"), djs_catalog_date("2024-05-02", true), djs_catalog_date("")], ["As of May 2024", "02.05.2024", ""]);
check("Zeile: System, Stand, fremde Adresse", [djs_solution_meta_line($catalog[1]), djs_solution_meta_line(["url" => "https://andere.example/x/"] + $catalog[2])], ["Outlook · As of May 2024", "As of May 2024 · andere.example"]);

/* ---------- Stylesheet ---------- */

// Im <head> nur anmelden: Sofort gedruckt, stuende das Stylesheet des Themes vor denen der Plugins
$styles_printed = false;
djs_catalog_stylesheet("solutions");
$styles_printed = true;
djs_catalog_stylesheet("solutions");
check("Stylesheet: im Kopf angemeldet, in der Liste gedruckt", $styles, ["angemeldet djs-wallstreet-pro-solutions", "gedruckt djs-wallstreet-pro-solutions"]);

/* ---------- Daten des Suchfelds ---------- */

$catalog = [$entry(1, $windows, null, ["title" => "A &amp; B", "code" => "0x1, 0x2", "message" => "Text `x` </script><script>alert(1)</script>", "fix" => "`y`", "text" => "y", "keywords" => "k", "service" => "s"]), $entry(2, null, null, ["text" => "Kurztext"])];
$items   = djs_solution_search_items($catalog);
check("Suchfeld: Angaben", $items[0], [
    "t" => "A & B", "u" => "https://eigene.example/loesungen/1/", "c" => ["0x1", "0x2"], "m" => "Text x </script><script>alert(1)</script>",
    "w" => "k s Windows", "f" => "`y`", "i" => "laptop", "e" => "Windows · As of May 2024",
]);
check("Suchfeld: ohne kurze Loesung der Kurztext, Leeres entfaellt", array_keys($items[1]), ["t", "u", "d", "i", "e"]);
$json = djs_catalog_json(["items" => $items], "data-solution-data");
check("JSON: kein Wert beendet das <script>", [substr_count($json, "</script>"), substr_count($json, "<script")], [1, 1]);
check("JSON: kommt unveraendert an", json_decode(strip_tags($json), true)["items"], $items);

echo "solutions: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
