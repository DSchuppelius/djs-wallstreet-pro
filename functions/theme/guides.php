<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : guides.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ratgeber: Helfer fuer den Inhaltstyp "Ratgeber" des Post-Types-Plugins (ab 1.29.0) - Anleitungen in
 * Schritten zum Abhaken. Das Plugin liest die Schritte aus dem Text des Beitrags (djs_guide_read), das Theme
 * gestaltet sie:
 *   route  Strecke: alle Schritte untereinander an einer Linie
 *   bench  Werkbank: immer ein Schritt, gross, fuer das Telefon neben der Arbeit
 *   sheet  Laufzettel: alles auf einem Blatt zum Ausdrucken
 * Strecke und Werkbank sind dasselbe Markup; guides.js wechselt zwischen ihnen, ohne neu zu laden. Haken und
 * eingetragene Werte bleiben im Browser des Besuchers (localStorage).
 * Ohne Plugin oder mit einer aelteren Version bleibt hier alles still.
 */
defined("ABSPATH") || exit;

/** Ansichten eines Ratgebers. Die ersten beiden kann die Einstellung vorgeben, die erste gilt ohne sie. */
const DJS_GUIDE_VIEWS = ["route", "bench", "sheet"];
/** Parameter fuer Ansicht und Bereich in der Adresse. */
const DJS_GUIDE_VIEW_VAR = "view";
const DJS_GUIDE_AREA_VAR = "area";

/** Uebersicht, Bereiche, Titel und Adressen (DJS_Catalog_Pages). */
function djs_guide_pages(): DJS_Catalog_Pages {
    static $pages = null;
    return $pages ??= new DJS_Catalog_Pages([
        "feature"      => "djs-guides",
        "type"         => "GUIDE_POST_TYPE",
        "taxonomy"     => "GUIDE_TAXONOMY",
        "none"         => "DJS_GUIDES_NO_AREA",
        "catalog"      => "djs_guides_catalog",
        "groups"       => "djs_guides_by_area",
        "hub"          => "djs_guides_hub",
        "scope"        => "djs_guides_scope",
        "archive"      => "djs_guide_archive_url",
        "default_icon" => "djs_guide_default_icon",
        "param"        => DJS_GUIDE_AREA_VAR,
        "settings"     => "guide",
        "title"        => static fn(): string => __("Guides", "djs-wallstreet-pro"),
        "route"        => "guides",
        "scope_filter" => "djs_guide_suggest_scope",
        "suggest"      => "djs_guide_suggestion",
        "part"         => "guide",
        "area_name"    => "djs_guides_area_name",
        "similar"      => static fn(): string => __("Similar guides", "djs-wallstreet-pro"),
        "badge"        => static fn(array $entry): string => "",
        "keywords"     => "djs_guide_keywords",
        "about"        => "Step-by-step guides with checklists and matching tools, all areas",
    ]);
}
djs_guide_pages()->hooks();

/* -------------------------------------------------------------------------
 *  Ansicht
 * ---------------------------------------------------------------------- */

/** Die Ansicht des Ratgebers: ?view= des Besuchers, sonst die Vorgabe aus den Einstellungen. */
function djs_guide_view(): string {
    $view = sanitize_key(djs_request_text(DJS_GUIDE_VIEW_VAR));
    return in_array($view, DJS_GUIDE_VIEWS, true) ? $view : djs_guide_default_view();
}

function djs_guide_default_view(): string {
    $view = (string) apply_filters("djs_guide_default_view", (string) djs_pt()?->get("guide_view"));
    // Den Laufzettel ruft man auf, um ihn zu drucken; als erste Ansicht taugt er nicht
    return in_array($view, array_slice(DJS_GUIDE_VIEWS, 0, 2), true) ? $view : DJS_GUIDE_VIEWS[0];
}

/** Adresse eines Ratgebers in einer Ansicht; die Vorgabe steht nicht in der Adresse. */
function djs_guide_view_url(int $post_id, string $view): string {
    $url = (string) get_permalink($post_id);
    return $view === djs_guide_default_view() ? $url : add_query_arg(DJS_GUIDE_VIEW_VAR, $view, $url);
}

/* -------------------------------------------------------------------------
 *  Angaben in Listen
 * ---------------------------------------------------------------------- */

/** "45 min", "2 h", "1 h 30 min" - Einheiten, die in jeder Sprache gelten. Leer ohne Angabe. */
function djs_guide_duration(int $minutes): string {
    if ($minutes < 1) {
        return "";
    }
    $hours = intdiv($minutes, 60);
    $rest  = $minutes % 60;
    return implode(" ", array_filter([$hours ? number_format_i18n($hours) . " h" : "", $rest ? $rest . " min" : ""]));
}

/** "5 Schritte, 3 Tools" */
function djs_guide_counts(int $steps, int $tools): string {
    $parts = [];
    if ($steps > 0) {
        /* translators: %s: number of steps of a guide */
        $parts[] = sprintf(_n("%s step", "%s steps", $steps, "djs-wallstreet-pro"), number_format_i18n($steps));
    }
    if ($tools > 0) {
        /* translators: %s: number of tools used in a guide */
        $parts[] = sprintf(_n("%s tool", "%s tools", $tools, "djs-wallstreet-pro"), number_format_i18n($tools));
    }
    return implode(", ", $parts);
}

/** Zeile unter einem Ratgeber in Listen: Umfang, Dauer, Stand und - auf einer anderen Seite - deren Adresse. */
function djs_guide_meta_line(array $entry): string {
    return implode(" · ", array_filter([
        djs_guide_counts((int) $entry["steps"], (int) $entry["tools"]),
        djs_guide_duration((int) $entry["duration"]),
        djs_catalog_date((string) $entry["checked"]),
        djs_tool_link_host((string) $entry["url"]),
    ]));
}

/** Schluessel eines Ratgebers fuer die Haken im Browser; in allen Sprachen derselbe. */
function djs_guide_key(int $blog_id, int $post_id): string {
    return $blog_id . ":" . $post_id;
}

/** Die Strecke im Kleinen: ein Punkt je Schritt. guides.js fuellt die erledigten. Nur Bild, die Zahl steht daneben. */
function djs_guide_dots(int $steps): string {
    return $steps < 1 ? "" : '<span class="guide-dots" aria-hidden="true">' . str_repeat("<i></i>", min($steps, 40)) . "</span>";
}

/**
 * Ratgeber dieser Website fuer "Weitermachen" (guides.js): k Schluessel, t Titel, u Adresse, n Schritte. Was jemand
 * auf einer anderen Domain angefangen hat, kann der Browser hier nicht lesen - diese bleiben weg.
 *
 * @return array<int, array<string, mixed>>
 */
function djs_guide_continue_items(): array {
    $items = [];
    foreach (djs_guides_catalog() as $entry) {
        if ((int) $entry["steps"] > 0 && djs_tool_link_host((string) $entry["url"]) === "") {
            $items[] = [
                "k" => djs_guide_key((int) $entry["blog_id"], (int) $entry["id"]),
                "t" => djs_tool_plain((string) $entry["title"]),
                "u" => (string) $entry["url"],
                "n" => (int) $entry["steps"],
            ];
        }
    }
    return $items;
}

/** Schlagwoerter eines Ratgebers fuer <meta name="keywords">: Bereich, Suchbegriffe. */
function djs_guide_keywords(array $entry): array {
    return array_merge([djs_guides_area_name($entry)], array_map("trim", explode(",", djs_guide_get((int) $entry["id"], "keywords"))));
}

/** Ein Vorschlag der Suche im Header (djs/v1/guides), Aufbau: DJS_Catalog_Pages. */
function djs_guide_suggestion(array $entry): array {
    return [
        "t" => djs_tool_plain((string) $entry["title"]),
        "d" => (string) $entry["text"],
        "u" => (string) $entry["url"],
        "a" => djs_guide_counts((int) $entry["steps"], 0),
        "s" => djs_guides_area_name($entry),
        "h" => djs_tool_link_host((string) $entry["url"]),
        "i" => djs_guide_pages()->icon($entry),
        "w" => (string) $entry["keywords"],
    ];
}

/* -------------------------------------------------------------------------
 *  Schritte
 * ---------------------------------------------------------------------- */

/**
 * Der Inhalt eines Ratgebers als Strecke bzw. Werkbank, dazu seine Teile fuer die Spalte daneben.
 * Die Schritte entstehen in the_content, nach den Filtern fuer Absaetze, Bloecke und Bilder (9 bis 12)
 * und vor denen, die am Ende etwas anhaengen (Teilen, aehnliche Beitraege).
 *
 * @return array{html: string, guide: array} guide: wie djs_guide_read(), leer hinter einem Passwort
 */
function djs_guide_render(WP_Post $post): array {
    $guide   = [];
    $compose = static function ($content) use ($post, &$guide): string {
        if (get_the_ID() !== $post->ID || post_password_required($post)) {
            return (string) $content;
        }
        $guide = djs_guide_read($post, (string) $content);
        return $guide["steps"] ? djs_guide_compose($guide) : djs_catalog_code_blocks((string) $content);
    };
    add_filter("the_content", $compose, 14);
    ob_start();
    the_content();
    $html = (string) ob_get_clean();
    remove_filter("the_content", $compose, 14);
    return ["html" => $html, "guide" => $guide];
}

/**
 * Ueberschriften um $by Ebenen verschieben: Die Schritte sind Abschnitte der Seite (Ebene 2, unter der
 * Ueberschrift eines Teils Ebene 3), gleich welche Ebene im Beitrag steht. Was darunter liegt, wandert mit.
 */
function djs_guide_shift_headings(string $html, int $by): string {
    if ($by === 0) {
        return $html;
    }
    return (string) preg_replace_callback('~(</?h)([1-6])(?=[\s>])~i', static fn(array $m): string => $m[1] . max(2, min(6, (int) $m[2] + $by)), $html);
}

/** Das Markup der Schritte, von Einleitung bis Schluss. $guide: Ergebnis von djs_guide_read(). */
function djs_guide_compose(array $guide): string {
    $steps = $guide["steps"];
    $total = count($steps);
    $parts = array_filter(array_column($steps, "part")) !== [];
    $level = $parts ? 3 : 2;
    $shift = $level - (int) $guide["level"];
    $fit   = static fn(string $html): string => djs_catalog_code_blocks(djs_guide_shift_headings($html, $shift));

    $before = trim($guide["intro"]) !== "" ? '<div class="guide-intro guide-flow">' . $fit($guide["intro"]) . "</div>" : "";
    if ($guide["needs"]) {
        $before .= '<section class="guide-needs guide-flow" aria-labelledby="guide-needs-title"><h2 class="guide-needs__title" id="guide-needs-title">'
            . $guide["needs"]["title"] . "</h2>" . $fit($guide["needs"]["html"]) . "</section>";
    }
    $html = $before === "" ? "" : '<details class="guide-before" data-guide-before open><summary>' . esc_html__("Introduction and what you need", "djs-wallstreet-pro") . "</summary>" . $before . "</details>";

    $html .= '<div class="guide-bench"><nav class="guide-segments" aria-label="' . esc_attr__("Steps", "djs-wallstreet-pro") . '"><ol>';
    foreach ($steps as $n => $step) {
        $html .= '<li><a href="#' . esc_attr(djs_guide_step_id($n)) . '" data-guide-go="' . $n . '"><span class="screen-reader-text">' . esc_html(djs_guide_step_label($n, $step["name"])) . "</span></a></li>";
    }
    $html .= '</ol></nav><ol class="guide-steps">';
    foreach ($steps as $n => $step) {
        $html .= djs_guide_step_html($step, $n, $total, $level, $fit);
    }
    $html .= '</ol><div class="guide-nav" data-script-only>'
        . '<button type="button" class="guide-nav__back" data-guide-back>' . esc_html__("Back", "djs-wallstreet-pro") . "</button>"
        . '<button type="button" class="guide-nav__next" data-guide-next'
        . ' data-skip="' . esc_attr__("Next step", "djs-wallstreet-pro") . '"'
        . ' data-last="' . esc_attr__("Done, finished", "djs-wallstreet-pro") . '"'
        . ' data-all="' . esc_attr__("Everything done", "djs-wallstreet-pro") . '">' . esc_html__("Done, next step", "djs-wallstreet-pro") . "</button>"
        . "</div></div>";

    return $html . (trim($guide["outro"]) !== "" ? '<div class="guide-outro guide-flow">' . $fit($guide["outro"]) . "</div>" : "");
}

/** "Schritt 3: Messung wiederholen"; $n zaehlt ab 0. */
function djs_guide_step_label(int $n, string $name): string {
    /* translators: 1: number of the step, 2: its title */
    return sprintf(__('Step %1$s: %2$s', "djs-wallstreet-pro"), number_format_i18n($n + 1), $name);
}

function djs_guide_step_html(array $step, int $n, int $total, int $level, callable $fit): string {
    [$text, $image] = DJS_Guide_Text::image($step["html"]);
    $id    = djs_guide_step_id($n);
    $tag   = "h" . $level;
    $text  = trim($text) !== "" || $step["values"] ? '<div class="guide-step__text guide-flow">' . $fit($text) . djs_guide_values_html($step["values"], $id) . "</div>" : "";
    $tools = "";
    foreach ($step["tools"] as $i => $tool) {
        $tools .= djs_guide_tool_html($tool, $id . "-tool-" . $i);
    }
    $part  = $step["part"] !== "" || $step["lead"] !== ""
        ? '<div class="guide-step__part guide-flow">' . ($step["part"] !== "" ? "<h2>" . $step["part"] . "</h2>" : "") . $fit($step["lead"]) . "</div>" : "";

    return '<li class="guide-step" id="' . esc_attr($id) . '" data-guide-step="' . esc_attr($step["key"]) . '" data-name="' . esc_attr($step["name"]) . '">' . $part
        . '<button type="button" class="guide-step__knot" data-guide-tick aria-pressed="false" aria-label="'
        /* translators: %s: number of the step - label of a button that ticks the step off */
        . esc_attr(sprintf(__("Step %s done", "djs-wallstreet-pro"), number_format_i18n($n + 1))) . '">'
        . "<span>" . esc_html(number_format_i18n($n + 1)) . '</span><span class="material-icons" aria-hidden="true">check</span></button>'
        . '<div class="guide-step__body' . ($image !== "" ? " has-image" : "") . '">'
        . '<p class="guide-step__count">' . esc_html(sprintf(
            /* translators: 1: number of the step, 2: number of all steps */
            __('Step %1$s of %2$s', "djs-wallstreet-pro"),
            number_format_i18n($n + 1),
            number_format_i18n($total)
        )) . "</p>"
        . "<$tag class=\"guide-step__title\" tabindex=\"-1\">" . $step["title"] . "</$tag>"
        . ($image !== "" ? '<div class="guide-step__image">' . $image . "</div>" : "")
        . $text
        . ($tools !== "" ? '<div class="guide-step__tools">' . $tools . "</div>" : "")
        . "</div></li>";
}

/** Felder fuer die Werte, die man sich notiert ("Notieren: ..." im Text des Schritts). */
function djs_guide_values_html(array $values, string $id): string {
    $html = "";
    foreach ($values as $value) {
        $name  = $id . "-value-" . $value["key"];
        $attrs = ' id="' . esc_attr($name) . '" data-guide-value="' . esc_attr($value["key"]) . '"';
        if ($value["type"] === "choice") {
            $field = "<select" . $attrs . '><option value="">' . esc_html__("Please choose", "djs-wallstreet-pro") . "</option>";
            foreach ($value["choices"] as $choice) {
                $field .= "<option>" . esc_html($choice) . "</option>";
            }
            $field .= "</select>";
        } else {
            $field = "<input" . $attrs . ' type="' . esc_attr($value["type"]) . '" autocomplete="off"' . ($value["type"] === "number" ? ' step="any" inputmode="decimal"' : "") . ">";
        }
        $html .= '<p class="guide-value"><label for="' . esc_attr($name) . '">' . esc_html($value["label"]) . "</label>" . $field . "</p>";
    }
    return $html === "" ? "" : '<div class="guide-values" data-script-only>' . $html . "</div>";
}

/**
 * Ein Tool der Toolbox beim Schritt: Der Knopf klappt die Einbettung auf (guides.js laedt sie erst dann), der
 * Link fuehrt zum Tool selbst. Ohne Skript bleibt der Link.
 */
function djs_guide_tool_html(array $tool, string $id): string {
    $title = djs_tool_plain((string) $tool["title"]);
    $url   = (string) $tool["url"];
    $icon  = (string) ($tool["icon"] ?? "") ?: djs_tool_default_icon((string) $tool["kind"]);
    $embed = djs_guide_embed_url($tool);
    /* translators: %s: name of a tool */
    $link  = '<p class="guide-tool__link"><a href="' . esc_url($url) . '">' . esc_html(sprintf(__("Open “%s” on its own page", "djs-wallstreet-pro"), $title)) . "</a></p>";
    if ($embed === "") {
        return '<div class="guide-tool">' . $link . "</div>";
    }
    return '<div class="guide-tool" data-guide-tool data-embed="' . esc_url($embed) . '" data-title="' . esc_attr($title) . '">'
        . '<button type="button" class="btn btn-primary btn-sm guide-tool__button" aria-expanded="false" aria-controls="' . esc_attr($id) . '" data-script-only>'
        . '<span class="material-icons" aria-hidden="true">' . esc_html($icon) . "</span>" . esc_html($title) . "</button>"
        . '<div class="guide-tool__panel" id="' . esc_attr($id) . '">' . $link . "</div></div>";
}

/**
 * Adresse der Einbettung eines Tools (tool_embed.php). Tools anderer Seiten des Netzwerks haben sie an derselben
 * Stelle: <Adresse>/embed/. Leer, wenn es keine gibt.
 */
function djs_guide_embed_url(array $tool): string {
    if ((int) $tool["blog_id"] === get_current_blog_id() && !djs_tool_embed_enabled((int) $tool["id"])) {
        return "";
    }
    $url = (string) $tool["url"];
    return str_contains($url, "?") ? add_query_arg("embed", "true", $url) : trailingslashit($url) . "embed/";
}

/* -------------------------------------------------------------------------
 *  Laufzettel
 * ---------------------------------------------------------------------- */

/** Kurzfassung eines Schritts fuer den Laufzettel (DJS_Guide_Text::brief) als HTML. */
function djs_guide_brief_html(string $html): string {
    $out = "";
    foreach (DJS_Guide_Text::brief($html) as $part) {
        $out .= match ($part["type"]) {
            "head"  => "<p><strong>" . esc_html($part["text"]) . "</strong></p>",
            "list"  => "<ul><li>" . implode("</li><li>", array_map("esc_html", $part["items"])) . "</li></ul>",
            "code"  => "<pre>" . esc_html($part["text"]) . "</pre>",
            default => "<p>" . esc_html($part["text"]) . "</p>",
        };
    }
    return $out;
}

/** QR-Code zur Seite als SVG; leer, wenn die Adresse nicht hineinpasst. */
function djs_guide_qr(string $url): string {
    require_once __DIR__ . "/class-qr-code.php";
    /* translators: label of a QR code */
    return DJS_QR_Code::svg($url, __("QR code to this page", "djs-wallstreet-pro"));
}

/* -------------------------------------------------------------------------
 *  Stylesheet und Skript
 * ---------------------------------------------------------------------- */

add_action("wp_enqueue_scripts", static function (): void {
    if (djs_guide_pages()->is_single() || djs_guide_pages()->is_overview()) {
        djs_catalog_stylesheet("guides");
        djs_use_script("guides");
    }
}, 20);
