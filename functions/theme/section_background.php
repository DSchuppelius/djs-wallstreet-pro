<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : section_background.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

/**
 * Hintergrundbild eines Bands ueber die volle Breite (Features, Testimonials) als Attribute fuer
 * sein <section>: das Bild in --section-bg, dazu data-bg-lazy. Mit Skript (Klasse .js am <html>)
 * haelt sections.css das Bild zurueck, bis theme.js (initLazyBackgrounds) das Band kurz vor dem
 * Fenster sieht und das Attribut entfernt; ohne Skript laedt es sofort wie bisher.
 *
 * Hintergrundbilder kennen kein loading="lazy": Der Browser holte das Bild des Features-Bands
 * (live 181 KiB) sonst gleich beim ersten Zeichnen, obwohl das Band am Telefon elf Bildschirme
 * tiefer liegt - noch vor den Bildern des Sliders, mit denen es sich die Leitung teilte.
 *
 * Leer ohne Bild.
 */
function djs_section_background_attributes(string $url): string {
    $url = esc_url($url);
    return $url === "" ? "" : ' style="--section-bg: url(\'' . $url . '\')" data-bg-lazy';
}
