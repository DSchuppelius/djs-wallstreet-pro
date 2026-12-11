<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : search.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

$found = (int) djs_main_query()->found_posts;

get_template_parts(["template-parts/index/index", "banner"], true);

djs_layout_start(["class" => "search"]); ?>

<?php /* Kein Suchfeld hier: Die Suche steht schon im Kopf der Seite und in der Seitenleiste;
         ohne Treffer bringt die Meldung darunter ihr eigenes Feld mit. Dafuer Reiter, die die
         Treffer nach Art filtern (functions/theme/search.php). */ ?>
<div class="search-head surface-card">
    <p class="search-head__count">
        <?php printf(
            /* translators: %s: number of results */
            esc_html(_n("%s result", "%s results", $found, "djs-wallstreet-pro")),
            "<strong>" . esc_html(number_format_i18n($found)) . "</strong>"
        ); ?>
        <span class="search-head__query">&bdquo;<?php echo esc_html(get_search_query()); ?>&ldquo;</span>
    </p>
    <?php echo djs_search_tabs_html(); ?>
</div>

<?php djs_blog_loop(null, ["context" => "archive"]);
djs_layout_end();

get_footer();
