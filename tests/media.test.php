<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : media.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer functions/theme/media.php ohne WordPress (die benutzten Funktionen von WordPress und des
 * Post-Types-Plugins sind unten nachgebildet): php tests/media.test.php
 *   - Ansicht aus Adresse und Einstellung, Adressen, was der Kopf anbietet
 *   - Angaben: Laufzeit, Sender, Frist, Farbe, Kreise - alles Fremde maskiert
 *   - Regal: Reihenfolge der Bretter, Verschwundenes nur gezaehlt, Masse der Ruecken
 *   - Katalog: Saeulen decken jede Laufzeit genau einmal ab, media.js liest dieselben Grenzen
 *   - Aufnahmen: eigene Seite, Wellenform
 *   - dieselben Kurzbuchstaben in djs_media_suggestion() und media.js
 */

PHP_SAPI === "cli" || exit;
define("ABSPATH", __DIR__ . "/");
define("MEDIA_POST_TYPE", "wallstreet_media");
define("MEDIA_TAXONOMY", "wallstreet_media_topic");
const DJS_MEDIA_NO_TOPIC = "sonstige";

/* ---------- Nachbildungen ---------- */

$filters  = [];
$settings = [];     // Einstellungen des Plugins
$query    = [];     // Parameter der Adresse
$all      = [];     // Eintraege des Plugins
$sounds   = false;  // Seite der Aufnahmen offen

function add_action(string $hook, callable $callback, int $priority = 10, int $args = 1): void {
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
function sanitize_key(string $text): string {
    return (string) preg_replace("/[^a-z0-9_\-]/", "", strtolower($text));
}
function sanitize_title(string $text): string {
    return sanitize_key($text);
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
function get_current_blog_id(): int {
    return 1;
}
function is_post_type_archive(string $type): bool {
    return $type === MEDIA_POST_TYPE;
}
function is_tax(string $taxonomy): bool {
    return false;
}
function is_singular(string $type): bool {
    return false;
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
// Post-Types-Plugin
function djs_media_all(): array {
    return $GLOBALS["all"];
}
function djs_media_catalog(string $scope = ""): array {
    return array_values(array_filter($GLOBALS["all"], static fn(array $entry): bool => $entry["kind"] !== "sound" && $entry["state"] !== "gone"));
}
function djs_media_index(): array {
    return array_values(array_filter($GLOBALS["all"], static fn(array $entry): bool => $entry["state"] !== "gone"));
}
function djs_media_sounds(): array {
    return array_values(array_filter($GLOBALS["all"], static fn(array $entry): bool => $entry["kind"] === "sound"));
}
function djs_media_by_topic(array $entries): array {
    $groups = [];
    foreach ($entries as $entry) {
        $topic = $entry["area"] ?? ["slug" => DJS_MEDIA_NO_TOPIC, "name" => "Sonstige", "icon" => ""];
        $groups[$topic["slug"]] ??= $topic + ["entries" => []];
        $groups[$topic["slug"]]["entries"][] = $entry;
    }
    return $groups;
}
function djs_media_topic_name(array $entry): string {
    return (string) ($entry["area"]["name"] ?? "");
}
function djs_media_is_sounds_page(): bool {
    return $GLOBALS["sounds"];
}
function djs_media_sounds_url(): string {
    return "https://eigene.example/mediathek/geraeusche/";
}
function djs_media_archive_url(string $topic = ""): string {
    return "https://eigene.example/mediathek/" . ($topic === "" ? "" : "?area=" . $topic);
}
function djs_media_default_icon(): string {
    return "movie";
}
function djs_media_get(int $id, string $key): string {
    return $key === "keywords" ? "Klima, Wetter" : "";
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

$topics = ["erde" => ["slug" => "erde", "name" => "Erde", "icon" => "public"], "ton" => ["slug" => "ton", "name" => "Ton", "icon" => "graphic_eq"]];
$entry  = static fn(int $id, array $extra = []): array => $extra + [
    "id" => $id, "blog_id" => 1, "title" => "Film $id", "url" => "https://eigene.example/mediathek/film-$id/", "area" => $topics["erde"], "sub" => null,
    "kind" => "video", "state" => "ok", "seconds" => 2640, "source" => "Terra X", "sender" => "ZDF", "until" => "", "text" => "Text", "keywords" => "", "published" => "2026-01-02",
];

check("Ansicht: Vorgabe Regal", djs_media_view(), "shelf");
$settings["media_view"] = "catalog";
check("Ansicht: Einstellung", djs_media_view(), "catalog");
$query["view"] = "evening";
check("Ansicht: der Besucher waehlt", djs_media_view(), "evening");
$query["view"] = "kino";
check("Ansicht: Unbekanntes faellt auf die Einstellung", djs_media_view(), "catalog");
$settings["media_view"] = "kino";
check("Ansicht: unbekannte Einstellung faellt auf das Regal", djs_media_default_view(), "shelf");
$settings = $query = [];
check("Adressen: die Vorgabe steht nicht darin, Thema und Schalter kommen dazu", [djs_media_view_url("shelf"), djs_media_view_url("catalog", "erde", "gone")], ["https://eigene.example/mediathek/", "https://eigene.example/mediathek/?area=erde&view=catalog&gone=1"]);

check("Kopf: ohne Eintraege keine Ansichten", djs_media_views(), []);
$all = [$entry(1)];
check("Kopf: drei Ansichten, ohne Aufnahmen keine Seite dafuer", array_keys(djs_media_views()), ["shelf", "evening", "catalog"]);
$all = [$entry(1), $entry(2, ["kind" => "sound", "area" => $topics["ton"], "seconds" => 35, "source" => "", "sender" => ""])];
check("Kopf: Aufnahmen mit eigener Seite", [array_keys(djs_media_views()), djs_media_views()["sounds"][2]], [["shelf", "evening", "catalog", "sounds"], djs_media_sounds_url()]);
check("Aufnahmen: Name der Seite aus den Einstellungen, sonst die Vorgabe", [djs_media_sounds_page()["title"], (static function (): string {
    $GLOBALS["settings"]["media_sounds_title"] = " Geräusche ";
    $title = djs_media_sounds_page()["title"];
    $GLOBALS["settings"] = [];
    return $title;
})()], ["Sounds", "Geräusche"]);
check("Aufnahmen: die Uebersicht zeigt Videos", djs_media_shows_sounds(), false);
$sounds = true;
check("Aufnahmen: auf ihrer Seite", djs_media_shows_sounds(), true);
$sounds = false;

/* ---------- Angaben ---------- */

check("Minuten: gerundet, mindestens eine, ohne Angabe 0", array_map(static fn(int $s): int => djs_media_minutes(["seconds" => $s]), [0, 20, 89, 90, 2640]), [0, 1, 1, 2, 44]);
check("Laufzeit", array_map(static fn(int $s): string => djs_media_length(["seconds" => $s]), [0, 35, 60, 2640, 5400]), ["", "35 s", "1 min", "44 min", "1 h 30 min"]);
check("Sender: Reihe mit Anbieter, gleiche Namen nur einmal", array_map(static fn(array $s): string => djs_media_source(["source" => $s[0], "sender" => $s[1]]), [["Terra X", "ZDF"], ["ZDFinfo", "ZDF"], ["ZDF", "ZDF"], ["", "YouTube"], ["Terra X", ""], ["", ""]]), ["Terra X (ZDF)", "ZDFinfo", "ZDF", "YouTube", "Terra X", ""]);
check("Frist", [djs_media_until(["until" => "2027-03-12"]), djs_media_until([])], ["Available until " . djs_catalog_date("2027-03-12", true), ""]);
check("Farbe: bekannte Namen fest, andere aus ihrem Namen, immer im Rahmen", [djs_media_ink("Die Anstalt"), djs_media_ink("Irgendwer") === djs_media_ink("Irgendwer"), max(array_map(static fn(int $n): int => djs_media_ink("Sender $n"), range(1, 200))) < DJS_MEDIA_INKS], [3, true, true]);
check("Kreise: einer je Stunde, hoechstens drei", array_map(static fn(int $m): string => implode(",", preg_match_all("~--m:(\d+)~", djs_media_dial($m), $c) ? $c[1] : []), [0, 44, 60, 95, 400]), ["", "44", "60", "60,35", "60,60,60"]);
check("Schluessel: in allen Sprachen derselbe", djs_media_key($entry(7, ["blog_id" => 3])), "3:7");

$boese = $entry(9, ["title" => 'A <b> "x"', "source" => "S & T", "url" => 'https://eigene.example/?a=1&b="']);
$front = djs_media_front($boese, "script");
check("Huelle: alles maskiert, nur erlaubte Elemente", [str_contains($front, "A &lt;b&gt; &quot;x&quot;"), str_contains($front, "S &amp; T"), str_contains($front, "<script"), str_contains($front, '<b class="media-front__title">')], [true, true, false, true]);
$spine = djs_media_spine($boese);
check("Ruecken: ein Link mit maskierter Adresse, Minuten auch fuer Screenreader", [str_contains($spine, 'href="https://eigene.example/?a=1&#038;b=%22"'), str_contains($spine, '<span class="screen-reader-text">, 44 min</span>'), str_contains($spine, "<b>")], [true, true, false]);

/* ---------- Regal ---------- */

check("Ruecken: je laenger, desto dicker, bis zwei Stunden", array_map(static fn(int $m): int => djs_media_spine_size(["title" => "x", "seconds" => $m * 60])["w"], [0, 20, 60, 120, 500]), [36, 46, 66, 96, 96]);
$all  = [
    $entry(1, ["area" => null]), $entry(2, ["area" => null]), $entry(3, ["area" => null]),
    $entry(4), $entry(5, ["state" => "gone", "seconds" => 0]),
    $entry(6, ["area" => ["slug" => "satire", "name" => "Satire", "icon" => "mood"]]), $entry(7, ["area" => ["slug" => "satire", "name" => "Satire", "icon" => "mood"]]),
    $entry(8, ["kind" => "sound", "area" => $topics["ton"]]),
];
check("Bretter: das groesste zuerst, Sonstige zuletzt, Verschwundenes nur gezaehlt, Aufnahmen nicht", array_map(static fn(array $b): array => [$b["slug"], count($b["entries"]), $b["gone"]], djs_media_boards()), [["satire", 2, 0], ["erde", 1, 1], ["sonstige", 3, 0]]);
check("Bretter: nur ein Thema", array_column(djs_media_boards("erde"), "slug"), ["erde"]);
check("Zahl und Stunden", [djs_media_count([$entry(1)]), djs_media_count(array_fill(0, 120, $entry(1))), djs_media_count([])], ["1 video, 1 hour", "120 videos, 88 hours", "0 videos"]);

/* ---------- Katalog ---------- */

check("Saeulen", array_map("djs_media_bin", [0, 1, 9, 10, 44, 60, 89, 90, 500]), [-1, 0, 0, 1, 4, 6, 6, 7, 7]);
check("Zur Wahl: die meisten zuerst, gleich viele nach dem Namen, Leeres nicht", djs_media_choices([["s" => "b"], ["s" => "a"], ["s" => ""], ["s" => "c"], ["s" => "c"]], static fn(array $e): array => [$e["s"], strtoupper($e["s"])]), ["c" => ["C", 2], "a" => ["A", 1], "b" => ["B", 1]]);

/* ---------- Suche im Header, Huelle und Programm ---------- */

$hint = djs_media_suggestion($entry(1, ["title" => "A &amp; B", "until" => "2027-03-12", "keywords" => "Klima"]));
check("Vorschlag", $hint, [
    "t" => "A & B", "d" => "Text", "u" => "https://eigene.example/mediathek/film-1/", "a" => "44 min", "s" => "Erde", "h" => "", "i" => "public", "w" => "Terra X Klima",
    "k" => "1:1", "g" => "erde", "c" => 0, "m" => 44, "o" => "Terra X (ZDF)", "r" => "Terra X", "e" => "2027-03-12",
]);
check("Vorschlag: Aufnahmen gekennzeichnet, ohne Thema unter Sonstige", [djs_media_suggestion($entry(2, ["kind" => "sound"]))["y"], djs_media_suggestion($entry(2, ["area" => null]))["s"]], [1, "Other"]);
check("Schlagwoerter", djs_media_keywords($entry(1)), ["Erde", "Terra X", "Klima", "Wetter"]);

// media.js liest die Kurzbuchstaben als item.<x>: Was es liest, muss geliefert werden
$js = (string) file_get_contents(dirname(__DIR__) . "/assets/js/media.js");
preg_match_all("~\bitem\.([a-z])\b~", $js, $read);
check("Kurzbuchstaben: media.js liest nur, was es gibt", array_values(array_diff(array_unique($read[1]), array_keys($hint), ["y"])), []);

/* ---------- Aufnahmen ---------- */

$wave = djs_media_wave_svg([100, 0, 250]);
check("Wellenform: ein Strich je Wert, mindestens 6, hoechstens 100 Prozent", [preg_match('~ d="([^"]+)"~', $wave, $d) ? $d[1] : "", str_contains($wave, 'viewBox="0 0 12 100"')], ["M2 0v100M6 47v6M10 0v100", true]);
check("Wellenform: ohne Werte gleich hohe Striche", substr_count(djs_media_wave_svg([]), "v40"), 44);

/* ---------- Verzeichnisse ---------- */

check("Verzeichnisse: zur Mediathek", [array_keys(djs_catalogs()), djs_catalog_of("wallstreet_media") === djs_media_pages(), djs_catalog_overview() === djs_media_pages()], [["media"], true, true]);

// Farben: so viele im Stylesheet, wie das Theme vergibt
$css = (string) file_get_contents(dirname(__DIR__) . "/src/css/media.css");
check("Farben: je Nummer eine Klasse im Stylesheet", array_values(array_filter(range(0, DJS_MEDIA_INKS - 1), static fn(int $n): bool => !preg_match("~\.media-ink-$n\b~", $css))), []);

echo "media: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
