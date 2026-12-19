<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : foot.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Fuss einer Uebersicht: auf einer Seite, die nur ihre eigenen Eintraege zeigt, der Weg zur gemeinsamen
 * Uebersicht der Hauptseite. $args: hub (["url", "title"] oder leer).
 */
defined("ABSPATH") || exit;

$hub = (array) ($args["hub"] ?? []);
if (!$hub) {
    return;
} ?>
<p class="catalog-foot"><?php
    /* translators: %s: link to the shared overview of all sites, with the name of that site's address */
    printf(
        esc_html__("The entries of all websites are collected at %s.", "djs-wallstreet-pro"),
        '<a href="' . esc_url($hub["url"]) . '">' . esc_html($hub["title"] . " (" . (djs_tool_link_host($hub["url"]) ?: (string) wp_parse_url($hub["url"], PHP_URL_HOST)) . ")") . "</a>"
    ); ?></p>
