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
 *        corner (callable) etwas fuer rechts in der Kopfzeile, ohne Kopfzeile oben rechts im Text (z. B. das Hinweis-Symbol eines Tools).
 */

$has_thumb = has_post_thumbnail() && !post_password_required(); ?>

<article id="post-<?php the_ID(); ?>" <?php post_class("entry entry--page surface-card"); ?>>
    <?php if ($has_thumb) { ?>
        <figure class="entry__media">
            <?php the_post_thumbnail("fullpost-thumb", ["class" => "entry__img", "loading" => "eager", "fetchpriority" => djs_lead_priority()]); ?>
        </figure>
    <?php } ?>

    <?php $badge = djs_show_post_date(); ?>
    <div class="entry__body<?php echo $badge ? " has-date-badge" : ""; ?>">
        <?php if ($badge) {
            get_template_part("template-parts/content/content", "date-badge");
        } ?>
        <?php // Kopfzeile (Datum, Kommentare). Gibt es sie, steht das Ecksymbol rechts in dieser Zeile -
        // sonst schwebt es oben rechts im Text.
        $corner = isset($args["corner"]) && is_callable($args["corner"]) ? $args["corner"] : null;
        ob_start();
        get_template_part("template-parts/content/content", "meta-header", ["badge" => $badge, "format" => false]);
        $meta_head = (string) ob_get_clean();
        if ($corner && trim($meta_head) !== "") { ?>
            <div class="entry__head">
                <?php echo $meta_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ausgabe eines Template-Teils ?>
                <?php $corner();
                $corner = null; ?>
            </div>
        <?php } else {
            echo $meta_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ausgabe eines Template-Teils
        } ?>
        <?php if ($badge) { /* Titel steht als <h1> im Banner; neben der Plakette wie bisher wiederholt */ ?>
            <p class="entry__title post-card__title" aria-hidden="true"><?php the_title(); ?></p>
        <?php } ?>

        <div class="entry-content">
            <?php // Ohne Kopfzeile: Ecke oben rechts des Textfelds (nicht des Bildes), der Text laeuft daran vorbei
            if ($corner) {
                $corner();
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
