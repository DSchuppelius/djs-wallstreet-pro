<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single-blog-options.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

function wallstreet_single_blog_customizer( $wp_customize ) {

    // Die Labels werden hier direkt uebersetzt. Vorher stand weiter unten
    // esc_html__( $label, ... ) mit einer Variablen als Text-Argument - der
    // String-Extraktor findet solche Stellen nicht, die Labels landeten also nie
    // in der .pot-Datei und blieben in jeder Sprache englisch.
    // Bezeichnung, kleinster und groesster Wert, Position; die Vorgaben stehen in djs_theme_mod_defaults()
    $controls = [
        'wallstreet_logo_length'         => [ esc_html__( 'Logo Width', 'djs-wallstreet-pro' ),          0, 500,  50 ],
        'wallstreet_logo_position'       => [ esc_html__( 'Logo Position', 'djs-wallstreet-pro' ),       -100, 100, 51 ],
        'wallstreet_fixed_logo_length'   => [ esc_html__( 'Fixed Logo Width', 'djs-wallstreet-pro' ),    0, 500,  60 ],
        'wallstreet_fixed_logo_position' => [ esc_html__( 'Fixed Logo Position', 'djs-wallstreet-pro' ), -100, 100, 61 ],
        // Gilt nur mit dem Schalter darunter (wallstreet_fixed_header_own_height)
        'wallstreet_fixed_header_height' => [ esc_html__( 'Fixed Header Height', 'djs-wallstreet-pro' ), 30, 200, 63 ],
    ];

    /*
     * Verkleinerter Header (nach dem Scrollen): Von Haus aus gibt das Logo seine Hoehe vor. Mit
     * diesem Schalter hat er die feste Hoehe aus "Fixed Header Height" - das Logo bestimmt sie
     * nicht mehr, darf ueberstehen und laesst sich mit "Fixed Logo Position" frei verschieben.
     */
    $wp_customize->add_setting(
        'wallstreet_fixed_header_own_height',
        [
            'default'           => djs_theme_mod_defaults()['wallstreet_fixed_header_own_height'],
            'sanitize_callback' => static fn( $v ) => (bool) $v,
        ]
    );
    $wp_customize->add_control(
        'wallstreet_fixed_header_own_height',
        [
            'type'        => 'checkbox',
            'label'       => esc_html__( 'Fixed header: own height instead of the logo height', 'djs-wallstreet-pro' ),
            'description' => esc_html__( 'The reduced header gets the height set below. The logo no longer determines it, may protrude and can be moved with "Fixed Logo Position".', 'djs-wallstreet-pro' ),
            'section'     => 'title_tagline',
            'priority'    => 62,
        ]
    );

    foreach ( $controls as $id => $c ) {
        [ $label, $min, $max, $priority ] = $c;

        $wp_customize->add_setting(
            $id,
            [
                'default'   => djs_theme_mod_defaults()[ $id ],
                'transport' => 'postMessage',
                'sanitize_callback' => function ( $v ) use ( $min, $max ) {
                    $v = intval( $v );
                    if ( $v < $min ) { $v = $min; }
                    if ( $v > $max ) { $v = $max; }
                    return $v;
                },
            ]
        );

        $wp_customize->add_control(
            new Wallsteet_Slider_Custom_Control(
                $wp_customize,
                $id,
                [
                    'label'       => $label,
                    'section'     => 'title_tagline',
                    'priority'    => $priority,
                    'input_attrs' => [
                        'min'  => $min,
                        'max'  => $max,
                        'step' => 1,
                    ],
                ]
            )
        );
    }
}
add_action( 'customize_register', 'wallstreet_single_blog_customizer' );
?>