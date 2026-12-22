<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : console_greeting.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Gruss in der Konsole der Entwicklertools: Wer auf der Website die Entwicklertools oeffnet, liest
 * dort Name und Untertitel der Website, einen Gruss und Links - Quellcode des Themes, security.txt,
 * Kontaktseite und llms.txt, jeder nur, wenn es ihn gibt. Angemeldete lesen zusaetzlich eine Warnung,
 * keinen Code einzufuegen, den ihnen jemand geschickt hat (Self-XSS).
 * Customizer > Globale Optionen > Entwicklerkonsole: an/aus, Stil (Vorgabe Terminal), Text des
 * Grusses (leer = Vorgabe des Themes), Warnung fuer Angemeldete.
 *
 * Das Theme gibt nur Angaben aus (window.djsConsole vor theme.js); theme.js schreibt den Gruss in
 * die Konsole, wenn der Browser nichts zu tun hat. Keine eigene Datei, keine Anfrage mehr.
 * Farben: die Themefarbe und daraus mit den Kontrastregeln des Themes (theme_colors.php) Schrift und
 * Flaeche - ob die Konsole hell oder dunkel ist, weiss die Seite nicht, deshalb steht Schrift in der
 * Themefarbe nur auf Flaechen, die der Gruss selbst malt.
 *
 * Ob security.txt einen Kontakt hat und welche Seite die Kontaktseite ist, merkt sich jede Website
 * (djs_console_greeting_facts): Dafuer fragt security_txt.php die Datenbank und wechselt im Netzwerk
 * ohne eigenen Kontakt zur Hauptseite - zu viel fuer jeden Seitenaufruf.
 *
 * Filter: djs_console_greeting_enabled (bool), djs_console_greeting_links (Liste aus label/url),
 *         djs_console_greeting (alle Angaben, siehe DJS_Console_Greeting::data).
 * Tests: tests/console-greeting.test.php (PHP), tests/console-greeting.test.mjs (theme.js).
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-console-greeting.php";

/**
 * Hellste dunkle Flaeche des Grusses, auf der Schrift in der Themefarbe steht: das Glasschild
 * (theme.js, consoleGreeting). Das Terminal (#0d1117) ist dunkler. tests/console-greeting.test.mjs
 * prueft, dass theme.js dieselbe Farbe malt.
 */
const DJS_CONSOLE_DARK_GROUND = "#1b2129";

/** Transient, in dem sich jede Website merkt, was djs_console_greeting_facts() herausfindet, und wie lange (12 Stunden) */
const DJS_CONSOLE_GREETING_CACHE = "djs_console_greeting_facts";
const DJS_CONSOLE_GREETING_TTL = 43200;

/** Ist der Gruss an? Customizer "console_greeting_enabled", Filter djs_console_greeting_enabled. */
function djs_console_greeting_enabled(): bool {
    $on = (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("console_greeting_enabled");
    return (bool) apply_filters("djs_console_greeting_enabled", $on);
}

/** Namen der Stile fuer den Customizer, in der Reihenfolge von DJS_Console_Greeting::STYLES. */
function djs_console_greeting_style_labels(): array {
    $labels = [
        "terminal" => __("Terminal (a terminal window with whoami, cat and ls)", "djs-wallstreet-pro"),
        "glass"    => __("Glass plate (dark glass with a frame in the theme color)", "djs-wallstreet-pro"),
        "banner"   => __("Banner (theme color with a curved lower edge like the slider)", "djs-wallstreet-pro"),
        "button"   => __("Button (like the buttons of the theme, with an icon field)", "djs-wallstreet-pro"),
        "logo"     => __("Logo (the logo of the website; without a logo like the glass plate)", "djs-wallstreet-pro"),
    ];
    $styles = array_fill_keys(DJS_Console_Greeting::STYLES, "");
    return array_intersect_key(array_merge($styles, $labels), $styles);
}

/** Vorgabe fuer den Text des Grusses (Customizer-Feld leer) */
function djs_console_greeting_default_text(): string {
    return __("Nice to see you looking under the hood.", "djs-wallstreet-pro");
}

/**
 * Was je Seitenaufruf zu teuer waere, je Website gemerkt (DJS_CONSOLE_GREETING_TTL):
 *   contacts  ob security.txt einen Kontakt hat (djs_security_txt_contacts sucht die Kontaktseite
 *             und wechselt im Netzwerk ohne eigenen Kontakt zur Hauptseite)
 *   page      ID der Kontaktseite, 0 = keine
 * Adressen bildet jeder Aufruf selbst: Sie haengen an Sprache und Host (DJS-Wallstreet-Pro
 * Multilingual). Geaenderte Einstellungen des Themes und jede geaenderte Seite vergessen es
 * (djs_console_greeting_forget); was sich auf der Hauptseite aendert, erreicht die anderen
 * Websites des Netzwerks nach Ablauf.
 *
 * @return array{contacts: bool, page: int}
 */
function djs_console_greeting_facts(): array {
    $facts = get_transient(DJS_CONSOLE_GREETING_CACHE);
    if (!is_array($facts) || !array_key_exists("contacts", $facts) || !array_key_exists("page", $facts)) {
        $facts = [
            "contacts" => function_exists("djs_security_txt_contacts") && djs_security_txt_contacts() !== [],
            "page" => function_exists("djs_security_txt_contact_page_id") ? djs_security_txt_contact_page_id() : 0,
        ];
        set_transient(DJS_CONSOLE_GREETING_CACHE, $facts, DJS_CONSOLE_GREETING_TTL);
    }
    return ["contacts" => (bool) $facts["contacts"], "page" => max(0, (int) $facts["page"])];
}

/** Gemerktes vergessen (djs_console_greeting_facts) */
function djs_console_greeting_forget(): void {
    delete_transient(DJS_CONSOLE_GREETING_CACHE);
}

// Kontakt und Profil-E-Mail stehen in den Einstellungen des Themes, die Kontaktseite ist eine Seite
add_action("add_option_wallstreet_pro_options", "djs_console_greeting_forget");
add_action("update_option_wallstreet_pro_options", "djs_console_greeting_forget");
add_action("clean_post_cache", static function ($id, $post = null): void {
    if (is_object($post) && ($post->post_type ?? "") === "page") {
        djs_console_greeting_forget();
    }
}, 10, 2);

/**
 * Die Links, jeder nur, wenn es sein Ziel gibt: Quellcode des Themes (Theme URI aus style.css),
 * security.txt (an und mit Kontakt, Website an der Wurzel des Hosts), Kontaktseite (Vorlage
 * "Contact Us"), llms.txt (Angebot fuer Agenten an).
 *
 * @return array<int, array{label: string, url: string}>
 */
function djs_console_greeting_links(): array {
    $links = [];
    $facts = djs_console_greeting_facts();

    $source = (string) wp_get_theme(get_template())->get("ThemeURI");
    if ($source !== "") {
        $links[] = ["label" => __("Source code of the theme", "djs-wallstreet-pro"), "url" => $source];
    }

    // Die Datei gibt es nur an der Wurzel des Hosts und nur mit Kontakt (security_txt.php).
    // home_url() ohne Pfad: Den Pfad "/" leitet DJS-Wallstreet-Pro Multilingual auf die Startseite der Sprache.
    if ($facts["contacts"] && function_exists("djs_security_txt_enabled") && djs_security_txt_enabled()
        && DJS_Security_Txt::route(DJS_Security_Txt::PATH, (string) wp_parse_url(home_url(), PHP_URL_PATH)) === "file") {
        $links[] = ["label" => __("Found a security problem?", "djs-wallstreet-pro"), "url" => home_url(DJS_Security_Txt::PATH)];
    }

    $contact = $facts["page"] > 0 ? (string) get_permalink($facts["page"]) : "";
    if ($contact !== "") {
        $links[] = ["label" => __("Contact", "djs-wallstreet-pro"), "url" => $contact];
    }

    if (function_exists("djs_agent_discovery_enabled") && djs_agent_discovery_enabled()) {
        $links[] = ["label" => __("For AI agents", "djs-wallstreet-pro"), "url" => djs_agent_url("llms")];
    }

    $filtered = apply_filters("djs_console_greeting_links", $links);
    return is_array($filtered) ? $filtered : $links;
}

/**
 * Farben aus der Themefarbe: Schrift darauf wie --link-color-contrast, die Flaeche darunter mit
 * 4,5:1 auch unter der Glanzkante (wie --link-color-surface-shine), Schrift auf DJS_CONSOLE_DARK_GROUND.
 *
 * @return array<string, string>
 */
function djs_console_greeting_colors(): array {
    $accent = get_theme_link_color();
    $on = is_dark_color($accent, 0.9) ? "#ffffff" : "#000000";
    return [
        "accent" => $accent,
        "on" => $on,
        "surface" => djs_theme_surface_color($accent, $on, 4.5, DJS_THEME_SHINE),
        "text" => djs_theme_text_color($accent, DJS_CONSOLE_DARK_GROUND),
    ];
}

/**
 * Alle Angaben fuer theme.js, geprueft (DJS_Console_Greeting::data).
 *
 * @return array<string, mixed>
 */
function djs_console_greeting_data(): array {
    $setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    // Als Text: ohne Tags, alle Entitaeten aufgeloest (WordPress speichert den Namen mit &amp;, &quot; ...)
    $plain = static fn(string $text): string => html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, "UTF-8");
    $greeting = trim((string) $setup->get("console_greeting_text"));

    $data = [
        "style" => (string) $setup->get("console_greeting_style"),
        "name" => $plain((string) get_bloginfo("name")),
        "tagline" => $plain((string) get_bloginfo("description")),
        "greeting" => $plain($greeting !== "" ? $greeting : djs_console_greeting_default_text()),
        /* translators: file name in the terminal style of the console greeting ("cat hello.txt") */
        "file" => __("hello.txt", "djs-wallstreet-pro"),
        "links" => djs_console_greeting_links(),
        "warning" => $setup->get("console_greeting_warning") && is_user_logged_in()
            ? __("Careful: do not paste any code here that someone sent you. Whoever asks you to do so wants to act with your account.", "djs-wallstreet-pro")
            : "",
        "colors" => djs_console_greeting_colors(),
    ];
    $filtered = apply_filters("djs_console_greeting", $data);
    return DJS_Console_Greeting::data(is_array($filtered) ? $filtered : $data);
}

/*
 * Angaben vor theme.js (functions/scripts/scripts.php meldet es mit Prioritaet 10 an). JSON_HEX_TAG:
 * Kein Text kann den <script>-Block beenden.
 */
add_action("wp_enqueue_scripts", static function (): void {
    if (!wp_script_is("djs-wallstreet-pro", "registered") || !djs_console_greeting_enabled()) {
        return;
    }
    $json = wp_json_encode(djs_console_greeting_data(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    if (is_string($json)) {
        wp_add_inline_script("djs-wallstreet-pro", "window.djsConsole=" . $json . ";", "before");
    }
}, 20);
