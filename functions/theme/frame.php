<?php
/*
 * Created on   : Thu Nov 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : frame.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Seitenrahmen: Farbmodus, Header-Presets, Meta-Angaben, Body-Klassen.
 */
defined("ABSPATH") || exit;

/* -------------------------------------------------------------------------
 *  Farbmodus (daisyUI-Themes)
 * ---------------------------------------------------------------------- */

/**
 * Schema aus der Stil-Auswahl im Customizer: "dark" oder "light".
 * default.css und "#rrggbb" sind die dunklen Varianten, light.css und "rrggbb" die hellen.
 */
function djs_color_scheme(): string {
    return get_custom_stylesheet() === 'light.css' ? 'light' : 'dark';
}

/**
 * Aktiver Modus: "dark", "light" oder "auto" (folgt prefers-color-scheme).
 */
function djs_color_mode(): string {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    return $current_setup->get('color_mode') === 'auto' ? 'auto' : djs_color_scheme();
}

function djs_color_mode_toggle_enabled(): bool {
    return (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get('color_mode_toggle');
}

/**
 * data-theme fuer <html>. Im Modus "auto" bleibt das Attribut weg - daisyUI waehlt
 * dann per Media-Query zwischen hell (Standard) und dunkel (prefersdark).
 */
function djs_html_theme_attr(): void {
    $mode = djs_color_mode();
    if ($mode !== 'auto') {
        printf(' data-theme="wallstreet-%s"', esc_attr($mode));
    }
    printf(' data-color-default="%s"', esc_attr($mode));
    $domain = djs_prefs_cookie_domain();
    if ($domain !== '') {
        printf(' data-prefs-domain="%s"', esc_attr($domain));
    }
}

/**
 * Domain, unter der der Browser Schriftgroesse und Farbschema des Besuchers ablegt (Cookies
 * djs-font-size und djs-color-mode). Leer = nur fuer die aufgerufene Adresse. Laeuft dieselbe
 * Website unter mehreren Subdomains (Sprachfassungen wie en.example.org), nennt der Filter
 * djs_prefs_cookie_domain die gemeinsame Domain - dann gilt eine Einstellung in allen Fassungen.
 */
function djs_prefs_cookie_domain(): string {
    $domain = strtolower(trim((string) apply_filters('djs_prefs_cookie_domain', ''), ". \t\n\r"));
    return preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $domain) ? $domain : '';
}

/**
 * Fruehes Inline-Skript im <head>: markiert JS-Unterstuetzung und stellt die vom
 * Besucher gewaehlte Schriftgroesse bzw. Farbe vor dem ersten Rendern her (kein Springen,
 * kein Aufblitzen).
 */
function djs_head_prefs_script(): void {
    $color_toggle = djs_color_mode_toggle_enabled(); ?>
<script>
(function(d) {
    d.classList.add("js");
    // Einstellung des Besuchers: Cookie (gilt fuer alle Sprachfassungen), sonst der fruehere
    // Eintrag im Speicher der Adresse - theme.js uebertraegt ihn in das Cookie
    var p = function(name, old) {
        var c = document.cookie.match(new RegExp("(?:^|; )" + name + "=([^;]*)"));
        if (c) return decodeURIComponent(c[1]);
        try { return localStorage.getItem(old); } catch (e) { return null; }
    };
    try {
        var f = parseFloat(p("djs-font-size", "fontSize"));
        if (f >= 10 && f <= 30) d.style.fontSize = f + "px";
        <?php if ($color_toggle) { ?>
        var m = p("djs-color-mode", "djs-color-mode");
        if (m === "light" || m === "dark") d.setAttribute("data-theme", "wallstreet-" + m);
        else if (m === "auto") d.removeAttribute("data-theme");
        <?php } ?>
    } catch (e) {}
})(document.documentElement);
</script>
<?php }
add_action('wp_head', 'djs_head_prefs_script', 1);

/* -------------------------------------------------------------------------
 *  Header-Presets
 * ---------------------------------------------------------------------- */

/**
 * Die sechs Header-Varianten aus dem Customizer als Konfiguration statt als sechs
 * fast gleiche Template-Dateien.
 *
 *  layout  inline  = Logo und Menue in einer Zeile
 *          stacked = Logo-Zeile oben, Menueleiste darunter
 *  brand   Ausrichtung des Logos in der oberen Zeile (stacked)
 *  menu    Ausrichtung des Menues
 *  style   Hervorhebung der Menuepunkte (tab = Reiter in Themefarbe, text = nur Schrift)
 *  float   Header als schwebende, abgerundete Leiste
 */
function djs_header_preset(?int $preset = null): array {
    $presets = [
        // Werte wie die bisherigen header-1 ... header-6:
        // style "tab"  = aktiver Punkt als Reiter in Themefarbe ueber die volle Leistenhoehe,
        //       "text" = nur Schrift in Themefarbe; "slant" = schraeges Logofeld in Themefarbe
        1 => ['layout' => 'inline', 'brand' => 'start', 'menu' => 'end', 'style' => 'tab', 'float' => false, 'slant' => false],
        2 => ['layout' => 'inline', 'brand' => 'start', 'menu' => 'end', 'style' => 'tab', 'float' => false, 'slant' => false],
        3 => ['layout' => 'stacked', 'brand' => 'start', 'menu' => 'start', 'style' => 'text', 'float' => false, 'slant' => false],
        4 => ['layout' => 'stacked', 'brand' => 'center', 'menu' => 'start', 'style' => 'tab', 'float' => false, 'slant' => false],
        5 => ['layout' => 'inline', 'brand' => 'start', 'menu' => 'end', 'style' => 'tab', 'float' => false, 'slant' => true],
        6 => ['layout' => 'stacked', 'brand' => 'center', 'menu' => 'center', 'style' => 'tab', 'float' => false, 'slant' => false],
    ];

    if ($preset === null) {
        $preset = absint(DJS_Wallstreet_Pro_Theme_Setup::instance()->get('header_presets_stlyle'));
    }
    $preset = isset($presets[$preset]) ? $preset : 1;

    return ['id' => $preset] + $presets[$preset];
}

/**
 * Suchvariante: "overlay" (Vollbild, Customizer "Toogle"), "dropdown" (Pop-up)
 * oder "" (Suche deaktiviert).
 */
function djs_header_search_mode(): string {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    if (!$current_setup->get('enable_search_btn')) {
        return '';
    }
    return $current_setup->get('search_effect_style_setting') === 'toogle' ? 'overlay' : 'dropdown';
}

/**
 * Kontextmenue (Rechtsklick), Customizer "Enable Contextmenu": "on" erlaubt, "images" nur auf
 * Bildern gesperrt, "page" auf der ganzen Seite gesperrt. Die fruehere Checkbox kannte nur an
 * und aus - ihr gespeicherter Wert gilt weiter (aus = ganze Seite).
 */
function djs_context_menu_mode(): string {
    $value = DJS_Wallstreet_Pro_Theme_Setup::instance()->get("contextmenu_enabled");
    if ($value === "images" || $value === "page") {
        return $value;
    }
    // "0" und "" (Checkbox aus) sind in PHP schon falsch
    return $value ? "on" : "page";
}

/**
 * Laeuft ein SEO-Plugin, schreibt es Beschreibung und Canonical selbst - das Theme laesst seine
 * dann weg, sonst stuenden beide doppelt im <head>. Filter: djs_seo_plugin_active.
 */
function djs_seo_plugin_active(): bool {
    $active = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')
        || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION') || defined('SLIM_SEO_VER');
    return (bool) apply_filters('djs_seo_plugin_active', $active);
}

/** Meta-Beschreibung und Schlagwoerter im <head> - jeweils nur, wenn es etwas Eigenes zu sagen gibt. */
function djs_head_meta(): void {
    if (djs_seo_plugin_active()) {
        return;
    }
    $description = djs_meta_description();
    if ($description !== '') {
        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    }
    $keywords = djs_meta_keywords();
    if ($keywords !== '') {
        echo '    <meta name="keywords" content="' . esc_attr($keywords) . '">' . "\n";
    }
}

/**
 * fetchpriority fuer das grosse Bild eines Inhalts (Beitragsbild oben): "high" nur, wenn kein
 * Bannerbild darueber steht - mehrere Bilder mit "high" heben den Hinweis gegenseitig auf.
 */
function djs_lead_priority(): string {
    return DJS_Context::get("banner_image") ? "auto" : "high";
}

/**
 * Wert aus der Adresse (?name=...) als Text. Ein Feld (?name[]=...) gibt "" - die
 * Bereinigungsfunktionen von WordPress werfen bei einem Array einen Fehler (HTTP 500).
 */
function djs_request_text(string $name, bool $post = false): string {
    $value = ($post ? $_POST : $_GET)[$name] ?? '';
    return is_string($value) ? wp_unslash($value) : '';
}

/* -------------------------------------------------------------------------
 *  Meta-Angaben im <head>
 * ---------------------------------------------------------------------- */

/**
 * Kuerzt eine Beschreibung auf $max Zeichen - an einer Wortgrenze, nicht mitten im Wort.
 */
function djs_trim_description(string $text, int $max = 155): string {
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut   = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');
    $cut   = $space !== false && $space > $max / 2 ? mb_substr($cut, 0, $space) : $cut;
    return rtrim($cut, ' ,;:–-(') . '…';
}

/**
 * Beschreibung eines Archivs (Kategorie, Schlagwort, Datum, Inhaltstyp): die gepflegte Beschreibung,
 * sonst Art und Name, die Zahl der Eintraege und die Titel der neuesten - so hat jedes Archiv und
 * jede seiner Folgeseiten einen eigenen Text statt "Kategorie: Wissen".
 */
function djs_archive_description(): string {
    if (!is_archive()) {
        return '';
    }
    $wp_query = djs_main_query();
    $paged = max(1, (int) get_query_var('paged'));
    /* translators: %d: number of the page of an archive */
    $page  = $paged > 1 ? ' – ' . sprintf(__('Page %d', 'djs-wallstreet-pro'), $paged) : '';
    $plain = static fn(string $text): string => html_entity_decode(wp_strip_all_tags($text, true), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $description = trim($plain((string) get_the_archive_description()));
    if ($description !== '') {
        return djs_trim_description($description . $page);
    }
    $label  = trim($plain((string) get_the_archive_title())) . $page;
    $titles = [];
    foreach (array_slice($wp_query->posts ?? [], 0, 3) as $post) {
        $titles[] = $plain(get_the_title($post));
    }
    $titles = array_filter($titles);
    if (!$titles) {
        return $label;
    }
    $found = (int) $wp_query->found_posts;
    /* translators: 1: kind and name of the archive ("Category: Knowledge"), 2: number of entries, 3: titles of the newest entries */
    $text = _n('%1$s – %2$s entry, most recent: %3$s', '%1$s – %2$s entries, most recent: %3$s', $found, 'djs-wallstreet-pro');
    return djs_trim_description(sprintf($text, $label, number_format_i18n($found), implode(', ', $titles)));
}

/**
 * Canonical-Adresse fuer alles, was keine Einzelseite ist (dort setzt WordPress sie selbst):
 * Startseite, Blog, Kategorie, Schlagwort, Datum, Autor, Inhaltstyp - jeweils mit der Folgeseite.
 * Leer fuer Suche, Fehlerseite und die Uebersicht der Tools (eigene Regel in tools.php).
 */
function djs_archive_canonical(): string {
    if (is_singular() || is_search() || is_404() || (function_exists('djs_is_tool_overview') && djs_is_tool_overview())) {
        return '';
    }
    $url = '';
    if (is_front_page()) {
        $url = home_url('/');
    } elseif (is_home()) {
        $url = (string) get_permalink((int) get_option('page_for_posts'));
    } elseif (is_category() || is_tag() || is_tax()) {
        $link = get_term_link(get_queried_object());
        $url  = is_string($link) ? $link : '';
    } elseif (is_post_type_archive()) {
        $type = get_query_var('post_type');
        $url  = (string) get_post_type_archive_link(is_array($type) ? reset($type) : $type);
    } elseif (is_author()) {
        $url = get_author_posts_url((int) get_queried_object_id());
    } elseif (is_day()) {
        $url = get_day_link((int) get_query_var('year'), (int) get_query_var('monthnum'), (int) get_query_var('day'));
    } elseif (is_month()) {
        $url = get_month_link((int) get_query_var('year'), (int) get_query_var('monthnum'));
    } elseif (is_year()) {
        $url = get_year_link((int) get_query_var('year'));
    }
    if ($url === '') {
        return '';
    }
    $paged = (int) get_query_var('paged');
    if ($paged > 1) {
        $url = get_option('permalink_structure') !== ''
            ? trailingslashit($url) . user_trailingslashit('page/' . $paged, 'paged')
            : add_query_arg('paged', $paged, $url);
    }
    return $url;
}

add_action('wp_head', static function (): void {
    $url = djs_seo_plugin_active() ? '' : djs_archive_canonical();
    if ($url !== '') {
        echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
    }
}, 5);

// Seiten mit Beitragsliste (Blog-Templates) blaettern ueber /page/2/ - WordPress nennt als Canonical
// einer Seite aber immer ihre erste. Jede Folgeseite verweist deshalb auf sich selbst.
add_filter('get_canonical_url', static function ($url, $post) {
    $paged = (int) get_query_var('paged');
    if ($paged > 1 && is_page() && $post instanceof WP_Post && $post->ID === get_queried_object_id()) {
        return get_option('permalink_structure') !== ''
            ? trailingslashit(get_permalink($post)) . user_trailingslashit('page/' . $paged, 'paged')
            : add_query_arg('paged', $paged, get_permalink($post));
    }
    return $url;
}, 10, 2);

// Datumsarchive wiederholen nur, was Kategorien und Schlagwoerter schon zeigen: nicht in den Index,
// den Links darin aber folgen (wie bei der Suche).
add_filter('wp_robots', static function (array $robots): array {
    if (is_date()) {
        unset($robots['index']);
        $robots['noindex'] = true;
        $robots['follow']  = true;
    }
    return $robots;
});

function djs_meta_description(): string {
    // Toolbox, Databox und ihre Bereiche: die gepflegte Einleitung statt "Archiv: Tools"
    $overview = function_exists('djs_tool_overview_description') ? djs_tool_overview_description() : '';
    if ($overview !== '') {
        return $overview;
    }
    if (is_singular()) {
        $post_id     = get_queried_object_id();
        $description = get_post_meta($post_id, 'page_description', true);
        if (empty($description) && is_single()) {
            $description = wp_strip_all_tags(get_the_excerpt($post_id), true);
            if (empty($description)) {
                // Beitrag ohne Fliesstext (nur Bilder, Video, Liste): Titel und seine Themen statt des blossen Titels
                $description = get_the_title($post_id);
                $topics      = [];
                foreach (['category', 'post_tag'] as $taxonomy) {
                    $terms = is_object_in_taxonomy(get_post_type($post_id), $taxonomy) ? get_the_terms($post_id, $taxonomy) : false;
                    foreach (is_array($terms) ? $terms : [] as $term) {
                        $topics[] = $term->name;
                    }
                }
                $topics = array_slice(array_values(array_unique($topics)), 0, 6);
                if ($topics) {
                    $description .= ' – ' . implode(', ', $topics);
                }
            }
            // Textauszuege tragen HTML-Kuerzel (&ouml;) - als Text ausgeben, gekuerzt wird an einer Wortgrenze
            return djs_trim_description(html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if (!empty($description)) {
            return get_bloginfo('name') . ' - ' . wp_strip_all_tags($description);
        }
        // Seite ohne eigenes Feld: der Anfang ihres Inhalts statt "Name - Untertitel" auf jeder Seite
        if (!is_front_page()) {
            $description = djs_trim_description(html_entity_decode(wp_strip_all_tags(get_the_excerpt($post_id), true), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($description !== '') {
                return $description;
            }
        }
    } elseif (is_search() || is_404()) {
        // nichts Eigenes zu sagen - keine Beschreibung ist besser als auf jeder Seite dieselbe
        return '';
    } elseif (is_archive()) {
        $description = djs_archive_description();
        if ($description !== '') {
            return $description;
        }
    }

    // Startseite: eigener Text aus dem Customizer. Eine statische Startseite mit "page_description" hat oben Vorrang.
    $description = djs_home_meta_description();
    if ($description !== '') {
        return $description;
    }

    // "Name - Untertitel" nur dort, wo er passt (Startseite, Beitragsseite) - nicht als gleiche
    // Beschreibung auf jeder Seite ohne eigenen Text
    return is_front_page() || is_home() ? get_bloginfo('name') . ' - ' . get_bloginfo('description') : '';
}

/**
 * Meta-Beschreibung der Startseite aus dem Customizer, auf 155 Zeichen gekürzt.
 * Leer, wenn nicht die Startseite angezeigt wird oder kein Text hinterlegt ist.
 */
function djs_home_meta_description(): string {
    if (!is_front_page()) {
        return '';
    }
    $description = trim(wp_strip_all_tags((string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get('home_meta_description'), true));
    return $description !== '' ? wp_html_excerpt($description, 155, '…') : '';
}

/* -------------------------------------------------------------------------
 *  Bilder ohne Alternativtext
 * ---------------------------------------------------------------------- */

/*
 * Ein Bild ohne Alternativtext sagt Suchmaschinen und Screenreadern nichts. Wo keiner gepflegt
 * ist, setzt das Theme einen ein: beim grossen Beitragsbild den Titel des Beitrags, bei Bildern
 * im Inhalt den Alternativtext aus der Mediathek (er fehlt im Inhalt, wenn er erst spaeter
 * nachgetragen wurde), sonst "Titel – Bild 3". Ein von Hand gesetzter Text bleibt immer stehen.
 * Kacheln der Uebersichten sind ausgenommen: Dort steht der Titel direkt neben dem Bild.
 * Abschalten: Filter djs_auto_image_alt.
 */
add_filter('wp_get_attachment_image_attributes', static function ($attr) {
    if (is_array($attr) && trim((string) ($attr['alt'] ?? '')) === '' && str_contains(' ' . ($attr['class'] ?? '') . ' ', ' entry__img ')
        && apply_filters('djs_auto_image_alt', true, 'thumbnail')) {
        $attr['alt'] = wp_strip_all_tags(get_the_title());
    }
    return $attr;
});

add_filter('the_content', static function ($content) {
    if (!is_string($content) || !is_singular() || !in_the_loop() || !is_main_query() || !str_contains($content, '<img') || !apply_filters('djs_auto_image_alt', true, 'content')) {
        return $content;
    }
    $title = wp_strip_all_tags(get_the_title());
    $count = 0;
    return (string) preg_replace_callback('/<img\b[^>]*>/i', static function (array $match) use ($title, &$count): string {
        $tag = $match[0];
        $count++;
        if (preg_match('/\salt=(["\'])\s*[^"\'\s]/i', $tag) || preg_match('/\b(wp-smiley|emoji)\b|aria-hidden=|role=["\']presentation/i', $tag) || preg_match('/\swidth=["\']?1["\'\s>]/i', $tag)) {
            return $tag;
        }
        $alt = preg_match('/\bwp-image-(\d+)\b/', $tag, $id) ? trim((string) get_post_meta((int) $id[1], '_wp_attachment_image_alt', true)) : '';
        if ($alt === '') {
            if ($title === '') {
                return $tag;
            }
            /* translators: 1: title of the post, 2: number of the image within the post */
            $alt = sprintf(__('%1$s – image %2$d', 'djs-wallstreet-pro'), $title, $count);
        }
        $tag = (string) preg_replace('/\salt=(["\'])\s*\1/i', '', $tag);
        return (string) preg_replace('/<img\b/i', '<img alt="' . esc_attr($alt) . '"', $tag, 1);
    }, $content);
}, 20);

/* -------------------------------------------------------------------------
 *  Seitentitel des Autorenarchivs
 * ---------------------------------------------------------------------- */

/*
 * WordPress nimmt als Titel den blossen Namen des Autors und haengt den Namen der Website an.
 * Heissen beide gleich (persoenliche Website), stand der Name doppelt da. Der Titel sagt jetzt,
 * was die Seite zeigt ("Beitraege von ..."), und der Name der Website entfaellt, wenn er nur den
 * Autor wiederholt.
 */
add_filter('document_title_parts', static function (array $parts): array {
    if (!is_author()) {
        return $parts;
    }
    $author = get_queried_object();
    $name   = $author instanceof WP_User ? trim((string) $author->display_name) : '';
    if ($name === '') {
        return $parts;
    }
    /* translators: %s: name of the author */
    $parts['title'] = sprintf(__('Posts by %s', 'djs-wallstreet-pro'), $name);
    if (isset($parts['site']) && mb_strtolower(trim((string) $parts['site'])) === mb_strtolower($name)) {
        unset($parts['site']);
    }
    return $parts;
});

/* -------------------------------------------------------------------------
 *  Nicht gefundene Adressen: Fehlerseite statt Umleitung auf die Startseite
 * ---------------------------------------------------------------------- */

/*
 * In einem Netzwerk mit der Konstante NOBLOGREDIRECT (wp-config.php) schickt WordPress nicht nur
 * Aufrufe unbekannter Unterseiten des Netzwerks dorthin, sondern auf der Hauptseite auch jede
 * nicht gefundene Adresse (maybe_redirect_404). Besucher landen dann kommentarlos auf der
 * Startseite, Suchmaschinen sehen statt "404 - gibt es nicht" eine Umleitung und behalten tote
 * Adressen im Index ("Soft 404"). Ausserdem kam die Umleitung den eigenen Weiterleitungen fuer
 * umgezogene Inhalte zuvor (Tools: Post-Types-Plugin).
 * Der Filter betrifft nur diese 404-Umleitung; unbekannte Unterseiten des Netzwerks gehen
 * weiter an NOBLOGREDIRECT.
 */
add_filter('blog_redirect_404', '__return_false');

/* -------------------------------------------------------------------------
 *  Kategorien: nur unter ihrer eigentlichen Adresse
 * ---------------------------------------------------------------------- */

/*
 * Steht die Kategorie in der Adresse der Beitraege (/%category%/%postname%/), zeigt WordPress eine
 * Kategorie auch unter der Kurzform /wissen/ - zusaetzlich zur eigentlichen Adresse mit dem
 * Kategorie-Praefix (/kategorie/wissen/). Die Kurzform ist eine Dublette, und ihre Blaetterlinks
 * (/wissen/page/2/) fuehren ins Leere, weil WordPress darin einen Beitrag namens "page" sucht.
 * Sie leitet deshalb dauerhaft auf die eigentliche Adresse um.
 */
add_action('template_redirect', static function (): void {
    if (!is_category() || is_feed() || is_preview() || get_option('permalink_structure') === '') {
        return;
    }
    $term = get_queried_object();
    $link = $term instanceof WP_Term ? get_category_link($term) : '';
    if (!is_string($link) || $link === '') {
        return;
    }
    $paged = (int) get_query_var('paged');
    if ($paged > 1) {
        $link = trailingslashit($link) . user_trailingslashit('page/' . $paged, 'paged');
    }
    $path = static fn(string $url): string => trim(rawurldecode((string) wp_parse_url($url, PHP_URL_PATH)), '/');
    $here = $path((string) wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
    // Nur die Kurzform umleiten: Adressen mit ?cat= und abweichender Schreibweise richtet WordPress selbst.
    // Mehrsprachigkeit: Die Adresse der Sprachfassung traegt ein Sprachkuerzel, der Aufruf hier nicht mehr.
    $plain = function_exists('djs_ml_url') && function_exists('djs_ml_default') ? djs_ml_url($link, djs_ml_default()) : $link;
    if ($here === '' || $here === $path($link) || $here === $path($plain) || str_contains((string) ($_SERVER['REQUEST_URI'] ?? ''), '?')) {
        return;
    }
    wp_safe_redirect($link, 301, 'DJS-Wallstreet-Pro');
    exit;
});

/*
 * Beitraege, deren Name eine Zahl ist, in einer Unterkategorie: /video/filme/42/ liest WordPress als
 * Seite 42 eines Beitrags "filme" und findet nichts. Gibt es diesen Beitrag nicht, wohl aber die
 * Kategorie und einen Beitrag mit der Zahl als Namen, ist der gemeint.
 */
add_filter('request', static function ($vars) {
    if (!is_array($vars) || is_admin() || empty($vars['category_name']) || empty($vars['name']) || empty($vars['page']) || isset($vars['post_type'])) {
        return $vars;
    }
    $parent = (string) $vars['name'];
    $number = trim((string) $vars['page'], '/');
    if (!ctype_digit($number) || get_page_by_path($parent, OBJECT, 'post') || !get_term_by('slug', $parent, 'category')) {
        return $vars;
    }
    $post = get_page_by_path($number, OBJECT, 'post');
    if ($post instanceof WP_Post && $post->post_status === 'publish') {
        $vars['category_name'] .= '/' . $parent;
        $vars['name'] = $number;
        $vars['page'] = '';
    }
    return $vars;
});

/* -------------------------------------------------------------------------
 *  Open Graph (Plugins "OG" und Jetpack)
 * ---------------------------------------------------------------------- */

// Beide Plugins schreiben og:-Angaben in den <head>. Ist "OG" aktiv, schweigt Jetpack, sonst stehen sie doppelt da.
add_filter('jetpack_enable_open_graph', function ($enabled) {
    return class_exists('iWorks_OpenGraph') ? false : $enabled;
}, 100);

/** Beschreibung fuer geteilte Links, wo das Theme eine eigene hat: Startseite, Toolbox/Databox. */
function djs_og_own_description(): string {
    $description = djs_home_meta_description();
    if ($description === '' && function_exists('djs_tool_overview_description')) {
        $description = djs_tool_overview_description();
    }
    if ($description === '') {
        $description = djs_archive_description();
    }
    return $description;
}

// og:description und twitter:description der Startseite folgen der Meta-Beschreibung aus dem Customizer,
// die der Toolbox und Databox ihrer Einleitung.
function djs_og_home_description($tags) {
    $description = djs_og_own_description();
    if ($description !== '' && is_array($tags)) {
        $tags['description'] = $description;
    }
    return $tags;
}
add_filter('og_og_array', 'djs_og_home_description');
add_filter('og_twitter_array', 'djs_og_home_description');

add_filter('jetpack_open_graph_tags', function ($tags) {
    $description = djs_og_own_description();
    if ($description !== '' && is_array($tags)) {
        $tags['og:description'] = $description;
    }
    return $tags;
});

function djs_meta_keywords(): string {
    // Tool: seine Suchbegriffe und sein Bereich statt "Blog"
    if (function_exists('djs_is_tool_single') && djs_is_tool_single()) {
        $post_id  = get_queried_object_id();
        $keywords = array_map('trim', explode(',', wp_strip_all_tags((string) get_post_meta($post_id, '_djs_tool_keywords', true))));
        foreach (djs_tools_area_path($post_id) as $area) {
            $keywords[] = (string) $area['name'];
        }
        $keywords = array_values(array_unique(array_filter($keywords)));
        if ($keywords) {
            return html_entity_decode(implode(', ', $keywords), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }
    // Nur echte Schlagwoerter - das fruehere feste "Blog" auf jeder Seite sagte nichts
    $keywords = [];
    if (is_singular()) {
        $tags = get_the_tags(get_queried_object_id());
        if (!empty($tags) && !is_wp_error($tags)) {
            foreach ($tags as $tag) {
                $keywords[] = wp_strip_all_tags($tag->name);
            }
        }
    }
    return implode(', ', $keywords);
}

/* -------------------------------------------------------------------------
 *  Festes Hintergrundbild als eigene Ebene
 * ---------------------------------------------------------------------- */

/**
 * Liegt ein Hintergrundbild fest hinter der Seite (Customizer > Hintergrundbild, ohne "Mit Seite
 * scrollen")? Dann malt es die Ebene .page-backdrop statt des body. background-attachment: fixed
 * kennt Safari auf iPhone und iPad nicht: Das Bild lief dort mit der Seite mit und wurde bei
 * "cover" auf die ganze Seitenhoehe aufgezogen - zu sehen war ein unscharfer Ausschnitt.
 * Eine feste Ebene verhaelt sich in jedem Browser gleich.
 */
function djs_background_is_fixed(): bool {
    return (bool) get_background_image()
        && get_theme_mod('background_attachment', get_theme_support('custom-background', 'default-attachment')) === 'fixed';
}

/**
 * Hintergrund im <head> (wp-head-callback von custom-background). Mit festem Bild steht am body
 * nur die Farbe - Bild, Groesse und Lage traegt die Ebene (djs_root_inline_css). Die Ausgabe
 * bleibt die von WordPress, ihr wird fuer diesen Aufruf nur das Bild vorenthalten.
 */
function djs_custom_background_cb(): void {
    if (!djs_background_is_fixed()) {
        _custom_background_cb();
        return;
    }
    add_filter('theme_mod_background_image', '__return_empty_string', PHP_INT_MAX);
    _custom_background_cb();
    remove_filter('theme_mod_background_image', '__return_empty_string', PHP_INT_MAX);
}

add_action('wp_body_open', static function (): void {
    if (djs_background_is_fixed()) {
        echo '<div class="page-backdrop" aria-hidden="true"></div>';
    }
}, 1);

/* -------------------------------------------------------------------------
 *  Body-Klassen aus den Customizer-Schaltern
 * ---------------------------------------------------------------------- */

/**
 * Klassen der eingeschalteten Customizer-Optionen (Option => Klasse). Die Website setzt sie ans
 * <body>, der Block-Editor die fuer den Inhalt wichtigen ans <html> seines Rahmens (editor.php).
 */
function djs_option_classes(): array {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $options       = [
        'fixedheader_enabled'        => 'fixed_Header',
        'fixedfooter_enabled'        => 'fixed_Footer',
        'a_underlined'               => 'a_underlined',
        'scrollbar_always_enabled'   => 'scrollbar-always',
        'a_mark_targets'             => 'a_mark_targets',
        'parallaxbackground_enabled' => 'parallax-background',
        'addframe'                   => 'has-frame',
        'bigborder'                  => 'has-bigborder',
    ];

    $classes = array_values(array_filter($options, static fn(string $option): bool => (bool) $current_setup->get($option), ARRAY_FILTER_USE_KEY));

    // Akzentstil: eine Auswahl, kein Schalter
    return array_merge($classes, djs_accent_classes(djs_accent_style()));
}

add_filter('body_class', static function (array $classes): array {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $preset        = djs_header_preset();

    $classes[] = 'header-preset-' . $preset['id'];

    if ($current_setup->get('breadcrumbposition') != 0 || $current_setup->get('contentposition') != 0) {
        $classes[] = 'custom-positions';
    }
    $classes = array_merge($classes, djs_option_classes());
    if (djs_background_is_fixed()) {
        $classes[] = 'fixed-background';
    }
    if (function_exists('is_denied_specialtemplate') && is_denied_specialtemplate()) {
        $classes[] = 'denied_template_loaded';
    }

    return $classes;
});

/**
 * Inline-Abstaende fuer die Optionen "Breadcrumb-/Inhaltsposition" (Pixel, auch negativ).
 */
function djs_position_vars(): string {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    return sprintf(
        ':root{--breadcrumb-offset:%dpx;--content-offset:%dpx;}',
        intval($current_setup->get('breadcrumbposition')),
        intval($current_setup->get('contentposition'))
    );
}