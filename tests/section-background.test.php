<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : section-background.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/section-background.test.php
 *   - djs_section_background_attributes (functions/theme/section_background.php): Bild in
 *     --section-bg mit data-bg-lazy, entschaerft; leer ohne Bild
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

// wie WordPress (Anzeige): nur erlaubte Protokolle, & und ' als Entitaeten, Leerzeichen raus
function esc_url(string $url): string {
    $url = str_replace(" ", "%20", trim($url));
    if ($url === "" || preg_match('~^\s*javascript:~i', $url)) {
        return "";
    }
    return str_replace(["&", "'", '"', "<", ">"], ["&#038;", "&#039;", "", "", ""], $url);
}

require dirname(__DIR__) . "/functions/theme/section_background.php";

check("ohne Bild: nichts", djs_section_background_attributes(""), "");
check("Bild: --section-bg und data-bg-lazy", djs_section_background_attributes("https://example.org/wp-content/uploads/2022/09/bild-scaled.jpg"), ' style="--section-bg: url(\'https://example.org/wp-content/uploads/2022/09/bild-scaled.jpg\')" data-bg-lazy');
$boese = djs_section_background_attributes("https://example.org/a'b\".jpg?x=1&y=2");
check("Anfuehrungszeichen: bleiben im url('...')", substr_count($boese, "'"), 2);
check("Anfuehrungszeichen: kein zweites Attribut", substr_count($boese, '"'), 2);
check("Anfuehrungszeichen: & entschaerft", str_contains($boese, "x=1&#038;y=2"), true);
check("javascript-Adresse: nichts", djs_section_background_attributes("javascript:alert(1)"), "");

echo "section-background.test.php: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
