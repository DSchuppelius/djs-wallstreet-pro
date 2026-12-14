<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : navbar-logo.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

// Logo je Farbschema (color_schemes.php): eines fuer alle oder je Schema ein eigenes
$has_logo  = djs_has_logo();
$show_text = display_header_text();
$home_url  = esc_url(home_url("/"));
// Der Seitenname ist nie die Hauptueberschrift: Jede Startseite bringt ihre eigene <h1> mit (Slider,
// Banner oder die unsichtbare Ueberschrift in template/homepage.php) - eine zweite verwirrt.
$title_tag = "p"; ?>

<div class="site-logo-area <?php echo $has_logo ? "with-Logo" : "no-Logo"; ?> <?php echo $show_text ? "with-Text" : "no-Text"; ?>">
    <?php if ($has_logo) { ?>
        <a class="site-logo" href="<?php echo $home_url; ?>" rel="home">
            <?php echo djs_logo_markup(); ?>
        </a>
    <?php } ?>

    <?php if ($show_text) { ?>
        <div class="site-branding-text">
            <<?php echo $title_tag; ?> class="site-title">
                <a href="<?php echo $home_url; ?>" rel="home"><?php bloginfo("name"); ?></a>
            </<?php echo $title_tag; ?>>
            <?php $description = get_bloginfo("description", "display");
            if ($description || is_customize_preview()) { ?>
                <p class="site-description"><?php echo esc_html($description); ?></p>
            <?php } ?>
        </div>
    <?php } ?>
</div>
