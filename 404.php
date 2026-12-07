<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : 404.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */

get_template_parts(["template-parts/index/index", "banner"], true); ?>

<?php /* Wie bisher: Fehlermeldung gross und mittig ueber dem abgedunkelten Seitenkopf, ohne Inhaltsrahmen */ ?>
<main id="main" class="error-404 error_404" aria-labelledby="error-404-title">
    <div class="error-404__inner">
        <p class="error-404__code" aria-hidden="true"><?php esc_html_e("Error 404", "djs-wallstreet-pro"); ?></p>
        <h2 id="error-404-title" class="error-404__title"><?php esc_html_e("Oops! Page not found", "djs-wallstreet-pro"); ?></h2>
        <p class="error-404__text"><?php esc_html_e("We are sorry, but the page you are looking for does not exist.", "djs-wallstreet-pro"); ?></p>
        <?php
        /* Die Adresse verraet meist, was gesucht wurde: passende Tools (auch umgezogene auf
           Schwesterseiten), Beitraege und Seiten - functions/theme/not_found.php */
        $suggestions = function_exists("djs_404_suggestions") ? djs_404_suggestions() : [];
        if ($suggestions) { ?>
            <nav class="error-404__hits" aria-labelledby="error-404-hits">
                <h3 id="error-404-hits" class="error-404__hits-title"><?php esc_html_e("Perhaps you were looking for this:", "djs-wallstreet-pro"); ?></h3>
                <ul>
                    <?php foreach ($suggestions as $hit) { ?>
                        <li>
                            <a href="<?php echo esc_url($hit["url"]); ?>">
                                <span class="material-icons" aria-hidden="true"><?php echo esc_html($hit["icon"]); ?></span>
                                <span class="error-404__hit-title"><?php echo esc_html($hit["title"]); ?></span>
                                <?php if ($hit["site"] !== "") { ?><span class="error-404__hit-site"><?php echo esc_html($hit["site"]); ?></span><?php } ?>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
            </nav>
        <?php } ?>
        <a class="btn btn-primary more back" href="<?php echo esc_url(home_url("/")); ?>">
            <?php esc_html_e("Go back", "djs-wallstreet-pro"); ?><span class="material-icons" aria-hidden="true">fast_rewind</span>
        </a>
        <?php /* Weiter statt nur zurueck: wo es sie gibt, die Toolbox. Gesucht wird im Seitenkopf - die Suche dort kennt auch die Tools */ ?>
        <?php if (function_exists("djs_tools_available") && djs_tools_available()) { ?>
            <p class="error-404__more"><a href="<?php echo esc_url(djs_tool_archive_url()); ?>"><?php echo esc_html(djs_tool_overview_title(DJS_TOOL_KIND_TOOL)); ?></a></p>
        <?php } ?>
    </div>
</main>

<?php get_footer();
