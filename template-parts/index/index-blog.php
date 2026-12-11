<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : index-blog.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

$current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
get_template_part("template-parts/home/blog/blog-layout", $current_setup->get("home_blog_design"));
?>