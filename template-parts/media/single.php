<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Eintrag der Mediathek (zwischen get_header und get_footer): der Player aus dem Inhalt - er laedt wie ueberall erst nach
 * der Einwilligung -, daneben Laufzeit, Sender, Thema und Frist, darunter passende Videos. Gibt es das Video nicht mehr,
 * steht an seiner Stelle der Hinweis von DJS-Wallstreet-Pro Extensions mit der Suche nach dem Titel.
 */
defined("ABSPATH") || exit;

get_template_part("template-parts/index/index", "banner");

djs_layout_start(["sidebar" => "none", "class" => "page-full-width media-page"]);

while (have_posts()) {
    the_post();

    $post    = get_post();
    $post_id = (int) $post->ID;
    $locked  = post_password_required($post);
    $media   = $locked ? null : djs_media_facts($post);
    $gone    = ($media["state"] ?? "") === "gone";
    $path    = djs_tools_area_path($post_id, MEDIA_TAXONOMY);
    $key     = djs_media_key(["blog_id" => get_current_blog_id(), "id" => $post_id]);
    $kind    = djs_media_kind_of_post($post_id);
    // Ohne eigenen Text der Kurztext des Anbieters, mit seinem Namen
    $text    = $media && djs_tool_summary($post, 260) === "" ? djs_media_summary($post) : "";

    // Eckdaten: Bezeichnung => HTML (maskiert)
    $facts = [];
    if ($media) {
        $facts[__("Running time", "djs-wallstreet-pro")] = $gone ? "" : esc_html(djs_media_length($media + ["wave" => $media["file"] !== "" && function_exists("djs_media_wave") ? djs_media_wave($post_id, $media["file"])["wave"] : []]));
        $facts[$gone ? __("Formerly at", "djs-wallstreet-pro") : __("Channel or series", "djs-wallstreet-pro")] = esc_html(djs_media_source($media));
    }
    if ($path) {
        $facts[__("Topic", "djs-wallstreet-pro")] = '<a href="' . esc_url(djs_media_collection_of($path, $kind)) . '">' . esc_html((string) end($path)["name"]) . "</a>";
    }
    $facts[__("Presented on", "djs-wallstreet-pro")] = esc_html((string) get_the_date());
    if ($media && !$gone && $media["until"] !== "") {
        $facts[__("Available until", "djs-wallstreet-pro")] = esc_html(djs_catalog_date($media["until"], true));
    } ?>

    <div class="catalog-page">
        <article id="post-<?php the_ID(); ?>" <?php post_class("entry entry--page surface-card"); ?>>
            <div class="entry__body">
                <div class="entry-content media-body"><?php the_content();
                    if ($text !== "") { ?><p class="media-body__text"><?php echo esc_html($text);
                        if ($media["sender"] !== "") { ?> <span class="media-body__credit"><?php
                            /* translators: %s: name of a broadcaster */
                            echo esc_html(sprintf(__("(Text: %s)", "djs-wallstreet-pro"), $media["sender"])); ?></span><?php } ?></p><?php } ?></div>
                <?php wp_link_pages([
                    "before" => '<nav class="page-links" aria-label="' . esc_attr__("Page", "djs-wallstreet-pro") . '"><span>' . esc_html__("Page", "djs-wallstreet-pro") . ":</span>",
                    "after"  => "</nav>",
                ]); ?>
            </div>
        </article>

        <div class="catalog-page__side">
            <section class="catalog-box surface-card" aria-label="<?php esc_attr_e("At a glance", "djs-wallstreet-pro"); ?>">
                <dl class="catalog-facts">
                    <?php foreach (array_filter($facts) as $label => $value) { ?>
                        <div><dt><?php echo esc_html($label); ?></dt><dd><?php echo $value; // oben maskiert ?></dd></div>
                    <?php } ?>
                </dl>
            </section>
            <?php if ($media && !$gone) { ?>
                <section class="catalog-box surface-card" aria-labelledby="media-later" data-script-only>
                    <h2 class="catalog-box__title" id="media-later"><?php esc_html_e("For later", "djs-wallstreet-pro"); ?></h2>
                    <?php get_template_part("template-parts/media/marks", null, ["key" => $key, "seen" => djs_media_can_be_seen($kind)]); ?>
                    <p class="media-note"><?php esc_html_e("Stays in this browser and is not transmitted.", "djs-wallstreet-pro"); ?></p>
                </section>
            <?php }
            get_template_part("template-parts/content/filler"); ?>
        </div>
    </div>

    <?php get_template_part("template-parts/media/related", null, ["post_id" => $post_id, "gone" => $gone, "path" => $path]);

    // Spenden-Abschnitt (Customizer: Globale Optionen > Unterstuetzung)
    echo djs_support_box("media", "surface-card", $kind);

    comments_template("", true);
}

djs_layout_end();
