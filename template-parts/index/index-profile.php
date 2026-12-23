<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : index-profile.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Abschnitt "profile" der Startseite: wer hinter der Website steht. Zeigt die Angaben aus
 * Customizer > Profil - Text, Bild, auf Wunsch Anschrift, Telefon und E-Mail, und den Knopf zu
 * einer Seite mit mehr. Dieselben Angaben stehen als strukturierte Daten im <head>
 * (functions/theme/site_profile.php). Ohne Profil (keine Art gewaehlt) oder ohne Text und Bild
 * bleibt der Abschnitt weg.
 */
defined("ABSPATH") || exit;

if (!function_exists("djs_site_profile") || !djs_site_profile_exists()) {
    return;
}
$profile = djs_site_profile();
$setup   = DJS_Wallstreet_Pro_Theme_Setup::instance();
$text    = trim((string) $profile["text"]);
$image   = (string) $profile["image"];
if ($text === "" && $image === "") {
    return;
}
$heading = trim((string) $setup->get("site_profile_heading"));
$heading = $heading !== "" ? $heading : (string) $profile["name"];
$person  = DJS_Site_Profile::kind((string) $profile["type"]) === "person";

$contact = [];
if ($setup->get("site_profile_show_contact")) {
    $place = trim($profile["postal_code"] . " " . $profile["city"]);
    $lines = array_filter([$profile["street"], $place]);
    if ($lines) {
        $contact[] = ["icon" => "fa-location-dot", "html" => implode("<br>", array_map("esc_html", $lines))];
    }
    if ($profile["telephone"] !== "") {
        $contact[] = ["icon" => "fa-phone", "html" => '<a href="tel:' . esc_attr(preg_replace("/[^0-9+]/", "", $profile["telephone"])) . '">' . esc_html($profile["telephone"]) . "</a>"];
    }
    if ($profile["email"] !== "") {
        $mail = antispambot($profile["email"]);
        $contact[] = ["icon" => "fa-envelope", "html" => '<a href="mailto:' . esc_attr($mail) . '">' . esc_html($mail) . "</a>"];
    }
}

$page_id = absint($setup->get("site_profile_page"));
$page_id = $page_id ? (int) apply_filters("wpml_object_id", $page_id, "page", true) : 0;
$more    = $page_id && get_post_status($page_id) === "publish" ? (string) get_permalink($page_id) : ""; ?>

<section class="section profile-section site-wrap" id="profil">
    <?php djs_section_heading(esc_html($heading), "", "h2", ["kicker" => "profile"]); ?>
    <article class="entry entry--page surface-card profile<?php echo $image !== "" ? " profile--with-image" : ""; ?>">
        <div class="entry__body profile__body">
            <?php if ($image !== "") { ?>
                <figure class="profile__media reveal">
                    <img class="profile__img" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($profile["name"]); ?>"<?php echo djs_image_loading_attrs(djs_card_image_loading()); ?>>
                </figure>
            <?php } ?>
            <div class="profile__main">
                <?php if ($heading !== $profile["name"] || ($person && $profile["job_title"] !== "")) { ?>
                    <p class="profile__name"><strong><?php echo esc_html($profile["name"]); ?></strong><?php
                        if ($person && $profile["job_title"] !== "") { ?><span class="profile__job"><?php echo esc_html($profile["job_title"]); ?></span><?php } ?></p>
                <?php }
                if ($text !== "") { ?>
                    <div class="entry-content profile__text">
                        <?php echo wpautop(wp_kses_post($text)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- mit wp_kses_post bereinigt ?>
                    </div>
                <?php }
                if ($contact) { ?>
                    <ul class="profile__contact">
                        <?php foreach ($contact as $entry) { ?>
                            <li><i class="fa-solid <?php echo esc_attr($entry["icon"]); ?>" aria-hidden="true"></i><span><?php echo $entry["html"]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oben Stueck fuer Stueck maskiert ?></span></li>
                        <?php } ?>
                    </ul>
                <?php }
                if ($more !== "") {
                    the_show_all($more, __("Learn more", "djs-wallstreet-pro"), false, "more profile");
                } ?>
            </div>
        </div>
    </article>
</section>
