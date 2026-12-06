<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : shortcode_popup.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Knopf "Theme Shortcode" im klassischen Editor (TinyMCE): oeffnet ein Fenster, in dem sich ein
 * Shortcode auswaehlen, ausfuellen und einfuegen laesst. Das Fenster und seine Formulare liefert
 * WordPress selbst aus (admin-ajax.php, Aktion djs_shortcode_dialog) - angemeldet, mit Nonce und
 * dem Recht, Beitraege oder Seiten zu bearbeiten. Die Dateien dahinter (shortcodes_iframe.php,
 * types/*.php) sind nicht mehr direkt aufrufbar.
 */
defined("ABSPATH") || exit;

/** Die Formulare des Fensters: Dateiname in types/ => Beschriftung. */
function djs_shortcode_dialog_types(): array {
    return [
        "column"           => __("column", "djs-wallstreet-pro"),
        "tabs"             => __("Tabs", "djs-wallstreet-pro"),
        "accordion"        => __("Accordion", "djs-wallstreet-pro"),
        "alert"            => __("Alert", "djs-wallstreet-pro"),
        "drop"             => __("Drop-Caps", "djs-wallstreet-pro"),
        "button"           => __("Button", "djs-wallstreet-pro"),
        "heading"          => __("Heading", "djs-wallstreet-pro"),
        "tooltip"          => __("Tool Tip", "djs-wallstreet-pro"),
        "list"             => __("List", "djs-wallstreet-pro"),
        "gridsystemlayout" => __("Grid system layout", "djs-wallstreet-pro"),
    ];
}

function djs_shortcode_dialog_allowed(): bool {
    return current_user_can("edit_posts") || current_user_can("edit_pages");
}

/** Adresse des Fensters; mit $type die eines einzelnen Formulars. */
function djs_shortcode_dialog_url(string $type = ""): string {
    $args = ["action" => "djs_shortcode_dialog", "_wpnonce" => wp_create_nonce("djs_shortcode_dialog")];
    if ($type !== "") {
        $args["type"] = $type;
    }
    return add_query_arg($args, admin_url("admin-ajax.php"));
}

function theme_register_buttons($buttons) {
    array_push($buttons, "theme_shortcodes");
    return $buttons;
}

// add the button to the tinyMCE bar
function theme_add_tinymce_plugin($plugin_array) {
    $file = "/functions/shortcodes/shortcodes_popup.js";
    $plugin_array["theme_shortcodes"] = get_template_directory_uri() . $file . "?ver=" . rawurlencode((string) @filemtime(get_template_directory() . $file));
    return $plugin_array;
}

// filters the tinyMCE buttons and adds our custom buttons
function theme_shortcode_buttons() {
    if (!djs_shortcode_dialog_allowed() || get_user_option("rich_editing") !== "true") {
        return;
    }
    add_filter("mce_external_plugins", "theme_add_tinymce_plugin");
    add_filter("mce_buttons", "theme_register_buttons");
    // Adresse des Fensters und Titel des Knopfs fuer shortcodes_popup.js (ed.getParam)
    add_filter("tiny_mce_before_init", static function ($settings) {
        if (is_array($settings)) {
            $settings["djs_shortcode_dialog"] = djs_shortcode_dialog_url();
            $settings["djs_shortcode_title"]  = __("Insert Shortcode", "djs-wallstreet-pro");
        }
        return $settings;
    });
}
// init process for button control
add_action("init", "theme_shortcode_buttons");

// Fenster (ohne type) oder ein einzelnes Formular (type) ausliefern - nur angemeldet (wp_ajax_)
add_action("wp_ajax_djs_shortcode_dialog", static function (): void {
    if (!djs_shortcode_dialog_allowed() || !check_ajax_referer("djs_shortcode_dialog", "_wpnonce", false)) {
        wp_die(esc_html__("You are not allowed to access this page.", "djs-wallstreet-pro"), "", ["response" => 403]);
    }
    nocache_headers();
    header("Content-Type: text/html; charset=" . get_option("blog_charset"));
    header("X-Robots-Tag: noindex");
    // Aufruf aus dem Block-Editor (shortcodes_popup.js haengt isolated=1 an): dieselbe Isolation wie
    // die Seite des Editors, damit Fenster und Editor einander weiter erreichen
    if (!empty($_GET["isolated"])) {
        header("Document-Isolation-Policy: isolate-and-credentialless");
    }
    $type = isset($_GET["type"]) ? sanitize_key(wp_unslash($_GET["type"])) : "";
    if ($type === "") {
        require __DIR__ . "/shortcodes_iframe.php";
    } elseif (isset(djs_shortcode_dialog_types()[$type])) {
        require __DIR__ . "/types/" . $type . ".php";
    } else {
        status_header(404);
    }
    exit;
});
