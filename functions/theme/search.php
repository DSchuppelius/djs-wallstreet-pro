<?php
/*
 * Created on   : Mon Dec 07 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : search.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Suchergebnisse nach Art filtern: Reiter ueber den Treffern (Alle, Toolbox, Databox, Beitraege,
 * Seiten ...), jeder mit seiner Trefferzahl. Der Reiter haengt ?in=<art> an die Suchadresse.
 */

if (!defined('ABSPATH')) {
    exit;
}

const DJS_SEARCH_FILTER_VAR = 'in';

/**
 * Alle Treffer einer Suche, nach Art sortiert. Tools teilen sich in Rechner und Tabellen (beide
 * sind derselbe Beitragstyp), alles andere folgt dem Beitragstyp. Hoechstens 2000 Treffer - mehr
 * zeigt keine Suche dieser Seiten.
 *
 * @return array<string, array{label: string, ids: int[]}>
 */
function djs_search_groups(string $term): array {
    static $cache = [];
    $term = trim($term);
    if ($term === '') {
        return [];
    }
    if (isset($cache[$term])) {
        return $cache[$term];
    }
    $ids = (new WP_Query([
        's'                      => $term,
        'post_type'              => 'any',
        'fields'                 => 'ids',
        'posts_per_page'         => 2000,
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ]))->posts;
    $ids   = array_map('intval', $ids);
    $types = djs_search_post_types($ids);

    $groups = [];
    foreach ($ids as $id) {
        if (!isset($types[$id])) {
            continue;
        }
        $type  = $types[$id];
        $key   = $type;
        $label = '';
        if (defined('TOOL_POST_TYPE') && $type === TOOL_POST_TYPE && function_exists('djs_tool_entry') && ($tool = djs_tool_entry($id))) {
            $key   = (string) $tool['kind'];
            $label = djs_tool_overview_title($key);
        }
        if (!isset($groups[$key])) {
            $groups[$key] = ['label' => $label !== '' ? $label : (string) (get_post_type_object($type)->labels->name ?? $type), 'ids' => []];
        }
        $groups[$key]['ids'][] = $id;
    }

    // Reihenfolge: Rechner, Tabellen, Beitraege, Seiten, dann der Rest wie gefunden
    $order = [];
    foreach ([defined('DJS_TOOL_KIND_TOOL') ? DJS_TOOL_KIND_TOOL : '', defined('DJS_TOOL_KIND_DATA') ? DJS_TOOL_KIND_DATA : '', 'post', 'page'] as $key) {
        if ($key !== '' && isset($groups[$key])) {
            $order[$key] = $groups[$key];
        }
    }
    return $cache[$term] = (array) apply_filters('djs_search_groups', $order + $groups, $term);
}

/**
 * Beitragstyp je Treffer in einer schlanken Abfrage. Die Suche selbst liefert nur IDs; die
 * vollstaendigen Beitraege (mit Inhalt) zu laden, nur um den Typ zu lesen, kostete bei bis zu
 * 2000 Treffern je Suchbegriff viel Datenbank-Last - und jeder neue Begriff umgeht den Seiten-Cache.
 *
 * @param int[] $ids
 * @return array<int, string> ID => Beitragstyp
 */
function djs_search_post_types(array $ids): array {
    global $wpdb;
    $types = [];
    foreach (array_chunk($ids, 500) as $chunk) {
        $placeholders = implode(',', array_fill(0, count($chunk), '%d'));
        $rows = $wpdb->get_results($wpdb->prepare("SELECT ID, post_type FROM {$wpdb->posts} WHERE ID IN ($placeholders)", $chunk));
        foreach ((array) $rows as $row) {
            $types[(int) $row->ID] = (string) $row->post_type;
        }
    }
    return $types;
}

/** Der gewaehlte Reiter - leer, wenn keiner gewaehlt ist oder er keine Treffer hat. */
function djs_search_filter(string $term): string {
    $key = sanitize_key((string) wp_unslash($_GET[DJS_SEARCH_FILTER_VAR] ?? ''));
    return $key !== '' && isset(djs_search_groups($term)[$key]) ? $key : '';
}

// Die Hauptabfrage auf die Treffer des gewaehlten Reiters beschraenken
add_action('pre_get_posts', function (WP_Query $query): void {
    if (is_admin() || !$query->is_main_query() || !$query->is_search() || empty($_GET[DJS_SEARCH_FILTER_VAR])) {
        return;
    }
    $term = (string) $query->get('s');
    $key  = djs_search_filter($term);
    if ($key !== '') {
        $query->set('post__in', djs_search_groups($term)[$key]['ids']);
    }
});

/**
 * Die Reiter. Nur wenn die Treffer aus mindestens zwei Arten stammen - sonst gibt es nichts zu
 * waehlen.
 */
function djs_search_tabs_html(): string {
    $term   = (string) get_search_query(false);
    $groups = djs_search_groups($term);
    if (count($groups) < 2) {
        return '';
    }
    $active = djs_search_filter($term);
    $base   = add_query_arg('s', rawurlencode($term), home_url('/'));
    $tabs   = ['' => ['label' => __('All', 'djs-wallstreet-pro'), 'count' => array_sum(array_map(static fn(array $g): int => count($g['ids']), $groups))]];
    foreach ($groups as $key => $group) {
        $tabs[$key] = ['label' => $group['label'], 'count' => count($group['ids'])];
    }

    $html = '<nav class="search-tabs" aria-label="' . esc_attr__('Filter results', 'djs-wallstreet-pro') . '">';
    foreach ($tabs as $key => $tab) {
        $on    = (string) $key === $active;
        $html .= '<a class="search-tab' . ($on ? ' is-active' : '') . '"' . ($on ? ' aria-current="true"' : '')
            . ' href="' . esc_url($key === '' ? $base : add_query_arg(DJS_SEARCH_FILTER_VAR, $key, $base)) . '">'
            . '<span class="search-tab__label">' . esc_html($tab['label']) . '</span> <span class="search-tab__count">' . esc_html(number_format_i18n($tab['count'])) . '</span></a>';
    }
    return $html . '</nav>';
}
