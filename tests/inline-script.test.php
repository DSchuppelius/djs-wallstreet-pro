<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : inline-script.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/inline-script.test.php
 *   - djs_inline_script (functions/scripts/inline_script.php) gibt jedes Skript der Liste genau so
 *     aus, wie es gebaut ist - was tests/inline-script.test.mjs am Build prueft (gueltiges
 *     JavaScript), gilt damit fuer die Seite. Anlass: Ein blindes "</" -> "<\/" machte aus dem
 *     regulaeren Ausdruck /</g im Cookie-Hinweis einen SyntaxError (PageSpeed mobil, Dezember 2026).
 *   - Entschaerft werden nur "<script" und "</script" vor Leerraum, "/" oder ">"
 *   - Namen ausserhalb der Liste und Pfade liefern nichts
 *   - Liste und Aufrufer passen zusammen (Vorlagen, DJS_LOAD_ON_READY_EXTRAS)
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");
define("THEME_ASSETS_PATH", $wurzel . "/assets");

require $wurzel . "/functions/scripts/inline_script.php";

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

/* ---------- Ausgabe = Build ---------- */

foreach (DJS_INLINE_SCRIPTS as $name) {
    $datei = THEME_ASSETS_PATH . "/dist/" . $name . ".min.js";
    check("$name: gebaut (npm run build)", is_readable($datei), true);
    check("$name: inline genau wie gebaut", djs_inline_script($name), (string) @file_get_contents($datei));
}
check("Cookie-Hinweis: regulaerer Ausdruck /</g bleibt", str_contains(djs_inline_script("cookie-notice-instant"), ".replace(/</g,"), true);

/* ---------- Entschaerfen ---------- */

check("Regulaerer Ausdruck bleibt", djs_script_element_text('s.replace(/</g,"&lt;")'), 's.replace(/</g,"&lt;")');
check("Andere schliessende Tags bleiben", djs_script_element_text('"<button>x</button></span>"+t+"</a>"'), '"<button>x</button></span>"+t+"</a>"');
check("Schon entschaerft bleibt", djs_script_element_text('"<\/script>"'), '"<\/script>"');
check("Kommentar-Anfang allein bleibt", djs_script_element_text('"\x3c!--a--\x3e<!--b-->"'), '"\x3c!--a--\x3e<!--b-->"');
check("</script> wird entschaerft", djs_script_element_text('"</script>"'), '"</\u0073cript>"');
check("<script mit Attribut", djs_script_element_text("'<script src=x>'"), "'<\\u0073cript src=x>'");
check("Gross geschrieben", djs_script_element_text('"</SCRIPT>"'), '"</\u0053CRIPT>"');
check("Gemischt, Zeilenumbruch", djs_script_element_text("x=\"</Script\n\""), "x=\"</\\u0053cript\n\"");
check("Tab, Seitenvorschub, Schraegstrich", djs_script_element_text("<script\t<script\f<script/"), "<\\u0073cript\t<\\u0073cript\f<\\u0073cript/");
check("Laengerer Name bleibt", djs_script_element_text('"</scriptx><scripts>"'), '"</scriptx><scripts>"');
check("Mehrere", djs_script_element_text('a="<script>",b=/<\/script>/,c="</script >"'), 'a="<\u0073cript>",b=/<\/script>/,c="</\u0073cript >"');
check("Leer", djs_script_element_text(""), "");

/* ---------- Nur die Liste ---------- */

check("Gebautes Skript ausserhalb der Liste: nichts", djs_inline_script("theme"), "");
check("Pfad: nichts", djs_inline_script("../dist/header-fit"), "");
check("Unbekannt: nichts", djs_inline_script("gibt-es-nicht"), "");

/* ---------- Liste und Aufrufer ---------- */

$genutzt = [];
$dateien = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($wurzel, FilesystemIterator::SKIP_DOTS));
foreach ($dateien as $datei) {
    $pfad = str_replace("\\", "/", substr((string) $datei, strlen($wurzel) + 1));
    if (!str_ends_with($pfad, ".php") || preg_match("~^(tests|node_modules|vendor)/~", $pfad)) {
        continue;
    }
    preg_match_all('~djs_inline_script\(\s*"([^"]+)"\s*\)~', (string) file_get_contents((string) $datei), $treffer);
    $genutzt = array_merge($genutzt, $treffer[1]);
}
$ready = (string) file_get_contents($wurzel . "/functions/scripts/load_on_ready.php");
check("load_on_ready.php: DJS_LOAD_ON_READY_EXTRAS gefunden", (bool) preg_match('~const DJS_LOAD_ON_READY_EXTRAS = \[(.*?)\];~s', $ready, $extras), true);
preg_match_all('~=>\s*\[([^\]]*)\]~', $extras[1] ?? "", $listen);
foreach ($listen[1] as $liste) {
    preg_match_all('~"([^"]+)"~', $liste, $namen);
    $genutzt = array_merge($genutzt, $namen[1]);
}
$genutzt = array_values(array_unique($genutzt));
$liste   = DJS_INLINE_SCRIPTS;
sort($genutzt);
sort($liste);
check("Jeder Aufrufer nutzt ein Skript der Liste, jedes Skript der Liste hat einen Aufrufer", $genutzt, $liste);

echo "\n$passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
