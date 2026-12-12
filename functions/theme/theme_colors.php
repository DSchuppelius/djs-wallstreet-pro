<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : theme_colors.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

/* -------------------------------------------------------------------------
 *  Primäre Farb‑Getter
 * ---------------------------------------------------------------------- */
/**
 * Hex-Farbe, gespeichert als "#rgb" oder "#rrggbb", mit oder ohne fuehrendes "#", immer als
 * "#rrggbb" - die Farbhelfer des Core-Plugins lesen nur sechs Stellen. Liefert "" fuer leere
 * oder ungueltige Werte (maybe_hex_prefix() machte daraus Schwarz).
 */
function djs_theme_hex_color( ?string $color ): string {
    $color = (string) sanitize_hex_color( '#' . ltrim( trim( (string) $color ), '#' ) );
    if ( strlen( $color ) === 4 ) {
        $color = '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3];
    }
    return $color;
}

/**
 * sanitize_callback fuer Farbeinstellungen im Customizer: "Leeren" im Farbwaehler setzt die
 * Voreinstellung zurueck, alles andere als eine Hex-Farbe weist der Customizer mit
 * Fehlermeldung ab (null), statt es zu speichern.
 */
function djs_theme_sanitize_hex_color( $value, $setting ): ?string {
    if ( trim( (string) $value ) === '' ) {
        return $setting->default;
    }
    return djs_theme_hex_color( (string) $value ) ?: null;
}

/**
 * Relative Leuchtdichte nach WCAG 2 fuer "#rrggbb" (0 = Schwarz, 1 = Weiss).
 */
function djs_theme_luminance( string $hex ): float {
    $lin = static function ( int $c ): float {
        $c /= 255;
        return $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
    };
    [ $r, $g, $b ] = sscanf( $hex, '#%02x%02x%02x' );
    return 0.2126 * $lin( $r ) + 0.7152 * $lin( $g ) + 0.0722 * $lin( $b );
}

/** Kontrastverhaeltnis nach WCAG 2 zwischen zwei "#rrggbb" (1 bis 21). */
function djs_theme_contrast( string $a, string $b ): float {
    $la = djs_theme_luminance( $a );
    $lb = djs_theme_luminance( $b );
    return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/** "#rrggbb" um $t (0 bis 1) zu $to hin gemischt, kanalweise wie color-mix() in sRGB. */
function djs_theme_mix( string $hex, string $to, float $t ): string {
    $a = sscanf( $hex, '#%02x%02x%02x' );
    $b = sscanf( $to, '#%02x%02x%02x' );
    $out = '#';
    for ( $i = 0; $i < 3; $i++ ) {
        $out .= sprintf( '%02x', (int) round( $a[ $i ] + ( $b[ $i ] - $a[ $i ] ) * $t ) );
    }
    return $out;
}

/** Aufhellung der Glanzkante (glass.css: obere Haelfte der Buttons rgb(255 255 255 / 0.15)). */
const DJS_THEME_SHINE = 0.15;

/**
 * Dunkelste helle Flaeche, auf der im hellen Schema Text in Themefarbe steht: die Kachel
 * (--glass-tile, rgb(250 250 250 / 0.9)) ueber einem schwarzen Hintergrundbild.
 * Hellste dunkle Flaeche im dunklen Schema: die Inhaltsflaeche (--glass-panel, rgb(80 82 90))
 * deckend - ueber einem dunklen Bild wird sie nur dunkler. tests/theme-colors.test.php rechnet
 * beide aus tokens.css nach.
 */
const DJS_THEME_LIGHT_GROUND = '#e1e1e1';
const DJS_THEME_DARK_GROUND  = '#50525a';

/**
 * $hex im selben Farbton so weit zu Schwarz hin gemischt (wenn $against hell ist, sonst zu Weiss
 * hin), bis es gegen $against mindestens $ratio erreicht. $shine: Aufhellung, die auf einer Flaeche
 * noch hinter heller Schrift $against liegt (Glanz-Buttons: DJS_THEME_SHINE) - dann zaehlt dieser
 * hellste Teil. Nur die Helligkeit aendert sich; reicht der Kontrast schon, bleibt die Farbe.
 */
function djs_theme_readable_color( string $hex, string $against, float $ratio = 4.5, float $shine = 0.0 ): string {
    $light_text = djs_theme_luminance( $against ) > 0.5;
    $target     = $light_text ? '#000000' : '#ffffff';
    $worst      = static fn( string $c ): float => djs_theme_contrast(
        $against,
        $light_text && $shine > 0 ? djs_theme_mix( $c, '#ffffff', $shine ) : $c
    );

    if ( $worst( $hex ) >= $ratio ) {
        return $hex;
    }
    // Kleinster Anteil, der reicht (halbieren), dann auf ganze Farbwerte gerundet nachpruefen
    $lo = 0.0;
    $hi = 1.0;
    for ( $i = 0; $i < 20; $i++ ) {
        $mid = ( $lo + $hi ) / 2;
        if ( $worst( djs_theme_mix( $hex, $target, $mid ) ) >= $ratio ) {
            $hi = $mid;
        } else {
            $lo = $mid;
        }
    }
    $t       = $hi;
    $surface = djs_theme_mix( $hex, $target, $t );
    while ( $worst( $surface ) < $ratio && $t < 1 ) {
        $t       = min( 1, $t + 0.005 );
        $surface = djs_theme_mix( $hex, $target, $t );
    }
    return $surface;
}

/**
 * Themefarbe als Flaeche unter Schrift in $text (--primary-surface, --primary-surface-shine): 4,5:1
 * fuer die Schrift, mit $shine auch unter der Glanzkante.
 */
function djs_theme_surface_color( string $hex, string $text = '#ffffff', float $ratio = 4.5, float $shine = 0.0 ): string {
    return djs_theme_readable_color( $hex, $text, $ratio, $shine );
}

/**
 * Themefarbe als Text auf $ground (--primary-text-on-light, --primary-text-on-dark): 4,5:1 auf der
 * unguenstigsten Flaeche des Schemas, DJS_THEME_LIGHT_GROUND bzw. DJS_THEME_DARK_GROUND.
 */
function djs_theme_text_color( string $hex, string $ground ): string {
    return djs_theme_readable_color( $hex, $ground );
}

function get_theme_link_color(): string {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $stylesheet = $current_setup->get( 'stylesheet' );
    $color = in_array( $stylesheet, [ 'default.css', 'light.css' ], true )
        ? $current_setup->get( 'link_color' )
        : $stylesheet;

    // Leer oder kaputt gespeichert: Voreinstellung des Themes statt Schwarz
    return djs_theme_hex_color( $color )
        ?: djs_theme_hex_color( $current_setup->get_default( 'link_color' ) );
}

/**
 * Farbpalette des Block-Editors (theme.json): "Theme: Primary" folgt der Skin-Farbe aus dem
 * Customizer, damit damit eingefaerbte Bloecke dieselbe Farbe wie die Links tragen.
 */
add_filter("wp_theme_json_data_theme", static function ($theme_json) {
    $color = get_theme_link_color();
    if (!preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $color)) {
        return $theme_json;
    }
    // get_data() liefert die Voreinstellungen nach Herkunft gruppiert (["theme" => [...]])
    $data    = $theme_json->get_data();
    $palette = $data["settings"]["color"]["palette"] ?? null;
    if (is_array($palette) && isset($palette["theme"])) {
        $palette = $palette["theme"];
    }
    if (!is_array($palette)) {
        return $theme_json;
    }
    foreach ($palette as &$entry) {
        if (($entry["slug"] ?? "") === "theme-primary") {
            $entry["color"] = $color;
        }
    }
    unset($entry);
    return $theme_json->update_with(["version" => 3, "settings" => ["color" => ["palette" => $palette]]]);
});

function get_theme_bg_color(): string {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $backgroundHex = get_background_color();
    $defaultHex    = get_theme_support( 'custom-background', 'default-color' );

    if ( empty( $backgroundHex ) || ! $defaultHex || $backgroundHex === $defaultHex ) {
        return match ( get_custom_stylesheet( $current_setup ) ) {
            'default.css' => '#2a2c33',
            'light.css'   => '#ffffff',
            default       => '#000000',
        };
    }
    return '#' . ltrim( $backgroundHex, '#' );
}

// the_theme_link_color() und the_theme_bg_color() entfernt: beide wurden weder im Theme
// noch in einem der drei DJS-Plugins aufgerufen. Die get_-Varianten bleiben - sie sind
// in custom_style.php in Gebrauch.

/* -------------------------------------------------------------------------
 *  Stylesheet‑Ermittlung je nach Option
 * ---------------------------------------------------------------------- */
function get_custom_stylesheet( ?DJS_Wallstreet_Pro_Theme_Setup $current_setup = null ): string {
    $current_setup ??= DJS_Wallstreet_Pro_Theme_Setup::instance();
    $sheet = $current_setup->get( 'stylesheet' );

    return match ( true ) {
        $sheet === 'light.css'        => 'light.css',
        $sheet === 'default.css'      => 'default.css',
        str_starts_with( $sheet, '#' )=> 'default.css',
        default                       => 'light.css',
    };
}
