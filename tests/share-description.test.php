<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : share-description.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Beschreibung geteilter Links (functions/theme/share_description.php), ohne WordPress:
 * php tests/share-description.test.php
 *   - eine nackte Adresse, der blosse Titel oder nichts: es gilt die Meta-Beschreibung des Themes
 *   - ein guter Text, ein eigener Textauszug, ein Passwort und die Startseite: es bleibt, wie es ist
 *   - Plugin "OG" (Facebook, X, schema.org), Jetpack und das Schema-Plugin bekommen denselben Text
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");

final class WP_Post {
    public int $ID = 0;
    public string $post_title = "";
    public string $post_excerpt = "";
    public string $post_password = "";
    public function __construct(array $data) {
        foreach ($data as $key => $value) {
            $this->$key = $value;
        }
    }
}
$filter = [];
$page = ["post" => null, "front" => false, "loop" => 0, "locale" => "de_DE", "meta" => "", "calls" => 0];
function add_filter(string $name, callable $call, int $priority = 10): void { global $filter; $filter[$name] = [$call, $priority]; }
function is_singular(): bool { return $GLOBALS["page"]["post"] !== null; }
function is_front_page(): bool { return $GLOBALS["page"]["front"]; }
function get_queried_object(): ?WP_Post { return $GLOBALS["page"]["post"]; }
function get_queried_object_id(): int { return $GLOBALS["page"]["post"]->ID ?? 0; }
function get_the_ID(): int { return $GLOBALS["page"]["loop"] ?: get_queried_object_id(); }
function has_excerpt(WP_Post $post): bool { return $post->post_excerpt !== ""; }
function post_password_required(WP_Post $post): bool { return $post->post_password !== ""; }
function get_the_title(WP_Post $post): string { return $post->post_title; }
function get_locale(): string { return $GLOBALS["page"]["locale"]; }
function wp_strip_all_tags(string $text): string { return trim(strip_tags($text)); }
function djs_meta_description(): string { $GLOBALS["page"]["calls"]++; return $GLOBALS["page"]["meta"]; }

require dirname(__DIR__) . "/functions/theme/share_description.php";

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

$id = 0;
$show = static function (array $post = [], string $meta = "Text des Themes.") use (&$id): void {
    global $page;
    $page = ["post" => new WP_Post($post + ["ID" => ++$id, "post_title" => "Proteste im Iran &#8211; Teil 1"]), "front" => false, "loop" => 0, "locale" => "de_DE", "meta" => $meta, "calls" => 0];
};
$address = "https://www.youtube.com/watch?v=AbCdEfGhIjK";

foreach (["nackte Adresse" => $address, "Adresse mit Bildunterschrift" => $address . " Die Anstalt", "Adresse in der Mitte" => "Teil 1 " . $address . " Teil 2",
    "blosser Titel" => "Proteste im Iran – Teil 1", "Titel mit Kuerzeln und Leerraum" => " Proteste im Iran  &#8211; Teil 1 ", "nichts" => ""] as $name => $given) {
    $show();
    check("Ersetzt: $name", djs_share_post_description($given), "Text des Themes.");
}
foreach (["guter Text" => "Ein ganzer Satz.", "Text mit Titel darin" => "Proteste im Iran – Teil 1 und mehr"] as $name => $given) {
    $show();
    check("Bleibt: $name", [djs_share_post_description($given), $GLOBALS["page"]["calls"]], [$given, 0]);
}
$show(["post_excerpt" => "Siehe " . $address]);
check("Bleibt: eigener Textauszug, auch mit Adresse", djs_share_post_description("Siehe " . $address), "Siehe " . $address);
$show(["post_password" => "geheim"]);
check("Bleibt: Passwort", djs_share_post_description(""), "");
$show();
$page["front"] = true;
check("Bleibt: Startseite", djs_share_post_description($address), $address);
$page["post"] = null;
$page["front"] = false;
check("Bleibt: keine Einzelseite", djs_share_post_description($address), $address);
$show([], "");
check("Nichts Eigenes: der Text des Plugins", djs_share_post_description($address), $address);
$show([], "Mehr dazu: " . $address);
check("Auch der eigene Text ohne Adresse", djs_share_post_description($address), "Mehr dazu:");

$show();
$og = $filter["og_array"][0](["og" => ["title" => "x", "description" => $address], "twitter" => ["description" => $address . " Die Anstalt"], "schema" => ["image" => "y"], "article" => ["tag" => []]]);
check("OG: Facebook und X, sonst nichts", $og, ["og" => ["title" => "x", "description" => "Text des Themes."], "twitter" => ["description" => "Text des Themes."], "schema" => ["image" => "y"], "article" => ["tag" => []]]);
check("OG: der Text entsteht einmal", $page["calls"], 1);
$page["locale"] = "en_US";
$page["meta"] = "Text of the theme.";
check("Weitere Sprache: ihr eigener Text", djs_share_post_description($address), "Text of the theme.");
check("OG: nach dem Plugin fuer weitere Sprachen (20)", $filter["og_array"][1] > 20 && $filter["saswp_the_excerpt"][1] > 20, true);
check("OG: kein Feld", $filter["og_array"][0](null), null);
$show();
check("Jetpack", $filter["jetpack_open_graph_tags"][0](["og:description" => $address, "og:title" => "x"]), ["og:description" => "Text des Themes.", "og:title" => "x"]);
check("Schema-Plugin", $filter["saswp_the_excerpt"][0]($address), "Text des Themes.");
$page["loop"] = 9999;
check("Schema-Plugin: ein anderer Beitrag in einer Liste", $filter["saswp_the_excerpt"][0]($address), $address);

echo "$passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
