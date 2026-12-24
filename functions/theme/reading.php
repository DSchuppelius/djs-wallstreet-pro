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
 * Seitenspalte mit einem Inhaltsverzeichnis aus den Zwischenueberschriften (h2, darunter eingerueckt h3 bis
 * h6), Lesezeit und Woerter stehen unter dem Titel, und assets/js/reading.js zeigt beim Lesen, wo man
 * steht - erledigte Abschnitte mit Haken, der aktuelle hervorgehoben, die Linie der festen Kopfleiste
 * fuellt sich. Die Widgets folgen darunter. Vorgabe "Widgets" ist der bisherige Beitrag.
 *
 * Die Sprungmarken setzt ein Filter an the_content, nur am Beitrag der Seite: Er merkt sich dabei die
 * Ueberschriften fuer die Seitenspalte, die danach ausgegeben wird (sidebar.php). Vorhandene ids bleiben,
 * die Verweise funktionieren auch ohne Skript.
 */
defined("ABSPATH") || exit;

/** Woerter pro Minute fuer die Lesezeit (Sachtext am Bildschirm). */
const DJS_READING_WPM = 200;

/** Ab so vielen Ueberschriften (alle Ebenen) gibt es ein Inhaltsverzeichnis. */
const DJS_READING_MIN_HEADINGS = 2;

/**
 * So tief rueckt das Verzeichnis hoechstens ein (0 = oberste Ebene des Beitrags). Tiefere Ueberschriften
 * stehen auf dieser Stufe - die Seitenspalte ist schmal.
 */
const DJS_READING_DEEPEST = 3;

/** Prioritaet des Filters an the_content (siehe djs_reading_content): vor Jetpacks Teilen-Leiste bei 19. */
const DJS_READING_PRIORITY = 18;

/**
 * Ueberschriften in diesen Elementen gehoeren nicht zur Gliederung des Beitrags - die Wurzeln eigener
 * Gliederungen nach HTML (Zitat, aufklappbarer Bereich, Dialog, Formulargruppe, Abbildung, Tabellenzelle).
 */
const DJS_READING_OUTSIDE_ELEMENTS = ["blockquote", "details", "dialog", "fieldset", "figure", "td", "th"];

/**
 * ... und nicht in Bausteinen, die Plugins in den Text setzen (Klasse am Element oder einem darueber):
 * Platzhalter vor der Einwilligung fuer eingebettete Inhalte und Skripte ("Externer Inhalt", Plugin
 * djs-wallstreet-pro-extensions, Prioritaet 15/16), Jetpacks Teilen-Leiste und "Aehnliche Beitraege".
 */
const DJS_READING_OUTSIDE_CLASSES = ["cookies", "sharedaddy", "jp-relatedposts"];

/** Elemente ohne schliessendes Tag (fuer den Stapel offener Elemente in djs_reading_anchors). */
const DJS_READING_VOID = ["area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "param", "source", "track", "wbr"];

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

/**
 * Lesezeit und Woerter fuer die Zeile unter dem Titel - ohne Text keine: Ein Beitrag nur aus Bild, Galerie
 * oder Video hat nichts zu lesen, dort stuende "1 Min. Lesezeit, 0 Woerter".
 */
function djs_reading_meta(WP_Post $post): ?array {
    $info = djs_reading_info($post);

    return $info["words"] > 0 ? $info : null;
}

/** Sprungmarke aus dem Text einer Ueberschrift: klein, ohne Akzente, Woerter mit Bindestrich verbunden. */
function djs_reading_slug(string $text): string {
    $slug = preg_replace("/[^\\p{L}\\p{N}]+/u", "-", mb_strtolower(remove_accents($text), "UTF-8")) ?? "";

    return trim($slug, "-");
}

/**
 * Setzt an jede Ueberschrift h2 bis h6 ohne id eine Sprungmarke aus ihrem Text, eindeutig im ganzen
 * Dokument, und liefert die Ueberschriften: [html, [['id' => ..., 'text' => ..., 'level' => 2..6], ...]].
 * Der Text kommt ohne Tags und mit einfachen Leerzeichen; eine Ueberschrift ohne Text zaehlt nicht. Eine
 * vorhandene id bleibt und wird genommen. Ueberschriften ausserhalb der Gliederung (in einem Element aus
 * DJS_READING_OUTSIDE_ELEMENTS oder mit einer Klasse aus DJS_READING_OUTSIDE_CLASSES) bleiben, wie sie sind:
 * Dafuer laeuft ein Stapel der offenen Elemente mit, Kommentare und Skripte werden uebersprungen.
 */
function djs_reading_anchors(string $html): array {
    $id_pattern = '/\sid\s*=\s*(["\'])(.*?)\1/is';
    preg_match_all($id_pattern, $html, $ids);
    $taken = array_fill_keys($ids[2], true);
    $toc   = [];
    $open  = [];
    $token = '/<!--.*?-->|<(script|style|textarea|template)\b[^>]*>.*?<\/\1\s*>'
        . '|<h([2-6])\b([^>]*)>(.*?)<\/h\2\s*>'
        . '|<(\/?)([a-z][a-z0-9-]*)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/is';

    $html = preg_replace_callback($token, static function (array $m) use ($id_pattern, &$taken, &$toc, &$open): string {
        if (($m[2] ?? "") === "") {
            // Ein anderes Tag (Kommentar und Skript lassen den Stapel, wie er ist)
            $name = strtolower($m[6] ?? "");
            if ($name === "") {
                return $m[0];
            }
            if ($m[5] === "/") {
                // Schliesst das zuletzt geoeffnete Element dieses Namens, nicht geschlossene darin (p, li) gehen
                // mit; ein schliessendes Tag ohne offenes Element aendert nichts
                for ($i = count($open) - 1; $i >= 0 && $open[$i]["name"] !== $name; $i--) {
                    // suchen
                }
                if ($i >= 0) {
                    array_splice($open, $i);
                }
            } elseif (!in_array($name, DJS_READING_VOID, true) && !str_ends_with(rtrim($m[7]), "/")) {
                $open[] = ["name" => $name, "class" => preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/is', $m[7], $c) ? " " . strtolower($c[2]) . " " : ""];
            }

            return $m[0];
        }
        $tag   = $m[0];
        $level = $m[2];
        $attrs = $m[3];
        $inner = $m[4];
        foreach ($open as $element) {
            if (in_array($element["name"], DJS_READING_OUTSIDE_ELEMENTS, true)) {
                return $tag;
            }
            foreach (DJS_READING_OUTSIDE_CLASSES as $class) {
                if (preg_match("/\\s" . preg_quote($class, "/") . "\\s/", $element["class"])) {
                    return $tag;
                }
            }
        }
        $text = html_entity_decode(wp_strip_all_tags($inner), ENT_QUOTES | ENT_HTML5, "UTF-8");
        $text = trim(preg_replace("/\\s+/u", " ", $text) ?? "");
        if ($text === "") {
            return $tag;
        }
        if (preg_match($id_pattern, $attrs, $id) && trim($id[2]) !== "") {
            $toc[] = ["id" => html_entity_decode($id[2], ENT_QUOTES | ENT_HTML5, "UTF-8"), "text" => $text, "level" => (int) $level];

            return $tag;
        }
        $base = djs_reading_slug($text);
        $base = $base !== "" ? $base : "section";
        $slug = $base;
        for ($n = 2; isset($taken[$slug]); $n++) {
            $slug = $base . "-" . $n;
        }
        $taken[$slug] = true;
        $toc[]        = ["id" => $slug, "text" => $text, "level" => (int) $level];

        return "<h" . $level . ' id="' . esc_attr($slug) . '"' . $attrs . ">" . $inner . "</h" . $level . ">";
    }, $html);

    return [$html ?? "", $toc];
}

/**
 * Einruecktiefe je Eintrag des Verzeichnisses (0 = oberste Ebene), aus der Verschachtelung statt aus der
 * Zahl: Folgt auf eine h2 gleich eine h4, steht sie eine Stufe tiefer, nicht zwei; beginnt der Beitrag mit
 * h3, ist h3 die oberste Ebene. Jede Stufe ist hoechstens eine tiefer als die davor, keine tiefer als
 * DJS_READING_DEEPEST.
 */
function djs_reading_depths(array $toc): array {
    $open   = [];
    $depths = [];
    foreach ($toc as $entry) {
        $level = (int) ($entry["level"] ?? 2);
        while ($open && end($open) >= $level) {
            array_pop($open);
        }
        $depths[] = min(count($open), DJS_READING_DEEPEST);
        $open[]   = $level;
    }

    return $depths;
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

    return $post instanceof WP_Post && preg_match_all("/<h[2-6]\\b/i", (string) $post->post_content) >= DJS_READING_MIN_HEADINGS;
}

/**
 * Filter an the_content: Sprungmarken am Beitrag der Seite, die Ueberschriften fuer die Seitenspalte merken.
 * Prioritaet DJS_READING_PRIORITY: nach Bloecken (9), Absaetzen (10), Shortcodes (11) und den eigenen
 * Bausteinen der Plugins (bis 16), vor dem, was Plugins unter den Text haengen - das gehoert nicht ins
 * Verzeichnis: Jetpack "Teilen mit:" (h3, 19), "Gefaellt mir:" (h3, 30), "Aehnliche Beitraege" (h2, 40).
 */
function djs_reading_content($content) {
    if (!is_string($content) || !djs_reading_active() || !in_the_loop() || !is_main_query() || get_the_ID() !== get_queried_object_id()) {
        return $content;
    }
    [$content, $toc] = djs_reading_anchors($content);
    djs_reading_toc($toc);

    return $content;
}
add_filter("the_content", "djs_reading_content", DJS_READING_PRIORITY);

add_action("wp_enqueue_scripts", static function (): void {
    if (djs_reading_active()) {
        djs_use_script("reading");
    }
});
