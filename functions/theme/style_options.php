<?php
/*
 * Created on   : Wed Dec 23 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : style_options.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Stil-Einstellungen (Customizer: Theme-Stil): Flaechenton, Licht, Titel, Knoepfe, Abschnittskopf, Kopfleiste, Leseansicht, Blocksatz,
 * Symbole der Seitenleiste, Regal und Kisten der Mediathek ... Jede
 * ist eine Auswahl aus festen Werten; der erste Wert ist die Vorgabe und der bisherige Stil, er setzt keine
 * Klasse. Jeder andere setzt am <html> die Klasse <Praefix>-<Wert> (Website: djs_html_theme_attr()
 * in frame.php, Block-Editor: scripts/editor.php). Am <html>, nicht am <body>: Der Flaechenton
 * tauscht Farb-Tokens, und Tokens, die tokens.css am :root aus anderen ableitet (--tool-card-face
 * aus --glass-panel), folgen nur, wenn der Tausch am selben Element geschieht.
 * Aussehen: Flaechenton in src/css/tokens.css, Regal und Kisten der Mediathek in src/css/media.css (nur dort
 * geladen), alles andere in src/css/style-options.css. Die
 * Leseansicht gibt dazu Markup aus (functions/theme/reading.php), die Symbole der Seitenleiste ebenso
 * (functions/widget/widget-icons.php).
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
    'section_head' => ['prefix' => 'head', 'values' => ['center', 'start', 'kicker']],
    'header_scrolled' => ['prefix' => 'header', 'values' => ['bar', 'island']],
    'reading_view' => ['prefix' => 'reading', 'values' => ['widgets', 'contents']],
    'text_justify' => ['prefix' => 'justified', 'values' => ['auto', 'all', 'none']],
    'sidebar_icons' => ['prefix' => 'sidebar', 'values' => ['plain', 'icons']],
    'media_shelf' => ['prefix' => 'shelf', 'values' => ['spines', 'tapes', 'books']],
    'media_crates' => ['prefix' => 'crates', 'values' => ['spines', 'sleeves', 'cassettes']],
];

/**
 * Rubriken fuer den Abschnittskopf "Gross mit Kennung" (section_head = kicker): Schluessel, den die
 * Vorlage an djs_section_heading() gibt => Name, wenn die Einstellung section_kicker_<Schluessel>
 * leer ist. Eigene Felder, weil Seiten ihre Abschnitte anders nennen ("Meine Interessen" statt
 * Leistungen); das Multilingual-Plugin uebersetzt ausgefuellte Felder wie jedes Textfeld des Customizers.
 */
function djs_section_kicker_defaults(): array {
    return [
        'blog' => __('Blog', 'djs-wallstreet-pro'),
        'tools' => __('Toolbox', 'djs-wallstreet-pro'),
        'portfolio' => __('Projects', 'djs-wallstreet-pro'),
        'services' => __('Services', 'djs-wallstreet-pro'),
        'team' => __('Team', 'djs-wallstreet-pro'),
        'testimonials' => __('Testimonials', 'djs-wallstreet-pro'),
        'clients' => __('Clients', 'djs-wallstreet-pro'),
        'partners' => __('Partners', 'djs-wallstreet-pro'),
        'contact' => __('Contact', 'djs-wallstreet-pro'),
        'profile' => __('Profile', 'djs-wallstreet-pro'),
    ];
}

/** Rubrik eines Abschnitts: das Feld im Customizer oder der Name aus der Liste; '' fuer unbekannte. */
function djs_section_kicker(string $key): string {
    $defaults = djs_section_kicker_defaults();
    if (!isset($defaults[$key])) {
        return '';
    }
    $label = trim((string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get('section_kicker_' . $key));

    return $label !== '' ? $label : $defaults[$key];
}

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
        'section_head' => [
            'label' => __('Section headings', 'djs-wallstreet-pro'),
            'description' => __('Heading above the sections of the home page and of other pages. Left and large show the link to the overview ("Show all ...") in the heading instead of a button below the section.', 'djs-wallstreet-pro'),
            'choices' => [
                'center' => __('Centered (line below the title, button below the section)', 'djs-wallstreet-pro'),
                'start' => __('Left with link (aligned with the content, link to the overview on the right)', 'djs-wallstreet-pro'),
                'kicker' => __('Large with label (number and label above a large title)', 'djs-wallstreet-pro'),
            ],
        ],
        'header_scrolled' => [
            'label' => __('Header when scrolling', 'djs-wallstreet-pro'),
            'description' => __('How the fixed header looks once the page scrolls. The island floats with some space to the edges and has rounded ends; the cookie and accessibility buttons turn round and sit at its ends. Only with the fixed header.', 'djs-wallstreet-pro'),
            'choices' => [
                'bar' => __('Bar (full width, line in the theme color)', 'djs-wallstreet-pro'),
                'island' => __('Island (floating with rounded ends and a glow in the theme color)', 'djs-wallstreet-pro'),
            ],
        ],
        'reading_view' => [
            'label' => __('Reading view', 'djs-wallstreet-pro'),
            'description' => __('Sidebar of posts. Contents starts it with a table of contents of the subheadings, lower levels indented, that stays in view while reading: finished sections are ticked off, the current one is highlighted. Reading time and words appear below the title, the line of the fixed header fills with the reading progress. The widgets follow below and scroll underneath it.', 'djs-wallstreet-pro'),
            'choices' => [
                'widgets' => __('Widgets (as before)', 'djs-wallstreet-pro'),
                'contents' => __('Contents (table of contents, reading time and progress)', 'djs-wallstreet-pro'),
            ],
        ],
        'text_justify' => [
            'label' => __('Justified text', 'djs-wallstreet-pro'),
            'description' => __('Alignment of running text: posts, pages, excerpts, comments, text widgets and the short texts of the cards. Everywhere sets it justified with hyphenation, nowhere flush left - also paragraphs set to justify in the editor. Headings, quotes and centered text stay as they are.', 'djs-wallstreet-pro'),
            'choices' => [
                'auto' => __('As set (paragraphs as in the editor, cards as in the theme)', 'djs-wallstreet-pro'),
                'all' => __('Everywhere (all running text justified)', 'djs-wallstreet-pro'),
                'none' => __('Nowhere (all running text flush left)', 'djs-wallstreet-pro'),
            ],
        ],
        'sidebar_icons' => [
            'label' => __('Sidebar icons', 'djs-wallstreet-pro'),
            'description' => __('Icon in the theme color in front of the titles of the sidebar: the widgets and the table of contents of the reading view. It matches the kind of widget (search, categories, archive, comments ...), widgets with only text get a text icon. In the settings of a widget group or of a classic widget you can choose another one or none.', 'djs-wallstreet-pro'),
            'choices' => [
                'plain' => __('Without icons (as before)', 'djs-wallstreet-pro'),
                'icons' => __('With icons (matching the widget, can be chosen per widget)', 'djs-wallstreet-pro'),
            ],
        ],
        'media_shelf' => [
            'label' => __('Media library: shelf', 'djs-wallstreet-pro'),
            'description' => __('What stands on the shelf of the programmes in the media library. Width (running time), height and the color of the broadcaster stay the same in every style.', 'djs-wallstreet-pro'),
            'choices' => [
                'spines' => __('Spines (plain colored spines, as before)', 'djs-wallstreet-pro'),
                'tapes' => __('Video tapes (black shell, paper label with stripes in the color of the broadcaster, running time as tape length)', 'djs-wallstreet-pro'),
                'books' => __('Books (rounded spine with embossed lines and a cloth texture)', 'djs-wallstreet-pro'),
            ],
        ],
        'media_crates' => [
            'label' => __('Media library: music crates', 'djs-wallstreet-pro'),
            'description' => __('What stands in the crates of the music. Sleeves and cassettes stand one behind the other and show their front. The one under the pointer, the focused one and the one on the deck stand open, the others in their row move aside.', 'djs-wallstreet-pro'),
            'choices' => [
                'spines' => __('Spines (narrow spines, as before)', 'djs-wallstreet-pro'),
                'sleeves' => __('Record sleeves (square cover with a title strip, the record peeks out at the side)', 'djs-wallstreet-pro'),
                'cassettes' => __('Music cassettes (upright, with the title line, the window and the reels)', 'djs-wallstreet-pro'),
            ],
        ],
    ];
}
