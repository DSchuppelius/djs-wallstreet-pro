<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : image-priority.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/image-priority.test.php
 *   - fetchpriority="high" je Seite fuer genau ein Bild: das erste, das fragt, nie unter einem
 *     Bannerbild (djs_lead_priority, functions/theme/image_priority.php)
 *   - Kontingent (djs_eager_images): Bilder sofort, das erste mit "high", wenn Banner oder eigener
 *     Slider es nicht schon haben; danach lazy
 *   - Startseite (template-parts/index/selector.php, gerendert): die Bilder des ersten Abschnitts,
 *     der etwas zeigt, sofort - abgeschaltete zaehlen nicht, ein erster Abschnitt ohne Bilder gibt
 *     nichts an Bilder weit unten weiter. Anlass: Jedes Kartenbild hatte loading="lazy", mobil war
 *     das erste Beitragsbild unter dem Slider das groesste Element (PageSpeed mobil, LCP 3,9 s)
 *   - Vorlagen: keine Bildstelle der Abschnitte setzt loading fest, Slider und Beitragsbilder
 *     fragen djs_lead_priority
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

function esc_attr($text): string { return htmlspecialchars((string) $text, ENT_QUOTES); }

require $wurzel . "/functions/base/context.php";
require $wurzel . "/functions/theme/image_priority.php";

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
// Neue Seitenausgabe
function neue_seite(): void {
    foreach (["banner_image", "lead_image", "eager_images"] as $key) {
        DJS_Context::set($key, null);
    }
}
function folge(int $n): array {
    $out = [];
    for ($i = 0; $i < $n; $i++) {
        $out[] = djs_card_image_loading();
    }
    return $out;
}
$sofort_hoch = ["loading" => "eager", "fetchpriority" => "high"];
$sofort      = ["loading" => "eager", "fetchpriority" => "auto"];
$spaeter     = ["loading" => "lazy"];

/* ---------- Ohne Kontingent: alles lazy, nichts beansprucht ---------- */

neue_seite();
check("Ohne Kontingent: lazy", folge(3), [$spaeter, $spaeter, $spaeter]);
check("Ohne Kontingent: high bleibt frei", djs_lead_priority(), "high");

/* ---------- Startseite mit Slider Revolution (laedt seine Bilder selbst) ---------- */

neue_seite();
djs_eager_images(3);
check("Startseite: drei sofort, das erste mit high, dann lazy", folge(5), [$sofort_hoch, $sofort, $sofort, $spaeter, $spaeter]);
djs_eager_images(0);
check("Nach den Abschnitten: lazy", folge(1), [$spaeter]);
check("Nach den Abschnitten: high vergeben", djs_lead_priority(), "auto");

/* ---------- Startseite mit Seitenbanner ---------- */

neue_seite();
DJS_Context::set("banner_image", true); // index-banner.php: Bannerbild mit "high"
djs_eager_images(3);
check("Banner: Karten sofort, ohne high", folge(4), [$sofort, $sofort, $sofort, $spaeter]);

/* ---------- Startseite mit eigenem Slider ---------- */

neue_seite();
check("Slider: erstes Slide bekommt high", djs_lead_priority(), "high");
djs_eager_images(3);
check("Slider: Karten sofort, ohne high", folge(3), [$sofort, $sofort, $sofort]);

/* ---------- Beitragsseite ---------- */

neue_seite();
check("Beitragsbild oben: high", djs_lead_priority(), "high");
check("Zweites Bild: auto", djs_lead_priority(), "auto");
neue_seite();
DJS_Context::set("banner_image", true);
check("Beitragsbild unter Banner: auto", djs_lead_priority(), "auto");

/* ---------- Grenzen ---------- */

neue_seite();
djs_eager_images(-2);
check("Negatives Kontingent: lazy", folge(1), [$spaeter]);
djs_eager_images(1);
check("Kontingent 1", folge(2), [$sofort_hoch, $spaeter]);

/* ---------- Attribute fuer eigene <img> ---------- */

check("Attribute sofort", djs_image_loading_attrs($sofort_hoch), ' loading="eager" fetchpriority="high"');
check("Attribute lazy", djs_image_loading_attrs($spaeter), ' loading="lazy"');
check("Attribute entschaerft", djs_image_loading_attrs(["loading" => '"><x']), ' loading="&quot;&gt;&lt;x"');

/* ---------- Vorlagen ---------- */

$lies = static fn(string $pfad): string => str_replace("\r\n", "\n", (string) file_get_contents($wurzel . "/" . $pfad));
/* ---------- Abschnittsauswahl der Startseite (template-parts/index/selector.php) ---------- */

// Nachgebildet: Einstellungen und Abschnittsvorlagen. Ein Abschnitt "gibt aus", was in $GLOBALS
// steht, und fragt fuer jedes seiner Bilder djs_card_image_loading.
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static function instance(): self { return new self(); }
    public function get(string $key) { return $GLOBALS["einstellungen"][$key] ?? ""; }
}
function wp_omit_loading_attr_threshold(): int { return 3; }
function get_template_part(string $slug, ?string $name = null): void {
    $GLOBALS["gerendert"][] = $name;
    $bilder = $GLOBALS["bilder"][$name] ?? 0;
    if ($bilder < 0) {
        return; // abgeschaltet: keine Ausgabe
    }
    echo "<section class=\"$name\">";
    for ($i = 0; $i < $bilder; $i++) {
        echo "<img" . djs_image_loading_attrs(djs_card_image_loading()) . ">";
    }
    echo "</section>";
}
$auswahl = static function (string $abschnitte, array $bilder): array {
    neue_seite();
    $GLOBALS["einstellungen"] = ["front_page_data" => $abschnitte];
    $GLOBALS["bilder"]        = $bilder;
    $GLOBALS["gerendert"]     = [];
    ob_start();
    include dirname(__DIR__) . "/template-parts/index/selector.php";
    $html = (string) ob_get_clean();
    preg_match_all('~<section class="(\w+)">(.*?)</section>~', $html, $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as $treffer) {
        preg_match_all('~<img ([^>]*)>~', $treffer[2], $bilder);
        $out[$treffer[1]] = implode("|", $bilder[1]);
    }
    return $out;
};
check("Live-Aufbau: Blog oben - erste Karte high, dann sofort, Rest lazy, weitere Abschnitte lazy",
    $auswahl("blog,tools,portfolio", ["blog" => 4, "tools" => 0, "portfolio" => 2]),
    ["blog" => 'loading="eager" fetchpriority="high"|loading="eager" fetchpriority="auto"|loading="eager" fetchpriority="auto"|loading="lazy"', "tools" => "", "portfolio" => 'loading="lazy"|loading="lazy"']);
check("Erster Abschnitt ohne Bilder: weiter unten nichts sofort (Dev: Blog ohne Beitragsbilder)",
    $auswahl("blog,tools,portfolio", ["blog" => 0, "tools" => 0, "portfolio" => 3])["portfolio"] ?? null,
    'loading="lazy"|loading="lazy"|loading="lazy"');
check("Abgeschalteter Abschnitt zaehlt nicht",
    $auswahl("service,portfolio,team", ["service" => -1, "portfolio" => 2, "team" => 1]),
    ["portfolio" => 'loading="eager" fetchpriority="high"|loading="eager" fetchpriority="auto"', "team" => 'loading="lazy"']);
$auswahl("blog,../x,unbekannt", ["blog" => 0]);
check("Unbekannte Namen werden nicht geladen", $GLOBALS["gerendert"], ["blog"]);
check("Leere Einstellung: nichts", $auswahl("", []), []);
$GLOBALS["einstellungen"] = ["front_page_data" => ["team", "blog"]];
neue_seite();
$GLOBALS["bilder"] = ["team" => 1, "blog" => 1];
ob_start();
include dirname(__DIR__) . "/template-parts/index/selector.php";
check("Einstellung als Liste: Reihenfolge, erster Abschnitt sofort", (string) ob_get_clean(), '<section class="team"><img loading="eager" fetchpriority="high"></section><section class="blog"><img loading="lazy"></section>');
check("Nach der Auswahl: lazy", djs_card_image_loading(), ["loading" => "lazy"]);

$selector = $lies("template-parts/index/selector.php");
preg_match('~\$sections = \[([^\]]*)\]~', $selector, $liste);
preg_match_all('~"([a-z]+)"~', $liste[1] ?? "", $namen);
foreach ($namen[1] as $name) {
    check("Abschnitt $name: Vorlage vorhanden", is_file($wurzel . "/template-parts/index/index-$name.php"), true);
}
check("Abschnittsliste vollstaendig", count($namen[1]), 11);

$abschnitte = array_merge(glob($wurzel . "/template-parts/index/index-*.php") ?: [], [$wurzel . "/functions/theme/posttypes.php", $wurzel . "/template-parts/content/content.php"]);
foreach ($abschnitte as $datei) {
    $name = basename($datei);
    if (in_array($name, ["index-slider.php", "index-banner.php"], true)) {
        continue; // Slider und Banner: eigene Regel (unten)
    }
    $code = str_replace("\r\n", "\n", (string) file_get_contents($datei));
    check("$name: kein festes loading=lazy", (bool) preg_match('~[\'"]loading[\'"]\s*=>\s*[\'"]lazy[\'"]|\bloading=["\']lazy~', $code), false);
    check("$name: kein festes fetchpriority=high", (bool) preg_match('~[\'"]fetchpriority[\'"]\s*=>\s*[\'"]high[\'"]|\bfetchpriority=["\']high~', $code), false);
}
check("Beitragskarte: Kontingent", str_contains($lies("template-parts/content/content.php"), "djs_card_image_loading()"), true);
check("posttypes.php: fuenf Kartenbilder mit Kontingent", substr_count($lies("functions/theme/posttypes.php"), "+ djs_card_image_loading()"), 5);
check("posttypes.php: vier Platzhalterbilder mit Kontingent", substr_count($lies("functions/theme/posttypes.php"), "djs_image_loading_attrs(djs_card_image_loading())"), 4);
$slider = $lies("template-parts/index/index-slider.php");
check("Slider: erstes Slide fragt djs_lead_priority (Mediathek und Adresse)", substr_count($slider, "djs_lead_priority()"), 2);
check("Slider: kein festes high", (bool) preg_match('~=>\s*\$i === 0 \? "high"|\'fetchpriority="high"\'~', $slider), false);
check("Banner: setzt banner_image", str_contains($lies("template-parts/index/index-banner.php"), 'DJS_Context::set("banner_image", true);'), true);
check("frame.php: djs_lead_priority nur in image_priority.php", str_contains($lies("functions/theme/frame.php"), "function djs_lead_priority"), false);
check("functions.php laedt image_priority", str_contains($lies("functions.php"), "'theme/image_priority',"), true);

echo "\n$passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
