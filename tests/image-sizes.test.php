<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : image-sizes.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/image-sizes.test.php
 *   - djs_missing_image_sizes: welche zusaetzlichen Fassungen ein Bild bekommt (Slider, Kacheln),
 *     nicht groesser als das Bild, nicht neben einer Groesse im selben Format
 *   - djs_make_image_sizes: erzeugt, traegt ein, Sperre bei Fehlschlag oder Teilerfolg
 *   - djs_ensure_image_sizes: im Zeitbudget sofort, darueber in die Warteschlange fuer WP-Cron
 *   - djs_process_image_sizes_queue: arbeitet die Warteschlange ab
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
define("DAY_IN_SECONDS", 86400);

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

// WordPress, so weit der Baustein es braucht
$GLOBALS["meta"] = $GLOBALS["transients"] = $GLOBALS["options"] = $GLOBALS["events"] = $GLOBALS["actions"] = $GLOBALS["editor_calls"] = [];
$GLOBALS["meta_reads"] = 0;
$GLOBALS["budget"] = 1.0;
$GLOBALS["editor_fails"] = false;
$GLOBALS["editor_skips"] = [];
$datei = tempnam(sys_get_temp_dir(), "djs-bild");
function wp_get_attachment_metadata(int $id) { $GLOBALS["meta_reads"]++; return $GLOBALS["meta"][$id] ?? false; }
function wp_update_attachment_metadata(int $id, array $meta): bool { $GLOBALS["meta"][$id] = $meta; return true; }
function wp_image_matches_ratio(int $sw, int $sh, int $tw, int $th): bool { return abs($sw / $sh - $tw / $th) < 0.01; }
function get_transient(string $k) { return $GLOBALS["transients"][$k] ?? false; }
function set_transient(string $k, $v, int $dauer): bool { $GLOBALS["transients"][$k] = $v; return true; }
function delete_transient(string $k): bool { unset($GLOBALS["transients"][$k]); return true; }
function get_attached_file(int $id) { return $GLOBALS["datei"]; }
function is_wp_error($x): bool { return $x instanceof WP_Error; }
class WP_Error {}
class Editor {
    public function multi_resize(array $sizes): array {
        $GLOBALS["editor_calls"][] = array_keys($sizes);
        $made = [];
        foreach ($sizes as $name => $s) {
            if (!in_array($name, $GLOBALS["editor_skips"], true)) {
                $made[$name] = ["file" => "bild-{$s["width"]}x{$s["height"]}.jpg", "width" => $s["width"], "height" => $s["height"], "mime-type" => "image/jpeg"];
            }
        }
        return $made;
    }
}
function wp_get_image_editor(string $file) { return $GLOBALS["editor_fails"] ? new WP_Error() : new Editor(); }
function apply_filters(string $name, $wert) { return $name === "djs_image_sizes_budget" ? $GLOBALS["budget"] : $wert; }
function add_action(string $hook, $fn): void { $GLOBALS["actions"][$hook][] = $fn; }
function has_action(string $hook, $fn): bool { return in_array($fn, $GLOBALS["actions"][$hook] ?? [], true); }
function get_option(string $k, $vorgabe = false) { return $GLOBALS["options"][$k] ?? $vorgabe; }
function update_option(string $k, $wert, $autoload = null): bool { $GLOBALS["options"][$k] = $wert; return true; }
function wp_next_scheduled(string $hook) { return in_array($hook, $GLOBALS["events"], true) ? time() : false; }
function wp_schedule_single_event(int $zeit, string $hook): bool { $GLOBALS["events"][] = $hook; return true; }

require dirname(__DIR__) . "/functions/theme/theme_functions.php";

// Bild mit Metadaten wie von WordPress: Original (ggf. -scaled) und vorhandene Groessen
$bild = static function (int $w, int $h, array $groessen): array {
    $sizes = [];
    foreach ($groessen as $name => [$gw, $gh]) {
        $sizes[$name] = ["file" => "bild-{$gw}x{$gh}.jpg", "width" => $gw, "height" => $gh, "mime-type" => "image/jpeg"];
    }
    return ["width" => $w, "height" => $h, "file" => "2026/12/bild.jpg", "sizes" => $sizes];
};
$namen = static fn(array $wanted): array => array_map(static fn($n, $s) => "$n {$s["width"]}x{$s["height"]}", array_keys($wanted), $wanted);

// 1. Tabelle
foreach (djs_extra_image_sizes() as $base => $extra) {
    $breiten = $extra["widths"];
    sort($breiten);
    check("$base: Breiten aufsteigend", $extra["widths"], $breiten);
    check("$base: Name mit djs-", str_starts_with($extra["name"], "djs-"), true);
}

// 2. Welche Fassungen fehlen
$GLOBALS["meta"][1] = $bild(2560, 1441, ["port-thumb" => [550, 550], "bigport-thumb" => [1000, 1000], "medium" => [300, 169]]);
check("Kachel, grosses Querformat: 250, 350, 700", $namen(djs_missing_image_sizes(1, "port-thumb")), ["djs-port-250 250x250", "djs-port-350 350x350", "djs-port-700 700x700"]);
$GLOBALS["meta"][2] = $bild(1200, 1200, ["port-thumb" => [550, 550], "medium" => [300, 300], "post-thumb" => [733, 733], "medium_large" => [768, 768]]);
check("quadratisch: 733 liegt neben 700, 300 nicht neben 250/350", $namen(djs_missing_image_sizes(2, "port-thumb")), ["djs-port-250 250x250", "djs-port-350 350x350"]);
$GLOBALS["meta"][3] = $bild(600, 650, ["port-thumb" => [550, 550]]);
check("kleines Bild: nichts ueber seine Masse", $namen(djs_missing_image_sizes(3, "port-thumb")), ["djs-port-250 250x250", "djs-port-350 350x350"]);
$GLOBALS["meta"][4] = $bild(463, 463, ["medium" => [300, 300]]);
check("ohne die Grundgroesse: nichts", djs_missing_image_sizes(4, "port-thumb"), []);
$GLOBALS["meta"][5] = $bild(2560, 1440, ["bigbanner-thumb" => [2144, 800], "banner-thumb" => [2144, 650]]);
check("Slider: eine Zwischenstufe im Format 2144:800", $namen(djs_missing_image_sizes(5, "bigbanner-thumb")), ["djs-hero-1608 1608x600"]);
$GLOBALS["meta"][6] = $bild(2560, 1441, ["port-thumb" => [550, 550], "djs-port-250" => [250, 250], "djs-port-350" => [350, 350], "djs-port-700" => [700, 700]]);
check("alles da: nichts", djs_missing_image_sizes(6, "port-thumb"), []);
$vorher = $GLOBALS["meta_reads"];
check("Groesse ohne Eintrag: nichts", djs_missing_image_sizes(1, "index-thumb"), []);
check("Groesse ohne Eintrag: Metadaten nicht gelesen", $GLOBALS["meta_reads"], $vorher);
check("ohne Anhang: nichts", djs_missing_image_sizes(0, "port-thumb"), []);

// 3. Erzeugen im Zeitbudget
djs_ensure_image_sizes(1, "port-thumb");
check("im Budget: Editor einmal mit allen fehlenden", $GLOBALS["editor_calls"], [["djs-port-250", "djs-port-350", "djs-port-700"]]);
check("eingetragen", array_keys($GLOBALS["meta"][1]["sizes"]), ["port-thumb", "bigport-thumb", "medium", "djs-port-250", "djs-port-350", "djs-port-700"]);
check("alles entstanden: keine Sperre", $GLOBALS["transients"], []);
djs_ensure_image_sizes(1, "port-thumb");
check("danach: kein zweiter Versuch", count($GLOBALS["editor_calls"]), 1);

// 4. Teilerfolg und Fehlschlag sperren einen Tag
$GLOBALS["editor_skips"] = ["djs-port-350"];
djs_make_image_sizes(2, "port-thumb");
check("Teilerfolg: Gemachtes eingetragen", isset($GLOBALS["meta"][2]["sizes"]["djs-port-250"]), true);
check("Teilerfolg: Sperre bleibt", $GLOBALS["transients"], ["djs_image_sizes_2_port-thumb" => 1]);
djs_make_image_sizes(2, "port-thumb");
check("gesperrt: kein neuer Versuch", count($GLOBALS["editor_calls"]), 2);
$GLOBALS["editor_skips"] = [];
$GLOBALS["editor_fails"] = true;
djs_make_image_sizes(3, "port-thumb");
check("Editor-Fehler: nichts eingetragen", isset($GLOBALS["meta"][3]["sizes"]["djs-port-250"]), false);
check("Editor-Fehler: gesperrt", isset($GLOBALS["transients"]["djs_image_sizes_3_port-thumb"]), true);
$GLOBALS["editor_fails"] = false;
$GLOBALS["transients"] = [];

// 5. Budget aufgebraucht: Warteschlange fuer WP-Cron
$GLOBALS["budget"] = 0.0;
$aufrufe = count($GLOBALS["editor_calls"]);
djs_ensure_image_sizes(3, "port-thumb");
djs_ensure_image_sizes(5, "bigbanner-thumb");
djs_ensure_image_sizes(3, "port-thumb");
djs_ensure_image_sizes(6, "port-thumb"); // hat schon alles
check("ueber Budget: nichts erzeugt", count($GLOBALS["editor_calls"]), $aufrufe);
check("ueber Budget: Speichern am Ende des Aufrufs angemeldet", $GLOBALS["actions"]["shutdown"] ?? [], ["djs_save_image_sizes_queue"]);
djs_save_image_sizes_queue();
check("Warteschlange: jedes Bild einmal", $GLOBALS["options"]["djs_image_sizes_queue"] ?? null, ["3|port-thumb", "5|bigbanner-thumb"]);
check("WP-Cron-Lauf geplant", $GLOBALS["events"], ["djs_image_sizes_queue"]);
djs_queue_image_sizes(3, "port-thumb");
djs_save_image_sizes_queue();
check("erneut vorgemerkt: kein Doppel, kein zweiter Lauf", [$GLOBALS["options"]["djs_image_sizes_queue"], $GLOBALS["events"]], [["3|port-thumb", "5|bigbanner-thumb"], ["djs_image_sizes_queue"]]);
check("WP-Cron-Aufgabe angemeldet", in_array("djs_process_image_sizes_queue", $GLOBALS["actions"]["djs_image_sizes_queue"] ?? [], true), true);

// 6. WP-Cron arbeitet ab
$GLOBALS["events"] = [];
djs_process_image_sizes_queue();
check("abgearbeitet: Kachel", isset($GLOBALS["meta"][3]["sizes"]["djs-port-350"]), true);
check("abgearbeitet: Slider", $GLOBALS["meta"][5]["sizes"]["djs-hero-1608"]["height"] ?? null, 600);
check("Warteschlange leer", $GLOBALS["options"]["djs_image_sizes_queue"], []);
check("kein weiterer Lauf", $GLOBALS["events"], []);
unlink($datei);

echo "image-sizes.test.php: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
