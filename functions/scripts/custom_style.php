<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : custom_style.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

/**
 * Customizer-Wert fuer die Schriftstaerke -> CSS font-weight.
 * Aeltere Installationen speichern Namen der frueheren Pseudo-Familien (SiteFontLight ...).
 */
function djs_font_weight($value): string {
    $legacy = ['SiteFontThin' => 200, 'SiteFontLight' => 300, 'SiteFontRegular' => 400, 'SiteFont' => 400, 'SiteFontMedium' => 500, 'SiteFontSemi' => 600, 'SiteFontBold' => 700, 'SiteFontBlack' => 900];
    if (isset($legacy[$value])) {
        return (string) $legacy[$value];
    }
    $weight = absint($value);
    return ($weight >= 100 && $weight <= 900) ? (string) $weight : '400';
}

/**
 * Vorgaben der Theme-Mods fuer Logo und verkleinerten Header - einmal hier fuer die Ausgabe unten,
 * den Kopfbereich und den Customizer (customizer/single-blog-options.php).
 */
function djs_theme_mod_defaults(): array {
    return [
        'wallstreet_logo_length'             => 156,
        'wallstreet_logo_position'           => 0,
        'wallstreet_fixed_logo_length'       => 94,
        'wallstreet_fixed_logo_position'     => 0,
        'wallstreet_fixed_header_height'     => 60,
        'wallstreet_fixed_header_own_height' => false,
    ];
}

function djs_theme_mod(string $name) {
    return get_theme_mod($name, djs_theme_mod_defaults()[$name] ?? false);
}

if ( ! function_exists( 'djs_wallstreet_root_css' ) ) {
	/**
	 * Baut den :root‑Block + optionalen #page_fader‑Selektor
	 */
	function djs_wallstreet_root_css(): string {

		$current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();

		/* --------------------------------------------------
		 * 1. Variablen sammeln
		 * ------------------------------------------------*/
        $link     = esc_attr(get_theme_link_color());
        $contrast = is_dark_color($link, 0.9) ? '#ffffff' : '#000000';
		$vars = [
			/* Farben */
            '--theme-background-color'          => esc_attr(get_theme_bg_color()),
            '--theme-color'                     => esc_attr(get_theme_link_color()),

            '--link-color'                      => $link,                                      // Volle Farbe
            '--link-color-contrast'             => $contrast,
            // Als Flaeche unter Schrift in --link-color-contrast: 4,5:1, flach und unter der Glanzkante
            '--link-color-surface'              => djs_theme_surface_color($link, $contrast),
            '--link-color-surface-shine'        => djs_theme_surface_color($link, $contrast, 4.5, DJS_THEME_SHINE),
            // Als Text: 4,5:1 auf der unguenstigsten hellen bzw. dunklen Flaeche
            '--link-color-text-light'           => djs_theme_text_color($link, DJS_THEME_LIGHT_GROUND),
            '--link-color-text-dark'            => djs_theme_text_color($link, DJS_THEME_DARK_GROUND),

            // «reduced» = abgedunkelte Variante (je nach Bedarf Farbe #303030 anpassen)
            '--link-color_reduced-100'          => get_rgba_color($link, 1.00, '#303030'),  // 100 %
            '--link-color_reduced-85'           => get_rgba_color($link, 0.85, '#303030'),  // 85 %
            '--link-color_reduced-70'           => get_rgba_color($link, 0.70, '#303030'),  // 70 %
            '--link-color_reduced-60'           => get_rgba_color($link, 0.60, '#303030'),  // 60 %
            '--link-color_reduced-50'           => get_rgba_color($link, 0.50, '#303030'),  // 50 %
            '--link-color_reduced-25'           => get_rgba_color($link, 0.25, '#303030'),  // 25 %
            '--link-color_reduced-15'           => get_rgba_color($link, 0.15, '#303030'),  // 15 %

			/* Input & Border */
			// (float): ein geleertes Feld im Customizer ist "" - damit zu rechnen waere ein fataler Fehler auf jeder Seite
			'--input-base'                      => (float) $current_setup->get('input_base') . 'em',
			'--input-biggerbase'                => ((float) $current_setup->get('input_base') + 0.2) . 'em',
			'--input-smallerbase'               => ((float) $current_setup->get('input_base') - 0.1) . 'em',
			'--border-base'                     => absint($current_setup->get('border_base'))           . 'px',
			'--border-bigbase'                  => absint($current_setup->get('border_bigbase'))        . 'px',
			'--border-smallbase'                => absint($current_setup->get('border_smallbase'))      . 'px',
			'--border-verysmallbase'            => absint($current_setup->get('border_verysmallbase'))  . 'px',

			/* Logo */
			'--logo-width'                      => absint(djs_theme_mod('wallstreet_logo_length')) . 'px',
			'--logo-top'                        => intval(djs_theme_mod('wallstreet_logo_position')) . 'px',
			'--fixed-logo-width'                => absint(djs_theme_mod('wallstreet_fixed_logo_length')) . 'px',
			'--fixed-logo-top'                  => intval(djs_theme_mod('wallstreet_fixed_logo_position')) . 'px',
			'--fixed-header-height'             => max(30, absint(djs_theme_mod('wallstreet_fixed_header_height'))) . 'px',
		];

		/* Slider‑Radien, falls Post‑Type‑Plugin fehlt */
		if ( ! defined( 'DJS_POSTTYPE_PLUGIN' ) ) {
			$round = absint($current_setup->get('slideroundcorner'));
			$vars['--main-slider-radius']       = $round . 'px';
			$vars['--sub-slider-radius']        = max(0, $round - 20) . 'px';
		}

		/* Typografie */
		if ($current_setup->get("enable_custom_typography") == true) {
			$font                               = esc_attr($current_setup->get('google_font'));
			$vars['--font-family-base']         = "'{$font}','SiteFont'";

			$groups = [
				'general'                       => 'general_typography',
				'menu'                          => 'menu_title',
				'post'                          => 'post_title',
				'service'                       => 'service_title',
				'portfolio'                     => 'portfolio_title',
				'widget'                        => 'widget_title',
				'callout-title'                 => 'calloutarea_title',
				'callout-desc'                  => 'calloutarea_description',
				'callout-link'                  => 'calloutarea_purches',
			];

			foreach ( $groups as $key => $opt ) {
				$vars["--{$key}-font-size"]     = absint($current_setup->get("{$opt}_fontsize"))  . 'px';
				$vars["--{$key}-font-weight"]   = djs_font_weight($current_setup->get("{$opt}_fontfamily"));
				$vars["--{$key}-font-style"]    = esc_attr($current_setup->get("{$opt}_fontstyle"));
			}
		}

		/* Layout‑Abstände */
		$header_corr = $current_setup->get( 'fixedheader_enabled' ) ? 80 : 0;
		$sub_corr    = absint( $current_setup->get( 'slideroundcorner' ) );
		$sub_corr    = $sub_corr > 0 ? $sub_corr - 20 : 0;

		$vars += [
			'--carousel-margin-bottom'          => (80 - $sub_corr) . 'px',
			'--carousel-margin-bottom-alt'      => (80 - (int) $current_setup->get('contentposition') - $sub_corr) . 'px',
			'--breadcrumb-bottom'               => (int) $current_setup->get('breadcrumbposition') . 'px',
			'--title-padding-bottom'            => ($sub_corr + (int) $current_setup->get('breadcrumbposition') - $header_corr) . 'px',
		];

		/* --------------------------------------------------
		 * 2. :root‑Block zusammenbauen
		 * ------------------------------------------------*/
		$css = ':root{';
		foreach ($vars as $name => $value) {
			$css .= $name . ':' . $value. ';';
		}
		$css .= '}';

		/* --------------------------------------------------
		 * 3. Page‑Fader (wenn Bild vorhanden)
		 * ------------------------------------------------*/
		if ( $url = set_url_scheme(get_background_image())) {
			$size   = esc_html(get_theme_mod('background_size',       get_theme_support('custom-background', 'default-size')));
			$repeat = esc_html(get_theme_mod('background_repeat',     get_theme_support('custom-background', 'default-repeat')));
			$pos_x  = esc_html(get_theme_mod('background_position_x', get_theme_support('custom-background', 'default-position-x')));
			$pos_y  = esc_html(get_theme_mod('background_position_y', get_theme_support('custom-background', 'default-position-y')));
			$attach = esc_html(get_theme_mod('background_attachment', get_theme_support('custom-background', 'default-attachment')));

			$css .= '#page_fader{'
			     . "background-image:url('" . esc_url($url) . "');"
			     . "background-size:{$size};"
                 . "background-color:{$vars['--theme-background-color']};"
			     . "background-repeat:{$repeat};"
			     . "background-position:{$pos_x} {$pos_y};"
			     . "background-attachment:{$attach};"
			     . '}';

			// Festes Bild: Es liegt auf der Ebene .page-backdrop statt am body (djs_background_is_fixed)
			$fixed = djs_background_is_fixed();
			if ($fixed) {
				$css .= '.page-backdrop{'
				     . "background-image:url('" . esc_url($url) . "');"
				     . "background-size:{$size};"
				     . "background-repeat:{$repeat};"
				     . "background-position:{$pos_x} {$pos_y};"
				     . '}';
			}

			// Telefone und kleine Tablets: dieselbe Datei in 1024 px Breite. Das Bild liegt als
			// Flaeche hinter den Kacheln - der Unterschied ist dort nicht zu sehen, die Datei aber
			// nur ein Bruchteil so gross. Der Browser laedt nur das Bild der Regel, die gilt.
			$small = djs_background_image_small($url);
			if ($small !== '') {
				// Auch fuer den Hintergrund der Seite selbst: WordPress setzt ihn spaeter im <head> als
				// body.custom-background - "html body" wiegt schwerer. Vorher lud ein Telefon die kleine
				// Datei nur fuer die Ladeflaeche und dazu die grosse fuer die Seite.
				// Liegt das Bild auf der festen Ebene, gilt dasselbe fuer sie.
				$page = $fixed ? '.page-backdrop' : 'html body.custom-background';
				$css .= "@media (max-width:782px){#page_fader,{$page}{background-image:url('" . esc_url($small) . "');}}";
			}
		}

		return $css;
	}
}

/**
 * Kleinere Fassung des Hintergrundbilds (Groesse "large", 1024 px) fuer schmale Bildschirme.
 * Leer, wenn das Bild nicht aus der Mediathek stammt oder nicht breiter ist. Die Suche nach dem
 * Anhang kostet eine Datenbankabfrage - das Ergebnis wird einen Tag gemerkt.
 * Abschalten: Filter djs_background_image_small (leere Zeichenkette zurueckgeben).
 */
function djs_background_image_small(string $url): string {
	$key   = 'djs_bg_small_v2_' . md5($url);
	$small = get_transient($key);
	if (!is_string($small)) {
		$small = '';
		// Mitgeliefertes Standardbild des Themes: seine kleine Fassung liegt daneben (page-bg-1024.jpg)
		$theme = set_url_scheme(get_template_directory_uri());
		$twin  = (string) preg_replace('/(\.\w+)$/', '-1024$1', $url);
		if (str_starts_with($url, $theme) && $twin !== $url && file_exists(get_template_directory() . substr($twin, strlen($theme)))) {
			set_transient($key, $twin, DAY_IN_SECONDS);
			return (string) apply_filters('djs_background_image_small', $twin, $url);
		}
		$id    = attachment_url_to_postid($url);
		$full  = $id ? wp_get_attachment_image_src($id, 'full') : false;
		$large = $id ? wp_get_attachment_image_src($id, 'large') : false;
		if (is_array($full) && is_array($large) && !empty($large[0]) && (int) $large[1] < (int) $full[1] && $large[0] !== $full[0]) {
			$small = set_url_scheme((string) $large[0]);
		}
		set_transient($key, $small, DAY_IN_SECONDS);
	}
	return (string) apply_filters('djs_background_image_small', $small, $url);
}

/**
 * Hook: blendet den Header‑Top‑Bereich per Body‑Klasse aus, wenn die Kontaktzeile
 * im Customizer deaktiviert ist. (Der :root‑Block oben wird nicht hier, sondern in
 * scripts.php per wp_add_inline_style() eingehängt.)
 */
add_action( 'wp_enqueue_scripts', function () {
	$current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();

	// Header‑Top mobil ausblenden
	if (!$current_setup->get('contact_header_settings')) {
		add_filter('body_class', static function($classes) {
			$classes[] = 'hide-header-top';
			return $classes;
		} );
	}
}, 20 );