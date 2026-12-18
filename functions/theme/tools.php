<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tools.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Toolbox / Databox: Helfer fuer den Inhaltstyp "Tool" des Post-Types-Plugins.
 * Die Daten (Katalog, auf Wunsch ueber alle Seiten des Netzwerks) liefert das Plugin;
 * ohne Plugin oder mit einer aelteren Plugin-Version bleibt hier alles still.
 */
defined("ABSPATH") || exit;

function djs_tools_available(): bool {
    return defined('TOOL_POST_TYPE') && function_exists('djs_tools_catalog');
}

// Den Hinweis "ohne Gewaehr" setzt das Theme als eigene Kachel unter das Tool
// (template-parts/tool/single.php) - das Plugin haengt ihn dann nicht mehr an den Inhalt.
add_filter('djs_tool_notice_in_content', '__return_false');

function djs_is_tool_single(): bool {
    return djs_tools_available() && is_singular(TOOL_POST_TYPE);
}

/** Uebersicht der Tools: Archiv des Inhaltstyps oder eines Bereichs. */
function djs_is_tool_overview(): bool {
    return djs_tools_available() && (is_post_type_archive(TOOL_POST_TYPE) || is_tax(TOOL_TAXONOMY));
}

/** Art, die die aktuelle Uebersicht zeigt (Rechner oder Tabellen). */
function djs_tool_view_kind(): string {
    return get_query_var(DJS_TOOL_KIND_VAR) === DJS_TOOL_KIND_DATA ? DJS_TOOL_KIND_DATA : DJS_TOOL_KIND_TOOL;
}

function djs_tool_overview_title(string $kind): string {
    $title = (string) djs_pt()?->get($kind === DJS_TOOL_KIND_DATA ? 'tool_data_title' : 'tool_archive_title');
    if ($title !== '') {
        return $title;
    }
    return $kind === DJS_TOOL_KIND_DATA ? __('Databox', 'djs-wallstreet-pro') : __('Toolbox', 'djs-wallstreet-pro');
}

/**
 * Titel fuer das Seitenbanner der Uebersicht. In der Darstellung "hub" nennt er in der Ansicht
 * eines Bereichs auch diesen ("Toolbox – Netzwerk") - die Flaeche darunter hat dann keine eigene
 * Ueberschrift.
 */
function djs_tool_overview_heading(): string {
    $area = djs_tool_hub_area();
    if ($area) {
        return djs_tool_overview_title(djs_tool_view_kind()) . ' – ' . $area['name'];
    }
    if (djs_tool_hub_view() === 'new') {
        return djs_tool_overview_title(djs_tool_view_kind()) . ' – ' . _x('New', 'newest tools', 'djs-wallstreet-pro');
    }
    return is_tax() ? (string) single_term_title('', false) : djs_tool_overview_title(djs_tool_view_kind());
}

/**
 * Der Bereich, den die Uebersicht (Archiv) in der Darstellung "hub" gerade allein zeigt
 * (?tab=<Bereich> oder die Seite eines Bereichs) - sonst null. icon: sein Symbol (Tools > Bereiche,
 * ab Post-Types 1.26.0), "" ohne eigenes.
 *
 * @return array{slug: string, name: string, icon: string}|null
 */
function djs_tool_hub_area(): ?array {
    static $area = false;
    if ($area !== false) {
        return $area;
    }
    $area = null;
    if (!did_action('wp')) {
        $area = false;
        return null;
    }
    if (djs_is_tool_overview() && djs_tool_overview_style(djs_tool_view_kind()) === 'hub') {
        $tab   = djs_tool_requested_tab();
        $areas = $tab !== '' ? djs_tools_by_area(djs_tools_of_kind(djs_tools_catalog(), djs_tool_view_kind())) : [];
        if (isset($areas[$tab])) {
            $area = ['slug' => (string) $areas[$tab]['slug'], 'name' => (string) $areas[$tab]['name'], 'icon' => (string) ($areas[$tab]['icon'] ?? '')];
        }
    }
    return $area;
}

/**
 * Die neuesten Tools einer Art, das juengste zuerst - hoechstens $limit (0: der Standard, 100,
 * Filter djs_tool_newest_limit). Braucht den Zeitpunkt der Veroeffentlichung im Katalog
 * (Post-Types-Plugin 1.21.0 oder neuer); ohne ihn ist die Liste leer und die Ansicht "Neu" entfaellt.
 *
 * @return array<int, array<string, mixed>>
 */
function djs_tool_newest(string $kind, int $limit = 0): array {
    static $cache = [];
    if (!isset($cache[$kind])) {
        $tools = array_values(array_filter(djs_tools_of_kind(djs_tools_catalog(), $kind), static fn(array $tool): bool => (int) ($tool['date'] ?? 0) > 0));
        // usort ist stabil: bei gleichem Zeitpunkt bleibt die Reihenfolge des Katalogs
        usort($tools, static fn(array $a, array $b): int => (int) $b['date'] <=> (int) $a['date']);
        $cache[$kind] = array_slice($tools, 0, max(1, (int) apply_filters('djs_tool_newest_limit', 100, $kind)));
    }
    return $limit > 0 ? array_slice($cache[$kind], 0, $limit) : $cache[$kind];
}

/**
 * Sonderansicht der Uebersicht (Archiv) in der Darstellung "hub": "new" fuer die neuesten Tools
 * (?view=new) - sonst leer. Die Ansicht eines Bereichs (?tab=) geht vor.
 */
function djs_tool_hub_view(): string {
    static $view = null;
    if ($view !== null) {
        return $view;
    }
    if (!did_action('wp')) {
        return '';
    }
    $view = '';
    if (djs_tools_available() && is_post_type_archive(TOOL_POST_TYPE) && ($_GET['view'] ?? '') === 'new'
        && djs_tool_overview_style(djs_tool_view_kind()) === 'hub' && !djs_tool_hub_area() && djs_tool_newest(djs_tool_view_kind())) {
        $view = 'new';
    }
    return $view;
}

/** Vorbelegter Reiter: ?tab=, sonst auf einer Bereichsseite deren oberster Bereich. */
function djs_tool_requested_tab(): string {
    $tab = sanitize_title(djs_request_text('tab'));
    if ($tab !== '' || !is_tax(TOOL_TAXONOMY)) {
        return $tab;
    }
    $term = get_queried_object();
    if (!$term instanceof WP_Term) {
        return '';
    }
    $ancestors = get_ancestors($term->term_id, TOOL_TAXONOMY, 'taxonomy');
    $top       = $ancestors ? get_term((int) end($ancestors), TOOL_TAXONOMY) : $term;
    return $top instanceof WP_Term ? rawurldecode($top->slug) : '';
}

/** Domain eines Links, wenn er auf eine andere Seite fuehrt (steht dann hinter dem Link). */
function djs_tool_link_host(string $url): string {
    static $own = null;
    $own ??= strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    $host  = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    return $host !== '' && $host !== $own ? (string) preg_replace('/^www\./', '', $host) : '';
}

/**
 * Station "Toolbox" (oder Databox, mit $area ein Bereich darin) fuer die Brotkruemel eines Tools.
 * In einem Netzwerk ist das die gemeinsame Toolbox der Hauptseite, sobald diese die Tools aller
 * Seiten zeigt (djs_tools_hub im Post-Types-Plugin; je Seite abschaltbar unter Toolbox >
 * Einstellungen > Netzwerk) - sonst die Uebersicht der eigenen Seite.
 *
 * @return array{label:string, url:string}
 */
function djs_tool_box_crumb(string $kind, string $area = '', string $area_name = ''): array {
    $hub_url = function_exists('djs_tools_hub_url') ? djs_tools_hub_url($kind, $area) : '';
    if ($hub_url !== '') {
        $title = djs_tools_hub_title($kind);
        $title = $title !== '' ? $title : ($kind === DJS_TOOL_KIND_DATA ? __('Databox', 'djs-wallstreet-pro') : __('Toolbox', 'djs-wallstreet-pro'));
    } else {
        $title = djs_tool_overview_title($kind);
    }
    return [
        'label' => esc_html($area !== '' ? $area_name : $title),
        'url'   => $hub_url !== '' ? $hub_url : djs_tool_archive_url($kind, $area),
    ];
}

/* Brotkruemel: Start > Toolbox > Bereich > Tool */
add_filter('djs_breadcrumb_trail', static function (array $trail): array {
    if (!djs_tools_available() || !$trail) {
        return $trail;
    }

    if (is_singular(TOOL_POST_TYPE)) {
        $post_id = get_queried_object_id();
        $kind    = djs_tool_kind($post_id);
        $out     = [$trail[0], djs_tool_box_crumb($kind)];
        $path    = djs_tools_area_path($post_id);
        if ($path) {
            $out[] = djs_tool_box_crumb($kind, (string) $path[0]['slug'], (string) $path[0]['name']);
        }
        $out[] = ['label' => esc_html(get_the_title($post_id))];
        return $out;
    }

    if (is_tax(TOOL_TAXONOMY)) {
        $out  = [$trail[0], ['label' => esc_html(djs_tool_overview_title(DJS_TOOL_KIND_TOOL)), 'url' => djs_tool_archive_url()]];
        $term = get_queried_object();
        // Seite eines Unterbereichs: die Bereiche darueber als Zwischenstufen (Start > Toolbox > Netzwerk > IPv4)
        if ($term instanceof WP_Term) {
            foreach (array_reverse(get_ancestors($term->term_id, TOOL_TAXONOMY, 'taxonomy')) as $id) {
                $parent = get_term((int) $id, TOOL_TAXONOMY);
                $link   = $parent instanceof WP_Term ? get_term_link($parent) : null;
                if (is_string($link)) {
                    $out[] = ['label' => esc_html($parent->name), 'url' => $link];
                }
            }
        }
        $out[] = ['label' => esc_html((string) single_term_title('', false))];
        return $out;
    }

    if (is_post_type_archive(TOOL_POST_TYPE)) {
        $kind = djs_tool_view_kind();
        $area = djs_tool_hub_area();
        // Darstellung "hub", Ansicht eines Bereichs: Start > Toolbox > Bereich
        if ($area) {
            return [$trail[0], ['label' => esc_html(djs_tool_overview_title($kind)), 'url' => djs_tool_archive_url($kind)], ['label' => esc_html($area['name'])]];
        }
        // Darstellung "hub", die neuesten Tools: Start > Toolbox > Neu (100)
        if (djs_tool_hub_view() === 'new') {
            $label = esc_html(_x('New', 'newest tools', 'djs-wallstreet-pro')) . ' (' . esc_html(number_format_i18n(count(djs_tool_newest($kind)))) . ')';
            return [$trail[0], ['label' => esc_html(djs_tool_overview_title($kind)), 'url' => djs_tool_archive_url($kind)], ['label' => $label]];
        }
        // Darstellung "hub", Startansicht: sie zeigt die Bereiche - Start > Toolbox > Bereiche (14) · Tools (882).
        // Mit nur einem Bereich zeigt sie gleich dessen Tools - dann nur Start > Toolbox > Tools (12)
        if (djs_tool_overview_style(djs_tool_view_kind()) === 'hub') {
            $tools = djs_tools_of_kind(djs_tools_catalog(), $kind);
            $areas = count(djs_tools_by_area($tools));
            $label = ($areas === 1 ? '' : esc_html__('Areas', 'djs-wallstreet-pro') . ' (' . esc_html(number_format_i18n($areas)) . ') · ')
                . esc_html($kind === DJS_TOOL_KIND_DATA ? __('Tables', 'djs-wallstreet-pro') : __('Tools', 'djs-wallstreet-pro')) . ' (' . esc_html(number_format_i18n(count($tools))) . ')';
            return [$trail[0], ['label' => esc_html(djs_tool_overview_title($kind)), 'url' => djs_tool_archive_url($kind)], ['label' => $label]];
        }
        return [$trail[0], ['label' => esc_html(djs_tool_overview_title($kind))]];
    }

    return $trail;
});

/* Seitentitel im Browser fuer die Databox (sonst stuende dort der Name des Inhaltstyps) */
add_filter('document_title_parts', static function (array $parts): array {
    if (djs_tools_available() && is_post_type_archive(TOOL_POST_TYPE)) {
        $parts['title'] = djs_tool_overview_heading();
    }
    return $parts;
});

/* -------------------------------------------------------------------------
 *  Darstellungsvarianten
 * ---------------------------------------------------------------------- */

/**
 * Darstellung der Uebersicht ("overview"), des einzelnen Tools ("single") oder des
 * Startseiten-Abschnitts ("home"). Der Standard je Website steht in Toolbox > Einstellungen
 * (Post-Types-Plugin); ein Template kann ihn mit $forced uebersteuern. Unbekannte Werte - auch
 * von einer aelteren Plugin-Version ohne diese Einstellungen - ergeben die bisherige Darstellung.
 */
function djs_tool_style(string $what, string $forced = ''): string {
    $styles = [
        'overview' => ['tool_overview_style', ['list', 'tiles', 'tabs', 'hub']],
        'single'   => ['tool_single_layout', ['full', 'sidebar', 'narrow', 'bare']],
        'home'     => ['tool_home_style', ['tiles', 'areas', 'carousel']],
    ];
    if (!isset($styles[$what])) {
        return '';
    }
    [$option, $allowed] = $styles[$what];
    $value = $forced !== '' ? $forced : (string) djs_pt()?->get($option);
    $value = (string) apply_filters('djs_tool_style', $value, $what);
    return in_array($value, $allowed, true) ? $value : $allowed[0];
}

/**
 * Darstellung der Uebersicht einer Art (Toolbox oder Databox). Gibt es dort nur einen Bereich, gilt
 * immer "hub": Dessen Startansicht zeigt dann gleich die Ansicht dieses Bereichs - seine Tools als
 * dichte Karten, die Unterbereiche als Filter. Ein einzelner Kasten (Liste, Kacheln) oder eine
 * einzelne Karte staende verloren da.
 */
function djs_tool_overview_style(string $kind, string $forced = ''): string {
    static $single = [];
    $style = djs_tool_style('overview', $forced);
    if ($style === 'hub' || !djs_tools_available()) {
        return $style;
    }
    $single[$kind] ??= count(djs_tools_by_area(djs_tools_of_kind(djs_tools_catalog(), $kind))) === 1;
    return $single[$kind] ? 'hub' : $style;
}

/* -------------------------------------------------------------------------
 *  Seitentemplates "Tools: ...": Kasten an der Seite (Art und Bereich)
 * ---------------------------------------------------------------------- */

add_action('add_meta_boxes_page', static function (): void {
    if (!djs_tools_available()) {
        return;
    }
    add_meta_box('djs-tools-page', __('Toolbox on this page', 'djs-wallstreet-pro'), 'djs_tools_page_meta_box', 'page', 'side');
});

function djs_tools_page_meta_box(WP_Post $post): void {
    $kind  = get_post_meta($post->ID, '_djs_tools_kind', true) === DJS_TOOL_KIND_DATA ? DJS_TOOL_KIND_DATA : DJS_TOOL_KIND_TOOL;
    $area  = (string) get_post_meta($post->ID, '_djs_tools_area', true);
    $areas = djs_tools_by_area(djs_tools_catalog());
    wp_nonce_field('djs_tools_page', 'djs_tools_page_nonce'); ?>
    <p class="description"><?php esc_html_e('Applies to the page templates "Tools: list", "Tools: tiles", "Tools: tabs" and "Tools: hub".', 'djs-wallstreet-pro'); ?></p>
    <p>
        <label for="djs-tools-kind"><strong><?php esc_html_e('Show', 'djs-wallstreet-pro'); ?></strong></label><br>
        <select id="djs-tools-kind" name="djs_tools_kind" class="widefat">
            <option value="<?php echo esc_attr(DJS_TOOL_KIND_TOOL); ?>" <?php selected($kind, DJS_TOOL_KIND_TOOL); ?>><?php echo esc_html(djs_tool_overview_title(DJS_TOOL_KIND_TOOL)); ?></option>
            <option value="<?php echo esc_attr(DJS_TOOL_KIND_DATA); ?>" <?php selected($kind, DJS_TOOL_KIND_DATA); ?>><?php echo esc_html(djs_tool_overview_title(DJS_TOOL_KIND_DATA)); ?></option>
        </select>
    </p>
    <p>
        <label for="djs-tools-area"><strong><?php esc_html_e('Area', 'djs-wallstreet-pro'); ?></strong></label><br>
        <select id="djs-tools-area" name="djs_tools_area" class="widefat">
            <option value=""><?php esc_html_e('All areas', 'djs-wallstreet-pro'); ?></option>
            <?php foreach ($areas as $slug => $item) { ?>
                <option value="<?php echo esc_attr((string) $slug); ?>" <?php selected($area, (string) $slug); ?>><?php echo esc_html($item['name']); ?></option>
            <?php } ?>
        </select>
    </p>
<?php }

add_action('save_post_page', static function (int $post_id): void {
    if (!isset($_POST['djs_tools_page_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['djs_tools_page_nonce'])), 'djs_tools_page')) {
        return;
    }
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_page', $post_id) || !djs_tools_available()) {
        return;
    }
    $kind = sanitize_key(wp_unslash($_POST['djs_tools_kind'] ?? ''));
    $area = sanitize_title(wp_unslash($_POST['djs_tools_area'] ?? ''));
    // Standardwerte nicht speichern: Seiten ohne Toolbox bekommen so keine Meta-Eintraege
    if ($kind === DJS_TOOL_KIND_DATA) {
        update_post_meta($post_id, '_djs_tools_kind', $kind);
    } else {
        delete_post_meta($post_id, '_djs_tools_kind');
    }
    if ($area !== '') {
        update_post_meta($post_id, '_djs_tools_area', $area);
    } else {
        delete_post_meta($post_id, '_djs_tools_area');
    }
});

/* -------------------------------------------------------------------------
 *  Suche im Header: Vorschlaege aus dem Katalog
 * ---------------------------------------------------------------------- */

/** Katalogtext ohne HTML-Kuerzel (&#8211; ...) - fuer JSON, das nicht als HTML gelesen wird. */
function djs_tool_plain(string $text): string {
    return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Welche Tools die Suche vorschlaegt: die des ganzen Netzwerks, wenn diese Seite sie zeigt oder
 * es eine gemeinsame Toolbox gibt - sonst die eigenen.
 */
function djs_tool_suggest_scope(): string {
    $network = is_multisite() && (djs_tools_scope() === 'network' || (function_exists('djs_tools_hub') && djs_tools_hub()));
    return (string) apply_filters('djs_tool_suggest_scope', $network ? 'network' : 'own');
}

/** Adresse der Vorschlagsliste (JSON); leer, wenn es keine Tools gibt. */
function djs_tool_suggest_url(): string {
    if (!djs_tools_available() || !djs_tools_catalog(djs_tool_suggest_scope())) {
        return '';
    }
    return rest_url('djs/v1/tools');
}

/*
 * Die Liste wird erst geholt, wenn jemand die Suche benutzt (theme.js, initSearchSuggest) - so
 * traegt nicht jede Seite den ganzen Katalog mit sich. Kurze Schluessel halten die Antwort klein:
 * t Titel, d Kurztext, u Adresse, a Bereich, s Unterbereich, h Domain (nur fremde), i Icon, k Art,
 * w Suchbegriffe (nur wenn gepflegt; Post-Types-Plugin ab 1.14.0).
 */
add_action('rest_api_init', static function (): void {
    if (!djs_tools_available()) {
        return;
    }
    register_rest_route('djs/v1', '/tools', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => static function (): WP_REST_Response {
            $items = [];
            foreach (djs_tools_catalog(djs_tool_suggest_scope()) as $tool) {
                $is_data = $tool['kind'] === DJS_TOOL_KIND_DATA;
                $words   = djs_tool_plain((string) ($tool['keywords'] ?? ''));
                $items[] = ($words !== '' ? ['w' => $words] : []) + [
                    't' => djs_tool_plain((string) $tool['title']),
                    'd' => djs_tool_plain((string) $tool['text']),
                    'u' => (string) $tool['url'],
                    'a' => djs_tool_plain((string) ($tool['area']['name'] ?? '')),
                    's' => djs_tool_plain((string) ($tool['sub']['name'] ?? '')),
                    'h' => djs_tool_link_host((string) $tool['url']),
                    'i' => $tool['icon'] !== '' ? (string) $tool['icon'] : djs_tool_default_icon((string) $tool['kind']),
                    'k' => $is_data ? 1 : 0,
                ];
            }
            $response = new WP_REST_Response($items);
            // Der Katalog aendert sich selten; angemeldete Nutzer bekommen von WordPress ohnehin no-cache
            $response->header('Cache-Control', 'public, max-age=600');
            return $response;
        },
    ]);
});

/* -------------------------------------------------------------------------
 *  Uebersicht fuer Suchmaschinen: Beschreibung, Canonical, kein Blog-Schema
 * ---------------------------------------------------------------------- */

/**
 * Meta-Beschreibung der Toolbox, der Databox oder eines Bereichs: die Beschreibung des Bereichs,
 * sonst die Einleitung aus Toolbox > Einstellungen. Leer ausserhalb der Uebersicht.
 */
function djs_tool_overview_description(): string {
    if (!djs_is_tool_overview()) {
        return '';
    }
    $text = is_tax(TOOL_TAXONOMY) ? (string) term_description() : '';
    if (trim(wp_strip_all_tags($text)) === '') {
        $text = (string) djs_pt()?->get(djs_tool_view_kind() === DJS_TOOL_KIND_DATA ? 'tool_data_intro' : 'tool_archive_intro');
    }
    return djs_trim_description(djs_tool_plain(wp_strip_all_tags($text, true)));
}

/** Adresse der Uebersicht ohne ?tab= und andere Zusaetze. */
function djs_tool_overview_canonical(): string {
    if (!djs_is_tool_overview()) {
        return '';
    }
    if (is_tax(TOOL_TAXONOMY)) {
        $link = get_term_link(get_queried_object());
        return is_string($link) ? $link : '';
    }
    $kind = djs_tool_view_kind();
    $url  = djs_tool_archive_url($kind);
    // Darstellung "hub": die Startansicht zeigt nur die Bereiche, die Tools stehen in der Ansicht
    // eines Bereichs (?tab=<Bereich>) - sie ist dort eine eigene Seite mit eigenem Inhalt.
    $area = djs_tool_hub_area();
    if ($area) {
        $url = add_query_arg('tab', rawurlencode($area['slug']), $url);
    } elseif (djs_tool_hub_view() === 'new') {
        // ebenso die Ansicht der neuesten Tools
        $url = add_query_arg('view', 'new', $url);
    }
    return $url;
}

// WordPress setzt rel="canonical" nur auf Einzelseiten. Die Uebersicht ist auch mit ?tab=<Bereich>
// erreichbar - ohne Canonical gaelte jede Variante als eigene Seite mit demselben Inhalt.
add_action('wp_head', static function (): void {
    $url = function_exists('djs_seo_plugin_active') && djs_seo_plugin_active() ? '' : djs_tool_overview_canonical();
    if ($url !== '') {
        echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
    }
}, 5);

/*
 * Das Plugin "Schema & Structured Data for WP" beschreibt jedes Archiv als Blog mit Beitraegen.
 * Fuer die Uebersicht der Tools stimmt das nicht - sie hat ihre eigene Liste (ItemList, siehe unten).
 * Das Plugin kennt dafuer keinen Filter, nur seinen Schalter in den Einstellungen (structured_data.php).
 */
add_filter('djs_schema_plugin_overrides', static function (array $overrides): array {
    if (djs_is_tool_overview()) {
        $overrides['saswp_archive_schema'] = 0;
    }
    return $overrides;
});

// Sprachverweise (hreflang, Plugin DJS-Wallstreet-Pro Multilingual ab 0.10.2) behalten nur Parameter, die
// bestimmen, was die Seite zeigt. In der Uebersicht sind das die ihres Canonicals (?tab=<Bereich>, ?view=new).
add_filter('djs_ml_hreflang_query_args', static function ($keep) {
    $query = (string) wp_parse_url(djs_tool_overview_canonical(), PHP_URL_QUERY);
    if ($query === '' || !is_array($keep)) {
        return $keep;
    }
    parse_str($query, $args);
    return array_merge($keep, array_map('strval', array_keys($args)));
});

/* -------------------------------------------------------------------------
 *  Strukturierte Daten der Uebersicht
 * ---------------------------------------------------------------------- */

/**
 * schema.org/ItemList fuer eine Uebersicht (Toolbox, Databox, ein Bereich). Das einzelne Tool
 * beschreibt das Post-Types-Plugin (WebApplication bzw. Dataset).
 *
 * @param array<int, array<string, mixed>> $tools Eintraege aus djs_tools_catalog, in der gezeigten Reihenfolge
 */
function djs_tool_overview_schema(array $tools, string $name, string $url): void {
    static $done = false;
    if ($done || !$tools) {
        return;
    }
    $done  = true;
    $items = [];
    foreach (array_values($tools) as $i => $tool) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => djs_tool_plain((string) $tool['title']), 'url' => (string) $tool['url']];
    }
    $data = [
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => djs_tool_plain($name),
        'url'             => $url,
        'numberOfItems'   => count($items),
        'itemListElement' => $items,
    ];
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . "</script>\n";
}

/* -------------------------------------------------------------------------
 *  Einzelnes Tool: Nachbarn im Bereich, Merken
 * ---------------------------------------------------------------------- */

/**
 * Der Katalog-Eintrag zu einem Tool dieser Seite - fuer Listen, in denen Tools zwischen Beitraegen
 * stehen (Suche): dort erscheinen sie als Tool-Karte statt als Beitrag mit Datum und Autor.
 *
 * @return array<string, mixed>|null
 */
function djs_tool_entry(int $post_id): ?array {
    static $map = [];
    if (!djs_tools_available()) {
        return null;
    }
    $blog_id = get_current_blog_id();
    if (!isset($map[$blog_id])) {
        $map[$blog_id] = [];
        foreach (djs_tools_catalog() as $tool) {
            if ((int) $tool['blog_id'] === $blog_id) {
                $map[$blog_id][(int) $tool['id']] = $tool;
            }
        }
    }
    return $map[$blog_id][$post_id] ?? null;
}

/**
 * Das vorherige und das naechste Tool im selben Bereich - in der Reihenfolge der Uebersicht
 * (erst die Tools ohne Unterbereich, dann je Unterbereich). In einem Netzwerk-Katalog koennen
 * die Nachbarn auf einer anderen Seite liegen.
 *
 * @return array{prev: ?array<string, mixed>, next: ?array<string, mixed>}
 */
function djs_tool_neighbors(int $post_id): array {
    $none = ['prev' => null, 'next' => null];
    if (!djs_tools_available()) {
        return $none;
    }
    $blog_id = get_current_blog_id();
    $catalog = djs_tools_catalog();
    $self    = null;
    foreach ($catalog as $tool) {
        if ((int) $tool['id'] === $post_id && (int) $tool['blog_id'] === $blog_id) {
            $self = $tool;
            break;
        }
    }
    if ($self === null || !is_array($self['area'] ?? null)) {
        return $none;
    }
    $area = djs_tools_by_area(djs_tools_of_kind($catalog, (string) $self['kind']))[(string) $self['area']['slug']] ?? null;
    if (!$area) {
        return $none;
    }
    // Wie in der Uebersicht: ohne Unterbereich zuerst, dann die Unterbereiche in ihrer Reihenfolge
    $order = array_flip(array_merge([''], array_map('strval', array_keys($area['subs']))));
    $tools = $area['tools'];
    usort($tools, static fn(array $a, array $b): int => ($order[(string) ($a['sub']['slug'] ?? '')] ?? 0) <=> ($order[(string) ($b['sub']['slug'] ?? '')] ?? 0));
    foreach ($tools as $i => $tool) {
        if ((int) $tool['id'] === $post_id && (int) $tool['blog_id'] === $blog_id) {
            return ['prev' => $tools[$i - 1] ?? null, 'next' => $tools[$i + 1] ?? null];
        }
    }
    return $none;
}

/**
 * Beschriftungen fuer das Merken von Tools (tools.js, initToolFavorites) als data-Attribute.
 * Gemerkt wird nur auf ausdruecklichen Klick und nur im Browser (localStorage) - nichts davon
 * erreicht den Server.
 */
/**
 * Liste "Zuletzt benutzt" (Darstellung "hub"; tools.js, initToolHub): die zuletzt geoeffneten
 * Tools, wie das Merken nur im Browser (localStorage). Abschalten: Filter djs_tool_recent -
 * dann wird nichts mehr aufgezeichnet und der Reiter entfaellt.
 */
function djs_tool_recent_enabled(): bool {
    return (bool) apply_filters('djs_tool_recent', true);
}

function djs_tool_fav_labels(): string {
    return ' data-fav-add="' . esc_attr__('Remember', 'djs-wallstreet-pro') . '" data-fav-remove="' . esc_attr__('Forget', 'djs-wallstreet-pro') . '"';
}

/**
 * Die meistaufgerufenen Tools fuer die Leiste "Beliebt" einer Uebersicht. Die Aufrufe zaehlt das
 * Post-Types-Plugin (ab 1.10.0, ohne Cookie und ohne IP-Adresse; abschaltbar in Toolbox >
 * Einstellungen) - ohne es oder ohne Zaehlung bleibt die Liste leer.
 * Hoechstens sechs und nie mehr als die Haelfte der gezeigten Tools; unter drei Eintraegen
 * entfaellt die Leiste, denn eine Rangfolge aus ein, zwei Zufallstreffern sagt nichts.
 *
 * @param string $area  Slug des obersten Bereichs, wenn die Uebersicht nur ihn zeigt
 * @param int    $total Zahl der Tools in dieser Uebersicht
 * @return array<int, array<string, mixed>> Eintraege aus djs_tools_catalog mit dem Feld "hits"
 */
function djs_tool_popular(string $kind, string $area, int $total): array {
    if (!djs_tools_available() || !function_exists('djs_tools_popular')) {
        return [];
    }
    $limit = (int) apply_filters('djs_tool_popular_limit', min(6, intdiv($total, 2)), $kind, $area);
    if ($limit < 3) {
        return [];
    }
    $tools = djs_tools_popular(['kind' => $kind, 'area' => $area, 'limit' => $limit]);
    return count($tools) >= 3 ? $tools : [];
}

/* -------------------------------------------------------------------------
 *  Tabellen der Databox: Suchen, Sortieren, CSV
 * ---------------------------------------------------------------------- */

/**
 * Ueber dem Inhalt eines Tools der Art "Tabelle" steht ein Suchfeld fuer alle Tabellen der Seite.
 * Es erscheint erst, wenn tools.js (initTableTools) dort Tabellen findet, die sich dafuer eignen
 * (mit Kopfzeile, ohne verbundene Zellen, nicht von einem Skript gefuellt); dieselben Tabellen
 * lassen sich per Klick auf eine Spalte sortieren und als CSV speichern.
 * Abschalten: Filter djs_tool_table_tools; eine einzelne Tabelle mit der CSS-Klasse "no-tools".
 */
add_filter('the_content', static function ($content) {
    if (!is_string($content) || !djs_is_tool_single() || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    $post_id = (int) get_the_ID();
    if ($post_id !== (int) get_queried_object_id() || djs_tool_kind($post_id) !== DJS_TOOL_KIND_DATA || !apply_filters('djs_tool_table_tools', true, $post_id)) {
        return $content;
    }
    $bar = '<div class="tool-box__search table-tools" data-table-tools hidden'
        . ' data-one="' . esc_attr__('row', 'djs-wallstreet-pro') . '" data-many="' . esc_attr__('rows', 'djs-wallstreet-pro') . '" data-of="' . esc_attr__('of', 'djs-wallstreet-pro') . '"'
        . ' data-sort="' . esc_attr__('Sort by', 'djs-wallstreet-pro') . '" data-csv="' . esc_attr__('Save table as CSV', 'djs-wallstreet-pro') . '"'
        . ' data-file="' . esc_attr(sanitize_title(get_the_title($post_id))) . '">'
        . '<label for="table-tools-q">' . esc_html__('Search the tables', 'djs-wallstreet-pro') . '</label>'
        . '<input type="text" id="table-tools-q" data-table-filter autocomplete="off" spellcheck="false" placeholder="' . esc_attr__('Search the tables …', 'djs-wallstreet-pro') . '">'
        . '<span class="tool-box__n" role="status" aria-live="polite" data-table-count></span>'
        . '</div>'
        . '<p class="tool-box__empty" data-table-empty hidden>' . esc_html__('Nothing matches your search.', 'djs-wallstreet-pro') . '</p>';
    return $bar . $content;
}, 20);

/* -------------------------------------------------------------------------
 *  Web-App (Post-Types-Plugin ab 1.25.0)
 * ---------------------------------------------------------------------- */

/**
 * Bietet sich die Website als App an? Das Plugin liefert Manifest und Service Worker, das Theme
 * die Knoepfe, das Fenster "Als App nutzen" (template-parts/tool/app.php) und die Farben.
 */
function djs_tool_app_available(): bool {
    return function_exists('djs_app_enabled') && djs_app_enabled();
}

/**
 * Knopf "App & offline", der das Fenster oeffnet. Sichtbar, wenn der Browser die App kann: <html>
 * traegt dann djs-app-capable (data-app-only, sections.css) - gesetzt vom Post-Types-Plugin ab 1.27.4
 * schon vor dem ersten Bild, bei aelteren erst von tools.js (initToolApp). Das Fenster selbst steht
 * einmal am Ende der Seite.
 */
function djs_tool_app_button(string $class = 'btn btn-primary btn-sm'): void {
    if (!djs_tool_app_available()) {
        return;
    }
    static $dialog = false;
    if (!$dialog) {
        $dialog = true;
        add_action('wp_footer', static function (): void {
            get_template_part('template-parts/tool/app');
        }, 5);
    } ?>
    <button type="button" class="<?php echo esc_attr($class); ?> tool-app-btn" data-tool-app data-dialog-open="tool-app-dialog" aria-haspopup="dialog" data-app-only>
        <span class="material-icons" aria-hidden="true">install_mobile</span><span><?php esc_html_e('App & offline', 'djs-wallstreet-pro'); ?></span>
    </button>
<?php }

// Farben der App: Leiste in der Farbe der Links, Hintergrund des Startbildschirms wie die Seite
// (--color-base-100 der Themes in src/css/theme.css; "auto" startet hell wie daisyUI ohne Vorgabe).
const DJS_APP_BACKGROUND = ['light' => '#ffffff', 'dark' => '#24262d'];
add_filter('djs_app_site', static function ($site) {
    if (!is_array($site)) {
        return $site;
    }
    $site['theme_color'] = get_theme_link_color();
    $site['background_color'] = DJS_APP_BACKGROUND[djs_color_mode()] ?? DJS_APP_BACKGROUND['light'];
    return $site;
});

// Der Katalog der Suche (Header-Suche, Suchfeld der Uebersicht) kommt ohne Netz aus dem Speicher der App
add_filter('djs_app_data', static function ($routes) {
    $routes = is_array($routes) ? $routes : [];
    $routes[] = 'djs/v1/tools';
    return $routes;
});

// Ohne Netz zeigt jede Seite unten einen Hinweis, dass sie aus dem Speicher kommt. Sichtbar nur,
// solange <html> die Klasse djs-app-offline traegt (setzt djs-app.js des Plugins).
add_action('wp_footer', static function (): void {
    if (!djs_tool_app_available()) {
        return;
    } ?>
    <p class="app-offline-note" role="status"><span class="material-icons" aria-hidden="true">cloud_off</span><span><?php esc_html_e('Offline - saved pages only', 'djs-wallstreet-pro'); ?></span></p>
<?php }, 5);
