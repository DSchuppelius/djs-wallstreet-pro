<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : link-names.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/link-names.test.php
 *   - djs_plain_title / djs_link_context / djs_link_context_html (functions/theme/link_names.php)
 *   - Karten mit wiederholten Links (Portfolio, Service, Team, Kommentarzahl im Beitragskopf und in
 *     der Datums-Plakette), je zwei Eintraege mit gleichem Knopftext und anderem Ziel: Der Name
 *     jedes Links, wie ein Screenreader ihn bekommt (aria-label, sonst der Text ohne aria-hidden),
 *     gehoert zu genau einem Ziel und beginnt mit dem sichtbaren Text.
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

// WordPress, so weit die Vorlagen es brauchen (Entschaerfen wie WordPress: keine doppelten Entitaeten)
function esc_html($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8", false); }
function esc_attr($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8", false); }
function esc_url($url): string { return htmlspecialchars((string) $url, ENT_QUOTES, "UTF-8", false); }
function __($text, $domain = "") { return $text; }
function esc_html_e($text, $domain = ""): void { echo esc_html($text); }
function _n($single, $plural, $number, $domain = "") { return $number == 1 ? $single : $plural; }
function number_format_i18n($number): string { return (string) $number; }
function wp_strip_all_tags($text): string { return trim(strip_tags((string) $text)); }
function sanitize_html_class($class): string { return preg_replace("/[^A-Za-z0-9_-]/", "", (string) $class); }
function blank_target($option, $prefix = null): void { echo $option ? ' target="_blank"' : ""; }
class DJS_Wallstreet_Pro_Theme_Setup {
    public static function instance(): self { return new self(); }
    public function get(string $key) { return "j. F Y"; }
}
// der "aktuelle Beitrag"
$GLOBALS["beitrag"] = [];
function get_the_title() { return $GLOBALS["beitrag"]["title"]; }
function get_comments_number() { return $GLOBALS["beitrag"]["comments"]; }
function comments_link(): void { echo esc_url($GLOBALS["beitrag"]["url"] . "#comments"); }
function comments_open(): bool { return true; }
function post_type_supports($type, $feature): bool { return true; }
function get_post_type() { return "post"; }
function is_sticky(): bool { return false; }
function djs_show_post_date(): bool { return false; }
function djs_show_post_meta(): bool { return true; }
function get_the_date($format = ""): string { return "2026-12-18"; }

$wurzel = dirname(__DIR__);
require $wurzel . "/functions/theme/link_names.php";

// 1. Helfer
check("Titel ohne Auszeichnung", djs_plain_title("<em>PHP</em> Toolkit "), "PHP Toolkit");
check("Titel ohne weiche Trennstriche (Entitaet und Zeichen)", djs_plain_title("Ver&shy;g\u{AD}uetung"), "Verguetung");
check("Zusatz", djs_link_context("WorkDiary"), " – WorkDiary");
check("Zusatz ohne Titel: leer", djs_link_context(" &shy; "), "");
check("Zusatz als Span", djs_link_context_html("A & B"), '<span class="screen-reader-text"> – A &amp; B</span>');
check("Span ohne Titel: leer", djs_link_context_html(""), "");
check("Entitaeten nicht doppelt", djs_link_context_html("Mehr &#8211; Text"), '<span class="screen-reader-text"> – Mehr &#8211; Text</span>');

// 2. Vorlagen rendern
$vorlage = static function (string $datei, array $args) use ($wurzel): string {
    ob_start();
    include $wurzel . "/" . $datei;
    return ob_get_clean();
};
$html = "";
foreach ([["PHP E-Rechnung Toolkit", "https://github.com/x/erechnung", "/portfolio/erechnung/"], ["Orga&shy;max SDK", "https://github.com/x/orgamax", "/portfolio/orgamax/"]] as $i => [$titel, $knopf, $seite]) {
    $html .= $vorlage("template-parts/portfolio/card.php", ["button" => "GitHub", "index" => $i, "item" => [
        "title" => $titel, "excerpt" => "", "image" => "", "full" => "/bild$i.png", "show_image" => true, "url" => $seite,
        "new_tab" => false, "button_url" => $knopf, "button_tab" => false, "summary" => "Details",
    ]]);
    $html .= $vorlage("template-parts/service/card.php", ["variant" => $i ? 6 : 1, "index" => $i, "item" => [
        "title" => "Dienst $titel", "text" => "", "image" => "", "icon" => "", "url" => "/dienst/$i/", "new_tab" => false, "more" => "Erfahre mehr",
    ]]);
    $html .= $vorlage("template-parts/team/member.php", ["variant" => "2", "member" => [
        "name" => "Person $i", "designation" => "", "description" => "", "image" => "",
        "links" => [["url" => "/feed/$i/", "new_tab" => false, "label" => "RSS", "icon" => "fa-solid fa-rss"]],
    ]]);
    // gleich viele Kommentare: "2 Kommentare" allein unterschiede die Beitraege nicht
    $GLOBALS["beitrag"] = ["title" => "Beitrag $titel", "comments" => 2, "url" => "/beitrag/$i/"];
    $html .= $vorlage("template-parts/content/content-meta-header.php", ["format" => false]);
    $html .= $vorlage("template-parts/content/content-date-badge.php", []);
}

// 3. Namen wie fuer Screenreader: aria-label, sonst der Text ohne aria-hidden-Teile
$dom = new DOMDocument();
libxml_use_internal_errors(true);
$dom->loadHTML('<?xml encoding="utf-8"?><div>' . $html . "</div>");
$text = static function (DOMNode $knoten, bool $nurSichtbar) use (&$text): string {
    if ($knoten instanceof DOMText) {
        return $knoten->data;
    }
    if ($knoten instanceof DOMElement && ($knoten->getAttribute("aria-hidden") === "true" || ($nurSichtbar && str_contains(" " . $knoten->getAttribute("class") . " ", " screen-reader-text ")))) {
        return "";
    }
    $teile = "";
    foreach ($knoten->childNodes as $kind) {
        $teile .= $text($kind, $nurSichtbar);
    }
    return $teile;
};
$ziele = [];
$links = 0;
foreach ($dom->getElementsByTagName("a") as $a) {
    $versteckt = false;
    for ($k = $a; $k instanceof DOMElement; $k = $k->parentNode) {
        $versteckt = $versteckt || $k->getAttribute("aria-hidden") === "true";
    }
    if ($versteckt) {
        continue;
    }
    $links++;
    $name     = trim(preg_replace('/\s+/u', " ", $a->getAttribute("aria-label") ?: $text($a, false)));
    $sichtbar = trim(preg_replace('/\s+/u', " ", $text($a, true)));
    $ziele[$name][$a->getAttribute("href")] = true;
    if ($sichtbar !== "") {
        check("sichtbarer Text vorn im Namen: $name", str_starts_with($name, $sichtbar), true);
    }
}
foreach ($ziele as $name => $adressen) {
    check("ein Ziel fuer \"$name\"", array_keys($adressen), array_slice(array_keys($adressen), 0, 1));
}
check("Links gefunden (je Durchlauf 4 Portfolio, 2 Service, Team, Kopf, Plakette)", $links, 18);
foreach (["GitHub – PHP E-Rechnung Toolkit", "Details – Orgamax SDK", "Enlarge image – PHP E-Rechnung Toolkit", "Erfahre mehr – Dienst Orgamax SDK",
          "RSS – Person 1", "2 comments – Beitrag PHP E-Rechnung Toolkit", "2 comments – Beitrag Orgamax SDK"] as $erwartet) {
    check("Name kommt vor: $erwartet", isset($ziele[$erwartet]), true);
}

echo "link-names.test.php: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
