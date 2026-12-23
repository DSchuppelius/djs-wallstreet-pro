<?php
/*
 * Created on   : Wed Dec 23 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : section-heading.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Abschnittsueberschrift (djs_section_heading() in functions/theme/posttypes.php) und
 * die Stil-Einstellung "Abschnittskopf" (section_head), ohne WordPress: php tests/section-heading.test.php
 *   - Mittig (Vorgabe): weder Rubrik noch Link im Kopf, der Knopf steht wie bisher unter dem Abschnitt.
 *   - Links/Gross: der Link zur Gesamtansicht steht im Kopf (neues Fenster mit rel="noopener"), der Knopf
 *     darunter entfaellt; ohne Adresse oder Text gibt es keinen.
 *   - Gross: laufende Nummer zweistellig, Rubrik aus dem Feld oder dem Namen der Liste, maskiert; ohne
 *     Schluessel nur die Nummer. Eine leere Ueberschrift gibt nichts aus und zaehlt nicht mit.
 *   - Rubriken: Vorgaben im Setup fuer genau die Schluessel der Liste; die Vorlagen nennen nur bekannte.
 *   - Die Startseiten-Abschnitte mit Link geben den Knopf nur noch ueber djs_section_more() aus.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
function __($text, $domain = "") { return $text; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES); }
function esc_url($url) { return htmlspecialchars((string) $url, ENT_QUOTES); }
function wp_kses_post($text) { return (string) $text; }
function djs_accent_style(): string { return "classic"; }
function djs_accent_heading_markup(string $style, string $title, int $number): string { return ""; }
function the_show_all($link, $text, $target = false, $button_class = "more blog") {
    echo '<div class="show-all-btn"><a href="' . $link . '" class="btn ' . $button_class . '">' . $text . "</a></div>";
}
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static array $values = [];
    public static function instance(): self { return new self(); }
    public function get(string $name) { return self::$values[$name] ?? null; }
}

$root = dirname(__DIR__);
require $root . "/functions/theme/style_options.php";
require $root . "/functions/theme/posttypes.php";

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

/** Ausgabe und Rueckgabe einer Ueberschrift: [html, link im kopf]. */
function heading(string $style, array $args = [], string $title = "Meine Toolbox", string $text = "Rechner"): array {
    DJS_Wallstreet_Pro_Theme_Setup::$values["section_head"] = $style;
    ob_start();
    $in_head = djs_section_heading($title, $text, "h2", $args);
    return [(string) ob_get_clean(), $in_head];
}

/** Ausgabe von djs_section_more(). */
function below(array $more, bool $in_head): string {
    ob_start();
    djs_section_more($more, $in_head);
    return (string) ob_get_clean();
}

$more = ["link" => "https://example.org/toolbox/", "text" => "Alle Tools anzeigen", "class" => "project"];

// --- Mittig (Vorgabe) -----------------------------------------------------------------------------
foreach ([null, "center", "gibt-es-nicht"] as $style) {
    [$html, $in_head] = heading((string) $style, ["kicker" => "tools", "more" => $more]);
    $shown = var_export($style, true);
    check("mittig ($shown): Titel und Text", str_contains($html, '<h2 class="section-heading__title">Meine Toolbox</h2>') && str_contains($html, '<p class="section-heading__text">Rechner</p>'));
    check("mittig ($shown): keine Rubrik", !str_contains($html, "section-heading__kicker"));
    check("mittig ($shown): kein Link im Kopf", !$in_head && !str_contains($html, "section-heading__more"));
    check("mittig ($shown): Knopf darunter wie bisher", below($more, $in_head) === '<div class="show-all-btn"><a href="https://example.org/toolbox/" class="btn project">Alle Tools anzeigen</a></div>');
}

// --- Links und Gross: Link im Kopf ------------------------------------------------------------------
foreach (["start", "kicker"] as $style) {
    [$html, $in_head] = heading($style, ["more" => $more]);
    check("$style: Link im Kopf", $in_head && (bool) preg_match('~<a class="section-heading__more" href="https://example.org/toolbox/"><span>Alle Tools anzeigen</span><span class="material-icons" aria-hidden="true">arrow_forward</span></a>\s*</header>~', $html), $html);
    check("$style: kein Knopf darunter", below($more, $in_head) === "");
    [$html] = heading($style, ["more" => $more + ["target" => "1"]]);
    check("$style: neues Fenster mit noopener", str_contains($html, '<a class="section-heading__more" href="https://example.org/toolbox/" target="_blank" rel="noopener">'));
    foreach ([[], ["link" => "", "text" => "Alle"], ["link" => "/blog/", "text" => "  "]] as $empty) {
        [$html, $in_head] = heading($style, ["more" => $empty]);
        check("$style: ohne Adresse oder Text kein Link", !$in_head && !str_contains($html, "section-heading__more"), json_encode($empty));
        check("$style: ohne Adresse oder Text auch kein Knopf", below($empty, $in_head) === "");
    }
    [$html, $in_head] = heading($style, ["more" => ["link" => "/blog/", "text" => "Alle <b>Beitraege</b>"]]);
    check("$style: Text des Links maskiert", str_contains($html, "<span>Alle &lt;b&gt;Beitraege&lt;/b&gt;</span>"));
    [$html] = heading($style, ["kicker" => "tools"]);
    check("$style ohne Link: kein Link im Kopf", !str_contains($html, "section-heading__more"));
}
[$html] = heading("start", ["kicker" => "tools"]);
check("links: keine Rubrik", !str_contains($html, "section-heading__kicker"));

// --- Gross: Nummer und Rubrik ---------------------------------------------------------------------
DJS_Wallstreet_Pro_Theme_Setup::$values = [];
[$first] = heading("kicker", ["kicker" => "tools"]);
preg_match('~<span class="section-heading__num" aria-hidden="true">(\d+)</span>~', $first, $m);
$number = (int) ($m[1] ?? 0);
check("gross: Nummer vor dem Titel", $number > 0 && strpos($first, "section-heading__kicker") < strpos($first, "section-heading__title"), $first);
check("gross: Rubrik aus der Liste", str_contains($first, '<span class="section-heading__label">Toolbox</span>'));
[$next] = heading("kicker", ["kicker" => "blog"]);
check("gross: Nummer zaehlt weiter, zweistellig", str_contains($next, '<span class="section-heading__num" aria-hidden="true">' . sprintf("%02d", $number + 1) . "</span>"), $next);
[$empty, $in_head] = heading("kicker", ["kicker" => "blog", "more" => $more], "", "");
check("gross: leere Ueberschrift gibt nichts aus", $empty === "" && !$in_head);
check("leere Ueberschrift: Knopf darunter bleibt", below($more, $in_head) !== "");
[$after] = heading("kicker", ["kicker" => "blog"]);
check("gross: leere Ueberschrift zaehlt nicht mit", str_contains($after, ">" . sprintf("%02d", $number + 2) . "</span>"), $after);
DJS_Wallstreet_Pro_Theme_Setup::$values = ["section_kicker_services" => "  Meine <i>Interessen</i> "];
[$html] = heading("kicker", ["kicker" => "services"]);
check("gross: Rubrik aus dem Feld, maskiert", str_contains($html, '<span class="section-heading__label">Meine &lt;i&gt;Interessen&lt;/i&gt;</span>'), $html);
DJS_Wallstreet_Pro_Theme_Setup::$values = ["section_kicker_services" => "   "];
[$html] = heading("kicker", ["kicker" => "services"]);
check("gross: leeres Feld = Name aus der Liste", str_contains($html, '<span class="section-heading__label">Services</span>'));
foreach ([[], ["kicker" => "gibt-es-nicht"]] as $args) {
    [$html] = heading("kicker", $args);
    check("gross: ohne bekannten Schluessel nur die Nummer", str_contains($html, "section-heading__num") && !str_contains($html, "section-heading__label"), json_encode($args));
}
check("unbekannte Rubrik ist leer", djs_section_kicker("gibt-es-nicht") === "");

// --- Rubriken: Setup und Vorlagen -----------------------------------------------------------------
$keys = array_keys(djs_section_kicker_defaults());
preg_match_all('~"section_kicker_([a-z]+)"\s*=>\s*""~', (string) file_get_contents($root . "/theme_setup_data.php"), $setup);
check("Setup: leere Vorgabe fuer genau die Rubriken der Liste", $setup[1] === $keys, implode(", ", $setup[1]));
foreach (djs_section_kicker_defaults() as $key => $name) {
    check("Rubrik $key hat einen Namen", trim($name) !== "");
}
$named = [];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $path = str_replace("\\", "/", (string) $file);
    if (!str_ends_with($path, ".php") || preg_match('~/(vendor|node_modules|tests|\.git)/~', $path)) {
        continue;
    }
    $code = (string) file_get_contents($path);
    foreach (["djs_section_heading(" => "Ueberschrift"] as $call => $label) {
        if (!str_contains($code, $call) || str_ends_with($path, "/functions/theme/posttypes.php")) {
            continue;
        }
        preg_match_all('~"kicker"\s*=>\s*"([a-z]+)"~', $code, $found);
        foreach ($found[1] as $key) {
            $named[$key] = true;
            check("Vorlage nennt eine bekannte Rubrik: $key", in_array($key, $keys, true), $path);
        }
    }
}
$strip = (string) file_get_contents($root . "/template-parts/global/logo-strip.php");
check("Logo-Leiste: Rubrik clients/partners aus dem Typ", str_contains($strip, '"kicker" => $type . "s"') && in_array("clients", $keys, true) && in_array("partners", $keys, true));
foreach (array_diff($keys, ["clients", "partners"]) as $key) {
    check("Rubrik $key wird in einer Vorlage genutzt", isset($named[$key]));
}

// --- Startseite: Knopf nur ueber djs_section_more() ------------------------------------------------
foreach (["template-parts/home/blog/blog-layout.php", "template-parts/index/index-tools.php", "template-parts/index/index-portfolio.php"] as $template) {
    $code = (string) file_get_contents($root . "/" . $template);
    check("$template: Link an die Ueberschrift, Knopf ueber djs_section_more()",
        (bool) preg_match('~\$more_in_head = djs_section_heading\([^;]*"more" => \$more\]\);~', $code)
        && str_contains($code, 'djs_section_more($more, $more_in_head);')
        && !str_contains($code, "the_show_all("));
}

echo $failed ? "$failed fehlgeschlagen, $passed bestanden\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
