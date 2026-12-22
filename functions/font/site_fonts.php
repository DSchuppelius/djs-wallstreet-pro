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
?>
