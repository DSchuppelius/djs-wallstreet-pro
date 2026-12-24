<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : sidebar.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

// Leseansicht (Stil-Einstellung): zuerst das Inhaltsverzeichnis des Beitrags, die Widgets am Ende der Spalte
$toc     = djs_reading_toc_shown();
$widgets = is_active_sidebar("sidebar_primary");
if (!$widgets && !$toc) {
    return;
} ?>
<aside class="layout__sidebar" aria-label="<?php esc_attr_e("Sidebar", "djs-wallstreet-pro"); ?>">
    <?php if ($toc) {
        get_template_part("template-parts/content/reading-toc", null, ["toc" => $toc, "post" => get_queried_object()]);
    }
    /* Wie bisher: Widgets in einer eigenen Flaeche, die Fuellflaeche getrennt darunter */
    if ($widgets) { ?>
        <div class="sidebar-section <?php with_filler(); ?>">
            <?php dynamic_sidebar("sidebar_primary"); ?>
        </div>
    <?php }
    get_template_part("template-parts/content/filler"); ?>
</aside>
