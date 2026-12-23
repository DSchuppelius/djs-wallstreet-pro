<?php
/*
 * Created on   : Fri Dec 11 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : editor.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Block-Editor: Beitraege sehen beim Schreiben aus wie auf der Website. Das Stylesheet
 * assets/dist/editor.css entsteht aus denselben Quellen wie theme.css (src/css/editor.css).
 */
defined("ABSPATH") || exit;

/**
 * Optionen, die den Beitragsinhalt veraendern - der Editor uebernimmt sie von der Website.
 * "has-frame" bestimmt die Farbe der Flaeche (Glas im Rahmen).
 */
const DJS_EDITOR_OPTION_CLASSES = ["a_underlined", "a_mark_targets", "has-frame"];

/**
 * Stylesheet des Themes in den Einstellungen des Beitragseditors - wie add_editor_style(), nur
 * ohne dass der Editor jede Regel umschreibt (im Rahmen bleibt CSS unveraendert).
 *
 * Die Reihenfolge entspricht damit der Website: erst die Grundregeln von WordPress (theme.json,
 * Abstaende der Layouts), dann das Theme, zuletzt die Einstellungen einzelner Bloecke. Als <link>
 * im Kopf des Rahmens kaeme das Theme vor die Grundregeln und verloere jeden Gleichstand.
 * "Theme-Stile verwenden" in den Einstellungen des Editors schaltet es wie gewohnt ab.
 *
 * Nur der Beitragseditor: Er zeigt den Inhalt in einem Rahmen (WordPress 7.2 immer). Aeltere
 * Versionen verzichten mit klassischen Meta-Boxen darauf - dann schreibt der Editor jede Regel auf
 * seine Flaeche um, langsamer, aber ohne die Oberflaeche zu treffen. Die Widget-Editoren bleiben aussen
 * vor: ihre Bloecke sind keine Beitraege.
 */
add_filter("block_editor_settings_all", static function (array $settings, $context): array {
    $file = get_template_directory() . "/assets/dist/editor.css";
    if (!$context instanceof WP_Block_Editor_Context || $context->name !== "core/edit-post" || !is_readable($file)) {
        return $settings;
    }

    $settings["styles"][] = [
        "css"            => (string) file_get_contents($file),
        "__unstableType" => "theme",
        "isGlobalStyles" => false,
    ];
    return $settings;
}, 10, 2);

/**
 * Schriften, Customizer-Werte und Farbschema fuer den Rahmen (iframe) des Editors.
 *
 * WordPress sammelt die Dateien fuer den Rahmen ueber "enqueue_block_assets" und schaltet dabei die
 * Skripte des Editors ab - wp_should_load_block_editor_scripts_and_styles() ist nur in diesem
 * Durchgang false. Nur dann kommt das Theme dazu: In der Admin-Seite um den Editor herum wuerden
 * die Schriften und Variablen ins Leere gehen, auf der Website laedt sie theme_scripts().
 */
function djs_editor_canvas_assets(): void {
    if (!is_admin() || wp_should_load_block_editor_scripts_and_styles()) {
        return;
    }

    theme_font_scripts();
    wp_register_style("djs-wallstreet-pro-editor", false, ["wallstreet-fonts"], null);
    wp_enqueue_style("djs-wallstreet-pro-editor");
    wp_add_inline_style("djs-wallstreet-pro-editor", djs_root_inline_css());

    // Farbschema und Optionen setzt ein Skript am <html> des Rahmens - das <body> zeichnet der
    // Editor selbst und ersetzt dabei dessen Klassen.
    $mode   = djs_color_mode();
    $canvas = [
        "theme"   => $mode === "auto" ? "" : "wallstreet-" . $mode,
        // dazu die Klassen des Akzentstils (accent-...): er zeichnet Zitate und den Blockstil "Abschnittsueberschrift",
        // und die der Stil-Einstellungen (Flaechenton, Titel, Knoepfe ...), die auch auf der Website am <html> stehen
        "classes" => array_merge(
            array_values(array_filter(djs_option_classes(), static fn(string $class): bool => in_array($class, DJS_EDITOR_OPTION_CLASSES, true) || str_starts_with($class, "accent-"))),
            djs_style_option_classes()
        ),
    ];
    wp_register_script("djs-wallstreet-pro-editor", false, [], null);
    wp_enqueue_script("djs-wallstreet-pro-editor");
    wp_add_inline_script(
        "djs-wallstreet-pro-editor",
        "(function(d,o){if(o.theme)d.setAttribute(\"data-theme\",o.theme);o.classes.forEach(function(c){d.classList.add(c);});})(document.documentElement," . wp_json_encode($canvas) . ");"
    );
}
add_action("enqueue_block_assets", "djs_editor_canvas_assets");
