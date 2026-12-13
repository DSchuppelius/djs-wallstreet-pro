<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : accent_style.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Akzentstil (Customizer: Theme-Stil > Akzentstil): wie Kaesten, Karten und Ueberschriften in
 * Themefarbe gezeichnet werden. Hier stehen die Stile als Daten, ihre Klassen und ihre Namen; das
 * Aussehen steht in src/css/accent.css. Die Klassen setzt frame.php ans <body> (djs_option_classes),
 * der Block-Editor ans <html> seines Rahmens (scripts/editor.php).
 */
defined("ABSPATH") || exit;

/**
 * Akzentstile des Themes (Customizer: Theme-Stil > Akzentstil): Name => Familie. Der erste ist
 * die Vorgabe und der bisherige Stil (Kante links, Trennlinie mit Balken und Raute) - er braucht
 * keine Klasse. Die anderen stehen in src/css/accent.css: "mark" setzt ein Zeichen unter
 * Ueberschriften und Kartenkoepfe (Linie, Skala, Leuchtpunkte, Puls), "frame" fasst Karten und
 * Titel (Winkel, Schnittkante). Die Namen im Customizer: djs_accent_style_labels().
 */
const DJS_ACCENT_STYLES = [
    'classic'   => '',
    'light'     => 'mark',
    'scale'     => 'mark',
    'led'       => 'mark',
    'pulse'     => 'mark',
    'dimension' => 'mark',
    'trace'     => 'mark',
    'morse'     => 'mark',
    'level'     => 'mark',
    'corners'   => 'frame',
    'cut'       => 'frame',
    'register'  => 'frame',
    'cursor'    => 'frame',
];

/** Gewaehlter Akzentstil; unbekannte Werte gelten als der klassische. */
function djs_accent_style(): string {
    $style = (string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get('accent_style');

    return isset(DJS_ACCENT_STYLES[$style]) ? $style : (string) array_key_first(DJS_ACCENT_STYLES);
}

/**
 * Klassen eines Akzentstils: accent-new (nicht der klassische), accent-<Familie>, accent-<Name>.
 * Der klassische Stil hat keine.
 */
function djs_accent_classes(string $style): array {
    $family = DJS_ACCENT_STYLES[$style] ?? '';

    return $family === '' ? [] : ['accent-new', 'accent-' . $family, 'accent-' . $style];
}

/** Namen der Akzentstile fuer den Customizer, in der Reihenfolge von DJS_ACCENT_STYLES. */
function djs_accent_style_labels(): array {
    $labels = [
        'classic'   => __('Classic (edge on the left, line with bar and diamond)', 'djs-wallstreet-pro'),
        'light'     => __('Light line (fine line that fades out)', 'djs-wallstreet-pro'),
        'scale'     => __('Measuring scale (tick marks like on a ruler)', 'djs-wallstreet-pro'),
        'led'       => __('LED row (a row of dots, one of them lit)', 'djs-wallstreet-pro'),
        'pulse'     => __('Pulse (line with a spike like on an oscilloscope)', 'djs-wallstreet-pro'),
        'dimension' => __('Dimension line (line with arrows as in a technical drawing)', 'djs-wallstreet-pro'),
        'trace'     => __('Circuit trace (trace with two bends that ends in a solder pad)', 'djs-wallstreet-pro'),
        'morse'     => __('Morse code (dots and dashes spelling DJS)', 'djs-wallstreet-pro'),
        'level'     => __('Level meter (bars of different heights)', 'djs-wallstreet-pro'),
        'corners'   => __('Corner marks (two angles frame cards and titles)', 'djs-wallstreet-pro'),
        'cut'       => __('Cut corner (bevelled corner, titles between slashes)', 'djs-wallstreet-pro'),
        'register'  => __('Register marks (small crosses in the corners, like print marks)', 'djs-wallstreet-pro'),
        'cursor'    => __('Cursor (title as an input line with a block cursor)', 'djs-wallstreet-pro'),
    ];

    return array_intersect_key(array_merge(DJS_ACCENT_STYLES, $labels), DJS_ACCENT_STYLES);
}
