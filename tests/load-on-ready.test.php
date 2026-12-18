<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : load-on-ready.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/load-on-ready.test.php
 *   - theme_scripts_on_ready (functions/scripts/load_on_ready.php): Das Inline-Skript (und fuer
 *     den Cookie-Hinweis die Anzeige ohne Einblenden samt seinen Texten) steht vor, der Abschluss
 *     hinter dem Skript des GDPR Framework - einmal, auch wenn der Hook zweimal laeuft; nicht ohne
 *     das Plugin, nicht ohne Build, abschaltbar per Filter; Texte uebersetzt und so maskiert, dass
 *     keine Uebersetzung den <script>-Block schliessen kann
 *   - Features-Abschnitt (template-parts/index/index-features.php): Bild aus der Mediathek mit
 *     Breite und Hoehe, die Zuordnung Adresse -> Mediathek gemerkt; fremde Adresse wie bisher;
 *     Hintergrund mit data-bg-lazy (functions/theme/section_background.php)
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");
define("DAY_IN_SECONDS", 86400);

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

/* ---------- nachgebildetes WordPress ---------- */
$GLOBALS["registriert"] = [];
$GLOBALS["inline"]      = [];
$GLOBALS["filter"]      = [];
$GLOBALS["aktionen"]    = [];
$GLOBALS["inline_code"] = "!function(){}();";
$GLOBALS["transients"]  = [];
$GLOBALS["abfragen"]    = 0;
$GLOBALS["mediathek"]   = ["https://example.org/wp-content/uploads/uhr.png" => 42];
$GLOBALS["pt"]          = [];

function add_action(string $hook, $fn, int $prio = 10): void { $GLOBALS["aktionen"][] = [$hook, $fn, $prio]; }
function apply_filters(string $name, $wert) { return array_key_exists($name, $GLOBALS["filter"]) ? $GLOBALS["filter"][$name] : $wert; }
function wp_script_is(string $handle, string $liste): bool { return $liste === "registered" && in_array($handle, $GLOBALS["registriert"], true); }
function wp_add_inline_script(string $handle, string $code, string $wo): bool { $GLOBALS["inline"][] = [$handle, $wo, $code]; return true; }
$GLOBALS["uebersetzt"] = ["Close" => "Schließen", "Cookie notice" => "Cookie-Hinweis"];
function __(string $text, string $domain): string { return $domain === "djs-wallstreet-pro" ? ($GLOBALS["uebersetzt"][$text] ?? $text) : "falsche Textdomain"; }
function wp_json_encode($wert, int $flags = 0) { return json_encode($wert, $flags); }
function djs_inline_script(string $name): string { return ["load-on-ready" => $GLOBALS["inline_code"], "cookie-notice-instant" => "!function(){/*sofort*/}();"][$name] ?? ""; }

function get_transient(string $key) { return $GLOBALS["transients"][$key] ?? false; }
function set_transient(string $key, $wert, int $dauer): bool { $GLOBALS["transients"][$key] = $wert; return true; }
function attachment_url_to_postid(string $url): int { $GLOBALS["abfragen"]++; return $GLOBALS["mediathek"][$url] ?? 0; }
function wp_get_attachment_image(int $id, $groesse, bool $icon, array $attr): string {
    // wie WordPress: Masse und srcset aus der Mediathek, die uebergebenen Attribute gehen vor
    $attr += ["alt" => "Text aus der Mediathek"];
    $teile = ['width="640"', 'height="403"', 'src="https://example.org/wp-content/uploads/uhr.png"'];
    foreach ($attr as $name => $wert) {
        $teile[] = $name . '="' . htmlspecialchars((string) $wert, ENT_QUOTES) . '"';
    }
    $teile[] = 'srcset="https://example.org/wp-content/uploads/uhr.png 640w, https://example.org/wp-content/uploads/uhr-300x189.png 300w"';
    return "<img " . implode(" ", $teile) . " />";
}
function esc_url(string $url): string { return htmlspecialchars($url, ENT_QUOTES); }
function esc_attr(string $text): string { return htmlspecialchars($text, ENT_QUOTES); }
function wp_kses_post(string $text): string { return $text; }
function wp_strip_all_tags(string $text): string { return strip_tags($text); }
function get_bloginfo(string $was): string { return "Beispielseite"; }
function blank_target($option, $prefix = null): void { echo $option ? ' target="_blank"' : ""; }
class PT { public function get(string $key) { return $GLOBALS["pt"][$key] ?? ""; } }
function djs_pt(): PT { return new PT(); }

require $wurzel . "/functions/scripts/load_on_ready.php";
require $wurzel . "/functions/theme/section_background.php";
require $wurzel . "/functions/base/context.php";
require $wurzel . "/functions/theme/image_priority.php"; // Ladeattribute der Bilder (ohne Kontingent: lazy)

/* ---------- Skripte mit DOMContentLoaded ---------- */
check("Hook: spaet in wp_enqueue_scripts (nach dem Plugin, Prioritaet 10)", $GLOBALS["aktionen"], [["wp_enqueue_scripts", "theme_scripts_on_ready", 100]]);

theme_scripts_on_ready();
check("ohne GDPR Framework: nichts", $GLOBALS["inline"], []);

$GLOBALS["registriert"] = ["gdpr-framework-cookieconsent-js", "anderes-skript"];
theme_scripts_on_ready();
theme_scripts_on_ready(); // wp_enqueue_scripts kann mehrfach laufen (Vorschau, Plugins)
check("GDPR Framework: Inline-Skript davor (Texte vor dem Skript des Hinweises), Abschluss dahinter, nur einmal", $GLOBALS["inline"], [
    ["gdpr-framework-cookieconsent-js", "before", "!function(){}();\nwindow.djsCookieNotice={\"close\":\"Schließen\",\"label\":\"Cookie-Hinweis\"};!function(){/*sofort*/}();"],
    ["gdpr-framework-cookieconsent-js", "after", DJS_LOAD_ON_READY_END],
]);
$GLOBALS["uebersetzt"]["Close"] = "</script><script>alert(1)</script>&";
check("Texte: eine Uebersetzung schliesst den <script>-Block nicht", djs_ready_script_data("cookie-notice-instant"), 'window.djsCookieNotice={"close":"\\u003C\\/script\\u003E\\u003Cscript\\u003Ealert(1)\\u003C\\/script\\u003E\\u0026","label":"Cookie-Hinweis"};');
check("Texte: nur fuer Skripte, die welche brauchen", djs_ready_script_data("load-on-ready"), "");
check("Abschluss ruft die Funktion des Inline-Skripts", DJS_LOAD_ON_READY_END, "window.djsLoadOnReadyEnd&&window.djsLoadOnReadyEnd();");
check("Abschluss ohne Zeichen, die einen <script>-Block schliessen", str_contains(DJS_LOAD_ON_READY_END, "</"), false);

// Filter: weitere Skripte und Abschalten - in einem frischen Lauf (eigene static-Liste je Prozess
// laesst sich nicht zuruecksetzen, deshalb ein zweiter PHP-Prozess)
$lauf = static function (string $vorbereitung) use ($wurzel): string {
    $code = '<?php define("ABSPATH", "/"); $GLOBALS["inline"] = []; ' .
        'function add_action($h, $f, $p = 10) {} ' .
        'function apply_filters($n, $w) { return $GLOBALS["filter"][$n] ?? $w; } ' .
        'function wp_script_is($h, $l) { return in_array($h, ["gdpr-framework-cookieconsent-js", "anderes-skript"], true); } ' .
        'function wp_add_inline_script($h, $c, $w) { $GLOBALS["inline"][] = $h . ":" . $w; } ' .
        'function djs_inline_script($n) { return $GLOBALS["code"] ?? "x"; } ' .
        $vorbereitung .
        ' require ' . var_export($wurzel . "/functions/scripts/load_on_ready.php", true) . '; theme_scripts_on_ready(); echo implode(",", $GLOBALS["inline"]);';
    $datei = tempnam(sys_get_temp_dir(), "lor");
    file_put_contents($datei, $code);
    $aus = (string) shell_exec(escapeshellarg(PHP_BINARY) . " " . escapeshellarg($datei));
    unlink($datei);
    return $aus;
};
check("Filter: abgeschaltet (leere Liste)", $lauf('$GLOBALS["filter"]["djs_ready_script_handles"] = [];'), "");
check("Filter: weiteres Skript (ohne die Zusaetze des Cookie-Hinweises)", $lauf('$GLOBALS["filter"]["djs_ready_script_handles"] = ["anderes-skript", "nicht-da", 7];'), "anderes-skript:before,anderes-skript:after");
check("ohne Build (kein Inline-Skript): nichts, auch kein Abschluss", $lauf('$GLOBALS["code"] = "";'), "");

/* ---------- Features-Abschnitt: Bild mit Massen ---------- */
$vorlage = static function (): string {
    ob_start();
    include dirname(__DIR__) . "/template-parts/index/index-features.php";
    return (string) ob_get_clean();
};
$GLOBALS["pt"] = [
    "theme_feature_enabled" => true,
    "theme_feature_image"   => "https://example.org/wp-content/uploads/uhr.png",
    "feature_image_link"    => "https://example.org/ueber-mich/",
    "theme_feature_title"   => "Leben <em>und</em> Richtung",
    "theme_first_title"     => "Eins",
];
$html = $vorlage();
preg_match('~<img [^>]*class="features__img[^"]*"[^>]*>~', $html, $img);
$img = $img[0] ?? "";
check("Mediathek: Breite und Hoehe", (bool) preg_match('~\bwidth="640"~', $img) && (bool) preg_match('~\bheight="403"~', $img), true);
check("Mediathek: srcset", str_contains($img, "srcset="), true);
check("Mediathek: lazy", str_contains($img, 'loading="lazy"'), true);
check("Mediathek: verlinkt - Alternativtext ist der Titel (ohne Auszeichnung)", str_contains($img, 'alt="Leben und Richtung"'), true);
check("Mediathek: Klassen wie bisher", str_contains($img, 'class="features__img features-img"'), true);
check("Mediathek: eine Abfrage", $GLOBALS["abfragen"], 1);
$vorlage();
check("Mediathek: Zuordnung gemerkt (keine zweite Abfrage)", $GLOBALS["abfragen"], 1);

$GLOBALS["pt"]["feature_image_link"] = "";
preg_match('~<img [^>]*class="features__img[^"]*"[^>]*>~', $vorlage(), $img);
check("Mediathek: nicht verlinkt - leerer Alternativtext wie bisher (nicht der aus der Mediathek)", str_contains($img[0] ?? "", 'alt=""'), true);

$GLOBALS["pt"]["theme_feature_image"] = "https://cdn.example.net/fremd.png";
preg_match('~<img [^>]*class="features__img[^"]*"[^>]*>~', $vorlage(), $img);
check("fremde Adresse: Bild wie bisher", $img[0] ?? "", '<img class="features__img features-img" src="https://cdn.example.net/fremd.png" alt="" loading="lazy">');
check("fremde Adresse: auch das Nichtfinden gemerkt", $GLOBALS["transients"]["djs_ws_feature_" . md5("https://cdn.example.net/fremd.png")] ?? null, 0);

/* ---------- Features-Abschnitt als erster Abschnitt der Startseite: Bild sofort ---------- */
// Kontingent der Startseite (template/homepage.php, functions/theme/image_priority.php)
djs_eager_images(3);
preg_match('~<img [^>]*class="features__img[^"]*"[^>]*>~', $vorlage(), $img);
check("Erster Abschnitt, fremde Adresse: sofort, mit high", $img[0] ?? "", '<img class="features__img features-img" src="https://cdn.example.net/fremd.png" alt="" loading="eager" fetchpriority="high">');
$GLOBALS["pt"]["theme_feature_image"] = "https://example.org/wp-content/uploads/uhr.png";
preg_match('~<img [^>]*class="features__img[^"]*"[^>]*>~', $vorlage(), $img);
check("Zweites Bild, Mediathek: sofort, high schon vergeben", str_contains($img[0] ?? "", 'loading="eager"') && str_contains($img[0] ?? "", 'fetchpriority="auto"'), true);
djs_eager_images(0);
preg_match('~<img [^>]*class="features__img[^"]*"[^>]*>~', $vorlage(), $img);
check("Nach den Abschnitten: wieder lazy", str_contains($img[0] ?? "", 'loading="lazy"') && !str_contains($img[0] ?? "", "fetchpriority"), true);
$GLOBALS["pt"]["theme_feature_image"] = "https://cdn.example.net/fremd.png";

/* ---------- Features-Abschnitt: Hintergrund erst kurz vor dem Fenster ---------- */
preg_match('~<section [^>]*>~', $vorlage(), $band);
check("ohne Hintergrund: kein Stil, kein data-bg-lazy", $band[0] ?? "", '<section class="section section--bleed features-section">');
$GLOBALS["pt"]["theme_feature_background"] = "https://example.org/wp-content/uploads/2022/09/hintergrund-scaled.jpg";
$GLOBALS["pt"]["theme_feature_background_fixed"] = true;
preg_match('~<section [^>]*>~', $vorlage(), $band);
check("Hintergrund: Bild mit data-bg-lazy", $band[0] ?? "", '<section class="section section--bleed features-section section--fixed-bg" style="--section-bg: url(\'https://example.org/wp-content/uploads/2022/09/hintergrund-scaled.jpg\')" data-bg-lazy>');

echo "load-on-ready.test.php: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
