<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : catalog_menu.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Was beim Loesen eines Problems hilft, unter einem Punkt des Hauptmenues ("Hilfe & Tools"): Fehler & Loesungen,
 * Ratgeber, Toolbox und Databox. Die Mediathek ist zum Anschauen da und behaelt ihren eigenen Punkt
 * ("in_menu_group" in media.php).
 *
 * Stehen mindestens zwei dieser Uebersichten in der obersten Ebene, ziehen sie beim Ausgeben in ein gemeinsames
 * Untermenue, an die Stelle der ersten; Toolbox und Databox bringen ihr eigenes Untermenue mit. Das gespeicherte Menue
 * bleibt, wie es ist: Wer die Option abschaltet, hat es wieder, und was von Hand schon unter einem anderen Punkt
 * haengt, fasst das Theme nicht an. Eine Uebersicht allein bleibt ein gewoehnlicher Punkt - ein Untermenue mit einem
 * Eintrag kostet nur einen Klick.
 *
 * Customizer > Globale Optionen: an/aus (catalog_menu_group) und die Beschriftung (catalog_menu_label). Der Punkt hat
 * kein eigenes Ziel, der Walker macht daraus einen Knopf, der nur aufklappt. Die Markierung der aktuellen Seite
 * reicht djs_menu_trail() (tool_menu.php) weiter, das danach laeuft.
 */
defined("ABSPATH") || exit;

const DJS_CATALOG_MENU_ID = DJS_TOOL_MENU_ID_BASE - 1;

/** Beschriftung des gemeinsamen Punkts; ohne eigene nennt sie Tools nur, wenn welche darunter stehen. */
function djs_catalog_menu_label(bool $with_tools = true): string {
    $label = trim((string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("catalog_menu_label"));
    if ($label !== "") {
        return $label;
    }
    return $with_tools ? __("Help & tools", "djs-wallstreet-pro") : __("Knowledge", "djs-wallstreet-pro");
}

/** Gehoert der Menuepunkt in das gemeinsame Untermenue? "tools" (Toolbox, Databox), "catalog" (die anderen) oder "". */
function djs_catalog_menu_kind(object $item): string {
    if (djs_tool_menu_overview($item) !== "") {
        return "tools";
    }
    foreach (djs_catalogs() as $pages) {
        if ($pages->is_menu_target($item)) {
            return $pages->in_menu_group() ? "catalog" : "";
        }
    }
    return "";
}

function djs_catalog_menu_group($items, $args = null) {
    if (!is_array($items) || (((array) $args)["theme_location"] ?? "") !== "primary" || !DJS_Wallstreet_Pro_Theme_Setup::instance()->get("catalog_menu_group")) {
        return $items;
    }
    // Schluessel in $items => Art; Unterpunkte gleich ausgelassen, das Menue der Tools hat Hunderte
    $moved = array_filter(array_map(static fn($item): string => (int) $item->menu_item_parent === 0 ? djs_catalog_menu_kind($item) : "", $items));
    if (count($moved) < 2) {
        return $items;
    }

    $parent          = djs_tool_menu_item(DJS_CATALOG_MENU_ID, 0, esc_html(djs_catalog_menu_label(in_array("tools", $moved, true))), "#");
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
