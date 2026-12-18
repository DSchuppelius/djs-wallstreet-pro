<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : customizer-profile.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Customizer > Profil: wer hinter der Website steht (Unternehmen oder Person). Einmal gepflegt,
 * zweimal gezeigt - als Abschnitt "profile" der Startseite und als strukturierte Daten fuer
 * Suchmaschinen (functions/theme/site_profile.php).
 */
defined("ABSPATH") || exit;

/**
 * Bezeichnungen der Arten aus functions/theme/site-profile-types.json fuer die Auswahl.
 * Jede Art dort braucht hier eine (tests/site-profile.test.php).
 *
 * @return array<string, string>
 */
function djs_site_profile_type_labels(): array {
    return [
        "Person" => __("Person", "djs-wallstreet-pro"),
        "Organization" => __("Organization (company, association)", "djs-wallstreet-pro"),
        "LocalBusiness" => __("Local business", "djs-wallstreet-pro"),
        "ProfessionalService" => __("Professional service (agency, consultancy, IT)", "djs-wallstreet-pro"),
        "AccountingService" => __("Tax consultancy, accounting", "djs-wallstreet-pro"),
        "LegalService" => __("Law firm, notary", "djs-wallstreet-pro"),
        "MedicalBusiness" => __("Medical practice", "djs-wallstreet-pro"),
        "Store" => __("Shop", "djs-wallstreet-pro"),
    ];
}

class theme_profile_customizer extends DJS_Theme_Customizer {

    public function customize_register_panel($wp_customize) {
        // kein eigenes Panel - der Bereich steht auf der obersten Ebene
    }

    public function customize_register_section($wp_customize) {
        $wp_customize->add_section("site_profile", [
            "title" => esc_html__("Profile (company or person)", "djs-wallstreet-pro"),
            "description" => esc_html__("Who is behind this website. Search engines get these details as structured data on the home page. The home page section named profile shows them to visitors - enable and position it in the theme layout manager.", "djs-wallstreet-pro"),
            "priority" => 125,
        ]);
    }

    public function customize_register_settings_and_controls($wp_customize) {
        $text = static function (string $label, string $description = ""): array {
            return ["label" => $label, "section" => "site_profile", "type" => "text"] + ($description !== "" ? ["description" => $description] : []);
        };

        $this->option($wp_customize, "site_profile_type", [
            "label" => esc_html__("Kind of profile", "djs-wallstreet-pro"),
            "description" => esc_html__("Without a kind there is no profile: no structured data and no section.", "djs-wallstreet-pro"),
            "section" => "site_profile",
            "type" => "select",
            "choices" => ["" => esc_html__("No profile", "djs-wallstreet-pro")] + array_map("esc_html", djs_site_profile_type_labels()),
        ], ["sanitize_callback" => "djs_sanitize_site_profile_type"]);

        $this->option($wp_customize, "site_profile_name", $text(
            esc_html__("Name", "djs-wallstreet-pro"),
            esc_html__("Name of the company or person. Empty: the site title.", "djs-wallstreet-pro")
        ));
        $this->option($wp_customize, "site_profile_alternate_name", $text(esc_html__("Other name or short name", "djs-wallstreet-pro")));
        $this->option($wp_customize, "site_profile_job_title", $text(
            esc_html__("Job title", "djs-wallstreet-pro"),
            esc_html__("Only for a person.", "djs-wallstreet-pro")
        ));

        $this->option($wp_customize, "site_profile_heading", $text(
            esc_html__("Heading of the section", "djs-wallstreet-pro"),
            esc_html__("Empty: the name.", "djs-wallstreet-pro")
        ));

        $id = $this->theme_options_name . "[site_profile_text]";
        $wp_customize->add_setting($id, [
            "capability" => "edit_theme_options",
            "sanitize_callback" => "wp_kses_post",
            "type" => "option",
        ]);
        $wp_customize->add_control(new DJS_Editor_Customize_Control($wp_customize, $id, [
            "label" => esc_html__("Text", "djs-wallstreet-pro"),
            "description" => esc_html__("Shown in the section. Search engines get the beginning as description.", "djs-wallstreet-pro"),
            "section" => "site_profile",
        ]));

        $id = $this->theme_options_name . "[site_profile_image]";
        $wp_customize->add_setting($id, [
            "capability" => "edit_theme_options",
            "sanitize_callback" => "esc_url_raw",
            "type" => "option",
        ]);
        $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, $id, [
            "label" => esc_html__("Picture (portrait, office, team)", "djs-wallstreet-pro"),
            "section" => "site_profile",
        ]));

        $this->option($wp_customize, "site_profile_telephone", $text(esc_html__("Phone", "djs-wallstreet-pro")));
        $this->option($wp_customize, "site_profile_email", $text(esc_html__("Email", "djs-wallstreet-pro")), ["sanitize_callback" => "sanitize_email"]);
        $this->option($wp_customize, "site_profile_street", $text(esc_html__("Street and number", "djs-wallstreet-pro")));
        $this->option($wp_customize, "site_profile_postal_code", $text(esc_html__("Postal code", "djs-wallstreet-pro")));
        $this->option($wp_customize, "site_profile_city", $text(esc_html__("City", "djs-wallstreet-pro")));
        $this->option($wp_customize, "site_profile_region", $text(esc_html__("Region or state", "djs-wallstreet-pro")));
        $this->option($wp_customize, "site_profile_country", $text(
            esc_html__("Country", "djs-wallstreet-pro"),
            esc_html__("Two letters, for example DE.", "djs-wallstreet-pro")
        ));
        $this->option($wp_customize, "site_profile_show_contact", [
            "label" => esc_html__("Show address, phone and email in the section", "djs-wallstreet-pro"),
            "description" => esc_html__("Search engines get them either way.", "djs-wallstreet-pro"),
            "section" => "site_profile",
            "type" => "checkbox",
        ], ["sanitize_callback" => "wp_validate_boolean"]);

        $this->option($wp_customize, "site_profile_founding_date", $text(
            esc_html__("Founded", "djs-wallstreet-pro"),
            esc_html__("Year (2000) or date (2000-04-01). Only for a company.", "djs-wallstreet-pro")
        ), ["sanitize_callback" => "djs_sanitize_site_profile_date"]);
        $this->option($wp_customize, "site_profile_founder", $text(
            esc_html__("Founder", "djs-wallstreet-pro"),
            esc_html__("Only for a company.", "djs-wallstreet-pro")
        ));

        $this->option($wp_customize, "site_profile_same_as", [
            "label" => esc_html__("Profiles elsewhere", "djs-wallstreet-pro"),
            "description" => esc_html__("One address per line: social networks, business directories, Wikipedia. Tells search engines that these belong to the same company or person.", "djs-wallstreet-pro")
                . " " . esc_html__("Profiles from the social media bar are added automatically.", "djs-wallstreet-pro"),
            "section" => "site_profile",
            "type" => "textarea",
        ], ["sanitize_callback" => "djs_sanitize_site_profile_urls"]);

        $this->option($wp_customize, "site_profile_page", [
            "label" => esc_html__("Page with more", "djs-wallstreet-pro"),
            "description" => esc_html__("The section gets a button to this page.", "djs-wallstreet-pro"),
            "section" => "site_profile",
            "type" => "dropdown-pages",
        ], ["sanitize_callback" => "absint"]);
    }
}

function djs_sanitize_site_profile_type($value): string {
    return DJS_Site_Profile::kind((string) $value) !== "" ? (string) $value : "";
}

function djs_sanitize_site_profile_date($value): string {
    return DJS_Site_Profile::date(sanitize_text_field((string) $value));
}

function djs_sanitize_site_profile_urls($value): string {
    return implode("\n", array_map("esc_url_raw", DJS_Site_Profile::urls((string) $value)));
}

djs_register_customizer("theme_profile_customizer");
