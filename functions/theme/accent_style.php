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
 * Binaerzaehler, Signatur): djs_accent_card_markup(), djs_accent_heading_markup().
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
    $hash = md5(function_exists('mb_strtolower') ? mb_strtolower(trim($name)) : strtolower(trim($name)));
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
 * Markup eines Stils fuer die Karte eines Bereichs (template-parts/tool/area-card.php). $slot:
 * "icon" (ersetzt das Icon), "head" (unter dem Kopf), "foot" (am Ende der Karte). $data: name,
 * count, index (ab 1), total, label (Name der Anzahl, "Tools" oder "Tabellen"). Die Werte stehen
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
 * Binaerzaehler = laufende Nummer der Ueberschrift auf der Seite, Signatur = Zeichen des Titels.
 */
function djs_accent_heading_markup(string $style, string $title, int $number): string {
    if ($style === 'binary') {
        return djs_accent_bits_markup($number);
    }
    if ($style === 'signature') {
        return djs_accent_glyph_svg(function_exists('wp_strip_all_tags') ? wp_strip_all_tags($title) : strip_tags($title));
    }

    return '';
}
