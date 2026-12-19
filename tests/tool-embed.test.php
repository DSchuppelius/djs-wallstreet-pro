<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tool-embed.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Einbettung von Tools (DJS_Tool_Embed), ohne WordPress:
 * php tests/tool-embed.test.php
 *   - Farbschema aus ?scheme=: nur light, dark, auto; sonst die Vorgabe der Website
 *   - Adresse mit Farbschema: ? oder &, Anker bleibt am Ende
 *   - Hoehe fuer oEmbed: nie unter der Anfangshoehe
 *   - Dateien der Einbettung: nur aus den erlaubten Ordnern - auch relative Adressen, ohne Tricks
 *     mit "..", kodierten Punkten, Rueckstrichen, Zugangsdaten oder aehnlich benannten Ordnern
 *   - Vorlage und Anbindung: Einbettung ohne wp_head/wp_footer, Hoehe per Skript, Knopf unter dem Tool
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

require $wurzel . "/functions/theme/class-tool-embed.php";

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

/* ---------- Farbschema ---------- */

check("Schema hell", DJS_Tool_Embed::scheme("light", "dark"), "light");
check("Schema dunkel", DJS_Tool_Embed::scheme("dark", "light"), "dark");
check("Schema System", DJS_Tool_Embed::scheme("auto", "dark"), "auto");
check("Schema gross geschrieben", DJS_Tool_Embed::scheme(" Dark ", "light"), "dark");
check("Schema unbekannt: Vorgabe", DJS_Tool_Embed::scheme("purple", "dark"), "dark");
check("Schema leer: Vorgabe", DJS_Tool_Embed::scheme("", "light"), "light");
check("Schema als Liste: Vorgabe", DJS_Tool_Embed::scheme(["dark"], "light"), "light");
check("Vorgabe unbekannt: System", DJS_Tool_Embed::scheme(null, "sepia"), "auto");

/* ---------- Adresse ---------- */

check("Adresse ohne Abfrage", DJS_Tool_Embed::url("https://example.org/toolbox/a/embed/", "dark"), "https://example.org/toolbox/a/embed/?scheme=dark");
check("Adresse mit Abfrage", DJS_Tool_Embed::url("https://example.org/?p=4&embed=true", "light"), "https://example.org/?p=4&embed=true&scheme=light");
check("Anker bleibt am Ende", DJS_Tool_Embed::url("https://example.org/a/embed/#?secret=abc", "auto"), "https://example.org/a/embed/?scheme=auto#?secret=abc");
check("Unbekanntes Schema: Adresse bleibt", DJS_Tool_Embed::url("https://example.org/a/embed/", "x\"><script>"), "https://example.org/a/embed/");

/* ---------- Hoehe ---------- */

check("Hoehe: 16:9 von WordPress wird angehoben", DJS_Tool_Embed::height(338), DJS_Tool_Embed::HEIGHT);
check("Hoehe: groessere bleibt", DJS_Tool_Embed::height(900), 900);
check("Hoehe: Text", DJS_Tool_Embed::height("abc"), DJS_Tool_Embed::HEIGHT);
check("Grenzen der Hoehe geordnet", DJS_Tool_Embed::MIN_HEIGHT < DJS_Tool_Embed::HEIGHT && DJS_Tool_Embed::HEIGHT < DJS_Tool_Embed::MAX_HEIGHT, true);

/* ---------- Dateien der Einbettung ---------- */

$home     = "https://example.org/";
$prefixes = [
    "https://example.org/wp-includes/",
    "https://example.org/wp-content/themes/djs-wallstreet-pro/",
    "https://example.org/wp-content/plugins/djs-wallstreet-pro-post-types/",
];
$ok  = static fn(string $src): bool => DJS_Tool_Embed::allowed($src, $prefixes, $home);

check("WordPress", $ok("https://example.org/wp-includes/js/jquery/jquery.min.js?ver=3.7.1"), true);
check("Theme", $ok("https://example.org/wp-content/themes/djs-wallstreet-pro/assets/dist/theme.css?ver=1"), true);
check("Plugin der Tools", $ok("https://example.org/wp-content/plugins/djs-wallstreet-pro-post-types/assets/js/djs-bk.js"), true);
check("http statt https", $ok("http://example.org/wp-includes/js/jquery/jquery.min.js"), true);
check("Gross geschriebener Host", $ok("https://EXAMPLE.org/wp-includes/js/a.js"), true);
check("Relativ zur Website", $ok("/wp-includes/css/dist/block-library/common.min.css"), true);
check("Ohne Schema", $ok("//example.org/wp-content/themes/djs-wallstreet-pro/assets/x.css"), true);
check("Anderes Plugin", $ok("https://example.org/wp-content/plugins/cookie-banner/banner.js"), false);
check("Aehnlich benannter Ordner", $ok("https://example.org/wp-content/plugins/djs-wallstreet-pro-post-types-evil/x.js"), false);
check("Fremder Host", $ok("https://cdn.example.net/wp-includes/js/a.js"), false);
check("Host als Vorsilbe", $ok("https://example.org.evil.test/wp-includes/js/a.js"), false);
check("Anderer Port", $ok("https://example.org:8443/wp-includes/js/a.js"), false);
check("Zurueck mit ..", $ok("https://example.org/wp-includes/../wp-content/plugins/cookie-banner/banner.js"), false);
check("Zurueck mit kodierten Punkten", $ok("https://example.org/wp-includes/%2e%2e/wp-content/plugins/x/a.js"), false);
check("Zurueck mit kodierten Punkten, gross", $ok("https://example.org/wp-includes/%2E%2E/x/a.js"), false);
check("Einzelner Punkt als Abschnitt", $ok("https://example.org/wp-includes/./js/a.js"), false);
check("Rueckstrich", $ok("https://example.org/wp-includes/..\\evil.js"), false);
check("Zugangsdaten in der Adresse", $ok("https://example.org@evil.test/wp-includes/js/a.js"), false);
check("Benutzer und Host der Website", $ok("https://user@example.org/wp-includes/js/a.js"), false);
check("Datei-Adresse", $ok("file:///wp-includes/js/a.js"), false);
check("data-Adresse", $ok("data:text/javascript,alert(1)"), false);
check("javascript-Adresse", $ok("javascript:alert(1)"), false);
check("Leer", $ok(""), false);
check("Leerzeichen in der Adresse", $ok("https://example.org/wp-includes/js/a b.js"), false);
check("Ordner ohne Schraegstrich zaehlt nicht", DJS_Tool_Embed::allowed("https://example.org/wp-includes-evil/a.js", ["https://example.org/wp-includes"], $home), false);
check("Ohne Ordner nichts", DJS_Tool_Embed::allowed("https://example.org/wp-includes/a.js", [], $home), false);
check("Relativ ohne Website", DJS_Tool_Embed::allowed("/wp-includes/a.js", $prefixes, ""), false);
check("Website mit Pfad (Sprachfassung): relativ zum Host", DJS_Tool_Embed::allowed("/wp-includes/a.js", $prefixes, "https://example.org/en/"), true);
check("Punkte im Dateinamen sind erlaubt", $ok("https://example.org/wp-includes/js/jquery/jquery.min.js"), true);

/* ---------- Vorlage und Anbindung ---------- */

$lies     = static fn(string $pfad): string => str_replace("\r\n", "\n", (string) file_get_contents($wurzel . "/" . $pfad));
$template = $lies("template-parts/tool/embed.php");
$glue     = $lies("functions/theme/tool_embed.php");
$single   = $lies("template-parts/tool/single.php");
$build    = $lies("package.json");

check("Vorlage: kein wp_head()", str_contains($template, "wp_head();"), false);
check("Vorlage: kein wp_footer()", str_contains($template, "wp_footer();"), false);
check("Vorlage: Dateien ueber die Auswahl", str_contains($template, "djs_tool_embed_assets();"), true);
check("Vorlage: Skript fuer die Hoehe", str_contains($template, 'djs_inline_script("tool-embed")'), true);
check("Vorlage: gemessener Rahmen", str_contains($template, "data-embed-frame"), true);
check("Vorlage: nicht fuer Suchmaschinen", str_contains($template, "wp_robots();"), true);
check("Anbindung: eigene Vorlage nur fuer Tools", str_contains($glue, 'add_filter("embed_template"') && str_contains($glue, "djs_is_tool_embed()"), true);
check("Anbindung: Skripte gefiltert", str_contains($glue, '"print_scripts_array"') && str_contains($glue, '"print_styles_array"'), true);
check("Anbindung: Farben und Groessen aus theme.json, einmal und vor den Stilen des Themes", preg_match('/remove_action\("wp_enqueue_scripts", "wp_enqueue_global_styles"\);\s+wp_enqueue_global_styles\(\);\s+do_action\("wp_enqueue_scripts"\);/', $glue), 1);
check("Anbindung: Theme-Skript und App bleiben draussen", str_contains($glue, '"djs-wallstreet-pro", "rellax", "djs-app"'), true);
check("Knopf unter dem Tool", str_contains($single, "djs_tool_embed_button();"), true);
check("Build: Skript fuer die Hoehe wird gebaut", str_contains($build, "assets/js/tool-embed.js -c -m -o assets/dist/tool-embed.min.js"), true);
check("Gebautes Skript liegt bei", is_file($wurzel . "/assets/dist/tool-embed.min.js"), true);

echo $failed === 0 ? "tool-embed: $passed Pruefungen bestanden\n" : "tool-embed: $failed von " . ($failed + $passed) . " Pruefungen fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
