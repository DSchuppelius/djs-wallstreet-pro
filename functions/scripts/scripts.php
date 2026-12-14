<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : scripts.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

/**
 * Versionsstempel aus dem Aenderungsdatum - Browser laden eine Datei neu, sobald sie
 * sich aendert, und cachen sie sonst unbegrenzt.
 */
function djs_asset_version(string $relative_path): ?string {
    $path = THEME_ASSETS_PATH . '/' . ltrim($relative_path, '/');
    return file_exists($path) ? (string) filemtime($path) : null;
}

function djs_asset_uri(string $relative_path): string {
    return THEME_ASSETS_PATH_URI . '/' . ltrim($relative_path, '/');
}

/**
 * Gebautes Skript aus assets/dist fuer ein Inline-<script> (header.php: header-fit, laeuft vor dem
 * ersten Zeichnen - eine eigene Datei kaeme zu spaet). Nur eigene, gebaute Dateien; "</" wird
 * entschaerft, damit nichts den Skript-Block vorzeitig schliesst.
 */
function djs_inline_script(string $name): string {
    static $cache = [];
    if (!isset($cache[$name])) {
        $file         = THEME_ASSETS_PATH . "/dist/" . basename($name) . ".min.js";
        $cache[$name] = is_readable($file) ? str_replace("</", "<\\/", (string) file_get_contents($file)) : "";
    }
    return $cache[$name];
}

/**
 * Stylesheet des Themes mit Versionsstempel anmelden. Ohne eigene Version haengt WordPress
 * seine an, und die entfernt functions/basic/generator.php wieder - die Datei haette dann gar
 * keinen Stempel und Browser behielten nach einem Update die alte Kopie.
 */
function djs_enqueue_style(string $handle, string $relative_path, array $deps = []): void {
    wp_enqueue_style($handle, djs_asset_uri($relative_path), $deps, djs_asset_version($relative_path));
}

/**
 * Pfad eines Theme-Skripts (relativ zu assets/): die verkleinerte Fassung aus assets/dist
 * (npm run build), mit SCRIPT_DEBUG oder ohne Build die lesbare Quelle aus assets/js.
 */
function djs_script_file(string $name): string {
    $min = 'dist/' . $name . '.min.js';
    if ((defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || !file_exists(THEME_ASSETS_PATH . '/' . $min)) {
        return 'js/' . $name . '.js';
    }
    return $min;
}

/**
 * Rellax wird nur gebraucht, wenn im Customizer eine "Rellax Speed" ungleich 0 gesetzt ist.
 */
function djs_rellax_needed(): bool {
    $setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    foreach (['social_contact_header', 'header', 'slider', 'breadcrumbs', 'banner'] as $layer) {
        if ((int) $setup->get('data_rellax_speed_' . $layer) !== 0) {
            return true;
        }
    }
    return false;
}

/**
 * Font-Face-Datei der im Customizer gewaehlten lokalen Seitenschrift (relativ zu assets/).
 */
function djs_site_font_file(): string {
    $local_fonts = ["roboto", "montserrat", "dancing-script", "rubik", "sulphurpoint", "overlock", "opensans", "anonymous-pro"];
    $font        = DJS_Wallstreet_Pro_Theme_Setup::instance()->get("local_font_style");
    return in_array($font, $local_fonts, true) ? "css/fonts/site_font-faces_{$font}.css" : "css/fonts/site_font-faces.css";
}

/* -------------------------------------------------------------------------
 *  Backend
 * ---------------------------------------------------------------------- */
function theme_admin_enqueue_iconfonts() {
    djs_enqueue_style("font-awesome", "css/fonts/font-awesome/css/all.min.css");
    djs_enqueue_style("icon_font-faces", "css/fonts/icon_font-faces.css");
}
add_action("admin_enqueue_scripts", "theme_admin_enqueue_iconfonts");

/*
 * Toolbar im Backend: Mit vielen Eintraegen (Cache, Statistik, Site Kit ...) passt auf mittleren
 * Breiten nicht alles in die Zeile - der rechte Teil rutschte in eine zweite Zeile und lag ueber
 * der Kopfleiste des Editors. Dieselbe Regel wie auf der Website (src/css/plugins.css): Die Zeile
 * bricht nicht um, die Eintraege links ruecken zusammen und kuerzen ihre Beschriftung mit "...".
 */
function djs_admin_toolbar_css(): void {
    if (!is_admin_bar_showing()) {
        return;
    }
    wp_add_inline_style(
        "admin-bar",
        "@media screen and (min-width:783px){"
        . "#wpadminbar .quicklinks{display:flex;justify-content:space-between}"
        . "#wpadminbar .quicklinks>.ab-top-menu{flex:none;float:none}"
        . "#wpadminbar .quicklinks>#wp-admin-bar-root-default{display:flex;flex:0 1 auto;min-width:0}"
        . "#wpadminbar #wp-admin-bar-root-default>li{flex:0 1 auto;min-width:32px}"
        . "#wpadminbar #wp-admin-bar-root-default>:is(#wp-admin-bar-wp-logo,#wp-admin-bar-comments,#wp-admin-bar-new-content){flex-shrink:0}"
        . "#wpadminbar #wp-admin-bar-root-default>li>.ab-item{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}"
        . "}"
    );
}
add_action("admin_enqueue_scripts", "djs_admin_toolbar_css", 20);

function theme_custom_enqueue_css() {
    // Bearbeiten-Maske eines Beitrags, einer Seite oder eines anderen Inhaltstyps
    $screen = function_exists("get_current_screen") ? get_current_screen() : null;
    if ($screen && $screen->base === "post") {
        djs_enqueue_style("meta-box-css", "css/admin/meta-box.css");
    }
    djs_enqueue_style("color-schema", "customizer/color-schema.css");
}
add_action("admin_print_styles", "theme_custom_enqueue_css", 10);

/* -------------------------------------------------------------------------
 *  Schriften und Icons
 * ---------------------------------------------------------------------- */
function theme_font_scripts() {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();

    // Font Awesome render-blockierend: Icons brauchen @font-face sofort, sonst Tofu-Kaestchen.
    // Die DJS-Plugins (AngularJS, Extensions) melden unter demselben Namen ihre eigene, aeltere
    // Kopie an (6.1.1). Wer zuerst kommt, gewinnt - je nach Seite und Reihenfolge der Plugins war
    // das mal die Kopie des Themes (7.2.0), mal die aeltere, der neuere Icons fehlen (z. B.
    // fa-x-twitter). Deshalb hier immer die Kopie des Themes; sie passt auch zu den v4-Shims unten.
    wp_deregister_style("font-awesome");
    djs_enqueue_style("font-awesome", "css/fonts/font-awesome/css/all.min.css");
    // v4-Shims: alte Namen (fa-paper-plane-o ...) aus Freitext-Icon-Feldern.
    djs_enqueue_style("font-awesome-v4-shims", "css/fonts/font-awesome/css/v4-shims.min.css", ["font-awesome"]);
    djs_enqueue_style("icon_font-faces", "css/fonts/icon_font-faces.css");
    djs_enqueue_style("wallstreet-fonts", "css/fonts/local-families.css");

    if ($current_setup->get("enable_custom_typography") == true) {
        wp_enqueue_style("spicy-fonts", wallstreet_fonts_url($current_setup->get("google_font")), [], null);
        return;
    }

    djs_enqueue_style("site_font-faces", djs_site_font_file());
}
add_action("wp_enqueue_scripts", "theme_font_scripts");

/*
 * Die v4-Shims (alte Icon-Namen aus Freitextfeldern) halten den Seitenaufbau nicht auf: der
 * Browser laedt sie als Druck-Stylesheet nebenher und schaltet sie danach scharf. Ohne
 * JavaScript greift die <noscript>-Fassung.
 */
add_filter("style_loader_tag", static function (string $tag, string $handle): string {
    if ($handle !== "font-awesome-v4-shims" || is_admin() || !str_contains($tag, "media='all'")) {
        return $tag;
    }
    return str_replace("media='all'", "media='print' onload=\"this.media='all'\"", $tag) . "<noscript>" . trim($tag) . "</noscript>\n";
}, 10, 2);

/*
 * Vorschaubilder in Nebenschleifen (Startseiten-Abschnitte, Widgets): WordPress laedt die Anhaenge
 * nur in der Hauptschleife gesammelt, sonst je Bild einzeln (zwei Abfragen pro Eintrag). Hier
 * werden sie fuer jede weitere Abfrage mit mehreren Beitraegen in einem Zug geholt.
 */
add_filter("the_posts", static function ($posts, $query) {
    if (is_admin() || !is_array($posts) || count($posts) < 2 || !$query instanceof WP_Query || $query->is_main_query()) {
        return $posts;
    }
    $ids = [];
    foreach ($posts as $post) {
        $id = $post instanceof WP_Post ? (int) get_post_meta($post->ID, "_thumbnail_id", true) : 0;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    if ($ids) {
        _prime_post_caches(array_values($ids), false, true);
    }
    return $posts;
}, 10, 2);

/* -------------------------------------------------------------------------
 *  Theme-Stylesheet (Tailwind/daisyUI-Build) und Theme-Skript
 * ---------------------------------------------------------------------- */
/**
 * Customizer-Werte als Custom Properties auf :root - fuer die Website und den Block-Editor.
 */
function djs_root_inline_css(): string {
    $css = function_exists("djs_wallstreet_root_css") ? djs_wallstreet_root_css() : "";
    return $css . djs_position_vars();
}

function theme_scripts() {
    djs_enqueue_style("djs-wallstreet-pro", "dist/theme.css", ["wallstreet-fonts"]);
    wp_add_inline_style("djs-wallstreet-pro", djs_root_inline_css());

    // Druckansicht: eigene Datei, die der Bildschirm nicht abwartet (media="print")
    wp_enqueue_style("djs-wallstreet-pro-print", djs_asset_uri("dist/print.css"), ["djs-wallstreet-pro"], djs_asset_version("dist/print.css"), "print");

    // Child-Themes bringen ihre style.css mit; das Eltern-Theme hat dort nur den Theme-Header.
    if (is_child_theme()) {
        wp_enqueue_style("djs-wallstreet-pro-child", get_stylesheet_uri(), ["djs-wallstreet-pro"], wp_get_theme()->get("Version"));
    }

    // Rellax nur, wenn eine Ebene wirklich wandert - theme.js prueft selbst, ob es geladen ist.
    $deps = [];
    if (djs_rellax_needed()) {
        wp_enqueue_script("rellax", djs_asset_uri("js/parallax/rellax.min.js"), [], "1.12.1", ["strategy" => "defer", "in_footer" => true]);
        $deps[] = "rellax";
    }
    $theme_js = djs_script_file("theme");
    wp_enqueue_script("djs-wallstreet-pro", djs_asset_uri($theme_js), $deps, djs_asset_version($theme_js), ["strategy" => "defer", "in_footer" => true]);
    wp_add_inline_script("djs-wallstreet-pro", "window.djsL10n=" . wp_json_encode([
        /* translators: 1: slide number, 2: number of slides */
        "slide" => __('Slide %1$s of %2$s', "djs-wallstreet-pro"),
        "play"  => __("Start automatic rotation", "djs-wallstreet-pro"),
        "pause" => __("Pause automatic rotation", "djs-wallstreet-pro"),
        "close" => __("Close", "djs-wallstreet-pro"),
        "prev"  => __("Previous", "djs-wallstreet-pro"),
        "next"  => __("Next", "djs-wallstreet-pro"),
    ]) . ";", "before");

    if (defined("DJS_POSTTYPE_PLUGIN")) {
        require_once __DIR__ . "/custom_style_special.php";
    }
}
add_action("wp_enqueue_scripts", "theme_scripts");

/* -------------------------------------------------------------------------
 *  WooCommerce
 * ---------------------------------------------------------------------- */
function theme_woocommerce_scripts() {
    if (class_exists("WooCommerce")) {
        djs_enqueue_style("woocommerce", "css/woocommerce/woocommerce.css");
        djs_enqueue_style("woocommerce-font", "css/woocommerce/font.css");
    }
}
add_action("wp_enqueue_scripts", "theme_woocommerce_scripts");

/**
 * Warenkorb-Zaehler im Header nach "In den Warenkorb" per AJAX aktualisieren.
 */
add_filter("woocommerce_add_to_cart_fragments", static function ($fragments) {
    $count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    $fragments["span.djs-cart-count"] = '<span class="indicator-item badge badge-primary badge-xs djs-cart-count' . ($count ? "" : " hidden") . '">' . absint($count) . "</span>";
    return $fragments;
});

/* -------------------------------------------------------------------------
 *  Kommentare
 * ---------------------------------------------------------------------- */
// Muss im Hook stehen: is_singular() funktioniert erst nach der Hauptquery.
function theme_comment_reply_script() {
    if (is_singular() && comments_open() && get_option("thread_comments")) {
        wp_enqueue_script("comment-reply");
    }
}
add_action("wp_enqueue_scripts", "theme_comment_reply_script");

/*
 * Skripte von Plugins, die im <head> stehen und das Zeichnen der Seite aufhalten, obwohl sie erst
 * nach dem Laden etwas tun (auf DOM-ready, window.load oder einen Klick warten): Sie bekommen
 * "defer" - der Browser laedt sie nebenher und fuehrt sie vor DOMContentLoaded aus, in ihrer
 * Reihenfolge. jQuery selbst bleibt, wie es ist: Skripte im Inhalt (Tag-Wolke, aeltere Beitraege)
 * rufen es direkt beim Lesen der Seite auf.
 * WordPress verzoegert ein Skript nur, wenn auch alles, was davon abhaengt, verzoegert werden kann.
 * Liste anpassen: Filter djs_defer_script_handles (leeres Array schaltet es ab).
 */
function theme_defer_plugin_scripts() {
    $handles = (array) apply_filters("djs_defer_script_handles", [
        "extensions-popup",                    // DJS Extensions: Dialog "Skripte von Drittanbietern" (jQuery ready)
        "cookie",                              // DJS Extensions: Funktionen fuer die Schaltflaechen des Dialogs
        "gdpr-framework-cookieconsent-min-js", // GDPR Framework: wird erst bei window.load gestartet
        "h5c-tagcanvas",                       // HTML5 Cumulus: Tag-Wolke, startet auf jQuery ready
        "jetpack_related-posts",               // Jetpack: aehnliche Beitraege, startet auf DOM-ready
    ]);
    foreach ($handles as $handle) {
        if (is_string($handle) && wp_script_is($handle, "registered")) {
            wp_script_add_data($handle, "strategy", "defer");
        }
    }
}
// spaet: nach den Plugins, die ihre Skripte auf diesem Hook anmelden; Jetpack meldet seins erst
// beim Rendern des Kopfes an - dafuer noch einmal kurz vor der Ausgabe der Skripte
add_action("wp_enqueue_scripts", "theme_defer_plugin_scripts", 100);
add_action("wp_head", "theme_defer_plugin_scripts", 8);

/*
 * Slider Revolution laedt seine Skripte und Stile in der Voreinstellung auf jeder Seite (rund
 * 540 kB komprimiert), auch dort, wo kein Slider steht. Seine eigene Einstellung "Bibliotheken
 * global laden" laesst sich hier nicht abschalten: add_revslider(), ueber das die Startseite den
 * Slider einbindet, verweigert dann die Ausgabe. Deshalb nimmt das Theme die Dateien auf Seiten
 * ohne Slider wieder heraus.
 */

/**
 * Braucht diese Seite Slider Revolution? Ja fuer die Startseite mit Revolution-Slider, fuer
 * Inhalte mit seinem Shortcode oder Block (auch in einer Liste von Beitraegen) und wenn ein
 * Widget einen Slider zeigt. Im Zweifel ja - ein fehlender Slider waere schlimmer als ein
 * ueberfluessiges Skript. Filter djs_revslider_needed.
 */
function djs_revslider_needed(): bool {
    $needed = false;
    $marks  = ["[rev_slider", "[sr7", "themepunch/revslider", "rs-module", "sr7-module"];
    $has    = static function (string $text) use ($marks): bool {
        foreach ($marks as $mark) {
            if (stripos($text, $mark) !== false) {
                return true;
            }
        }
        return false;
    };

    if (is_customize_preview() || is_preview() || isset($_GET["rs_preview"]) || isset($_GET["revslider"])) {
        $needed = true;
    } elseif (function_exists("djs_pt") && ($pt = djs_pt()) && $pt->get("home_slider_enabled") && $pt->get("slidertype") === "revolution"
        && (is_page_template("template/homepage.php") || (is_front_page() && get_option("show_on_front") !== "page"))) {
        // Startseite: template/homepage.php bindet den Slider ueber add_revslider() ein
        $needed = true;
    } elseif (is_active_widget(false, false, "rev-slider-widget", true)) {
        $needed = true;
    } else {
        foreach (djs_main_query()->posts ?? [] as $post) {
            if ($post instanceof WP_Post && $has((string) $post->post_content)) {
                $needed = true;
                break;
            }
        }
        // Text-, HTML- und Block-Widgets, die einen Slider per Shortcode zeigen
        foreach (["widget_text", "widget_custom_html", "widget_block"] as $option) {
            if (!$needed && $has((string) wp_json_encode(get_option($option, [])))) {
                $needed = true;
            }
        }
    }
    return (bool) apply_filters("djs_revslider_needed", $needed);
}

function theme_dequeue_revslider() {
    if (is_admin() || !class_exists("RevSliderFront") || djs_revslider_needed()) {
        return;
    }
    // Version 7 (sr7) und der Kompatibilitaetsmodus fuer Version 6 (revmin)
    foreach (["sr7", "sr7migration", "revmin", "tp-tools"] as $handle) {
        wp_dequeue_script($handle);
    }
    foreach (["sr7css", "sr7pagecsslp", "rs-plugin-settings"] as $handle) {
        wp_dequeue_style($handle);
    }
    // Dazu gehoert ein Block Einstellungen im <head> (13 kB) samt Schriften. Slider Revolution
    // haelt sein Objekt nur in einer globalen Variable bereit - ohne es lassen sich die Aktionen
    // nicht abmelden.
    global $rev_slider_front;
    if (is_object($rev_slider_front)) {
        remove_action("wp_head", [$rev_slider_front, "js_add_header_scripts"], 99);
        remove_action("wp_head", [$rev_slider_front, "load_header_fonts"]);
        remove_action("wp_footer", [$rev_slider_front, "load_google_fonts"]);
        remove_action("wp_footer", [$rev_slider_front, "add_deprecation_warnings"]);
        remove_filter("style_loader_tag", [$rev_slider_front, "add_html_to_style_tags"], 10);
    }
}
// nach Slider Revolution (Prioritaet 10) und seinen Erweiterungen
add_action("wp_enqueue_scripts", "theme_dequeue_revslider", 99);

/* -------------------------------------------------------------------------
 *  Customizer-Vorschau
 * ---------------------------------------------------------------------- */
if (!function_exists("wallstreet_customizer_preview_scripts")) {
    function wallstreet_customizer_preview_scripts() {
        wp_enqueue_script("ws-customizer-preview", djs_asset_uri("customizer/slider/js/customizer-preview.js"), ["customize-preview"], djs_asset_version("customizer/slider/js/customizer-preview.js"), ["strategy" => "defer", "in_footer" => false]);
    }
}
add_action("customize_preview_init", "wallstreet_customizer_preview_scripts");

/* -------------------------------------------------------------------------
 *  Google Fonts entfernen (Customizer-Option, DSGVO)
 * ---------------------------------------------------------------------- */
function theme_remove_googlefonts() {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();

    if (!$current_setup->get("remove_googlefonts") || $current_setup->get("enable_custom_typography")) {
        return;
    }

    add_filter("style_loader_src", function ($href) {
        return strpos((string) $href, "//fonts.googleapis.com/") === false ? $href : false;
    });
}
add_action("wp_enqueue_scripts", "theme_remove_googlefonts");

/* -------------------------------------------------------------------------
 *  Preload der Webfonts (woff2) - Ergebnis einen Tag bzw. bis zum Font-Wechsel gecacht
 * ---------------------------------------------------------------------- */
add_action('wp_head', function () {
    $styles = wp_styles();
    if (!$styles) return;

    $handles = [];
    foreach (['icon_font-faces', 'site_font-faces'] as $h) {
        if (isset($styles->registered[$h])) $handles[] = $h;
    }
    if (!$handles) return;

    $srcs = [];
    foreach ($handles as $handle) {
        $srcs[$handle] = (string) $styles->registered[$handle]->src;
    }

    $cache_key = 'djs_ws_font_preload_v6_' . md5(implode('|', $srcs));
    $out = get_transient($cache_key);

    if ($out === false) {
        $out = [];
        // Je Familie die Datei, deren Staerke am naechsten an 400 liegt (Fliesstext) - nicht einfach
        // die erste: in mehreren Schriftdateien steht "Light" (300) vorn und wurde vorab geladen,
        // waehrend der Browser die normale Staerke erst nach dem Stylesheet fand.
        $near = [];
        foreach ($handles as $handle) {
            $src = $srcs[$handle];
            if (!$src) continue;

            $path = '';
            if (str_starts_with($src, get_template_directory_uri())) {
                $path = get_template_directory() . substr($src, strlen(get_template_directory_uri()));
            } elseif (str_starts_with($src, content_url())) {
                $path = WP_CONTENT_DIR . substr($src, strlen(content_url()));
            }
            if (!$path || !is_readable($path)) continue;

            $css = file_get_contents($path);
            if ($css === false) continue;

            if (preg_match_all('/@font-face\s*{[^}]*?font-family\s*:\s*([\'"]?)([^;\'"]+)\1\s*;[^}]*?src\s*:\s*([^;]+);/is', $css, $m, PREG_SET_ORDER)) {
                $base = trailingslashit(dirname($src));
                foreach ($m as $blk) {
                    $family = trim($blk[2]);
                    // Nur die eigentliche Seitenschrift - die Alias-Familien (SiteFontBold ...) braucht der erste Bildschirm nicht.
                    if (preg_match('/^SiteFont./i', $family)) continue;
                    // Von den Icon-Schriften nur Material Icons (Buttons, Menue): "Bootstrap Icons" und die
                    // alte Familie "FontAwesome" nutzt das Theme nicht - vorab geladen waren das 120 kB je Seite umsonst.
                    if ($handle === 'icon_font-faces' && strcasecmp($family, 'Material Icons') !== 0) continue;
                    if (!preg_match('/url\((["\']?)([^)]+\.woff2[^)]*)\1\)/i', $blk[3], $u)) continue;
                    $url = $u[2];
                    if (str_starts_with($url, '//')) {
                        $url = 'https:' . $url;
                    } elseif (!preg_match('#^https?://#i', $url)) {
                        $url = $base . ltrim($url, './');
                    }
                    $url = preg_replace('#^https?:#i', '', $url);

                    $key    = strtolower($family);
                    $weight = preg_match('/font-weight\s*:\s*(\d{3}|normal|bold)/i', $blk[0], $w) ? (strtolower($w[1]) === 'bold' ? 700 : ((int) $w[1] ?: 400)) : 400;
                    $italic = (bool) preg_match('/font-style\s*:\s*(italic|oblique)/i', $blk[0]);
                    $dist   = abs($weight - 400) + ($italic ? 1000 : 0);
                    if (!isset($out[$key]) || $dist < $near[$key]) {
                        $out[$key]  = esc_url($url);
                        $near[$key] = $dist;
                    }
                }
            }
        }

        set_transient($cache_key, $out, DAY_IN_SECONDS);
    }

    $limit = 4;
    $i = 0;
    foreach ($out as $href) {
        echo '<link rel="preload" as="font" type="font/woff2" href="' . $href . '" crossorigin>' . "\n";
        if (++$i >= $limit) break;
    }
}, 5);

/*
 * Seitenwechsel: WordPress laedt verlinkte Seiten vor (Speculation Rules), von Haus aus erst
 * beim Druecken der Maustaste ("conservative"). Mit "moderate" beginnt das Vorladen schon, wenn
 * der Zeiger kurz auf einem Link ruht - der Wechsel wirkt dann fast sofort. Es bleibt beim
 * reinen Vorladen (prefetch): Skripte der Zielseite laufen erst nach dem Klick.
 * Abschalten oder aendern: Filter djs_speculation_eagerness ("" = Standard von WordPress).
 */
add_filter("wp_speculation_rules_configuration", function ($config) {
    $eagerness = (string) apply_filters("djs_speculation_eagerness", "moderate");
    if (!is_array($config) || $eagerness === "") {
        return $config;
    }
    $config["eagerness"] = $eagerness;
    return $config;
});
