<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-console-greeting.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Gruss in der Konsole der Entwicklertools. Diese Klasse kennt WordPress nicht: Sie prueft Stil,
 * Texte, Links und Farben und setzt die Angaben fuer theme.js zusammen. Woher die Angaben kommen,
 * steht in console_greeting.php, wie sie aussehen, im Baustein consoleGreeting in assets/js/theme.js.
 * Tests: tests/console-greeting.test.php.
 */
defined("ABSPATH") || exit;

final class DJS_Console_Greeting {
    /**
     * Die Stile, der erste ist die Vorgabe. Jeder hat in theme.js eine gleichnamige Funktion, die
     * Namen im Customizer liefert djs_console_greeting_style_labels().
     */
    public const STYLES = ["terminal", "glass", "banner", "button", "logo"];

    /** Farben, die theme.js braucht: Themefarbe, Schrift darauf, Flaeche unter Schrift, Schrift auf dunklem Grund */
    public const COLORS = ["accent", "on", "surface", "text"];

    /** Laengen in Zeichen: Name, Untertitel und Gruss stehen je in einer Zeile, Beschriftungen vor einem Link */
    public const MAX_TEXT = 200;
    public const MAX_LABEL = 60;
    public const MAX_WARNING = 300;
    public const MAX_LINKS = 8;

    /** Ein bekannter Stil, sonst die Vorgabe */
    public static function style(string $style): string {
        return in_array($style, self::STYLES, true) ? $style : self::STYLES[0];
    }

    /**
     * Text fuer eine Zeile der Konsole: Steuerzeichen und Zeilenumbrueche werden zu Leerzeichen,
     * Leerraum wird zusammengefasst, zu Langes mit "…" gekuerzt. Ungueltiges UTF-8 ergibt "".
     */
    public static function text(string $text, int $max = self::MAX_TEXT): string {
        $text = (string) preg_replace('/[\x00-\x1F\x7F\x{85}\x{2028}\x{2029}\s]+/u', " ", $text);
        $text = trim($text);
        if ($text === "" || $max < 1) {
            return "";
        }
        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . "…" : $text;
    }

    /**
     * Ein Link mit Beschriftung. Die Adresse muss absolut sein (http oder https, mit Host, ohne
     * Anmeldedaten) und darf weder Leerraum noch Anfuehrungszeichen oder spitze Klammern enthalten:
     * Die Konsole macht nur zusammenhaengende Adressen anklickbar. null, wenn etwas fehlt.
     *
     * @return array{label: string, url: string}|null
     */
    public static function link(string $label, string $url): ?array {
        $label = self::text($label, self::MAX_LABEL);
        $url = trim($url);
        if ($label === "" || $url === "" || preg_match('/[\s<>"\'`\x00-\x1F\x7F]/u', $url) !== 0) {
            return null;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || !in_array(strtolower((string) ($parts["scheme"] ?? "")), ["http", "https"], true)
            || empty($parts["host"]) || isset($parts["user"]) || isset($parts["pass"])) {
            return null;
        }
        return ["label" => $label, "url" => $url];
    }

    /** Farbe als #rrggbb (auch aus #rgb), sonst null */
    public static function color(string $color): ?string {
        $color = strtolower(trim($color));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $color, $m)) {
            return "#" . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }
        return preg_match('/^#[0-9a-f]{6}$/', $color) ? $color : null;
    }

    /**
     * Die Angaben fuer theme.js (window.djsConsole), geprueft:
     *   style    einer aus STYLES
     *   name     Name der Website, tagline Untertitel, greeting Gruss
     *   file     Dateiname, den das Terminal mit "cat" zeigt
     *   links    je {label, url}, hoechstens MAX_LINKS, jede Adresse einmal
     *   warning  Warnung fuer Angemeldete, "" = keine
     *   colors   alle Namen aus COLORS als #rrggbb; fehlt eine oder ist sie ungueltig, gilt "accent"
     *            (und ohne gueltige Themefarbe das Blau des Themes)
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function data(array $data): array {
        $links = [];
        foreach ((array) ($data["links"] ?? []) as $link) {
            if (!is_array($link) || count($links) >= self::MAX_LINKS) {
                continue;
            }
            $checked = self::link((string) ($link["label"] ?? ""), (string) ($link["url"] ?? ""));
            if ($checked !== null && !in_array($checked["url"], array_column($links, "url"), true)) {
                $links[] = $checked;
            }
        }

        $given = (array) ($data["colors"] ?? []);
        $accent = self::color((string) ($given["accent"] ?? "")) ?? "#2793ff";
        $colors = [];
        foreach (self::COLORS as $name) {
            $colors[$name] = self::color((string) ($given[$name] ?? "")) ?? $accent;
        }

        return [
            "style" => self::style((string) ($data["style"] ?? "")),
            "name" => self::text((string) ($data["name"] ?? "")),
            "tagline" => self::text((string) ($data["tagline"] ?? "")),
            "greeting" => self::text((string) ($data["greeting"] ?? "")),
            "file" => self::text((string) ($data["file"] ?? ""), self::MAX_LABEL),
            "links" => $links,
            "warning" => self::text((string) ($data["warning"] ?? ""), self::MAX_WARNING),
            "colors" => $colors,
        ];
    }
}
