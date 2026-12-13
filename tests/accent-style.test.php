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
        $expected = in_array([$style, $slot], [["signature", "icon"], ["binary", "head"], ["titleblock", "foot"], ["constellation", "head"], ["monogram", "foot"], ["zones", "foot"]], true);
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

// --- Sternbild, Monogramm, Koordinatenrahmen, Schichten -----------------------------------------
foreach (["Netzwerk", "3D-Drucker", "Ä", ""] as $name) {
    foreach ([[150, 56, 6], [180, 34, 7]] as [$w, $h, $n]) {
        $stars = djs_accent_stars($name, $w, $h, $n);
        $ok    = count($stars["points"]) === $n && $stars["bright"] >= 0 && $stars["bright"] < $n;
        $last  = -1;
        foreach ($stars["points"] as [$x, $y]) {
            $ok   = $ok && $x > $last && $x >= 4 && $x <= $w - 4 && $y >= 4 && $y <= $h - 4;
            $last = $x;
        }
        check("Sternbild von \"$name\" ($w x $h): $n Sterne von links nach rechts, alle auf der Flaeche", $ok, json_encode($stars));
    }
}
check("Sternbild: immer dasselbe, Schreibweise zaehlt nicht", djs_accent_stars("Netzwerk", 150, 56) === djs_accent_stars(" netzwerk ", 150, 56));
check("Sternbild: verschiedene Namen, verschiedene Bilder", djs_accent_stars("Netzwerk", 150, 56) !== djs_accent_stars("Server", 150, 56));
check("Sternbild: Zahl der Sterne bleibt zwischen 2 und 7", count(djs_accent_stars("x", 150, 56, 99)["points"]) === 7 && count(djs_accent_stars("x", 150, 56, 0)["points"]) === 2);
$sky = djs_accent_card_markup("constellation", "head", $facts);
check("Sternbild: SVG, verborgen, sechs Sterne, einer gross", str_contains($sky, 'aria-hidden="true"') && substr_count($sky, "<circle") === 6 && substr_count($sky, 'r="3.2"') === 1, $sky);
check("Anfangsbuchstabe: gross, Zeichen davor zaehlen nicht", djs_accent_initial("netzwerk") === "N" && djs_accent_initial(" «3D-Drucker»") === "3" && djs_accent_initial("ärger") === "Ä");
check("Anfangsbuchstabe: leer ohne Buchstaben", djs_accent_initial("") === "" && djs_accent_initial(" – ") === "");
check("Monogramm: verborgen, kein span", djs_accent_card_markup("monogram", "foot", ["name" => "Netzwerk"] + $facts) === '<b class="card-monogram" aria-hidden="true">N</b>');
check("Monogramm ohne Buchstaben: nichts", djs_accent_card_markup("monogram", "foot", ["name" => "&"] + $facts) === "");
$zones = djs_accent_card_markup("zones", "foot", $facts);
check("Koordinatenrahmen: verborgen, Felder oben und links", str_contains($zones, 'aria-hidden="true"') && substr_count($zones, "<i>") === count(DJS_ACCENT_ZONES["x"]) + count(DJS_ACCENT_ZONES["y"]), $zones);
foreach ([[0, 0, 1], [5, 0, 1], [48, 338, 1], [112, 338, 1], [113, 338, 2], [225, 338, 2], [226, 338, 3], [338, 338, 3], [3, 3, 3]] as [$count, $max, $layers]) {
    check("Schichten: $count von $max = $layers", djs_accent_layers($count, $max) === $layers, (string) djs_accent_layers($count, $max));
}
foreach (array_keys(DJS_ACCENT_STYLES) as $style) {
    $class = djs_accent_card_class($style, ["count" => 338, "max" => 338]);
    check("Klasse an der Karte, $style", $class === ($style === "layers" ? " card-layers-3" : ""), $class);
}
check("Schichten: ein Blatt braucht keine Klasse", djs_accent_card_class("layers", ["count" => 1, "max" => 338]) === "");

// --- Abschnittsueberschrift ---------------------------------------------------------------------
check("Ueberschrift, Binaerzaehler: Nummer 2", djs_accent_heading_markup("binary", "Titel", 2) === djs_accent_bits_markup(2));
check("Ueberschrift, Signatur: Zeichen des Titels ohne HTML", djs_accent_heading_markup("signature", "<em>Blog</em>", 1) === djs_accent_glyph_svg("Blog"));
check("Ueberschrift, Sternbild: Zeichen des Titels ohne HTML", djs_accent_heading_markup("constellation", "<em>Blog</em>", 1) === djs_accent_stars_svg("Blog", 180, 34, 7));
check("Ueberschrift, Monogramm: Anfangsbuchstabe ohne HTML", djs_accent_heading_markup("monogram", "<em>blog</em>", 1) === djs_accent_monogram_markup("B"));
check("Ueberschrift, Koordinatenrahmen: fuenf Felder", substr_count(djs_accent_heading_markup("zones", "Titel", 1), "<i>") === 5);
check("Ueberschrift, andere Stile: nichts", djs_accent_heading_markup("light", "Titel", 1) === "" && djs_accent_heading_markup("classic", "Titel", 1) === "");

echo $failed ? "$failed fehlgeschlagen, $passed bestanden\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
