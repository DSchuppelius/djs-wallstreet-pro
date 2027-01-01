<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : inline_script.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Gebaute Skripte aus assets/dist, die das Theme als Inline-<script> ausgibt - fuer Code, der vor
 * dem ersten Zeichnen laufen muss oder unmittelbar vor einem Plugin-Skript (eine eigene Datei kaeme
 * zu spaet). Tests: tests/inline-script.test.php (Ausgabe = Build) und tests/inline-script.test.mjs
 * (jedes Skript der Liste ist gueltiges JavaScript ohne Zeichenfolge, die den Block beendet).
 */
defined("ABSPATH") || exit;

/**
 * Die Skripte, die inline erscheinen duerfen (Name ohne .min.js), mit ihrem Aufrufer. Nur sie
 * liefert djs_inline_script - und nur fuer sie gelten die Tests.
 */
const DJS_INLINE_SCRIPTS = [
    "header-fit",            // template-parts/global/header/header.php
    "arrival",               // functions/theme/page_arrival.php (header.php)
    "tool-embed",            // template-parts/tool/embed.php
    "load-on-ready",         // functions/scripts/load_on_ready.php
    "cookie-notice-instant", // dort, DJS_LOAD_ON_READY_EXTRAS
];

/**
 * Inhalt fuer ein Inline-<script>: das gebaute Skript, so wie es ist. Leer fuer Namen ausserhalb
 * von DJS_INLINE_SCRIPTS und ohne Build.
 */
function djs_inline_script(string $name): string {
    static $cache = [];
    if (!isset($cache[$name])) {
        $file         = THEME_ASSETS_PATH . "/dist/" . basename($name) . ".min.js";
        $cache[$name] = in_array($name, DJS_INLINE_SCRIPTS, true) && is_readable($file) ? djs_script_element_text((string) file_get_contents($file)) : "";
    }
    return $cache[$name];
}

/**
 * JavaScript so entschaerfen, dass es einen <script>-Block weder vorzeitig schliesst noch dessen
 * Ende verschiebt: Das tun nach dem HTML-Standard nur "<script" und "</script" (Gross/klein egal),
 * gefolgt von Leerraum, "/" oder ">". Bei ihnen wird das "s" zu s (bzw. S) - in
 * Zeichenketten, regulaeren Ausdruecken und Kommentaren bedeutungsgleich. Genauso macht es
 * WordPress seit 7.0 (WP_HTML_Tag_Processor::escape_javascript_script_contents); darauf allein
 * verlaesst sich das Theme nicht: Es laeuft ab WordPress 6.3, und header.php und embed.php geben
 * den Block selbst aus.
 * Nicht jedes "</" ersetzen: "<\/" ist nur in Zeichenketten dasselbe. Im regulaeren Ausdruck
 * /</g wurde daraus /<\/g, ... - das ganze Skript des Cookie-Hinweises brach mit einem
 * SyntaxError ab (PageSpeed mobil auf daniel-schuppelius.de, Dezember 2026).
 */
function djs_script_element_text(string $code): string {
    return (string) preg_replace_callback(
        '~(</?)([sS])(cript[ \t\f\r\n/>])~i',
        static fn(array $m): string => $m[1] . ($m[2] === "s" ? "\\u0073" : "\\u0053") . $m[3],
        $code
    );
}
