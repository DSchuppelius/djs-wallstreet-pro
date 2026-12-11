<?php
/* Template Name: Home Page
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : homepage.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

get_header();

get_template_part("template-parts/index/index", "slider");
// Hauptinhalt als Landmark (Screenreader, "Zum Inhalt springen")
echo '<main id="main">';
// Die Startseite besteht aus Abschnitten mit eigenen Ueberschriften (h2). Bringt der Slider keine
// Hauptueberschrift mit (Slider Revolution, kein Slider, Slide ohne Untertitel), steht sie fuer
// Suchmaschinen und Screenreader hier - ohne das Bild zu aendern.
if (!DJS_Context::get("home_h1")) {
    $tagline = trim((string) get_bloginfo('description', 'display'));
    echo '<h1 class="screen-reader-text">' . esc_html(get_bloginfo('name', 'display')) . ($tagline !== '' ? ' – ' . esc_html($tagline) : '') . '</h1>';
}
get_template_part("template-parts/index/selector");
echo '</main>';

get_footer();
?>