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
 *   - Lesezeit: gerundete Minuten bei 200 Woertern je Minute, mindestens eine; ohne Text (nur Bild) keine Zeile.
 *   - Sprungmarken: jede Ueberschrift h2 bis h6 mit Text bekommt eine id aus ihrem Text, eindeutig im
 *     Dokument; vorhandene ids bleiben und stehen so im Verzeichnis, Attribute bleiben, leere zaehlen nicht.
 *     Ueberschriften ausserhalb der Gliederung bleiben unberuehrt: in Zitat, Abbildung, aufklappbarem Bereich,
 *     Tabellenzelle, Einwilligungs-Platzhalter und Jetpacks Anhaengen, auch tief darin; Kommentare und
 *     Skripte ebenso. Ein schliessendes Tag ohne offenes Element stoert nicht.
 *   - Einruecktiefe aus der Verschachtelung (h2 -> h4 ist eine Stufe), hoechstens DJS_READING_DEEPEST.
 *   - Vorlage: verschachtelte Listen, ausgeglichen, Nummern nur auf der obersten Ebene.
 *   - Der Filter liest vor Jetpacks Teilen-Leiste (Prioritaet 19).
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
same("Verzeichnis: Ueberschriften der Reihe nach", array_column($toc, "text"), ["Geschäftliche Folgen", "Mit eigener Marke", "Fazit", "Fazit", "A & B", "?!", "Unterpunkt"]);
same("Verzeichnis: Marken", array_column($toc, "id"), ["geschaeftliche-folgen", "eigene", "fazit-2", "fazit-3", "a-b", "section", "unterpunkt"]);
check("id vorn, Klasse bleibt", str_contains($out, '<h2 id="geschaeftliche-folgen" class="wp-block-heading">Geschäftliche Folgen</h2>'), $out);
check("vorhandene id bleibt unveraendert", str_contains($out, "<h2 class='x' id='eigene'>Mit eigener Marke</h2>"));
check("Grossschreibung erkannt (klein ausgegeben)", str_contains($out, '<h2 id="fazit-2">Fazit</h2><h2 id="fazit-3">'), $out);
check("Doppelte Ueberschrift eindeutig", str_contains($out, '<h2 id="fazit-3">Fazit</h2>'));
check("Inhalt der Ueberschrift bleibt", str_contains($out, "<h2 id=\"a-b\"><em>A</em> &amp;\n  B</h2>"));
check("leere h2 bleibt ohne Marke", str_contains($out, "<h2> <span></span> </h2>"));
check("h3 bekommt eine Marke", str_contains($out, '<h3 id="unterpunkt">Unterpunkt</h3>'), $out);
same("Verzeichnis: Ebenen", array_column($toc, "level"), [2, 2, 2, 2, 2, 2, 3]);
same("Text ohne h2 bleibt gleich", djs_reading_anchors("<p>Nur Text</p>"), ["<p>Nur Text</p>", []]);
[$again, $toc2] = djs_reading_anchors($out);
same("Zweiter Lauf aendert nichts", $again, $out);
same("Zweiter Lauf: dieselben Marken", array_column($toc2, "id"), array_column($toc, "id"));
// Ausserhalb der Gliederung
$outside = '<h2>Vorn</h2>'
    . '<blockquote class="wp-block-quote"><h3>Zitiert</h3><p>x</p></blockquote>'
    . '<figure class="wp-block-embed"><div class="wp-block-embed__wrapper"><div class="cookies"><h3>Externer Inhalt</h3><div class="inner cookies"><p>Zustimmen</p></div></div></div></figure>'
    . '<div class="cookies djs-script-notice"><h3>Externe Skripte</h3><div class="inner cookies"></div></div>'
    . '<div class="x"><section class="y"><div class="sharedaddy sd-sharing-enabled"><div class="sd-block"><h3 class="sd-title">Teilen mit:</h3></div></div></section></div>'
    . "<div id='jp-relatedposts' class='jp-relatedposts'><h3 class=\"jp-relatedposts-headline\">Ähnlich</h3></div>"
    . '<details><summary>Mehr</summary><h4>Versteckt</h4></details>'
    . '<table><tr><td><h4>In der Zelle</h4></td></tr></table>'
    . '<!-- <h2>Auskommentiert</h2> --><script>var h = "<h2>Im Skript</h2>";</script>'
    . '</p><div class="cookiesfrei"><h3>Klasse nur aehnlich</h3></div>'
    . '<img src="a.png" alt="<b>"><br/><h3>Nach leeren Elementen</h3>'
    . '<h2>Hinten</h2>';
[$outside_html, $outside_toc] = djs_reading_anchors($outside);
same("Ausserhalb der Gliederung: nur Ueberschriften des Beitrags", array_column($outside_toc, "text"), ["Vorn", "Klasse nur aehnlich", "Nach leeren Elementen", "Hinten"]);
foreach (["<h3>Zitiert</h3>", "<h3>Externer Inhalt</h3>", "<h3>Externe Skripte</h3>", '<h3 class="sd-title">Teilen mit:</h3>', "<h4>Versteckt</h4>", "<h4>In der Zelle</h4>", "<!-- <h2>Auskommentiert</h2> -->", '"<h2>Im Skript</h2>"'] as $kept) {
    check("ausserhalb bleibt unberuehrt: $kept", str_contains($outside_html, $kept), $outside_html);
}

// Einruecktiefe
same("Tiefe: jede Ebene eine Stufe", djs_reading_depths(array_map(fn($l) => ["level" => $l], [2, 3, 4, 5, 2])), [0, 1, 2, 3, 0]);
same("Tiefe: h2 -> h4 ist eine Stufe", djs_reading_depths(array_map(fn($l) => ["level" => $l], [2, 4, 3, 4])), [0, 1, 1, 2]);
same("Tiefe: Beitrag beginnt mit h3", djs_reading_depths(array_map(fn($l) => ["level" => $l], [3, 3, 2, 3])), [0, 0, 0, 1]);
same("Tiefe: hoechstens DJS_READING_DEEPEST", djs_reading_depths(array_map(fn($l) => ["level" => $l], [2, 3, 4, 5, 6, 6])), [0, 1, 2, 3, 3, 3]);
same("Tiefe: leer", djs_reading_depths([]), []);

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
check("Beitrag zeigt Lesezeit und Woerter, nur mit Text", str_contains($single, "djs_reading_active()") && str_contains($single, "djs_reading_meta("));
check("functions.php laedt reading.php", str_contains($read("functions.php"), "'theme/reading'"));
check("Build erzeugt reading.min.js", str_contains($read("package.json"), "assets/js/reading.js -c -m -o assets/dist/reading.min.js"));
foreach (["data-reading-toc", "data-reading-progress", "reading-toc__link", "reading-toc__list"] as $hook) {
    check("Vorlage und Skript: $hook", str_contains($template, $hook) && str_contains($js, $hook));
}
check("Vorlage: Verzeichnis benannt (aria-labelledby)", (bool) preg_match('/aria-labelledby="reading-toc-title".*id="reading-toc-title"/s', $template));
check("Vorlage: Anteil nur mit Skript", (bool) preg_match('/data-reading-progress data-script-only data-text=/', $template));
check("Skript: aktueller Abschnitt mit aria-current", str_contains($js, 'setAttribute("aria-current", "location")'));
foreach (["is-current", "is-done", "is-within", "is-reading", "--read-progress", "reading-toc__sub"] as $name) {
    check("Skript und CSS: $name", str_contains($js, $name) && str_contains($css, $name));
}

check("Filter vor Jetpacks Teilen-Leiste (19)", DJS_READING_PRIORITY < 19 && str_contains($read("functions/theme/reading.php"), 'add_filter("the_content", "djs_reading_content", DJS_READING_PRIORITY);'));
foreach (["reading-toc__sub", "djs_reading_depths("] as $hook) {
    check("Vorlage: $hook", str_contains($template, $hook));
}

// Vorlage ausgeben: Ebenen 2, 3, 4, 3, 2, 2 -> verschachtelte Listen
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES); }
function esc_html_e($text, $domain = "") { echo esc_html($text); }
function esc_attr_e($text, $domain = "") { echo esc_attr($text); }
function _n($single, $plural, $number, $domain = "") { return $number === 1 ? $single : $plural; }
function number_format_i18n($number) { return (string) $number; }
function strip_shortcodes($text) { return $text; }
class WP_Post { public $post_content = "<p>Ein kurzer Text</p>"; }
function djs_widget_icons_enabled(): bool { return $GLOBALS["icons_on"]; }
$args = ["post" => new WP_Post(), "toc" => array_map(fn($l, $i) => ["id" => "m$i", "text" => "Punkt $i", "level" => $l], [2, 3, 4, 3, 2, 2], range(1, 6))];
$render = static function (bool $icons) use ($root, $args): string {
    $GLOBALS["icons_on"] = $icons;
    ob_start();
    include $root . "/template-parts/content/reading-toc.php";
    return (string) preg_replace('/\s+</', '<', (string) ob_get_clean());
};
$list = $render(true);
same("Meta-Zeile mit Text", djs_reading_meta(new WP_Post()), ["words" => 3, "minutes" => 1]);
$bild               = new WP_Post();
$bild->post_content = '<figure class="wp-block-image size-full"><img src="a.png" alt="" /></figure>';
same("Meta-Zeile ohne Text (nur ein Bild): keine", djs_reading_meta($bild), null);
check("Vorlage: Symbol vor dem Titel mit \"Symbole in der Seitenspalte\"", str_contains($list, 'id="reading-toc-title"><span class="material-icons widget-icon" aria-hidden="true">toc</span>Contents</h2>'), $list);
check("Vorlage: ohne Symbole auch der Titel ohne", str_contains($render(false), 'id="reading-toc-title">Contents</h2>'));
check("Vorlage: Listen ausgeglichen", substr_count($list, "<ol") === substr_count($list, "</ol>") && substr_count($list, "<li>") === substr_count($list, "</li>"), $list);
check("Vorlage: zwei Unterlisten, eine davon in der anderen", substr_count($list, '<ol class="reading-toc__sub">') === 2 && str_contains($list, 'Punkt 2</span></a><ol class="reading-toc__sub"><li><a class="reading-toc__link" href="#m3">'), $list);
check("Vorlage: zurueck auf die oberste Ebene", str_contains($list, "Punkt 4</span></a></li></ol></li><li><a class=\"reading-toc__link\" href=\"#m5\">"), $list);
same("Vorlage: Nummern nur oben", preg_match_all('/reading-toc__num">(\d+)</', $list, $nums) ? $nums[1] : [], ["1", "2", "3"]);
check("Vorlage: jeder Eintrag mit Haken", substr_count($list, "reading-toc__check") === 6);

echo "reading.test.php: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
