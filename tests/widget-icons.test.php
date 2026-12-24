<?php
/*
 * Created on   : Thu Dec 24 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : widget-icons.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Symbole der Seitenleiste (functions/widget/widget-icons.php), ohne WordPress: php tests/widget-icons.test.php
 *   - Zuordnung (widget-icons.json): jedes Symbol steht zur Wahl und in der Icon-Schrift, Namen der Wahl
 *     eindeutig, das Rueckfall-Symbol dabei.
 *   - Wahl: leer = automatisch, "none" = keins, fremde Werte gelten als automatisch.
 *   - Erkennung: erster bekannter Block der Reihe nach und in die Tiefe, klassische Widgets in einer Gruppe nach
 *     ihrer id_base, Text allein bekommt das Rueckfall-Symbol.
 *   - Einsetzen: Gruppe hinter before_title, Suchblock in die sichtbare Beschriftung, Ueberschrift am Anfang
 *     passend zu den Bloecken danach, allein passend zum naechsten Widget der Seitenleiste; ohne Titel bleibt
 *     die Ausgabe gleich. Klassische Widgets an before_title.
 *   - Nur in den Seitenleisten der Liste und nur mit der Stil-Einstellung; nach der Seitenleiste nicht mehr.
 *   - Speichern nur, wenn das Feld im Formular stand; das Attribut der Gruppe auch auf dem Server.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
$GLOBALS["hooks"] = [];
function __($text, $domain = "") { return $text; }
function _x($text, $context, $domain = "") { return $text; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES); }
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES); }
function esc_html__($text, $domain = "") { return esc_html($text); }
function selected($a, $b, $echo = true) { return (string) $a === (string) $b ? ' selected="selected"' : ""; }
function add_action($hook, $callback, $priority = 10, $args = 1) { $GLOBALS["hooks"][$hook] = [$callback, $priority, $args]; }
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS["hooks"][$hook] = [$callback, $priority, $args]; }
$GLOBALS["parsed"] = [];
$GLOBALS["parsed_map"] = [];
function parse_blocks($content) { return $GLOBALS["parsed_map"][$content] ?? $GLOBALS["parsed"]; }
$GLOBALS["sidebars_widgets"] = [];
function wp_get_sidebars_widgets() { return $GLOBALS["sidebars_widgets"]; }
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static array $values = [];
    public static function instance(): self { return new self(); }
    public function get(string $name) { return self::$values[$name] ?? null; }
}
class WP_Widget {
    public string $id_base;
    public string $id;
    public array $settings = [];
    public function __construct(string $id_base, array $settings = [], int $number = 2) { $this->id_base = $id_base; $this->settings = $settings; $this->id = $id_base . "-" . $number; }
    public function get_settings() { return $this->settings; }
    public function get_field_id($field) { return "widget-" . $this->id_base . "-2-" . $field; }
    public function get_field_name($field) { return "widget-" . $this->id_base . "[2][" . $field . "]"; }
}

require dirname(__DIR__) . "/functions/theme/style_options.php";
require dirname(__DIR__) . "/functions/widget/widget-icons.php";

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
$span = static fn(string $icon): string => '<span class="material-icons widget-icon" aria-hidden="true">' . $icon . "</span>";
$block = static fn(string $name, array $attrs = [], array $inner = []): array => ["blockName" => $name, "attrs" => $attrs, "innerBlocks" => $inner, "innerHTML" => "", "innerContent" => []];

// --- Zuordnung -------------------------------------------------------------------------------------
$data    = djs_widget_icon_data();
$choices = djs_widget_icon_choices();
$font    = [];
foreach (file(dirname(__DIR__) . "/assets/css/fonts/icon-material-design/MaterialIcons-Regular.codepoints", FILE_IGNORE_NEW_LINES) as $line) {
    $font[strtok($line, " ")] = true;
}
check("Icon-Schrift gelesen", count($font) > 2000, (string) count($font));
check("Zuordnung gelesen", count($data["blocks"]) > 10 && count($data["widgets"]) > 10);
check("Seitenleisten: Haupt- und WooCommerce-Leiste", $data["sidebars"] === ["sidebar_primary", "woocommerce"], implode(", ", $data["sidebars"]));
check("Rueckfall-Symbol steht zur Wahl", isset($choices[$data["fallback"]]), $data["fallback"]);
foreach (["blocks", "widgets"] as $part) {
    foreach ($data[$part] as $key => $icon) {
        check("$part/$key: Symbol $icon steht zur Wahl", isset($choices[$icon]));
    }
}
foreach ($choices as $icon => $label) {
    check("Wahl $icon: in der Icon-Schrift", isset($font[$icon]));
    check("Wahl $icon: mit Namen", trim($label) !== "");
}
check("Namen der Wahl eindeutig", count(array_unique($choices)) === count($choices));
check("Auswahl: automatisch, keins, dann die Symbole", array_slice(array_keys(djs_widget_icon_options()), 0, 2) === ["", "none"] && count(djs_widget_icon_options()) === count($choices) + 2);
check("Theme-Widgets in der Zuordnung", isset($data["widgets"]["post_format_archives_widget"], $data["widgets"]["wallstreet_latest_widget"]));

// --- Wahl ------------------------------------------------------------------------------------------
check("leer = automatisch", djs_widget_icon_sanitize("") === "" && djs_widget_icon_sanitize(null) === "");
check("none bleibt", djs_widget_icon_sanitize("none") === "none");
check("Symbol der Wahl bleibt", djs_widget_icon_sanitize(" volunteer_activism ") === "volunteer_activism");
check("fremdes Symbol = automatisch", djs_widget_icon_sanitize("gibt_es_nicht") === "" && djs_widget_icon_sanitize("<b>") === "" && djs_widget_icon_sanitize(["search"]) === "");
check("Aufloesung: keins", djs_widget_icon_resolve("none", "search") === "");
check("Aufloesung: gewaehlt vor erkannt", djs_widget_icon_resolve("favorite", "search") === "favorite");
check("Aufloesung: erkannt", djs_widget_icon_resolve("", "search") === "search");
check("Aufloesung: Rueckfall", djs_widget_icon_resolve("", "") === $data["fallback"]);

// --- Erkennung -------------------------------------------------------------------------------------
check("Absatz allein: nichts erkannt", djs_widget_icon_from_blocks([$block("core/paragraph"), $block("core/html")]) === "");
check("Absatz, dann Abonnieren: mail", djs_widget_icon_from_blocks([$block("core/paragraph"), $block("jetpack/subscriptions")]) === "mail");
check("klassisches Widget in der Gruppe nach id_base", djs_widget_icon_from_blocks([$block("core/legacy-widget", ["idBase" => "top-posts"])]) === "trending_up");
check("klassisches Widget unbekannt: weiter mit dem naechsten", djs_widget_icon_from_blocks([$block("core/legacy-widget", ["idBase" => "unbekannt"]), $block("core/archives")]) === "calendar_month");
check("in die Tiefe vor dem naechsten", djs_widget_icon_from_blocks([$block("core/group", [], [$block("core/paragraph"), $block("core/latest-comments")]), $block("core/search")]) === "forum");
check("Leerzeilen zwischen Bloecken (ohne Namen) stoeren nicht", djs_widget_icon_from_blocks([["blockName" => null, "attrs" => [], "innerBlocks" => []], $block("core/categories")]) === "folder");

// --- Einsetzen: Block-Widgets -----------------------------------------------------------------------
$before = '<div class="sidebar-widget-title"><h2 class="widget-title">';
$group  = $before . 'Top Beiträge</h2></div><div class="wp-widget-group__inner-blocks"><div class="widget widget_top-posts"><h2 class="widgettitle">x</h2></div></div>';
$tops   = [$block("core/widget-group", ["title" => "Top Beiträge"], [$block("core/legacy-widget", ["idBase" => "top-posts"])])];
$out    = djs_widget_icon_block_widget($group, $tops, $before);
check("Gruppe: Symbol hinter before_title", $out === $before . $span("trending_up") . substr($group, strlen($before)), $out);
check("Gruppe: nur einmal", substr_count($out, "widget-icon") === 1);
check("Gruppe: Leerraum davor erlaubt", str_contains(djs_widget_icon_block_widget("\n " . $group, $tops, $before), $before . $span("trending_up")));
$tops[0]["attrs"]["djsIcon"] = "volunteer_activism";
check("Gruppe: gewaehltes Symbol", str_contains(djs_widget_icon_block_widget($group, $tops, $before), $span("volunteer_activism") . "Top"));
$tops[0]["attrs"]["djsIcon"] = "none";
check("Gruppe: keins", djs_widget_icon_block_widget($group, $tops, $before) === $group);
$tops[0]["attrs"]["djsIcon"] = "javascript:alert(1)";
check("Gruppe: fremde Wahl = automatisch", str_contains(djs_widget_icon_block_widget($group, $tops, $before), $span("trending_up")));
$text = [$block("core/widget-group", ["title" => "Unterstützung"], [$block("core/paragraph"), $block("core/html")])];
check("Gruppe nur mit Text: Rueckfall-Symbol", str_contains(djs_widget_icon_block_widget($before . "Unterstützung</h2></div>", $text, $before), $span($data["fallback"]) . "Unterst"));
$untitled = [$block("core/widget-group", ["title" => ""], [$block("core/archives")])];
check("Gruppe ohne Titel: unveraendert", djs_widget_icon_block_widget('<div class="wp-widget-group__inner-blocks"></div>', $untitled, $before) === '<div class="wp-widget-group__inner-blocks"></div>');
check("Gruppe: before_title nicht am Anfang - unveraendert", djs_widget_icon_block_widget("<p>x</p>" . $group, [$block("core/widget-group", ["title" => "T"], [])], $before) === "<p>x</p>" . $group);
check("Gruppe: ohne before_title unveraendert", djs_widget_icon_block_widget($group, [$block("core/widget-group", ["title" => "T"], [])], "") === $group);

$search = '<form role="search" class="wp-block-search"><label class="wp-block-search__label" for="s-2">Suchen</label><div class="wp-block-search__inside-wrapper"><input id="s-2"></div></form>';
$out    = djs_widget_icon_block_widget($search, [$block("core/search", ["label" => "Suchen"])], $before);
check("Suche: Symbol in der Beschriftung", str_contains($out, 'for="s-2">' . $span("search") . "Suchen</label>"), $out);
check("Suche ohne sichtbare Beschriftung: unveraendert", djs_widget_icon_block_widget($search, [$block("core/search", ["showLabel" => false])], $before) === $search);
$hidden = str_replace('class="wp-block-search__label"', 'class="wp-block-search__label screen-reader-text"', $search);
check("Suche, Beschriftung nur fuer Vorleser: unveraendert", djs_widget_icon_block_widget($hidden, [$block("core/search")], $before) === $hidden);

$heading = '<h2 class="wp-block-heading">Kategorien</h2><ul class="wp-block-categories"><li><h3>x</h3></li></ul>';
$out     = djs_widget_icon_block_widget($heading, [$block("core/heading"), $block("core/categories")], $before);
check("Ueberschrift am Anfang: Symbol der Bloecke danach", $out === '<h2 class="wp-block-heading">' . $span("folder") . 'Kategorien</h2><ul class="wp-block-categories"><li><h3>x</h3></li></ul>', $out);
$alone = '<h2 class="wp-block-heading">Neu</h2>';
check("Ueberschrift allein: Symbol des naechsten Widgets", djs_widget_icon_block_widget($alone, [$block("core/heading")], $before, static fn(): string => "article") === '<h2 class="wp-block-heading">' . $span("article") . "Neu</h2>");
check("Ueberschrift allein, danach nichts Bekanntes: Rueckfall", str_contains(djs_widget_icon_block_widget($alone, [$block("core/heading")], $before, static fn(): string => ""), $span($data["fallback"])));
check("Ueberschrift allein ohne Nachbarn: Rueckfall", str_contains(djs_widget_icon_block_widget($alone, [$block("core/heading")], $before), $span($data["fallback"])));
$asked = false;
djs_widget_icon_block_widget($heading, [$block("core/heading"), $block("core/categories")], $before, static function () use (&$asked): string { $asked = true; return "article"; });
check("Ueberschrift mit Bloecken danach fragt das naechste Widget nicht", !$asked);
check("Absatz am Anfang: kein Titel, unveraendert", djs_widget_icon_block_widget("<p>Hallo</p>", [$block("core/paragraph")], $before) === "<p>Hallo</p>");
check("leerer Inhalt: unveraendert", djs_widget_icon_block_widget("", [], $before) === "");

// --- Einsetzen: klassische Widgets --------------------------------------------------------------------
$params = [["id" => "sidebar_primary", "widget_id" => "archives-2", "before_title" => $before], ["number" => 2]];
check("klassisch: Symbol an before_title", djs_widget_icon_classic_params($params, new WP_Widget("archives"), [])[0]["before_title"] === $before . $span("calendar_month"));
check("klassisch: gewaehlt", djs_widget_icon_classic_params($params, new WP_Widget("archives"), ["djs_icon" => "favorite"])[0]["before_title"] === $before . $span("favorite"));
check("klassisch: keins", djs_widget_icon_classic_params($params, new WP_Widget("archives"), ["djs_icon" => "none"]) === $params);
check("klassisch: unbekannt = Rueckfall", djs_widget_icon_classic_params($params, new WP_Widget("text"), [])[0]["before_title"] === $before . $span($data["fallback"]));
check("klassisch: Block-Widget nicht hier", djs_widget_icon_classic_params($params, new WP_Widget("block"), []) === $params);

// --- Nur in den Seitenleisten der Liste, nur mit der Einstellung -------------------------------------
global $wp_registered_sidebars, $wp_registered_widgets;
$wp_registered_sidebars = ["sidebar_primary" => ["before_title" => $before], "footer-widget-area" => ["before_title" => '<h2 class="footer_widget_title widget-title">']];
$GLOBALS["parsed"]      = [$block("core/widget-group", ["title" => "Top Beiträge"], [$block("core/legacy-widget", ["idBase" => "top-posts"])])];
DJS_Wallstreet_Pro_Theme_Setup::$values = ["sidebar_icons" => "icons"];
djs_widget_icons_sidebar_before("sidebar_primary");
check("Einstellung an, Hauptleiste: Symbol", str_contains(djs_widget_icons_block_content($group, ["content" => "x"]), $span("trending_up")));
djs_widget_icons_sidebar_after();
check("nach der Seitenleiste: kein Symbol", djs_widget_icons_block_content($group, ["content" => "x"]) === $group);
djs_widget_icons_sidebar_before("footer-widget-area");
check("Fussleiste: kein Symbol", djs_widget_icons_block_content($group, ["content" => "x"]) === $group);
djs_widget_icons_sidebar_after();
DJS_Wallstreet_Pro_Theme_Setup::$values = [];
djs_widget_icons_sidebar_before("sidebar_primary");
check("Einstellung aus (Vorgabe): kein Symbol", djs_widget_icons_block_content($group, ["content" => "x"]) === $group);
djs_widget_icons_sidebar_after();

// Ueberschrift allein betitelt das naechste Widget: Block-Widget nach seinen Bloecken, klassisches nach id_base
DJS_Wallstreet_Pro_Theme_Setup::$values = ["sidebar_icons" => "icons"];
$blockWidget = new WP_Widget("block", [6 => ["content" => "ueberschrift"], 7 => ["content" => "neueste"], 8 => ["content" => "ueberschrift"]], 6);
$wp_registered_widgets = [
    "block-6" => ["callback" => [$blockWidget], "params" => [["number" => 6]]],
    "block-7" => ["callback" => [$blockWidget], "params" => [["number" => 7]]],
    "block-8" => ["callback" => [$blockWidget], "params" => [["number" => 8]]],
    "archives-2" => ["callback" => [new WP_Widget("archives")], "params" => [["number" => 2]]],
];
$GLOBALS["parsed_map"] = ["ueberschrift" => [$block("core/heading")], "neueste" => [$block("core/latest-posts")]];
$GLOBALS["sidebars_widgets"] = ["sidebar_primary" => ["block-6", "block-7", "block-8", "archives-2"]];
check("naechstes Widget: Block-Widget nach seinen Bloecken", djs_widget_icon_following("sidebar_primary", $blockWidget) === "article");
$blockWidget->id = "block-8";
check("naechstes Widget: klassisches nach id_base", djs_widget_icon_following("sidebar_primary", $blockWidget) === "calendar_month");
$GLOBALS["sidebars_widgets"] = ["sidebar_primary" => ["block-7", "block-8"]];
check("kein naechstes Widget: nichts erkannt", djs_widget_icon_following("sidebar_primary", $blockWidget) === "");
check("Widget nicht in der Leiste: nichts erkannt", djs_widget_icon_following("woocommerce", $blockWidget) === "");
$GLOBALS["sidebars_widgets"] = ["sidebar_primary" => ["block-6", "block-7"]];
$blockWidget->id = "block-6";
djs_widget_icons_sidebar_before("sidebar_primary");
check("Filter: Ueberschrift-Widget bekommt das Symbol des Widgets darunter", djs_widget_icons_block_content($alone, ["content" => "ueberschrift"], $blockWidget) === '<h2 class="wp-block-heading">' . $span("article") . "Neu</h2>");
djs_widget_icons_sidebar_after();
$GLOBALS["parsed_map"] = [];

$wp_registered_widgets = ["archives-2" => ["callback" => [new WP_Widget("archives", [2 => ["djs_icon" => "event"]])]]];
check("dynamic_sidebar_params: gespeicherte Wahl der Instanz", djs_widget_icons_sidebar_params($params)[0]["before_title"] === $before . $span("event"));
$footer = $params;
$footer[0]["id"] = "footer-widget-area";
check("dynamic_sidebar_params: Fussleiste unveraendert", djs_widget_icons_sidebar_params($footer) === $footer);
DJS_Wallstreet_Pro_Theme_Setup::$values = [];
check("dynamic_sidebar_params: Einstellung aus unveraendert", djs_widget_icons_sidebar_params($params) === $params);

// --- Formular und Speichern ----------------------------------------------------------------------------
DJS_Wallstreet_Pro_Theme_Setup::$values = ["sidebar_icons" => "icons"];
ob_start();
djs_widget_icon_form(new WP_Widget("archives"), null, ["djs_icon" => "event"]);
$form = (string) ob_get_clean();
check("Formular: Auswahl mit Feldname der Instanz", str_contains($form, 'name="widget-archives[2][djs_icon]"') && str_contains($form, '<option value="event" selected="selected">'), $form);
check("Formular: automatisch und keins", str_contains($form, '<option value="">') && str_contains($form, '<option value="none">'));
ob_start();
djs_widget_icon_form(new WP_Widget("block"), null, []);
check("Formular: nicht am Block-Widget", ob_get_clean() === "");
DJS_Wallstreet_Pro_Theme_Setup::$values = [];
ob_start();
djs_widget_icon_form(new WP_Widget("archives"), null, []);
check("Formular: nicht ohne Einstellung", ob_get_clean() === "");
check("Speichern: Wahl", djs_widget_icon_update(["title" => "A"], ["djs_icon" => "event"]) === ["title" => "A", "djs_icon" => "event"]);
check("Speichern: automatisch entfernt den Eintrag", djs_widget_icon_update(["title" => "A", "djs_icon" => "event"], ["djs_icon" => ""]) === ["title" => "A"]);
check("Speichern: fremder Wert = automatisch", djs_widget_icon_update(["title" => "A"], ["djs_icon" => "<script>"]) === ["title" => "A"]);
check("Speichern: Feld nicht im Formular - Wahl bleibt", djs_widget_icon_update(["title" => "A", "djs_icon" => "event"], ["title" => "A"]) === ["title" => "A", "djs_icon" => "event"]);

$args = djs_widget_icon_block_args(["attributes" => ["title" => ["type" => "string"]]], "core/widget-group");
check("Attribut der Gruppe auf dem Server", ($args["attributes"]["djsIcon"] ?? null) === ["type" => "string", "default" => ""] && isset($args["attributes"]["title"]));
check("andere Bloecke unveraendert", djs_widget_icon_block_args(["attributes" => []], "core/paragraph") === ["attributes" => []]);

// --- Haken -------------------------------------------------------------------------------------------------
$hooks = $GLOBALS["hooks"];
check("widget_block_content nach do_blocks, do_shortcode und wp_filter_content_tags (12)", ($hooks["widget_block_content"][1] ?? 0) > 12 && ($hooks["widget_block_content"][2] ?? 0) === 3);
foreach (["dynamic_sidebar_before", "dynamic_sidebar_after", "dynamic_sidebar_params", "in_widget_form", "widget_update_callback", "register_block_type_args", "enqueue_block_editor_assets"] as $hook) {
    check("Haken $hook", isset($hooks[$hook]) && is_callable($hooks[$hook][0]));
}
check("in_widget_form mit Widget, Rueckgabe und Instanz", ($hooks["in_widget_form"][2] ?? 0) === 3 && ($hooks["widget_update_callback"][2] ?? 0) === 4);

echo $failed ? "$failed fehlgeschlagen, $passed bestanden\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
