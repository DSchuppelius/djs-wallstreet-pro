<?php
/*
 * Created on   : Thu Dec 24 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : reading.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Leseansicht (functions/theme/reading.php, Stil-Einstellung reading_view), ohne WordPress:
 * php tests/reading.test.php
 *   - Woerter: ohne Tags, Skripte und Entitaeten; Apostroph und Bindestrich verbinden, Zahlen zaehlen.
 *   - Lesezeit: gerundete Minuten bei 200 Woertern je Minute, mindestens eine.
 *   - Sprungmarken: jede h2 mit Text bekommt eine id aus ihrem Text, eindeutig im Dokument; vorhandene ids
 *     bleiben und stehen so im Verzeichnis, Attribute und h3 bleiben unberuehrt, leere h2 zaehlen nicht.
 *   - Vorlagen und Skript passen zusammen: Seitenspalte, Beitrag, Verzeichnis, reading.js, CSS und Build.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
function add_filter(...$args) {}
function add_action(...$args) {}
function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES); }
function wp_strip_all_tags($text) { return trim(strip_tags((string) preg_replace("@<(script|style)[^>]*?>.*?</\\1>@si", "", (string) $text))); }
// wie WordPress mit deutscher Sprache
function remove_accents($text) { return strtr((string) $text, ["ä" => "ae", "ö" => "oe", "ü" => "ue", "Ä" => "Ae", "Ö" => "Oe", "Ü" => "Ue", "ß" => "ss", "é" => "e"]); }

$root = dirname(__DIR__);
require $root . "/functions/theme/reading.php";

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
function same(string $name, $actual, $expected): void {
    check($name, $actual === $expected, "erwartet " . var_export($expected, true) . ", bekommen " . var_export($actual, true));
}

// --- Woerter und Lesezeit -------------------------------------------------------------------------
same("zwei Woerter", djs_reading_words("Hallo Welt"), 2);
same("Tags trennen nicht und zaehlen nicht", djs_reading_words("<p>Ein <strong>fetter</strong> Satz.</p><p>Zweiter</p>"), 4);
same("Skript zaehlt nicht", djs_reading_words("Text <script>var a = 1; var b = 2;</script> hier"), 2);
same("Apostroph und Bindestrich verbinden", djs_reading_words("It’s an E-Mail-Adresse, isn't it?"), 5);
same("Zahlen zaehlen, Satzzeichen nicht", djs_reading_words("Seit 2026 – also 3 Jahre … ok"), 6);
same("Entitaeten trennen", djs_reading_words("Mehr&nbsp;Text&amp;Ton"), 3);
same("Umlaute gehoeren zum Wort", djs_reading_words("Geschäftliche Folgen größer"), 3);
same("leer", djs_reading_words(" <p></p> "), 0);
same("Lesezeit mindestens eine Minute", djs_reading_minutes(0), 1);
same("Lesezeit 199 Woerter", djs_reading_minutes(199), 1);
same("Lesezeit wird gerundet (300 = 1,5)", djs_reading_minutes(300), 2);
same("Lesezeit 1400 Woerter", djs_reading_minutes(1400), 7);
same("Lesezeit 1477 Woerter", djs_reading_minutes(1477), 7);

// --- Sprungmarken ---------------------------------------------------------------------------------
same("Marke aus Umlauten", djs_reading_slug("Geschäftliche Folgen"), "geschaeftliche-folgen");
same("Marke ohne Satzzeichen", djs_reading_slug("Einordnung: Kontrolle vs. Abhängigkeit"), "einordnung-kontrolle-vs-abhaengigkeit");
same("Marke mit Gedankenstrich", djs_reading_slug("Support in der Theorie – und in der Praxis"), "support-in-der-theorie-und-in-der-praxis");
same("Marke behaelt andere Schriften", djs_reading_slug("Вывод 2"), "вывод-2");
same("Marke aus nichts", djs_reading_slug(" – "), "");

$html = '<p id="fazit">Vorab</p>'
    . '<h2 class="wp-block-heading">Geschäftliche Folgen</h2><p>a</p>'
    . "<h2 class='x' id='eigene'>Mit eigener Marke</h2>"
    . "<H2>Fazit</H2>"
    . "<h2>Fazit</h2>"
    . "<h2><em>A</em> &amp;\n  B</h2>"
    . "<h2> <span></span> </h2>"
    . "<h2>?!</h2>"
    . "<h3>Unterpunkt</h3>";
[$out, $toc] = djs_reading_anchors($html);
same("Verzeichnis: Ueberschriften der Reihe nach", array_column($toc, "text"), ["Geschäftliche Folgen", "Mit eigener Marke", "Fazit", "Fazit", "A & B", "?!"]);
same("Verzeichnis: Marken", array_column($toc, "id"), ["geschaeftliche-folgen", "eigene", "fazit-2", "fazit-3", "a-b", "section"]);
check("id vorn, Klasse bleibt", str_contains($out, '<h2 id="geschaeftliche-folgen" class="wp-block-heading">Geschäftliche Folgen</h2>'), $out);
check("vorhandene id bleibt unveraendert", str_contains($out, "<h2 class='x' id='eigene'>Mit eigener Marke</h2>"));
check("Grossschreibung erkannt (klein ausgegeben)", str_contains($out, '<h2 id="fazit-2">Fazit</h2><h2 id="fazit-3">'), $out);
check("Doppelte Ueberschrift eindeutig", str_contains($out, '<h2 id="fazit-3">Fazit</h2>'));
check("Inhalt der Ueberschrift bleibt", str_contains($out, "<h2 id=\"a-b\"><em>A</em> &amp;\n  B</h2>"));
check("leere h2 bleibt ohne Marke", str_contains($out, "<h2> <span></span> </h2>"));
check("h3 bleibt unberuehrt", str_contains($out, "<h3>Unterpunkt</h3>"));
same("Text ohne h2 bleibt gleich", djs_reading_anchors("<p>Nur Text</p>"), ["<p>Nur Text</p>", []]);
[$again, $toc2] = djs_reading_anchors($out);
same("Zweiter Lauf aendert nichts", $again, $out);
same("Zweiter Lauf: dieselben Marken", array_column($toc2, "id"), array_column($toc, "id"));
same("Merker: leer zu Beginn", djs_reading_toc(), []);
djs_reading_toc($toc);
same("Merker: gesetzt", djs_reading_toc(), $toc);

// --- Vorlagen, Skript, CSS und Build --------------------------------------------------------------
$read = static fn(string $path): string => (string) file_get_contents($root . "/" . $path);
$sidebar  = $read("sidebar.php");
$single   = $read("template-parts/content/content-single.php");
$template = $read("template-parts/content/reading-toc.php");
$js       = $read("assets/js/reading.js");
$css      = $read("src/css/style-options.css");
check("Seitenspalte fragt das Verzeichnis ab", str_contains($sidebar, "djs_reading_toc_shown()") && str_contains($sidebar, "template-parts/content/reading-toc"));
check("Seitenspalte auch ohne Widgets, wenn es ein Verzeichnis gibt", str_contains($sidebar, '!$widgets && !$toc'));
check("Layout haelt die Spalte fuer das Verzeichnis", str_contains($read("functions/theme/layout.php"), "djs_reading_side("));
check("Beitrag zeigt Lesezeit und Woerter", str_contains($single, "djs_reading_active()") && str_contains($single, "djs_reading_info("));
check("functions.php laedt reading.php", str_contains($read("functions.php"), "'theme/reading'"));
check("Build erzeugt reading.min.js", str_contains($read("package.json"), "assets/js/reading.js -c -m -o assets/dist/reading.min.js"));
foreach (["data-reading-toc", "data-reading-progress", "reading-toc__link", "reading-toc__list"] as $hook) {
    check("Vorlage und Skript: $hook", str_contains($template, $hook) && str_contains($js, $hook));
}
check("Vorlage: Verzeichnis benannt (aria-labelledby)", (bool) preg_match('/aria-labelledby="reading-toc-title".*id="reading-toc-title"/s', $template));
check("Vorlage: Anteil nur mit Skript", (bool) preg_match('/data-reading-progress data-script-only data-text=/', $template));
check("Skript: aktueller Abschnitt mit aria-current", str_contains($js, 'setAttribute("aria-current", "location")'));
foreach (["is-current", "is-done", "is-reading", "--read-progress"] as $name) {
    check("Skript und CSS: $name", str_contains($js, $name) && str_contains($css, $name));
}

echo "reading.test.php: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
