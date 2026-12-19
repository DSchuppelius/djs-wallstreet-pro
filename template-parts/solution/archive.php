<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht "Fehler und Loesungen" (Archiv des Inhaltstyps, Seiten der Systeme). Die Ansicht
 * (Suchfeld oder Ereignisprotokoll) kommt aus den Einstellungen des Post-Types-Plugins, Besucher
 * wechseln sie mit ?view=. Mit ?system=<Kurzname> oder auf der Seite eines Systems stehen nur
 * dessen Eintraege da.
 */
defined("ABSPATH") || exit;

get_template_parts(["template-parts/index/index", "banner"], true);

djs_layout_start(["sidebar" => "none", "class" => "page-full-width solution-overview"]);

$system = djs_solution_pages()->area();
$view   = djs_solution_view();
$args   = [
    "system"  => $system,
    "entries" => djs_solution_pages()->entries($system ? $system["slug"] : ""),
    "view"    => $view,
];

if (!$args["entries"]) { ?>
    <article class="entry entry--page surface-card">
        <div class="entry__body">
            <div class="entry-content">
                <p><?php esc_html_e("There is no entry for this system yet.", "djs-wallstreet-pro"); ?></p>
                <p><a class="btn btn-primary btn-sm" href="<?php echo esc_url(djs_solution_archive_url()); ?>"><?php esc_html_e("Show all entries", "djs-wallstreet-pro"); ?></a></p>
            </div>
        </div>
    </article>
<?php } else {
    get_template_part("template-parts/solution/overview", $view, $args);
    // Strukturierte Daten: alle gezeigten Eintraege (dieselbe Liste wie die der Toolbox)
    djs_tool_overview_schema($args["entries"], djs_solution_pages()->heading(), djs_solution_pages()->canonical());
}

djs_layout_end();
get_footer();
