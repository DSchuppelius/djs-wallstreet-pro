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
 *   - dieselben Kurzbuchstaben und Namen der Anbieter in media.php und media.js
 *   - Abendprogramm: nur Sendungen, die lang genug sind und sich hier abspielen lassen
 *   - Arten: ohne und mit dem Plugin, das sie kennt
 *   - Filmtipps: jede Reihe der Plakatwand voll, Gruppen, Schrift der Plakate
 *   - Musik: Regale, Kisten, Namen und Zeilen der Platten
 *   - Sammlungen: eigene Seite, Link nur zur selben Art, Stationen in den Brotkruemeln, Angaben fuer media.js
 *   - Merken: Schluessel in Kurzform; Zitate: Filme nach Zahl, alle unter einem Thema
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
function wp_parse_url(string $url, int $part = -1) {
    return parse_url($url, $part);
}
function wp_strip_all_tags(string $text, bool $breaks = false): string {
    return trim(strip_tags($text));
}
function djs_trim_description(string $text): string {
    return $text;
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
function wp_date(string $format, int $time): string {
    return gmdate($format, $time);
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
    return array_values(array_filter($GLOBALS["all"], static fn(array $entry): bool => $entry["state"] !== "gone"));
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
function djs_media_hub(): array {
    return [];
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
check("Laufzeit, am Zeilenende ohne Umbruch", array_map(static fn(int $s): string => djs_media_length(["seconds" => $s]), [0, 35, 60, 2640, 5400]), ["", "35\u{00A0}s", "1\u{00A0}min", "44\u{00A0}min", "1\u{00A0}h\u{00A0}30\u{00A0}min"]);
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
    "t" => "A & B", "d" => "Text", "u" => "https://eigene.example/mediathek/film-1/", "a" => "44\u{00A0}min", "s" => "Erde", "h" => "", "i" => "public", "w" => "Terra X Klima",
    "k" => "1:1", "g" => "erde", "c" => 0, "m" => 44, "o" => "Terra X (ZDF)", "r" => "Terra X", "e" => "2027-03-12",
]);
check("Vorschlag: Aufnahmen gekennzeichnet, ohne Thema unter Sonstige", [djs_media_suggestion($entry(2, ["kind" => "sound"]))["y"], djs_media_suggestion($entry(2, ["area" => null]))["s"]], [1, "Other"]);
check("Vorschlag: Thema als Text, nicht als HTML", djs_media_suggestion($entry(1, ["area" => ["name" => "Erde &amp; Klima"] + $topics["erde"]]))["s"], "Erde & Klima");
check("Schlagwoerter", djs_media_keywords($entry(1)), ["Erde", "Terra X", "Klima", "Wetter"]);

// media.js liest die Kurzbuchstaben als item.<x>: Was es liest, muss geliefert werden
$js = (string) file_get_contents(dirname(__DIR__) . "/assets/js/media.js");
preg_match_all("~\bitem\.([a-z])\b~", $js, $read);
// y (Aufnahme) und x (Art ausserhalb der Sendungen) fehlen bei Sendungen, p (Player) ohne einen, den es hier gibt, und q
// (Teile) bei einem einzelnen Video
check("Kurzbuchstaben: media.js liest nur, was es gibt", array_values(array_diff(array_unique($read[1]), array_keys($hint), ["y", "x", "p", "q"])), []);

/* ---------- Abendprogramm ---------- */

$play = ["play" => "https://www.youtube-nocookie.com/embed/AlqIma2Ag60"];
check("Abendprogramm: die Vorschlagsliste nennt den Player", djs_media_suggestion($entry(1, $play))["p"] ?? "", $play["play"]);
check("Abendprogramm: nicht ohne Player, nicht verschwunden oder gesperrt, nicht zu kurz oder ohne Laufzeit, keine Aufnahme", array_map(static fn(array $extra): bool => isset(djs_media_suggestion($entry(1, $extra + $play))["p"]), [
    ["play" => ""], ["state" => "gone"], ["state" => "locked"], ["seconds" => 0], ["seconds" => 7 * 60], ["kind" => "sound"], ["seconds" => 8 * 60], ["state" => "unknown"],
]), [false, false, false, false, false, false, true, true]);
// Ein Mehrteiler: Laufzeit und Zahl der Teile, im Abendprogramm jeder Teil fuer sich
$part = static fn(string $id, int $minutes): array => ["title" => "Teil", "play" => $id === "" ? "" : "https://www.youtube-nocookie.com/embed/" . $id, "seconds" => $minutes * 60, "until" => ""];
$three = ["seconds" => 136 * 60, "parts" => [$part("AAAAAAAAAAA", 45), $part("BBBBBBBBBBB", 45), $part("CCCCCCCCCCC", 46)]] + $play;
$hint  = djs_media_suggestion($entry(1, $three));
check("Mehrteiler: Laufzeit und Zahl der Teile", [$hint["a"], $hint["m"], djs_media_parts($entry(1)), djs_media_parts($entry(1, ["parts" => [$part("x", 1)]]))], ["2\u{00A0}h\u{00A0}16\u{00A0}min · 3\u{00A0}parts", 136, "", ""]);
check("Mehrteiler: jeder Teil mit Player und eigener Laufzeit", $hint["q"], [
    ["p" => $three["parts"][0]["play"], "m" => 45, "a" => "45\u{00A0}min"], ["p" => $three["parts"][1]["play"], "m" => 45, "a" => "45\u{00A0}min"], ["p" => $three["parts"][2]["play"], "m" => 46, "a" => "46\u{00A0}min"]]);
check("Mehrteiler: nur ins Abendprogramm, wenn jeder Teil hier laeuft und seine Laufzeit bekannt ist", array_map(static fn(array $last): bool => isset(djs_media_suggestion($entry(1, ["parts" => [$part("AAAAAAAAAAA", 45), $last]] + $three))["p"]), [
    $part("BBBBBBBBBBB", 45), $part("", 45), $part("BBBBBBBBBBB", 0)]), [true, false, false]);
check("Einzelnes Video: ohne Teile", isset(djs_media_suggestion($entry(1, ["parts" => []] + $play))["q"]), false);
check("Anbieter: Name statt Domain, Unbekanntes ohne www", array_map("djs_media_player_host", ["https://www.youtube-nocookie.com/embed/x", "https://ngp.zdf.de/miniplayer/embed/?mediaID=x", "https://ngp.3sat.de/miniplayer/embed/3sat/?mediaID=x", "https://www.arte.tv/embeds/de/x", "https://www.ardmediathek.de/embed/x", "https://www.facebook.com/plugins/video.php?href=x", "https://open.spotify.com/embed/playlist/x", "https://www.example.org/x"]), ["YouTube", "ZDF", "3sat", "ARTE", "ARD", "Facebook", "Spotify", "example.org"]);
preg_match("~const HOSTS = \{([^}]+)\}~", $js, $hosts);
preg_match_all('~(?:"([^"]+)"|(\w+)): "([^"]+)"~', $hosts[1] ?? "", $pairs, PREG_SET_ORDER);
check("Anbieter: dieselben in media.js", array_column(array_map(static fn(array $pair): array => [$pair[1] ?: $pair[2], $pair[3]], $pairs), 1, 0), DJS_MEDIA_HOSTS);

/* ---------- Aufnahmen ---------- */

$wave = djs_media_wave_svg([100, 0, 250]);
check("Wellenform: ein Strich je Wert, mindestens 6, hoechstens 100 Prozent", [preg_match('~ d="([^"]+)"~', $wave, $d) ? $d[1] : "", str_contains($wave, 'viewBox="0 0 12 100"')], ["M2 0v100M6 47v6M10 0v100", true]);
check("Wellenform: ohne Werte gleich hohe Striche", substr_count(djs_media_wave_svg([]), "v40"), 44);

/* ---------- Verzeichnisse ---------- */

check("Verzeichnisse: zur Mediathek", [array_keys(djs_catalogs()), djs_catalog_of("wallstreet_media") === djs_media_pages(), djs_catalog_overview() === djs_media_pages()], [["media"], true, true]);

/* ---------- Arten ---------- */

check("Arten: mit einem Plugin ohne Arten nur Sendungen und Aufnahmen", [djs_media_has_sections(), djs_media_kind_of($entry(1)), djs_media_kind_of($entry(2, ["kind" => "sound"])), array_keys(djs_media_kind_names())], [false, "shows", "sounds", ["shows", "sounds"]]);
check("Vorschlag: Art nur ausserhalb der Sendungen", [array_key_exists("x", djs_media_suggestion($entry(1))), djs_media_suggestion($entry(2, ["kind" => "sound"]))["x"] ?? null], [false, "sounds"]);

/* ---------- Filmtipps ---------- */

// Legt die Karten und Plakate der Reihe nach in eine Wand mit $cols Spalten: Jede Karte passt in ihre Reihe, die letzte endet am Rand
$fits = static function (array $sizes, ?array $spans, int $cols): bool {
    if ($spans === null || count($spans) !== count($sizes)) {
        return false;
    }
    $at = 0;
    foreach ($sizes as $i => $size) {
        if ($spans[$i] < 1 || $at + $spans[$i] > $cols) {
            return false;
        }
        $at = ($at + $spans[$i] + $size) % $cols;
    }
    return $at === 0;
};
$broken = [];
foreach ([[9, 6, 5, 3, 2], [7, 5, 4, 3], [1], [8], [23, 30, 8, 6, 4], [2, 2, 2, 2, 2, 2, 2], [41], [9, 8, 8, 8, 5, 4]] as $sizes) {
    foreach (DJS_MEDIA_WALL_COLUMNS as $cols) {
        if (!$fits($sizes, djs_media_wall_spans($sizes, $cols), $cols)) {
            $broken[] = implode("/", $sizes) . " bei $cols";
        }
    }
}
check("Wand: jede Reihe voll, bei jeder Spaltenzahl", $broken, []);
check("Wand: Karten wachsen so wenig wie moeglich, lieber zwei ein wenig als eine viel", [djs_media_wall_spans([7], 8), djs_media_wall_spans([8], 8), djs_media_wall_spans([3, 3], 4), djs_media_wall_spans([2, 2], 4), djs_media_wall_spans([], 8)], [[1], [8], [1, 1], [2, 2], []]);

$film = static fn(int $id, string $sub, array $extra = []): array => $entry($id, $extra + [
    "section" => "films", "area" => ["slug" => "filme", "name" => "Filme", "icon" => ""], "sub" => $sub === "" ? null : ["slug" => sanitize_title($sub), "name" => $sub, "icon" => ""],
]);
$wall = djs_media_wall([$film(1, "Krimi"), $film(2, "Doku"), $film(3, "Doku"), $film(4, ""), $film(5, "Doku")]);
check("Wand: unter einem Thema trennen die Unterthemen, die groesste Gruppe zuerst", array_map(static fn(array $group): array => [$group["name"], count($group["entries"]), $group["ink"]], $wall), [["Doku", 3, 0], ["Krimi", 1, 1], ["Filme", 1, 2]]);
check("Wand: Breiten fuer jede Spaltenzahl", array_keys($wall[0]["spans"]), DJS_MEDIA_WALL_COLUMNS);
check("Wand: mehrere Themen trennen selbst, ohne Thema zuletzt", array_column(djs_media_wall([$entry(6, ["area" => null]), $entry(7, ["area" => null]), $film(1, "Krimi")]), "name"), ["Filme", "Other"]);
check("Wand: Farben nur dunkle", max(array_column(djs_media_wall(array_map(static fn(int $n): array => $film($n, "Reihe $n"), range(1, 20))), "ink")) < DJS_MEDIA_DARK_INKS, true);
check("Plakat: das laengste Wort bestimmt die Schrift, Grossbuchstaben sind breiter, lange Woerter werden getrennt", [djs_media_poster_fit("Moon"), djs_media_poster_fit("MOON"), djs_media_poster_fit("Die Entdeckung der Unendlichkeit")], ["2.48", "3.20", "6.20"]);
check("Jahr", [djs_media_year($entry(1)), djs_media_year($entry(1, ["date" => gmmktime(12, 0, 0, 6, 1, 2019)]))], ["", "2019"]);

/* ---------- Musik ---------- */

check("Platte: Nummer, Jahr oder Titel ohne die Kiste", [
    djs_media_sleeve_name("Beats 4 Critical Mass Vol.12", "Beats 4 Critical Mass"),
    djs_media_sleeve_name("Radtour Volume 3", "Touren", ["Radtour Volume 2", "Radtour Volume 3"]),
    djs_media_sleeve_name("Meine Tourenplaylist 2019", "Meine Tourenplaylist"),
    djs_media_sleeve_name("Meine Tourenplaylist von 2019", "Meine Tourenplaylists", ["Meine Tourenplaylist von 2018", "Meine Tourenplaylist von 2019", "Specials 4 Biking"]),
    djs_media_sleeve_name("Lounge 4 Biking – Sommer", "Lounge 4 Biking"),
    djs_media_sleeve_name("Abends", "Abends"),
], [["12", true, "Vol. 12"], ["3", true, "Vol. 3"], ["2019", true, "2019"], ["2019", true, "2019"], ["Sommer", false, "Sommer"], ["Abends", false, "Abends"]]);
// Aus der echten Kiste "Lounge 4 Biking" und der mit Sets: Nur wer zur Reihe gehoert, heisst nach seiner Nummer
$lounge = ["Lounge 4 Biking Special Vol.1 (Street Jungle Edition)", "Lounge 4 Biking Vol.1", "Lounge 4 Biking Vol.2"];
$sets   = ["Neelix – Mayday 2018", "Neelix – Time To Wake Up", "Zeds Dead BBC Radio 1 Essential Mix 02/03/13"];
check("Platte: Was nicht zur Reihe gehoert, behaelt seinen Titel", [
    djs_media_sleeve_name($lounge[0], "Lounge 4 Biking", $lounge),
    djs_media_sleeve_name($lounge[1], "Lounge 4 Biking", $lounge),
    djs_media_sleeve_name($sets[0], "DJ-Sets und Live", $sets),
    djs_media_sleeve_name("Radtour Volume 3", "Touren"),
    djs_media_sleeve_name("Vol. 9", "Touren"),
], [["Special Vol.1 (Street Jungle Edition)", false, "Special 1"], ["1", true, "Vol. 1"], ["Neelix – Mayday 2018", false, "Neelix – Mayday 2018"], ["Radtour Volume 3", false, "Radtour 3"], ["9", true, "Vol. 9"]]);

$record = static fn(int $id, string $area, string $sub, string $title, int $year, array $extra = []): array => $entry($id, $extra + [
    "section" => "music", "kind" => "stream", "sender" => "Spotify", "source" => "Spotify", "title" => $title, "date" => gmmktime(12, 0, 0, 6, 1, $year),
    "area" => ["slug" => sanitize_title($area), "name" => $area, "icon" => ""], "sub" => $sub === "" ? null : ["slug" => sanitize_title($sub), "name" => $sub, "icon" => ""],
]);
$shelves = djs_media_crates([
    $record(1, "Mixe", "", "Mix 1", 2024, ["kind" => "sound", "file" => "https://eigene.example/mix-1.mp3", "sender" => "", "source" => ""]),
    $record(2, "Mit dem Rad", "Touren", "Radtour Vol. 10", 2022),
    $record(3, "Mit dem Rad", "Touren", "Radtour Vol. 2", 2019),
    $record(4, "Mit dem Rad", "Intervalle", "Intervalle 2023", 2023),
    $record(5, "Mit dem Rad", "Touren", "Radtour Vol. 1", 2018),
]);
check("Kisten: groesstes Regal und groesste Kiste zuerst, Platten in natuerlicher Folge, Jahre und Dienst", array_map(static fn(array $shelf): array => [$shelf["name"], count($shelf["entries"]), array_map(static fn(array $crate): array => [$crate["name"], array_column($crate["entries"], "title"), $crate["years"], $crate["service"]], $shelf["crates"])], $shelves), [
    ["Mit dem Rad", 4, [["Touren", ["Radtour Vol. 1", "Radtour Vol. 2", "Radtour Vol. 10"], "2018–2022", "Spotify"], ["Intervalle", ["Intervalle 2023"], "2023", "Spotify"]]],
    ["Mixe", 1, [["Mixe", ["Mix 1"], "2024", ""]]],
]);
$touren = $shelves[0]["crates"][0];
$vol2   = djs_media_record($touren["entries"][1], $touren, 2);
check("Platte: Zeile, Huelle, Ruecken einer Playlist", [$vol2["line"], $vol2["big"], $vol2["spine"], $vol2["list"], $vol2["file"], $vol2["from"]], ["Playlist at Spotify · Series “Touren” · 2 of 3 · 44\u{00A0}min", "2", "Vol. 2", true, "", ""]);
$mixe = $shelves[1]["crates"][0];
$mix  = djs_media_record($mixe["entries"][0], $mixe, 1);
check("Platte: ein eigener Mix spielt die Datei", [$mix["line"], $mix["name"], $mix["list"], $mix["file"]], ["Own mix · Series “Mixe” · 1 of 1 · 44\u{00A0}min", "Mix 1", false, "https://eigene.example/mix-1.mp3"]);
check("Platte: aus dem Netzwerk mit Herkunft", djs_media_record($record(9, "Mit dem Rad", "Touren", "Vol. 9", 2020, ["blog_id" => 2, "url" => "https://my-velo.example/mediathek/vol-9/"]), $touren, 4)["from"], "my-velo.example");
$looks = array_map(static fn(int $n): array => djs_media_record($touren["entries"][0], $touren, $n), range(1, 60));
check("Platte: Ruecken ungleich hoch", [min(array_column($looks, "lift")) >= 0, max(array_column($looks, "lift")) < 14, count(array_unique(array_column($looks, "lift")))], [true, true, 14]);
// Farbe: gewuerfelt um den Farbton der Kiste, fuer dieselbe Platte immer dieselbe
$tones   = [];
$outside = [];
$pale    = [];
foreach (range(0, 359, 3) as $hue) {
    foreach (range(1, 60) as $id) {
        $tone  = djs_media_tone($hue, "1:" . $id);
        $away  = abs(($tone["hue"] - $hue + 540) % 360 - 180);
        $ok    = $away <= DJS_MEDIA_TONE_HUE && $tone["sat"] >= DJS_MEDIA_TONE_SAT[0] && $tone["sat"] <= DJS_MEDIA_TONE_SAT[1] && $tone["light"] >= DJS_MEDIA_TONE_LIGHT[0] && $tone["light"] <= DJS_MEDIA_TONE_LIGHT[1];
        $ok || $outside[] = [$hue, $id, $tone];
        djs_media_white_contrast($tone["hue"], $tone["sat"], $tone["light"]) >= DJS_MEDIA_TONE_CONTRAST || $pale[] = [$hue, $id, $tone];
        $hue === 120 && $tones[] = $tone;
    }
}
check("Plattenfarbe: bleibt in der Farbrichtung der Kiste und im Spielraum", $outside, []);
check("Plattenfarbe: weisse Schrift haelt in jedem Farbton den Kontrast", $pale, []);
check("Plattenfarbe: Weiss auf Schwarz 21, auf Weiss 1, auf reinem Rot 4", [round(djs_media_white_contrast(0, 0, 0), 2), round(djs_media_white_contrast(0, 0, 100), 2), round(djs_media_white_contrast(0, 100, 50), 2)], [21.0, 1.0, 4.0]);
// 60 Platten einer Kiste: viele verschiedene Farben statt weniger Stufen, die sich wiederholen
$count = static fn(string $part): int => count(array_unique(array_column($tones, $part)));
check("Plattenfarbe: viele Farbtoene, Saettigungen und Helligkeiten in einer Kiste", [$count("hue") >= 20, $count("sat") >= 15, $count("light") >= 6, count(array_unique(array_map("serialize", $tones))) >= 55], [true, true, true, true]);
check("Plattenfarbe: dieselbe Platte hat immer dieselbe Farbe, die naechste eine andere", [djs_media_tone(200, "1:7") === djs_media_tone(200, "1:7"), djs_media_tone(200, "1:7") === djs_media_tone(200, "1:8")], [true, false]);
check("Plattenfarbe: am Rand des Farbkreises bleibt der Farbton zwischen 0 und 359", array_filter(array_map(static fn(int $id): int => djs_media_tone(2, "1:" . $id)["hue"], range(1, 200)), static fn(int $hue): bool => $hue < 0 || $hue > 359), []);
$own = djs_media_record($touren["entries"][0], $touren, 1);
check("Platte: traegt ihre Farbe, an jedem Platz dieselbe", [array_intersect_key($own, ["hue" => 0, "sat" => 0, "light" => 0]) === djs_media_tone($touren["hue"], djs_media_key($touren["entries"][0])), count(array_unique(array_map(static fn(array $look): string => $look["hue"] . " " . $look["sat"] . " " . $look["light"], $looks)))], [true, 1]);

/* ---------- Arten mit dem Plugin ---------- */

// Erst jetzt: Bis hierher gilt ein Plugin ohne Arten (bedingte Deklaration, PHP zieht sie nicht vor)
if (!function_exists("djs_media_sections")) {
    function djs_media_sections(): array {
        return ["shows" => ["label" => "Shows", "icon" => "live_tv"], "films" => ["label" => "Film tips", "icon" => "local_movies"], "own" => ["label" => "Own videos", "icon" => "videocam"], "music" => ["label" => "Music", "icon" => "album"], "sounds" => ["label" => "Sounds", "icon" => "graphic_eq"]];
    }
    function djs_media_section_url(string $section): string {
        return "https://eigene.example/mediathek/" . $section . "/";
    }
    function djs_media_page_section(): string {
        return $GLOBALS["section"] ?? "shows";
    }
    function djs_media_in_section(string $section, string $scope = ""): array {
        return [];
    }
    function djs_media_entry_section(array $entry): string {
        return (string) ($entry["section"] ?? (($entry["kind"] ?? "") === "sound" ? "sounds" : "shows"));
    }
}
check("Arten: mit dem Plugin die des Eintrags", [djs_media_has_sections(), djs_media_kind_of($film(1, "Krimi")), djs_media_kind_of($entry(1)), array_keys(djs_media_kind_names())], [true, "films", "shows", ["shows", "films", "own", "music", "sounds"]]);
$all = [$entry(1), $film(2, "Krimi"), $record(3, "Mit dem Rad", "Touren", "Vol. 3", 2020)];
check("Arten: Sendungen ohne die anderen Arten", array_column(djs_media_shows(), "id"), [1]);
check("Arten: Vorschlag mit Art und deren Symbol", array_intersect_key(djs_media_suggestion($film(2, "Krimi")), ["x" => 1, "i" => 1]), ["i" => "local_movies", "x" => "films"]);

/* ---------- Sammlungen ---------- */

$all = [
    $record(1, "Mit dem Rad", "Beats 4 Critical Mass", "Beats 4 Critical Mass Vol.1", 2023), $record(2, "Mit dem Rad", "Beats 4 Critical Mass", "Beats 4 Critical Mass Vol.2", 2024),
    $film(3, "Krimi"), $entry(4, ["sub" => ["slug" => "meer", "name" => "Meer", "icon" => ""]]), $film(5, "", ["area" => $topics["erde"]]), $entry(6),
];
$kinds = djs_media_page_kinds();
check("Sammlung: Die Seite eines Themas zeigt die Art der meisten seiner Eintraege", $kinds, ["mitdemrad" => "music", "beats4criticalmass" => "music", "filme" => "films", "krimi" => "films", "erde" => "shows", "meer" => "shows"]);
$beats = ["slug" => "beats4criticalmass", "name" => "Beats & Mass"];
check("Sammlung: Der Name fuehrt zu ihrer Seite, dort steht er allein; zeigt das Thema eine andere Art, zu ihrem Teil auf der Seite der eigenen", [
    djs_media_collection_link($beats, "music", $kinds),
    djs_media_collection_link($beats, "music", $kinds, "beats4criticalmass"),
    djs_media_collection_link(["slug" => "erde", "name" => "Erde"], "films", $kinds),
], ['<a class="media-collection" href="https://eigene.example/mediathek/?area=beats4criticalmass">Beats &amp; Mass<span class="material-icons" aria-hidden="true">chevron_right</span></a>', "Beats &amp; Mass", '<a class="media-collection" href="https://eigene.example/mediathek/films/?area=erde">Erde<span class="material-icons" aria-hidden="true">chevron_right</span></a>']);
// "Erde" zeigt die Sendungen; auf der Seite der Filmtipps gehoert es zu ihnen und hat eine eigene Adresse
$area = static fn(): array => array_merge(array_slice($page = djs_media_area_page(["slug" => "erde", "name" => "Erde"]), 0, 2), [array_column($page["entries"], "id")]);
check("Sammlung: Die Seite eines Themas nennt nur, was sie zeigt - ohne den Filmtipp zum selben Thema", $area(), ["title" => "Media library", "url" => "https://eigene.example/mediathek/?area=erde", 0 => [4, 6]]);
check("Sammlung: ein Thema innerhalb einer Unterseite", [djs_media_collection_of([["slug" => "erde", "name" => "Erde"]], "films"), djs_media_collection_of([["slug" => "erde", "name" => "Erde"]], "shows")], ["https://eigene.example/mediathek/films/?area=erde", "https://eigene.example/mediathek/?area=erde"]);
check("Sammlung: Adresse eines Eintrags ist die seines Unterthemas, ohne Thema keine", [djs_media_collection_of([["slug" => "mitdemrad", "name" => "Mit dem Rad"], ["slug" => "beats", "name" => "Beats"]], "music"), djs_media_collection_of([["slug" => "mitdemrad", "name" => "Mit dem Rad"]], "music"), djs_media_collection_of([], "music")], ["https://eigene.example/mediathek/?area=beats", "https://eigene.example/mediathek/?area=mitdemrad", ""]);
$only = djs_media_crates(djs_media_kind_entries("music", "beats4criticalmass"));
check("Sammlung: eine Kiste mit allen Platten", [count($only), count($only[0]["crates"]), array_column($only[0]["crates"][0]["entries"], "id")], [1, 1, [1, 2]]);
// Karte und Platten fuellen jede Reihe, fuer jede Zahl und jede Spaltenzahl
$gaps = [];
foreach (DJS_MEDIA_WALL_COLUMNS as $cols) {
    foreach (range(1, 60) as $n) {
        $span = djs_media_wall_spans([$n], $cols)[0] ?? 0;
        if ($span < 1 || $span > $cols || ($span + $n) % $cols !== 0) {
            $gaps[] = [$cols, $n, $span];
        }
    }
}
check("Sammlung: jede Reihe voll, die Karte nie breiter als die Wand", $gaps, []);
$data = djs_media_record_data(["title" => 'Vol. "1" <b>', "from" => ""] + current(djs_media_records($only)));
check("Sammlung: alle Angaben einer Platte als Attribute, maskiert", [str_starts_with($data, "data-media-record "), str_contains($data, 'data-title="Vol. &quot;1&quot; &lt;b&gt;"'), str_contains($data, 'data-media="1:1"'), str_contains($data, 'data-list="1"'), preg_match_all('~ data-[a-z]+="[^"<>]*"~', $data)], [true, true, true, true, 13]);
// Was media.js beim Auflegen liest, steht darin
$js = str_replace("\r\n", "\n", (string) file_get_contents(dirname(__DIR__) . "/assets/js/media.js"));
$put = preg_match('~const put = \(record, play\) => \{(.*?)\n        \};~s', $js, $m) ? $m[1] : "";
preg_match_all('~\bdata\.([a-z]+)~', $put, $m);
check("Sammlung: media.js liest nur Angaben, die es gibt", [count($m[1]) > 8, array_values(array_filter(array_unique($m[1]), static fn(string $name): bool => !str_contains($data, " data-$name=")))], [true, []]);
check("Sammlung: dieselben Spalten in media.js", str_contains($js, "const COLUMNS = [" . implode(", ", DJS_MEDIA_WALL_COLUMNS) . "];"), true);
$all = [];

/* ---------- Titel, Adresse, Beschreibung ---------- */

// Eine Uebersicht mit Unterseite und Thema, wie sie DJS_Catalog_Pages fuer Suchmaschinen beschreibt
$pages = static fn(array $config): DJS_Catalog_Pages => new DJS_Catalog_Pages($config + [
    "type" => "MEDIA_POST_TYPE", "taxonomy" => "MEDIA_TAXONOMY", "none" => "DJS_MEDIA_NO_TOPIC", "param" => "area", "settings" => "media",
    "catalog" => static fn(): array => [$entry(1), $entry(2, ["kind" => "sound"])], "groups" => "djs_media_by_topic", "archive" => "djs_media_archive_url",
    "title" => static fn(): string => "Mediathek", "default_icon" => "djs_media_default_icon",
]);
$about = static fn(DJS_Catalog_Pages $page): array => [$page->heading(), $page->canonical(), $page->description()];
$films = ["title" => "Filmtipps", "url" => "https://eigene.example/mediathek/filmtipps/", "intro" => "", "entries" => [$entry(7), $entry(8)]];
check("Beschreibung: Eine Unterseite ohne Einleitung nennt ihre neuesten Eintraege", $about($pages(["page" => static fn(): array => $films])), ["Filmtipps", $films["url"], "Filmtipps: Film 7, Film 8"]);
check("Beschreibung: die Einleitung geht vor", $about($pages(["page" => static fn(): array => ["intro" => "<p>Gute Filme.</p>"] + $films]))[2], "Gute Filme.");
$query["area"] = "erde";
check("Beschreibung: ein Thema", $about($pages([])), ["Mediathek – Erde", "https://eigene.example/mediathek/?area=erde", "Mediathek – Erde: Film 1, Film 2"]);
check("Beschreibung: ein Thema innerhalb einer Unterseite", $about($pages(["area_page" => static fn(array $area): array => ["title" => "Geräusche", "url" => "https://eigene.example/mediathek/geraeusche/?area=" . $area["slug"], "entries" => [$entry(2)]]])), ["Geräusche – Erde", "https://eigene.example/mediathek/geraeusche/?area=erde", "Geräusche – Erde: Film 2"]);
$query = [];
$settings["media_archive_intro"] = "Alles <b>hier</b>.";
check("Beschreibung: die Uebersicht", $about($pages([])), ["Mediathek", "https://eigene.example/mediathek/", "Alles hier."]);
$settings = [];

/* ---------- Merken und Zitate ---------- */

$short = ["kind" => "sound", "seconds" => 0, "wave" => [20, 80]];
check("Laenge: kuerzer als eine halbe Sekunde, ohne Klangkurve unbekannt, bei Videos nie", [djs_media_length($entry(1, $short)), djs_media_length($entry(1, ["wave" => []] + $short)), djs_media_length($entry(1, ["kind" => "video"] + $short))], ["<\u{00A0}1\u{00A0}s", "", ""]);
check("Zeile einer Art: umbrochen wird nur nach dem Komma", djs_media_kind_note("music", [$record(1, "Mixe", "", "Mix 1", 2024), $record(2, "Mixe", "", "Mix 2", 2024, ["kind" => "sound"])]), "1\u{A0}playlist, 1\u{A0}set");

check("Merken: Schluessel je Website zusammengefasst", [djs_media_keys([$entry(12), $entry(3, ["blog_id" => 5]), $entry(13)]), djs_media_keys([])], ["1:12.13 5:3", ""]);
check("Merken: Teil von allen, %s setzt das Skript ein", djs_media_part_of(1200), "%s of 1.200");
check("Merken: Abhaken laesst sich, was man einmal ansieht", array_map("djs_media_can_be_seen", ["shows", "films", "own", "music", "sounds"]), [true, true, false, false, false]);
$quote = static fn(int $id, string $film): array => $entry($id, ["kind" => "sound", "quote" => true, "source" => $film]);
check("Zitate: Filme nach Zahl, ohne Angabe zuletzt", djs_media_quote_films([$quote(1, ""), $quote(2, "Fight Club"), $quote(3, ""), $quote(4, "Alien"), $quote(5, "Alien"), $quote(6, "Zoolander")]), ["Alien" => 2, "Fight Club" => 1, "Zoolander" => 1, "" => 2]);

// Zitate liegen in Themen nach ihrer Herkunft; die Website zeigt sie unter einem. "TV" hat auch eine Sendung und bleibt ihr Thema.
$from   = static fn(string $slug): array => ["area" => ["slug" => $slug, "name" => strtoupper($slug), "icon" => ""], "sub" => null];
$quoted = static fn(int $id, string $slug): array => $from($slug) + $quote($id, "Alien");
$one    = ["slug" => "zitate", "name" => "Quotes", "icon" => "format_quote"];
$all    = [$quoted(1, "sfx"), $quoted(2, "tv"), $entry(3, $from("tv")), $entry(4, ["kind" => "sound"] + $from("tiere")), $entry(5, ["quote" => false])];
check("Zitate: ein gemeinsames Thema, alles andere bleibt", [djs_media_shown($quoted(1, "sfx"))["area"], djs_media_shown(["sub" => ["slug" => "x"]] + $quoted(1, "sfx"))["sub"], djs_media_shown($all[4]) === $all[4], djs_media_shown($all[3]) === $all[3]], [$one, null, true, true]);
check("Zitate: Sammlungen der Geraeusche", array_map(static fn(array $group): array => [$group["name"], count($group["entries"])], djs_media_by_topic(djs_media_kind_entries("sounds"))), ["zitate" => ["Quotes", 2], "tiere" => ["TIERE", 1]]);
check("Zitate: ihre Seite zeigt Geraeusche, die Themen dahinter keine eigene mehr", djs_media_page_kinds(), ["zitate" => "sounds", "tv" => "shows", "tiere" => "sounds", "erde" => "shows"]);
check("Zitate: Thema auf der Seite eines Zitats und Vorschlag der Suche", [djs_media_path(1), djs_media_collection_of(djs_media_path(1), "sounds"), djs_media_suggestion(djs_media_pages()->entry(1))["s"]], [[$one], "https://eigene.example/mediathek/?area=zitate", "Quotes"]);
$opened = static function (string $slug) use ($pages): array {
    $GLOBALS["query"]["area"] = $slug;
    $page = $pages(["catalog" => "djs_media_catalog", "shown" => "djs_media_shown", "moved" => "djs_media_moved_topic"]);
    return [$page->area()["slug"] ?? null, $page->heading(), $page->canonical()];
};
check("Zitate: fruehere Adressen zeigen das gemeinsame Thema, ein Thema mit anderen Eintraegen bleibt, Unbekanntes zaehlt nicht", array_column(array_map($opened, ["zitate", "sfx", "tv", "tiere", "gibtsnicht"]), 0), ["zitate", "zitate", "tv", "tiere", null]);
check("Zitate: Titel und Canonical einer frueheren Adresse", $opened("sfx"), ["zitate", "Mediathek – Quotes", "https://eigene.example/mediathek/?area=zitate"]);
check("Zitate: fuer Programme ein Eintrag (llms.txt)", array_column($pages(["catalog" => "djs_media_catalog", "shown" => "djs_media_shown", "about" => ""])->outline(), 2, 0), ["Mediathek" => "", "Quotes" => "2 entries", "TV" => "1 entry", "TIERE" => "1 entry", "Erde" => "1 entry"]);
$all = $query = [];

/* ---------- Passt dazu ---------- */

$ids = static fn(array $entries): array => array_column($entries, "id");
check("Passt dazu: das Thema zuerst, dann die uebrigen der Art, nie doppelt und nie der Eintrag selbst", $ids(djs_media_fill_up([$film(2, ""), $film(3, "")], [$film(1, ""), $film(2, ""), $film(4, ""), $film(5, "")], 1)), [2, 3, 4, 5]);
check("Passt dazu: nur Anzahlen, die volle Reihen ergeben", array_map(static fn(int $n): int => count(djs_media_full_rows(array_fill(0, $n, []), 6)), range(0, 8)), [0, 1, 2, 3, 4, 4, 6, 6, 6]);
check("Passt dazu: Filmbilder hoechstens vier", count(djs_media_full_rows(array_fill(0, 9, []), 4)), 4);
$groups = djs_media_film_groups([$film(1, "Krimi"), $film(2, "Doku"), $film(3, "Doku")]);
check("Passt dazu: ein Plakat traegt Gruppe und Farbe der Wand", [djs_media_film_group($groups, $film(1, "Krimi"))["name"], djs_media_film_group($groups, $film(1, "Krimi"))["ink"], djs_media_film_group($groups, $film(9, "Krimi"))["ink"]], ["Krimi", 1, 0]);
$touren_key = djs_media_key($touren["entries"][1]);
$disc = djs_media_records($shelves, [$touren_key]);
check("Passt dazu: eine Platte sieht aus wie in ihrer Kiste", [array_keys($disc), $disc[$touren_key]["big"], $disc[$touren_key] === djs_media_records($shelves)[$touren_key], count(djs_media_records($shelves))], [[$touren_key], "2", true, 5]);

// Spalten der Wand: je Zahl eine Regel im Stylesheet
$css = (string) file_get_contents(dirname(__DIR__) . "/src/css/media.css");
check("Wand: je Spaltenzahl Raster und Kartenbreite im Stylesheet", array_values(array_filter(DJS_MEDIA_WALL_COLUMNS, static fn(int $cols): bool => !str_contains($css, "--cols: $cols;") || !str_contains($css, "span var(--s$cols, 1)"))), []);

// Plakate: Der Browser trennt erst ab der Laenge, fuer die das Theme die Schrift kleiner rechnet
$poster = preg_match('~\n    \.media-poster__title \{([^}]*)\}~', $css, $m) ? $m[1] : "";
check("Plakat: getrennt wird erst ab DJS_MEDIA_POSTER_SPLIT Zeichen, wie in der Schriftberechnung", [str_contains($poster, "hyphenate-limit-chars: " . DJS_MEDIA_POSTER_SPLIT . " "), djs_media_poster_fit(str_repeat("a", DJS_MEDIA_POSTER_SPLIT - 1)) === number_format((DJS_MEDIA_POSTER_SPLIT - 1) * 0.62, 2, ".", "")], [true, true]);

// Farben: so viele im Stylesheet, wie das Theme vergibt
check("Farben: je Nummer eine Klasse im Stylesheet", array_values(array_filter(range(0, DJS_MEDIA_INKS - 1), static fn(int $n): bool => !preg_match("~\.media-ink-$n\b~", $css))), []);

// Passt dazu: Telefon zwei, Tablet drei (bei vier Eintraegen vier), breit sechs Spalten - jede Anzahl fuellt ihre Reihen
$block = (string) strstr((string) strstr($css, ".media-mates {"), "/* Sendung:", true);
check("Passt dazu: Spalten je Anzahl im Stylesheet", [preg_match_all('~--cols: (\d);~', $block, $m), $m[1], array_filter(DJS_MEDIA_MATES, static fn(int $n): bool => $n > 3 && !str_contains($block, 'data-count="' . $n . '"'))], [4, ["2", "3", "4", "6"], []]);

// Standbilder: Das Video liegt ueber seinem Feld. Im Raster zaehlt WebKit sonst seine eigene Hoehe zur Zeile (leere Flaeche)
$pic = preg_match('~\n    \.media-frame__pic \{([^}]*)\}~', $css, $m) ? $m[1] : "";
$video = preg_match('~\n    \.media-frame__pic > video \{([^}]*)\}~', $css, $m) ? $m[1] : "";
check("Filmstreifen: das Standbild zaehlt nicht zur Hoehe der Zeile", [str_contains($pic, "position: relative;"), str_contains($pic, "aspect-ratio: 16 / 9;"), str_contains($video, "position: absolute;"), str_contains($video, "inset: 0;")], [true, true, true, true]);

// Huelle: Ein langer Sendername bricht um statt die Laufzeit hinauszuschieben, der Fuss ist immer die dritte Reihe
$rule = static fn(string $selector): string => preg_match('~\n    ' . preg_quote($selector, "~") . ' \{([^}]*)\}~', $css, $m) ? $m[1] : "";
check("Huelle: Sender und Laufzeit bleiben innerhalb, auch ohne Laufzeit auf derselben Hoehe", [
    str_contains($rule(".media-front"), "grid-template-columns: minmax(0, 1fr);"), str_contains($rule(".media-front__foot"), "grid-row: 3;"), str_contains($rule(".media-front__foot"), "flex-wrap: wrap;"),
    str_contains($rule(".media-front__foot > span"), "flex: 1 1 min-content;"), str_contains($rule(".media-front__foot > span"), "min-width: 0;"),
], [true, true, true, true, true]);

// Trennung: WebKit kennt hyphenate-limit-chars nicht, nur die beiden Seiten einzeln
check("Trennung: jede Grenze gilt auch in WebKit", [
    preg_match_all('~hyphenate-limit-chars: \d+ (\d) \1;~', $css) > 0,
    preg_match_all('~hyphenate-limit-chars: ~', $css) - preg_match_all('~hyphenate-limit-chars: \d+ (\d) (\d);\s+-webkit-hyphenate-limit-before: \1;\s+-webkit-hyphenate-limit-after: \2;~', $css),
], [true, 0]);

// Kisten: Jede Platte bleibt zu sehen. Die Kiste waechst mit ihrer Zahl (--n aus der Vorlage), was nicht in eine Reihe
// passt, steht in der naechsten; seitlich scrollt nichts (die Leiste laege unter der Front, das Mausrad bewegt sie nicht)
$row = preg_match('~\n    \.media-crate__row \{([^}]*)\}~', $css, $m) ? $m[1] : "";
$box = preg_match('~\n    \.media-crate \{([^}]*)\}~', $css, $m) ? $m[1] : "";
check("Kisten: Neben einer hoeheren Kiste steht die Front trotzdem unten", str_contains($row, "flex: 1 0 auto;"), true);
check("Kisten: Reihen brechen um statt zu scrollen, die Kiste waechst mit ihren Platten", [
    str_contains($row, "flex-wrap: wrap;"), str_contains($row, "overflow"), str_contains($row, "height: 8"), str_contains($box, "var(--n, 1)"),
    str_contains((string) file_get_contents(dirname(__DIR__) . "/template-parts/media/crates.php"), ';--n:<?php echo count($crate["entries"]); ?>'),
], [true, false, false, true, true]);

echo "media: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
