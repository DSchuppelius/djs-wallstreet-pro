<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-tool-embed.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tools einbetten: die Regeln ohne WordPress - welches Farbschema eine Einbettung zeigt, welche Skripte
 * und Stylesheets in die Seite der Einbettung duerfen, wie hoch sie anfaengt. Die Anbindung an
 * WordPress steht in tool_embed.php. Tests: tests/tool-embed.test.php.
 */
defined("ABSPATH") || exit;

final class DJS_Tool_Embed {
    /** Hoehe, mit der eine Einbettung beginnt, bis die Seite darin ihre eigene meldet (Pixel) */
    public const HEIGHT = 640;
    /** Grenzen fuer die gemeldete Hoehe im Code zum Einbetten (tools.js) */
    public const MIN_HEIGHT = 200;
    public const MAX_HEIGHT = 5000;
    /** Farbschemata, die eine Einbettung ueber ?scheme= waehlen kann; "auto" folgt dem Geraet */
    public const SCHEMES = ["light", "dark", "auto"];

    /**
     * Farbschema einer Einbettung: der Wert aus ?scheme=, wenn er gueltig ist, sonst die Vorgabe der
     * Website.
     */
    public static function scheme($value, string $default): string {
        $value = is_string($value) ? strtolower(trim($value)) : "";
        if (in_array($value, self::SCHEMES, true)) {
            return $value;
        }
        return in_array($default, self::SCHEMES, true) ? $default : "auto";
    }

    /** Adresse der Einbettung mit dem gewaehlten Farbschema */
    public static function url(string $embed_url, string $scheme): string {
        if ($embed_url === "" || !in_array($scheme, self::SCHEMES, true)) {
            return $embed_url;
        }
        $hash = "";
        $at   = strpos($embed_url, "#");
        if ($at !== false) {
            $hash      = substr($embed_url, $at);
            $embed_url = substr($embed_url, 0, $at);
        }
        return $embed_url . (str_contains($embed_url, "?") ? "&" : "?") . "scheme=" . $scheme . $hash;
    }

    /** Hoehe fuer die Antwort auf oEmbed: nie kleiner als HEIGHT - ein Rechner braucht Platz */
    public static function height($height): int {
        return max((int) $height, self::HEIGHT);
    }

    /**
     * Darf eine Datei in die Seite der Einbettung? Nur, wenn ihre Adresse unter einem der Praefixe
     * liegt (Ordner von WordPress, des Themes und der Plugins, die Tools mitbringen).
     * Relative Adressen ("/wp-includes/...", "//host/...") gelten fuer die Website ($home).
     * Verglichen werden Host (mit Port) und Pfad, nicht das Schema: http und https sind dieselbe
     * Datei. Pfade mit ".." oder "." als Abschnitt (auch kodiert als %2e) und Rueckstriche zaehlen nie -
     * der Browser loest sie auf, und so laege die Datei in Wahrheit ausserhalb des Ordners.
     *
     * @param string[] $prefixes Adressen von Ordnern, jede mit "/" am Ende
     */
    public static function allowed(string $src, array $prefixes, string $home): bool {
        $file = self::locate($src, $home);
        if ($file === null) {
            return false;
        }
        foreach ($prefixes as $prefix) {
            $dir = self::locate((string) $prefix, $home);
            if ($dir === null || !str_ends_with($dir["path"], "/")) {
                continue;
            }
            if ($file["host"] === $dir["host"] && str_starts_with($file["path"], $dir["path"])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Host und Pfad einer Adresse - null, wenn sie sich nicht sicher zuordnen laesst.
     *
     * @return array{host: string, path: string}|null
     */
    private static function locate(string $url, string $home): ?array {
        $url = trim($url);
        if ($url === "" || str_contains($url, "\\") || preg_match('/[\x00-\x20]/', $url)) {
            return null;
        }
        if (str_starts_with($url, "//")) {
            $url = "https:" . $url;
        } elseif (str_starts_with($url, "/")) {
            $base = self::locate($home, "");
            if ($base === null) {
                return null;
            }
            $url = "https://" . $base["host"] . $url;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts["scheme"], $parts["host"]) || !in_array(strtolower($parts["scheme"]), ["http", "https"], true)) {
            return null;
        }
        if (isset($parts["user"]) || isset($parts["pass"])) {
            return null;
        }
        $path = $parts["path"] ?? "/";
        // Abschnitte "." und ".." (auch %2e, %2E) - der Browser wuerde sie aufloesen
        $segments = explode("/", strtolower(rawurldecode($path)));
        foreach ($segments as $segment) {
            if ($segment === "." || $segment === "..") {
                return null;
            }
        }
        $host = strtolower($parts["host"]) . (isset($parts["port"]) ? ":" . (int) $parts["port"] : "");
        return ["host" => $host, "path" => $path];
    }
}
