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
 * "mosaic" zeigt je nach Groesse der Karte mehr: djs_tile_parts(). Bei "disk", "line" und "tree"
 * steht der Weg zur ganzen Liste als letzte Zeile darin: DJS_TILE_REST_LINE.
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
    'peg'     => ['desc', 'subs', 'list', 'text', 'more'],
    'board'   => ['desc', 'list', 'text', 'more'],
    'disk'    => ['desc', 'subs', 'text', 'more'],
    'line'    => ['desc', 'subs', 'text', 'more'],
    'rack'    => ['desc', 'subs', 'text', 'more'],
    'gauge'   => ['desc', 'subs', 'list', 'text', 'more'],
    'binder'  => ['desc', 'subs', 'list', 'text', 'more'],
    'comb'    => ['desc', 'subs', 'list', 'text', 'more'],
    'toc'     => ['desc', 'subs', 'text', 'more'],
];

/** Teile einer Bereichskarte, die ein Kachelstil weglassen kann. */
const DJS_TILE_PARTS = ['desc', 'subs', 'list', 'text', 'more'];

/**
 * Stile, deren Karte selbst eine Form hat (Werkzeug am Haken, Zeile einer Tafel, Diskette, Wabe ...)
 * oder gar keinen Kasten: Ein Akzent, der Kaesten fasst, faende dort keinen. Sie tragen die Klasse
 * .is-form, und tiles.css schaltet ihn an der Karte ab - an den Ueberschriften der Seite gilt er weiter.
 */
const DJS_TILE_FORMS = ['peg', 'board', 'disk', 'line', 'rack', 'gauge', 'binder', 'comb', 'toc'];

/** Stile, deren Liste mit "48 weitere Tools" endet. */
const DJS_TILE_REST_LINE = ['tree', 'disk', 'line'];

/** Stile mit weniger Tools je Karte, als die Uebersicht vorgibt. */
const DJS_TILE_LIMITS = ['rack' => 3, 'toc' => 3];

/**
 * Stile mit Flaechen, die in beiden Farbschemata gleich bleiben - das dunkle Gehaeuse eines Chips, die
 * Fallblatttafel, das Papier eines Etiketts: [Karte des Bereichs, Karte eines Tools]. Alles darin
 * nimmt die Werte dieses Schemas.
 */
const DJS_TILE_SCHEMES = [
    'pins'   => ['wallstreet-dark', 'wallstreet-dark'],
    'board'  => ['wallstreet-dark', 'wallstreet-dark'],
    'disk'   => ['wallstreet-light', 'wallstreet-light'],
    'binder' => ['wallstreet-light', ''],
];

/**
 * Art der Eintraege in den Karten neben denen des Katalogs (DJS_TOOL_KIND_TOOL, DJS_TOOL_KIND_DATA): die
 * Verzeichnisse mit eigenem Inhaltstyp, z. B. "Fehler und Loesungen".
 */
const DJS_TILE_KIND_ENTRY = 'entry';

/** Anzeigetafel: so viele Fallblaetter hat eine Zeile hoechstens; laengere Namen brauchen mehrere Zeilen. */
const DJS_TILE_FLAPS = 22;

/** Aktenordner: Nach so vielen Zeichen endet ein Name auf dem Ruecken mit Auslassungspunkten. */
const DJS_TILE_CHARS = 30;

/** Serverschrank: Laempchen je Einschub. */
const DJS_TILE_LAMPS = 10;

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
    if (!isset(DJS_TILE_STYLES[$style]) || $style === array_key_first(DJS_TILE_STYLES)) {
        return '';
    }

    return ' tool-tiles tool-tiles--' . $style . (in_array($style, DJS_TILE_FORMS, true) ? ' is-form' : '');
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
        'peg'     => __('Pegboard (each area is a tool on a hook, with a label below)', 'djs-wallstreet-pro'),
        'board'   => __('Departure board (one line of split flaps per area)', 'djs-wallstreet-pro'),
        'disk'    => __('Floppy disk (the tools are written on the label)', 'djs-wallstreet-pro'),
        'line'    => __('Line map (each area is a line, each tool a station)', 'djs-wallstreet-pro'),
        'rack'    => __('Server rack (one unit per area, the more tools the more lights)', 'djs-wallstreet-pro'),
        'gauge'   => __('Gauge (the pointer shows the number of tools)', 'djs-wallstreet-pro'),
        'binder'  => __('Binders (a shelf of folders, the more tools the wider the spine)', 'djs-wallstreet-pro'),
        'comb'    => __('Honeycomb (the cells fill up with the number of tools)', 'djs-wallstreet-pro'),
        'toc'     => __('Table of contents (from A to Z, without boxes)', 'djs-wallstreet-pro'),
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
 * Ein Name so, wie er auf der Seite steht: WordPress speichert "&" in den Namen von Bereichen als
 * "&amp;" - fuer alles, was Zeichen zaehlt, trennt oder auswaehlt, sind das fuenf zu viel.
 */
function djs_tile_plain(string $name): string {
    return html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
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
        $chars = preg_split('//u', (string) preg_replace('/[^\p{L}\p{N}]+/u', '', djs_tile_plain((string) $name)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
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
    $path = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', djs_tile_plain($name)), '-');

    return $path === '' ? '' : (function_exists('mb_strtolower') ? mb_strtolower($path) : strtolower($path)) . '/';
}

/**
 * Wie voll ein Bereich gegen den groessten ist, 0 bis 1. Aus der Wurzel des Anteils - sonst saehen
 * alle kleinen gleich aus, sobald einer sehr gross ist.
 */
function djs_tile_level(int $count, int $max): float {
    return $max > 0 ? round(sqrt(min(1, max(0, $count) / $max)), 3) : 0.0;
}

/** Element: Anteil der Themefarbe an der Flaeche in Prozent, 14 bis 100 (djs_tile_level()). */
function djs_tile_share(int $count, int $max): int {
    return (int) round(14 + 86 * djs_tile_level($count, $max));
}

/**
 * Messgeraet: Ende der Skala zu einer Anzahl - die naechste runde Zahl (4, 8, 20, 40, 60, 80, 100,
 * 200 ...), deren Viertel auch eine ganze ist: Die Skala geht nach der Wurzel, in ihrer Mitte steht
 * deshalb ein Viertel des Endwerts.
 */
function djs_tile_scale(int $max): int {
    for ($unit = 1; ; $unit *= 10) {
        foreach ([1, 2, 4, 6, 8] as $step) {
            if ($step * $unit >= $max && $step * $unit % 4 === 0) {
                return $step * $unit;
            }
        }
    }
}

/**
 * Werte einer Bereichskarte als CSS-Variablen ("; --part: 0.43"), leer, wenn der Stil keine braucht:
 * --share (Element, Prozent), --part (Anteil 0 bis 1: Breite eines Ordners, Fuellung einer Wabe,
 * Ausschlag eines Zeigers), --side (Messgeraet: auf welcher Seite des Zeigers die Anzahl steht),
 * --lamps (Serverschrank: so viele leuchten, mindestens eines).
 */
function djs_tile_vars(string $style, int $count, int $max): string {
    if ($style === 'element') {
        return '; --share: ' . djs_tile_share($count, $max) . '%';
    }
    if ($style === 'binder' || $style === 'comb') {
        return '; --part: ' . djs_tile_level($count, $max);
    }
    if ($style === 'gauge') {
        $part = djs_tile_level($count, djs_tile_scale($max));

        return '; --part: ' . $part . '; --side: ' . ($part > 0.5 ? -1 : 1);
    }
    if ($style === 'rack') {
        return '; --lamps: ' . max(1, (int) round(DJS_TILE_LAMPS * djs_tile_level($count, $max)));
    }

    return '';
}

/**
 * Inhalt: die Schluessel der Namen von A bis Z, Ziffern zuerst. Umlaute und Akzente zaehlen wie der
 * Buchstabe darunter (remove_accents() von WordPress).
 */
function djs_tile_alphabet(array $names): array {
    $keys = array_map(static fn($name): string => strtolower(remove_accents(trim(djs_tile_plain((string) $name)))), $names);
    uasort($keys, 'strnatcmp');

    return array_keys($keys);
}

/**
 * Inhalt: zu jedem Namen sein Anfangsbuchstabe, wenn er ein neuer ist, sonst leer. $names stehen
 * schon von A bis Z (djs_tile_alphabet()). Rueckgabe: dieselben Schluessel.
 */
function djs_tile_initials(array $names): array {
    $last = '';

    return array_map(static function ($name) use (&$last): string {
        $initial = djs_accent_initial(remove_accents(djs_tile_plain((string) $name)));
        $new     = $initial !== $last ? $initial : '';
        $last    = $initial;

        return $new;
    }, $names);
}

/** Zeichen eines Texts - auch ohne mbstring. */
function djs_tile_length(string $text): int {
    return (int) preg_match_all('/./us', $text);
}

/** Zeichen des laengsten Namens, hoechstens $limit und mindestens eines. */
function djs_tile_longest(array $names, int $limit): int {
    return max(1, min($limit, max([0, ...array_map(static fn($name): int => djs_tile_length(trim(djs_tile_plain((string) $name))), array_values($names))])));
}

/**
 * Anzeigetafel: ein Text auf Fallblaettern, je Zeichen eines, in Zeilen zu hoechstens $columns
 * Zeichen - umbrochen wird an Leerzeichen, ein laengeres Wort wird geteilt. Der Text selbst steht
 * lesbar dahinter: fuer Vorleser, fuer den Druck und solange das Stylesheet fehlt.
 */
function djs_tile_flaps_markup(string $text, int $columns): string {
    $text  = djs_tile_plain($text);
    $lines = [];
    $line  = '';
    foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
        if ($line !== '' && djs_tile_length($line . ' ' . $word) > $columns) {
            $lines[] = $line;
            $line    = '';
        }
        $line = $line === '' ? $word : $line . ' ' . $word;
        while (djs_tile_length($line) > $columns) {
            preg_match('/^.{' . $columns . '}/us', $line, $head);
            $lines[] = $head[0];
            $line    = substr($line, strlen($head[0]));
        }
    }
    $lines[] = $line;
    $upper   = static fn(string $part): string => function_exists('mb_strtoupper') ? mb_strtoupper(str_replace('ß', 'ẞ', $part)) : strtoupper($part);
    $flaps   = static fn(string $part): string => '<span><i>' . implode('</i><i>', array_map('esc_html', preg_split('//u', $upper($part), -1, PREG_SPLIT_NO_EMPTY) ?: [''])) . '</i></span>';

    return '<span class="tool-flaps" aria-hidden="true">' . implode('', array_map($flaps, $lines)) . '</span><span class="tool-flaps__text">' . esc_html($text) . '</span>';
}

/** Was eine Karte zaehlt, nach der Art ihrer Eintraege: "Tools", "Tabellen" oder "Eintraege". */
function djs_tile_kind_label(string $kind): string {
    if ($kind === DJS_TILE_KIND_ENTRY) {
        return __('Entries', 'djs-wallstreet-pro');
    }

    return $kind === DJS_TOOL_KIND_DATA ? __('Tables', 'djs-wallstreet-pro') : __('Tools', 'djs-wallstreet-pro');
}

/** Die Zeile "48 weitere Tools" am Ende einer Liste (DJS_TILE_REST_LINE). */
function djs_tile_rest_label(string $kind, int $rest): string {
    if ($kind === DJS_TILE_KIND_ENTRY) {
        /* translators: %s: number of further entries of an area */
        $more = _n('%s more entry', '%s more entries', $rest, 'djs-wallstreet-pro');
    } elseif ($kind === DJS_TOOL_KIND_DATA) {
        /* translators: %s: number of further tables of an area */
        $more = _n('%s more table', '%s more tables', $rest, 'djs-wallstreet-pro');
    } else {
        /* translators: %s: number of further tools of an area */
        $more = _n('%s more tool', '%s more tools', $rest, 'djs-wallstreet-pro');
    }

    return sprintf($more, number_format_i18n($rest));
}

/**
 * Anzeigetafel: die Kopfzeile ueber den Bereichen. Nur zu sehen - jede Zeile nennt ihre Werte selbst.
 * Leer in allen anderen Stilen.
 */
function djs_tile_grid_head(string $style, string $kind): string {
    if ($style !== 'board') {
        return '';
    }
    $names = [djs_tile_kind_label($kind), __('Area', 'djs-wallstreet-pro'), __('Sub-areas', 'djs-wallstreet-pro')];

    return '<p class="tool-board__head" aria-hidden="true"><span>' . implode('</span><span>', array_map('esc_html', $names)) . '</span></p>';
}

/**
 * Werte des ganzen Rasters als style-Attribut, mit Leerzeichen davor (leer, wenn der Stil keine
 * braucht). Anzeigetafel: Fallblaetter fuer Name und Anzahl, daraus rechnet tiles.css ihre Breite -
 * fuer die Anzahl mindestens eines je drei Zeichen der Ueberschrift, damit sie darueber passt.
 * Aktenordner: Zeichen des laengsten Namens, danach richtet sich die Hoehe eines Fachs.
 */
function djs_tile_grid_style(string $style, array $names, int $max, string $kind): string {
    if ($style === 'board') {
        $digits = max(strlen((string) max(0, $max)), (int) ceil(djs_tile_length(djs_tile_kind_label($kind)) / 3));

        return ' style="--flaps: ' . djs_tile_longest($names, DJS_TILE_FLAPS) . '; --digits: ' . $digits . '"';
    }

    return $style === 'binder' ? ' style="--chars: ' . djs_tile_longest($names, DJS_TILE_CHARS) . '"' : '';
}

/**
 * Titel einer Bereichskarte, maskiert: im Verzeichnis als Pfad, auf der Anzeigetafel auf
 * Fallblaettern ($columns je Zeile), sonst der Name.
 */
function djs_tile_title_markup(string $style, string $name, int $columns = DJS_TILE_FLAPS): string {
    if ($style === 'board') {
        return djs_tile_flaps_markup($name, $columns);
    }
    $path = $style === 'tree' ? djs_tile_path($name) : '';

    return $path === '' ? esc_html($name) : '<span aria-hidden="true">' . esc_html($path) . '</span><span class="screen-reader-text">' . esc_html($name) . '</span>';
}

/** Anzahl einer Bereichskarte: auf der Anzeigetafel auf Fallblaettern, sonst die Zahl mit ihrer Einheit. */
function djs_tile_count_markup(string $style, int $count, string $kind): string {
    return $style === 'board' ? djs_tile_flaps_markup((string) $count, DJS_TILE_FLAPS) : $count . djs_tile_unit_markup($style, $count, $kind);
}

/**
 * Figur eines Kachelstils im Kopf der Bereichskarte, fuer Vorleser verborgen: der Umriss hinter dem
 * Werkzeug (Lochwand), der Schieber (Diskette), die Laempchen (Serverschrank), Skala und Zeiger
 * (Messgeraet). $icon ist das fertige Markup des Icons, $max die Anzahl des groessten Bereichs.
 * Leer, wenn der Stil keine hat.
 */
function djs_tile_figure_markup(string $style, string $icon, int $max): string {
    $inner = null;
    if ($style === 'peg') {
        $inner = $icon;
    } elseif ($style === 'disk' || $style === 'rack') {
        $inner = '';
    } elseif ($style === 'gauge') {
        // Bogen von -52 bis 52 Grad um (60, 78), als 100 Einheiten lang gezaehlt: Skala, Teilstriche und
        // Ausschlag sind derselbe Bogen mit anderer Strichelung (tiles.css)
        $arc   = '<path class="%s" pathLength="100" d="M18.2 45.4A53 53 0 0 1 101.8 45.4"/>';
        $end   = djs_tile_scale($max);
        $inner = '<svg viewBox="0 0 120 84" focusable="false">' . sprintf($arc, 'gauge-scale') . sprintf($arc, 'gauge-value') . sprintf($arc, 'gauge-ticks')
            . '<text x="14" y="59">0</text><text x="60" y="16">' . esc_html(number_format_i18n($end / 4)) . '</text><text x="104" y="59">' . esc_html(number_format_i18n($end)) . '</text>'
            . '<path class="gauge-needle" d="M58.6 78 60 25 61.4 78z"/><circle class="gauge-hub" cx="60" cy="78" r="6"/></svg>';
    }

    return $inner === null ? '' : '<span class="tool-area-card__figure" aria-hidden="true">' . $inner . '</span>';
}

/** Zusatz zur Anzahl ("52 Tools") in Kachelstilen, die sie ausschreiben; sonst leer. $kind wie im Katalog. */
function djs_tile_unit_markup(string $style, int $count, string $kind): string {
    if (!in_array($style, ['stage', 'pins', 'wide', 'mosaic'], true)) {
        return '';
    }
    $unit = djs_tile_kind_label($kind);
    if ($count === 1) {
        $unit = [DJS_TILE_KIND_ENTRY => __('Entry', 'djs-wallstreet-pro'), DJS_TOOL_KIND_DATA => __('Table', 'djs-wallstreet-pro')][$kind] ?? __('Tool', 'djs-wallstreet-pro');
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
    if (in_array($style, ['stage', 'key', 'wide', 'gauge', 'comb'], true)) {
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
 * Attribut einer Karte, deren Flaeche in beiden Farbschemata gleich bleibt (DJS_TILE_SCHEMES). $tool:
 * die Karte eines Tools statt der eines Bereichs. Mit Leerzeichen davor, sonst leer.
 */
function djs_tile_scheme(string $style, bool $tool = false): string {
    $scheme = DJS_TILE_SCHEMES[$style][$tool ? 1 : 0] ?? '';

    return $scheme === '' ? '' : ' data-theme="' . $scheme . '"';
}
