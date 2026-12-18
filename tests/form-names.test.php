<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : form-names.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/form-names.test.php
 *   - djs_gdpr_terms_label (functions/theme/form_names.php): Die Zustimmungszeile des GDPR
 *     Framework (Markup wie live ausgegeben) wird ein <label for="gdpr_terms">, das Kaestchen
 *     verliert sein aria-label und behaelt alles andere. Anderes Markup bleibt unberuehrt.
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

require __DIR__ . "/../functions/theme/form_names.php";

// So gibt GDPR Framework 2.5.4 die Zeile im Kommentarformular aus
$plugin = "<p class=\"gdpr-terms-container\">\n\t<span for=\"gdpr_terms\">\n\t\t<input type=\"checkbox\" required name=\"gdpr_terms\" id=\"gdpr_terms\" aria-label=\"GDPR Checkbox\" value=\"1\" />\n\t\t\t\t\n\t\t\t\tIch stimme der <a href='https://example.org/datenschutz' target='_blank'>Datenschutzerkl\u{e4}rung</a> zu\t\t\t\t\n\t</span>\n\t</p>";
$form = "<p class=\"comment-form-url\"><label for=\"url\">Webseite</label><input id=\"url\" name=\"url\"></p>\n" . $plugin
    . "\n<p class=\"comment-subscription-form\"><input type=\"checkbox\" id=\"subscribe_comments\" aria-label=\"Bleibt\"> <span class=\"x\">Bleibt</span></p>";
$out = djs_gdpr_terms_label($form);

check("ein Label fuer das Kaestchen", preg_match_all('~<label for="gdpr_terms">~', $out), 1);
check("kein span mit for mehr", strpos($out, '<span for="gdpr_terms"'), false);
check("Label umschliesst Kaestchen und Text", (bool) preg_match('~<label for="gdpr_terms">\s*<input [^>]*id="gdpr_terms"[^>]*>.*Datenschutzerkl\x{e4}rung</a> zu\s*</label>~su', $out), true);
check("aria-label am Kaestchen weg", strpos($out, "GDPR Checkbox"), false);
check("Kaestchen behaelt Pflicht, Name und Wert", (bool) preg_match('~<input type="checkbox" required name="gdpr_terms" id="gdpr_terms" value="1" />~', $out), true);
check("anderes aria-label bleibt", substr_count($out, 'aria-label="Bleibt"'), 1);
check("andere spans bleiben", substr_count($out, '<span class="x">Bleibt</span>'), 1);
check("Rest unveraendert", str_replace(["<label for=\"gdpr_terms\">", "</label>\n\t</p>", ' aria-label="GDPR Checkbox"'], ["<span for=\"gdpr_terms\">", "</span>\n\t</p>", ""], $out), str_replace(' aria-label="GDPR Checkbox"', "", $form));

// Anderes Markup (Plugin aktualisiert, Zeile fehlt): unveraendert
foreach ([
    "ohne Zeile" => "<p><label for=\"url\">Webseite</label></p>",
    "schon ein Label" => "<label for=\"gdpr_terms\"><input type=\"checkbox\" id=\"gdpr_terms\" aria-label=\"GDPR Checkbox\"> Text</label>",
    "anderes Feld" => "<span for=\"anderes\"><input id=\"anderes\" aria-label=\"X\"></span>",
    "leer" => "",
] as $name => $html) {
    check("unveraendert: $name", djs_gdpr_terms_label($html), $html);
}

// Das Kommentarformular laeuft durch die Funktion
check("comments.php berichtigt die Zeile", (bool) preg_match('~djs_gdpr_terms_label\(\(string\) ob_get_clean\(\)\)~', (string) file_get_contents(__DIR__ . "/../comments.php")), true);

echo "form-names: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
