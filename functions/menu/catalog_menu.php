<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : catalog_menu.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Fehler & Loesungen, Ratgeber und Mediathek unter einem Punkt des Hauptmenues ("Wissen").
 *
 * Stehen mindestens zwei dieser Uebersichten in der obersten Ebene, ziehen sie beim Ausgeben in ein gemeinsames
 * Untermenue, an die Stelle der ersten. Das gespeicherte Menue bleibt, wie es ist: Wer die Option abschaltet, hat
 * es wieder, und was von Hand schon unter einem anderen Punkt haengt, fasst das Theme nicht an. Eine Uebersicht
 * allein bleibt ein gewoehnlicher Punkt - ein Untermenue mit einem Eintrag kostet nur einen Klick.
 *
 * Customizer > Globale Optionen: an/aus (catalog_menu_group) und die Beschriftung (catalog_menu_label). Der Punkt hat
 * kein eigenes Ziel, der Walker macht daraus einen Knopf, der nur aufklappt. Die Markierung der aktuellen Seite
 * reicht djs_menu_trail() (tool_menu.php) weiter, das danach laeuft.
 */
defined("ABSPATH") || exit;

const DJS_CATALOG_MENU_ID = DJS_TOOL_MENU_ID_BASE - 1;

/** Beschriftung des gemeinsamen Punkts. */
function djs_catalog_menu_label(): string {
    $label = trim((string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("catalog_menu_label"));
    return $label !== "" ? $label : __("Knowledge", "djs-wallstreet-pro");
}

/** Fuehrt der Menuepunkt zur Uebersicht eines Verzeichnisses? */
function djs_catalog_menu_is_overview(object $item): bool {
    foreach (djs_catalogs() as $pages) {
        if ($pages->is_menu_target($item)) {
            return true;
        }
    }
    return false;
}

function djs_catalog_menu_group($items, $args = null) {
    if (!is_array($items) || (((array) $args)["theme_location"] ?? "") !== "primary" || !DJS_Wallstreet_Pro_Theme_Setup::instance()->get("catalog_menu_group")) {
        return $items;
    }
    $moved = array_filter($items, static fn($item): bool => (int) $item->menu_item_parent === 0 && djs_catalog_menu_is_overview($item));
    if (count($moved) < 2) {
        return $items;
    }

    $parent          = djs_tool_menu_item(DJS_CATALOG_MENU_ID, 0, esc_html(djs_catalog_menu_label()), "#");
    $parent->classes = ["menu-item", "menu-item-type-custom", "menu-item-has-children", "djs-catalog-menu"];

    $out = [];
    foreach ($items as $key => $item) {
        if (!isset($moved[$key])) {
            $out[] = $item;
            continue;
        }
        if ($key === array_key_first($moved)) {
            $out[] = $parent;
        }
        $child                   = clone $item;
        $child->menu_item_parent = (string) DJS_CATALOG_MENU_ID;
        $out[]                   = $child;
    }
    return $out;
}
add_filter("wp_nav_menu_objects", "djs_catalog_menu_group", 15, 2);
