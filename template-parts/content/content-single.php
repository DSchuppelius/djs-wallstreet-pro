<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : content-single.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Einzelbeitrag. Der Titel steht als <h1> im Seitenbanner.
 */
defined("ABSPATH") || exit;

$has_thumb = has_post_thumbnail() && !post_password_required();
$badge     = djs_show_post_date();
// Wie bisher: ohne Beitragsbild wird der Titel bei Formaten (Video, Audio, Kurzmitteilung ...)
// im Beitrag nicht wiederholt - er steht nur im Banner, der Inhalt beginnt neben der Plakette.
$show_title = $has_thumb || !has_post_format();
// Leseansicht (Stil-Einstellung): Lesezeit und Woerter unter dem Titel, nur wenn es Text gibt
$reading = djs_reading_active() ? djs_reading_meta(get_post()) : null; ?>

<article id="post-<?php the_ID(); ?>" <?php post_class("entry entry--single surface-card"); ?>>
    <?php if ($has_thumb) { ?>
        <figure class="entry__media">
            <?php djs_lead_image("bigpost-thumb"); ?>
            <?php if ($caption = get_the_post_thumbnail_caption()) { ?>
                <figcaption><?php echo wp_kses_post($caption); ?></figcaption>
            <?php } ?>
        </figure>
    <?php } ?>

    <div class="entry__body<?php echo $badge ? " has-date-badge" : ""; ?>">
        <?php get_template_part("template-parts/content/content", "led"); ?>
        <?php if ($badge) {
            get_template_part("template-parts/content/content", "date-badge");
        } ?>
        <?php
        ob_start();
        get_template_part("template-parts/content/content", "meta-header", ["badge" => $badge, "format" => false]);
        $entry_meta = trim(ob_get_clean());
        if ($show_title || $entry_meta !== "" || $reading) { ?>
            <header class="entry__header">
                <?php echo $entry_meta; // Ausgabe des Template-Teils, dort bereits maskiert ?>
                <?php /* Titel steht als <h1> im Banner; im Beitrag wie bisher neben der Datums-Plakette wiederholt */ ?>
                <?php if ($show_title) { ?>
                    <p class="entry__title post-card__title" aria-hidden="true"><?php the_title(); ?></p>
                <?php }
                if ($reading) { ?>
                    <p class="post-meta post-meta--reading">
                        <span><span class="material-icons" aria-hidden="true">schedule</span><?php
                            /* translators: %s: reading time in minutes */
                            echo esc_html(sprintf(_n("%s min read", "%s min read", $reading["minutes"], "djs-wallstreet-pro"), number_format_i18n($reading["minutes"]))); ?></span>
                        <span><span class="material-icons" aria-hidden="true">notes</span><?php
                            /* translators: %s: number of words */
                            echo esc_html(sprintf(_n("%s word", "%s words", $reading["words"], "djs-wallstreet-pro"), number_format_i18n($reading["words"]))); ?></span>
                    </p>
                <?php } ?>
            </header>
        <?php } ?>

        <?php if (has_post_format("status")) { ?>
            <?php get_template_part("template-parts/excerpt/excerpt", "status"); ?>
        <?php } else { ?>
            <div class="entry-content<?php echo $show_title ? "" : " entry-content--untitled"; ?>">
                <?php the_content(); ?>
            </div>
        <?php } ?>

        <?php wp_link_pages([
            "before" => '<nav class="page-links" aria-label="' . esc_attr__("Page", "djs-wallstreet-pro") . '"><span>' . esc_html__("Page", "djs-wallstreet-pro") . ":</span>",
            "after"  => "</nav>",
        ]); ?>

        <?php get_template_part("template-parts/content/content", "meta-footer"); ?>
    </div>
</article>

<?php get_template_part("template-parts/content/content", "author");

if (!post_password_required() && get_post_type() === "post") {
    the_post_navigation([
        "class"     => "post-nav",
        "prev_text" => '<span class="post-nav__label">' . esc_html__("Previous post", "djs-wallstreet-pro") . '</span><span class="post-nav__title">%title</span>',
        "next_text" => '<span class="post-nav__label">' . esc_html__("Next post", "djs-wallstreet-pro") . '</span><span class="post-nav__title">%title</span>',
    ]);
}
