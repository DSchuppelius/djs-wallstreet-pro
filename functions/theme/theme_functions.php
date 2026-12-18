<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : theme_functions.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

function get_values_on_current_option($option, $positive, $negative = "", $prefix = "", $suffix = "") {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();

    $wert = $current_setup->get($option);
    return !empty($wert) ? $prefix . $positive . $suffix : null;
}

function values_on_current_option($option, $positive, $negative = "", $prefix = "", $suffix = "") {
    echo get_values_on_current_option($option, $positive, $negative, $prefix, $suffix);
}

function get_blank_target($option, $prefix = null) {
    $result = 'target="';
    if ($option) {
        $result .= '_blank"';
    } else {
        $result .= '_self"';
    }
    return !empty($prefix) ? $prefix . " " . $result : $result;
}

function blank_target($option, $prefix = null) {
    echo get_blank_target($option, $prefix);
}

function is_noframe_with_bigborder() {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    if (!$current_setup->get("addframe") && $current_setup->get("bigborder")) {
        return true;
    }

    return false;
}

function is_meta_enabled($zone = "all") {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $pages = ["page.php", "template/page-full-width.php"];
    $pages_dateless = ["template/page-full-width-dateless.php", "template/page-full-width-no-meta.php", "template/about-us.php"];
    // OFFENER PUNKT (Verhalten bewusst unveraendert):
    // is_page_template("search.php") kann nie true werden - search.php ist ein Template
    // der Hierarchie, kein Seiten-Template mit "Template Name"-Header. Die Zone "archive"
    // liefert dadurch nie true. Gemeint war vermutlich is_search() bzw. is_archive(); das
    // zu aendern wuerde aber die Meta-Anzeige auf Such- und Archivseiten umstellen, und
    // welcher Zustand beabsichtigt war, geht aus dem Code nicht hervor.
    // Nebenbefund: array_push() erzeugt hier ein verschachteltes Array ([[..],[..],[..]]),
    // contains_page_templates() reicht die inneren Arrays anschliessend an
    // is_page_template() weiter, das einen String erwartet.
    $archives = ["search.php"];
    $combined = [];
    array_push($combined, $pages, $archives, $pages_dateless);

    switch ($zone) {
        case "blog":
            if (!contains_page_templates($combined) && $current_setup->get("blog_meta_section_settings") == false) {
                return true;
            }
            break;
        case "page":
            if (is_meta_enabled("page_dateless") || is_meta_enabled("page_date")) {
                return true;
            }
            break;
        case "archive":
            if (contains_page_templates($archives) && $current_setup->get("archive_page_meta_section_settings") == false) {
                return true;
            }
            break;
        case "page_date":
            if (contains_page_templates($pages) && $current_setup->get("page_meta_section_settings") == false) {
                return true;
            }
            break;
        case "page_dateless":
            if (contains_page_templates($pages_dateless) && $current_setup->get("page_meta_section_settings") == false) {
                return true;
            }
            break;
        case "with_date":
            if (is_meta_enabled("blog") || is_meta_enabled("page_date") || is_meta_enabled("archive")) {
                return true;
            }
            break;
        default:
            if (is_meta_enabled("blog") || is_meta_enabled("page") || is_meta_enabled("archive")) {
                return true;
            }
            break;
    }

    return false;
}

function contains_page_templates($templates) {
    if (is_array($templates)) {
        foreach ($templates as $template) {
            if (is_page_template($template)) {
                return true;
            }
        }
    }

    return false;
}

function is_loaded_template($my_template) {
    return djs_loaded_template() === $my_template;
}

function is_denied_specialtemplate() {
    return !defined("DJS_POSTTYPE_PLUGIN") && str_contains(get_page_template_slug(), "template-specials");
}

function show_rellax_div() {
    if (!is_404() && DJS_Context::get("banner") && !is_denied_specialtemplate())
        return true;

    return false;
}

/**
 * Zusaetzliche Fassungen einer Bildgroesse - nur fuer Bilder, die dort wirklich stehen.
 *
 * Fuer hart zugeschnittene Groessen baut WordPress nur dann ein srcset, wenn es weitere Dateien
 * im selben Seitenverhaeltnis gibt. Als registrierte Bildgroessen wuerden diese Fassungen fuer JEDEN
 * Upload erzeugt; hier entstehen sie nur fuer Bilder, die im Slider, im Portfolio oder bei einem
 * Team-Mitglied stehen, einmalig beim ersten Aufruf (djs_ensure_image_sizes). Sie stehen danach in
 * den Metadaten des Anhangs: WordPress nimmt sie von selbst ins srcset auf und loescht sie zusammen
 * mit dem Bild.
 *
 *   bigbanner-thumb  Startseiten-Slider (2144 x 800). Ohne Zwischenstufe ging das Bild immer in voller
 *                    Breite (rund 600 kB) auch an Telefone. Nur eine: Eine noch kleinere (1072)
 *                    bekaemen Telefone mit 2-facher Pixeldichte - sichtbar unscharf.
 *   port-thumb       Portfolio- und Team-Kacheln (550 x 550). Gezeigt werden sie live mit 232 px
 *                    (Desktop 1350), 332 px (1920), auf Tablet und Telefon um 350 px bei 1,75- bis
 *                    2-facher Dichte (630 - 690 Bildpunkte) - bisher gab es dafuer nur 550 und 1000.
 */
function djs_extra_image_sizes(): array {
    return [
        "bigbanner-thumb" => ["name" => "djs-hero", "widths" => [1608]],
        "port-thumb"      => ["name" => "djs-port", "widths" => [250, 350, 700]],
    ];
}

/**
 * Fehlende Fassungen aus djs_extra_image_sizes() fuer ein Bild, das in der Groesse $base ausgegeben
 * wird: [Name => [width, height, crop]]. Uebersprungen wird eine Fassung, die es gibt, die groesser
 * als das Bild waere (WordPress vergroessert nicht, der Zuschnitt haette ein anderes Format) oder
 * neben der schon eine Groesse im selben Format liegt (bis 10 % Abstand, z. B. 733 x 733 bei
 * quadratischen Bildern). Ohne die Groesse $base selbst (Bild zu klein) fehlt nichts.
 */
function djs_missing_image_sizes(int $attachment_id, string $base): array {
    $extra = djs_extra_image_sizes()[$base] ?? null;
    if (!$extra || $attachment_id <= 0) {
        return [];
    }
    $meta = wp_get_attachment_metadata($attachment_id);
    $own  = is_array($meta) ? ($meta["sizes"][$base] ?? null) : null;
    if (!$own || empty($own["width"]) || empty($own["height"]) || empty($meta["width"]) || empty($meta["height"])) {
        return [];
    }

    $wanted = [];
    foreach ($extra["widths"] as $width) {
        $name   = $extra["name"] . "-" . $width;
        $height = (int) round($width * $own["height"] / $own["width"]);
        if (!empty($meta["sizes"][$name]) || $width > (int) $meta["width"] || $height > (int) $meta["height"]) {
            continue;
        }
        foreach ($meta["sizes"] as $size) {
            if (!empty($size["width"]) && !empty($size["height"]) && abs($size["width"] - $width) <= $width / 10
                && wp_image_matches_ratio((int) $size["width"], (int) $size["height"], $width, $height)) {
                continue 2;
            }
        }
        $wanted[$name] = ["width" => $width, "height" => $height, "crop" => true];
    }
    return $wanted;
}

/**
 * Erzeugt die fehlenden Fassungen eines Bildes und traegt sie in seine Metadaten ein. Ein
 * fehlgeschlagener Versuch (Datei fehlt, kein Schreibrecht) wird erst nach einem Tag wiederholt.
 */
function djs_make_image_sizes(int $attachment_id, string $base): void {
    $wanted = djs_missing_image_sizes($attachment_id, $base);
    $lock   = "djs_image_sizes_" . $attachment_id . "_" . $base;
    if (!$wanted || get_transient($lock)) {
        return;
    }
    set_transient($lock, 1, DAY_IN_SECONDS);

    $file = get_attached_file($attachment_id);
    if (!$file || !is_readable($file)) {
        return;
    }
    $editor = wp_get_image_editor($file);
    if (is_wp_error($editor)) {
        return;
    }
    $made = $editor->multi_resize($wanted);
    if (!$made) {
        return;
    }
    $meta          = wp_get_attachment_metadata($attachment_id);
    $meta["sizes"] = array_merge($meta["sizes"] ?? [], $made);
    wp_update_attachment_metadata($attachment_id, $meta);
    // Nur wenn alles entstanden ist - sonst versucht es nicht jeder Aufruf erneut
    if (count($made) === count($wanted)) {
        delete_transient($lock);
    }
}

/**
 * Vor wp_get_attachment_image() aufrufen: Fehlen dem Bild Fassungen, entstehen sie gleich - dann
 * stehen sie schon im srcset. Ein Bild zu verkleinern dauert aber rund eine Sekunde (Original bis
 * 2560 px), und eine Seite zeigt viele: die Projektseite alle Projekte in ihren Reitern. Ein
 * Seitenaufruf verwendet darauf deshalb hoechstens etwa eine Sekunde (Filter
 * djs_image_sizes_budget); was dann noch fehlt, kommt in eine Warteschlange, die WP-Cron im
 * Hintergrund abarbeitet. Bis dahin waehlt der Browser aus den Fassungen, die es gibt.
 */
function djs_ensure_image_sizes(int $attachment_id, string $base): void {
    static $spent = 0.0;
    if (!djs_missing_image_sizes($attachment_id, $base)) {
        return;
    }
    if ($spent < (float) apply_filters("djs_image_sizes_budget", 1.0)) {
        $start = microtime(true);
        djs_make_image_sizes($attachment_id, $base);
        $spent += microtime(true) - $start;
        return;
    }
    djs_queue_image_sizes($attachment_id, $base);
}

/** Merkt ein Bild fuer WP-Cron vor (einmal je Aufruf gespeichert, siehe djs_save_image_sizes_queue). */
function djs_queue_image_sizes(int $attachment_id, string $base): void {
    $GLOBALS["djs_image_sizes_pending"][$attachment_id . "|" . $base] = true;
    if (!has_action("shutdown", "djs_save_image_sizes_queue")) {
        add_action("shutdown", "djs_save_image_sizes_queue");
    }
}

function djs_save_image_sizes_queue(): void {
    $pending = array_keys($GLOBALS["djs_image_sizes_pending"] ?? []);
    $GLOBALS["djs_image_sizes_pending"] = [];
    $queue   = (array) get_option("djs_image_sizes_queue", []);
    $merged  = array_values(array_unique(array_merge($queue, $pending)));
    if ($merged !== $queue) {
        update_option("djs_image_sizes_queue", $merged, false);
    }
    if ($merged && !wp_next_scheduled("djs_image_sizes_queue")) {
        wp_schedule_single_event(time() + 10, "djs_image_sizes_queue");
    }
}

/** WP-Cron: arbeitet die Warteschlange bis zu 20 Sekunden lang ab, den Rest im naechsten Lauf. */
function djs_process_image_sizes_queue(): void {
    $start = microtime(true);
    $queue = (array) get_option("djs_image_sizes_queue", []);
    while ($queue && microtime(true) - $start < 20) {
        [$id, $base] = array_pad(explode("|", (string) array_shift($queue), 2), 2, "");
        djs_make_image_sizes((int) $id, $base);
    }
    update_option("djs_image_sizes_queue", $queue, false);
    if ($queue && !wp_next_scheduled("djs_image_sizes_queue")) {
        wp_schedule_single_event(time() + 10, "djs_image_sizes_queue");
    }
}
add_action("djs_image_sizes_queue", "djs_process_image_sizes_queue");
