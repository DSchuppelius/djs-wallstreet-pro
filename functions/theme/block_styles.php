<?php
/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : block_styles.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Blockstile fuer die Erkennungszeichen des Themes: im Block-Editor unter "Stile" waehlbar, statt
 * ueber CSS-Klassen, die man kennen muss. WordPress setzt dafuer is-style-<name> an den Block; das
 * Aussehen steht in src/css/blocks.css (Abschnitt "Blockstile"), die Buttons bei den
 * Standardaktionen in src/css/glass.css. tests/block-styles.test.php prueft, dass jeder Stil dort
 * Regeln hat.
 */
defined("ABSPATH") || exit;

/**
 * Blockstile je Block: Name => Bezeichnung im Editor.
 *   core/group    Glasflaeche wie die Kacheln des Themes
 *   core/heading  Abschnittsueberschrift: Titel mit Kontur, darunter Linie, Balken und Raute
 *   core/gallery  Bildkarten wie .djs-bilder (Kante, Grund, Unterschrift unter dem Bild), auch fuer
 *                 Zeichnungen (ganz, weisser Grund) und quadratisch
 *   core/image    eine Bildkarte; links oder rechts ausgerichtet wie .djs-bilder--links/--rechts
 *   core/button   Standardaktionen mit Symbol und Farbe - nur die, die ein Link sein koennen
 *                 (Kopieren, Speichern, Loeschen brauchen ein Skript und bleiben den Werkzeugen)
 */
function djs_block_styles(): array {
    return [
        "core/group"   => [
            "glass" => _x("Glass", "Block style name", "djs-wallstreet-pro"),
        ],
        "core/heading" => [
            "section" => _x("Section heading", "Block style name", "djs-wallstreet-pro"),
        ],
        "core/gallery" => [
            "cards"        => _x("Cards", "Block style name", "djs-wallstreet-pro"),
            "cards-plan"   => _x("Cards: drawings", "Block style name", "djs-wallstreet-pro"),
            "cards-square" => _x("Cards: square", "Block style name", "djs-wallstreet-pro"),
        ],
        "core/image"   => [
            "card"      => _x("Card", "Block style name", "djs-wallstreet-pro"),
            "card-plan" => _x("Card: drawing", "Block style name", "djs-wallstreet-pro"),
        ],
        "core/button"  => [
            "download" => _x("Download", "Block style name", "djs-wallstreet-pro"),
            "print"    => _x("Print", "Block style name", "djs-wallstreet-pro"),
            "share"    => _x("Share", "Block style name", "djs-wallstreet-pro"),
        ],
    ];
}

add_action("init", static function (): void {
    foreach (djs_block_styles() as $block => $styles) {
        foreach ($styles as $name => $label) {
            register_block_style($block, ["name" => $name, "label" => $label]);
        }
    }
});
