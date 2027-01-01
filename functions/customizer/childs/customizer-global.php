<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : customizer-global.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

class theme_global_customizer extends DJS_Theme_Customizer {

    public function __construct() {
        parent::__construct();
        $this->register_panel = true;
    }

    public function customize_register_panel($wp_customize) {
        $wp_customize->add_panel("global_theme_settings", [
            "priority" => 0,
            "capability" => "edit_theme_options",
            "title" => esc_html__("Global options", "djs-wallstreet-pro"),
        ]);
    }

    public function customize_register_section($wp_customize) {
        $wp_customize->add_section("themeoptions_section_settings", [
            "title" => esc_html__("Global theme options", "djs-wallstreet-pro"),
            "panel" => "global_theme_settings",
            "description" => "",
        ]);

        // Ladeblende beim Seitenwechsel (template-parts/global/header/page-fader.php); Logo je Farbschema in scheme-options.php
        $wp_customize->add_section("page_fader_section", [
            "title" => esc_html__("Loading animation", "djs-wallstreet-pro"),
            "panel" => "global_theme_settings",
            "description" => esc_html__("Covers the page while it loads: the logo on a card whose glowing frame shows the progress.", "djs-wallstreet-pro"),
        ]);

        $wp_customize->add_section("themecorner_section_settings", [
            "title" => esc_html__("Corner options", "djs-wallstreet-pro"),
            "panel" => "global_theme_settings",
            "description" => "",
        ]);

        // Gruss in der Konsole der Entwicklertools (functions/theme/console_greeting.php)
        $wp_customize->add_section("console_greeting_section", [
            "title" => esc_html__("Developer console", "djs-wallstreet-pro"),
            "panel" => "global_theme_settings",
            "description" => esc_html__("People who open the developer tools of their browser on this website read a greeting in the console: name and tagline of the website and links to the source code of the theme, security.txt, the contact page and llms.txt, each only if it exists.", "djs-wallstreet-pro"),
        ]);

        $wp_customize->add_section("wallstreet_datetime_section", [
            "title" => esc_html__("Datetime section", "djs-wallstreet-pro"),
            "panel" => "global_theme_settings",
            "description" => wp_kses_post(__('For more information, visit <a href="https://www.php.net/manual/en/datetime.format.php">php.net (datetime.format)</a>', "djs-wallstreet-pro")),
        ]);
    }


    public function customize_register_settings_and_controls($wp_customize) {
        $this->option($wp_customize, "webrit_custom_css", [
            "label" => esc_html__("Additional CSS", "djs-wallstreet-pro"),
            "description" => esc_html__("Is written directly into a style tag in the footer - without the surrounding style tag.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "textarea",
        ], ["capability" => "unfiltered_html", "sanitize_callback" => "wp_strip_all_tags"]);

        $this->option($wp_customize, "google_analytics", [
            "label" => esc_html__("Analytics code", "djs-wallstreet-pro"),
            "description" => esc_html__("JavaScript for the footer - without the surrounding script tag.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "textarea",
        ], ["capability" => "unfiltered_html", "sanitize_callback" => "wp_strip_all_tags"]);

        $this->option($wp_customize, "yearformat", [
            "label" => esc_html__("Year dateformat", "djs-wallstreet-pro"),
            "section" => "wallstreet_datetime_section",
            "type" => "text",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "monthyearformat", [
            "label" => esc_html__("Month/Year dateformat", "djs-wallstreet-pro"),
            "section" => "wallstreet_datetime_section",
            "type" => "text",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "fulldateformat", [
            "label" => esc_html__("Full dateformat", "djs-wallstreet-pro"),
            "section" => "wallstreet_datetime_section",
            "type" => "text",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "fulldatetimeformat", [
            "label" => esc_html__("Full datetimeformat", "djs-wallstreet-pro"),
            "section" => "wallstreet_datetime_section",
            "type" => "text",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "technicalfulldatetimeformat", [
            "label" => esc_html__("Technical full datetimeformat", "djs-wallstreet-pro"),
            "section" => "wallstreet_datetime_section",
            "type" => "text",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "a_underlined", [
            "label" => esc_html__("Enable underline in links", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        $this->option($wp_customize, "a_mark_targets", [
            "label" => esc_html__("Mark blank targets in links", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        // Hauptmenue (functions/menu/catalog_menu.php)
        $this->option($wp_customize, "catalog_menu_group", [
            "label" => esc_html__("Errors & solutions, guides, toolbox and databox under one menu item", "djs-wallstreet-pro"),
            "description" => esc_html__("Saves space in the header: as soon as at least two of these overviews are at the top level of the main menu, they move into a common submenu. The saved menu stays unchanged.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        $this->option($wp_customize, "catalog_menu_label", [
            "label" => esc_html__("Name of this menu item", "djs-wallstreet-pro"),
            /* translators: %s: default name of the menu item, e.g. "Help & tools" */
            "description" => esc_html(sprintf(__("Empty: %s", "djs-wallstreet-pro"), __("Help & tools", "djs-wallstreet-pro"))),
            "section" => "themeoptions_section_settings",
            "type" => "text",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "agent_discovery_enabled", [
            "label" => esc_html__("Help AI agents use the website", "djs-wallstreet-pro"),
            "description" => esc_html__("Provides /llms.txt, an ARD manifest and WebMCP tools: search, comment and contact forms and the toolbox. Off on websites hidden from search engines.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        $this->option($wp_customize, "comment_guard_enabled", [
            "label" => esc_html__("Keep automated comments out", "djs-wallstreet-pro"),
            "description" => esc_html__("Rejects comments sent by programs before WordPress stores them: a hidden trap field and a key that only a browser with JavaScript fills in. No captcha, no cookie, no external service. Visitors without JavaScript cannot comment.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        // security.txt (functions/theme/security_txt.php)
        $this->option($wp_customize, "security_txt_enabled", [
            "label" => esc_html__("Publish security.txt", "djs-wallstreet-pro"),
            "description" => esc_html__("Tells people who find a security problem where to report it (/.well-known/security.txt). Needs a contact: the field below, otherwise the e-mail address of the profile, otherwise the contact page.", "djs-wallstreet-pro")
                . (is_multisite() ? " " . esc_html__("In a network, a website without its own contact uses the one of the main site.", "djs-wallstreet-pro") : ""),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        $this->option($wp_customize, "security_txt_contact", [
            "label" => esc_html__("Contact for security reports", "djs-wallstreet-pro"),
            "description" => esc_html__("E-mail address, https:// address or tel: number, several separated by spaces.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "text",
            "priority" => 100,
        ]);

        // Gruss in der Konsole der Entwicklertools (functions/theme/console_greeting.php)
        $this->option($wp_customize, "console_greeting_enabled", [
            "label" => esc_html__("Greeting in the developer console", "djs-wallstreet-pro"),
            "section" => "console_greeting_section",
            "type" => "checkbox",
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        $this->option($wp_customize, "console_greeting_style", [
            "label" => esc_html__("Style", "djs-wallstreet-pro"),
            "description" => esc_html__("In the theme color of the website. Text in the theme color only stands on areas the greeting paints itself, because the console can be light or dark.", "djs-wallstreet-pro"),
            "section" => "console_greeting_section",
            "type" => "select",
            "choices" => djs_console_greeting_style_labels(),
        ], ["sanitize_callback" => static fn($value) => DJS_Console_Greeting::style((string) $value)]);

        $this->option($wp_customize, "console_greeting_text", [
            "label" => esc_html__("Text of the greeting", "djs-wallstreet-pro"),
            /* translators: %s: default text of the greeting in the developer console */
            "description" => esc_html(sprintf(__("Empty: %s", "djs-wallstreet-pro"), djs_console_greeting_default_text())),
            "section" => "console_greeting_section",
            "type" => "text",
        ]);

        $this->option($wp_customize, "console_greeting_warning", [
            "label" => esc_html__("Warn logged-in users", "djs-wallstreet-pro"),
            "description" => esc_html__("Logged-in users also read a warning not to paste any code that someone sent them. Such code acts with their account.", "djs-wallstreet-pro"),
            "section" => "console_greeting_section",
            "type" => "checkbox",
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        // KI-Training ablehnen (functions/theme/ai_training.php), SEO-Werkzeuge (seo_crawlers.php), Falle (crawler_trap.php)
        $this->option($wp_customize, "ai_training_refused", [
            "label" => esc_html__("Refuse the training of AI models", "djs-wallstreet-pro"),
            "description" => esc_html__("States in robots.txt, in the head of every page and in /.well-known/tdmrep.json that the content must not be used to train AI models. Search engines and AI search may still use the pages and link to them.", "djs-wallstreet-pro")
                . (is_file(ABSPATH . "robots.txt") ? " " . esc_html__("Attention: The root directory contains a robots.txt file. The web server delivers that one, so the rules of the theme do not get out. Please delete the file or add the rules there.", "djs-wallstreet-pro") : ""),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        $this->option($wp_customize, "seo_crawlers_refused", [
            "label" => esc_html__("Keep crawlers of SEO tools out", "djs-wallstreet-pro"),
            "description" => esc_html__("Tells the crawlers of Semrush and SE Ranking in robots.txt to stay away. They read the whole website for databases that competitors use as well. This has no effect on search engines. Switch it off if you work with these tools yourself.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        $this->option($wp_customize, "crawler_trap_enabled", [
            "label" => esc_html__("Trap for programs that ignore robots.txt", "djs-wallstreet-pro"),
            "description" => esc_html__("Adds a link to every page that people do not see and that robots.txt forbids. The web server can block programs that follow it anyway; the rules for that are in the server folder of the theme.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ], ["sanitize_callback" => "sanitize_boolean_field"]);

        $this->option($wp_customize, "scroll_to_top_enabled", [
            "label" => esc_html__("Enable Scroll To Top Setting", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "scrollbar_always_enabled", [
            "label" => esc_html__("Always show the scrollbar (the layout does not jump between short and long pages)", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 100,
        ]);

        $this->option($wp_customize, "contextmenu_enabled", [
            "label" => esc_html__("Enable Contextmenu", "djs-wallstreet-pro"),
            "description" => esc_html__("The context menu (right click) also opens links in a new tab and copies them. Blocking it on images only keeps that working.", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "select",
            // "1" und "" sind die Werte der frueheren Checkbox (an / aus)
            "choices" => [
                "1" => esc_html__("Allowed", "djs-wallstreet-pro"),
                "images" => esc_html__("Blocked on images only", "djs-wallstreet-pro"),
                "" => esc_html__("Blocked on the whole page", "djs-wallstreet-pro"),
            ],
            "priority" => 10,
        ]);

        $this->option($wp_customize, "fixedheader_enabled", [
            "label" => esc_html__("Fixed header", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 10,
        ]);

        $this->option($wp_customize, "fixedfooter_enabled", [
            "label" => esc_html__("Fixed footer", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 200,
        ]);

        //Parallax Background
        $this->option($wp_customize, "parallaxbackground_enabled", [
            "label" => esc_html__("Enable Parallax Background", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 210,
        ]);

        //Parallax Header
        $this->option($wp_customize, "parallaxheader_enabled", [
            "label" => esc_html__("Enable Parallax Header", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "checkbox",
            "priority" => 220,
        ]);

        $this->option($wp_customize, "bigborder", [
            "type" => "checkbox",
            "label" => esc_html__("Enable Big Border", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "priority" => 300,
        ]);

        $this->option($wp_customize, "page_fader_enabled", [
            "type" => "checkbox",
            "label" => esc_html__("Enable Fader on Pageload", "djs-wallstreet-pro"),
            "description" => esc_html__("Appears when someone arrives from outside or changes between the websites of the network - not between the pages of this website.", "djs-wallstreet-pro"),
            "section" => "page_fader_section",
            "priority" => 10,
        ]);

        $this->option($wp_customize, "page_soft_transition", [
            "type" => "checkbox",
            "label" => esc_html__("Soft transition between the pages of this website", "djs-wallstreet-pro"),
            "description" => esc_html__("The content fades softly from one page to the next, header and footer stay. Works without the loading animation, too.", "djs-wallstreet-pro"),
            "section" => "page_fader_section",
            "priority" => 15,
        ]);

        // Logo der Ladeblende: Theme-Mods wie die Logos (Vorgaben in djs_theme_mod_defaults(), color_schemes.php).
        // Mediathek-ID ohne Zuschnitt, damit auch ein animiertes SVG geht.
        $wp_customize->add_setting("page_fader_logo", [
            "default" => djs_theme_mod_defaults()["page_fader_logo"],
            "sanitize_callback" => "absint",
        ]);
        $wp_customize->add_control(new WP_Customize_Media_Control($wp_customize, "page_fader_logo", [
            "label" => esc_html__("Logo in the loading animation", "djs-wallstreet-pro"),
            "description" => esc_html__("Instead of the logo of the website, for example an animated SVG. Empty: the logo of the website.", "djs-wallstreet-pro"),
            "section" => "page_fader_section",
            "priority" => 20,
            "mime_type" => "image",
        ]));

        $wp_customize->add_setting("page_fader_logo_width", [
            "default" => djs_theme_mod_defaults()["page_fader_logo_width"],
            "sanitize_callback" => static fn($value): int => max(0, min(DJS_FADER_LOGO_MAX_WIDTH, (int) $value)),
        ]);
        $wp_customize->add_control(new Wallsteet_Slider_Custom_Control($wp_customize, "page_fader_logo_width", [
            "label" => esc_html__("Width of the logo in the loading animation (px)", "djs-wallstreet-pro"),
            "description" => esc_html__("0 = as wide as the logo in the header. At most 70 % of the width and half the height of the screen.", "djs-wallstreet-pro"),
            "section" => "page_fader_section",
            "priority" => 30,
            "input_attrs" => ["min" => 0, "max" => DJS_FADER_LOGO_MAX_WIDTH, "step" => 1],
        ]));

        $this->option($wp_customize, "addframe", [
            "type" => "checkbox",
            "label" => esc_html__("Enable frame on pages", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "priority" => 500,
        ]);

        $this->option($wp_customize, "addflexelements", [
            "type" => "checkbox",
            "label" => esc_html__("Add filling elements to pages", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "priority" => 500,
        ]);

        $this->option($wp_customize, "flexelements", [
            "type" => "checkbox",
            "label" => esc_html__("fill existing elements on pages", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "priority" => 500,
        ]);

        $this->option($wp_customize, "breadcrumbposition", [
            "label" => esc_html__("Custom breadcrumb position", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "number",
            "input_attrs" => [
                "min" => "-300",
                "step" => "1",
                "max" => "250",
            ],
            "priority" => 600,
        ]);

        $this->option($wp_customize, "contentposition", [
            "label" => esc_html__("Custom content position", "djs-wallstreet-pro"),
            "section" => "themeoptions_section_settings",
            "type" => "number",
            "input_attrs" => [
                "min" => "-380",
                "step" => "1",
                "max" => "380",
            ],
            "priority" => 600,
        ]);

        // Rellax: Geschwindigkeit je Ebene (0 = aus) - [Beschriftung, Minimum, Maximum]
        $rellax_layers = [
            "social_contact_header" => [esc_html__("Rellax Speed (Social Contact Header)", "djs-wallstreet-pro"), "-5", "20"],
            "header" => [esc_html__("Rellax Speed (Header)", "djs-wallstreet-pro"), "-5", "20"],
            "slider" => [esc_html__("Rellax Speed (Homepage Slider)", "djs-wallstreet-pro"), "-5", "20"],
            "breadcrumbs" => [esc_html__("Rellax Speed (Breadcrumbs)", "djs-wallstreet-pro"), "-5", "20"],
            "banner" => [esc_html__("Rellax Speed (Site Banner)", "djs-wallstreet-pro"), "0", "10"],
        ];
        foreach ($rellax_layers as $layer => [$label, $min, $max]) {
            $this->option($wp_customize, "data_rellax_speed_" . $layer, [
                "label" => $label,
                "section" => "themeoptions_section_settings",
                "type" => "number",
                "input_attrs" => [
                    "min" => $min,
                    "step" => "1",
                    "max" => $max,
                ],
                "priority" => 650,
            ]);
        }

        $this->option($wp_customize, "border_base", [
            "label" => esc_html__("Base border-radius", "djs-wallstreet-pro"),
            "section" => "themecorner_section_settings",
            "type" => "number",
            "input_attrs" => [
                "min" => "0",
                "step" => "1",
                "max" => "100",
            ],
            "priority" => 600,
        ]);

        $this->option($wp_customize, "border_bigbase", [
            "label" => esc_html__("Big border-radius", "djs-wallstreet-pro"),
            "section" => "themecorner_section_settings",
            "type" => "number",
            "input_attrs" => [
                "min" => "0",
                "step" => "1",
                "max" => "100",
            ],
            "priority" => 600,
        ]);

        $this->option($wp_customize, "border_smallbase", [
            "label" => esc_html__("Small border-radius", "djs-wallstreet-pro"),
            "section" => "themecorner_section_settings",
            "type" => "number",
            "input_attrs" => [
                "min" => "0",
                "step" => "1",
                "max" => "100",
            ],
            "priority" => 600,
        ]);

        $this->option($wp_customize, "border_verysmallbase", [
            "label" => esc_html__("Very small border-radius", "djs-wallstreet-pro"),
            "section" => "themecorner_section_settings",
            "type" => "number",
            "input_attrs" => [
                "min" => "0",
                "step" => "1",
                "max" => "100",
            ],
            "priority" => 600,
        ]);

        $this->option($wp_customize, "input_base", [
            "label" => esc_html__("Button border-radius", "djs-wallstreet-pro"),
            "section" => "themecorner_section_settings",
            "type" => "number",
            "input_attrs" => [
                "min" => "0",
                "step" => "0.01",
                "max" => "10",
            ],
            "priority" => 600,
        ]);
    }
}

djs_register_customizer("theme_global_customizer");
