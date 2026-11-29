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
        if (!$flat) {
            $parent     = $next_id++;
            $children[] = djs_tool_menu_item($parent, $holder_id, $area['name'], $area_url, ['djs-tool-menu__area']);
        }
        // Tools ohne Unterbereich stehen direkt im Bereich, vor den Gruppen.
        foreach ($area['tools'] as $tool) {
            $children[] = djs_tool_menu_item($next_id++, $parent, djs_tool_menu_title($tool), $tool['url'], [], (string) $tool['title']);
        }
        $shown = count($area['tools']);
        foreach ($groups as $group) {
            $group_id   = $next_id++;
            $children[] = djs_tool_menu_item($group_id, $parent, $group['name'], $area_url, ['djs-tool-menu__area', 'djs-tool-menu__sub']);
            foreach ($group['tools'] as $tool) {
                $children[] = djs_tool_menu_item($next_id++, $group_id, djs_tool_menu_title($tool), $tool['url'], [], (string) $tool['title']);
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

function djs_tool_menu_inject($items) {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || !is_array($items) || !$items || !djs_tools_available()) {
        return $items;
    }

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
        if (isset($holders[$id])) {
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
