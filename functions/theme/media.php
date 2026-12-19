<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : media.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Mediathek: Helfer fuer den Inhaltstyp "Mediathek" des Post-Types-Plugins (ab 1.30.0) - vorgestellte Videos und
 * Tonaufnahmen. Die Uebersicht hat drei Ansichten und eine eigene Seite fuer Aufnahmen:
 *   shelf    Regal: ein Brett je Thema, jedes Video ein Ruecken; je dicker, desto laenger
 *   evening  Abendprogramm: Videos, die zusammen in die verfuegbare Zeit passen (media.js)
 *   catalog  Katalog: Liste mit Suche und Filtern
 * Die Farbe eines Videos steht fuer Sender oder Reihe, der Kreis fuer die Laufzeit (einmal herum ist eine Stunde).
 * Vorschaubilder der Anbieter gibt es nicht - sie kaemen von deren Servern. Gemerktes und Gesehenes bleibt im
 * Browser des Besuchers (localStorage).
 * Ohne Plugin oder mit einer aelteren Version bleibt hier alles still.
 */
defined("ABSPATH") || exit;

/** Ansichten der Uebersicht; die erste gilt ohne Einstellung. */
const DJS_MEDIA_VIEWS = ["shelf", "evening", "catalog"];
/** Parameter in der Adresse: Ansicht, Thema, alle Bretter, auch Verschwundenes. */
const DJS_MEDIA_VIEW_VAR = "view";
const DJS_MEDIA_AREA_VAR = "area";
const DJS_MEDIA_ALL_VAR  = "all";
const DJS_MEDIA_GONE_VAR = "gone";
/** So viele Bretter stehen gleich da, die uebrigen auf Wunsch. */
const DJS_MEDIA_BOARDS = 4;
/** Zahl der Farben (--media-ink-0 bis -8 in media.css). */
const DJS_MEDIA_INKS = 9;
/** Grenzen der Laufzeiten im Katalog, in Minuten; die letzte Saeule ist nach oben offen. */
const DJS_MEDIA_BINS = [0, 10, 20, 30, 40, 50, 60, 90];

/** Uebersicht, Themen, Titel und Adressen (DJS_Catalog_Pages). */
function djs_media_pages(): DJS_Catalog_Pages {
    static $pages = null;
    return $pages ??= new DJS_Catalog_Pages([
        "feature"      => "djs-media",
        "type"         => "MEDIA_POST_TYPE",
        "taxonomy"     => "MEDIA_TAXONOMY",
        "none"         => "DJS_MEDIA_NO_TOPIC",
        "catalog"      => "djs_media_catalog",
        "all"          => "djs_media_all",
        "index"        => "djs_media_index",
        "groups"       => "djs_media_by_topic",
        "hub"          => "djs_media_hub",
        "scope"        => "djs_media_scope",
        "archive"      => "djs_media_archive_url",
        "default_icon" => "djs_media_default_icon",
        "param"        => DJS_MEDIA_AREA_VAR,
        "settings"     => "media",
        "title"        => static fn(): string => __("Media library", "djs-wallstreet-pro"),
        "route"        => "media",
        "scope_filter" => "djs_media_suggest_scope",
        "suggest"      => "djs_media_suggestion",
        "part"         => "media",
        "area_name"    => "djs_media_topic_name",
        "similar"      => static fn(): string => __("Similar videos", "djs-wallstreet-pro"),
        "related"      => "djs_media_related",
        "badge"        => static fn(array $entry): string => (string) $entry["source"],
        "keywords"     => "djs_media_keywords",
        "about"        => "Documentaries, satire and recordings worth watching, sorted by topic, with running time and deadline",
        "page"         => static fn(): ?array => djs_media_is_sounds_page() ? djs_media_sounds_page() : null,
        "station"      => static fn(int $post_id): ?array => (djs_media_pages()->entry($post_id)["kind"] ?? "") === "sound" ? ["label" => djs_media_sounds_page()["title"], "url" => djs_media_sounds_url()] : null,
    ]);
}
djs_media_pages()->hooks();

/** Titel, Adresse und Einleitung der Seite mit den Tonaufnahmen. */
function djs_media_sounds_page(): array {
    $title = trim((string) djs_pt()?->get("media_sounds_title"));
    return ["title" => $title !== "" ? $title : __("Sounds", "djs-wallstreet-pro"), "url" => djs_media_sounds_url(), "intro" => trim((string) djs_pt()?->get("media_sounds_intro"))];
}

/* -------------------------------------------------------------------------
 *  Ansicht
 * ---------------------------------------------------------------------- */

/** Die Ansicht der Uebersicht: ?view= des Besuchers, sonst die Vorgabe aus den Einstellungen. */
function djs_media_view(): string {
    $view = sanitize_key(djs_request_text(DJS_MEDIA_VIEW_VAR));
    return in_array($view, DJS_MEDIA_VIEWS, true) ? $view : djs_media_default_view();
}

function djs_media_default_view(): string {
    $view = (string) apply_filters("djs_media_default_view", (string) djs_pt()?->get("media_view"));
    return in_array($view, DJS_MEDIA_VIEWS, true) ? $view : DJS_MEDIA_VIEWS[0];
}

/** Adresse einer Ansicht, auf Wunsch mit Thema (Kurzname) und einem Schalter; die Vorgabe steht nicht in der Adresse. */
function djs_media_view_url(string $view, string $topic = "", string $switch = ""): string {
    $url = djs_media_archive_url(rawurlencode($topic));
    $url = $view === djs_media_default_view() ? $url : add_query_arg(DJS_MEDIA_VIEW_VAR, $view, $url);
    return $switch === "" ? $url : add_query_arg($switch, "1", $url);
}

/**
 * Ansichten und Seite der Aufnahmen fuer die Wahl im Kopf (template-parts/catalog/views.php); ohne Videos bzw.
 * Aufnahmen fehlt, was leer waere. Das Regal zeigt auch Themen, deren Videos alle verschwunden sind.
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function djs_media_views(string $topic = ""): array {
    $views = array_filter(djs_media_all(), static fn(array $entry): bool => $entry["kind"] !== "sound") ? [
        "shelf"   => ["view_column", __("Shelf", "djs-wallstreet-pro"), djs_media_view_url("shelf", $topic)],
        "evening" => ["event_seat", __("Tonight", "djs-wallstreet-pro"), djs_media_view_url("evening", $topic)],
        "catalog" => ["view_list", __("Catalog", "djs-wallstreet-pro"), djs_media_view_url("catalog", $topic)],
    ] : [];
    return djs_media_sounds() ? $views + ["sounds" => ["graphic_eq", djs_media_sounds_page()["title"], djs_media_sounds_url()]] : $views;
}

/** Zeigt die Uebersicht gerade Aufnahmen? Auf ihrer Seite - und bei einem Thema, das keine Videos hat. */
function djs_media_shows_sounds(): bool {
    if (djs_media_is_sounds_page()) {
        return true;
    }
    $topic = djs_media_pages()->area();
    $kinds = $topic ? array_count_values(array_column(array_filter(djs_media_all(), static fn(array $entry): bool => in_array($topic["slug"], djs_media_pages()->slugs($entry), true)), "kind")) : [];
    return isset($kinds["sound"]) && count($kinds) === 1;
}

/**
 * Eintraege eines Themas (Kurzname, "" = alle) aus einer Liste des Plugins.
 *
 * @param array<int, array<string, mixed>> $entries
 * @return array<int, array<string, mixed>>
 */
function djs_media_of_topic(array $entries, string $topic): array {
    return $topic === "" ? $entries : array_values(array_filter($entries, static fn(array $entry): bool => in_array($topic, djs_media_pages()->slugs($entry), true)));
}

/* -------------------------------------------------------------------------
 *  Angaben
 * ---------------------------------------------------------------------- */

/** Schluessel eines Eintrags fuer Gemerktes und Gesehenes im Browser; in allen Sprachen derselbe. */
function djs_media_key(array $entry): string {
    return (int) $entry["blog_id"] . ":" . (int) $entry["id"];
}

/** Ganze Minuten, mindestens eine; 0 ohne Angabe. */
function djs_media_minutes(array $entry): int {
    $seconds = (int) ($entry["seconds"] ?? 0);
    return $seconds < 1 ? 0 : max(1, (int) round($seconds / 60));
}

/** "44 min", unter einer Minute "50 s". Leer ohne Angabe. */
function djs_media_length(array $entry): string {
    $seconds = (int) ($entry["seconds"] ?? 0);
    return $seconds > 0 && $seconds < 60 ? $seconds . " s" : djs_catalog_duration(djs_media_minutes($entry));
}

/** "Terra X (ZDF)" - nur "ZDF", wenn Reihe und Anbieter gleich heissen oder der eine Name den anderen enthaelt. */
function djs_media_source(array $entry): string {
    $source = (string) ($entry["source"] ?? "");
    $sender = (string) ($entry["sender"] ?? "");
    return $source === "" || $sender === "" || str_contains($source, $sender) ? ($source ?: $sender) : $source . " (" . $sender . ")";
}

/** "Abrufbar bis 12. März 2027"; leer ohne Frist. */
function djs_media_until(array $entry): string {
    $until = (string) ($entry["until"] ?? "");
    /* translators: %s: date on which a video is taken offline */
    return $until === "" ? "" : sprintf(__("Available until %s", "djs-wallstreet-pro"), djs_catalog_date($until, true));
}

/**
 * Farbe eines Senders oder einer Reihe: Nummer der Farbe in media.css. Bekannte Namen haben eine feste, damit sie sich im
 * Regal unterscheiden; alle anderen bekommen sie aus ihrem Namen - ueberall und immer dieselbe.
 */
function djs_media_ink(string $source): int {
    static $known = null;
    $known ??= (array) apply_filters("djs_media_inks", [
        "Terra X" => 0, "Quarks" => 0, "Leschs Kosmos" => 1, "Terra X Lesch & Co" => 1, "WDR Doku" => 2, "ZDFinfo" => 2, "ZDFinfo Dokus & Reportagen" => 2,
        "Die Anstalt" => 3, "KinoCheck" => 3, "Frontal" => 3, "Terra X History" => 4, "MAI THINK X" => 5, "3sat" => 5, "ZDF" => 6, "ARTE" => 7, "ARTEde" => 7,
        "ZDFheute Nachrichten" => 8, "ZDFzeit" => 8,
    ]);
    return (int) ($known[$source] ?? crc32($source) % DJS_MEDIA_INKS) % DJS_MEDIA_INKS;
}

/** Laufzeit als Kreise: einmal herum ist eine Stunde, hoechstens drei. Nur Bild, die Minuten stehen daneben. */
function djs_media_dial(int $minutes): string {
    $html = "";
    for ($rest = min($minutes, 180); $rest > 0; $rest -= 60) {
        $html .= '<i style="--m:' . min($rest, 60) . '"></i>';
    }
    return $html === "" ? "" : '<span class="media-dial" aria-hidden="true">' . $html . "</span>";
}

/** Die Minuten, wie sie auf Ruecken und Huelle stehen: "44′", fuer Screenreader "44 min". Leer ohne Angabe. */
function djs_media_prime(array $entry): string {
    $minutes = djs_media_minutes($entry);
    return $minutes < 1 ? "" : '<span aria-hidden="true">' . number_format_i18n($minutes) . '′</span><span class="screen-reader-text">, ' . esc_html(djs_catalog_duration($minutes)) . "</span>";
}

/** Die Huelle eines Videos: Titel, Kreis, Sender und Minuten auf seiner Farbe. $tag: Element des Titels. */
function djs_media_front(array $entry, string $tag = "b"): string {
    $tag = in_array($tag, ["b", "h2", "h3"], true) ? $tag : "b";
    return '<span class="media-front media-ink-' . djs_media_ink((string) $entry["source"]) . '">'
        . "<$tag class=\"media-front__title\">" . esc_html((string) $entry["title"]) . "</$tag>"
        . djs_media_dial(djs_media_minutes($entry))
        . '<span class="media-front__foot"><span>' . esc_html((string) $entry["source"]) . "</span><strong>" . djs_media_prime($entry) . "</strong></span></span>";
}

/** Schlagwoerter eines Eintrags fuer <meta name="keywords">: Thema, Sender, Suchbegriffe. */
function djs_media_keywords(array $entry): array {
    return array_merge([djs_media_topic_name($entry), (string) $entry["source"]], array_map("trim", explode(",", djs_media_get((int) $entry["id"], "keywords"))));
}

/**
 * Ein Vorschlag der Suche im Header (djs/v1/media), Aufbau: DJS_Catalog_Pages. Dieselbe Liste speist Huelle,
 * Abendprogramm und Suche im Katalog (media.js): k Schluessel, g Thema (Kurzname), c Farbe, m Minuten, o Sender,
 * r Reihe, e Frist; y = Aufnahme.
 */
function djs_media_suggestion(array $entry): array {
    $topic = djs_media_topic_name($entry);
    return [
        "t" => djs_tool_plain((string) $entry["title"]),
        "d" => (string) $entry["text"],
        "u" => (string) $entry["url"],
        "a" => djs_media_length($entry),
        "s" => $topic !== "" ? $topic : __("Other", "djs-wallstreet-pro"),
        "h" => djs_tool_link_host((string) $entry["url"]),
        "i" => $entry["kind"] === "sound" ? "graphic_eq" : djs_media_pages()->icon($entry),
        "w" => trim($entry["source"] . " " . $entry["keywords"]),
        "k" => djs_media_key($entry),
        "g" => djs_media_pages()->slugs($entry)[0],
        "c" => djs_media_ink((string) $entry["source"]),
        "m" => djs_media_minutes($entry),
        "o" => djs_media_source($entry),
        "r" => (string) $entry["source"],
        "e" => (string) $entry["until"],
    ] + ($entry["kind"] === "sound" ? ["y" => 1] : []);
}

/* -------------------------------------------------------------------------
 *  Regal
 * ---------------------------------------------------------------------- */

/**
 * Die Bretter: je Thema (oberste Ebene) seine Videos und die Zahl der verschwundenen, das groesste zuerst.
 *
 * @return array<int, array{slug: string, name: string, icon: string, entries: array, gone: int}>
 */
function djs_media_boards(string $topic = ""): array {
    $boards = [];
    foreach (djs_media_by_topic(array_filter(djs_media_of_topic(djs_media_all(), $topic), static fn(array $entry): bool => $entry["kind"] !== "sound")) as $group) {
        $videos   = array_values(array_filter($group["entries"], static fn(array $entry): bool => $entry["state"] !== "gone"));
        $boards[] = ["slug" => (string) $group["slug"], "name" => (string) $group["name"], "icon" => (string) $group["icon"], "entries" => $videos, "gone" => count($group["entries"]) - count($videos)];
    }
    // "Sonstige" zuletzt, gleich wie viele es sind
    usort($boards, static fn(array $a, array $b): int => [$a["slug"] === DJS_MEDIA_NO_TOPIC, -count($a["entries"])] <=> [$b["slug"] === DJS_MEDIA_NO_TOPIC, -count($b["entries"])]);
    return $boards;
}

/** "120 Videos, 86 Stunden" */
function djs_media_count(array $entries): string {
    $hours = (int) round(array_sum(array_column($entries, "seconds")) / 3600);
    /* translators: %s: number of videos */
    $parts = [sprintf(_n("%s video", "%s videos", count($entries), "djs-wallstreet-pro"), number_format_i18n(count($entries)))];
    if ($hours > 0) {
        /* translators: %s: number of hours */
        $parts[] = sprintf(_n("%s hour", "%s hours", $hours, "djs-wallstreet-pro"), number_format_i18n($hours));
    }
    return implode(", ", $parts);
}

/** Masse eines Ruecken in Pixeln: Breite nach der Laufzeit, Hoehe aus dem Titel - gleich hohe saehen aus wie Balken. */
function djs_media_spine_size(array $entry): array {
    return ["w" => (int) round(36 + min(djs_media_minutes($entry), 120) * 0.5), "h" => 236 + crc32((string) $entry["title"]) % 4 * 6];
}

/** Ein Ruecken: der Link auf die Seite des Videos. media.js zeigt stattdessen seine Huelle unter dem Brett. */
function djs_media_spine(array $entry): string {
    ["w" => $width, "h" => $height] = djs_media_spine_size($entry);
    return '<li><a class="media-spine media-ink-' . djs_media_ink((string) $entry["source"]) . '" href="' . esc_url((string) $entry["url"]) . '" data-media="' . esc_attr(djs_media_key($entry))
        . '" style="--w:' . $width . "px;--h:" . $height . "px;--n:" . max(1, intdiv($width - 4, 17)) . '"><span class="media-spine__title"><span>' . esc_html((string) $entry["title"]) . "</span></span>"
        . '<span class="media-spine__min">' . djs_media_prime($entry) . "</span></a></li>";
}

/* -------------------------------------------------------------------------
 *  Katalog
 * ---------------------------------------------------------------------- */

/** Saeule einer Laufzeit: Nummer in DJS_MEDIA_BINS; -1 ohne Angabe. */
function djs_media_bin(int $minutes): int {
    if ($minutes < 1) {
        return -1;
    }
    foreach (array_reverse(DJS_MEDIA_BINS, true) as $n => $from) {
        if ($minutes >= $from) {
            return $n;
        }
    }
    return 0;
}

/**
 * Zur Wahl im Katalog: [Wert => [Beschriftung, Zahl]], die meisten zuerst.
 *
 * @param array<int, array<string, mixed>> $entries
 */
function djs_media_choices(array $entries, callable $read): array {
    $out = [];
    foreach ($entries as $entry) {
        [$value, $label] = $read($entry);
        if ($value !== "") {
            $out[$value] ??= [$label, 0];
            $out[$value][1]++;
        }
    }
    uasort($out, static fn(array $a, array $b): int => [$b[1], mb_strtolower($a[0])] <=> [$a[1], mb_strtolower($b[0])]);
    return $out;
}

/* -------------------------------------------------------------------------
 *  Aufnahmen
 * ---------------------------------------------------------------------- */

/** Wellenform als SVG: ein Strich je Wert (Hoehe in Prozent); ohne Werte gleich hohe. */
function djs_media_wave_svg(array $wave): string {
    $wave = $wave ?: array_fill(0, 44, 40);
    $path = "";
    foreach ($wave as $n => $height) {
        $height = max(6, min(100, (int) $height));
        $path  .= "M" . ($n * 4 + 2) . " " . (50 - $height / 2) . "v" . $height;
    }
    return '<svg class="media-wave" viewBox="0 0 ' . count($wave) * 4 . ' 100" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . $path . '"/></svg>';
}

/* -------------------------------------------------------------------------
 *  Stylesheet und Skript
 * ---------------------------------------------------------------------- */

add_action("wp_enqueue_scripts", static function (): void {
    if (djs_media_pages()->is_single() || djs_media_pages()->is_overview()) {
        djs_catalog_stylesheet("media");
        djs_use_script("media");
    }
}, 20);
