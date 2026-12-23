<?php
/*
 * Created on   : Wed Dec 23 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : style_options.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Stil-Einstellungen (Customizer: Theme-Stil): Flaechenton, Licht, Titel, Knoepfe ... Jede ist eine
 * Auswahl aus festen Werten; der erste Wert ist die Vorgabe und der bisherige Stil, er setzt keine
 * Klasse. Jeder andere setzt am <html> die Klasse <Praefix>-<Wert> (Website: djs_html_theme_attr()
 * in frame.php, Block-Editor: scripts/editor.php). Am <html>, nicht am <body>: Der Flaechenton
 * tauscht Farb-Tokens, und Tokens, die tokens.css am :root aus anderen ableitet (--tool-card-face
 * aus --glass-panel), folgen nur, wenn der Tausch am selben Element geschieht.
 * Aussehen: Flaechenton in src/css/tokens.css, alles andere in src/css/style-options.css.
 */
defined("ABSPATH") || exit;

/**
 * Einstellung => Praefix der Klasse und Werte (erster = Vorgabe ohne Klasse). Namen und
 * Beschreibungen fuer den Customizer: djs_style_option_texts(). Vorgaben im Setup
 * (theme_setup_data.php) = jeweils der erste Wert; tests/style-options.test.mjs gleicht alles ab.
 */
const DJS_STYLE_OPTIONS = [
    'surface_tone' => ['prefix' => 'tone', 'values' => ['classic', 'tinted', 'deep']],
    'light_effect' => ['prefix' => 'light', 'values' => ['off', 'glow', 'rim']],
    'title_weight' => ['prefix' => 'titles', 'values' => ['light', 'bold']],
    'button_style' => ['prefix' => 'buttons', 'values' => ['gloss', 'satin', 'glass']],
];

/** Gewaehlter Wert einer Stil-Einstellung; unbekannte Werte gelten als die Vorgabe. */
function djs_style_option(string $option): string {
    $values = DJS_STYLE_OPTIONS[$option]['values'] ?? [''];
    $value  = (string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get($option);

    return in_array($value, $values, true) ? $value : $values[0];
}

/** Gespeicherter Wert, wenn er einer der Werte ist, sonst die Vorgabe (Customizer). */
function djs_style_option_sanitize(string $option, $value): string {
    $values = DJS_STYLE_OPTIONS[$option]['values'] ?? [''];

    return in_array((string) $value, $values, true) ? (string) $value : $values[0];
}

/** Klasse eines Werts (leer fuer die Vorgabe). */
function djs_style_option_class(string $option, string $value): string {
    $entry = DJS_STYLE_OPTIONS[$option] ?? null;
    if ($entry === null || !in_array($value, $entry['values'], true) || $value === $entry['values'][0]) {
        return '';
    }

    return $entry['prefix'] . '-' . $value;
}

/** Klassen aller gewaehlten Stil-Einstellungen fuer das <html>. */
function djs_style_option_classes(): array {
    $classes = [];
    foreach (array_keys(DJS_STYLE_OPTIONS) as $option) {
        $class = djs_style_option_class($option, djs_style_option($option));
        if ($class !== '') {
            $classes[] = $class;
        }
    }

    return $classes;
}

/**
 * Texte fuer den Customizer: label, description und je Wert ein Name (choices), in der
 * Reihenfolge von DJS_STYLE_OPTIONS.
 */
function djs_style_option_texts(): array {
    return [
        'surface_tone' => [
            'label' => __('Surface tone', 'djs-wallstreet-pro'),
            'description' => __('How dark the surfaces are and which tint they have. Tinted and deep follow the theme color and both color schemes.', 'djs-wallstreet-pro'),
            'choices' => [
                'classic' => __('Classic (neutral gray)', 'djs-wallstreet-pro'),
                'tinted' => __('Tinted (surfaces take on some of the theme color)', 'djs-wallstreet-pro'),
                'deep' => __('Deep (almost black or white, with a fine edge)', 'djs-wallstreet-pro'),
            ],
        ],
        'light_effect' => [
            'label' => __('Lighting', 'djs-wallstreet-pro'),
            'description' => __('Light in the theme color gives the surfaces depth. With "Reduce transparency" only the edges stay; the light spot needs a mouse and follows it only without "Reduce motion".', 'djs-wallstreet-pro'),
            'choices' => [
                'off' => __('Off', 'djs-wallstreet-pro'),
                'glow' => __('Glow (soft light behind the sections, a light edge on the tiles)', 'djs-wallstreet-pro'),
                'rim' => __('Rim light (fine edge around the tiles, a light spot follows the mouse)', 'djs-wallstreet-pro'),
            ],
        ],
        'title_weight' => [
            'label' => __('Titles', 'djs-wallstreet-pro'),
            'description' => __('Titles of cards, banners, sections and the headings in posts.', 'djs-wallstreet-pro'),
            'choices' => [
                'light' => __('Light (thin and large)', 'djs-wallstreet-pro'),
                'bold' => __('Bold (heavier, set tighter and a little smaller)', 'djs-wallstreet-pro'),
            ],
        ],
        'button_style' => [
            'label' => __('Buttons', 'djs-wallstreet-pro'),
            'description' => __('Surface of the theme buttons, also in forms, windows, the cookie notice and the share buttons. The icon field and its animation stay in every style.', 'djs-wallstreet-pro'),
            'choices' => [
                'gloss' => __('Gloss (hard gloss edge in the middle)', 'djs-wallstreet-pro'),
                'satin' => __('Satin (soft gradient, glow on hover)', 'djs-wallstreet-pro'),
                'glass' => __('Glass (translucent with an edge in the theme color)', 'djs-wallstreet-pro'),
            ],
        ],
    ];
}
