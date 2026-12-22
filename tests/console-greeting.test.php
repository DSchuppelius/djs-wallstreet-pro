<?php
/*
 * Created on   : Tue Dec 22 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : console-greeting.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer den Gruss in der Entwicklerkonsole, ohne WordPress: php tests/console-greeting.test.php
 * (wie er aussieht, prueft tests/console-greeting.test.mjs)
 *   - DJS_Console_Greeting: Stil, Texte in einer Zeile, Links nur absolut und zusammenhaengend,
 *     Farben, die Angaben fuer theme.js mit Rueckfaellen
 *   - Einbindung: Einstellungen mit Vorgabe im Setup und im Customizer, Datei wird geladen
 *   - Mit nachgebildetem WordPress: jeder Link nur, wenn es sein Ziel gibt (security.txt nur an der
 *     Wurzel des Hosts, auch wenn Multilingual den Pfad "/" auf die Sprache leitet); was teuer ist,
 *     merkt sich die Website und vergisst es, wenn sich Einstellungen oder Seiten aendern
 *   - Farben aus der Themefarbe mit 4,5:1 auf jeder Flaeche, die der Gruss malt
 *   - Ausgabe vor theme.js, kein Text kann den <script>-Block beenden; aus = keine Ausgabe
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

require $wurzel . "/functions/theme/class-console-greeting.php";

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
$lies = static fn(string $datei): string => str_replace("\r\n", "\n", (string) file_get_contents($wurzel . "/" . $datei));

/* ---------- Stil ---------- */

check("Stil: Vorgabe ist Terminal", DJS_Console_Greeting::STYLES[0], "terminal");
foreach (DJS_Console_Greeting::STYLES as $stil) {
    check("Stil: $stil bleibt", DJS_Console_Greeting::style($stil), $stil);
}
check("Stil: unbekannt wird Terminal", DJS_Console_Greeting::style("matrix"), "terminal");
check("Stil: leer wird Terminal", DJS_Console_Greeting::style(""), "terminal");
check("Stil: gross geschrieben ist unbekannt", DJS_Console_Greeting::style("Glass"), "terminal");

/* ---------- Texte ---------- */

check("Text: bleibt", DJS_Console_Greeting::text("Schön, dass du da bist."), "Schön, dass du da bist.");
check("Text: Zeilenumbrueche und Tabs werden Leerzeichen", DJS_Console_Greeting::text("a\nb\r\nc\td"), "a b c d");
check("Text: Leerraum zusammengefasst, aussen weg", DJS_Console_Greeting::text("  a    b  "), "a b");
check("Text: Steuerzeichen weg", DJS_Console_Greeting::text("a\x00\x1b[31mb\x7f"), "a [31mb");
check("Text: Unicode-Zeilentrenner weg", DJS_Console_Greeting::text("a\u{2028}b\u{2029}c\u{85}d"), "a b c d");
check("Text: Prozentzeichen bleiben (theme.js verdoppelt sie)", DJS_Console_Greeting::text("100% %c %s"), "100% %c %s");
check("Text: genau so lang wie erlaubt", DJS_Console_Greeting::text(str_repeat("ä", 10), 10), str_repeat("ä", 10));
check("Text: zu lang mit …", DJS_Console_Greeting::text(str_repeat("ä", 11), 10), str_repeat("ä", 9) . "…");
check("Text: gekuerzt ohne Leerzeichen vor …", DJS_Console_Greeting::text("abcd efgh", 6), "abcd…");
check("Text: Vorgabe 200 Zeichen", mb_strlen(DJS_Console_Greeting::text(str_repeat("x", 500))), DJS_Console_Greeting::MAX_TEXT);
check("Text: ungueltiges UTF-8 ergibt nichts", DJS_Console_Greeting::text("a\xffb"), "");
check("Text: nur Leerraum ergibt nichts", DJS_Console_Greeting::text(" \n\t "), "");
check("Text: Hoechstlaenge 0 ergibt nichts", DJS_Console_Greeting::text("abc", 0), "");

/* ---------- Links ---------- */

$link = static fn(string $url) => DJS_Console_Greeting::link("Ziel", $url);
check("Link: https", $link("https://example.org/kontakt/"), ["label" => "Ziel", "url" => "https://example.org/kontakt/"]);
check("Link: http", $link("http://example.org/")["url"] ?? null, "http://example.org/");
check("Link: HTTPS gross", $link("HTTPS://example.org/")["url"] ?? null, "HTTPS://example.org/");
check("Link: kodierte Umlaute", $link("https://example.org/datenschutzerkl%c3%a4rung/")["url"] ?? null, "https://example.org/datenschutzerkl%c3%a4rung/");
check("Link: Leerraum aussen faellt weg", $link("  https://example.org/ \n")["url"] ?? null, "https://example.org/");
check("Link: Anfrage und Anker", $link("https://example.org/?a=1&b=2#x")["url"] ?? null, "https://example.org/?a=1&b=2#x");
foreach ([
    "javascript:alert(1)" => "javascript",
    "data:text/html,x" => "data",
    "/kontakt/" => "relativ",
    "//example.org/" => "Protokoll-relativ",
    "https:///pfad" => "ohne Host",
    "https://user:pass@example.org/" => "mit Anmeldedaten",
    "https://user@example.org/" => "mit Benutzer",
    "https://example.org/a b" => "mit Leerzeichen",
    "https://example.org/<script>" => "mit spitzer Klammer",
    'https://example.org/"x' => "mit Anfuehrungszeichen",
    "https://example.org/'x" => "mit Hochkomma",
    "https://example.org/`x" => "mit Backtick",
    "https://example.org/\nx" => "mit Zeilenumbruch innen",
    "https://example.org/\x01" => "mit Steuerzeichen",
    "" => "leer",
] as $url => $was) {
    check("Link: $was nicht", $link($url), null);
}
check("Link: ohne Beschriftung nicht", DJS_Console_Greeting::link(" \n ", "https://example.org/"), null);
check("Link: Beschriftung in einer Zeile, gekuerzt", DJS_Console_Greeting::link("a\nb " . str_repeat("x", 100), "https://example.org/")["label"] ?? null, "a b " . str_repeat("x", DJS_Console_Greeting::MAX_LABEL - 5) . "…");

/* ---------- Farben ---------- */

check("Farbe: #rrggbb", DJS_Console_Greeting::color("#2793ff"), "#2793ff");
check("Farbe: gross wird klein", DJS_Console_Greeting::color("#ABCDEF"), "#abcdef");
check("Farbe: #rgb wird #rrggbb", DJS_Console_Greeting::color("#abc"), "#aabbcc");
check("Farbe: Leerraum aussen", DJS_Console_Greeting::color(" #2793ff "), "#2793ff");
foreach (["", "red", "2793ff", "#12345", "#1234567", "#ggg", "#2793ff;background:url(x)", "rgb(0,0,0)"] as $farbe) {
    check("Farbe: '$farbe' nicht", DJS_Console_Greeting::color($farbe), null);
}

/* ---------- Angaben fuer theme.js ---------- */

$leer = DJS_Console_Greeting::data([]);
check("Angaben: ohne alles", $leer, [
    "style" => "terminal",
    "name" => "",
    "tagline" => "",
    "greeting" => "",
    "file" => "",
    "links" => [],
    "warning" => "",
    "colors" => ["accent" => "#2793ff", "on" => "#2793ff", "surface" => "#2793ff", "text" => "#2793ff"],
]);
check("Angaben: Schluessel wie in theme.js erwartet", array_keys($leer), ["style", "name", "tagline", "greeting", "file", "links", "warning", "colors"]);

$links = [];
for ($i = 1; $i <= 12; $i++) {
    $links[] = ["label" => "Link $i", "url" => "https://example.org/$i/"];
}
$daten = DJS_Console_Greeting::data([
    "style" => "banner",
    "name" => "Name\nzweite Zeile",
    "links" => array_merge(
        [["label" => "Doppelt", "url" => "https://example.org/1/"], "kein Link", ["label" => "kaputt", "url" => "javascript:alert(1)"], ["url" => "https://example.org/ohne-label/"]],
        $links
    ),
    "colors" => ["accent" => "#ABC", "on" => "#ffffff", "surface" => "kaputt"],
    "file" => str_repeat("datei", 20),
    "warning" => str_repeat("w", 400),
]);
check("Angaben: Stil", $daten["style"], "banner");
check("Angaben: Name in einer Zeile", $daten["name"], "Name zweite Zeile");
check("Angaben: hoechstens acht Links", count($daten["links"]), DJS_Console_Greeting::MAX_LINKS);
check("Angaben: kaputte Links fallen weg, jede Adresse einmal (die erste zaehlt)", array_column($daten["links"], "label"), ["Doppelt", "Link 2", "Link 3", "Link 4", "Link 5", "Link 6", "Link 7", "Link 8"]);
check("Angaben: Farben, fehlende und kaputte wie die Themefarbe", $daten["colors"], ["accent" => "#aabbcc", "on" => "#ffffff", "surface" => "#aabbcc", "text" => "#aabbcc"]);
check("Angaben: Dateiname gekuerzt", mb_strlen($daten["file"]), DJS_Console_Greeting::MAX_LABEL);
check("Angaben: Warnung gekuerzt", mb_strlen($daten["warning"]), DJS_Console_Greeting::MAX_WARNING);
check("Angaben: Links ohne Liste", DJS_Console_Greeting::data(["links" => "https://example.org/"])["links"], []);
check("Angaben: Farben ohne Liste", DJS_Console_Greeting::data(["colors" => "#ff0000"])["colors"]["accent"], "#2793ff");

/* ---------- Einbindung im Theme ---------- */

$glue = $lies("functions/theme/console_greeting.php");
$setup = $lies("theme_setup_data.php");
$customizer = $lies("functions/customizer/childs/customizer-global.php");
foreach (["console_greeting_enabled" => "true", "console_greeting_style" => '"terminal"', "console_greeting_text" => '""', "console_greeting_warning" => "true"] as $einstellung => $vorgabe) {
    check("Einstellung $einstellung: Vorgabe im Setup", strpos($setup, '"' . $einstellung . '" => ' . $vorgabe . ",") !== false, true);
    check("Einstellung $einstellung steht im Customizer", (bool) preg_match('/\$this->option\(\$wp_customize, "' . $einstellung . '", \[[^\]]*?"section" => "console_greeting_section"/s', $customizer), true);
    check("Einstellung $einstellung wird gelesen", strpos($glue, 'get("' . $einstellung . '")') !== false, true);
}
check("Customizer: Abschnitt angemeldet", strpos($customizer, '$wp_customize->add_section("console_greeting_section"') !== false, true);
check("Customizer: Stil wird geprueft gespeichert", strpos($customizer, "DJS_Console_Greeting::style((string) \$value)") !== false, true);
check("Datei wird geladen", strpos($lies("functions.php"), "'theme/console_greeting'") !== false, true);
check("Klasse wird mit __DIR__ geladen", strpos($glue, 'require_once __DIR__ . "/class-console-greeting.php";') !== false, true);

/* ---------- Mit nachgebildetem WordPress ---------- */

$GLOBALS["wp"] = [];
$lage = static function (array $mehr = []): void {
    $GLOBALS["wp"] = array_replace([
        "options" => [],
        "home" => "https://example.org",
        "language" => "",
        "theme_uri" => "https://github.com/DSchuppelius/djs-wallstreet-pro",
        "security" => true,
        "contacts" => ["mailto:sicherheit@example.org"],
        "page" => 7,
        "pages" => [7 => "https://example.org/kontakt/"],
        "agents" => true,
        "logged_in" => false,
        "registered" => true,
        "name" => "Beispiel",
        "description" => "Ein Untertitel",
        "transients" => [],
        "ttl" => [],
        "calls" => ["contacts" => 0, "page" => 0],
        "inline" => [],
    ], $mehr, ["filters" => $GLOBALS["wp"]["filters"] ?? [], "actions" => $GLOBALS["wp"]["actions"] ?? []]);
};
$lage();

class DJS_Wallstreet_Pro_Theme_Setup {
    public static function instance(): self { return new self(); }
    public function get(string $key) { return array_key_exists($key, $GLOBALS["wp"]["options"]) ? $GLOBALS["wp"]["options"][$key] : $this->get_default($key); }
    public function get_default(string $key) {
        static $vorgaben = null;
        if ($vorgaben === null) {
            preg_match_all('/^\s*"([a-z_]+)" => (true|false|"[^"]*"),$/m', str_replace("\r\n", "\n", (string) file_get_contents(dirname(__DIR__) . "/theme_setup_data.php")), $m, PREG_SET_ORDER);
            foreach ($m as [, $schluessel, $wert]) {
                $vorgaben[$schluessel] ??= $wert === "true" ? true : ($wert === "false" ? false : substr($wert, 1, -1));
            }
        }
        return $vorgaben[$key] ?? null;
    }
}
function add_action(string $hook, $callback, int $priority = 10, int $args = 1): bool {
    $GLOBALS["wp"]["actions"][$hook][] = ["callback" => $callback, "priority" => $priority, "args" => $args];
    return true;
}
function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): bool {
    $GLOBALS["wp"]["filters"][$hook][] = $callback;
    return true;
}
function do_action(string $hook, ...$arguments): void {
    foreach ($GLOBALS["wp"]["actions"][$hook] ?? [] as $action) {
        ($action["callback"])(...array_slice($arguments, 0, $action["args"]));
    }
}
function apply_filters(string $hook, $value) {
    foreach ($GLOBALS["wp"]["filters"][$hook] ?? [] as $callback) {
        $value = $callback($value);
    }
    return $value;
}
function __($text, $domain = "") { return $text; }
function get_transient(string $name) { return $GLOBALS["wp"]["transients"][$name] ?? false; }
function set_transient(string $name, $value, int $ttl = 0): bool {
    $GLOBALS["wp"]["transients"][$name] = $value;
    $GLOBALS["wp"]["ttl"][$name] = $ttl;
    return true;
}
function delete_transient(string $name): bool {
    unset($GLOBALS["wp"]["transients"][$name]);
    return true;
}
function get_template(): string { return "djs-wallstreet-pro"; }
function wp_get_theme(string $stylesheet = "") {
    return new class {
        public function get(string $header) { return $header === "ThemeURI" ? $GLOBALS["wp"]["theme_uri"] : ""; }
    };
}
// Wie WordPress; DJS-Wallstreet-Pro Multilingual leitet nur den Pfad "/" auf die Startseite der Sprache
function home_url(string $path = ""): string {
    if ($path === "/" && $GLOBALS["wp"]["language"] !== "") {
        return $GLOBALS["wp"]["home"] . "/" . $GLOBALS["wp"]["language"] . "/";
    }
    return $GLOBALS["wp"]["home"] . ($path !== "" ? "/" . ltrim($path, "/") : "");
}
function wp_parse_url(string $url, int $component = -1) { return parse_url($url, $component); }
function get_permalink(int $id) { return $GLOBALS["wp"]["pages"][$id] ?? false; }
function get_bloginfo(string $show): string { return $show === "name" ? $GLOBALS["wp"]["name"] : ($show === "description" ? $GLOBALS["wp"]["description"] : ""); }
// Wie wp-includes/formatting.php
function wp_strip_all_tags(string $text): string { return trim(strip_tags((string) preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', "", $text))); }
function is_user_logged_in(): bool { return $GLOBALS["wp"]["logged_in"]; }
function wp_script_is(string $handle, string $status = "enqueued"): bool { return $handle === "djs-wallstreet-pro" && $status === "registered" && $GLOBALS["wp"]["registered"]; }
function wp_json_encode($data, int $flags = 0) { return json_encode($data, $flags); }
function wp_add_inline_script(string $handle, string $data, string $position = "after"): bool {
    $GLOBALS["wp"]["inline"][] = [$handle, $data, $position];
    return true;
}
// Aus security_txt.php und agent_discovery.php: nur, was der Gruss fragt
function djs_security_txt_enabled(): bool { return $GLOBALS["wp"]["security"]; }
function djs_security_txt_contacts(): array {
    $GLOBALS["wp"]["calls"]["contacts"]++;
    return $GLOBALS["wp"]["contacts"];
}
function djs_security_txt_contact_page_id(): int {
    $GLOBALS["wp"]["calls"]["page"]++;
    return $GLOBALS["wp"]["page"];
}
function djs_agent_discovery_enabled(): bool { return $GLOBALS["wp"]["agents"]; }
function djs_agent_url(string $document): string { return $document === "llms" ? home_url("/llms.txt") : ""; }
// Wie functions/coloring/checkcolor_functions.php im Core-Plugin
function is_dark_color(string $hex, float $threshold = 0.55): bool {
    $hex = ltrim($hex, "#");
    [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255 < $threshold;
}
function sanitize_hex_color($color) {
    if ("" === $color) {
        return "";
    }
    return preg_match("|^#([A-Fa-f0-9]{3}){1,2}$|", $color) ? $color : null;
}
require $wurzel . "/functions/theme/class-security-txt.php";
require $wurzel . "/functions/theme/theme_colors.php";
require $wurzel . "/functions/theme/console_greeting.php";

$adressen = static fn(): array => array_column(djs_console_greeting_links(), "url");

/* Links */

check("Links: alle, in fester Reihenfolge", djs_console_greeting_links(), [
    ["label" => "Source code of the theme", "url" => "https://github.com/DSchuppelius/djs-wallstreet-pro"],
    ["label" => "Found a security problem?", "url" => "https://example.org/.well-known/security.txt"],
    ["label" => "Contact", "url" => "https://example.org/kontakt/"],
    ["label" => "For AI agents", "url" => "https://example.org/llms.txt"],
]);

$lage(["theme_uri" => ""]);
check("Links: ohne Theme URI kein Quellcode", $adressen(), ["https://example.org/.well-known/security.txt", "https://example.org/kontakt/", "https://example.org/llms.txt"]);
$lage(["security" => false]);
check("Links: security.txt aus", $adressen(), ["https://github.com/DSchuppelius/djs-wallstreet-pro", "https://example.org/kontakt/", "https://example.org/llms.txt"]);
$lage(["contacts" => []]);
check("Links: security.txt ohne Kontakt gibt es nicht", in_array("https://example.org/.well-known/security.txt", $adressen(), true), false);
$lage(["home" => "https://example.org/blog"]);
check("Links: Website im Unterordner hat keine security.txt", in_array("https://example.org/blog/.well-known/security.txt", $adressen(), true), false);
$lage(["language" => "en"]);
check("Links: Sprache im Ordner - security.txt an der Wurzel", in_array("https://example.org/.well-known/security.txt", $adressen(), true), true);
$lage(["home" => "https://en.example.org"]);
check("Links: Sprache als Subdomain - security.txt dort", in_array("https://en.example.org/.well-known/security.txt", $adressen(), true), true);
$lage(["page" => 0]);
check("Links: ohne Kontaktseite kein Kontakt", in_array("Contact", array_column(djs_console_greeting_links(), "label"), true), false);
$lage(["pages" => []]);
check("Links: Kontaktseite ohne Adresse (geloescht) kein Kontakt", in_array("Contact", array_column(djs_console_greeting_links(), "label"), true), false);
$lage(["pages" => [7 => "https://example.org/en/contact/"]]);
check("Links: Adresse der Kontaktseite je Aufruf (Sprache)", in_array("https://example.org/en/contact/", $adressen(), true), true);
$lage(["agents" => false]);
check("Links: Angebot fuer Agenten aus, kein llms.txt", in_array("https://example.org/llms.txt", $adressen(), true), false);

$lage();
$GLOBALS["wp"]["filters"]["djs_console_greeting_links"] = [static fn($links) => "kaputt"];
check("Filter: keine Liste - die Links bleiben", count(djs_console_greeting_links()), 4);
$GLOBALS["wp"]["filters"]["djs_console_greeting_links"] = [static fn(array $links): array => array_merge($links, [["label" => "Boese", "url" => "javascript:alert(1)"], ["label" => "Mastodon", "url" => "https://mastodon.example/@a"]])];
check("Filter: zusaetzliche Links werden geprueft", array_column(djs_console_greeting_data()["links"], "label"), ["Source code of the theme", "Found a security problem?", "Contact", "For AI agents", "Mastodon"]);
unset($GLOBALS["wp"]["filters"]["djs_console_greeting_links"]);

/* Was teuer ist, merkt sich die Website */

$lage();
djs_console_greeting_links();
djs_console_greeting_links();
check("Gemerkt: Kontakte und Kontaktseite einmal gesucht", $GLOBALS["wp"]["calls"], ["contacts" => 1, "page" => 1]);
check("Gemerkt: 12 Stunden", $GLOBALS["wp"]["ttl"][DJS_CONSOLE_GREETING_CACHE] ?? null, 43200);
check("Gemerkt: nur Ja/Nein und die ID, keine Adressen", $GLOBALS["wp"]["transients"][DJS_CONSOLE_GREETING_CACHE] ?? null, ["contacts" => true, "page" => 7]);
$GLOBALS["wp"]["home"] = "https://en.example.org";
check("Gemerkt: Adressen trotzdem je Aufruf", in_array("https://en.example.org/llms.txt", $adressen(), true) && in_array("https://en.example.org/.well-known/security.txt", $adressen(), true), true);

$GLOBALS["wp"]["contacts"] = [];
$GLOBALS["wp"]["page"] = 0;
do_action("update_option_wallstreet_pro_options", [], []);
check("Vergessen: Einstellungen des Themes geaendert", [count(djs_console_greeting_links()), $GLOBALS["wp"]["calls"]], [2, ["contacts" => 2, "page" => 2]]);
$GLOBALS["wp"]["page"] = 7;
do_action("add_option_wallstreet_pro_options", "wallstreet_pro_options", []);
djs_console_greeting_links();
check("Vergessen: Einstellungen des Themes erstmals gespeichert", $GLOBALS["wp"]["calls"]["page"], 3);
do_action("clean_post_cache", 9, (object) ["post_type" => "post"]);
djs_console_greeting_links();
check("Nicht vergessen: Beitrag geaendert", $GLOBALS["wp"]["calls"]["page"], 3);
do_action("clean_post_cache", 7, (object) ["post_type" => "page"]);
djs_console_greeting_links();
check("Vergessen: Seite geaendert", $GLOBALS["wp"]["calls"]["page"], 4);
$GLOBALS["wp"]["transients"][DJS_CONSOLE_GREETING_CACHE] = "kaputt";
djs_console_greeting_links();
check("Kaputt Gemerktes wird neu gesucht", $GLOBALS["wp"]["calls"]["page"], 5);
$GLOBALS["wp"]["transients"][DJS_CONSOLE_GREETING_CACHE] = ["contacts" => 1, "page" => "-3"];
check("Gemerktes wird geprueft gelesen", djs_console_greeting_facts(), ["contacts" => true, "page" => 0]);

/* Farben: 4,5:1 auf jeder Flaeche, die der Gruss malt */

$js = $lies("assets/js/theme.js");
$js_farbe = static function (string $name) use ($js): string {
    return preg_match('/const ' . $name . ' = "(#[0-9a-f]{6})";/', $js, $m) ? $m[1] : "";
};
foreach (["#2793ff", "#ff8a00", "#ffff00", "#00ff00", "#000000", "#ffffff", "#7f00ff", "#e91e63"] as $themefarbe) {
    $lage(["options" => ["stylesheet" => "default.css", "link_color" => $themefarbe]]);
    $farben = djs_console_greeting_colors();
    check("Farben $themefarbe: Themefarbe", $farben["accent"], $themefarbe);
    check("Farben $themefarbe: Schrift darauf wie --link-color-contrast", $farben["on"], is_dark_color($themefarbe, 0.9) ? "#ffffff" : "#000000");
    $unter_glanz = $farben["on"] === "#ffffff" ? djs_theme_mix($farben["surface"], "#ffffff", DJS_THEME_SHINE) : $farben["surface"];
    check("Farben $themefarbe: Flaeche 4,5:1 auch unter dem Glanz", djs_theme_contrast($farben["on"], $unter_glanz) >= 4.5, true);
    check("Farben $themefarbe: Schrift auf dem Glasschild 4,5:1", djs_theme_contrast($farben["text"], DJS_CONSOLE_DARK_GROUND) >= 4.5, true);
    check("Farben $themefarbe: Schrift im Terminal 4,5:1", djs_theme_contrast($farben["text"], $js_farbe("TERMINAL")) >= 4.5, true);
}
check("Glasschild in theme.js ist DJS_CONSOLE_DARK_GROUND", $js_farbe("GLASS"), DJS_CONSOLE_DARK_GROUND);
check("Terminal ist dunkler als das Glasschild", djs_theme_luminance($js_farbe("TERMINAL")) < djs_theme_luminance(DJS_CONSOLE_DARK_GROUND), true);
check("Ausgabe im Terminal 4,5:1", djs_theme_contrast("#c9d1d9", $js_farbe("TERMINAL")) >= 4.5 && strpos($js, '"color:#c9d1d9"') !== false, true);
check("Titelleiste 4,5:1", djs_theme_contrast("#a8b1bb", $js_farbe("TITLE_BAR")) >= 4.5 && strpos($js, "color:#a8b1bb;") !== false, true);
check("Warnung weiss auf Rot 4,5:1", djs_theme_contrast("#ffffff", $js_farbe("WARNING")) >= 4.5, true);

/* Angaben */

$lage(["name" => "Tom &amp; Jerry&apos;s <em>GmbH</em>", "description" => "Mit &quot;Anf&uuml;hrung&quot;<script>alert(1)</script>"]);
$daten = djs_console_greeting_data();
check("Angaben: Name als Text, auch &apos; (HTML5)", $daten["name"], "Tom & Jerry's GmbH");
check("Angaben: Untertitel als Text, Skript faellt weg", $daten["tagline"], 'Mit "Anführung"');
check("Angaben: Stil aus dem Setup", $daten["style"], "terminal");
check("Angaben: Vorgabe des Grusses", $daten["greeting"], "Nice to see you looking under the hood.");
check("Angaben: Dateiname", $daten["file"], "hello.txt");
check("Angaben: abgemeldet keine Warnung", $daten["warning"], "");

$lage(["logged_in" => true, "options" => ["console_greeting_text" => "  Hallo <b>du</b>!  ", "console_greeting_style" => "logo"]]);
$daten = djs_console_greeting_data();
check("Angaben: eigener Gruss als Text", $daten["greeting"], "Hallo du!");
check("Angaben: gewaehlter Stil", $daten["style"], "logo");
check("Angaben: angemeldet mit Warnung", strpos($daten["warning"], "do not paste any code") !== false, true);
$lage(["logged_in" => true, "options" => ["console_greeting_warning" => false]]);
check("Angaben: Warnung abgeschaltet", djs_console_greeting_data()["warning"], "");
$lage(["options" => ["console_greeting_style" => "gibtsnicht"]]);
check("Angaben: unbekannter gespeicherter Stil wird Terminal", djs_console_greeting_data()["style"], "terminal");

$GLOBALS["wp"]["filters"]["djs_console_greeting"] = [static fn($data) => null];
check("Filter: keine Liste - die Angaben bleiben", djs_console_greeting_data()["name"], "Beispiel");
$GLOBALS["wp"]["filters"]["djs_console_greeting"] = [static fn(array $data): array => ["style" => "gibtsnicht", "colors" => ["accent" => "red"]] + $data];
check("Filter: Angaben werden geprueft", [djs_console_greeting_data()["style"], djs_console_greeting_data()["colors"]["accent"]], ["terminal", "#2793ff"]);
unset($GLOBALS["wp"]["filters"]["djs_console_greeting"]);

/* Ausgabe vor theme.js */

$ausgabe = $GLOBALS["wp"]["actions"]["wp_enqueue_scripts"] ?? [];
check("Ausgabe: an wp_enqueue_scripts, nach dem Anmelden von theme.js (10)", array_column($ausgabe, "priority"), [20]);
$ausgeben = static function () use ($ausgabe): array {
    $GLOBALS["wp"]["inline"] = [];
    foreach ($ausgabe as $action) {
        ($action["callback"])();
    }
    return $GLOBALS["wp"]["inline"];
};

// So speichert WordPress einen Namen mit spitzen Klammern; als Text wird daraus wieder </script>
$lage(["name" => "&lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt;&lt;!-- &amp; 100%"]);
$inline = $ausgeben();
check("Ausgabe: ein Block vor theme.js", [count($inline), $inline[0][0] ?? "", $inline[0][2] ?? ""], [1, "djs-wallstreet-pro", "before"]);
$block = (string) ($inline[0][1] ?? "");
check("Ausgabe: window.djsConsole", (bool) preg_match('/^window\.djsConsole=\{.*\};$/s', $block), true);
check("Ausgabe: nichts beendet den <script>-Block", [strpos($block, "<"), strpos($block, ">"), strpos($block, "&")], [false, false, false]);
$json = json_decode(substr($block, strlen("window.djsConsole="), -1), true);
check("Ausgabe: die Angaben unveraendert", $json, djs_console_greeting_data());
check("Ausgabe: Name kommt als Text an", $json["name"] ?? null, "</script><script>alert(1)</script><!-- & 100%");
check("Ausgabe: Umlaute und Schraegstriche lesbar", strpos($block, "https://github.com/DSchuppelius/djs-wallstreet-pro") !== false, true);

$lage(["options" => ["console_greeting_enabled" => false]]);
check("Ausgabe: aus - nichts", $ausgeben(), []);
check("Ausgabe: aus - nichts gesucht", $GLOBALS["wp"]["calls"], ["contacts" => 0, "page" => 0]);
$lage(["registered" => false]);
check("Ausgabe: ohne theme.js nichts", $ausgeben(), []);
$lage();
$GLOBALS["wp"]["filters"]["djs_console_greeting_enabled"] = [static fn(bool $on): bool => false];
check("Ausgabe: Filter schaltet ab", $ausgeben(), []);
unset($GLOBALS["wp"]["filters"]["djs_console_greeting_enabled"]);

/* Customizer */

check("Customizer: je Stil ein Name, in derselben Reihenfolge", array_keys(djs_console_greeting_style_labels()), DJS_Console_Greeting::STYLES);
check("Customizer: kein Name leer", in_array("", djs_console_greeting_style_labels(), true), false);

echo $failed === 0 ? "OK: $passed Faelle bestanden\n" : "$failed von " . ($failed + $passed) . " Faellen fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
