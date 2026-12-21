<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tool_menu.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Toolbox-/Databox-Menue aus dem Katalog.
 *
 * Ein Menueeintrag mit der CSS-Klasse "djs-toolbox-menu" (Rechner) oder "djs-databox-menu"
 * (Tabellen) ist ein Platzhalter: Sein Untermenue wird hier erzeugt - je Bereich die Tools
 * mit Haekchen "im Menue zeigen", darunter "Alle ...". Von Hand angelegte Unterpunkte des
 * Platzhalters werden dabei ausgeblendet, nicht geloescht: Nimmt man die Klasse wieder weg,
 * ist das alte Menue zurueck.
 *
 * Eingehaengt wird in wp_get_nav_menu_items, also bevor WordPress "menu-item-has-children"
 * und die Markierung der aktuellen Seite berechnet - der Walker bleibt unveraendert.
 *
 * Grosse Kataloge: Stehen mehr als 40 Tools im Menue (Filter djs_tool_menu_lazy_threshold), traegt
 * die Seite nur noch Bereiche und Unterbereiche. Anstelle der Tools steht je Gruppe ein Platzhalter
 * ("12 Tools", Link zum Bereich); theme.js holt die Tools aller Gruppen in einem Abruf, sobald der
 * Zeiger oder der Fokus das Menue erreicht (REST djs/v1/tools/menu), und setzt sie ein. Ohne
 * JavaScript bleibt der Platzhalter ein gewoehnlicher Link. Bei mehreren hundert Tools machte das
 * Menue sonst den groessten Teil jeder Seite aus.
 */
defined("ABSPATH") || exit;

const DJS_TOOL_MENU_ID_BASE = 900000000;

function djs_tool_menu_item(int $id, int $parent, string $title, string $url, array $classes = [], string $attr_title = ''): object {
    return (object) [
        'ID'               => $id,
        'db_id'            => $id,
        'menu_item_parent' => (string) $parent,
        'object_id'        => (string) $id,
        'object'           => 'custom',
        'type'             => 'custom',
        'type_label'       => '',
        'title'            => $title,
        'url'              => $url,
        'target'           => '',
        'attr_title'       => $attr_title,
        'description'      => '',
        'classes'          => array_merge(['menu-item', 'menu-item-type-custom', 'djs-tool-menu__item'], $classes),
        'xfn'              => '',
        'menu_order'       => 0,
        'post_parent'      => 0,
        'post_type'        => 'nav_menu_item',
        'post_status'      => 'publish',
        'current'          => false,
    ];
}

/** Platzhalter fuer das Menue der Tools? Ihre Art (DJS_TOOL_KIND_*) nach der CSS-Klasse des Menuepunkts, sonst "". */
function djs_tool_menu_holder(object $item): string {
    $classes = (array) ($item->classes ?? []);
    if (in_array('djs-toolbox-menu', $classes, true)) {
        return DJS_TOOL_KIND_TOOL;
    }
    return in_array('djs-databox-menu', $classes, true) ? DJS_TOOL_KIND_DATA : '';
}

/** Steht der Menuepunkt fuer die ganze Toolbox oder Databox - als Platzhalter oder als Link zur Uebersicht? Ihre Art, sonst "". */
function djs_tool_menu_overview(object $item): string {
    if (!djs_tools_available()) {
        return '';
    }
    $kind = djs_tool_menu_holder($item);
    if ($kind !== '') {
        return $kind;
    }
    $url = untrailingslashit((string) ($item->url ?? ''));
    foreach ([DJS_TOOL_KIND_TOOL, DJS_TOOL_KIND_DATA] as $kind) {
        if ($url !== '' && $url === untrailingslashit(djs_tool_archive_url($kind))) {
            return $kind;
        }
    }
    return '';
}

// Beschriftung eines Tools im Menue: der kurze "Titel im Menue", sonst der Titel des Tools.
function djs_tool_menu_title(array $tool): string {
    $short = trim((string) ($tool['menu_title'] ?? ''));
    return $short !== '' ? $short : (string) $tool['title'];
}

/** Zahl der Tools, die das Menue einer Art zeigen wuerde. */
function djs_tool_menu_count(array $areas): int {
    $count = 0;
    foreach ($areas as $area) {
        $count += count($area['tools']);
        foreach ((array) ($area['groups'] ?? []) as $group) {
            $count += count($group['tools']);
        }
    }
    return $count;
}

/** Tools erst beim Oeffnen des Menues nachladen? Nur mit Unterbereichen als eigener Ebene (Plugin ab 1.8.0). */
function djs_tool_menu_is_lazy(string $kind): bool {
    static $lazy = [];
    if (!isset($lazy[$kind])) {
        $threshold   = (int) apply_filters('djs_tool_menu_lazy_threshold', 40, $kind);
        $lazy[$kind] = function_exists('djs_tools_menu_tree') && $threshold >= 0 && djs_tool_menu_count(djs_tools_menu_tree($kind)) > $threshold;
    }
    return $lazy[$kind];
}

/**
 * Platzhalter fuer die Tools einer Gruppe ("12 Tools") - ein Link zum Bereich, den theme.js durch
 * die Tools ersetzt. $key: Art|Bereich|Unterbereich.
 */
function djs_tool_menu_placeholder(int $id, int $parent, string $kind, int $count, string $url, string $key): object {
    $is_data = $kind === DJS_TOOL_KIND_DATA;
    $word    = $count === 1
        ? ($is_data ? __('table', 'djs-wallstreet-pro') : __('tool', 'djs-wallstreet-pro'))
        : ($is_data ? __('tables', 'djs-wallstreet-pro') : __('tools', 'djs-wallstreet-pro'));
    $item = djs_tool_menu_item($id, $parent, number_format_i18n($count) . ' ' . $word, $url, ['djs-tool-menu__lazy']);
    $item->djs_tool_menu = $key;
    return $item;
}

// Der Platzhalter traegt seinen Schluessel am Link (data-tool-menu).
add_filter('nav_menu_link_attributes', static function ($atts, $item) {
    if (is_array($atts) && !empty($item->djs_tool_menu)) {
        $atts['data-tool-menu'] = (string) $item->djs_tool_menu;
    }
    return $atts;
}, 10, 2);

/**
 * Bereich und Unterbereich des gerade gezeigten Tools ("slug", "sub") - fuer die Markierung im
 * Menue, wenn die Tools selbst nicht in der Seite stehen. Leer ausserhalb eines Tools.
 */
function djs_tool_menu_current(): array {
    static $current = null;
    if ($current !== null) {
        return $current;
    }
    $current = [];
    if (!djs_is_tool_single()) {
        return $current;
    }
    $path = djs_tools_area_path((int) get_queried_object_id());
    if ($path) {
        $current = ['kind' => djs_tool_kind((int) get_queried_object_id()), 'area' => (string) $path[0]['slug'], 'sub' => count($path) > 1 ? (string) end($path)['slug'] : ''];
    }
    return $current;
}

/**
 * Untermenue eines Platzhalters. Bei nur einem Bereich stehen die Tools direkt darunter.
 *
 * @return object[]
 */
function djs_tool_menu_children(int $holder_id, string $kind, int &$next_id): array {
    $is_data  = $kind === DJS_TOOL_KIND_DATA;
    // Mit Unterbereichen als eigener Ebene, sobald das Plugin sie liefert.
    $tree     = function_exists('djs_tools_menu_tree');
    $areas    = $tree ? djs_tools_menu_tree($kind) : djs_tools_menu($kind);
    $children = [];
    if (!$areas) {
        return $children;
    }
    $lazy = djs_tool_menu_is_lazy($kind);
    $here = djs_tool_menu_current();
    $here = $here && $here['kind'] === $kind ? $here : [];
    // Die Klasse, mit der WordPress den Eintrag ueber der aktuellen Seite markiert - hier von Hand:
    // Der Eintrag des Tools selbst steht oft nicht in der Seite (nachgeladenes Menue, Tool ohne
    // Haekchen "im Menue zeigen"). Sie traegt nur die Gruppe direkt ueber dem Tool, die Eintraege
    // darueber - Bereich, "Toolbox" - markiert djs_menu_trail().
    $trail = ['current-menu-parent'];

    $flat = count($areas) === 1;
    foreach ($areas as $area) {
        $area_url = djs_tool_archive_url($kind, $flat ? '' : $area['slug']);
        $groups   = $tree ? (array) ($area['groups'] ?? []) : [];
        // Ein Bereich ohne angehaktes Tool waere ein Menuepunkt ohne Unterpunkte - er entfaellt.
        // Erreichbar bleibt er ueber "Alle Tools anzeigen" und die Reiter der Uebersicht.
        if (!$flat && !$area['tools'] && !$groups) {
            continue;
        }
        $parent   = $holder_id;
        $in_area  = $here && $here['area'] === (string) $area['slug'];
        if (!$flat) {
            $parent     = $next_id++;
            $children[] = djs_tool_menu_item($parent, $holder_id, $area['name'], $area_url, array_merge(['djs-tool-menu__area'], $in_area && $here['sub'] === '' ? $trail : []));
        }
        // Tools ohne Unterbereich stehen direkt im Bereich, vor den Gruppen.
        if ($lazy && $area['tools']) {
            $children[] = djs_tool_menu_placeholder($next_id++, $parent, $kind, count($area['tools']), $area_url, $kind . '|' . $area['slug'] . '|');
        } else {
            foreach ($area['tools'] as $tool) {
                $children[] = djs_tool_menu_item($next_id++, $parent, djs_tool_menu_title($tool), $tool['url'], [], (string) $tool['title']);
            }
        }
        $shown = count($area['tools']);
        foreach ($groups as $group) {
            $group_id   = $next_id++;
            $in_group   = $in_area && $here['sub'] === (string) $group['slug'];
            $children[] = djs_tool_menu_item($group_id, $parent, $group['name'], $area_url, array_merge(['djs-tool-menu__area', 'djs-tool-menu__sub'], $in_group ? $trail : []));
            if ($lazy) {
                $children[] = djs_tool_menu_placeholder($next_id++, $group_id, $kind, count($group['tools']), $area_url, $kind . '|' . $area['slug'] . '|' . $group['slug']);
            } else {
                foreach ($group['tools'] as $tool) {
                    $children[] = djs_tool_menu_item($next_id++, $group_id, djs_tool_menu_title($tool), $tool['url'], [], (string) $tool['title']);
                }
            }
            $shown += count($group['tools']);
        }
        if (!$flat && $shown && $area['total'] > $shown) {
            /* translators: %s: name of a tool area, e.g. "Netzwerk" */
            $children[] = djs_tool_menu_item($next_id++, $parent, sprintf(__('All in %s', 'djs-wallstreet-pro'), $area['name']), $area_url, ['djs-tool-menu__all']);
        }
    }

    $children[] = djs_tool_menu_item(
        $next_id++,
        $holder_id,
        $is_data ? __('Show all tables', 'djs-wallstreet-pro') : __('Show all tools', 'djs-wallstreet-pro'),
        djs_tool_archive_url($kind),
        ['djs-tool-menu__all']
    );
    return $children;
}

/**
 * Wird das Menue gerade fuer die Seite gezeichnet? Zwischen dem Ende von wp_head und wp_footer.
 * Davor und danach fragen Plugins die Menuepunkte fuer anderes ab - das Schema-Plugin etwa baut
 * daraus im Kopf der Seite strukturierte Daten zur Navigation - mit Tools oder mit dem von Hand
 * gepflegten alten Untermenue der Platzhalter auf jeder Seite 199 Eintraege (44 kB), die keine
 * Suchmaschine auswertet.
 */
function djs_tool_menu_is_rendering(): bool {
    return (bool) apply_filters('djs_tool_menu_inject', did_action('wp_head') && !doing_action('wp_head') && !did_action('wp_footer'));
}

// Das Schema-Plugin merkt sich die Menuepunkte ohne Ablaufdatum (Transient saswp_nav_menu<ID>) -
// samt der Tools, die es frueher mitbekam. Einmal je Website verwerfen, dann baut es die Liste
// aus dem Menue ohne Tools neu auf.
add_action('init', static function (): void {
    // "2": zweiter Durchgang - beim ersten standen die alten Unterpunkte der Platzhalter noch mit drin
    if (get_option('djs_nav_schema_reset') === '2') {
        return;
    }
    foreach ((array) wp_get_nav_menus() as $menu) {
        delete_transient('saswp_nav_menu' . $menu->term_id);
    }
    update_option('djs_nav_schema_reset', '2', true);
}, 20);

function djs_tool_menu_inject($items) {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || !is_array($items) || !$items || !djs_tools_available()) {
        return $items;
    }
    // Ausserhalb der Seitenausgabe kommen keine Tools hinzu - die von Hand angelegten Unterpunkte
    // der Platzhalter bleiben aber auch dort ausgeblendet (sie sind das abgeloeste alte Menue).
    $rendering = djs_tool_menu_is_rendering();

    $holders = [];
    foreach ($items as $item) {
        $kind = djs_tool_menu_holder($item);
        if ($kind !== '') {
            $holders[(int) $item->ID] = $kind;
        }
    }
    if (!$holders) {
        return $items;
    }

    // Alle bisherigen Nachfahren der Platzhalter ausblenden.
    $hidden = $holders;
    do {
        $found = false;
        foreach ($items as $item) {
            if (!isset($hidden[(int) $item->ID]) && isset($hidden[(int) $item->menu_item_parent])) {
                $hidden[(int) $item->ID] = true;
                $found                   = true;
            }
        }
    } while ($found);

    $next_id = DJS_TOOL_MENU_ID_BASE;
    $out     = [];
    foreach ($items as $item) {
        $id = (int) $item->ID;
        if (isset($hidden[$id]) && !isset($holders[$id])) {
            continue;
        }
        $out[] = $item;
        if ($rendering && isset($holders[$id])) {
            array_push($out, ...djs_tool_menu_children($id, $holders[$id], $next_id));
        }
    }

    // WordPress sortiert spaeter nach menu_order und braucht dafuer eindeutige Werte.
    foreach ($out as $position => $item) {
        $item->menu_order = $position + 1;
    }
    return $out;
}
add_filter('wp_get_nav_menu_items', 'djs_tool_menu_inject', 20);

/*
 * Die Tools des Menues fuer theme.js (initNavigation, Abschnitt "Tools nachladen"): je Art und
 * Bereich die Gruppen - "" fuer Tools ohne Unterbereich - mit [Beschriftung, Adresse, voller Titel].
 * Dieselbe Auswahl wie im ausgeschriebenen Menue (Haekchen "im Menue zeigen", Hoechstzahl je Gruppe).
 */
add_action('rest_api_init', static function (): void {
    if (!djs_tools_available() || !function_exists('djs_tools_menu_tree')) {
        return;
    }
    register_rest_route('djs/v1', '/tools/menu', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => static function (): WP_REST_Response {
            $entry = static fn(array $tool): array => [djs_tool_plain(djs_tool_menu_title($tool)), (string) $tool['url'], djs_tool_plain((string) $tool['title'])];
            $menu  = [];
            foreach ([DJS_TOOL_KIND_TOOL, DJS_TOOL_KIND_DATA] as $kind) {
                foreach (djs_tools_menu_tree($kind) as $area) {
                    $groups = [];
                    if ($area['tools']) {
                        $groups[''] = array_map($entry, $area['tools']);
                    }
                    foreach ((array) ($area['groups'] ?? []) as $group) {
                        $groups[(string) $group['slug']] = array_map($entry, $group['tools']);
                    }
                    if ($groups) {
                        $menu[$kind][(string) $area['slug']] = $groups;
                    }
                }
            }
            $response = new WP_REST_Response((object) $menu);
            $response->header('Cache-Control', 'public, max-age=600');
            return $response;
        },
    ]);
});

/*
 * Markierung der aktuellen Seite bis zum obersten Menuepunkt durchreichen.
 *
 * WordPress markiert die Eintraege ueber der aktuellen Seite anhand der Datenbank (Postmeta
 * _menu_item_menu_item_parent). Die Eintraege des Tool-Menues gibt es dort nicht: Auf einem Tool
 * war deshalb nur die Gruppe direkt darueber markiert, Bereich und "Toolbox" blieben ohne
 * Markierung - auf einer Tabelle der Databox ebenso "Databox". Hier bekommt jeder Eintrag ueber
 * einem markierten die Klasse current-menu-ancestor (der Walker macht daraus "active").
 *
 * Dazu zwei Faelle, in denen die Markierung nicht stimmte:
 *  - Uebersicht eines Bereichs (/toolbox/?tab=...): Gruppen und Platzhalter tragen dieselbe Adresse
 *    wie der Bereich und galten alle als aktuelle Seite. Markiert bleibt der Bereich.
 *  - Beitrag, Kategorie, Schlagwort, Autor, Datum: Ist die Blog-Seite eine Seite mit Blog-Vorlage
 *    (template-blog/...) und keine "Beitragsseite" der WordPress-Einstellungen, war im Menue gar
 *    nichts markiert. Sie wird markiert, wenn sonst kein Eintrag zur Seite gehoert.
 */
function djs_menu_trail($items) {
    if (!is_array($items) || !$items) {
        return $items;
    }
    $marks  = ['current-menu-item', 'current-menu-parent', 'current-menu-ancestor', 'current_page_ancestor'];
    $marked = static fn(object $item): bool => (bool) array_intersect($marks, (array) ($item->classes ?? []));

    // Bereichsuebersicht: Gruppen und Platzhalter sind nicht die aktuelle Seite
    if (!djs_tool_menu_current()) {
        foreach ($items as $item) {
            $classes = (array) ($item->classes ?? []);
            if (array_intersect(['djs-tool-menu__sub', 'djs-tool-menu__lazy'], $classes)) {
                $item->classes = array_values(array_diff($classes, $marks));
                $item->current = false;
            }
        }
    }

    // Eintrag aus Fehler & Loesungen, Ratgeber: gehoert zur Uebersicht (WordPress markiert sie nur im Archiv selbst)
    $catalog = djs_catalog_single() ?? djs_catalog_overview();
    if ($catalog && !array_filter($items, $marked)) {
        $urls = array_map('untrailingslashit', $catalog->urls());
        foreach ($items as $item) {
            if (in_array(untrailingslashit((string) ($item->url ?? '')), $urls, true)) {
                $item->classes = array_merge((array) ($item->classes ?? []), ['current-menu-parent']);
            }
        }
    }

    // Beitraege und ihre Archive gehoeren zur Blog-Seite
    if ((is_singular('post') || is_category() || is_tag() || is_author() || is_date()) && !array_filter($items, $marked)) {
        foreach ($items as $item) {
            if (($item->type ?? '') === 'post_type' && ($item->object ?? '') === 'page'
                && str_starts_with((string) get_page_template_slug((int) $item->object_id), 'template-blog/')) {
                $item->classes = array_merge((array) ($item->classes ?? []), ['current-menu-parent']);
            }
        }
    }

    $by_id = [];
    foreach ($items as $item) {
        $by_id[(int) ($item->db_id ?? $item->ID)] = $item;
    }
    foreach ($items as $item) {
        if (!$marked($item)) {
            continue;
        }
        $parent = (int) $item->menu_item_parent;
        $guard  = 0;
        while ($parent && isset($by_id[$parent]) && $guard++ < 20) {
            $up = $by_id[$parent];
            if (!in_array('current-menu-ancestor', (array) $up->classes, true)) {
                $up->classes = array_merge((array) $up->classes, ['current-menu-ancestor']);
            }
            $parent = (int) $up->menu_item_parent;
        }
    }
    return $items;
}
add_filter('wp_nav_menu_objects', 'djs_menu_trail', 20);
