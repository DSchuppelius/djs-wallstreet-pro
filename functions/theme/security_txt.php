<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : security_txt.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * /.well-known/security.txt (RFC 9116): Wer eine Sicherheitsluecke findet, liest hier, wohin er sie
 * meldet. Customizer > Theme-Einstellungen: "security.txt veroeffentlichen" (Vorgabe: an) und
 * "Kontakt fuer Sicherheitsmeldungen".
 *
 * Kontakt, in dieser Reihenfolge: das Feld im Customizer (E-Mail, https-Adresse oder tel:, auch
 * mehrere), sonst die E-Mail-Adresse aus dem Profil (Customizer > Profil, steht dort ohnehin
 * oeffentlich), sonst die Kontaktseite der Website (Vorlage "Contact Us"). Im Netzwerk nimmt eine
 * Website ohne eigenen Kontakt den der Hauptseite, auf demselben Weg ermittelt - die Websites eines
 * Netzwerks betreibt meist dieselbe Stelle. Gibt es keinen, gibt es keine Datei - ein Kontakt ist
 * Pflicht. Die Adresse des Administrators nimmt das Theme nie von selbst: Sie ist nicht oeffentlich.
 *
 * Die Datei gibt es nicht auf der Festplatte: Das Theme beantwortet die Adresse je Seite des
 * Netzwerks mit deren Angaben, wie /llms.txt (agent_discovery.php). /security.txt leitet dorthin
 * weiter. Auch Websites, die Suchmaschinen aussperren, haben sie - sie richtet sich an Menschen,
 * die eine Luecke melden wollen.
 *
 * Filter: djs_security_txt_enabled (bool), djs_security_txt_contacts (Liste der URIs),
 *         djs_security_txt (alle Angaben, siehe DJS_Security_Txt::text).
 * Tests: tests/security-txt.test.php (auch Netzwerk und Weiterleitung, mit nachgebildetem WordPress).
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-security-txt.php";

/** Ist security.txt an? Customizer "security_txt_enabled", Filter djs_security_txt_enabled. */
function djs_security_txt_enabled(): bool {
    $on = (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("security_txt_enabled");
    return (bool) apply_filters("djs_security_txt_enabled", $on);
}

/** Kontaktseite der Website: die erste veroeffentlichte Seite mit der Vorlage "Contact Us", ohne Passwort; 0 = keine. */
function djs_security_txt_contact_page_id(): int {
    $pages = get_posts([
        "post_type" => "page",
        "post_status" => "publish",
        "meta_key" => "_wp_page_template",
        "meta_value" => "template/contact-us.php",
        "posts_per_page" => 1,
        "orderby" => "menu_order ID",
        "order" => "ASC",
        "fields" => "ids",
        "no_found_rows" => true,
    ]);
    return !$pages || post_password_required((int) $pages[0]) ? 0 : (int) $pages[0];
}

/** Adresse der Kontaktseite (djs_security_txt_contact_page_id), "" ohne. */
function djs_security_txt_contact_page(): string {
    $id = djs_security_txt_contact_page_id();
    return $id > 0 ? (string) get_permalink($id) : "";
}

/**
 * Kontakte der aktuellen Website als URIs (mailto:, https:, tel:): erst das Feld im Customizer, sonst
 * die E-Mail-Adresse des Profils, sonst die Kontaktseite. Die Einstellungen kommen bei jedem Aufruf
 * aus der Datenbank der aktuellen Website - so gilt das auch nach switch_to_blog().
 *
 * @return string[]
 */
function djs_security_txt_site_contacts(): array {
    $setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $contacts = DJS_Security_Txt::contacts((string) $setup->get("security_txt_contact"));
    if (!$contacts) {
        $contacts = DJS_Security_Txt::contacts((string) $setup->get("site_profile_email"));
    }
    if (!$contacts) {
        $contacts = DJS_Security_Txt::contacts(djs_security_txt_contact_page());
    }
    return $contacts;
}

/**
 * Kontakte fuer die Datei: die der Website, im Netzwerk ohne eigene die der Hauptseite.
 *
 * @return string[]
 */
function djs_security_txt_contacts(): array {
    $contacts = djs_security_txt_site_contacts();
    if (!$contacts && is_multisite() && !is_main_site()) {
        switch_to_blog(get_main_site_id());
        try {
            $contacts = djs_security_txt_site_contacts();
        } finally {
            restore_current_blog();
        }
    }
    $filtered = apply_filters("djs_security_txt_contacts", $contacts);
    return is_array($filtered) ? array_values(array_filter(array_map([DJS_Security_Txt::class, "contact"], array_map("strval", $filtered)))) : $contacts;
}

/** Text der Datei - "" ohne Kontakt */
function djs_security_txt(): string {
    // Sprachen der Website (DJS-Wallstreet-Pro Multilingual: die Hauptsprache zuerst), dazu Englisch
    $languages = function_exists("djs_ml_languages") ? array_map("strval", array_keys((array) djs_ml_languages())) : [get_locale()];
    $languages[] = "en";
    $data = [
        "name" => wp_specialchars_decode((string) get_bloginfo("name"), ENT_QUOTES),
        "contacts" => djs_security_txt_contacts(),
        "expires" => DJS_Security_Txt::expires(time()),
        "languages" => DJS_Security_Txt::languages($languages),
        "canonical" => DJS_Security_Txt::canonical(home_url("/")),
    ];
    $filtered = apply_filters("djs_security_txt", $data);
    return DJS_Security_Txt::text(is_array($filtered) ? $filtered : $data);
}

/*
 * Adressen unter /.well-known/ (RFC 8615) und /security.txt gehoeren nicht WordPress: Gibt es dort
 * nichts, bleibt es bei 404. Sonst raet WordPress einen aehnlich benannten Beitrag und leitet
 * dorthin weiter - live fuehrte /.well-known/security.txt so auf das Tool "security.txt-Generator".
 */
add_filter("do_redirect_guess_404_permalink", static function ($guess) {
    $path = (string) wp_parse_url((string) wp_unslash($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH);
    return DJS_Security_Txt::reserved($path) ? false : $guess;
});

/*
 * Auslieferung wie bei den Dokumenten fuer Agenten: parse_request laeuft, bevor WordPress nach
 * Beitraegen sucht. Keine Rewrite-Regeln: nichts zu leeren, auf keiner Seite des Netzwerks.
 */
add_action("parse_request", static function (): void {
    $route = DJS_Security_Txt::route(
        (string) wp_parse_url((string) wp_unslash($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH),
        (string) wp_parse_url(home_url("/"), PHP_URL_PATH)
    );
    if ($route === "" || !djs_security_txt_enabled()) {
        return;
    }
    $text = djs_security_txt();
    if ($text === "") {
        return;
    }
    if ($route === "legacy") {
        wp_safe_redirect(home_url(DJS_Security_Txt::PATH), 301, "DJS-Wallstreet-Pro");
        exit;
    }
    status_header(200);
    header("Content-Type: " . DJS_Security_Txt::CONTENT_TYPE);
    header("Cache-Control: public, max-age=86400");
    header("X-Robots-Tag: noindex");
    header("Access-Control-Allow-Origin: *");
    if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "HEAD") {
        echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Klartext nach RFC 9116, kein HTML
    }
    exit;
}, 0);
