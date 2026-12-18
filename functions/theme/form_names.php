<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : form_names.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Namen von Formularfeldern, die Plugins ins Formular des Themes setzen.
 *
 * GDPR Framework, Zustimmung im Kommentarformular: Der Text "Ich stimme der Datenschutzerklaerung
 * zu" steht in einem <span for="gdpr_terms"> - for gilt nur an <label>. Das Kaestchen hatte deshalb
 * als Namen nur sein aria-label "GDPR Checkbox" (englisch, der sichtbare Text fehlt darin: WCAG
 * 2.5.3), ein Klick auf den Text setzte kein Haekchen, und Agenten (WebMCP) fanden fuer das Feld
 * keine Beschreibung. Das Theme macht daraus ein <label> und laesst das aria-label weg; die Zeile
 * sieht aus wie die Benachrichtigungs-Haekchen darunter, die schon <label> sind (components.css).
 * Steht die Zeile anders da (Update des Plugins), bleibt sie, wie sie ist.
 */
defined("ABSPATH") || exit;

function djs_gdpr_terms_label(string $html): string {
    return (string) preg_replace_callback(
        '~<span(\s+)for="gdpr_terms"(\s*)>(.*?)</span>~s',
        static function (array $m): string {
            // Das Kaestchen steht im Label: sein Name ist der Text daneben
            $inner = (string) preg_replace('~(<input\b[^>]*\bid="gdpr_terms"[^>]*?)\s+aria-label="[^"]*"~', '$1', $m[3], 1);
            return "<label" . $m[1] . 'for="gdpr_terms"' . $m[2] . ">" . $inner . "</label>";
        },
        $html,
        1
    );
}
