<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
// Toolbox / Databox: eigene Uebersicht aus dem Katalog des Post-Types-Plugins
if (djs_is_tool_overview()) {
    get_template_part("template-parts/tool/archive");
    return;
}

global $archive_type;

$archive_type = null;
get_template_part("template-parts/archive/archive"); ?>