<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : accent-style.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Akzentstile mit eigenem Markup (functions/theme/accent_style.php), ohne WordPress:
 * php tests/accent-style.test.php
 *   - Klassen je Stil: der klassische hat keine, jeder andere accent-new, Familie, Name.
 *   - Binaerziffern: mindestens acht Stellen, mehr bei grossen Zahlen, nie negativ.
 *   - Zeichen eines Namens: 5 x 5, spiegelbildlich, immer dasselbe fuer denselben Namen, nie fast leer.
 *   - Markup der Karte: nur der Stil, der es braucht, gibt etwas aus; Namen sind maskiert;
 *     das Schriftfeld nennt Bereich, Anzahl und Blatt (ohne Gesamtzahl nur die Nummer).
 *   - Markup der Abschnittsueberschrift: Binaerzaehler = laufende Nummer, Signatur = Zeichen.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
function __($text, $domain = "") { return $text; }
function esc_html__($text, $domain = "") { return $text; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES); }

require dirname(__DIR__) . "/functions/theme/accent_style.php";

$failed = 0;
$passed = 0;
function check(string $name, bool $ok, string $detail = ""): void {
    global $failed, $passed;
    if ($ok) {
        $passed++;
        return;
    }
    $failed++;
    echo "FEHLER: $name" . ($detail !== "" ? "\n  $detail" : "") . "\n";
}

// --- Klassen ------------------------------------------------------------------------------------
check("klassisch: keine Klassen", djs_accent_classes("classic") === []);
check("unbekannt: keine Klassen", djs_accent_classes("gibt-es-nicht") === []);
foreach (DJS_ACCENT_STYLES as $style => $family) {
    if ($family === "") {
        continue;
    }
    check("Klassen von $style", djs_accent_classes($style) === ["accent-new", "accent-" . $family, "accent-" . $style]);
}
check("jeder Stil hat einen Namen, in der Reihenfolge der Liste", array_keys(djs_accent_style_labels()) === array_keys(DJS_ACCENT_STYLES));

// --- Binaerziffern ------------------------------------------------------------------------------
check("69 = 01000101", djs_accent_bits(69) === "01000101");
check("0 = 00000000", djs_accent_bits(0) === "00000000");
check("398 braucht neun Stellen", djs_accent_bits(398) === "110001110");
check("negativ gilt als 0", djs_accent_bits(-5) === "00000000");
check("Leuchtpunkte fuer 5", djs_accent_bits_markup(5) === "<i></i><i></i><i></i><i></i><i></i><i class=\"is-on\"></i><i></i><i class=\"is-on\"></i>");

// --- Zeichen ------------------------------------------------------------------------------------
foreach (["Netzwerk", "3D-Drucker", "Geld, Büro und Zeit", "", "a", "Ä"] as $name) {
    $glyph = djs_accent_glyph($name);
    $ok    = count($glyph) === 5;
    $set   = 0;
    foreach ($glyph as $row) {
        $ok  = $ok && count($row) === 5 && $row[0] === $row[4] && $row[1] === $row[3];
        $set += count(array_filter($row));
    }
    check("Zeichen von \"$name\": 5 x 5 und spiegelbildlich", $ok);
    check("Zeichen von \"$name\": mindestens fuenf Felder gesetzt", $set >= 5, (string) $set);
    check("Zeichen von \"$name\": immer dasselbe", $glyph === djs_accent_glyph($name));
}
check("Gross- und Kleinschreibung zaehlt nicht", djs_accent_glyph("Netzwerk") === djs_accent_glyph(" netzwerk "));
check("verschiedene Namen, verschiedene Zeichen", djs_accent_glyph("Netzwerk") !== djs_accent_glyph("Server"));
$svg = djs_accent_glyph_svg("Netzwerk");
check("SVG: verborgen fuer Vorleser, 25 Felder", str_contains($svg, 'aria-hidden="true"') && substr_count($svg, "h5v5h-5z") === 25, $svg);

// --- Karte --------------------------------------------------------------------------------------
$facts = ["name" => "A & <b>", "count" => 69, "index" => 7, "total" => 19, "label" => "Tools"];
foreach (array_keys(DJS_ACCENT_STYLES) as $style) {
    foreach (["icon", "head", "foot"] as $slot) {
        $expected = [$style, $slot] === ["signature", "icon"] || [$style, $slot] === ["binary", "head"] || [$style, $slot] === ["titleblock", "foot"];
        check("$style/$slot: " . ($expected ? "Markup" : "nichts"), (djs_accent_card_markup($style, $slot, $facts) !== "") === $expected);
    }
}
$plate = djs_accent_card_markup("titleblock", "foot", $facts);
check("Schriftfeld: Name maskiert", str_contains($plate, "A &amp; &lt;b&gt;") && !str_contains($plate, "<b>A & <b>"), $plate);
check("Schriftfeld: Anzahl und Blatt", str_contains($plate, "<b>69</b>") && str_contains($plate, "<b>07 / 19</b>"), $plate);
check("Schriftfeld: fuer Vorleser verborgen", str_contains($plate, 'aria-hidden="true"'));
$plate = djs_accent_card_markup("titleblock", "foot", ["total" => 0] + $facts);
check("Schriftfeld ohne Gesamtzahl: nur die Nummer", str_contains($plate, "<b>07</b>"), $plate);
$plate = djs_accent_card_markup("titleblock", "foot", ["index" => 0] + $facts);
check("Schriftfeld ohne Nummer: kein Feld Blatt", !str_contains($plate, "Sheet"), $plate);
$bits = djs_accent_card_markup("binary", "head", $facts);
check("Binaerzaehler: Punkte und Hexzahl", substr_count($bits, "<i") === 8 && substr_count($bits, "is-on") === 3 && str_contains($bits, "0x45"), $bits);

// --- Abschnittsueberschrift ---------------------------------------------------------------------
check("Ueberschrift, Binaerzaehler: Nummer 2", djs_accent_heading_markup("binary", "Titel", 2) === djs_accent_bits_markup(2));
check("Ueberschrift, Signatur: Zeichen des Titels ohne HTML", djs_accent_heading_markup("signature", "<em>Blog</em>", 1) === djs_accent_glyph_svg("Blog"));
check("Ueberschrift, andere Stile: nichts", djs_accent_heading_markup("light", "Titel", 1) === "" && djs_accent_heading_markup("classic", "Titel", 1) === "");

echo $failed ? "$failed fehlgeschlagen, $passed bestanden\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
