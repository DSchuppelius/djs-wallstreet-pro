<?php
/*
 * Created on   : Sat Dec 05 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : support.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Kleiner Spenden-Abschnitt ("Unterstuetzung"): Ueberschrift, ein Satz und bis zu drei Knoepfe
 * (z. B. PayPal, Wunschliste). Eingestellt im Customizer (Globale Optionen > Unterstuetzung),
 * gezeigt unter einzelnen Tools und/oder Beitraegen, in der Mediathek je nach Art - und ueberall
 * dort, wo der Shortcode [djs_support] steht (Sidebar-Widget, Seite).
 *
 * Bewusst nur Links: kein Skript eines Zahlungsanbieters, also nichts, was ohne Einwilligung
 * Daten an Dritte schickt. Ein PayPal-Spendenknopf ist als Link genauso erreichbar:
 * https://www.paypal.com/donate/?hosted_button_id=...
 */
defined("ABSPATH") || exit;

/**
 * Die Knoepfe des Abschnitts - nur Paare mit Beschriftung und Adresse.
 *
 * @return array<int, array{label:string, url:string}>
 */
function djs_support_links(): array {
    $setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $links = [];
    foreach ([1, 2, 3] as $n) {
        $label = trim((string) $setup->get("support_link{$n}_label"));
        $url   = trim((string) $setup->get("support_link{$n}_url"));
        if ($label !== "" && $url !== "") {
            $links[] = ["label" => $label, "url" => $url];
        }
    }
    return (array) apply_filters("djs_support_links", $links);
}

/**
 * Arten der Mediathek mit eigenen Werken. Sendungen, Filmtipps und Zitate gehoeren anderen, dort steht der Abschnitt
 * nur, wenn es so eingestellt ist (support_on_media = "all").
 */
const DJS_SUPPORT_OWN_MEDIA = ["music", "own"];

/** Wird der Abschnitt an dieser Stelle gezeigt? $where: tool, media (dazu $kind, die Art), post oder shortcode. */
function djs_support_shown(string $where, string $kind = ""): bool {
    $setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $shown = (bool) $setup->get("support_enabled") && djs_support_links();
    if ($shown && $where === "media") {
        $media = (string) $setup->get("support_on_media");
        $shown = $media === "all" || ($media === "own" && in_array($kind, DJS_SUPPORT_OWN_MEDIA, true));
    } elseif ($shown && $where !== "shortcode") {
        $shown = (bool) $setup->get($where === "tool" ? "support_on_tools" : "support_on_posts");
    }
    return (bool) apply_filters("djs_support_shown", $shown, $where, $kind);
}

/** Der Satz des Abschnitts: der eingestellte, sonst einer, der zur Stelle passt. Musik hat ein eigenes Feld. */
function djs_support_text(string $where, string $kind = ""): string {
    $setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $text  = $where === "media" && $kind === "music" ? trim((string) $setup->get("support_text_music")) : "";
    $text  = $text !== "" ? $text : trim((string) $setup->get("support_text"));
    if ($text !== "") {
        return $text;
    }
    if ($where !== "media") {
        return __("Do you like my work, or did a tool save you some time? I would be happy about a small thank-you.", "djs-wallstreet-pro");
    }
    return match ($kind) {
        "music" => __("Do you like my music? I would be happy about a small thank-you.", "djs-wallstreet-pro"),
        "own"   => __("Do you like my videos? I would be happy about a small thank-you.", "djs-wallstreet-pro"),
        default => __("Did you find something good here? I would be happy about a small thank-you.", "djs-wallstreet-pro"),
    };
}

/**
 * Der Abschnitt als HTML, leer wenn er hier nicht gezeigt wird. In der Mediathek traegt er die Sprungmarke
 * #support-box, zu ihr fuehrt der Link am Plattenteller.
 */
function djs_support_box(string $where, string $class = "surface-card", string $kind = ""): string {
    if (!djs_support_shown($where, $kind)) {
        return "";
    }
    $title = trim((string) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("support_title"));
    $title = $title !== "" ? $title : __("Support", "djs-wallstreet-pro");
    $text  = djs_support_text($where, $kind);

    $html  = '<section' . ($where === "media" ? ' id="support-box"' : "") . ' class="support-box' . ($class !== "" ? " " . esc_attr($class) : "") . '" aria-label="' . esc_attr($title) . '">';
    // Im Widget oder Seitentext ([djs_support], --inline) ohne Symbol
    if (!str_contains($class, "support-box--inline")) {
        $html .= '<span class="material-icons support-box__icon" aria-hidden="true">volunteer_activism</span>';
    }
    $html .= '<div class="support-box__body"><p class="support-box__title">' . esc_html($title) . "</p>";
    $html .= '<p class="support-box__text">' . nl2br(wp_kses_post($text)) . "</p></div>";
    $html .= '<p class="support-box__links">';
    foreach (djs_support_links() as $link) {
        $html .= '<a class="btn btn-primary btn-sm" href="' . esc_url($link["url"]) . '" target="_blank" rel="noopener noreferrer">' . esc_html($link["label"]) . "</a>";
    }
    return $html . "</p></section>";
}

// [djs_support] - z. B. in einem Text-Widget der Sidebar; dort ohne eigene Flaeche (das Widget hat schon eine)
add_shortcode("djs_support", static function ($atts): string {
    $atts = shortcode_atts(["class" => ""], (array) $atts, "djs_support");
    return djs_support_box("shortcode", trim("support-box--inline " . sanitize_html_class((string) $atts["class"])));
});
