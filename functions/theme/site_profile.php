<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : site_profile.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Profil der Website (Unternehmen oder Person): liest die Angaben aus dem Customizer und gibt sie
 * als strukturierte Daten im <head> der Startseite aus. Der sichtbare Abschnitt der Startseite
 * (template-parts/index/index-profile.php) nimmt dieselben Angaben aus djs_site_profile().
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-site-profile.php";

/** Einstellungen des Customizers, aus denen das Profil entsteht: Feld des Profils => Schluessel. */
const DJS_SITE_PROFILE_OPTIONS = [
    "type" => "site_profile_type",
    "name" => "site_profile_name",
    "alternate_name" => "site_profile_alternate_name",
    "job_title" => "site_profile_job_title",
    "text" => "site_profile_text",
    "image" => "site_profile_image",
    "telephone" => "site_profile_telephone",
    "email" => "site_profile_email",
    "street" => "site_profile_street",
    "postal_code" => "site_profile_postal_code",
    "city" => "site_profile_city",
    "region" => "site_profile_region",
    "country" => "site_profile_country",
    "founding_date" => "site_profile_founding_date",
    "founder" => "site_profile_founder",
    "same_as" => "site_profile_same_as",
];

/**
 * Das Profil dieser Website, wie DJS_Site_Profile::FIELDS. Ohne eigenen Namen gilt der Titel der
 * Website, die Adresse ist die Startseite, das Logo das der Website. Zu den Profilen (same_as) kommen
 * die der Social-Media-Leiste. Filter djs_site_profile.
 *
 * @return array<string, mixed>
 */
function djs_site_profile(): array {
    static $profile = null;
    if ($profile !== null) {
        return $profile;
    }
    $setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $data = [];
    foreach (DJS_SITE_PROFILE_OPTIONS as $field => $option) {
        $data[$field] = $setup->get($option);
    }
    if (trim((string) $data["name"]) === "") {
        $data["name"] = wp_specialchars_decode((string) get_bloginfo("name"), ENT_QUOTES);
    }
    $data["url"] = home_url("/");
    // Die Profile der Social-Media-Leiste gehoeren derselben Person oder Firma - sie zaehlen mit.
    $data["same_as"] = array_merge(DJS_Site_Profile::urls($data["same_as"]), djs_wallstreet_social_profile_urls());
    // Das gemeinsame Logo; gibt es nur Logos je Farbschema, das des eingestellten Schemas
    $logo = absint(get_theme_mod("custom_logo")) ?: (int) djs_scheme_value("custom_logo", djs_color_scheme());
    $data["logo"] = $logo ? (string) wp_get_attachment_image_url($logo, "full") : "";

    $filtered = apply_filters("djs_site_profile", $data);
    $profile = DJS_Site_Profile::normalize(is_array($filtered) ? $filtered : $data);
    return $profile;
}

/** Gibt es ein Profil (Art gewaehlt)? */
function djs_site_profile_exists(): bool {
    return DJS_Site_Profile::exists(djs_site_profile());
}

// Strukturierte Daten: auf der Startseite, dort ist das Profil das Thema der Seite. Auf den anderen
// Seiten stuende es nur wiederholt da.
add_action("wp_head", static function (): void {
    if (!is_front_page() || is_paged()) {
        return;
    }
    $node = DJS_Site_Profile::schema(djs_site_profile());
    if (!$node || !apply_filters("djs_site_profile_schema_enabled", true)) {
        return;
    }
    $node = apply_filters("djs_site_profile_schema", ["@context" => "https://schema.org"] + $node);
    if (is_array($node) && $node) {
        echo '<script type="application/ld+json">' . wp_json_encode($node, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }
}, 20);
