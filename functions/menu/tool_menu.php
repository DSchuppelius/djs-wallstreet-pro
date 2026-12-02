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
    $here = $lazy ? djs_tool_menu_current() : [];
    $here = $here && $here['kind'] === $kind ? $here : [];
    // Die Klasse, mit der WordPress den Eintrag ueber der aktuellen Seite markiert - hier von Hand,
    // weil der Eintrag des Tools selbst nicht in der Seite steht. Wie im ausgeschriebenen Menue
    // traegt sie nur die Gruppe direkt ueber dem Tool.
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
        if (isset($menu->term_id)) {
            delete_transient('saswp_nav_menu' . $menu->term_id);
        }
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
        $classes = (array) ($item->classes ?? []);
        if (in_array('djs-toolbox-menu', $classes, true)) {
            $holders[(int) $item->ID] = DJS_TOOL_KIND_TOOL;
        } elseif (in_array('djs-databox-menu', $classes, true)) {
            $holders[(int) $item->ID] = DJS_TOOL_KIND_DATA;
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
