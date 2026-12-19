<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

if(defined("DJS_POSTTYPE_PLUGIN")) {
    switch (get_post_type()) {
        case PORTFOLIO_POST_TYPE:
            get_template_parts(["template-single/single", "portfolio"], true, true);
            break;
        case SERVICE_POST_TYPE:
            get_template_parts(["template-single/single", "service"], true, true);
            break;
        // Aeltere Plugin-Versionen kennen den Inhaltstyp "Tool" noch nicht
        case defined("TOOL_POST_TYPE") ? TOOL_POST_TYPE : "\0":
            get_template_parts(["template-single/single", "tool"], true, true);
            break;
        // Fehler & Loesungen: ab Post-Types 1.28.0
        case defined("SOLUTION_POST_TYPE") ? SOLUTION_POST_TYPE : "\0":
            get_template_parts(["template-single/single", "solution"], true, true);
            break;
        // Ratgeber: ab Post-Types 1.29.0
        case defined("GUIDE_POST_TYPE") ? GUIDE_POST_TYPE : "\0":
            get_template_parts(["template-single/single", "guide"], true, true);
            break;
        // Mediathek: ab Post-Types 1.30.0
        case defined("MEDIA_POST_TYPE") ? MEDIA_POST_TYPE : "\0":
            get_template_parts(["template-single/single", "media"], true, true);
            break;
        default:
            get_template_parts(["template-single/single"], true, true);
            break;
    }
} else { get_template_parts(["template-single/single"], true, true); } ?>
