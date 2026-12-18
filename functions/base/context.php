<?php
/*
 * Created on   : Wed Dec 02 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : context.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Zustand einer Seitenausgabe - statt globaler Variablen.
 *
 * Manche Angaben muessen von einem Template zum naechsten wandern, ohne dass sie sich als
 * Argument durchreichen lassen: djs_layout_start() und djs_layout_end() stehen in verschiedenen
 * Dateien, ein Shortcode kennt seinen umgebenden Shortcode nicht. Frueher lagen sie in $GLOBALS
 * und in "global $x" - fuer jedes Plugin sicht- und ueberschreibbar, ohne Ort, an dem man sie
 * findet. Hier haben sie einen Namen, einen Platz und zwei klare Formen:
 *
 *   Merker   DJS_Context::set("banner", true) / DJS_Context::get("banner")
 *   Stapel   DJS_Context::push("layout", $args) ... DJS_Context::pop("layout")
 *            fuer alles mit Anfang und Ende; DJS_Context::current("layout") liest das oberste
 *            Element. Verschachtelung geht damit von selbst auf.
 *
 * Verwendete Schluessel: layout (djs_layout_start/_end), meta_context (djs_blog_loop,
 * Blog-Abschnitt der Startseite), tabgroup ([tabgroup]/[tabs]), banner (Seitenbanner wurde
 * ausgegeben), banner_image (es hat ein Bild mit fetchpriority="high"), home_h1 (der Slider hat
 * die Hauptueberschrift der Startseite gestellt), lead_image und eager_images (Ladereihenfolge der
 * Bilder, functions/theme/image_priority.php).
 *
 * Was WordPress selbst global fuehrt, bleibt dessen Sache; wo das Theme es braucht, holt es
 * die Werte ueber die beiden Funktionen am Ende dieser Datei.
 */
defined("ABSPATH") || exit;

final class DJS_Context {
    /** @var array<string, mixed> */
    private static array $values = [];
    /** @var array<string, array<int, mixed>> */
    private static array $stacks = [];

    public static function get(string $key, mixed $default = null): mixed {
        return self::$values[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void {
        self::$values[$key] = $value;
    }

    public static function push(string $key, mixed $value): void {
        self::$stacks[$key][] = $value;
    }

    /** Nimmt das oberste Element vom Stapel; $default, wenn er leer ist. */
    public static function pop(string $key, mixed $default = null): mixed {
        return empty(self::$stacks[$key]) ? $default : array_pop(self::$stacks[$key]);
    }

    /** Das oberste Element des Stapels, ohne es zu entfernen. */
    public static function current(string $key, mixed $default = null): mixed {
        return empty(self::$stacks[$key]) ? $default : self::$stacks[$key][array_key_last(self::$stacks[$key])];
    }
}

/**
 * Die Hauptabfrage der Seite. WordPress haelt sie nur als globale Variable bereit - das Theme
 * greift an dieser einen Stelle darauf zu.
 */
function djs_main_query(): WP_Query {
    global $wp_query;
    return $wp_query;
}

/**
 * Dateiname des Templates, das WordPress fuer diese Seite gewaehlt hat ("category.php");
 * leer, solange noch keines feststeht. Auch das fuehrt WordPress nur global.
 */
function djs_loaded_template(): string {
    global $template;
    return is_string($template) ? basename($template) : "";
}
