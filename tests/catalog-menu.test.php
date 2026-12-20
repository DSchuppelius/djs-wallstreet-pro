<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : catalog-menu.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/catalog-menu.test.php
 * Fehler & Loesungen, Ratgeber und Mediathek unter einem Punkt des Hauptmenues (functions/menu/catalog_menu.php):
 * wann sie zusammenziehen, an welche Stelle, was unberuehrt bleibt - und dass die Markierung der aktuellen Seite
 * (djs_menu_trail) bis zum gemeinsamen Punkt reicht.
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

$filters  = [];
$settings = ["catalog_menu_group" => true, "catalog_menu_label" => ""];
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS["filters"][$hook][$priority] = $callback; }
function add_action($hook, $callback, $priority = 10, $args = 1) {}
function __($text, $domain = "") { return $text === "Knowledge" ? "Wissen" : $text; }
function esc_html($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8", false); }
function untrailingslashit($text): string { return rtrim((string) $text, "/"); }
function is_singular($type = ""): bool { return false; }
function is_category(): bool { return false; }
function is_tag(): bool { return false; }
function is_author(): bool { return false; }
function is_date(): bool { return false; }
function djs_is_tool_single(): bool { return false; }
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static function instance(): self { return new self(); }
    public function get(string $key) { return $GLOBALS["settings"][$key] ?? null; }
}

require __DIR__ . "/../functions/theme/class-catalog-pages.php";
require __DIR__ . "/../functions/menu/tool_menu.php";
require __DIR__ . "/../functions/menu/catalog_menu.php";

$single = null;     // Verzeichnis des gerade gezeigten Eintrags
$areas  = [];
foreach (["solution" => "loesungen", "guide" => "ratgeber", "media" => "mediathek"] as $name => $slug) {
    define(strtoupper($name) . "_T", "wallstreet_" . $name);
    $areas[$name] = new DJS_Catalog_Pages([
        "type"     => strtoupper($name) . "_T",
        "catalog"  => static fn(): array => [],
        "archive"  => static fn(string $area = ""): string => "https://a.test/$slug/",
        "hub"      => static fn(): array => ["title" => $name, "url" => "https://haupt.test/$slug/"],
        "settings" => $name,
    ]);
}
function djs_catalogs(): array { return $GLOBALS["areas"]; }
function djs_catalog_single(): ?DJS_Catalog_Pages { return $GLOBALS["single"]; }
function djs_catalog_overview(): ?DJS_Catalog_Pages { return null; }

/** Menuepunkt: "solution" = Archiv, sonst ein Link */
function item(int $id, string $what, int $parent = 0, array $classes = []): object {
    $archive = isset($GLOBALS["areas"][$what]);
    return (object) ["ID" => $id, "db_id" => $id, "menu_item_parent" => (string) $parent, "title" => $what, "classes" => $classes, "current" => false,
        "type" => $archive ? "post_type_archive" : "custom", "object" => $archive ? "wallstreet_" . $what : "custom", "object_id" => "0",
        "url" => $archive ? $GLOBALS["areas"][$what]->urls()[0] : $what];
}
/** Das Menue als Text: "Blog, Wissen(solution, guide), Termin" */
function outline(array $items, int $parent = 0): string {
    $out = [];
    foreach ($items as $item) {
        if ((int) $item->menu_item_parent === $parent) {
            $below = outline($items, (int) $item->ID);
            $out[] = $item->title . ($below !== "" ? "($below)" : "");
        }
    }
    return implode(", ", $out);
}
$args  = (object) ["theme_location" => "primary"];
$group = static fn(array $items, $for = null): array => djs_catalog_menu_group($items, $for ?? $args);

/* ---------- Zusammenziehen ---------- */

$menu = [1 => item(11, "Blog"), item(12, "solution"), item(13, "guide"), item(14, "Databox"), item(15, "Tabelle", 14), item(16, "Termin")];
$out  = $group($menu);
check("Zwei Uebersichten: ein Punkt an der Stelle der ersten", outline($out), "Blog, Wissen(solution, guide), Databox(Tabelle), Termin");
$parent = $out[1];
check("Der Punkt hat kein Ziel und ein Untermenue", [$parent->url, in_array("menu-item-has-children", $parent->classes, true)], ["#", true]);
check("Das gespeicherte Menue bleibt", [outline($menu), $menu[2]->menu_item_parent], ["Blog, solution, guide, Databox(Tabelle), Termin", "0"]);

check("Auseinander: Reihenfolge bleibt", outline($group([item(1, "guide"), item(2, "Blog"), item(3, "media"), item(4, "solution")])), "Wissen(guide, media, solution), Blog");
check("Eine allein bleibt, wie sie ist", outline($group([item(1, "Blog"), item(2, "guide")])), "Blog, guide");
check("Keine: unveraendert", outline($group([item(1, "Blog"), item(2, "Termin")])), "Blog, Termin");
check("Von Hand einsortierte bleiben dort", outline($group([item(1, "Hilfe"), item(2, "solution", 1), item(3, "guide", 1), item(4, "media")])), "Hilfe(solution, guide), media");
check("Unterpunkte einer Uebersicht ziehen mit", outline($group([item(1, "solution"), item(2, "Windows", 1), item(3, "guide")])), "Wissen(solution(Windows), guide)");
check("Als Link, eigene und gemeinsame Adresse", outline($group([item(1, "https://a.test/loesungen"), item(2, "https://haupt.test/ratgeber/"), item(3, "https://a.test/ratgeber/x/")])),
    "Wissen(https://a.test/loesungen, https://haupt.test/ratgeber/), https://a.test/ratgeber/x/");

/* ---------- Wo es nicht gilt, Beschriftung ---------- */

check("Anderes Menue (Widget)", outline($group($menu, (object) ["theme_location" => ""])), outline($menu));
check("Ohne Angabe des Platzes", outline(djs_catalog_menu_group($menu)), outline($menu));
$settings["catalog_menu_group"] = false;
check("Abgeschaltet", outline($group($menu)), outline($menu));
$settings["catalog_menu_group"] = true;
$settings["catalog_menu_label"] = " Hilfe & <b>mehr</b> ";
check("Eigene Beschriftung, maskiert", $group($menu)[1]->title, "Hilfe &amp; &lt;b&gt;mehr&lt;/b&gt;");
$settings["catalog_menu_label"] = "";

/* ---------- Markierung der aktuellen Seite ---------- */

check("Laeuft vor der Markierung", array_keys($filters["wp_nav_menu_objects"]), [20, 15]);
$marks = static function (array $items): array {
    $out = [];
    foreach ($items as $item) {
        if (array_intersect(["current-menu-item", "current-menu-parent", "current-menu-ancestor"], $item->classes)) {
            $out[] = $item->title;
        }
    }
    return $out;
};
check("Uebersicht selbst", $marks(djs_menu_trail($group([item(1, "Blog"), item(2, "solution", 0, ["current-menu-item"]), item(3, "guide")]))), ["Wissen", "solution"]);
$single = $areas["guide"];
check("Seite eines Eintrags", $marks(djs_menu_trail($group([item(1, "Blog"), item(2, "solution"), item(3, "guide")]))), ["Wissen", "guide"]);
$single = null;
check("Andere Seite", $marks(djs_menu_trail($group([item(1, "Blog", 0, ["current-menu-item"]), item(2, "solution"), item(3, "guide")]))), ["Blog"]);

/* ---------- Einstellungen ---------- */

$lies = static fn(string $file): string => str_replace("\r\n", "\n", (string) file_get_contents(__DIR__ . "/../" . $file));
foreach (["catalog_menu_group", "catalog_menu_label"] as $key) {
    check("$key: Vorgabe im Setup und Feld im Customizer", [str_contains($lies("theme_setup_data.php"), "\"$key\" =>"), str_contains($lies("functions/customizer/childs/customizer-global.php"), "\"$key\"")], [true, true]);
}

echo $failed === 0 ? "catalog-menu: $passed Pruefungen bestanden\n" : "catalog-menu: $failed Fehler, $passed bestanden\n";
exit($failed === 0 ? 0 : 1);
