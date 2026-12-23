<?php
/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : color_schemes.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Einstellungen je Farbschema: Logo, Logo der Ladeblende, Hintergrundbild, Hintergrundfarbe und Schleier.
 *
 * Kann die Seite hell und dunkel erscheinen (Farbmodus "Automatisch" oder Umschalter fuer Besucher),
 * passt nicht jedes Logo und nicht jeder Hintergrund zu beiden Schemata. Diese Einstellungen haben
 * deshalb je Schema einen eigenen Wert (Theme-Mod "<name>_dark" bzw. "<name>_light"). Ist er leer,
 * gilt der gemeinsame Wert von WordPress (Logo, Hintergrundbild, Hintergrundfarbe) - ohne eigene
 * Werte sieht die Seite aus wie bisher.
 *
 * Welches Schema ein Besucher sieht, weiss der Server nicht (Seitencache, Wahl im Cookie,
 * Systemeinstellung). Er gibt die Werte aller Schemata aus, die erscheinen koennen; die Auswahl
 * trifft das CSS ueber Tokens (src/css/tokens.css). Geladen wird nur, was zu sehen ist: Ein
 * Hintergrundbild laedt der Browser erst, wenn eine Regel es braucht, das Logo des anderen Schemas
 * ist versteckt und loading="lazy".
 */
defined("ABSPATH") || exit;

/** Die Farbschemata des Themes. "dark" ist der Standard (Customizer "Theme Style"). */
const DJS_COLOR_SCHEMES = ["dark", "light"];

/**
 * Einstellungen mit eigenem Wert je Schema: Name des gemeinsamen Theme-Mods => Art und gemeinsamer Wert.
 *   attachment = ID in der Mediathek, url = Adresse eines Bildes,
 *   color      = Hex-Farbe ohne "#" (so speichert WordPress die Hintergrundfarbe).
 * Der gemeinsame Wert ist der von WordPress, beim Logo der Ladeblende der des Themes. Die
 * Hintergrundfarbe gilt nur, wenn sie von der Vorgabe abweicht - WordPress gibt sie sonst auch nicht aus.
 */
function djs_scheme_settings(): array {
    return [
        "custom_logo"      => ["type" => "attachment", "shared" => static fn() => absint(get_theme_mod("custom_logo"))],
        "page_fader_logo"  => ["type" => "attachment", "shared" => static fn() => absint(djs_theme_mod("page_fader_logo"))],
        "background_image" => ["type" => "url", "shared" => static fn() => (string) get_background_image()],
        "background_color" => ["type" => "color", "shared" => static function (): string {
            $color = (string) get_background_color();
            return $color === (string) get_theme_support("custom-background", "default-color") ? "" : djs_scheme_sanitize("color", $color);
        }],
    ];
}

/**
 * Schemata, in denen die Seite erscheinen kann: beide im Modus "Automatisch", mit dem Umschalter
 * fuer Besucher und in der Vorschau des Customizers (dort laesst sich das andere Schema ansehen),
 * sonst nur das gewaehlte.
 */
function djs_color_schemes_shown(): array {
    if (djs_color_mode() === "auto" || djs_color_mode_toggle_enabled() || is_customize_preview()) {
        return DJS_COLOR_SCHEMES;
    }
    return [djs_color_scheme()];
}

/** Gespeicherten Wert einer Art bereinigen. Ungueltig wird leer (0 bzw. ""). */
function djs_scheme_sanitize(string $type, $value) {
    switch ($type) {
        case "attachment":
            return is_numeric($value) ? absint($value) : 0;
        case "url":
            return is_string($value) ? esc_url_raw(trim($value)) : "";
        case "color":
            return is_string($value) ? strtolower((string) sanitize_hex_color_no_hash(ltrim(trim($value), "#"))) : "";
    }
    return "";
}

/**
 * Wert einer Einstellung im Schema $scheme: der eigene des Schemas, sonst der gemeinsame.
 * null fuer unbekannte Einstellungen oder Schemata.
 */
function djs_scheme_value(string $name, string $scheme) {
    $settings = djs_scheme_settings();
    if (!isset($settings[$name]) || !in_array($scheme, DJS_COLOR_SCHEMES, true)) {
        return null;
    }
    $type = $settings[$name]["type"];
    $own  = djs_scheme_sanitize($type, djs_theme_mod("{$name}_{$scheme}"));
    return $own ?: djs_scheme_sanitize($type, ($settings[$name]["shared"])());
}

/** Werte einer Einstellung in den Schemata, die erscheinen koennen: Schema => Wert. */
function djs_scheme_values(string $name): array {
    $values = [];
    foreach (djs_color_schemes_shown() as $scheme) {
        $values[$scheme] = djs_scheme_value($name, $scheme);
    }
    return $values;
}

/**
 * Schleier ueber dem Hintergrund im Schema $scheme, in Prozent (0 = keiner). Er liegt dort, wo
 * Inhalte ohne Rahmen direkt auf dem Bild stehen (components.css). Vorgaben: dunkel keiner,
 * hell 94 % - sonst stuende dunkle Schrift auf einem dunklen Bild.
 */
function djs_background_veil(string $scheme): int {
    return max(0, min(100, (int) djs_theme_mod("background_veil_{$scheme}")));
}

/* -------------------------------------------------------------------------
 *  Hintergrund
 * ---------------------------------------------------------------------- */

/** Hintergrundbilder der Schemata, die erscheinen koennen (Schema => Adresse), ohne leere. */
function djs_background_images(): array {
    return array_filter(array_map(static fn($url) => set_url_scheme((string) $url), djs_scheme_values("background_image")));
}

/** Gibt es in einem der Schemata einen Hintergrund (Bild oder Farbe)? Dann traegt der body .custom-background. */
function djs_page_background_present(): bool {
    return djs_background_images() !== [] || array_filter(djs_scheme_values("background_color")) !== [];
}

/**
 * Lage, Groesse, Wiederholung und Bindung des Hintergrundbilds (Customizer > Hintergrundbild). Sie
 * gelten fuer die Bilder aller Schemata. Geprueft wie in WordPress (_custom_background_cb).
 */
function djs_background_geometry(): array {
    $mod = static fn(string $name): string => (string) get_theme_mod("background_{$name}", get_theme_support("custom-background", "default-" . str_replace("_", "-", $name)));
    $one = static fn(string $value, array $allowed, string $fallback): string => in_array($value, $allowed, true) ? $value : $fallback;

    return [
        "position"   => $one($mod("position_x"), ["left", "center", "right"], "left") . " " . $one($mod("position_y"), ["top", "center", "bottom"], "top"),
        "size"       => $one($mod("size"), ["auto", "contain", "cover"], "auto"),
        "repeat"     => $one($mod("repeat"), ["repeat-x", "repeat-y", "repeat", "no-repeat"], "repeat"),
        "attachment" => $mod("attachment") === "fixed" ? "fixed" : "scroll",
    ];
}

/** CSS-Wert url('...') einer Bildadresse. */
function djs_css_url(string $url): string {
    return "url('" . esc_url($url) . "')";
}

/**
 * Variablen des Hintergrunds fuer :root. tokens.css bildet daraus je Schema --page-bg-image,
 * --page-bg-color, --theme-background-color und --page-veil-alpha. Fehlt ein Bild oder eine Farbe, steht
 * die Variable nicht da - dann gilt der Rueckfall in tokens.css (kein Bild, keine Farbe).
 */
function djs_scheme_background_vars(): array {
    $vars = [];
    foreach (djs_background_images() as $scheme => $url) {
        $vars["--page-bg-image-{$scheme}"] = djs_css_url($url);
    }
    foreach (array_filter(djs_scheme_values("background_color")) as $scheme => $color) {
        $vars["--page-bg-color-{$scheme}"] = "#" . $color;
    }
    foreach (DJS_COLOR_SCHEMES as $scheme) {
        $vars["--page-veil-{$scheme}"] = djs_background_veil($scheme) . "%";
    }
    return $vars;
}

/**
 * Bilder fuer Telefone und kleine Tablets: dieselben Dateien in 1024 px Breite (djs_background_image_small).
 * Sie liegen als Flaeche hinter den Kacheln - der Unterschied ist dort nicht zu sehen, die Datei aber
 * nur ein Bruchteil so gross.
 */
function djs_scheme_background_small_vars(): array {
    $vars = [];
    foreach (djs_background_images() as $scheme => $url) {
        $small = djs_background_image_small($url);
        if ($small !== "") {
            $vars["--page-bg-image-{$scheme}"] = djs_css_url($small);
        }
    }
    return $vars;
}

/**
 * Hintergrund im <head> (wp-head-callback von custom-background) statt der Ausgabe von WordPress:
 * Bild und Farbe kommen aus den Tokens des Schemas. Liegt das Bild fest hinter der Seite, malt es die
 * Ebene .page-backdrop (djs_page_background_css), am body steht dann nur die Farbe.
 */
function djs_custom_background_cb(): void {
    if (!djs_page_background_present()) {
        // Wie WordPress: Die Vorschau des Customizers braucht das Element
        if (is_customize_preview()) {
            echo '<style id="custom-background-css"></style>' . "\n";
        }
        return;
    }
    $css = "background-color:var(--page-bg-color);";
    if (!djs_background_is_fixed()) {
        $geometry = djs_background_geometry();
        $css .= "background-image:var(--page-bg-image);"
            . "background-position:{$geometry["position"]};"
            . "background-size:{$geometry["size"]};"
            . "background-repeat:{$geometry["repeat"]};"
            . "background-attachment:{$geometry["attachment"]};";
    }
    echo '<style id="custom-background-css">body.custom-background{' . $css . "}</style>\n";
}

/**
 * Liegt ein Hintergrundbild fest hinter der Seite (Customizer > Hintergrundbild, ohne "Mit Seite
 * scrollen")? Dann malt es die Ebene .page-backdrop statt des body. background-attachment: fixed
 * kennt Safari auf iPhone und iPad nicht: Das Bild lief dort mit der Seite mit und wurde bei
 * "cover" auf die ganze Seitenhoehe aufgezogen - zu sehen war ein unscharfer Ausschnitt.
 * Eine feste Ebene verhaelt sich in jedem Browser gleich.
 */
function djs_background_is_fixed(): bool {
    return djs_background_images() !== [] && djs_background_geometry()["attachment"] === "fixed";
}

/**
 * CSS des Hintergrunds fuer den :root-Block (custom_style.php): Variablen je Schema, die feste Ebene,
 * die Ladeblende und die kleinen Bilder fuer schmale Bildschirme.
 */
function djs_page_background_css(): string {
    $root = "";
    foreach (djs_scheme_background_vars() as $name => $value) {
        $root .= "{$name}:{$value};";
    }
    $css = ":root{{$root}}";

    if (djs_background_images() === []) {
        return $css;
    }
    $geometry = djs_background_geometry();
    $layer    = "background-image:var(--page-bg-image);"
        . "background-size:{$geometry["size"]};"
        . "background-repeat:{$geometry["repeat"]};"
        . "background-position:{$geometry["position"]};";

    // Ladeblende: dasselbe Bild auf der Grundfarbe des Schemas
    $css .= "#page_fader{{$layer}background-color:var(--theme-background-color);background-attachment:{$geometry["attachment"]};}";
    if (djs_background_is_fixed()) {
        $css .= ".page-backdrop{{$layer}}";
    }

    $small = "";
    foreach (djs_scheme_background_small_vars() as $name => $value) {
        $small .= "{$name}:{$value};";
    }
    if ($small !== "") {
        $css .= "@media (max-width:782px){:root{{$small}}}";
    }
    return $css;
}

add_action("wp_body_open", static function (): void {
    if (djs_background_is_fixed()) {
        echo '<div class="page-backdrop" aria-hidden="true"></div>';
    }
}, 1);

// Den body kennzeichnet WordPress nur nach dem gemeinsamen Bild und der gemeinsamen Farbe
add_filter("body_class", static function (array $classes): array {
    if (djs_page_background_present() && !in_array("custom-background", $classes, true)) {
        $classes[] = "custom-background";
    }
    return $classes;
});

/* -------------------------------------------------------------------------
 *  Logo
 * ---------------------------------------------------------------------- */

/** Logos der Schemata, die erscheinen koennen (Schema => Mediathek-ID), ohne leere. */
function djs_logo_ids(): array {
    return array_filter(djs_scheme_values("custom_logo"));
}

function djs_has_logo(): bool {
    return djs_logo_ids() !== [];
}

/**
 * Logo als <img>. Haben die Schemata verschiedene Logos, stehen beide da: je eines mit der Klasse
 * custom-logo--dark bzw. --light, die Tokens --logo-dark-display/--logo-light-display (tokens.css)
 * zeigen das passende. Das Logo des eingestellten Schemas laedt sofort, das andere erst, wenn es
 * zu sehen ist (versteckt mit loading="lazy" laedt der Browser es nicht). Im Modus "Automatisch"
 * entscheidet erst die Systemeinstellung - dann laden beide, sobald sie zu sehen sind.
 * Hat nur ein Schema ein Logo (und es gibt kein gemeinsames), zeigt das andere dasselbe: Ob statt
 * des Logos der Titel erscheint, entscheidet djs_has_logo() fuer beide Schemata zugleich - sonst
 * stuende dort weder Logo noch Titel.
 */
function djs_logo_markup(): string {
    return djs_logo_images(djs_logo_ids());
}

/** Bilder zu Logos je Schema (Schema => Mediathek-ID) wie bei djs_logo_markup() beschrieben. */
function djs_logo_images(array $ids): string {
    if ($ids === []) {
        return "";
    }
    $attrs = [
        "class"         => "custom-logo",
        "alt"           => get_bloginfo("name", "display"),
        "loading"       => "eager",
        // "auto": sonst vergibt WordPress dem ersten Bild der Seite von sich aus "high" - das gehoert dem Banner
        "fetchpriority" => "auto",
        "decoding"      => "async",
    ];
    if (count(array_unique($ids)) === 1) {
        return (string) wp_get_attachment_image(reset($ids), "full", false, $attrs);
    }

    $mode = djs_color_mode();
    $html = "";
    foreach ($ids as $scheme => $id) {
        $html .= (string) wp_get_attachment_image($id, "full", false, [
            "class"   => "custom-logo custom-logo--{$scheme}",
            "loading" => $mode === $scheme ? "eager" : "lazy",
        ] + $attrs);
    }
    return $html;
}

/* -------------------------------------------------------------------------
 *  Logo der Ladeblende
 * ---------------------------------------------------------------------- */

/**
 * Logos der Ladeblende (Customizer > Globale Einstellungen > Ladeblende): Schema => Mediathek-ID.
 * Leer, solange kein Schema ein eigenes hat - dann zeigt die Blende den Kopf der Seite wie bisher
 * (Logo oder Titel). Sonst je Schema das eigene, ohne eigenes das Logo der Seite in diesem Schema.
 */
function djs_fader_logo_ids(): array {
    $own = array_filter(djs_scheme_values("page_fader_logo"));
    if ($own === []) {
        return [];
    }
    $ids = [];
    foreach (djs_color_schemes_shown() as $scheme) {
        $ids[$scheme] = $own[$scheme] ?? (int) djs_scheme_value("custom_logo", $scheme);
    }
    return array_filter($ids);
}

/** Logo der Ladeblende als <img> (eines oder je Schema eines, wie das Logo der Seite); "" ohne eigenes. */
function djs_fader_logo_markup(): string {
    return djs_logo_images(djs_fader_logo_ids());
}

/** Groesste Breite des Logos in der Ladeblende (Customizer und Ausgabe). */
const DJS_FADER_LOGO_MAX_WIDTH = 800;

/** Breite des Logos in der Ladeblende in Pixeln; 0 = wie das Logo im Kopf. */
function djs_fader_logo_width(): int {
    return min(DJS_FADER_LOGO_MAX_WIDTH, absint(djs_theme_mod("page_fader_logo_width")));
}
