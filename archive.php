<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

// Toolbox / Databox: eigene Uebersicht aus dem Katalog des Post-Types-Plugins
if (djs_is_tool_overview()) {
    get_template_part("template-parts/tool/archive");
    return;
}

// Fehler & Loesungen: Suchfeld oder Ereignisprotokoll, ebenfalls aus dem Katalog des Plugins
if (djs_solution_pages()->is_overview()) {
    get_template_part("template-parts/solution/archive");
    return;
}

// Ratgeber: angefangene und alle, ebenfalls aus dem Katalog des Plugins
if (djs_guide_pages()->is_overview()) {
    get_template_part("template-parts/guide/archive");
    return;
}

// Mediathek: Regal, Abendprogramm, Katalog und die Seite der Aufnahmen
if (djs_media_pages()->is_overview()) {
    get_template_part("template-parts/media/archive");
    return;
}

get_template_part("template-parts/archive/archive"); ?>