<?php
/*
 * Created on   : Thu Dec 24 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : reading.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Leseansicht (Stil-Einstellung "Leseansicht", reading_view = contents): In Beitraegen beginnt die
 * Seitenspalte mit einem Inhaltsverzeichnis aus den Zwischenueberschriften (h2), Lesezeit und Woerter
 * stehen unter dem Titel, und assets/js/reading.js zeigt beim Lesen, wo man steht - erledigte Abschnitte
 * mit Haken, der aktuelle hervorgehoben, die Linie der festen Kopfleiste fuellt sich. Die Widgets folgen
 * am Ende der Spalte. Vorgabe "Widgets" ist der bisherige Beitrag.
 *
 * Die Sprungmarken setzt ein Filter an the_content, nur am Beitrag der Seite: Er merkt sich dabei die
 * Ueberschriften fuer die Seitenspalte, die danach ausgegeben wird (sidebar.php). Vorhandene ids bleiben,
 * die Verweise funktionieren auch ohne Skript.
 */
defined("ABSPATH") || exit;

/** Woerter pro Minute fuer die Lesezeit (Sachtext am Bildschirm). */
const DJS_READING_WPM = 200;

/** Ab so vielen Zwischenueberschriften gibt es ein Inhaltsverzeichnis. */
const DJS_READING_MIN_HEADINGS = 2;

/** Leseansicht auf dieser Seite? Ein Beitrag, frei lesbar und mit Text (nicht das Format "Status"). */
function djs_reading_active(): bool {
    if (djs_style_option("reading_view") !== "contents" || !is_singular("post")) {
        return false;
    }
    $post = get_queried_object();

    return $post instanceof WP_Post && !post_password_required($post) && !has_post_format("status", $post);
}

/** Woerter eines Textes (HTML erlaubt): Folgen von Buchstaben und Ziffern, auch mit Apostroph oder Bindestrich verbunden. */
function djs_reading_words(string $html): int {
    $text = html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, "UTF-8");

    return (int) preg_match_all("/[\\p{L}\\p{N}]+(?:['\u{2019}\\-][\\p{L}\\p{N}]+)*/u", $text);
}

/** Lesezeit in ganzen Minuten, mindestens eine. */
function djs_reading_minutes(int $words): int {
    return max(1, (int) round($words / DJS_READING_WPM));
}

/** Lesezeit und Woerter eines Beitrags, aus dem gespeicherten Text ohne Shortcodes: ['words' => int, 'minutes' => int]. */
function djs_reading_info(WP_Post $post): array {
    $words = djs_reading_words(strip_shortcodes((string) $post->post_content));

    return ["words" => $words, "minutes" => djs_reading_minutes($words)];
}

/** Sprungmarke aus dem Text einer Ueberschrift: klein, ohne Akzente, Woerter mit Bindestrich verbunden. */
function djs_reading_slug(string $text): string {
    $slug = preg_replace("/[^\\p{L}\\p{N}]+/u", "-", mb_strtolower(remove_accents($text), "UTF-8")) ?? "";

    return trim($slug, "-");
}

/**
 * Setzt an jede h2 ohne id eine Sprungmarke aus ihrem Text, eindeutig im ganzen Dokument, und liefert die
 * Ueberschriften: [html, [['id' => ..., 'text' => ...], ...]]. Der Text kommt ohne Tags und mit einfachen
 * Leerzeichen; eine Ueberschrift ohne Text zaehlt nicht. Eine vorhandene id bleibt und wird genommen.
 */
function djs_reading_anchors(string $html): array {
    $id_pattern = '/\sid\s*=\s*(["\'])(.*?)\1/is';
    preg_match_all($id_pattern, $html, $ids);
    $taken = array_fill_keys($ids[2], true);
    $toc   = [];

    $html = preg_replace_callback("/<h2\\b([^>]*)>(.*?)<\\/h2>/is", static function (array $h) use ($id_pattern, &$taken, &$toc): string {
        $text = html_entity_decode(wp_strip_all_tags($h[2]), ENT_QUOTES | ENT_HTML5, "UTF-8");
        $text = trim(preg_replace("/\\s+/u", " ", $text) ?? "");
        if ($text === "") {
            return $h[0];
        }
        if (preg_match($id_pattern, $h[1], $id) && trim($id[2]) !== "") {
            $toc[] = ["id" => html_entity_decode($id[2], ENT_QUOTES | ENT_HTML5, "UTF-8"), "text" => $text];

            return $h[0];
        }
        $base = djs_reading_slug($text);
        $base = $base !== "" ? $base : "section";
        $slug = $base;
        for ($n = 2; isset($taken[$slug]); $n++) {
            $slug = $base . "-" . $n;
        }
        $taken[$slug] = true;
        $toc[]        = ["id" => $slug, "text" => $text];

        return '<h2 id="' . esc_attr($slug) . '"' . $h[1] . ">" . $h[2] . "</h2>";
    }, $html);

    return [$html ?? "", $toc];
}

/** Ueberschriften des Beitrags fuer die Seitenspalte; gesetzt vom Filter an the_content. */
function djs_reading_toc(?array $set = null): array {
    static $toc = [];
    if ($set !== null) {
        $toc = $set;
    }

    return $toc;
}

/** Das Inhaltsverzeichnis, wenn es eines gibt (Leseansicht und genug Zwischenueberschriften), sonst []. */
function djs_reading_toc_shown(): array {
    $toc = djs_reading_active() ? djs_reading_toc() : [];

    return count($toc) >= DJS_READING_MIN_HEADINGS ? $toc : [];
}

/**
 * Braucht der Beitrag die Seitenspalte fuer sein Inhaltsverzeichnis, auch ohne Widgets? djs_layout_start()
 * fragt vor dem Inhalt - geschaetzt aus dem gespeicherten Text.
 */
function djs_reading_side(string $area): bool {
    if ($area !== "sidebar_primary" || !djs_reading_active()) {
        return false;
    }
    $post = get_queried_object();

    return $post instanceof WP_Post && preg_match_all("/<h2\\b/i", (string) $post->post_content) >= DJS_READING_MIN_HEADINGS;
}

/**
 * Filter an the_content: Sprungmarken am Beitrag der Seite, die Ueberschriften fuer die Seitenspalte merken.
 * Prioritaet 20: nach Bloecken, Absaetzen und Shortcodes, vor dem, was Plugins unter den Text haengen
 * (Jetpack "Aehnliche Beitraege" mit eigener h2 bei 40) - das gehoert nicht ins Verzeichnis.
 */
function djs_reading_content($content) {
    if (!is_string($content) || !djs_reading_active() || !in_the_loop() || !is_main_query() || get_the_ID() !== get_queried_object_id()) {
        return $content;
    }
    [$content, $toc] = djs_reading_anchors($content);
    djs_reading_toc($toc);

    return $content;
}
add_filter("the_content", "djs_reading_content", 20);

add_action("wp_enqueue_scripts", static function (): void {
    if (djs_reading_active()) {
        djs_use_script("reading");
    }
});
