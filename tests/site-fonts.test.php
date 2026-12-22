<?php
/*
 * Created on   : Tue Dec 22 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : site-fonts.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Liste der Seitenschriften (functions/font/site-fonts.json), ohne WordPress:
 * php tests/site-fonts.test.php
 *   - Liste und Ordner passen zusammen: jedes Stylesheet der Liste liegt in assets/css/fonts/, jedes
 *     site_font-faces*.css dort steht genau einmal in der Liste, die Rueckfallschrift gibt es
 *   - Kuerzel, die vor der Liste gespeichert sein koennen, gelten weiter (mit ihrem Stylesheet)
 *   - Schriften mit "build": Quelle mit sha256, Lizenz, Ordner mit OFL.txt; IBM Plex (reservierter
 *     Name "Plex") nur als unveraenderte Dateien des Herstellers
 *   - djs_site_font_file(): gewaehlte Schrift, unbekannte und leere Werte -> Rueckfallschrift
 *   - djs_site_font_choices(): alle Schriften, nach Namen sortiert, im Customizer genutzt
 *   - djs_site_font_parse(): ungueltige Eintraege fallen weg (Kuerzel, Name, Stylesheet ausserhalb)
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

// Customizer-Wert der gewaehlten Schrift
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static string $font = "";
    public static function instance(): self { return new self(); }
    public function get(string $key) { return $key === "local_font_style" ? self::$font : null; }
}

require $wurzel . "/functions/font/site_fonts.php";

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

$ordner = $wurzel . "/assets/css/fonts";
$roh    = json_decode((string) file_get_contents($wurzel . "/functions/font/site-fonts.json"), true);
$liste  = djs_site_font_list();
$fonts  = djs_site_fonts();

/* ---------- Liste und Ordner ---------- */

check("Liste: alle Eintraege gueltig", array_keys($fonts), array_keys($roh["fonts"]));
check("Liste: Rueckfallschrift steht in der Liste", isset($fonts[$liste["fallback"]]), true);
check("Liste: Rueckfallschrift ist El Messiri wie vor der Liste", $fonts[$liste["fallback"]]["stylesheet"] ?? "", "site_font-faces.css");
foreach ($fonts as $slug => $font) {
    check("Stylesheet von $slug liegt im Theme", is_file("$ordner/{$font["stylesheet"]}"), true);
}
$stylesheets = array_map("basename", glob("$ordner/site_font-faces*.css") ?: []);
sort($stylesheets);
$genannt = array_column($fonts, "stylesheet");
sort($genannt);
check("Jedes site_font-faces*.css steht genau einmal in der Liste", $genannt, $stylesheets);

// Werte, die Installationen vor der Liste gespeichert haben, behalten ihre Schrift
$frueher = [
    "anonymous-pro" => "site_font-faces_anonymous-pro.css", "dancing-script" => "site_font-faces_dancing-script.css",
    "el-messiri" => "site_font-faces.css", "montserrat" => "site_font-faces_montserrat.css", "opensans" => "site_font-faces_opensans.css",
    "overlock" => "site_font-faces_overlock.css", "roboto" => "site_font-faces_roboto.css", "rubik" => "site_font-faces_rubik.css",
    "sulphurpoint" => "site_font-faces_sulphurpoint.css",
];
foreach ($frueher as $slug => $stylesheet) {
    check("Frueherer Wert $slug", djs_site_font_file($slug), "css/fonts/$stylesheet");
}
foreach (["atkinson-hyperlegible-next", "fira-sans", "geist", "ibm-plex-sans", "manrope", "saira"] as $slug) {
    check("Neue Schrift $slug", djs_site_font_file($slug), "css/fonts/site_font-faces_$slug.css");
}

/* ---------- Schriften mit build ---------- */

$sha = static fn($quelle): bool => is_array($quelle) && preg_match('~^https://~', (string) ($quelle["url"] ?? "")) === 1
    && preg_match('/^[0-9a-f]{64}$/D', (string) ($quelle["sha256"] ?? "")) === 1;
foreach ($roh["fonts"] as $slug => $font) {
    if (!isset($font["build"])) {
        continue;
    }
    $build = $font["build"];
    check("$slug: Lizenz mit sha256", $sha($build["license"] ?? null), true);
    check("$slug: Lizenz liegt bei", is_file("$ordner/$slug/OFL.txt"), true);
    check("$slug: Stylesheet heisst nach dem Kuerzel", $font["stylesheet"], "site_font-faces_$slug.css");
    check("$slug: Dateiname ohne Pfad", preg_match('/^[A-Za-z0-9]+$/D', (string) ($build["file"] ?? "")), 1);
    $arten = array_values(array_intersect(["variable", "static", "prebuilt"], array_keys($build)));
    check("$slug: genau eine Art von Quelle", count($arten), 1);
    if (isset($build["variable"])) {
        check("$slug: variable Quelle mit sha256", $sha($build["variable"]), true);
    }
    if (isset($build["static"])) {
        check("$slug: je Staerke eine Datei", array_keys($build["static"]), array_keys($roh["weights"]));
        check("$slug: jede mit sha256", array_filter($build["static"], static fn($q): bool => !$sha($q)), []);
    }
    if (isset($build["prebuilt"])) {
        $pre = $build["prebuilt"];
        $erwartet = [];
        foreach ($roh["weights"] as $name) {
            $erwartet[] = "{$build["file"]}-$name.ttf";
            foreach ($pre["parts"] as $teil) {
                $erwartet[] = "{$build["file"]}-$name-$teil.woff2";
            }
        }
        $genannt = array_keys($pre["sha256"]);
        sort($genannt);
        sort($erwartet);
        check("$slug: sha256 fuer jede Datei des Herstellers", $genannt, $erwartet);
        foreach ($pre["sha256"] as $datei => $hash) {
            check("$slug: $datei liegt unveraendert im Theme", is_file("$ordner/$slug/$datei") ? hash_file("sha256", "$ordner/$slug/$datei") : "fehlt", $hash);
        }
    }
    // Reservierter Name (OFL): veraenderte Fassungen duerfen ihn nicht tragen - nur Herstellerdateien
    $lizenz = (string) @file_get_contents("$ordner/$slug/OFL.txt");
    if (preg_match('/with Reserved Font Name/i', $lizenz)) {
        check("$slug: reservierter Name, also unveraenderte Dateien (prebuilt)", $arten, ["prebuilt"]);
    }
}
check("IBM Plex Sans hat den reservierten Namen Plex", (bool) preg_match('/Reserved Font Name "Plex"/', (string) @file_get_contents("$ordner/ibm-plex-sans/OFL.txt")), true);

/* ---------- Gewaehlte Schrift ---------- */

DJS_Wallstreet_Pro_Theme_Setup::$font = "geist";
check("Gewaehlt: Geist", djs_site_font_file(), "css/fonts/site_font-faces_geist.css");
DJS_Wallstreet_Pro_Theme_Setup::$font = "";
check("Nichts gewaehlt: El Messiri", djs_site_font_file(), "css/fonts/site_font-faces.css");
DJS_Wallstreet_Pro_Theme_Setup::$font = "gibt-es-nicht";
check("Unbekannt: El Messiri", djs_site_font_file(), "css/fonts/site_font-faces.css");
check("Pfad als Wert: El Messiri", djs_site_font_file("../../style"), "css/fonts/site_font-faces.css");

/* ---------- Auswahl im Customizer ---------- */

$auswahl = djs_site_font_choices();
$schluessel = array_keys($auswahl);
sort($schluessel);
$alle = array_keys($fonts);
sort($alle);
check("Auswahl: jede Schrift", $schluessel, $alle);
$namen = array_values($auswahl);
$sortiert = $namen;
usort($sortiert, "strnatcasecmp");
check("Auswahl: nach Namen sortiert", $namen, $sortiert);
check("Auswahl: Name statt Kuerzel", $auswahl["ibm-plex-sans"] ?? "", "IBM Plex Sans");
check("Auswahl: Open Sans heisst, was die Datei ist", $auswahl["opensans"] ?? "", "Open Sans Condensed");
check(
    "Customizer nimmt die Auswahl aus der Liste",
    (bool) preg_match('/"local_font_style".*?"choices" => djs_site_font_choices\(\)/s', (string) file_get_contents($wurzel . "/functions/customizer/childs/customizer-typography.php")),
    true
);
check("Datei wird geladen", str_contains((string) file_get_contents($wurzel . "/functions.php"), "'font/site_fonts'"), true);

/* ---------- Pruefen der Liste ---------- */

$geprueft = djs_site_font_parse([
    "fallback" => "gut",
    "fonts" => [
        "gut" => ["name" => "Gut", "stylesheet" => "site_font-faces_gut.css"],
        "Gross" => ["name" => "Gross", "stylesheet" => "site_font-faces_gross.css"],
        "mit/strich" => ["name" => "X", "stylesheet" => "site_font-faces_x.css"],
        "umbruch\n" => ["name" => "X", "stylesheet" => "site_font-faces_x.css"],
        "ohne-name" => ["stylesheet" => "site_font-faces_x.css"],
        "leerer-name" => ["name" => "  ", "stylesheet" => "site_font-faces_x.css"],
        "ausserhalb" => ["name" => "X", "stylesheet" => "../theme.css"],
        "fremd" => ["name" => "X", "stylesheet" => "style.css"],
        "umbruch-datei" => ["name" => "X", "stylesheet" => "site_font-faces_x.css\n"],
        "kein-array" => "site_font-faces_x.css",
    ],
]);
check("Pruefen: nur gueltige Eintraege", array_keys($geprueft["fonts"]), ["gut"]);
check("Pruefen: Rueckfallschrift", $geprueft["fallback"], "gut");
check("Pruefen: kaputtes JSON", djs_site_font_parse(null), ["fonts" => [], "fallback" => ""]);
check("Pruefen: fonts kein Array", djs_site_font_parse(["fonts" => "x", "fallback" => 3]), ["fonts" => [], "fallback" => ""]);

echo $failed ? "$failed von " . ($failed + $passed) . " Pruefungen fehlgeschlagen.\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
