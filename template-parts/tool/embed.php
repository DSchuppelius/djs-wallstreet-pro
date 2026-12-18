<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : embed.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Einbettung eines Tools (<Permalink>/embed/, functions/theme/tool_embed.php): das Tool allein in
 * einer Kachel, fuer einen Rahmen (iframe) auf einer anderen Website. Aufbau wie die Seite des Tools:
 * Rahmen mit Flaeche (Glas, glass.css), darin Titel, Inhalt, Hinweis "ohne Gewaehr" und eine
 * Zeile, woher das Tool kommt - Titel und diese Zeile fuehren zur Seite des Tools.
 *
 * Kein wp_head() und wp_footer(): Darueber kaemen Kopfzeilen, Einwilligung, Statistik und die
 * Angaben fuer Suchmaschinen und Netzwerke. Skripte und Stylesheets melden Theme und Plugins wie
 * sonst an, gedruckt wird nur, was aus den erlaubten Ordnern stammt (djs_tool_embed_assets).
 * Farbschema aus ?scheme= (light, dark, auto), sonst das der Website.
 * Die Hoehe meldet assets/js/tool-embed.js der Seite, die den Rahmen zeigt.
 */
defined("ABSPATH") || exit;

$scheme = djs_tool_embed_scheme();
djs_tool_embed_assets();

$current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
$custom_css    = (string) $current_setup->get("webrit_custom_css");
$site_name     = get_bloginfo("name");
$site_icon     = has_site_icon() ? get_site_icon_url(64) : "";
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="djs-embed-root"<?php echo $scheme !== "auto" ? ' data-theme="wallstreet-' . esc_attr($scheme) . '"' : ""; ?> data-color-default="<?php echo esc_attr($scheme); ?>">

<head>
    <meta charset="<?php bloginfo("charset"); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html(wp_get_document_title()); ?></title>
    <?php wp_robots(); ?>
    <?php rel_canonical(); ?>
    <script>document.documentElement.classList.add("js");</script>
    <?php wp_print_styles(); ?>
    <?php wp_print_head_scripts(); ?>
    <?php wp_custom_css_cb(); ?>
    <?php if ($custom_css !== "") { ?>
        <style id="djs-custom-css"><?php echo wp_strip_all_tags($custom_css); ?></style>
    <?php } ?>
</head>

<body <?php body_class("djs-embed"); ?>>
    <main class="djs-embed__frame" data-embed-frame>
        <?php while (have_posts()) {
            the_post();

            $tool_id = get_the_ID();
            $is_data = djs_tool_kind($tool_id) === DJS_TOOL_KIND_DATA;
            $notice  = function_exists("djs_tool_notice") ? djs_tool_notice($tool_id) : []; ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class("djs-embed__tile"); ?>>
                <h1 class="djs-embed__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>

                <div class="entry-content">
                    <?php the_content(); ?>
                </div>

                <?php if ($notice) { ?>
                    <div class="tool-notice djs-embed__notice<?php echo !empty($notice["strict"]) ? " tool-notice--strict" : ""; ?>" role="note">
                        <span class="material-icons tool-notice__icon" aria-hidden="true">error_outline</span>
                        <p class="tool-notice__text">
                            <strong><?php echo esc_html((string) $notice["label"]); ?></strong>
                            <?php echo wp_kses_post((string) $notice["text"]); ?>
                            <?php if (!empty($notice["url"])) { ?>
                                <a href="<?php echo esc_url((string) $notice["url"]); ?>"><?php echo esc_html((string) $notice["link"]); ?></a>
                            <?php } ?>
                        </p>
                    </div>
                <?php } ?>

                <p class="djs-embed__origin">
                    <a href="<?php the_permalink(); ?>">
                        <?php if ($site_icon !== "") { ?>
                            <img src="<?php echo esc_url($site_icon); ?>" alt="" width="20" height="20" decoding="async">
                        <?php } ?>
                        <span><?php echo esc_html(sprintf(
                            /* translators: %s: name of the website */
                            $is_data ? __("A table by %s", "djs-wallstreet-pro") : __("A tool by %s", "djs-wallstreet-pro"),
                            $site_name
                        )); ?></span>
                        <span class="material-icons" aria-hidden="true">open_in_new</span>
                    </a>
                </p>
            </article>
        <?php } ?>
    </main>

    <?php wp_print_footer_scripts(); ?>
    <script><?php echo djs_inline_script("tool-embed"); ?></script>
</body>

</html>
