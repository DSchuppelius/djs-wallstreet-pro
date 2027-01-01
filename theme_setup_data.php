<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : theme_setup_data.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

if (defined('DJS_CORE_PLUGIN_CLASSES_PATH') && file_exists(DJS_CORE_PLUGIN_CLASSES_PATH . 'djs_setup.php')) {
    require_once DJS_CORE_PLUGIN_CLASSES_PATH . 'djs_setup.php';
} else {
    add_action('admin_notices', function () {
        echo '<div class="notice notice-error"><p>' . esc_html__('The DJS-Wallstreet-Pro-Core plugin is required for this theme.', "djs-wallstreet-pro") . '</p></div>';
    });
}

class DJS_Wallstreet_Pro_Theme_Setup extends DJS_Setup {
    private static $instance = null;

    // @return plugin|null
    public static function instance() {
        // Only run these methods if they haven't been ran previously
        if (null === self::$instance) {
            self::$instance = new DJS_Wallstreet_Pro_Theme_Setup();
            self::$instance->load_current_setup();
        }

        // Always return the instance
        return self::$instance;
    }

    /**
     * Voreinstellung eines Schluessels, unabhaengig davon, was gespeichert ist. Damit koennen
     * Getter und Customizer auf denselben Wert zurueckfallen, statt ihn zu wiederholen.
     */
    public function get_default(string $key) {
        return $this->get_initial_setup()[$key] ?? null;
    }

    protected function get_initial_setup() {
        static $initial_setup = null;

        if ($initial_setup !== null) {
            return $initial_setup;
        }

        // Die Link-/Tab-Defaults der einzelnen Netzwerke kommen aus functions/theme/social_networks.php
        $initial_setup = array_merge([
            "border_base" => 20,
            "border_bigbase" => 40,
            "border_smallbase" => 10,
            "border_verysmallbase" => 5,
            "input_base" => 0.25,

            // Logo and favicon header
            "yearformat" => "Y",
            "monthyearformat" => "F Y",
            "fulldateformat" => "jS F Y",
            "fulldatetimeformat" => "jS F Y - h:i a",
            "technicalfulldatetimeformat" => "Y-m-d\TH:i:sP",
            "upload_image_favicon" => "",
            "stylesheet" => "default.css",
            "color_mode" => "scheme",
            "color_mode_toggle" => false,
            "font_size_controls_enabled" => true,
            "google_analytics" => "",
            "webrit_custom_css" => "",
            "link_color" => "#00c2a9",
            "addframe" => false,
            "contextmenu_enabled" => true,
            "addflexelements" => false,
            "flexelements" => false,
            "page_fader_enabled" => false,
            "page_soft_transition" => false,
            "fixedheader_enabled" => false,
            "fixedfooter_enabled" => false,
            "bigborder" => false,
            // Akzentstil: classic = Kante links und Trennlinie mit Balken und Raute, light = Lichtlinie (accent.css)
            "accent_style" => "classic",
            // Kachelstil: Aufbau der Karten von Toolbox und Databox, classic = wie bisher (tile_style.php, tiles.css)
            "tile_style" => "classic",
            // Stil-Einstellungen: jeweils der erste Wert = wie bisher (functions/theme/style_options.php)
            "surface_tone" => "classic",
            "light_effect" => "off",
            "title_weight" => "light",
            "button_style" => "gloss",
            "section_head" => "center",
            "header_scrolled" => "bar",
            "reading_view" => "widgets",
            "text_justify" => "auto",
            "sidebar_icons" => "plain",
            "media_shelf" => "spines",
            "media_crates" => "spines",
            // Rubriken des Kopfs "Gross mit Kennung": leer = Name aus djs_section_kicker_defaults()
            "section_kicker_blog" => "",
            "section_kicker_tools" => "",
            "section_kicker_portfolio" => "",
            "section_kicker_services" => "",
            "section_kicker_team" => "",
            "section_kicker_testimonials" => "",
            "section_kicker_clients" => "",
            "section_kicker_partners" => "",
            "section_kicker_contact" => "",
            "section_kicker_profile" => "",
            "parallaxheader_enabled" => false,
            "parallaxbackground_enabled" => false,
            "breadcrumbposition" => 0,
            "contentposition" => 0,

            // Relax Speeds
            "data_rellax_speed_social_contact_header" => 0,
            "data_rellax_speed_header" => 0,
            "data_rellax_speed_slider" => 0,
            "data_rellax_speed_breadcrumbs" => 0,
            "data_rellax_speed_banner" => 0,

            "slideroundcorner" => "100",

            // Scroll to top
            "scroll_to_top_enabled" => true,

            // Scrollleiste immer zeigen: kein Springen des Layouts zwischen kurzen und langen Seiten
            "scrollbar_always_enabled" => true,

            "a_mark_targets" => false,
            // Fehler & Loesungen, Ratgeber, Toolbox, Databox unter einem Menuepunkt; Beschriftung leer = "Hilfe & Tools"
            "catalog_menu_group" => true,
            "catalog_menu_label" => "",
            "agent_discovery_enabled" => true,
            "comment_guard_enabled" => true,
            // security.txt: an, Kontakt leer = E-Mail des Profils, sonst Kontaktseite
            "security_txt_enabled" => true,
            "security_txt_contact" => "",
            // Gruss in der Konsole der Entwicklertools: an, Stil Terminal, Text leer = Vorgabe des Themes, Warnung fuer Angemeldete
            "console_greeting_enabled" => true,
            "console_greeting_style" => "terminal",
            "console_greeting_text" => "",
            "console_greeting_warning" => true,
            // KI-Training ablehnen (Suche und KI-Suche erlaubt), SEO-Werkzeuge aussperren, Falle fuer Crawler, die die robots.txt missachten
            "ai_training_refused" => true,
            "seo_crawlers_refused" => true,
            "crawler_trap_enabled" => true,
            "a_underlined" => true,

            "max_archive_year" => 5,
            "max_archive_month" => 12,
            "max_archive_day" => 7,

            "max_page_buttons" => 11,
            // Blog
            "view_all_posts_btn_enabled" => true,
            "view_all_posts_text" => "View All Posts",
            "all_posts_link" => "#",
            "view_all_link_target" => false,

            "call_out_area_enabled" => true,
            "call_out_title" => "Wallstreet is an elegant and modern theme for business websites.",
            "call_out_text" => "Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec eros elit, pretium et adipiscing vel, consectetur adipiscing elit.",
            "call_out_button_text" => "See All Features",
            "call_out_button_link" => "#",
            "call_out_button_link_target" => true,

            "home_blog_same_height" => false,

            // Contact page settings
            "contact_header_settings" => true,
            "contact_google_map_enabled" => true,
            "contact_google_map_title" => "Location map",
            "contact_google_map_url" => "https://maps.google.co.in/maps?f=q&amp;source=s_q&amp;hl=en&amp;geocode=&amp;q=Kota+Industrial+Area,+Kota,+Rajasthan&amp;aq=2&amp;oq=kota+&amp;sll=25.003049,76.117499&amp;sspn=0.020225,0.042014&amp;t=h&amp;ie=UTF8&amp;hq=&amp;hnear=Kota+Industrial+Area,+Kota,+Rajasthan&amp;z=13&amp;ll=25.142832,75.879538",

            "contact_header_contact_settings" => "+49-123-456-78-901",
            "contact_header_email_settings" => "info@schuppelius.org",
            "contact_address_settings" => true,
            "contact_address_icon" => "fa-map-marker",
            "contact_address_title" => "Address",
            "contact_address_designation_one" => "Hoffman Parkway, P.O. Box 353",
            "contact_address_designation_two" => "Mountain View. USA",

            "contact_phone_settings" => true,
            "contact_phone_icon" => "fa-phone",
            "contact_phone_title" => "Phone",
            "contact_phone_number_one" => "1-800-123-789",
            "contact_phone_number_two" => "1-800-123-789",

            "contact_email_settings" => true,
            "contact_email_icon" => "fa-inbox",
            "contact_email_title" => "Email",
            "contact_email_number_one" => "info@schuppelius.org",
            "contact_email_number_two" => "schuppelius.org",

            "contact_form_title" => "Drop us a mail",
            "contact_form_description" => "Feel free to write us a message",

            // Header Preset
            "header_presets_stlyle" => 1,
            "enable_search_btn" => true,
            "search_effect_style_setting" => "toogle",

            // Head Titles
            "home_blog_heading" => "Our latest blog post",
            "home_blog_description" => "We work with new customers and grow their businesses",
            "home_blog_counts" => 3,
            "home_blog_design" => 1,
            "home_meta_description" => "",
            "home_content_page" => 0,

            // Profil der Website (Unternehmen oder Person): Abschnitt "profile" der Startseite und strukturierte Daten
            "site_profile_type" => "",
            "site_profile_name" => "",
            "site_profile_alternate_name" => "",
            "site_profile_job_title" => "",
            "site_profile_heading" => "",
            "site_profile_text" => "",
            "site_profile_image" => "",
            "site_profile_telephone" => "",
            "site_profile_email" => "",
            "site_profile_street" => "",
            "site_profile_postal_code" => "",
            "site_profile_city" => "",
            "site_profile_region" => "",
            "site_profile_country" => "",
            "site_profile_show_contact" => true,
            "site_profile_founding_date" => "",
            "site_profile_founder" => "",
            "site_profile_same_as" => "",
            "site_profile_page" => 0,

            // Blog Meta
            "blog_template_content_excerpt_get_setting" => "excerpt",
            "blog_template_content_excerpt_length" => 275,
            "blog_template_read_more" => "Read More",
            "home_meta_section_settings" => false,
            "blog_meta_section_settings" => false,
            "page_meta_section_settings" => false,
            "archive_page_meta_section_settings" => false,

            // Social media links
            "about_social_media_enabled" => true,
            "header_social_media_enabled" => true,
            "footer_social_media_enabled" => true,

            // Typography
            "local_font_style" => "roboto",
            "local_heading_font" => "",

            "enable_custom_typography" => false,
            "google_font" => "El Messiri",
            "remove_googlefonts" => false,

            // General typography
            "general_typography_fontsize" => "16",
            "general_typography_fontfamily" => "400",
            "general_typography_fontstyle" => "normal",

            // Menu title
            "menu_title_fontsize" => "16",
            "menu_title_fontfamily" => "400",
            "menu_title_fontstyle" => "normal",

            // Post title
            "post_title_fontsize" => "40",
            "post_title_fontfamily" => "300",
            "post_title_fontstyle" => "normal",

            // Service  title
            "service_title_fontsize" => "24",
            "service_title_fontfamily" => "400",
            "service_title_fontstyle" => "normal",

            // Potfolio  title Widget Heading Title
            "portfolio_title_fontsize" => "18",
            "portfolio_title_fontfamily" => "500",
            "portfolio_title_fontstyle" => "normal",

            // Widget Heading Title
            "widget_title_fontsize" => "24",
            "widget_title_fontfamily" => "400",
            "widget_title_fontstyle" => "normal",

            // Call out area Title
            "calloutarea_title_fontsize" => "24",
            "calloutarea_title_fontfamily" => "300",
            "calloutarea_title_fontstyle" => "normal",

            // Call out area descritpion
            "calloutarea_description_fontsize" => "15",
            "calloutarea_description_fontfamily" => "400",
            "calloutarea_description_fontstyle" => "normal",

            // Call out area purches button
            "calloutarea_purches_fontsize" => "18",
            "calloutarea_purches_fontfamily" => "400",
            "calloutarea_purches_fontstyle" => "normal",

            // Spenden-Abschnitt (functions/theme/support.php)
            "support_enabled" => false,
            "support_on_tools" => true,
            "support_on_posts" => false,
            // Mediathek: none, own (Musik und eigene Videos) oder all
            "support_on_media" => "own",
            "support_title" => "",
            "support_text" => "",
            "support_text_music" => "",
            "support_link1_label" => "",
            "support_link1_url" => "",
            "support_link2_label" => "",
            "support_link2_url" => "",
            "support_link3_label" => "",
            "support_link3_url" => "",

            // Footer customization
            "footerbar_enabled" => true,
            "footer_link_enabled" => true,
            "footer_link" => '&nbsp;<a href="/contact">Contact</a>&nbsp;|&nbsp;<a href="/impress">Impress</a>&nbsp;|&nbsp;<a href="/privacy">Privacy policy</a>&nbsp;|&nbsp;<a href="/terms">General Terms and Conditions</a>&nbsp;|&nbsp;<a href="/rights">Rights of withdrawal</a>&nbsp;|&nbsp;<a href="/shipping-costs">Shipping costs</a>&nbsp;',
            "footer_copyright" => 'Copyright @ 2022 - DJS-WallStreet-Pro. Designed by <a href="https://schuppelius.org" rel="nofollow" target="_blank">Daniel Joerg Schuppelius</a>',

            "before_comment" => "Your mail address will not be published, but your name will be. First name or a nickname is sufficient. Furthermore, comments on this site are moderated. Please be patient if your comment is not activated immediately.",
            "after_comment" => "If you don't want to express yourself publicly, use the contact form or send me an email. Please don't forget to mention the article you are referring to.",
        ], djs_wallstreet_social_defaults());

        return $initial_setup;
    }

    protected function get_translated_setup() {
        return [
            "yearformat" => esc_html__("Y", "djs-wallstreet-pro"),
            "monthyearformat" => esc_html__("F Y", "djs-wallstreet-pro"),
            "fulldateformat" => esc_html__("jS F Y", "djs-wallstreet-pro"),
            "fulldatetimeformat" => esc_html__("jS F Y - h:i a", "djs-wallstreet-pro"),
            "technicalfulldatetimeformat" => esc_html__("Y-m-d\TH:i:sP", "djs-wallstreet-pro"),

            // Blog
            "view_all_posts_text" => esc_html__("View All Posts", "djs-wallstreet-pro"),
            "call_out_title" => esc_html__("Wallstreet is an elegant and modern theme for business websites.", "djs-wallstreet-pro"),
            "call_out_button_text" => esc_html__("See All Features", "djs-wallstreet-pro"),

            // Contact page settings
            "contact_google_map_title" => esc_html__("Location map", "djs-wallstreet-pro"),

            "contact_address_title" => esc_html__("Address", "djs-wallstreet-pro"),

            "contact_phone_title" => esc_html__("Phone", "djs-wallstreet-pro"),

            "contact_email_title" => esc_html__("Email", "djs-wallstreet-pro"),

            "contact_form_title" => esc_html__("Drop us a mail", "djs-wallstreet-pro"),
            "contact_form_description" => esc_html__("Feel free to write us a message", "djs-wallstreet-pro"),

            // Head Titles
            "home_blog_heading" => esc_html__("Our latest blog post", "djs-wallstreet-pro"),
            "home_blog_description" => esc_html__("We work with new customers and grow their businesses", "djs-wallstreet-pro"),

            "blog_template_read_more" => esc_html__("Read More", "djs-wallstreet-pro"),

            "footer_link" => __('&nbsp;<a href="/contact">Contact</a>&nbsp;|&nbsp;<a href="/impress">Impress</a>&nbsp;|&nbsp;<a href="/privacy">Privacy policy</a>&nbsp;|&nbsp;<a href="/terms">General Terms and Conditions</a>&nbsp;|&nbsp;<a href="/rights">Rights of withdrawal</a>&nbsp;|&nbsp;<a href="/shipping-costs">Shipping costs</a>&nbsp;', "djs-wallstreet-pro"),
            "footer_copyright" => esc_html__("Copyright @ 2022 - DJS-WallStreet-Pro. Designed by", "djs-wallstreet-pro") . " " . '<a href="https://schuppelius.org" rel="nofollow" target="_blank">' . esc_html__("Daniel Joerg Schuppelius", "djs-wallstreet-pro") . "</a>",

            "before_comment" => esc_html__("Your mail address will not be published, but your name will be. First name or a nickname is sufficient. Furthermore, comments on this site are moderated. Please be patient if your comment is not activated immediately.", "djs-wallstreet-pro"),
            "after_comment" => esc_html__("If you don't want to express yourself publicly, use the contact form or send me an email. Please don't forget to mention the article you are referring to.", "djs-wallstreet-pro"),

        ];
    }
}
