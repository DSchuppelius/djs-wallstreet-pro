<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : functions.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

/* -------------------------------------------------------------------------
 * 1.  Basis‑Konstanten (werden nur gesetzt, falls noch nicht definiert)
 * ----------------------------------------------------------------------*/
defined('TEMPLATE_DIR')      || define('TEMPLATE_DIR',      untrailingslashit(get_template_directory()));
defined('TEMPLATE_DIR_URI')  || define('TEMPLATE_DIR_URI',  untrailingslashit(get_template_directory_uri()));

defined('THEME_ASSETS_PATH')     || define('THEME_ASSETS_PATH',     TEMPLATE_DIR     . '/assets');
defined('THEME_ASSETS_PATH_URI') || define('THEME_ASSETS_PATH_URI', TEMPLATE_DIR_URI . '/assets');

defined('THEME_FUNCTIONS_PATH')  || define('THEME_FUNCTIONS_PATH',  TEMPLATE_DIR     . '/functions');
// THEME_OPTIONS_PATH entfernt: nirgends verwendet, und das Verzeichnis
// functions/theme_options existiert im Theme gar nicht.

/* -------------------------------------------------------------------------
 * 2.  Pflicht‑Plugins prüfen (simple Notice, kein Theme‑Switch)
 * ----------------------------------------------------------------------*/
if (! defined('DJS_CORE_PLUGIN_DIR')) {
    add_action('admin_notices', static function () {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__('To use the theme "DJS-Wallstreet-Pro" download the plugin DJS-Wallstreet-Pro Core', "djs-wallstreet-pro") .
                ' <a href="https://github.com/DSchuppelius/djs-wallstreet-pro-core/releases/latest/" target="_blank" rel="noopener">Download</a>'
        );
    });
}

// Ohne die Grundklasse des Core-Plugins (DJS_Setup) kann das Theme nicht laden: schon die Klasse
// der Theme-Einstellungen waere ein fataler Fehler - auch in der Verwaltung, der Hinweis oben
// kaeme nie an. Dann laedt das Theme nichts weiter; die Verwaltung bleibt bedienbar (Plugin
// aktivieren), Besucher sehen eine Wartungsmeldung statt eines weissen Bildschirms.
if (!defined('DJS_CORE_PLUGIN_CLASSES_PATH') || !file_exists(DJS_CORE_PLUGIN_CLASSES_PATH . 'djs_setup.php')) {
    add_action('template_redirect', static function (): void {
        wp_die(
            esc_html__('The DJS-Wallstreet-Pro-Core plugin is required for this theme.', 'djs-wallstreet-pro'),
            esc_html(get_bloginfo('name')),
            ['response' => 503]
        );
    });
    return;
}

if (! defined('DJS_POSTTYPE_PLUGIN_DIR')) {
    add_action('admin_notices', static function () {
        printf(
            '<div class="notice notice-warning"><p>%s</p></div>',
            esc_html__('To use all features of the theme "DJS-Wallstreet-Pro" download the plugin DJS-Wallstreet-Pro Post-Types', "djs-wallstreet-pro") .
                ' <a href="https://github.com/DSchuppelius/djs-wallstreet-pro-post-types/releases/latest/" target="_blank" rel="noopener">Download</a>'
        );
    });
}

// Muss vor dem Setup geladen sein - liefert die Standardwerte der Social-Media-Optionen
require_once THEME_FUNCTIONS_PATH . '/theme/social_networks.php';

require_once TEMPLATE_DIR . '/theme_setup_data.php';

/* -------------------------------------------------------------------------
 * 3.  Autoload für Theme‑Klassen (PSR‑4‑ähnlich)
 * ----------------------------------------------------------------------*/
spl_autoload_register(static function ($class) {
    $prefix = 'DJS\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $path = THEME_FUNCTIONS_PATH . '/' . strtolower(str_replace([$prefix, '\\'], ['', '/'], $class)) . '.php';
    if (is_readable($path)) {
        require_once $path;
    }
});

/* -------------------------------------------------------------------------
 * 4.  Helfer zum einfachen Einbinden alter Funktions‑Dateien
 * ----------------------------------------------------------------------*/
$djs_dateien = [
    'base/context',
    'base/get_template_parts',
    'base/get_content_title',
    'theme/theme_functions',
    'theme/theme_colors',
    'theme/accent_style',
    'theme/tile_style',
    'theme/style_options',
    'theme/frame',
    'theme/image_priority',
    'theme/color_schemes',
    'theme/layout',
    'theme/reading',
    'theme/section_background',
    'theme/link_names',
    'theme/form_names',
    'theme/posttypes',
    'theme/tools',
    'theme/catalog',
    'theme/solutions',
    'theme/guides',
    'theme/media',
    'theme/site_profile',
    'theme/structured_data',
    'theme/share_image',
    'theme/share_description',
    'theme/tool_embed',
    'theme/agent_discovery',
    'theme/security_txt',
    'theme/console_greeting',
    'theme/ai_training',
    'theme/seo_crawlers',
    'theme/crawler_trap',
    'theme/comment_guard',
    'theme/not_found',
    'theme/page_arrival',
    'theme/search',
    'theme/svg',
    'theme/block_styles',
    'theme/maintenance',
    'theme/support',
    'scripts/inline_script',
    'scripts/scripts',
    'scripts/load_on_ready',
    'scripts/editor',
    'scripts/custom_style',
    'font/font',
    'font/site_fonts',
    'content/content',
    'content/embeds',
    'excerpt/excerpt',
    'breadcrumbs/breadcrumbs',
    'testimonials/testimonials',
    'pagination/theme_pagination',
    'menu/nav_walker',
    'menu/tool_menu',
    'menu/catalog_menu',
    'basic/blog',
    'basic/archive',
    'basic/generator',
    'basic/htmlclasses',
    'widget/custom-sidebar',
    'widget/widget-icons',
    'widget/wallstreet-latest-widget',
    'widget/wallstreet-post-format-widget',
    'shortcodes/shortcodes',
    'shortcodes/shortcodes_vc_compat',
];

if (is_admin() || is_customize_preview()) {
    array_push(
        $djs_dateien,
        'customizer/customizer',
        'customizer/customizer-controls',
        'customizer/childs/customizer-blog',
        'customizer/childs/customizer-home',
        'customizer/childs/customizer-profile',
        'customizer/childs/customizer-global',
        'customizer/childs/customizer-social',
        'customizer/childs/customizer-template',
        'customizer/childs/customizer-copyright',
        'customizer/childs/customizer-support',
        'customizer/childs/customizer-typography',
        'customizer/childs/customizer-theme_style',
        'customizer/single-blog-options',
        'customizer/scheme-options'
    );
}

foreach ($djs_dateien as $file) {
    $path = THEME_FUNCTIONS_PATH . '/' . ltrim($file, '/') . '.php';
    if (is_readable($path)) {
        require_once $path;
    }
}
unset($djs_dateien, $file, $path);

/* -------------------------------------------------------------------------
 * 5.  Theme‑Setup (Nach WP‑Best Practice)
 * ----------------------------------------------------------------------*/
add_action('after_setup_theme', 'djs_wallstreet_setup');

function djs_wallstreet_setup() {
    // Übersetzungen
    load_theme_textdomain('djs-wallstreet-pro', TEMPLATE_DIR . '/languages');

    // Content‑Width (Legacy)
    $GLOBALS['content_width'] = $GLOBALS['content_width'] ?? 600;

    // Editor-Styles: Das Stylesheet des Themes fuer den Editor liefert functions/scripts/editor.php -
    // ohne add_editor_style().
    // Kein "wp-block-styles": Die Zusatzstile von WordPress fuer Bloecke (block-library/theme.css)
    // erreichen die Website klassischer Themes seit WordPress 6.9 ohnehin nicht mehr, nur noch den
    // Editor. Das Theme gestaltet die Bloecke selbst (content.css) - so sehen Editor und Website gleich
    // aus, und eine spaetere Aenderung in WordPress veraendert die Website nicht unbemerkt.
    add_theme_support('editor-styles');

    // Grundlegende Supports
    add_theme_supports([
        'automatic-feed-links',
        'html5' => ['comment-list', 'comment-form', 'search-form'],
        'post-thumbnails',
        'responsive-embeds',
        'title-tag',
    ]);

    // Den Call-out-Bereich bietet das Theme im Customizer selbst an (Template settings). Das
    // Post-Types-Plugin meldet ihn ab 1.26.2 nur noch fuer Themes ohne diesen Support an.
    add_theme_support('djs-wallstreet-pro-callout');

    add_theme_support('post-formats', [
        'aside',   // Kurzmitteilung
        'image',   // Bild
        'gallery', // Galerie
        'quote',   // Zitat
        'status',  // Status
        'video',   // Video
        'audio',   // Audio
        'link',    // Link
        'chat'     // Chat
    ]);

    // Bildgrößen
    $djs_sizes = [
        'index-thumb'   => [493, 300, true],
        'blog-thumb'    => [1000, 400, true],
        'about-thumb'   => [1525, 450, true],
        'banner-thumb'  => [2144, 650, true],
        'bigbanner-thumb' => [2144, 800, true],
        'port-thumb'    => [550, 550, true],
        'bigport-thumb' => [1000, 1000, true],
        'post-thumb'    => [733, 0, false],
        'bigpost-thumb' => [1000, 0, false],
        'fullpost-thumb' => [1525, 0, false],
        'widget-thumb' => [140, 140, true],
        'service-thumb' => [740, 0, false],
    ];
    foreach ($djs_sizes as $name => $args) {
        add_image_size($name, ...$args);
    }
    set_post_thumbnail_size(1000, 400, true);

    // Menüs
    register_nav_menu('primary', __('Primary Menu', 'djs-wallstreet-pro'));

    // Head‑Grafiken
    register_default_headers([
        'mypic' => [
            'url'           => THEME_ASSETS_PATH_URI . '/images/page-header-bg.jpg',
            'thumbnail_url' => THEME_ASSETS_PATH_URI . '/images/page-header-bg.jpg',
            'description'   => _x('MyPic', 'header image description', 'djs-wallstreet-pro'),
        ],
    ]);

    // Custom Header / Logo / Background
    add_theme_support('custom-header', [
        'default-image'      => THEME_ASSETS_PATH_URI . '/images/page-header-bg.jpg',
        'width'              => 2560,
        'height'             => 640,
        'default-text-color' => '#143745',
    ]);

    add_theme_support('custom-logo', [
        'width'       => 300,
        'height'      => 50,
        'flex-width'  => true,
        'flex-height' => true,
        'header-text' => ['site-title', 'site-description'],
    ]);

    add_theme_support('custom-background', [
        'default-color'      => '000000',
        'default-image'      => THEME_ASSETS_PATH_URI . '/images/page-bg.jpg',
        'default-repeat'     => 'no-repeat',
        'default-position-x' => 'center',
        'default-position-y' => 'center',
        'default-attachment' => 'fixed',
        'wp-head-callback'   => 'djs_custom_background_cb',
    ]);

    // WooCommerce
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
}

/* -------------------------------------------------------------------------
 * 6.  MIME‑Types (SVG: functions/theme/svg.php - wird beim Hochladen bereinigt)
 * ----------------------------------------------------------------------*/
add_filter('upload_mimes', static function ($types) {
    return $types + [
        'fcstd' => 'application/zip',
        'zip'   => 'application/zip',
        'm4a'   => 'audio/mp4',
        'mp4'   => 'video/mp4',
        'mp3'   => 'audio/mpeg',
    ];
});

/* -------------------------------------------------------------------------
 * 7.  Benutzer‑Profile – Social Links
 * ----------------------------------------------------------------------*/
add_filter('user_contactmethods', static function ($methods) {
    return $methods + [
        'facebook_profile' => __('Facebook URL', 'djs-wallstreet-pro'),
        'twitter_profile'  => __('Twitter URL', 'djs-wallstreet-pro'),
        'linkedin_profile' => __('LinkedIn URL', 'djs-wallstreet-pro'),
    ];
}, 10, 1);

/* -------------------------------------------------------------------------
 * 9.  Pagination‑Buttons
 * ----------------------------------------------------------------------*/
add_filter('next_posts_link_attributes',     fn() => 'class="btn next"');
add_filter('previous_posts_link_attributes', fn() => 'class="btn prev"');

/* -------------------------------------------------------------------------
 * 10.  Fallback <title> für sehr alte WP‑Versionen (<4.1)
 * ----------------------------------------------------------------------*/
if (! function_exists('_wp_render_title_tag')) {
    add_filter('wp_title', static function ($title, $sep) {
        if (is_feed()) {
            return $title;
        }
        $title .= get_bloginfo('name');
        if (($tagline = get_bloginfo('description')) && (is_home() || is_front_page())) {
            $title .= " $sep $tagline";
        }
        return $title;
    }, 10, 2);
}

add_action('wp_enqueue_scripts', function () {
    // Seiten (ID oder Kurzname), auf denen reCAPTCHA in jedem Fall bleiben soll - Filter djs_recaptcha_keep_pages
    $immer_laden = (array) apply_filters("djs_recaptcha_keep_pages", []);

    if ($immer_laden && is_page($immer_laden)) {
        return;
    }

    $post = is_singular() ? get_post() : null;
    if ($post instanceof WP_Post) {
        $inhalt = (string) $post->post_content;
        if (has_shortcode($inhalt, 'contact-form-7') || has_block('contact-form-7/contact-form-selector', $post)) {
            return;
        }
    }

    wp_dequeue_script('wpcf7-recaptcha');
    wp_dequeue_script('google-recaptcha');
}, 100);

add_filter('wp_get_consent_type', function () {
    return 'optin';
});

add_action('wp_footer', function () {
    // Fassung 3: Der Hinweis laeuft im Opt-out-Modus und speichert fuer "Akzeptieren" und
    // fuer das Schliessen-Kreuz denselben Wert ("dismiss"). Das Skript merkt sich deshalb
    // selbst, welcher Knopf geklickt wurde (Cookie "djs_zustimmung", ein Jahr gueltig).
    // Wer frueher schon entschieden hat, wird einmal neu gefragt: Fehlt das eigene Cookie,
    // wird das Cookie des Hinweises geloescht, damit er beim naechsten Aufruf wieder erscheint.
    $js = '(function(){'
        . 'function lies(n){var m=document.cookie.match(new RegExp("(?:^|; )"+n+"=([^;]*)"));return m?decodeURIComponent(m[1]):"";}'
        . 'function setze(v){document.cookie="djs_zustimmung="+v+"; max-age=31536000; path=/; SameSite=Lax";}'
        . 'var zuletzt=null;'
        . 'function melden(){if(typeof window.wp_set_consent!=="function"){return;}'
        . 'var v=lies("djs_zustimmung")==="allow"?"allow":"deny";if(v===zuletzt){return;}zuletzt=v;'
        // Fassung 5: Der Hinweis fragt nur nach der Statistik. Marketing und Praeferenzen
        // bleiben deshalb immer abgelehnt (bei Google: keine Werbe-Cookies, ad_storage "denied").
        . '["statistics","statistics-anonymous"].forEach(function(c){window.wp_set_consent(c,v);});'
        . '["marketing","preferences"].forEach(function(c){window.wp_set_consent(c,"deny");});'
        . 'window.wp_set_consent("functional","allow");}'
        . 'if(!lies("djs_zustimmung")){if(lies("cookieconsent_status")){document.cookie="cookieconsent_status=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/";}}'
        . 'melden();'
        . 'document.addEventListener("DOMContentLoaded",melden);'
        . 'window.addEventListener("load",melden);'
        . 'document.addEventListener("click",function(e){var t=e.target;if(!t||!t.closest){return;}'
        // Fassung 4: Das Hinweis-Plugin klickt nach "Akzeptieren" selbst das Schliessen-Kreuz an.
        // Das Kreuz gilt deshalb nur als Ablehnung, wenn noch keine Entscheidung gespeichert ist.
        . 'if(t.closest(".cc-allow")){setze("allow");}else if(t.closest(".cc-deny")){setze("deny");}'
        . 'else if(t.closest(".cc-close")){if(lies("djs_zustimmung")){return;}setze("deny");}else{return;}'
        . 'melden();},true);'
        . '})();';
    echo '<script id="djs-zustimmung-melden">' . $js . '</script>' . "\n";
}, 999);

add_action('wp_footer', function () {
    $js = '(function(){'
        . 'function an(){var $=window.jQuery;if(!$){return false;}if($.djsOhneIpify){return true;}$.djsOhneIpify=true;'
        . 'var alt=$.getJSON;'
        . '$.getJSON=function(u){'
        . 'if(typeof u==="string"&&u.indexOf("api.ipify.org")!==-1){'
        . 'window.setTimeout(function(){$(".cc-close").trigger("click");'
        . 'if(window.gdpr_policy_page&&window.gdpr_policy_page.gdpr_hide){$(".cc-revoke").hide();}},0);'
        . 'return $.Deferred().resolve({}).promise();}'
        . 'return alt.apply(this,arguments);};'
        . 'return true;}'
        . 'if(!an()){document.addEventListener("DOMContentLoaded",an);window.addEventListener("load",an);}'
        . '})();';
    echo '<script id="djs-ohne-ipify">' . $js . '</script>' . "\n";
}, 999);
