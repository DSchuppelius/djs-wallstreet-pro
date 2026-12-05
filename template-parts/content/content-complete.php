<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : content-complete.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Seiteninhalt (page.php und die Seitentemplates). Titel steht im Seitenbanner.
 * $args: footer (callable) gibt eine Abschlusszeile am Ende der Kachel aus,
 *        corner (callable) etwas fuer die Ecke oben rechts des Textfelds (z. B. das Hinweis-Symbol eines Tools).
 */

$has_thumb = has_post_thumbnail() && !post_password_required(); ?>

<article id="post-<?php the_ID(); ?>" <?php post_class("entry entry--page surface-card"); ?>>
    <?php if ($has_thumb) { ?>
        <figure class="entry__media">
            <?php the_post_thumbnail("fullpost-thumb", ["class" => "entry__img", "loading" => "eager", "fetchpriority" => "high"]); ?>
        </figure>
    <?php } ?>

    <?php $badge = djs_show_post_date(); ?>
    <div class="entry__body<?php echo $badge ? " has-date-badge" : ""; ?>">
        <?php if ($badge) {
            get_template_part("template-parts/content/content", "date-badge");
        } ?>
        <?php get_template_part("template-parts/content/content", "meta-header", ["badge" => $badge, "format" => false]); ?>
        <?php if ($badge) { /* Titel steht als <h1> im Banner; neben der Plakette wie bisher wiederholt */ ?>
            <p class="entry__title post-card__title" aria-hidden="true"><?php the_title(); ?></p>
        <?php } ?>

        <div class="entry-content">
            <?php // Ecke oben rechts des Textfelds (nicht des Bildes): schwebt rechts, der Text laeuft daran vorbei
            if (isset($args["corner"]) && is_callable($args["corner"])) {
                $args["corner"]();
            } ?>
            <?php the_content(); ?>
        </div>

        <?php wp_link_pages([
            "before" => '<nav class="page-links" aria-label="' . esc_attr__("Page", "djs-wallstreet-pro") . '"><span>' . esc_html__("Page", "djs-wallstreet-pro") . ":</span>",
            "after"  => "</nav>",
        ]); ?>

        <?php get_template_part("template-parts/content/content", "meta-footer"); ?>

        <?php // Abschluss innerhalb der Kachel, z. B. "Merken" unter einem Tool (template-parts/tool/single.php)
        if (isset($args["footer"]) && is_callable($args["footer"])) {
            $args["footer"]();
        } ?>
    </div>
</article>
