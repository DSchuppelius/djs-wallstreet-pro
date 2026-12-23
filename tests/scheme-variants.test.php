<?php
/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : scheme-variants.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Einstellungen je Farbschema (functions/theme/color_schemes.php), ohne WordPress:
 * php tests/scheme-variants.test.php
 *   - djs_color_schemes_shown(): ein Schema bei fester Wahl, beide bei "Automatisch", mit dem
 *     Umschalter fuer Besucher und in der Vorschau des Customizers.
 *   - djs_scheme_value(): eigener Wert des Schemas, sonst der gemeinsame von WordPress; ungueltige
 *     Werte werden leer; die Hintergrundfarbe auf ihrer Vorgabe zaehlt nicht.
 *   - Hintergrund: Variablen je Schema nur fuer Schemata, die erscheinen koennen; kleine Bilder fuer
 *     schmale Bildschirme; feste Ebene nur mit Bild und "fixed"; Lage und Groesse wie in WordPress
 *     geprueft; ohne Hintergrund keine Ausgabe am body.
 *   - Logo: eines, solange beide Schemata dasselbe zeigen; sonst je Schema eines mit eigener Klasse,
 *     das des eingestellten Schemas sofort geladen, das andere erst bei Bedarf.
 *   - Logo der Ladeblende: ohne eigenes keines (die Blende zeigt den Kopf wie bisher); sonst je Schema
 *     das eigene, ohne eigenes das Logo der Seite in diesem Schema; Breite begrenzt.
 *   - Schleier: auf 0 bis 100 begrenzt; die Vorgaben in djs_theme_mod_defaults() sind die Rueckfaelle
 *     in tokens.css, und tokens.css bildet jede Variable in jedem Schema-Block ab.
 *   - Die Bedienseite der Vorschau (controls.js) kennt alle Einstellungen je Schema.
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

// --- WordPress-Ersatz -------------------------------------------------------------------------
$mods    = [];       // gespeicherte Theme-Mods
$wp      = [];       // Zustand: mode, toggle, preview, attachment_images
function add_action(...$args): bool { return true; }
function add_filter(...$args): bool { return true; }
function apply_filters($hook, $value) { return $value; }
function get_theme_mod($name, $default = false) { return array_key_exists($name, $GLOBALS["mods"]) ? $GLOBALS["mods"][$name] : $default; }
function get_theme_support($feature, $key = null) {
    $support = [
        "custom-background" => ["default-color" => "000000", "default-image" => "https://example.org/theme/page-bg.jpg", "default-repeat" => "no-repeat", "default-position-x" => "center", "default-position-y" => "center", "default-attachment" => "fixed", "default-size" => "auto"],
    ];
    return $key === null ? isset($support[$feature]) : ($support[$feature][$key] ?? false);
}
// wie WordPress: Bild und Farbe mit der Vorgabe des Themes
function get_background_image() { return (string) get_theme_mod("background_image", get_theme_support("custom-background", "default-image")); }
function get_background_color() { return (string) get_theme_mod("background_color", get_theme_support("custom-background", "default-color")); }
function is_customize_preview() { return !empty($GLOBALS["wp"]["preview"]); }
function absint($value) { return abs((int) $value); }
function esc_url_raw($url) { return preg_match('~^https?://~', (string) $url) ? (string) $url : ""; }
function esc_url($url) { return esc_url_raw($url); }
function set_url_scheme($url) { return $url; }
function sanitize_hex_color_no_hash($color) {
    $color = ltrim((string) $color, "#");
    return $color === "" ? "" : (preg_match('|^([A-Fa-f0-9]{3}){1,2}$|', $color) ? $color : null);
}
function get_bloginfo($show = "", $filter = "") { return "Beispiel"; }
function wp_get_attachment_image($id, $size, $icon, $attr) {
    $out = "<img src=\"/bild-{$id}.png\"";
    foreach ($attr as $name => $value) {
        $out .= " {$name}=\"{$value}\"";
    }
    return $out . ">";
}
function djs_background_image_small(string $url): string { return $GLOBALS["wp"]["small"][$url] ?? ""; }
// Farbmodus wie frame.php, ohne Setup
function djs_color_scheme(): string { return $GLOBALS["wp"]["scheme"] ?? "dark"; }
function djs_color_mode(): string { return ($GLOBALS["wp"]["auto"] ?? false) ? "auto" : djs_color_scheme(); }
function djs_color_mode_toggle_enabled(): bool { return (bool) ($GLOBALS["wp"]["toggle"] ?? false); }

/** Vorgaben und djs_theme_mod() aus custom_style.php (die Datei braucht sonst das Setup) */
$quelle = file_get_contents($wurzel . "/functions/scripts/custom_style.php");
preg_match('/function djs_theme_mod_defaults\(\): array \{.*?\n\}/s', $quelle, $m1);
preg_match('/function djs_theme_mod\(string \$name\) \{.*?\n\}/s', $quelle, $m2);
eval($m1[0] . "\n" . $m2[0]);

require $wurzel . "/functions/theme/color_schemes.php";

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
function stand(array $mods, array $wp = []): void {
    $GLOBALS["mods"] = $mods;
    $GLOBALS["wp"]   = $wp;
}

// --- Schemata, die erscheinen koennen ----------------------------------------------------------
foreach ([
    "fest dunkel"            => [["scheme" => "dark"], ["dark"]],
    "fest hell"              => [["scheme" => "light"], ["light"]],
    "automatisch"            => [["auto" => true], ["dark", "light"]],
    "Umschalter"             => [["scheme" => "dark", "toggle" => true], ["dark", "light"]],
    "Vorschau im Customizer" => [["scheme" => "light", "preview" => true], ["dark", "light"]],
] as $name => [$state, $expected]) {
    stand([], $state);
    check("Schemata: $name", djs_color_schemes_shown() === $expected, var_export(djs_color_schemes_shown(), true));
}

// --- Wert je Schema ------------------------------------------------------------------------------
stand(["custom_logo" => 5], ["auto" => true]);
check("Logo: gemeinsames gilt in beiden", djs_scheme_values("custom_logo") === ["dark" => 5, "light" => 5]);
stand(["custom_logo" => 5, "custom_logo_light" => "7"], ["auto" => true]);
check("Logo: eigenes des hellen Schemas", djs_scheme_values("custom_logo") === ["dark" => 5, "light" => 7]);
stand(["custom_logo_dark" => "kaputt", "custom_logo_light" => -3], ["auto" => true]);
check("Logo: ungueltig wird leer, negativ zaehlt als Betrag wie absint()", djs_scheme_values("custom_logo") === ["dark" => 0, "light" => 3], var_export(djs_scheme_values("custom_logo"), true));
stand(["background_color" => "000000"], ["auto" => true]);
check("Farbe: Vorgabe von WordPress zaehlt nicht", djs_scheme_values("background_color") === ["dark" => "", "light" => ""]);
stand(["background_color" => "ABCDEF", "background_color_light" => "#fff", "background_color_dark" => "zzz"], ["auto" => true]);
check("Farbe: ohne #, klein, ungueltig = gemeinsame", djs_scheme_values("background_color") === ["dark" => "abcdef", "light" => "fff"], var_export(djs_scheme_values("background_color"), true));
stand(["background_image_light" => "javascript:alert(1)"], ["auto" => true]);
check("Bild: unsichere Adresse wird leer, dann gilt das gemeinsame", djs_scheme_value("background_image", "light") === "https://example.org/theme/page-bg.jpg");
check("unbekannte Einstellung", djs_scheme_value("header_image", "dark") === null);
check("unbekanntes Schema", djs_scheme_value("custom_logo", "sepia") === null);

// --- Hintergrund -----------------------------------------------------------------------------------
$hell   = "https://example.org/uploads/hell.jpg";
$dunkel = "https://example.org/theme/page-bg.jpg";

stand(["background_image_light" => $hell, "background_color_light" => "eef2f7", "background_veil_light" => 40], ["scheme" => "dark"]);
$vars = djs_scheme_background_vars();
check("fest dunkel: nur Variablen des dunklen Bilds", isset($vars["--page-bg-image-dark"]) && !isset($vars["--page-bg-image-light"]) && !isset($vars["--page-bg-color-light"]), var_export($vars, true));
check("Schleier stehen immer da", ($vars["--page-veil-dark"] ?? "") === "0%" && ($vars["--page-veil-light"] ?? "") === "40%");

stand(["background_image_light" => $hell, "background_color_light" => "eef2f7"], ["scheme" => "dark", "toggle" => true, "small" => [$hell => "https://example.org/uploads/hell-1024x640.jpg"]]);
$css = djs_page_background_css();
check("Umschalter: Bild je Schema", str_contains($css, "--page-bg-image-dark:url('$dunkel')") && str_contains($css, "--page-bg-image-light:url('$hell')"), $css);
check("Umschalter: Farbe nur, wo eine gesetzt ist", str_contains($css, "--page-bg-color-light:#eef2f7") && !str_contains($css, "--page-bg-color-dark"), $css);
check("feste Ebene und Ladeblende nehmen das Bild des Schemas", str_contains($css, ".page-backdrop{background-image:var(--page-bg-image);") && str_contains($css, "#page_fader{background-image:var(--page-bg-image);") && str_contains($css, "background-color:var(--theme-background-color)"), $css);
check("kleines Bild nur fuer das Schema, das eines hat", str_contains($css, "@media (max-width:782px){:root{--page-bg-image-light:url('https://example.org/uploads/hell-1024x640.jpg');}}"), $css);
check("Geometrie wie WordPress: Vorgaben des Themes", str_contains($css, "background-size:auto;background-repeat:no-repeat;background-position:center center;"), $css);

ob_start();
djs_custom_background_cb();
$body = ob_get_clean();
check("body: fest = nur die Farbe des Schemas", $body === "<style id=\"custom-background-css\">body.custom-background{background-color:var(--page-bg-color);}</style>\n", $body);

stand(["background_image_light" => $hell, "background_attachment" => "scroll", "background_size" => "cover", "background_position_x" => "links", "background_repeat" => "kachel"], ["auto" => true]);
check("mitlaufend: keine feste Ebene", !djs_background_is_fixed() && !str_contains(djs_page_background_css(), ".page-backdrop"));
ob_start();
djs_custom_background_cb();
$body = ob_get_clean();
check("mitlaufend: Bild am body, unbekannte Werte wie WordPress", str_contains($body, "background-image:var(--page-bg-image);background-position:left center;background-size:cover;background-repeat:repeat;background-attachment:scroll;"), $body);

stand(["background_image" => ""], ["scheme" => "light"]);
check("ohne Bild und Farbe: kein Hintergrund", !djs_page_background_present() && !djs_background_is_fixed());
ob_start();
djs_custom_background_cb();
check("ohne Hintergrund: keine Ausgabe", ob_get_clean() === "");
check("ohne Bild: nur die Variablen", djs_page_background_css() === ":root{--page-veil-dark:0%;--page-veil-light:94%;}", djs_page_background_css());
stand(["background_image" => "", "background_image_dark" => $dunkel], ["scheme" => "light"]);
check("Bild nur fuer ein Schema, das nicht erscheint: kein Hintergrund", !djs_page_background_present());
stand(["background_image" => "", "background_image_dark" => $dunkel], ["scheme" => "light", "toggle" => true]);
check("Bild nur fuer das dunkle Schema mit Umschalter: Hintergrund", djs_page_background_present() && djs_background_is_fixed());

// --- Logo ----------------------------------------------------------------------------------------
stand(["custom_logo" => 5], ["scheme" => "dark", "toggle" => true]);
$html = djs_logo_markup();
check("Logo: dasselbe in beiden Schemata = ein Bild", substr_count($html, "<img") === 1 && !str_contains($html, "custom-logo--") && str_contains($html, 'loading="eager"'), $html);
stand(["custom_logo" => 5, "custom_logo_light" => 7], ["scheme" => "dark", "toggle" => true]);
$html = djs_logo_markup();
check("Logo: zwei Bilder mit Klasse je Schema", substr_count($html, "<img") === 2 && str_contains($html, 'src="/bild-5.png" class="custom-logo custom-logo--dark" loading="eager"') && str_contains($html, 'src="/bild-7.png" class="custom-logo custom-logo--light" loading="lazy"'), $html);
check("Logo: Name der Website als Alternativtext an beiden", substr_count($html, 'alt="Beispiel"') === 2, $html);
stand(["custom_logo" => 5, "custom_logo_light" => 7], ["auto" => true]);
check("Logo automatisch: beide erst bei Bedarf", substr_count(djs_logo_markup(), 'loading="lazy"') === 2, djs_logo_markup());
stand(["custom_logo" => 5, "custom_logo_light" => 7], ["scheme" => "dark"]);
check("Logo fest dunkel: nur das dunkle", substr_count(djs_logo_markup(), "<img") === 1 && str_contains(djs_logo_markup(), "bild-5"));
stand(["custom_logo_light" => 7], ["scheme" => "dark", "toggle" => true]);
check("Logo nur im hellen Schema: gilt in beiden, sonst stuende im dunklen weder Logo noch Titel", djs_has_logo() && substr_count(djs_logo_markup(), "<img") === 1 && !str_contains(djs_logo_markup(), "custom-logo--") && str_contains(djs_logo_markup(), "bild-7"), djs_logo_markup());
stand([], ["scheme" => "dark", "toggle" => true]);
check("kein Logo", !djs_has_logo() && djs_logo_markup() === "");

// --- Logo der Ladeblende -----------------------------------------------------------------------------
stand(["custom_logo" => 5, "custom_logo_light" => 7], ["scheme" => "dark", "toggle" => true]);
check("Ladeblende ohne eigenes Logo: keines, die Blende zeigt den Kopf", djs_fader_logo_ids() === [] && djs_fader_logo_markup() === "");
stand(["custom_logo" => 5, "page_fader_logo" => 9], ["scheme" => "dark", "toggle" => true]);
check("Ladeblende: gemeinsames in beiden = ein Bild", djs_fader_logo_ids() === ["dark" => 9, "light" => 9] && substr_count(djs_fader_logo_markup(), "<img") === 1 && str_contains(djs_fader_logo_markup(), 'src="/bild-9.png" class="custom-logo"'), djs_fader_logo_markup());
stand(["custom_logo" => 5, "custom_logo_light" => 7, "page_fader_logo_light" => "11"], ["scheme" => "dark", "toggle" => true]);
$html = djs_fader_logo_markup();
check("Ladeblende: eigenes nur im hellen, im dunklen das Logo der Seite", djs_fader_logo_ids() === ["dark" => 5, "light" => 11] && str_contains($html, 'src="/bild-5.png" class="custom-logo custom-logo--dark" loading="eager"') && str_contains($html, 'src="/bild-11.png" class="custom-logo custom-logo--light" loading="lazy"'), $html);
stand(["page_fader_logo" => 9, "page_fader_logo_dark" => 12], ["auto" => true]);
check("Ladeblende: eigenes des Schemas vor dem gemeinsamen", djs_fader_logo_ids() === ["dark" => 12, "light" => 9]);
stand(["page_fader_logo_dark" => 12], ["scheme" => "dark"]);
check("Ladeblende fest dunkel: nur das dunkle", djs_fader_logo_ids() === ["dark" => 12]);
stand(["page_fader_logo_light" => 11], ["scheme" => "dark"]);
check("Ladeblende fest dunkel, eigenes nur im hellen: Kopf wie bisher", djs_fader_logo_ids() === []);
stand(["page_fader_logo_light" => 11], ["scheme" => "dark", "toggle" => true]);
check("Ladeblende ohne Logo der Seite: das eigene gilt in beiden", substr_count(djs_fader_logo_markup(), "<img") === 1 && !str_contains(djs_fader_logo_markup(), "custom-logo--"), djs_fader_logo_markup());
stand(["page_fader_logo" => "kaputt"], ["scheme" => "dark", "toggle" => true]);
check("Ladeblende: ungueltiges Logo zaehlt nicht", djs_fader_logo_ids() === []);
foreach ([["0", 0], ["240", 240], ["-30", 30], ["5000", DJS_FADER_LOGO_MAX_WIDTH], ["abc", 0]] as [$in, $out]) {
    stand(["page_fader_logo_width" => $in]);
    check("Ladeblende: Breite $in", djs_fader_logo_width() === $out, (string) djs_fader_logo_width());
}
stand([]);
check("Ladeblende: Vorgaben leer", djs_fader_logo_width() === 0 && djs_theme_mod("page_fader_logo") === 0 && djs_theme_mod("page_fader_logo_dark") === 0 && djs_theme_mod("page_fader_logo_light") === 0);

// --- Schleier ----------------------------------------------------------------------------------------
foreach (["150" => 100, "-5" => 0, "abc" => 0, "33" => 33] as $in => $out) {
    stand(["background_veil_light" => (string) $in]);
    check("Schleier $in", djs_background_veil("light") === $out, (string) djs_background_veil("light"));
}

// --- tokens.css: Rueckfaelle = Vorgaben, jede Variable in jedem Block --------------------------------
$tokens = preg_replace('~/\*.*?\*/~s', "", file_get_contents($wurzel . "/src/css/tokens.css"));
$defaults = djs_theme_mod_defaults();
foreach (DJS_COLOR_SCHEMES as $scheme) {
    $wert = $defaults["background_veil_{$scheme}"] . "%";
    $treffer = preg_match_all("~var\(--page-veil-{$scheme}, ([0-9.]+%)\)~", $tokens, $m);
    check("tokens.css: Schleier $scheme faellt auf die Vorgabe $wert zurueck", $treffer > 0 && array_unique($m[1]) === [$wert], implode(", ", $m[1]));
}
// Jeder Schema-Block waehlt jede Variable des passenden Schemas
$bloecke = [
    "dunkel"             => ['~:root,\s*\[data-theme\]\s*\{(.*?)\}~s', "dark"],
    "hell"               => ['~\[data-theme="wallstreet-light"\],\s*:root:not\(\[data-theme\]\)\s*\{(.*?)\}~s', "light"],
    "automatisch dunkel" => ['~@media \(prefers-color-scheme: dark\)\s*\{\s*:root:not\(\[data-theme\]\)\s*\{(.*?)\}~s', "dark"],
];
foreach ($bloecke as $name => [$muster, $scheme]) {
    preg_match($muster, $tokens, $m);
    $block = $m[1] ?? "";
    foreach (["--page-bg-image: var(--page-bg-image-{$scheme}, none)", "--page-bg-color: var(--page-bg-color-{$scheme}, var(--color-base-200))", "--theme-background-color: var(--page-bg-color-{$scheme},", "--page-veil-alpha: var(--page-veil-{$scheme},", "--logo-{$scheme}-display: block"] as $muss) {
        check("tokens.css $name: $muss", str_contains($block, $muss));
    }
    $andere = $scheme === "dark" ? "light" : "dark";
    check("tokens.css $name: Logo des anderen Schemas versteckt", str_contains($block, "--logo-{$andere}-display: none"));
}

// Ohne eigene Farbe behaelt der body seine Grundfarbe: Rueckfall von --page-bg-color = Farbe des body in base.css
preg_match('~\n    body \{(.*?)\n    \}~s', str_replace("\r", "", file_get_contents($wurzel . "/src/css/base.css")), $m);
check("base.css: body hat die Farbe, auf die --page-bg-color zurueckfaellt", str_contains($m[1] ?? "", "background-color: var(--color-base-200);"), $m[1] ?? "body fehlt");

// --- Bedienseite der Vorschau kennt alle Einstellungen je Schema ---------------------------------------
$js = file_get_contents($wurzel . "/assets/customizer/scheme-preview/controls.js");
preg_match('/const SETTINGS = \[(.*?)\];/', $js, $m);
preg_match_all('/"([a-z_]+)"/', $m[1] ?? "", $namen);
$erwartet = array_merge(array_keys(djs_scheme_settings()), ["background_veil"]);
sort($erwartet);
$gefunden = $namen[1];
sort($gefunden);
check("controls.js: SETTINGS = Einstellungen je Schema", $gefunden === $erwartet, implode(", ", $gefunden));
foreach ($erwartet as $name) {
    foreach (DJS_COLOR_SCHEMES as $scheme) {
        check("Vorgabe fuer {$name}_{$scheme}", array_key_exists("{$name}_{$scheme}", $defaults));
    }
}

echo $failed ? "\n$failed von " . ($failed + $passed) . " Pruefungen fehlgeschlagen.\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
