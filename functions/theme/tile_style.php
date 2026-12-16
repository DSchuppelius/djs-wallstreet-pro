<?php
/*
 * Created on   : Tue Dec 15 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tile_style.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Kachelstil (Customizer: Theme-Stil > Kachelstil): wie die Karten von Toolbox und Databox in der
 * Darstellung "hub" aufgebaut sind - die Karten der Bereiche und die der Tools darin. Der Akzentstil
 * (accent_style.php) verziert eine Karte, der Kachelstil ordnet ihren Inhalt; beide sind unabhaengig
 * waehlbar. Hier stehen die Stile als Daten und alles, was sie ausrechnen; das Aussehen steht in
 * src/css/tiles.css, die Klassen setzt template-parts/tool/overview.php an die Uebersicht.
 */
defined("ABSPATH") || exit;

/**
 * Kachelstile: Name => Teile der Bereichskarte, die er weglaesst ("desc" Beschreibung, "subs" Zeile
 * mit Unterbereichen, "list" Tools, "text" Kurztext der Tools, "more" Weg zur ganzen Liste). Der
 * erste ist die Vorgabe und der bisherige Aufbau - er braucht keine Klasse. Die Namen im
 * Customizer: djs_tile_style_labels().
 * "mosaic" zeigt je nach Groesse der Karte mehr: djs_tile_parts().
 */
const DJS_TILE_STYLES = [
    'classic' => [],
    'stage'   => ['text'],
    'tab'     => [],
    'key'     => [],
    'pins'    => [],
    'tree'    => ['subs', 'text', 'more'],
    'wide'    => [],
    'drawer'  => ['subs'],
    'element' => ['desc', 'subs', 'list', 'more'],
    'mosaic'  => ['desc', 'list', 'text', 'more'],
];

/** Teile einer Bereichskarte, die ein Kachelstil weglassen kann. */
const DJS_TILE_PARTS = ['desc', 'subs', 'list', 'text', 'more'];

/** Mosaik: Felder der groessten Karte (zwei Spalten, drei Zeilen) und Spalten des Rasters. */
const DJS_TILE_LEAD_CELLS = 6;
const DJS_TILE_COLUMNS    = 4;

/** Gewaehlter Kachelstil; unbekannte Werte gelten als der bisherige Aufbau. */
function djs_tile_style(): string {
    $style = (string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get('tile_style');

    return isset(DJS_TILE_STYLES[$style]) ? $style : (string) array_key_first(DJS_TILE_STYLES);
}

/** Klassen eines Kachelstils an der Uebersicht, mit Leerzeichen davor; der bisherige Aufbau hat keine. */
function djs_tile_class(string $style): string {
    return isset(DJS_TILE_STYLES[$style]) && $style !== array_key_first(DJS_TILE_STYLES) ? ' tool-tiles tool-tiles--' . $style : '';
}

/**
 * Gibt das Stylesheet der Kachelstile aus, vor der Uebersicht (template-parts/tool/overview.php): Nur
 * dort wird es gebraucht, und erst die Vorlage weiss, dass sie eine ist. Ein <link> im Inhalt haelt
 * das Zeichnen dahinter an, die Karten erscheinen also gleich richtig. Der bisherige Aufbau braucht
 * keins; auf Papier gilt er immer (media="screen").
 */
function djs_tile_stylesheet(string $style): void {
    if (djs_tile_class($style) === '') {
        return;
    }
    $file = 'dist/tiles.css';
    wp_register_style('djs-wallstreet-pro-tiles', djs_asset_uri($file), ['djs-wallstreet-pro'], djs_asset_version($file), 'screen');
    wp_print_styles('djs-wallstreet-pro-tiles');
}

/** Namen der Kachelstile fuer den Customizer, in der Reihenfolge von DJS_TILE_STYLES. */
function djs_tile_style_labels(): array {
    $labels = [
        'classic' => __('Classic (icon, name and number on top, the tools below)', 'djs-wallstreet-pro'),
        'stage'   => __('Stage (a large color field with the icon as a picture)', 'djs-wallstreet-pro'),
        'tab'     => __('Index cards (cards with staggered tabs)', 'djs-wallstreet-pro'),
        'key'     => __('Button (the head is a theme button with an icon field)', 'djs-wallstreet-pro'),
        'pins'    => __('Pinout (each card is a chip, each tool has its own pin)', 'djs-wallstreet-pro'),
        'tree'    => __('Directory (sub-areas as folders, tools as entries)', 'djs-wallstreet-pro'),
        'wide'    => __('Landscape (two wide cards per row, color field on the left)', 'djs-wallstreet-pro'),
        'drawer'  => __('Drawers (a tool cabinet, a click pulls a drawer open)', 'djs-wallstreet-pro'),
        'element' => __('Elements (like the periodic table, the more tools the stronger the color)', 'djs-wallstreet-pro'),
        'mosaic'  => __('Mosaic (the more tools, the larger the card)', 'djs-wallstreet-pro'),
    ];

    return array_intersect_key(array_merge(DJS_TILE_STYLES, $labels), DJS_TILE_STYLES);
}

/**
 * Welche Teile die Karte eines Bereichs zeigt: [Teil => bool]. $cells ist die Groesse der Karte im
 * Mosaik (djs_tile_spans()): Die groesste zeigt statt der Unterbereiche ihre Tools, die mittleren
 * ihre Unterbereiche, die kleinen nur Name und Anzahl.
 */
function djs_tile_parts(string $style, int $cells = 1): array {
    $hidden = DJS_TILE_STYLES[$style] ?? [];
    if ($style === 'mosaic') {
        $hidden = $cells >= DJS_TILE_LEAD_CELLS ? ['desc', 'subs', 'text', 'more'] : ($cells > 1 ? $hidden : DJS_TILE_PARTS);
    }

    return array_map(static fn(string $part): bool => !in_array($part, $hidden, true), array_combine(DJS_TILE_PARTS, DJS_TILE_PARTS));
}

/**
 * Mosaik: Felder je Karte aus der Anzahl der Tools - die groesste belegt sechs (zwei Spalten, drei
 * Zeilen), Bereiche ueber der Haelfte der groessten zwei, die uebrigen eines. Damit das Raster von
 * vier Spalten ohne Luecke endet, werden so viele der naechstgroessten verbreitert (oder wieder
 * schmal), bis die Summe aufgeht; neben der groessten Karte muessen sechs Felder gefuellt sein. Bei
 * weniger als vier Bereichen gaebe es die nicht - dann ist keine Karte so gross.
 * Rueckgabe: dieselben Schluessel mit 1, 2 oder 6.
 */
function djs_tile_spans(array $counts): array {
    $cells = array_map(static fn(): int => 1, $counts);
    $total = count($counts);
    if ($total < 2) {
        return $cells;
    }
    arsort($counts); // stabil: gleich grosse bleiben in ihrer Reihenfolge
    $keys = array_keys($counts);
    $max  = (int) reset($counts);
    $lead = $total >= 4;
    if ($lead) {
        $cells[array_shift($keys)] = DJS_TILE_LEAD_CELLS;
    }
    $least = $lead ? 2 * DJS_TILE_LEAD_CELLS : DJS_TILE_COLUMNS;
    $want  = count(array_filter($keys, static fn($key): bool => (int) $counts[$key] * 2 > $max));
    // Felder, wenn $wide Karten zwei Spalten breit sind
    $sum   = static fn(int $wide): int => ($lead ? DJS_TILE_LEAD_CELLS : 0) + count($keys) + $wide;
    $fits  = array_filter(range(0, count($keys)), static fn(int $wide): bool => $sum($wide) % DJS_TILE_COLUMNS === 0 && $sum($wide) >= $least);
    if ($fits) {
        // Die passende Zahl, die am naechsten an der gewuenschten liegt
        usort($fits, static fn(int $a, int $b): int => [abs($a - $want), $a] <=> [abs($b - $want), $b]);
        foreach (array_slice($keys, 0, $fits[0]) as $key) {
            $cells[$key] = 2;
        }
    }

    return $cells;
}

/**
 * Element: Kuerzel aus zwei Zeichen je Name, jedes nur einmal - der Anfangsbuchstabe und der
 * naechste Buchstabe, der noch frei ist ("Handwerk" Ha, "Haushalt" Hu), sonst eine Ziffer. Beginnt
 * der Name mit einer Ziffer, zaehlen seine ersten beiden Zeichen ("3D-Drucker" 3D). Rueckgabe:
 * dieselben Schluessel; leer, wenn ein Name weder Buchstaben noch Ziffern hat.
 */
function djs_tile_symbols(array $names): array {
    $upper   = static fn(string $text): string => function_exists('mb_strtoupper') ? mb_strtoupper($text) : strtoupper($text);
    $lower   = static fn(string $text): string => function_exists('mb_strtolower') ? mb_strtolower($text) : strtolower($text);
    $symbols = [];
    foreach ($names as $key => $name) {
        $chars = preg_split('//u', (string) preg_replace('/[^\p{L}\p{N}]+/u', '', (string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (!$chars) {
            $symbols[$key] = '';
            continue;
        }
        $first = $upper((string) array_shift($chars));
        $next  = ctype_digit($first) ? array_map($upper, array_slice($chars, 0, 1)) : [];
        $pick  = $first;
        foreach (array_merge($next, array_map($lower, $chars), array_map('strval', range(2, 9))) as $char) {
            if (!in_array($first . $char, $symbols, true)) {
                $pick = $first . $char;
                break;
            }
        }
        $symbols[$key] = $pick;
    }

    return $symbols;
}

/** Verzeichnis: ein Name als Pfad ("Geld, Büro und Zeit" -> "geld-büro-und-zeit/"); leer ohne Buchstaben und Ziffern. */
function djs_tile_path(string $name): string {
    $path = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $name), '-');

    return $path === '' ? '' : (function_exists('mb_strtolower') ? mb_strtolower($path) : strtolower($path)) . '/';
}

/**
 * Element: Anteil der Themefarbe an der Flaeche in Prozent, 14 bis 100. Aus der Wurzel des Anteils
 * am groessten Bereich - sonst saehen alle kleinen gleich aus, sobald einer sehr gross ist.
 */
function djs_tile_share(int $count, int $max): int {
    return $max > 0 ? (int) round(14 + 86 * sqrt(min(1, max(0, $count) / $max))) : 14;
}

/** Zusatz zur Anzahl ("52 Tools") in Kachelstilen, die sie ausschreiben; sonst leer. $kind wie im Katalog. */
function djs_tile_unit_markup(string $style, int $count, string $kind): string {
    if (!in_array($style, ['stage', 'pins', 'wide', 'mosaic'], true)) {
        return '';
    }
    if ($kind === DJS_TOOL_KIND_DATA) {
        $unit = $count === 1 ? __('Table', 'djs-wallstreet-pro') : __('Tables', 'djs-wallstreet-pro');
    } else {
        $unit = $count === 1 ? __('Tool', 'djs-wallstreet-pro') : __('Tools', 'djs-wallstreet-pro');
    }

    return ' <span class="tool-box__unit">' . esc_html($unit) . '</span>';
}

/**
 * Markup eines Kachelstils an der Karte eines Tools (.tool-hub__cards): das Feld mit dem Symbol, der
 * Reiter, der Pfad oder das Kuerzel. $data: icon (Name der Schrift), place (Name des Unterbereichs,
 * sonst des Bereichs), symbol (Kuerzel des Bereichs), number (laufende Nummer ab 1). Die Werte
 * stehen schon auf der Seite - das Markup ist fuer Vorleser verborgen. Leer, wenn der Stil nichts zeigt.
 */
function djs_tile_tool_markup(string $style, array $data): string {
    $inner = '';
    if (in_array($style, ['stage', 'key', 'wide'], true)) {
        $inner = '<span class="material-icons">' . esc_html((string) ($data['icon'] ?? '')) . '</span>';
    } elseif ($style === 'tab') {
        $inner = esc_html((string) ($data['place'] ?? ''));
    } elseif ($style === 'tree') {
        $inner = esc_html(djs_tile_path((string) ($data['place'] ?? '')));
    } elseif ($style === 'element' && ($data['symbol'] ?? '') !== '') {
        $inner = '<sup>' . (int) ($data['number'] ?? 0) . '</sup>' . esc_html((string) $data['symbol']);
    }

    return $inner === '' ? '' : '<span class="tool-hub__mark" aria-hidden="true">' . $inner . '</span>';
}

/**
 * Attribut einer Karte, deren Flaeche in beiden Farbschemata dunkel ist (Pinbelegung: das Gehaeuse
 * eines Chips): Alles darin nimmt die Werte des dunklen Schemas. Mit Leerzeichen davor, sonst leer.
 */
function djs_tile_scheme(string $style): string {
    return $style === 'pins' ? ' data-theme="wallstreet-dark"' : '';
}
