<?php
/*
 * Created on   : Wed Dec 16 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tile-style.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Kachelstile der Toolbox (functions/theme/tile_style.php), ohne WordPress:
 * php tests/tile-style.test.php
 *   - Klassen und Stylesheet: der bisherige Aufbau hat beides nicht, ein unbekannter Wert gilt als er.
 *   - Teile der Karte je Stil; im Mosaik nach ihrer Groesse.
 *   - Mosaik: Das Raster geht fuer jede Anzahl von Bereichen ohne Luecke auf, die groessten Bereiche
 *     bekommen die groessten Karten.
 *   - Element: Kuerzel sind eindeutig, der Anteil der Themefarbe waechst mit der Anzahl.
 *   - Verzeichnis: Name als Pfad. Markup der Tool-Karten: maskiert und fuer Vorleser verborgen.
 *   - Anzeigetafel: Jedes Zeichen steht auf einem Fallblatt, keine Zeile ist laenger als die Tafel,
 *     der Name steht dahinter lesbar. Messgeraet: Die Skala reicht fuer jede Anzahl und hat eine ganze
 *     Zahl in der Mitte. Inhalt: von A bis Z, jeder Anfangsbuchstabe nur einmal.
 *   - "&" in einem Namen zaehlt als ein Zeichen, auch wenn WordPress es als "&amp;" speichert.
 *   - Bereichskarte (template-parts/tool/area-card.php) in jedem Stil: Titel auf der Ebene aus
 *     "level" (2 direkt unter dem Seitentitel, sonst 3), ein unbekannter Wert gilt als 3.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
const DJS_TOOL_KIND_TOOL = "tool";
const DJS_TOOL_KIND_DATA = "data";
function __($text, $domain = "") { return $text; }
// Wie in WordPress: vorhandene Entities bleiben, wie sie sind
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8", false); }
function number_format_i18n($number) { return number_format((float) $number, 0, ",", "."); }
function remove_accents($text) { return strtr((string) $text, ["Ä" => "A", "Ö" => "O", "Ü" => "U", "ä" => "a", "ö" => "o", "ü" => "u", "ß" => "ss", "É" => "E", "é" => "e"]); }
function djs_asset_uri($file) { return "https://example.test/assets/" . $file; }
function djs_asset_version($file) { return "1"; }
$styles = [];
function wp_register_style($handle, $src, $deps = [], $ver = "", $media = "all") { global $styles; $styles[$handle] = [$src, $deps, $media]; }
function wp_print_styles($handle) { global $styles; echo "<link href=\"" . $styles[$handle][0] . "\" media=\"" . $styles[$handle][2] . "\">"; }
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static string $tile = "classic";
    public static function instance(): self { return new self(); }
    public function get(string $name) { return $name === "tile_style" ? self::$tile : null; }
}

// Fuer die Vorlage der Bereichskarte
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8", false); }
function esc_url($url) { return htmlspecialchars((string) $url, ENT_QUOTES, "UTF-8", false); }
function _n($single, $plural, $number, $domain = "") { return $number == 1 ? $single : $plural; }
function djs_use_script($name) {}
function djs_tool_archive_url($kind, $slug) { return "https://example.test/toolbox/?tab=" . $slug; }
function djs_tool_default_icon($kind) { return "build"; }

require dirname(__DIR__) . "/functions/theme/accent_style.php";
require dirname(__DIR__) . "/functions/theme/tile_style.php";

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
$sheet = static function (string $style): string {
    ob_start();
    djs_tile_stylesheet($style);
    return (string) ob_get_clean();
};

// --- Stile, Klassen, Stylesheet -------------------------------------------------------------------
foreach (["classic", "gibt-es-nicht", ""] as $value) {
    DJS_Wallstreet_Pro_Theme_Setup::$tile = $value;
    check("\"$value\" gilt als der bisherige Aufbau", djs_tile_style() === "classic");
    check("\"$value\": keine Klasse, kein Stylesheet", djs_tile_class($value) === "" && $sheet($value) === "");
}
foreach (array_slice(array_keys(DJS_TILE_STYLES), 1) as $style) {
    DJS_Wallstreet_Pro_Theme_Setup::$tile = $style;
    check("$style ist waehlbar", djs_tile_style() === $style);
    check("$style: Klassen", djs_tile_class($style) === " tool-tiles tool-tiles--" . $style . (in_array($style, DJS_TILE_FORMS, true) ? " is-form" : ""));
    check("$style: Stylesheet nur fuer den Bildschirm", $sheet($style) === '<link href="https://example.test/assets/dist/tiles.css" media="screen">', $sheet($style));
}
check("Stylesheet laedt nach dem des Themes", ($styles["djs-wallstreet-pro-tiles"][1] ?? []) === ["djs-wallstreet-pro"]);
check("jeder Stil hat einen Namen, in der Reihenfolge der Liste", array_keys(djs_tile_style_labels()) === array_keys(DJS_TILE_STYLES) && count(array_filter(djs_tile_style_labels(), "is_string")) === count(DJS_TILE_STYLES));

// --- Teile der Karte ------------------------------------------------------------------------------
foreach (DJS_TILE_STYLES as $style => $hidden) {
    check("$style laesst nur bekannte Teile weg", array_diff($hidden, DJS_TILE_PARTS) === []);
    check("$style nennt jeden Teil", array_keys(djs_tile_parts($style)) === DJS_TILE_PARTS);
}
$shown = static fn(string $style, int $cells = 1): array => array_keys(array_filter(djs_tile_parts($style, $cells)));
check("bisheriger Aufbau zeigt alles", $shown("classic") === DJS_TILE_PARTS);
check("unbekannter Stil zeigt alles", $shown("gibt-es-nicht") === DJS_TILE_PARTS);
foreach (["DJS_TILE_FORMS" => DJS_TILE_FORMS, "DJS_TILE_REST_LINE" => DJS_TILE_REST_LINE, "DJS_TILE_LIMITS" => array_keys(DJS_TILE_LIMITS), "DJS_TILE_SCHEMES" => array_keys(DJS_TILE_SCHEMES)] as $list => $names) {
    check("$list nennt nur bekannte Stile", array_diff($names, array_slice(array_keys(DJS_TILE_STYLES), 1)) === []);
}
foreach (DJS_TILE_REST_LINE as $style) {
    check("$style: Der Weg zur ganzen Liste steht genau einmal da, in der Liste", djs_tile_parts($style)["list"] && !djs_tile_parts($style)["more"]);
}
check("Element zeigt weder Liste noch Unterbereiche", array_intersect($shown("element"), ["list", "subs", "more"]) === []);
check("Mosaik: gross mit Tools, mittel mit Unterbereichen, klein ohne beides", $shown("mosaic", 6) === ["list"] && $shown("mosaic", 2) === ["subs"] && $shown("mosaic", 1) === []);

// --- Mosaik: Das Raster geht auf ------------------------------------------------------------------
for ($n = 0; $n <= 60; $n++) {
    foreach (["gleich" => static fn(int $i): int => 10, "fallend" => static fn(int $i): int => 500 - 7 * $i, "steigend" => static fn(int $i): int => 3 + $i * $i, "ein Riese" => static fn(int $i): int => $i === 3 ? 900 : 2] as $kind => $make) {
        $counts = [];
        for ($i = 0; $i < $n; $i++) {
            $counts["a" . $i] = $make($i);
        }
        $spans = djs_tile_spans($counts);
        $sum   = array_sum($spans);
        $case  = "Mosaik $n Bereiche ($kind)";
        check("$case: dieselben Schluessel", array_keys($spans) === array_keys($counts));
        check("$case: Groessen 1, 2 oder 6", array_diff($spans, [1, 2, DJS_TILE_LEAD_CELLS]) === []);
        check("$case: hoechstens eine ist gross, ab vier Bereichen genau eine", count(array_keys($spans, DJS_TILE_LEAD_CELLS, true)) === ($n >= 4 ? 1 : 0));
        // 3 Bereiche fuellen eine Zeile mit 2 + 1 + 1, 2 mit 2 + 2; einer allein steht fuer sich
        if ($n >= 2) {
            check("$case: volle Zeilen", $sum % DJS_TILE_COLUMNS === 0, (string) $sum);
        }
        if ($n >= 4) {
            check("$case: neben der grossen Karte ist alles gefuellt", $sum >= 2 * DJS_TILE_LEAD_CELLS, (string) $sum);
            check("$case: die groesste Karte hat der groesste Bereich", $counts[array_search(DJS_TILE_LEAD_CELLS, $spans, true)] === max($counts));
        }
        $wide = array_intersect_key($counts, array_filter($spans, static fn(int $c): bool => $c === 2));
        $slim = array_intersect_key($counts, array_filter($spans, static fn(int $c): bool => $c === 1));
        check("$case: breiter ist, wer mehr Tools hat", !$wide || !$slim || min($wide) >= max($slim));
    }
}

// --- Element: Kuerzel und Anteil ------------------------------------------------------------------
$symbols = djs_tile_symbols(["hw" => "Handwerk", "hh" => "Haushalt und Energie", "d" => "3D-Drucker", "u" => "Übungen", "x" => "!?", "g" => "Geld, Büro und Zeit", "gs" => "Gesundheit"]);
check("Kuerzel", $symbols === ["hw" => "Ha", "hh" => "Hu", "d" => "3D", "u" => "Üb", "x" => "", "g" => "Ge", "gs" => "Gs"], json_encode($symbols, JSON_UNESCAPED_UNICODE));
$many = djs_tile_symbols(array_fill(0, 8, "IT"));
check("gleiche Namen bekommen verschiedene Kuerzel", count(array_unique($many)) === 8, implode(" ", $many));
check("kein Bereich, kein Kuerzel", djs_tile_symbols([]) === []);
check("Anteil: 14 bis 100", djs_tile_share(0, 558) === 14 && djs_tile_share(558, 558) === 100 && djs_tile_share(900, 558) === 100 && djs_tile_share(-3, 558) === 14);
check("Anteil ohne groessten Bereich", djs_tile_share(5, 0) === 14);
check("Fuellung: 0 bis 1, waechst mit der Anzahl", djs_tile_level(0, 558) === 0.0 && djs_tile_level(558, 558) === 1.0 && djs_tile_level(900, 558) === 1.0 && djs_tile_level(5, 0) === 0.0 && djs_tile_level(6, 558) < djs_tile_level(52, 558));
check("Anteil waechst mit der Anzahl", djs_tile_share(6, 558) < djs_tile_share(52, 558) && djs_tile_share(52, 558) < djs_tile_share(207, 558));

// --- Verzeichnis ----------------------------------------------------------------------------------
foreach (["Geld, Büro und Zeit" => "geld-büro-und-zeit/", "3D-Drucker" => "3d-drucker/", " Übungen & mehr! " => "übungen-mehr/", "Ein &amp; Aus" => "ein-aus/", "!?" => "", "" => ""] as $name => $path) {
    check("Pfad von \"$name\"", djs_tile_path((string) $name) === $path, djs_tile_path((string) $name));
}

// --- Anzeigetafel ---------------------------------------------------------------------------------
$flaps = static function (string $text, int $columns): array {
    $markup = djs_tile_flaps_markup($text, $columns);
    preg_match('~^<span class="tool-flaps" aria-hidden="true">(.*)</span><span class="tool-flaps__text">(.*)</span>$~su', $markup, $hit);
    preg_match_all('~<span>(.*?)</span>~su', $hit[1] ?? "", $lines);
    $rows = array_map(static function (string $line): array {
        preg_match_all('~<i>(.*?)</i>~su', $line, $cells);
        return array_map(static fn(string $cell): string => html_entity_decode($cell, ENT_QUOTES), $cells[1]);
    }, $lines[1]);
    return ["rows" => array_map("implode", $rows), "cells" => array_map("count", $rows), "text" => $hit[2] ?? null];
};
foreach ([
    ["3D-Drucker", 22, ["3D-DRUCKER"], "3D-Drucker"],
    ["Geld, Büro und Zeit", 10, ["GELD, BÜRO", "UND ZEIT"], "Geld, Büro und Zeit"],
    ["Suchmaschinenoptimierung und mehr", 22, ["SUCHMASCHINENOPTIMIERU", "NG UND MEHR"], "Suchmaschinenoptimierung und mehr"],
    ["Straße", 22, ["STRAẞE"], "Straße"],
    ["Ein &amp; Aus", 22, ["EIN & AUS"], "Ein &amp; Aus"],
    ["<b> & \"x\"", 22, ["<B> & \"X\""], "&lt;b&gt; &amp; &quot;x&quot;"],
    ["52", 22, ["52"], "52"],
    ["", 22, [""], ""],
] as [$text, $columns, $rows, $plain]) {
    $board = $flaps($text, $columns);
    check("Fallblaetter \"$text\"", $board["rows"] === $rows, implode(" | ", $board["rows"]));
    check("Fallblaetter \"$text\": der Text steht lesbar dahinter", $board["text"] === $plain, (string) $board["text"]);
}
foreach (["Elektromagnetische Verträglichkeitsprüfungen im Haushalt", "Geschwindigkeitsbegrenzungsüberwachung", "a b c d e f g h i j k l m n o p"] as $text) {
    foreach ([1, 2, 5, 13, 22] as $columns) {
        $board = $flaps($text, $columns);
        check("Fallblaetter: hoechstens $columns je Zeile, kein Zeichen verloren", max($board["cells"]) <= $columns && str_replace(" ", "", implode("", $board["rows"])) === str_replace(" ", "", mb_strtoupper($text)), implode(" | ", $board["rows"]));
    }
}
check("Zeichen des laengsten Namens", djs_tile_longest(["IT", "Büro", ""], 22) === 4 && djs_tile_longest([str_repeat("x", 40)], 22) === 22 && djs_tile_longest([], 22) === 1 && djs_tile_longest(["A &amp; B"], 22) === 5);
check("Tafel: Platz fuer Namen, Anzahl und Ueberschrift", djs_tile_grid_style("board", ["Handwerk", "IT"], 558, DJS_TOOL_KIND_TOOL) === ' style="--flaps: 8; --digits: 3"' && djs_tile_grid_style("board", ["IT"], 5, DJS_TOOL_KIND_TOOL) === ' style="--flaps: 2; --digits: 2"', djs_tile_grid_style("board", ["IT"], 5, DJS_TOOL_KIND_TOOL));
check("Ordner: Zeichen des laengsten Namens", djs_tile_grid_style("binder", ["Handwerk", str_repeat("x", 99)], 558, DJS_TOOL_KIND_TOOL) === ' style="--chars: ' . DJS_TILE_CHARS . '"');
check("Kopfzeile nur auf der Tafel, fuer Vorleser verborgen", djs_tile_grid_head("classic", DJS_TOOL_KIND_TOOL) === "" && str_contains(djs_tile_grid_head("board", DJS_TOOL_KIND_TOOL), 'aria-hidden="true"') && str_contains(djs_tile_grid_head("board", DJS_TOOL_KIND_DATA), "<span>Tables</span>"));
check("Titel: Tafel, Verzeichnis, sonst der Name", str_contains(djs_tile_title_markup("board", "IT"), "tool-flaps") && str_contains(djs_tile_title_markup("tree", "IT"), ">it/<") && djs_tile_title_markup("peg", "A <b> &amp; B") === "A &lt;b&gt; &amp; B");
check("Anzahl: Tafel auf Fallblaettern, sonst die Zahl", str_contains(djs_tile_count_markup("board", 52, DJS_TOOL_KIND_TOOL), '<i>5</i><i>2</i>') && djs_tile_count_markup("peg", 52, DJS_TOOL_KIND_TOOL) === "52");

// --- Messgeraet, Werte der Karten -----------------------------------------------------------------
foreach ([0 => 4, 1 => 4, 4 => 4, 5 => 8, 8 => 8, 9 => 20, 21 => 40, 100 => 100, 558 => 600, 601 => 800, 801 => 1000, 1001 => 2000] as $max => $end) {
    check("Skala bis $max", djs_tile_scale($max) === $end, (string) djs_tile_scale($max));
}
for ($max = 0; $max <= 3000; $max++) {
    $end = djs_tile_scale($max);
    if ($end < $max || $end % 4 !== 0 || ($max > 4 && $end > 2.5 * $max)) {
        check("Skala reicht fuer $max, mit ganzer Zahl in der Mitte und nicht viel zu weit", false, (string) $end);
    }
}
check("Werte: Anteil, Fuellung, Laempchen", djs_tile_vars("element", 558, 558) === "; --share: 100%" && djs_tile_vars("comb", 558, 558) === "; --part: 1" && djs_tile_vars("binder", 0, 558) === "; --part: 0" && djs_tile_vars("rack", 558, 558) === "; --lamps: " . DJS_TILE_LAMPS);
check("Serverschrank: mindestens ein Laempchen", djs_tile_vars("rack", 1, 9000) === "; --lamps: 1");
check("Messgeraet: Die Anzahl steht neben dem Zeiger", str_ends_with(djs_tile_vars("gauge", 6, 558), "--side: 1") && str_ends_with(djs_tile_vars("gauge", 558, 558), "--side: -1"));
check("Messgeraet: Mitte der Skala ist ein Viertel", str_starts_with(djs_tile_vars("gauge", 150, 558), "; --part: 0.5;"), djs_tile_vars("gauge", 150, 558));
foreach (array_diff(array_keys(DJS_TILE_STYLES), ["element", "binder", "comb", "gauge", "rack"]) as $style) {
    check("$style: keine Werte an der Karte", djs_tile_vars($style, 52, 558) === "");
}
foreach (array_keys(DJS_TILE_STYLES) as $style) {
    $figure = djs_tile_figure_markup($style, "<span>bolt</span>", 558);
    check("$style: Figur " . (in_array($style, ["peg", "disk", "rack", "gauge"], true) ? "fuer Vorleser verborgen" : "gibt es keine"), in_array($style, ["peg", "disk", "rack", "gauge"], true) ? str_starts_with($figure, '<span class="tool-area-card__figure" aria-hidden="true">') : $figure === "", $figure);
}
check("Messgeraet: Skala beschriftet", str_contains(djs_tile_figure_markup("gauge", "", 558), ">150</text>") && str_contains(djs_tile_figure_markup("gauge", "", 3000), ">4.000</text>"));

// --- Inhalt ---------------------------------------------------------------------------------------
$names = ["w" => "Webseite", "oe" => "Ökologie", "o" => "Optik", "z" => "Zeit", "d" => "3D-Drucker", "a" => "Auto", "ue" => "Übungen", "e" => "elektro", "er" => "Erde"];
$order = djs_tile_alphabet($names);
check("Inhalt: Ziffern zuerst, dann von A bis Z, Umlaute beim Grundbuchstaben", $order === ["d", "a", "e", "er", "oe", "o", "ue", "w", "z"], implode(" ", $order));
$initials = djs_tile_initials(array_replace(array_fill_keys($order, null), $names));
check("Inhalt: jeder Anfangsbuchstabe einmal", $initials === ["d" => "3", "a" => "A", "e" => "E", "er" => "", "oe" => "O", "o" => "", "ue" => "U", "w" => "W", "z" => "Z"], json_encode($initials));
check("Inhalt ohne Bereiche", djs_tile_alphabet([]) === [] && djs_tile_initials([]) === []);

// --- Anzahl mit Einheit ---------------------------------------------------------------------------
check("Einheit: Mehrzahl, Einzahl, Tabellen", str_contains(djs_tile_unit_markup("stage", 52, DJS_TOOL_KIND_TOOL), ">Tools<") && str_contains(djs_tile_unit_markup("stage", 1, DJS_TOOL_KIND_TOOL), ">Tool<")
    && str_contains(djs_tile_unit_markup("wide", 2, DJS_TOOL_KIND_DATA), ">Tables<") && str_contains(djs_tile_unit_markup("wide", 1, DJS_TOOL_KIND_DATA), ">Table<"));
check("Einheit: nicht im bisherigen Aufbau", djs_tile_unit_markup("classic", 52, DJS_TOOL_KIND_TOOL) === "");

// --- Markup der Tool-Karten -----------------------------------------------------------------------
$data = ["icon" => "bolt<b>", "place" => "Strom & <i>", "symbol" => "S<", "number" => 7];
foreach (array_keys(DJS_TILE_STYLES) as $style) {
    $markup   = djs_tile_tool_markup($style, $data);
    $expected = in_array($style, ["stage", "tab", "key", "tree", "wide", "element", "gauge", "comb"], true);
    check("$style: " . ($expected ? "Markup" : "nichts") . " an der Tool-Karte", ($markup !== "") === $expected, $markup);
    if ($expected) {
        check("$style: fuer Vorleser verborgen und maskiert", str_contains($markup, 'aria-hidden="true"') && !preg_match("~<(?:b|i|<)~", $markup), $markup);
    }
}
check("Element ohne Kuerzel: nichts", djs_tile_tool_markup("element", ["symbol" => ""] + $data) === "");
check("Reiter ohne Ort: nichts", djs_tile_tool_markup("tab", []) === "" && djs_tile_tool_markup("tree", []) === "");

// --- Karten mit festem Farbschema -------------------------------------------------------------------
$schemes = ["pins" => ["dark", "dark"], "board" => ["dark", "dark"], "disk" => ["light", "light"], "binder" => ["light", ""]];
foreach (array_keys(DJS_TILE_STYLES) as $style) {
    foreach ([false, true] as $tool) {
        $scheme = $schemes[$style][(int) $tool] ?? "";
        check("$style: Farbschema der Karte eines " . ($tool ? "Tools" : "Bereichs"), djs_tile_scheme($style, $tool) === ($scheme === "" ? "" : ' data-theme="wallstreet-' . $scheme . '"'));
    }
}

// --- Bereichskarte: Ebene des Titels ---------------------------------------------------------------
$card = static function (array $args): string {
    ob_start();
    include dirname(__DIR__) . "/template-parts/tool/area-card.php";
    return (string) ob_get_clean();
};
$tool = ["kind" => DJS_TOOL_KIND_TOOL, "title" => "Kabel", "url" => "https://example.test/kabel/", "text" => "", "icon" => "", "in_menu" => false];
$area = ["name" => "Netzwerk", "slug" => "netzwerk", "desc" => "", "icon" => "lan", "subs" => ["LAN"], "tools" => array_fill(0, 6, $tool)];
foreach (array_keys(DJS_TILE_STYLES) as $style) {
    foreach ([[2, 2], [3, 3], [null, 3], [7, 3], ["2", 2]] as [$level, $expected]) {
        $html  = $card(["area" => $area, "index" => 0, "total" => 1, "max" => 6, "subs" => true, "tile" => $style] + ($level === null ? [] : ["level" => $level]));
        $tags  = preg_match_all('~<(h[1-6]) class="tool-area-card__title">.*?</\1>~s', $html, $m) ? $m[1] : [];
        check("$style: Titel mit level " . var_export($level, true) . " ist h$expected", $tags === ["h$expected"], implode(",", $tags) ?: substr($html, 0, 200));
    }
}

// --- Bereichskarte mit Eintraegen von "Fehler und Loesungen" ------------------------------------------
$entries = [["kind" => DJS_TILE_KIND_ENTRY, "title" => "Titel <b>", "url" => "https://example.test/1/", "text" => "Loesung <i>", "lead" => "Merkmal <i>", "icon" => "", "badge" => "0x<wbr>709"]];
$entries = array_merge($entries, array_fill(0, 5, ["badge" => "", "lead" => "", "text" => ""] + $entries[0]));
check("Eintraege: Bezeichnung und Rest", djs_tile_kind_label(DJS_TILE_KIND_ENTRY) === "Entries" && djs_tile_rest_label(DJS_TILE_KIND_ENTRY, 1) === "1 more entry" && djs_tile_rest_label(DJS_TILE_KIND_ENTRY, 3) === "3 more entries");
check("Tools und Tabellen: Bezeichnung und Rest", djs_tile_rest_label(DJS_TOOL_KIND_TOOL, 2) === "2 more tools" && djs_tile_rest_label(DJS_TOOL_KIND_DATA, 1) === "1 more table");
foreach (array_keys(DJS_TILE_STYLES) as $style) {
    $make  = static fn(int $texts): string => $card(["area" => ["tools" => $entries] + $area, "index" => 0, "total" => 1, "max" => 6, "subs" => true, "tile" => $style, "level" => 2, "limit" => 3, "texts" => $texts]);
    $html  = [$make(0), $make(1), $make(2)];
    $list  = str_contains($html[0], "tool-area-card__list");
    $count = static fn(string $needle): array => array_map(static fn(string $one): int => substr_count($one, $needle), $html);
    check("$style: Kennung vor dem Titel, nur wo es eine gibt", $count('<code class="tool-area-card__badge">0x<wbr>709</code><a ') === ($list ? [1, 1, 1] : [0, 0, 0]), implode(",", $count("tool-area-card__badge")));
    check("$style: ganze Kurztexte auf Wunsch, auch zwei", $count("tool-area-card__text--full") === ($list ? [0, 1, 2] : [0, 0, 0]), implode(",", $count("tool-area-card__text--full")));
    check("$style: Merkmal vor der Loesung", !$list || strpos($html[2], "Merkmal") < strpos($html[2], ">Loesung"));
    check("$style: Texte der Eintraege maskiert", !preg_match("~(?:Titel <b|(?:Loesung|Merkmal) <i)>~", implode("", $html)));
    check("$style: zaehlt Eintraege, keine Tools", !preg_match("~\\bTools?\\b~", strip_tags($html[0])), strip_tags($html[0]));
}

echo $failed ? "$failed fehlgeschlagen, $passed bestanden\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
