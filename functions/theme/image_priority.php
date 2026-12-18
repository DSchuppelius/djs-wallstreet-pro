<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : image_priority.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Welches Bild sofort laedt, welches spaeter, welches zuerst.
 *
 * fetchpriority="high" bekommt je Seite genau ein Bild: das erste, das danach fragt
 * (djs_lead_priority) - Seitenbanner, erstes Slide des eigenen Sliders, Beitragsbild oben, sonst
 * das erste Bild der Startseiten-Abschnitte. Mehrere "high" heben den Hinweis gegenseitig auf.
 * WordPress fuehrt dafuer ein eigenes Merkzeichen (wp_high_priority_element_flag), auf das sich
 * das Theme nicht verlaesst: Ein grosses Logo mit fetchpriority="auto" setzt es schon zurueck.
 *
 * Startseite: Die Bilder des ersten Abschnitts, der etwas zeigt, laden sofort - hoechstens so viele,
 * wie WordPress Inhaltsbilder sofort laedt (wp_omit_loading_attr_threshold, Vorgabe 3). Welcher
 * Abschnitt oben steht, ist einstellbar (front_page_data); template-parts/index/selector.php gibt
 * das Kontingent vor ihm frei und schliesst es danach. Ein Abschnitt ohne Bilder verbraucht es so
 * nicht fuer Bilder weit unten. Vorher hatte jedes Kartenbild loading="lazy": Mobil stand das
 * erste Beitragsbild unter dem Slider im ersten Bildschirm, war das groesste Element und begann
 * erst nach dem Layout zu laden (PageSpeed mobil auf daniel-schuppelius.de, Dezember 2026:
 * LCP 3,9 s, davon 1,3 s Verzoegerung, "LCP-Ressourcen sollten nicht loading=lazy verwenden").
 * Tests: tests/image-priority.test.php
 */
defined("ABSPATH") || exit;

/**
 * fetchpriority fuer ein Bild, das das groesste im ersten Bildschirm sein kann: "high" fuer das
 * erste, das fragt, und nur, wenn kein Bannerbild darueber steht (das setzt "high" selbst); sonst
 * "auto".
 */
function djs_lead_priority(): string {
    if (DJS_Context::get("banner_image") || DJS_Context::get("lead_image")) {
        return "auto";
    }
    DJS_Context::set("lead_image", true);
    return "high";
}

/**
 * Die naechsten $count Bilder in Karten und Abschnitten laden sofort (0: alle weiteren lazy).
 */
function djs_eager_images(int $count): void {
    DJS_Context::set("eager_images", max(0, $count));
}

/**
 * loading und fetchpriority fuer ein Bild in Karten, Listen und Abschnitten: sofort, solange
 * djs_eager_images reicht, das erste davon mit "high" (djs_lead_priority); sonst lazy. "auto"
 * steht ausdruecklich da - ohne Angabe gaebe WordPress einem sofort ladenden Bild "high" selbst.
 *
 * @return array<string, string>
 */
function djs_card_image_loading(): array {
    $left = (int) DJS_Context::get("eager_images", 0);
    if ($left <= 0) {
        return ["loading" => "lazy"];
    }
    DJS_Context::set("eager_images", $left - 1);
    return ["loading" => "eager", "fetchpriority" => djs_lead_priority()];
}

/**
 * Dieselben Angaben als Attribute fuer ein <img>, das nicht ueber WordPress entsteht.
 *
 * @param array<string, string> $attrs
 */
function djs_image_loading_attrs(array $attrs): string {
    $html = "";
    foreach ($attrs as $name => $value) {
        $html .= " " . $name . '="' . esc_attr($value) . '"';
    }
    return $html;
}
