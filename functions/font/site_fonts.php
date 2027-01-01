<?php
/*
 * Created on   : Tue Dec 22 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : site_fonts.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

/*
 * Seitenschriften des Themes (Customizer > Einstellungen (Typografie) > Lokale Schriftart). Welche es gibt, steht an
 * einer Stelle: functions/font/site-fonts.json - Kuerzel (gespeicherter Wert von local_font_style),
 * Name und Stylesheet in assets/css/fonts/. Eintraege mit "build" erzeugt tools/site-fonts.py samt
 * Dateien und Stylesheet; tests/site-fonts.test.php prueft, dass Liste und Dateien zusammenpassen.
 */

/**
 * Die Liste aus site-fonts.json (gelesen einmal je Aufruf von PHP), siehe djs_site_font_parse().
 *
 * @return array{fonts: array<string, array{name: string, stylesheet: string}>, fallback: string}
 */
function djs_site_font_list(): array {
    static $list = null;
    if ($list === null) {
        $file = __DIR__ . "/site-fonts.json";
        $list = djs_site_font_parse(is_readable($file) ? json_decode((string) file_get_contents($file), true) : null);
    }
    return $list;
}

/**
 * Inhalt von site-fonts.json -> Schriften (Kuerzel => ["name", "stylesheet"]) und das Kuerzel fuer
 * unbekannte Werte. Eintraege mit ungueltigem Kuerzel, ohne Namen oder mit einem Stylesheet, das
 * nicht site_font-faces*.css in assets/css/fonts/ ist, fallen weg; anderes als ein Array ergibt
 * eine leere Liste.
 *
 * @param mixed $data
 * @return array{fonts: array<string, array{name: string, stylesheet: string}>, fallback: string}
 */
function djs_site_font_parse($data): array {
    $data = is_array($data) ? $data : [];
    $list = ["fonts" => [], "fallback" => is_string($data["fallback"] ?? null) ? $data["fallback"] : ""];
    foreach (is_array($data["fonts"] ?? null) ? $data["fonts"] : [] as $slug => $font) {
        $name       = is_array($font) ? ($font["name"] ?? null) : null;
        $stylesheet = is_array($font) ? ($font["stylesheet"] ?? null) : null;
        if (is_string($slug) && preg_match('/^[a-z0-9-]+$/D', $slug) && is_string($name) && trim($name) !== ""
            && is_string($stylesheet) && preg_match('/^site_font-faces(?:_[a-z0-9-]+)?\.css$/D', $stylesheet)) {
            $list["fonts"][$slug] = ["name" => $name, "stylesheet" => $stylesheet];
        }
    }
    return $list;
}

/**
 * Alle Seitenschriften: Kuerzel => ["name" => ..., "stylesheet" => ...].
 *
 * @return array<string, array{name: string, stylesheet: string}>
 */
function djs_site_fonts(): array {
    return djs_site_font_list()["fonts"];
}

/**
 * Auswahl fuer den Customizer: Kuerzel => Name, nach Namen sortiert.
 *
 * @return array<string, string>
 */
function djs_site_font_choices(): array {
    $choices = array_map(static fn(array $font): string => $font["name"], djs_site_fonts());
    uasort($choices, "strnatcasecmp");
    return $choices;
}

/**
 * Font-Face-Datei einer Seitenschrift (relativ zu assets/), ohne Kuerzel die im Customizer
 * gewaehlte. Unbekannte Kuerzel nehmen die Schrift unter "fallback" (El Messiri, wie bisher), ohne
 * lesbare Liste deren Stylesheet site_font-faces.css.
 */
function djs_site_font_file(?string $slug = null): string {
    $list = djs_site_font_list();
    $slug ??= (string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("local_font_style");
    $font = $list["fonts"][$slug] ?? $list["fonts"][$list["fallback"]] ?? null;
    return "css/fonts/" . ($font["stylesheet"] ?? "site_font-faces.css");
}

/*
 * Schrift der Ueberschriften (Customizer "local_heading_font"): eine der Seitenschriften, nur fuer
 * h1 bis h6 und Titel ohne h-Tag (src/css/base.css, --font-heading). Sie hat kein eigenes Stylesheet:
 * djs_heading_font_css() nimmt die @font-face der Schrift aus ihrem Stylesheet und benennt sie um.
 * Ohne Wahl laedt nichts zusaetzlich, und die Ueberschriften nehmen die Seitenschrift wie bisher.
 */

/** Familien der Seitenschrift => ihr Name als Schrift der Ueberschriften */
const DJS_HEADING_FAMILIES = [
    "SiteFont"                 => "SiteHead",
    "SiteFont Fallback"        => "SiteHead Fallback",
    "SiteFont Fallback Roboto" => "SiteHead Fallback Roboto",
];

/**
 * Kuerzel der Schrift der Ueberschriften, ohne Angaben die im Customizer gewaehlte. "" heisst: Die
 * Ueberschriften nehmen die Seitenschrift - nichts gewaehlt, ein unbekanntes Kuerzel oder dieselbe
 * Schrift wie die Seitenschrift (dann gaebe es nichts zusaetzlich zu laden).
 */
function djs_heading_font(?string $slug = null, ?string $site = null): string {
    if ($slug === null || $site === null) {
        $setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
        $slug ??= (string) $setup->get("local_heading_font");
        $site ??= (string) $setup->get("local_font_style");
    }
    if (!isset(djs_site_fonts()[$slug])) {
        return "";
    }
    return djs_site_font_file($slug) === djs_site_font_file($site) ? "" : $slug;
}

/**
 * Versalhoehe einer Seitenschrift fuer CSS: der Wert von --cap-site aus ihrem Stylesheet (nur bei
 * Schriften, deren Datei eine falsche meldet, z. B. "0.666em"), sonst "1cap" - die des Browsers.
 */
function djs_site_font_cap(string $css): string {
    $css = (string) preg_replace('~/\*.*?\*/~s', "", $css);
    return preg_match('/--cap-site\s*:\s*(0?\.\d{1,4}em)\s*[;}]/', $css, $cap) ? $cap[1] : "1cap";
}

/**
 * @font-face der Schrift der Ueberschriften aus dem Stylesheet einer Seitenschrift: die Regeln von
 * "SiteFont" und ihren Ersatzschriften unter den Namen aus DJS_HEADING_FAMILIES (die alten Familien
 * SiteFontLight usw. nicht), relative Adressen auf $base (Adresse des Ordners mit "/" am Ende)
 * bezogen, dazu --font-heading fuer base.css und --cap-head (Versalhoehe, djs_site_font_cap()). Leer ohne Regel fuer "SiteFont" und bei Inhalt, der
 * den style-Block verlassen koennte.
 */
function djs_heading_font_css(string $css, string $base): string {
    if (str_contains($css, "<")) {
        return "";
    }
    $css   = (string) preg_replace('~/\*.*?\*/~s', "", $css);
    $rules = [];
    $main  = false;
    preg_match_all('/@font-face\s*\{[^{}]*\}/i', $css, $found);
    foreach ($found[0] as $rule) {
        if (!preg_match('/font-family\s*:\s*([\'"]?)([^;\'"]+)\1\s*;/i', $rule, $family) || !isset(DJS_HEADING_FAMILIES[trim($family[2])])) {
            continue;
        }
        $main  = $main || trim($family[2]) === "SiteFont";
        $rule  = str_replace($family[0], 'font-family: "' . DJS_HEADING_FAMILIES[trim($family[2])] . '";', $rule);
        $rules[] = (string) preg_replace_callback('/url\(\s*(?:"([^"]*)"|\'([^\']*)\'|([^\'")\s]+))\s*\)/i', static function (array $url) use ($base): string {
            $path = trim($url[1] . ($url[2] ?? "") . ($url[3] ?? ""));
            // Relativ heisst: ohne Schema (https:, data:), ohne // und ohne / vorn
            if (!preg_match('~^(?:[a-z][a-z0-9+.-]*:|/)~i', $path)) {
                $path = $base . (string) preg_replace('~^(?:\./)+~', "", $path);
            }
            return "url('" . str_replace(["\\", "'"], ["\\\\", "\\'"], $path) . "')";
        }, $rule);
    }
    if (!$main) {
        return "";
    }
    return implode("\n", $rules) . "\n:root{--font-heading:\"SiteHead\",\"SiteHead Fallback\",\"SiteHead Fallback Roboto\",var(--font-sans);--cap-head:" . djs_site_font_cap($css) . "}";
}

/**
 * CSS der gewaehlten Schrift der Ueberschriften fuer die Seite, "" wenn die Ueberschriften die
 * Seitenschrift nehmen.
 */
function djs_heading_font_inline_css(): string {
    $slug = djs_heading_font();
    if ($slug === "") {
        return "";
    }
    $relative = djs_site_font_file($slug);
    $file     = get_template_directory() . "/assets/" . $relative;
    return is_readable($file) ? djs_heading_font_css((string) file_get_contents($file), djs_asset_uri(dirname($relative)) . "/") : "";
}
?>
