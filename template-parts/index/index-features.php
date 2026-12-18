<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : index-features.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Feature-Sektion: Bild + bis zu drei Merkmale (Customizer des Post-Types-Plugins).
 */
defined("ABSPATH") || exit;

$pt = djs_pt();
if (!$pt || !$pt->get("theme_feature_enabled")) {
    return;
}
$image    = (string) $pt->get("theme_feature_image");
$link     = (string) $pt->get("feature_image_link");
$new_tab  = (bool) $pt->get("image_link_target");
$bg       = (string) $pt->get("theme_feature_background");
$features = [];
foreach (["first", "second", "third"] as $n) {
    $f = [
        "icon"  => (string) $pt->get("theme_{$n}_feature_icon"),
        "title" => (string) $pt->get("theme_{$n}_title"),
        "text"  => (string) $pt->get("theme_{$n}_description"),
    ];
    if ($f["icon"] !== "" || $f["title"] !== "" || $f["text"] !== "") {
        $features[] = $f;
    }
} ?>

<section class="section section--bleed features-section<?php echo $pt->get("theme_feature_background_fixed") ? " section--fixed-bg" : ""; ?>"<?php echo djs_section_background_attributes($bg); // phpcs:ignore WordPress.Security.EscapeOutput -- Adresse mit esc_url entschaerft ?>>
    <div class="section--bleed__overlay">
        <div class="site-wrap features<?php echo $image ? " features--with-image" : ""; ?>">
            <?php if ($image) { ?>
                <div class="features__media reveal">
                    <?php if ($link) { ?><a href="<?php echo esc_url($link); ?>" <?php blank_target($new_tab); ?><?php echo $new_tab ? ' rel="noopener"' : ""; ?>><?php } ?>
                    <?php // Verlinkt ist das Bild der einzige Inhalt des Links - sein Alternativtext ist dann dessen Name
                    $image_alt = $link ? trim(wp_strip_all_tags((string) $pt->get("theme_feature_title"))) : "";
                    $image_alt = $link && $image_alt === "" ? wp_strip_all_tags(get_bloginfo("name")) : $image_alt; ?>
                    <?php // Aus der Mediathek mit Breite, Hoehe und srcset: Der Platz steht fest, bevor das Bild
                    // (lazy) laedt - ohne Masse stand es mit 0 px Hoehe da, und beim Scrollen rutschte der
                    // Inhalt darunter weg. Die Zuordnung Adresse -> Mediathek kostet eine Abfrage, sie bleibt
                    // einen Tag gemerkt (wie beim Bannerbild).
                    $cache_key = "djs_ws_feature_" . md5($image);
                    $image_id  = get_transient($cache_key);
                    if ($image_id === false) {
                        $image_id = (int) attachment_url_to_postid($image);
                        set_transient($cache_key, $image_id, DAY_IN_SECONDS);
                    }
                    $image_tag = $image_id ? wp_get_attachment_image((int) $image_id, "full", false, ["class" => "features__img features-img", "alt" => $image_alt] + djs_card_image_loading()) : "";
                    if ($image_tag !== "") {
                        echo $image_tag; // phpcs:ignore WordPress.Security.EscapeOutput -- von WordPress gebaut und entschaerft
                    } else { ?>
                        <img class="features__img features-img" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($image_alt); ?>"<?php echo djs_image_loading_attrs(djs_card_image_loading()); ?>>
                    <?php } ?>
                    <?php if ($link) { ?></a><?php } ?>
                </div>
            <?php } ?>
            <div class="features__body">
                <?php if ($pt->get("theme_feature_title")) { ?>
                    <h2 class="features__title features-title"><?php echo wp_kses_post($pt->get("theme_feature_title")); ?></h2>
                <?php } ?>
                <ul class="features__list">
                    <?php foreach ($features as $f) { ?>
                        <li class="feature-item reveal">
                            <?php if ($f["icon"] !== "") { ?>
                                <span class="feature-item__icon" aria-hidden="true"><i class="fa <?php echo esc_attr($f["icon"]); ?>"></i></span>
                            <?php } ?>
                            <div>
                                <?php if ($f["title"] !== "") { ?><h3 class="feature-item__title"><?php echo wp_kses_post($f["title"]); ?></h3><?php } ?>
                                <?php if ($f["text"] !== "") { ?><p class="feature-item__text"><?php echo wp_kses_post($f["text"]); ?></p><?php } ?>
                            </div>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </div>
    </div>
</section>
