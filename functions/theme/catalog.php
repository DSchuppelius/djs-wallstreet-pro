<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : catalog.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Bausteine fuer die Inhaltstypen mit eigenem Verzeichnis ("Fehler und Loesungen" in solutions.php, "Ratgeber"
 * in guides.php, "Mediathek" in media.php): Stand und Dauer eines Eintrags, Befehle mit Knopf "Kopieren", Daten fuer Skripte, Stylesheet.
 * Uebersicht, Bereiche und Adressen: DJS_Catalog_Pages. Markup: template-parts/catalog/.
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-catalog-pages.php";

/**
 * Die Inhaltstypen mit eigenem Verzeichnis, die es auf dieser Website gibt. Suche, Menue, Vorschaubild,
 * Beschreibung und llms.txt gehen diese Liste durch, statt jeden beim Namen zu nennen.
 *
 * @return array<string, DJS_Catalog_Pages>
 */
function djs_catalogs(): array {
    return array_filter(
        ["solutions" => djs_solution_pages(), "guides" => djs_guide_pages(), "media" => djs_media_pages()],
        static fn(DJS_Catalog_Pages $pages): bool => $pages->available()
    );
}

/** Der Inhaltstyp mit Verzeichnis, dessen Uebersicht bzw. Einzelseite gerade aufgerufen ist; sonst null. */
function djs_catalog_overview(): ?DJS_Catalog_Pages {
    foreach (djs_catalogs() as $pages) {
        if ($pages->is_overview()) {
            return $pages;
        }
    }
    return null;
}

function djs_catalog_single(): ?DJS_Catalog_Pages {
    foreach (djs_catalogs() as $pages) {
        if ($pages->is_single()) {
            return $pages;
        }
    }
    return null;
}

/** Der Inhaltstyp mit Verzeichnis, zu dem ein Beitragstyp gehoert; sonst null. */
function djs_catalog_of(string $post_type): ?DJS_Catalog_Pages {
    foreach (djs_catalogs() as $pages) {
        if ($pages->owns($post_type)) {
            return $pages;
        }
    }
    return null;
}

/** "Stand Mai 2024" - in Listen genuegt der Monat; mit $full der ganze Tag ohne das Wort. */
function djs_catalog_date(string $checked, bool $full = false): string {
    if ($checked === "") {
        return "";
    }
    if ($full) {
        return (string) mysql2date((string) get_option("date_format"), $checked . " 00:00:00");
    }
    /* translators: %s: month and year, e.g. "May 2024" - when the solution was last checked */
    return sprintf(__("As of %s", "djs-wallstreet-pro"), mysql2date("F Y", $checked . " 00:00:00"));
}

/** "45 min", "2 h", "1 h 30 min" - Einheiten, die in jeder Sprache gelten. Leer ohne Angabe. */
function djs_catalog_duration(int $minutes): string {
    if ($minutes < 1) {
        return "";
    }
    $hours = intdiv($minutes, 60);
    $rest  = $minutes % 60;
    return implode(" ", array_filter([$hours ? number_format_i18n($hours) . " h" : "", $rest ? $rest . " min" : ""]));
}

/** Daten fuer ein Skript als <script type="application/json"> - kein ausfuehrbares Skript. */
function djs_catalog_json(array $data, string $attribute): string {
    return '<script type="application/json" ' . esc_attr($attribute) . ">"
        . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>";
}

/**
 * Setzt um jeden Befehlsblock (<pre>) einen Rahmen mit Knopf "Kopieren" (assets/js/copy-code.js). Zu sehen ist
 * nur sein Symbol, der Name steht fuer Vorleseprogramme darin und als Hinweis am Zeiger. Der Knopf
 * steht schon im HTML, damit nichts nachrueckt; ohne Skript ist er weg (data-script-only). Ein <pre>
 * mit eigenem Knopf oder Link bleibt, wie es ist.
 */
function djs_catalog_code_blocks(string $html): string {
    if (stripos($html, "<pre") === false) {
        return $html;
    }
    $button = '<button type="button" class="btn btn-primary btn-sm catalog-code__copy" data-action="copy" data-copy-code data-script-only'
        . ' title="' . esc_attr__("Copy", "djs-wallstreet-pro") . '" data-done="' . esc_attr__("Copied", "djs-wallstreet-pro") . '">'
        . '<span class="screen-reader-text" data-label>' . esc_html__("Copy", "djs-wallstreet-pro") . "</span></button>";
    $count  = 0;
    $result = preg_replace_callback('~<pre\b[^>]*>(?:(?!</pre>).)*</pre>~is', static function (array $m) use ($button, &$count): string {
        if (preg_match('~<(?:button|a)\b~i', $m[0])) {
            return $m[0];
        }
        $count++;
        return '<div class="catalog-code">' . $button . $m[0] . "</div>";
    }, $html);
    if ($count > 0) {
        djs_use_script("copy-code");
    }
    return (string) $result ?: $html;
}

/**
 * Eigenes Stylesheet eines Inhaltstyps (assets/dist/<name>.css, npm run build:<name>): Uebersicht und Eintrag
 * laden es im <head>. In der Suche weiss erst die Liste, ob ein Eintrag darunter ist - dort steht der
 * <link> vor der ersten Karte (wie djs_tile_stylesheet).
 *
 * Ob der Kopf schon ausgegeben ist, sagt die Aktion wp_print_styles. wp_head laeuft bereits, wenn WordPress die
 * Dateien anmeldet: Danach gefragt, stand das Stylesheet des Themes mit diesem hier vor denen der Plugins, und
 * deren Regeln galten (der Cookie-Knopf war auf Telefonen so hoch wie das Fenster).
 */
function djs_catalog_stylesheet(string $name): void {
    $file   = "dist/" . $name . ".css";
    $handle = "djs-wallstreet-pro-" . $name;
    wp_register_style($handle, djs_asset_uri($file), ["djs-wallstreet-pro"], djs_asset_version($file));
    if (did_action("wp_print_styles")) {
        wp_print_styles($handle);
    } else {
        wp_enqueue_style($handle);
    }
}
