<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : hit.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Eintrag als Zeile: Fehlercode, Titel, kurze Loesung, System und Stand. Steht in der Ansicht eines
 * Systems, unter einem Eintrag ("Mehr zu ...") und zwischen Beitraegen in der Suche.
 * $args: entry (Eintrag aus djs_solutions_catalog), sonst wie template-parts/catalog/hit.php.
 */
defined("ABSPATH") || exit;

$args  = (array) ($args ?? []);
$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
djs_catalog_stylesheet("solutions");
$code = djs_solution_codes((string) $entry["code"])[0] ?? "";
get_template_part("template-parts/catalog/hit", null, [
    "url"   => $entry["url"],
    "title" => $entry["title"],
    "icon"  => djs_solution_pages()->icon($entry),
    "badge" => $code !== "" ? '<code class="solution-badge">' . djs_solution_code_html($code) . "</code>" : "",
    "text"  => $entry["fix"] !== "" ? djs_solution_html((string) $entry["fix"]) : esc_html((string) $entry["text"]),
    "meta"  => djs_solution_meta_line($entry),
] + $args);
