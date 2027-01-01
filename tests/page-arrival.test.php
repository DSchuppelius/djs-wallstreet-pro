<?php
/*
 * Created on   : Thu Dec 31 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : page-arrival.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ankommen und Seitenwechsel (functions/theme/page_arrival.php), ohne WordPress: php tests/page-arrival.test.php
 *   - Schwesterseiten: ohne "www.", klein, ohne Doppelte, ohne die eigene Domain, nur gueltige Hostnamen,
 *     hoechstens DJS_NETWORK_HOSTS_MAX; ohne Multisite keine; der Filter kann ergaenzen.
 *   - Inline-Skript: nur wenn Ladeblende oder weicher Uebergang an sind, mit den Einstellungen als Attribute;
 *     Schwesterseiten nur mit Ladeblende (nur sie unterscheidet "Wechsel" und "von aussen").
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
$GLOBALS["multisite"] = true;
$GLOBALS["sites"] = [];
$GLOBALS["filter"] = null;
function is_multisite() { return $GLOBALS["multisite"]; }
function get_sites($args = []) { $GLOBALS["sites_args"] = $args; return array_map(static fn($d) => (object) ["domain" => $d], $GLOBALS["sites"]); }
function apply_filters($hook, $value) { return $hook === "djs_network_hosts" && $GLOBALS["filter"] ? ($GLOBALS["filter"])($value) : $value; }
function home_url($path = "") { return "https://www.Eigene.example" . $path; }
function wp_parse_url($url, $part = -1) { return parse_url($url, $part); }
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES); }
function djs_inline_script(string $name): string { return $GLOBALS["build"] ?? "/*" . $name . "*/"; }
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static array $values = [];
    public static function instance(): self { return new self(); }
    public function get(string $name) { return self::$values[$name] ?? null; }
}

require dirname(__DIR__) . "/functions/theme/page_arrival.php";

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

check("Domain: ohne www, klein", [djs_bare_host("WWW.My-Velo.net"), djs_bare_host(" example.org "), djs_bare_host("wwwx.example")], ["my-velo.net", "example.org", "wwwx.example"]);

$own = "www.eigene.example";
check("Liste: ohne die eigene, ohne www, ohne Doppelte", djs_network_hosts_clean(["eigene.example", "www.my-velo.net", "My-Velo.net", "b.example"], $own), ["my-velo.net", "b.example"]);
check("Liste: nur gueltige Hostnamen", djs_network_hosts_clean(["a.example", "b.example,c.example", 'x"y.example', "", 5, null, "-a.example", "a.example/pfad", "<script>", "ok-1.example"], $own), ["a.example", "ok-1.example"]);
check("Liste: hoechstens " . DJS_NETWORK_HOSTS_MAX, count(djs_network_hosts_clean(array_map(static fn($n) => "s$n.example", range(1, DJS_NETWORK_HOSTS_MAX + 50)), $own)), DJS_NETWORK_HOSTS_MAX);

// Ausgabe des Skripts (djs_network_hosts merkt sich die Liste je Aufruf der Seite: einmal fuellen)
$GLOBALS["sites"] = ["eigene.example", "www.my-velo.net", "schwester.example"];
$GLOBALS["filter"] = static fn(array $hosts): array => array_merge($hosts, ["en.eigene.example"]);
$out = static function (array $values): string {
    DJS_Wallstreet_Pro_Theme_Setup::$values = $values;
    ob_start();
    djs_page_arrival_script();
    return (string) ob_get_clean();
};
check("Skript: beides aus, nichts", $out([]), "");
check("Skript: Ladeblende an", $out(["page_fader_enabled" => true]), '<script data-arrival data-fader="1" data-soft="0" data-hosts="my-velo.net,schwester.example,en.eigene.example">/*arrival*/</script>' . "\n");
check("Skript: nur weicher Uebergang - ohne Schwesterseiten", $out(["page_soft_transition" => "1"]), '<script data-arrival data-fader="0" data-soft="1" data-hosts="">/*arrival*/</script>' . "\n");
check("Skript: beides an", $out(["page_fader_enabled" => "1", "page_soft_transition" => true]), '<script data-arrival data-fader="1" data-soft="1" data-hosts="my-velo.net,schwester.example,en.eigene.example">/*arrival*/</script>' . "\n");
check("Abfrage der Websites: nur lebende, begrenzt", [$GLOBALS["sites_args"]["number"] ?? 0, $GLOBALS["sites_args"]["deleted"] ?? null, $GLOBALS["sites_args"]["archived"] ?? null, $GLOBALS["sites_args"]["spam"] ?? null], [DJS_NETWORK_HOSTS_MAX + 1, 0, 0, 0]);
$GLOBALS["build"] = "";
check("Skript: ohne Build nichts (kein leeres Skript, die Blende bleibt ohne .js unsichtbar)", $out(["page_fader_enabled" => true]), "");

$quelle = (string) file_get_contents(dirname(__DIR__) . "/functions/theme/page_arrival.php");
check("Ohne Multisite keine Abfrage", (bool) preg_match('/if \(is_multisite\(\)\) \{\s+foreach \(get_sites\(/', $quelle), true);
$kopf = (string) file_get_contents(dirname(__DIR__) . "/header.php");
check("header.php: Skript vor der Blende", strpos($kopf, "djs_page_arrival_script();") !== false && strpos($kopf, "djs_page_arrival_script();") < strpos($kopf, 'get_template_part("template-parts/global/header/page", "fader")'), true);
check("page-fader.php: kein eigenes Skript mehr", strpos((string) file_get_contents(dirname(__DIR__) . "/template-parts/global/header/page-fader.php"), "<script") === false, true);

echo $failed ? "$failed fehlgeschlagen, $passed bestanden\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
