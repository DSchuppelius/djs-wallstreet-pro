<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : link_names.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Eindeutige Linknamen fuer Screenreader. Karten wiederholen dieselben Links ("GitHub", "Details",
 * "Erfahre mehr", "3 Kommentare"), jede Karte mit anderem Ziel. Vorgelesen oder in der Linkliste
 * eines Screenreaders sind sie nicht zu unterscheiden (WCAG 2.4.4; PageSpeed: "Identische Links
 * haben denselben Zweck"). Hinter den sichtbaren Text kommt deshalb, nur fuer Screenreader, wozu
 * der Link gehoert: "GitHub – PHP E-Rechnung Toolkit". Der sichtbare Text bleibt vorn, damit ihn
 * auch die Sprachsteuerung findet (WCAG 2.5.3) - wie bei den Social-Links der Team-Karte.
 */
defined("ABSPATH") || exit;

/** Titel als reiner Text: ohne Auszeichnung und ohne weiche Trennstriche (Umbruch in Kacheln). */
function djs_plain_title(string $title): string {
    return trim(str_replace(["&shy;", "\u{AD}"], "", wp_strip_all_tags($title)));
}

/** " – Titel" als Text (noch zu entschaerfen), leer ohne Titel. */
function djs_link_context(string $title): string {
    $title = djs_plain_title($title);
    return $title === "" ? "" : " – " . $title;
}

/** Derselbe Zusatz als Span nur fuer Screenreader, direkt hinter den sichtbaren Linktext. */
function djs_link_context_html(string $title): string {
    $context = djs_link_context($title);
    return $context === "" ? "" : '<span class="screen-reader-text">' . esc_html($context) . "</span>";
}
