<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : qr-code.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer functions/theme/class-qr-code.php: php tests/qr-code.test.php
 * Verglichen wird mit der Bibliothek "qrcode" fuer Python (Byte-Modus, Stufe M, beste Maske): Pruefsumme ueber
 * alle Felder, Zeile fuer Zeile "0" und "1". Die Codes hat ausserdem ein Lesegeraet (zxing-cpp) gelesen.
 * 14, 122, 213 und 2331 Zeichen fuellen ihre Version ganz (1, 7, 10, 40), 15 braucht die naechste.
 */

PHP_SAPI === "cli" || exit;
define("ABSPATH", __DIR__ . "/");

require dirname(__DIR__) . "/functions/theme/class-qr-code.php";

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

$long = str_repeat("https://example.org/ratgeber/schritt-fuer-schritt?x=1&y=2%20-", 40);
foreach ([
    ["a", 21, "5635d6f5a967e93f7585b6a76d0579817ac5efaf"],
    ["https://example.org/ratgeber/domain-umziehen/", 33, "fcd08937bae0db6e4d20f76b704064b2d9d6b514"],
    ["Bücher – Maß 5 €", 25, "65bd0df88246149d49564edf6bd6862714123f48"],
    [substr($long, 0, 14), 21, "0953e52af0337a4ba31d47f9d497bd7f3eb89758"],
    [substr($long, 0, 15), 25, "2154e715d7e14f230b0f9efaa7820ea8aaf05e87"],
    [substr($long, 0, 122), 45, "8dc5527f2851524f054ae1661f8c6a2cfc042027"],
    [substr($long, 0, 213), 57, "ac46f1067d083e2cfa78de2d023abaf091e77901"],
    [substr($long, 0, 1000), 121, "626dd9f1baeb353547049ef3e6152b4cad2b9ca1"],
    [substr($long, 0, 2331), 177, "a107698bda4ac086256d0d6c545742dc7e2d8581"],
] as [$text, $size, $sum]) {
    $rows = array_map(static fn(array $row): string => implode("", array_map("intval", $row)), DJS_QR_Code::matrix($text));
    check("Code fuer " . strlen($text) . " Bytes", [count($rows), sha1(implode("\n", $rows))], [$size, $sum]);
}

check("Zu lang: kein Code", [DJS_QR_Code::matrix(substr($long, 0, 2332)), DJS_QR_Code::svg(substr($long, 0, 2332), "x")], [[], ""]);

$svg = DJS_QR_Code::svg("a", 'Seite "1" & <2>');
check("Bild: freier Rand von vier Feldern ringsum", str_contains($svg, 'viewBox="0 0 29 29"'), true);
check("Bild: Name maskiert", str_contains($svg, 'role="img" aria-label="Seite &quot;1&quot; &amp; &lt;2&gt;"'), true);
$dark = 0;
preg_match('~fill="#000" d="([^"]*)"~', $svg, $path);
foreach (preg_match_all('~M(\d+) (\d+)h(\d+)v1h-\3z~', $path[1] ?? "", $runs) ? $runs[3] : [] as $width) {
    $dark += (int) $width;
}
check("Bild: so viele dunkle Felder wie der Code", $dark, array_sum(array_map(static fn(array $row): int => count(array_filter($row)), DJS_QR_Code::matrix("a"))));

echo "qr-code: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
