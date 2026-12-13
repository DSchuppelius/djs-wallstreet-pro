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
 * Einige Stile zeigen Werte des Bereichs und brauchen dafuer eigenes Markup (Schriftfeld,
 * Binaerzaehler, Signatur, Koordinatenrahmen, Sternbild, Monogramm) oder eine Klasse an der Karte
 * (Schichten): djs_accent_card_markup(), djs_accent_card_class(), djs_accent_heading_markup().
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
    'titleblock' => 'frame',
    'binary'     => 'frame',
    'signature'  => 'frame',
    'nameplate'  => 'frame',
    'contour'    => 'frame',
    'zones'         => 'frame',
    'constellation' => 'frame',
    'monogram'      => 'frame',
    'layers'        => 'frame',
    'halftone'      => 'frame',
    'hatch'         => 'frame',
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
        'titleblock' => __('Title block (each card is a drawing sheet with a title block)', 'djs-wallstreet-pro'),
        'binary'     => __('Binary counter (the number of tools lit up as a binary number)', 'djs-wallstreet-pro'),
        'signature'  => __('Signature (each area gets its own sign, computed from its name)', 'djs-wallstreet-pro'),
        'nameplate'  => __('Nameplate (riveted plate with an embossed title)', 'djs-wallstreet-pro'),
        'contour'    => __('Contour lines (lines as on a topographic map)', 'djs-wallstreet-pro'),
        'zones'         => __('Zone frame (letters and numbers along the edge, as on a drawing sheet)', 'djs-wallstreet-pro'),
        'constellation' => __('Constellation (each area gets its own constellation, computed from its name)', 'djs-wallstreet-pro'),
        'monogram'      => __('Monogram (the initial as a large outline in the background)', 'djs-wallstreet-pro'),
        'layers'        => __('Layers (a stack of sheets behind the card, thicker with more tools)', 'djs-wallstreet-pro'),
        'halftone'      => __('Halftone (a dot screen fades out of the corner, as in newspaper print)', 'djs-wallstreet-pro'),
        'hatch'         => __('Hatching (a hatched corner like a section in a technical drawing)', 'djs-wallstreet-pro'),
    ];

    return array_intersect_key(array_merge(DJS_ACCENT_STYLES, $labels), DJS_ACCENT_STYLES);
}

/* -------------------------------------------------------------------------
 *  Stile mit eigenem Markup: Werte des Bereichs als Zeichen
 * ---------------------------------------------------------------------- */

/**
 * Eine Zahl als Binaerziffern, mindestens $min Stellen ("01000101" fuer 69). Negative Zahlen gelten als 0.
 */
function djs_accent_bits(int $number, int $min = 8): string {
    return str_pad(decbin(max(0, $number)), $min, '0', STR_PAD_LEFT);
}

/**
 * Zeichen aus einem Namen: fuenf Zeilen mit fuenf Feldern (true = gesetzt), spiegelbildlich zur
 * Mitte. Derselbe Name gibt immer dasselbe Zeichen; Gross- und Kleinschreibung zaehlt nicht.
 * Sind weniger als fuenf Felder gesetzt, wird das Zeichen umgekehrt - es bleibt erkennbar.
 */
function djs_accent_glyph(string $name): array {
    $hash = md5(djs_accent_name_key($name));
    $rows = [];
    $set  = 0;
    for ($row = 0; $row < 5; $row++) {
        $half = [];
        for ($col = 0; $col < 3; $col++) {
            $half[] = (bool) (hexdec($hash[$row * 3 + $col]) & 1);
        }
        $rows[] = [$half[0], $half[1], $half[2], $half[1], $half[0]];
        $set += count(array_filter($rows[$row]));
    }
    if ($set < 5) {
        $rows = array_map(static fn(array $cells): array => array_map(static fn(bool $on): bool => !$on, $cells), $rows);
    }

    return $rows;
}

/** Das Zeichen eines Namens als SVG (5 x 5 Felder zu 5 Einheiten, 1 Einheit Abstand), ohne Namen fuer Vorleser. */
function djs_accent_glyph_svg(string $name): string {
    $paths = ['on' => '', 'off' => ''];
    foreach (djs_accent_glyph($name) as $y => $cells) {
        foreach ($cells as $x => $on) {
            $paths[$on ? 'on' : 'off'] .= 'M' . ($x * 6) . ' ' . ($y * 6) . 'h5v5h-5z';
        }
    }

    return '<svg class="icon-glyph" viewBox="0 0 29 29" aria-hidden="true" focusable="false">'
        . '<path class="icon-glyph__off" d="' . $paths['off'] . '"/><path class="icon-glyph__on" d="' . $paths['on'] . '"/></svg>';
}

/** Binaerziffern als Leuchtpunkte (<i>, gesetzte mit .is-on). */
function djs_accent_bits_markup(int $number): string {
    $out = '';
    foreach (str_split(djs_accent_bits($number)) as $bit) {
        $out .= $bit === '1' ? '<i class="is-on"></i>' : '<i></i>';
    }

    return $out;
}

/**
 * Akzentstil "Schichten": ueber diesem Anteil an der Anzahl des groessten Bereichs liegt ein
 * weiteres Blatt hinter der Karte (eines liegt immer dort). Anteile statt fester Zahlen, damit der
 * Stapel auf einer Site mit wenigen Tools genauso unterscheidet wie auf einer mit vielen.
 */
const DJS_ACCENT_LAYER_STEPS = [1 / 3, 2 / 3];

/** Akzentstil "Koordinatenrahmen": Felder am oberen und am linken Rand der Karte, unter der Abschnittsueberschrift. */
const DJS_ACCENT_ZONES = ['x' => ['A', 'B', 'C', 'D'], 'y' => ['1', '2', '3'], 'heading' => ['A', 'B', 'C', 'D', 'E']];

/**
 * Zahl der Blaetter hinter einer Karte mit $count Tools, wenn der groesste Bereich $max hat
 * (1 bis 3, DJS_ACCENT_LAYER_STEPS). Ohne $max bleibt es bei einem Blatt.
 */
function djs_accent_layers(int $count, int $max): int {
    $layers = 1;
    foreach (DJS_ACCENT_LAYER_STEPS as $step) {
        $layers += $max > 0 && $count > $max * $step ? 1 : 0;
    }

    return $layers;
}

/** Name ohne Rand und in Kleinbuchstaben - derselbe Name gibt dasselbe Zeichen, wie er auch geschrieben ist. */
function djs_accent_name_key(string $name): string {
    return function_exists('mb_strtolower') ? mb_strtolower(trim($name)) : strtolower(trim($name));
}

/**
 * Sternbild aus einem Namen: $count Sterne (2 bis 7) auf einer Flaeche von $width x $height, von
 * links nach rechts - je Spalte einer, damit sie sich nicht ballen. "points" sind die Orte [x, y],
 * "bright" ist die Nummer des hellen Sterns. Derselbe Name gibt immer dasselbe Sternbild.
 */
function djs_accent_stars(string $name, int $width, int $height, int $count = 6): array {
    $count  = max(2, min(7, $count));
    $bytes  = array_values((array) unpack('C*', md5(djs_accent_name_key($name), true)));
    $column = ($width - 8) / $count;
    $points = [];
    for ($i = 0; $i < $count; $i++) {
        $points[] = [
            (int) round(4 + $i * $column + $bytes[$i * 2] % max(1, (int) $column)),
            4 + $bytes[$i * 2 + 1] % max(1, $height - 8),
        ];
    }

    return ['points' => $points, 'bright' => $bytes[15] % $count];
}

/** Das Sternbild eines Namens als SVG: Linie durch die Sterne, einer davon groesser. Ohne Namen fuer Vorleser. */
function djs_accent_stars_svg(string $name, int $width = 150, int $height = 56, int $count = 6): string {
    $stars = djs_accent_stars($name, $width, $height, $count);
    $line  = [];
    $dots  = '';
    foreach ($stars['points'] as $i => [$x, $y]) {
        $line[] = $x . ',' . $y;
        $dots  .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . ($i === $stars['bright'] ? '3.2' : '1.8') . '"/>';
    }

    return '<svg class="star-sign" viewBox="0 0 ' . $width . ' ' . $height . '" width="' . $width . '" height="' . $height
        . '" aria-hidden="true" focusable="false"><polyline points="' . implode(' ', $line) . '"/>' . $dots . '</svg>';
}

/** Anfangsbuchstabe (oder -ziffer) eines Namens, gross; leer, wenn der Name mit keinem beginnt. */
function djs_accent_initial(string $name): string {
    if (!preg_match('/^[^\p{L}\p{N}]*([\p{L}\p{N}])/u', $name, $hit)) {
        return '';
    }

    return function_exists('mb_strtoupper') ? mb_strtoupper($hit[1]) : strtoupper($hit[1]);
}

/**
 * Der Anfangsbuchstabe als Monogramm (leer, wenn es keinen gibt). Ein <b>, kein <span>: der
 * <span> in der Trennlinie der Abschnittsueberschrift ist die Raute des klassischen Stils.
 */
function djs_accent_monogram_markup(string $name): string {
    $initial = djs_accent_initial($name);

    return $initial === '' ? '' : '<b class="card-monogram" aria-hidden="true">' . esc_html($initial) . '</b>';
}

/** Felder des Koordinatenrahmens: je Name ein <i>. */
function djs_accent_zones_markup(array $names): string {
    return '<i>' . implode('</i><i>', array_map('esc_html', $names)) . '</i>';
}

/**
 * Klasse eines Stils an der Karte eines Bereichs, mit Leerzeichen davor (leer, wenn der Stil
 * keine braucht). Schichten: card-layers-2 und -3 fuer Bereiche mit vielen Tools.
 */
function djs_accent_card_class(string $style, array $data): string {
    if ($style === 'layers') {
        $layers = djs_accent_layers((int) ($data['count'] ?? 0), (int) ($data['max'] ?? 0));

        return $layers > 1 ? ' card-layers-' . $layers : '';
    }

    return '';
}

/**
 * Markup eines Stils fuer die Karte eines Bereichs (template-parts/tool/area-card.php). $slot:
 * "icon" (ersetzt das Icon), "head" (unter dem Kopf), "foot" (am Ende der Karte). $data: name,
 * count, index (ab 1), total, max (Anzahl des groessten Bereichs), label (Name der Anzahl, "Tools" oder "Tabellen"). Die Werte stehen
 * schon in der Karte - das Markup ist fuer Vorleser verborgen. Leer, wenn der Stil dort nichts zeigt.
 */
function djs_accent_card_markup(string $style, string $slot, array $data): string {
    $name  = (string) ($data['name'] ?? '');
    $count = (int) ($data['count'] ?? 0);

    if ($style === 'signature' && $slot === 'icon') {
        return djs_accent_glyph_svg($name);
    }
    if ($style === 'binary' && $slot === 'head') {
        return '<div class="card-bits" aria-hidden="true">' . djs_accent_bits_markup($count)
            . '<span>0x' . strtoupper(dechex(max(0, $count))) . '</span></div>';
    }
    if ($style === 'constellation' && $slot === 'head') {
        return djs_accent_stars_svg($name);
    }
    if ($style === 'monogram' && $slot === 'foot') {
        return djs_accent_monogram_markup($name);
    }
    if ($style === 'zones' && $slot === 'foot') {
        return '<div class="card-zones" aria-hidden="true"><span class="card-zones__x">' . djs_accent_zones_markup(DJS_ACCENT_ZONES['x'])
            . '</span><span class="card-zones__y">' . djs_accent_zones_markup(DJS_ACCENT_ZONES['y']) . '</span></div>';
    }
    if ($style === 'titleblock' && $slot === 'foot') {
        $index = (int) ($data['index'] ?? 0);
        $total = (int) ($data['total'] ?? 0);
        $sheet = $index > 0 ? sprintf('%02d', $index) . ($total > 0 ? ' / ' . sprintf('%02d', $total) : '') : '';
        $out   = '<div class="card-plate" aria-hidden="true">'
            . '<span><small>' . esc_html__('Area', 'djs-wallstreet-pro') . '</small><b>' . esc_html($name) . '</b></span>'
            . '<span><small>' . esc_html((string) ($data['label'] ?? '')) . '</small><b>' . $count . '</b></span>';
        if ($sheet !== '') {
            $out .= '<span><small>' . esc_html__('Sheet', 'djs-wallstreet-pro') . '</small><b>' . $sheet . '</b></span>';
        }

        return $out . '</div>';
    }

    return '';
}

/**
 * Markup eines Stils fuer die Trennlinie der Abschnittsueberschrift (djs_section_heading):
 * Binaerzaehler = laufende Nummer der Ueberschrift auf der Seite, Signatur und Sternbild = Zeichen
 * des Titels, Monogramm = sein Anfangsbuchstabe, Koordinatenrahmen = eine Reihe Felder.
 */
function djs_accent_heading_markup(string $style, string $title, int $number): string {
    if ($style === 'binary') {
        return djs_accent_bits_markup($number);
    }
    if ($style === 'zones') {
        return djs_accent_zones_markup(DJS_ACCENT_ZONES['heading']);
    }
    $plain = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($title) : strip_tags($title);
    if ($style === 'signature') {
        return djs_accent_glyph_svg($plain);
    }
    if ($style === 'constellation') {
        return djs_accent_stars_svg($plain, 180, 34, 7);
    }
    if ($style === 'monogram') {
        return djs_accent_monogram_markup($plain);
    }

    return '';
}
