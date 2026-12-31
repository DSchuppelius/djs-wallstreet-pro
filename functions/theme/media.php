<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : media.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Mediathek: Helfer fuer den Inhaltstyp "Mediathek" des Post-Types-Plugins (ab 1.30.0) - vorgestellte Videos,
 * Tonaufnahmen und Playlists. Ab Post-Types 1.31.0 gehoert jeder Eintrag zu einer Art mit eigener Seite (Leiste der
 * Arten oben): Sendungen (die Uebersicht), Filmtipps (Plakatwand), Eigene Videos (Filmstreifen), Musik (Kisten mit
 * Platten) und Geraeusche (Tasten, Zitate als eigenes Brett). Die Sendungen haben drei Ansichten:
 *   shelf    Regal: ein Brett je Thema, jedes Video ein Ruecken; je dicker, desto laenger
 *   evening  Abendprogramm: Videos, die zusammen in die verfuegbare Zeit passen; es laeuft auf einer Leinwand der Reihe
 *            nach ab (show.php, media.js)
 *   catalog  Katalog: Liste mit Suche und Filtern
 * Mit einer aelteren Fassung des Plugins gibt es nur Sendungen und Geraeusche.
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
/**
 * Spielraum einer Platte um den Farbton ihrer Kiste (djs_media_tone): Grad nach beiden Seiten, Saettigung und
 * Helligkeit in Prozent von-bis, und der Kontrast, den weisse Schrift auf dem Ruecken mindestens hat.
 */
const DJS_MEDIA_TONE_HUE      = 18;
const DJS_MEDIA_TONE_SAT      = [40, 68];
const DJS_MEDIA_TONE_LIGHT    = [17, 31];
const DJS_MEDIA_TONE_CONTRAST = 5.0;
/** Zahl der Farben (--media-ink-0 bis -8 in media.css); die ersten sieben sind dunkel (Plakate, Platten). */
const DJS_MEDIA_INKS = 9;
const DJS_MEDIA_DARK_INKS = 7;
/** Spalten der Plakatwand je Breite (media.css): Fuer jede rechnet djs_media_wall() die Breite der Trennkarten. */
const DJS_MEDIA_WALL_COLUMNS = [8, 6, 4, 3, 2];
/** So viele Eintraege stehen unter "Passt dazu", je nachdem, wie viele es gibt (media.css: .media-mates[data-count]). */
const DJS_MEDIA_MATES = [6, 4, 3, 2, 1];
/** Ab so vielen Zeichen wird ein Wort auf einem Plakat getrennt; kuerzere passen in eine Zeile (media.css: hyphenate-limit-chars). */
const DJS_MEDIA_POSTER_SPLIT = 12;
/** Ab so vielen Sekunden ist eine Aufnahme lang: doppelt breite Taste. */
const DJS_MEDIA_LONG_SOUND = 300;
/** Ab so vielen Zeichen bekommt ein Zitat eine doppelt breite Taste, ab der zweiten Zahl am Telefon eine ganze Reihe. */
const DJS_MEDIA_WIDE_QUOTE = 39;
const DJS_MEDIA_FULL_QUOTE = 47;
/** Ab so vielen Minuten kommt ein Video ins Abendprogramm. */
const DJS_MEDIA_EVENING_MIN = 8;
/** Namen der Anbieter nach einem Teil ihrer Domain; dieselben in media.js (HOSTS). */
const DJS_MEDIA_HOSTS = ["spotify" => "Spotify", "youtube" => "YouTube", "zdf.de" => "ZDF", "3sat.de" => "3sat", "arte.tv" => "ARTE", "ardmediathek.de" => "ARD", "facebook.com" => "Facebook"];
/** Kurzname des gemeinsamen Themas aller Zitate (?area=zitate), siehe djs_media_shown(). */
const DJS_MEDIA_QUOTES_TOPIC = "zitate";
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
        "shown"        => "djs_media_shown",
        "moved"        => "djs_media_moved_topic",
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
        "page"         => "djs_media_section_page",
        "stations"     => "djs_media_stations",
        "above"        => "djs_media_above",
        "area_page"    => "djs_media_area_page",
        "in_menu_group" => false,
    ]);
}
djs_media_pages()->hooks();

/**
 * Ein Eintrag, wie ihn die Website zeigt: Zitate stehen alle unter einem Thema. Die eigentlichen ("SFX", "TV") sagen,
 * woher die Dateien kamen, und bleiben in der Verwaltung.
 */
function djs_media_shown(array $entry): array {
    return empty($entry["quote"]) ? $entry
        : ["area" => ["slug" => DJS_MEDIA_QUOTES_TOPIC, "name" => __("Quotes", "djs-wallstreet-pro"), "icon" => "format_quote"], "sub" => null] + $entry;
}

/** Das gemeinsame Thema der Zitate, wenn $slug nur in ihnen vorkommt; ihre frueheren Seiten (?area=sfx) zeigen es. */
function djs_media_moved_topic(string $slug): string {
    foreach (djs_media_catalog() as $entry) {
        if (!empty($entry["quote"]) && in_array($slug, djs_media_pages()->slugs($entry), true)) {
            return DJS_MEDIA_QUOTES_TOPIC;
        }
    }
    return "";
}

/** Thema eines Beitrags dieser Website, das oberste zuerst (djs_tools_area_path), wie die Website es zeigt. */
function djs_media_path(int $post_id): array {
    $entry = djs_media_pages()->entry($post_id);
    return !empty($entry["quote"]) ? [$entry["area"]] : djs_tools_area_path($post_id, MEDIA_TAXONOMY);
}

/** Titel, Adresse und Einleitung der Seite mit den Tonaufnahmen. */
function djs_media_sounds_page(): array {
    return djs_media_kind_page("sounds");
}

/* -------------------------------------------------------------------------
 *  Arten (Post-Types ab 1.31.0)
 * ---------------------------------------------------------------------- */

/** Kennt das Plugin die Arten? Sonst gibt es nur Sendungen und Geraeusche wie bisher. */
function djs_media_has_sections(): bool {
    return function_exists("djs_media_sections") && function_exists("djs_media_in_section");
}

/** Namen und Symbole der Arten; mit aelterem Plugin nur die beiden, die es kennt. */
function djs_media_kind_names(): array {
    return djs_media_has_sections()
        ? array_map(static fn(array $section): array => ["label" => (string) $section["label"], "icon" => (string) $section["icon"]], djs_media_sections())
        : ["shows" => ["label" => __("Shows", "djs-wallstreet-pro"), "icon" => "live_tv"], "sounds" => ["label" => __("Sounds", "djs-wallstreet-pro"), "icon" => "graphic_eq"]];
}

/** Art eines Eintrags aus dem Verzeichnis; mit aelterem Plugin Aufnahme oder Sendung. */
function djs_media_kind_of(array $entry): string {
    return djs_media_has_sections() ? djs_media_entry_section($entry) : (($entry["kind"] ?? "") === "sound" ? "sounds" : "shows");
}

/** Art eines Beitrags nach seiner Nummer; steht er nicht im Verzeichnis: eine Sendung. */
function djs_media_kind_of_post(int $post_id): string {
    $entry = djs_media_pages()->entry($post_id);
    return $entry ? djs_media_kind_of($entry) : "shows";
}

/** Gehoert ein Eintrag zu den Sendungen (Regal, Abendprogramm, Katalog)? */
function djs_media_is_show(array $entry): bool {
    return djs_media_kind_of($entry) === "shows";
}

/** Was es von einer Art noch gibt, auf Wunsch nur eines Themas (Kurzname). */
function djs_media_kind_entries(string $kind, string $topic = ""): array {
    $entries = array_values(array_filter(djs_media_pages()->entries(), static fn(array $entry): bool => djs_media_kind_of($entry) === $kind));
    return djs_media_of_topic($entries, $topic);
}

/** Die Sendungen, die es noch gibt. */
function djs_media_shows(): array {
    return djs_media_kind_entries("shows");
}

/** Titel, Adresse und Einleitung der Seite einer Art; Titel ohne Einstellung: der Name der Art. */
function djs_media_kind_page(string $kind): array {
    $title = trim((string) djs_pt()?->get("media_" . $kind . "_title"));
    $url   = djs_media_has_sections() ? djs_media_section_url($kind) : ($kind === "sounds" ? djs_media_sounds_url() : djs_media_archive_url());
    return ["title" => $title !== "" ? $title : (djs_media_kind_names()[$kind]["label"] ?? ""), "url" => $url, "intro" => trim((string) djs_pt()?->get("media_" . $kind . "_intro"))];
}

/**
 * Die Art der aufgerufenen Seite: die der Unterseite, auf der Seite eines Themas die der meisten seiner Eintraege,
 * sonst die Sendungen. Ein Thema innerhalb einer Unterseite (/mediathek/geraeusche/?area=tiere) zeigt deren Art.
 */
function djs_media_kind_now(): string {
    static $now = null;
    if ($now !== null && did_action("wp")) {
        return $now;
    }
    $kind = "shows";
    if (!djs_media_has_sections()) {
        $kind = djs_media_shows_sounds() ? "sounds" : "shows";
    } elseif (($area = djs_media_pages()->area()) !== null) {
        $section = djs_media_page_section();
        $kind    = !in_array($section, ["", "shows"], true) && djs_media_kind_entries($section, $area["slug"]) ? $section : (djs_media_page_kinds()[$area["slug"]] ?? "shows");
    } elseif (djs_media_page_section() !== "") {
        $kind = djs_media_page_section();
    }
    return did_action("wp") ? $now = $kind : $kind;
}

/** Seite einer Art unterhalb der Uebersicht fuer Titel, Brotkruemel und Adresse (DJS_Catalog_Pages); null sonst. */
function djs_media_section_page(): ?array {
    $kind = djs_media_kind_now();
    return $kind !== "shows" && djs_media_pages()->area() === null ? djs_media_kind_page($kind) + ["entries" => djs_media_kind_entries($kind)] : null;
}

/**
 * In welcher Art die Seite eines Themas erscheint: [Kurzname => Art], die der meisten seiner Eintraege.
 *
 * @return array<string, string>
 */
function djs_media_page_kinds(): array {
    $counts = [];
    foreach (djs_media_pages()->entries() as $entry) {
        $kind = djs_media_kind_of($entry);
        foreach (djs_media_pages()->slugs($entry) as $slug) {
            $counts[$slug][$kind] = ($counts[$slug][$kind] ?? 0) + 1;
        }
    }
    return array_map(static function (array $kinds): string {
        arsort($kinds);
        return (string) array_key_first($kinds);
    }, $counts);
}

/**
 * Adresse einer Sammlung. Teilt sie ihr Thema mit einer anderen Art, die dort mehr Eintraege hat ("Tiere": Sendungen und
 * Geraeusche), ist es ihr Teil auf der Seite der eigenen Art.
 *
 * @param array<string, string> $kinds djs_media_page_kinds()
 */
function djs_media_collection_url(string $slug, string $kind, array $kinds): string {
    return ($kinds[$slug] ?? $kind) === $kind
        ? djs_media_archive_url(rawurlencode($slug))
        : add_query_arg(DJS_MEDIA_AREA_VAR, rawurlencode($slug), djs_media_kind_page($kind)["url"]);
}

/**
 * Die Seite eines Themas fuer Browser und Suchmaschinen (DJS_Catalog_Pages): Titel, Adresse und was darauf steht - nur
 * die Eintraege der gezeigten Art. Zeigt die eigene Seite des Themas eine andere, ist es der Teil auf der Seite der Art.
 *
 * @return array{title: string, url: string, entries: array<int, array<string, mixed>>}
 */
function djs_media_area_page(array $area): array {
    $kind  = djs_media_kind_now();
    $kinds = djs_media_page_kinds();
    $slug  = (string) $area["slug"];
    return [
        "title"   => ($kinds[$slug] ?? $kind) === $kind ? djs_media_pages()->title() : djs_media_kind_page($kind)["title"],
        "url"     => djs_media_collection_url($slug, $kind, $kinds),
        "entries" => djs_media_kind_entries($kind, $slug),
    ];
}

/**
 * Name einer Sammlung (Kiste mit Playlists, Gruppe der Filmtipps, Thema der Geraeusche) als Link auf ihre eigene Seite,
 * maskiert. Nur der Name, wenn sie schon offen ist ($topic: ihr Kurzname).
 *
 * @param array{slug: string, name: string} $group
 * @param array<string, string>             $kinds djs_media_page_kinds()
 */
function djs_media_collection_link(array $group, string $kind, array $kinds, string $topic = ""): string {
    $slug = (string) $group["slug"];
    $name = esc_html((string) $group["name"]);
    return $slug === $topic ? $name
        : '<a class="media-collection" href="' . esc_url(djs_media_collection_url($slug, $kind, $kinds)) . '">' . $name . '<span class="material-icons" aria-hidden="true">chevron_right</span></a>';
}

/** Adresse der Sammlung eines Eintrags dieser Website: sein Unterthema, sonst sein Thema. $path: djs_tools_area_path(). */
function djs_media_collection_of(array $path, string $kind): string {
    if (!$path) {
        return "";
    }
    $slug  = (string) end($path)["slug"];
    $kinds = djs_media_page_kinds();
    return ($kinds[$slug] ?? $kind) === $kind ? djs_media_pages()->box($slug)["url"] : djs_media_collection_url($slug, $kind, $kinds);
}

/**
 * Stationen vor einem Eintrag in den Brotkruemeln: die Seite seiner Art, bei Musik und Filmtipps dahinter seine
 * Sammlung. Sendungen haben keine eigenen: Dort steht das Thema.
 *
 * @return array<int, array{label: string, url: string}>
 */
function djs_media_stations(int $post_id): array {
    $kind = djs_media_kind_of_post($post_id);
    if ($kind === "shows") {
        return [];
    }
    $page = djs_media_kind_page($kind);
    $path = in_array($kind, ["music", "films"], true) ? djs_media_path($post_id) : [];
    return array_merge([["label" => $page["title"], "url" => $page["url"]]], $path ? [["label" => (string) end($path)["name"], "url" => djs_media_collection_of($path, $kind)]] : []);
}

/** Stationen zwischen der Uebersicht und der Seite eines Themas: die Seite der Art, um die es dort geht. */
function djs_media_above(): array {
    $kind = djs_media_kind_now();
    return $kind !== "shows" && djs_media_has_sections() ? [["label" => djs_media_kind_page($kind)["title"], "url" => djs_media_kind_page($kind)["url"]]] : [];
}

/**
 * Die Arten fuer die Leiste oben: [Art => ["icon", "label", "url", "note", "keys"]], nur die mit Eintraegen. Steht nur eine
 * da, braucht es keine Leiste: dann leer.
 */
function djs_media_kinds(): array {
    if (!djs_media_has_sections()) {
        return [];
    }
    $by = [];
    foreach (djs_media_pages()->entries() as $entry) {
        $by[djs_media_kind_of($entry)][] = $entry;
    }
    $out = [];
    foreach (djs_media_kind_names() as $kind => $name) {
        if (!empty($by[$kind])) {
            $out[$kind] = ["icon" => $name["icon"], "label" => djs_media_kind_page($kind)["title"], "url" => djs_media_kind_page($kind)["url"], "note" => djs_media_kind_note($kind, $by[$kind]), "keys" => djs_media_keys($by[$kind])];
        }
    }
    return count($out) > 1 ? $out : [];
}

/** Zeile unter dem Namen einer Art: "903 Videos", "75 Playlists, 9 Sets"; umbrochen wird nur nach dem Komma. */
function djs_media_kind_note(string $kind, array $entries): string {
    return implode(", ", array_map(static fn(string $part): string => str_replace(" ", "\u{A0}", $part), djs_media_kind_parts($kind, $entries)));
}

/** @return array<int, string> die Teile dieser Zeile: "75 Playlists", "9 Sets" */
function djs_media_kind_parts(string $kind, array $entries): array {
    $count = static fn(array $list): string => number_format_i18n(count($list));
    if ($kind === "music") {
        $lists = array_filter($entries, static fn(array $entry): bool => ($entry["kind"] ?? "") === "stream");
        $sets  = count($entries) - count($lists);
        /* translators: %s: number of playlists */
        $parts = $lists ? [sprintf(_n("%s playlist", "%s playlists", count($lists), "djs-wallstreet-pro"), $count($lists))] : [];
        if ($sets) {
            /* translators: %s: number of DJ sets and mixes */
            $parts[] = sprintf(_n("%s set", "%s sets", $sets, "djs-wallstreet-pro"), number_format_i18n($sets));
        }
        return $parts;
    }
    if ($kind === "sounds") {
        $quotes = array_filter($entries, static fn(array $entry): bool => !empty($entry["quote"]));
        $plain  = count($entries) - count($quotes);
        /* translators: %s: number of recordings */
        $parts  = $plain ? [sprintf(_n("%s recording", "%s recordings", $plain, "djs-wallstreet-pro"), number_format_i18n($plain))] : [];
        if ($quotes) {
            /* translators: %s: number of quotes from films and series */
            $parts[] = sprintf(_n("%s quote", "%s quotes", count($quotes), "djs-wallstreet-pro"), $count($quotes));
        }
        return $parts;
    }
    /* translators: %s: number of film tips */
    return [$kind === "films" ? sprintf(_n("%s tip", "%s tips", count($entries), "djs-wallstreet-pro"), $count($entries))
        /* translators: %s: number of videos */
        : sprintf(_n("%s video", "%s videos", count($entries), "djs-wallstreet-pro"), $count($entries))];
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
 * Ansichten der Sendungen fuer die Wahl im Kopf (template-parts/catalog/views.php); ohne Sendungen keine. Das Regal
 * zeigt auch Themen, deren Videos alle verschwunden sind. Mit aelterem Plugin steht die Seite der Aufnahmen dabei -
 * sonst fuehrt die Leiste der Arten dorthin.
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function djs_media_views(string $topic = ""): array {
    $views = array_filter(djs_media_all(), "djs_media_is_show") ? [
        "shelf"   => ["view_column", __("Shelf", "djs-wallstreet-pro"), djs_media_view_url("shelf", $topic)],
        "evening" => ["event_seat", __("Tonight", "djs-wallstreet-pro"), djs_media_view_url("evening", $topic)],
        "catalog" => ["view_list", __("Catalog", "djs-wallstreet-pro"), djs_media_view_url("catalog", $topic)],
    ] : [];
    return !djs_media_has_sections() && djs_media_sounds() ? $views + ["sounds" => ["graphic_eq", djs_media_sounds_page()["title"], djs_media_sounds_url()]] : $views;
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

/**
 * Die Schluessel vieler Eintraege kurz gefasst, je Website ihre Nummern: "1:12.13 5:3". media.js zaehlt darin, wie viele
 * jemand gemerkt hat - im Browser, die Website erfaehrt es nicht.
 *
 * @param array<int, array<string, mixed>> $entries
 */
function djs_media_keys(array $entries): string {
    $by = [];
    foreach ($entries as $entry) {
        $by[(int) $entry["blog_id"]][] = (int) $entry["id"];
    }
    return implode(" ", array_map(static fn(int $blog, array $ids): string => $blog . ":" . implode(".", $ids), array_keys($by), $by));
}

/** "2 von 120", solange eine Uebersicht nur Gemerktes zeigt: %s setzt media.js ein. */
function djs_media_part_of(int $all): string {
    /* translators: 1: number of a part, 2: number of all */
    return sprintf(__('%1$s of %2$s', "djs-wallstreet-pro"), "%s", number_format_i18n($all));
}

/** Kann man einen Eintrag dieser Art abhaken ("Gesehen")? Gemerkt wird jede. */
function djs_media_can_be_seen(string $kind): bool {
    return in_array($kind, ["shows", "films"], true);
}

/** Ganze Minuten, mindestens eine; 0 ohne Angabe. */
function djs_media_minutes(array $entry): int {
    $seconds = (int) ($entry["seconds"] ?? 0);
    return $seconds < 1 ? 0 : max(1, (int) round($seconds / 60));
}

/** Eine Angabe, die am Zeilenende nicht zerreisst: "1 h 22 min", "3 Teile". */
function djs_media_unbroken(string $text): string {
    return str_replace(" ", "\u{00A0}", $text);
}

/** "44 min", unter einer Minute "50 s". Leer ohne Angabe. */
function djs_media_length(array $entry): string {
    $seconds = (int) ($entry["seconds"] ?? 0);
    // Hat eine Aufnahme eine Klangkurve, ist ihre Laenge bekannt und nur auf 0 gerundet ("What", 0,3 s)
    if ($seconds < 1 && ($entry["kind"] ?? "") === "sound" && !empty($entry["wave"])) {
        return djs_media_unbroken("< 1 s");
    }
    return djs_media_unbroken($seconds > 0 && $seconds < 60 ? $seconds . " s" : djs_catalog_duration(djs_media_minutes($entry)));
}

/** "3 Teile"; leer bei einem einzelnen Video. */
function djs_media_parts(array $entry): string {
    $count = count((array) ($entry["parts"] ?? []));
    /* translators: %s: number of videos that belong together */
    return $count < 2 ? "" : djs_media_unbroken(sprintf(_n("%s part", "%s parts", $count, "djs-wallstreet-pro"), number_format_i18n($count)));
}

/** "2 h 11 min · 3 Teile" oder nur eines davon. */
function djs_media_extent(array $entry): string {
    return implode(" · ", array_filter([djs_media_length($entry), djs_media_parts($entry)]));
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
 * r Reihe, e Frist; y = Aufnahme, x = Art, wenn es keine Sendung ist, p = Player, wenn sie ins Abendprogramm passt,
 * q = die Teile eines Mehrteilers mit Player, Minuten und Laufzeit.
 */
function djs_media_suggestion(array $entry): array {
    $topic = djs_tool_plain(djs_media_topic_name($entry));
    $kind  = djs_media_kind_of($entry);
    return [
        "t" => djs_tool_plain((string) $entry["title"]),
        "d" => (string) $entry["text"],
        "u" => (string) $entry["url"],
        "a" => djs_media_extent($entry),
        "s" => $topic !== "" ? $topic : __("Other", "djs-wallstreet-pro"),
        "h" => djs_tool_link_host((string) $entry["url"]),
        "i" => $kind !== "shows" ? (djs_media_kind_names()[$kind]["icon"] ?? "movie") : djs_media_pages()->icon($entry),
        "w" => trim($entry["source"] . " " . $entry["keywords"]),
        "k" => djs_media_key($entry),
        "g" => djs_media_pages()->slugs($entry)[0],
        "c" => djs_media_ink((string) $entry["source"]),
        "m" => djs_media_minutes($entry),
        "o" => djs_media_source($entry),
        "r" => (string) $entry["source"],
        "e" => (string) $entry["until"],
    ] + ($entry["kind"] === "sound" ? ["y" => 1] : []) + ($kind !== "shows" ? ["x" => $kind] : []) + (djs_media_airs($entry) ? ["p" => (string) $entry["play"]] + djs_media_clips($entry) : []);
}

/** Die Teile eines Mehrteilers fuer das Abendprogramm: ["q" => [["p", "m", "a"], ...]]; leer bei einem einzelnen Video. */
function djs_media_clips(array $entry): array {
    $clips = array_map(static fn(array $part): array => ["p" => $part["play"], "m" => djs_media_minutes($part), "a" => djs_media_length($part)], array_values((array) ($entry["parts"] ?? [])));
    return count($clips) > 1 ? ["q" => $clips] : [];
}

/** Passt ein Eintrag ins Abendprogramm? Eine Sendung mit Laufzeit, die sich hier abspielen laesst - mit allen ihren Teilen. */
function djs_media_airs(array $entry): bool {
    return djs_media_is_show($entry) && $entry["kind"] !== "sound" && ($entry["play"] ?? "") !== ""
        && !array_filter((array) ($entry["parts"] ?? []), static fn(array $part): bool => $part["play"] === "" || $part["seconds"] < 1)
        && !in_array($entry["state"], ["locked", "gone"], true) && djs_media_minutes($entry) >= DJS_MEDIA_EVENING_MIN;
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
    foreach (djs_media_by_topic(array_filter(djs_media_of_topic(djs_media_all(), $topic), "djs_media_is_show")) as $group) {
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

/**
 * Filme und Serien der Zitate zur Wahl: [Name => Zahl], die meisten zuerst; "" steht fuer die ohne Angabe, zuletzt.
 *
 * @param array<int, array<string, mixed>> $quotes
 */
function djs_media_quote_films(array $quotes): array {
    $films = array_map(static fn(array $choice): int => $choice[1], djs_media_choices($quotes, static fn(array $entry): array => [(string) $entry["source"], (string) $entry["source"]]));
    $rest  = count($quotes) - array_sum($films);
    return $films + ($rest > 0 && $films ? ["" => $rest] : []);
}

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
 *  Eingebettete Player: Trailer, Playlists, Videos eigener Kanaele
 * ---------------------------------------------------------------------- */

/** Laedt ein Player von aussen erst nach der Einwilligung? So, wie DJS-Wallstreet-Pro Extensions es eingestellt hat. */
function djs_media_needs_consent(): bool {
    return class_exists("Extensions_Plugin_Setup") && (bool) Extensions_Plugin_Setup::instance()->get("cookieconsent_enabled");
}

/** Beschriftung der Einwilligung: dieselbe wie unter eingebetteten Inhalten im Text. */
function djs_media_consent_label(): string {
    return function_exists("djs_consent_label") ? djs_consent_label("cookie_link") : __("Allow external content", "djs-wallstreet-pro");
}

/** Anbieter eines Players nach seiner Adresse, fuer den Hinweis vor der Einwilligung. */
function djs_media_player_host(string $url): string {
    $host = (string) wp_parse_url($url, PHP_URL_HOST);
    foreach (DJS_MEDIA_HOSTS as $part => $name) {
        if (str_contains($host, $part)) {
            return $name;
        }
    }
    return (string) preg_replace('~^www\.~', "", $host);
}

/* -------------------------------------------------------------------------
 *  Filmtipps: Plakatwand
 * ---------------------------------------------------------------------- */

/**
 * Breite der Trennkarten in Spalten fuer eine Wand mit $cols Spalten, damit jede Reihe voll ist. $sizes: Zahl der
 * Plakate je Gruppe; jede Gruppe beginnt mit ihrer Karte. Die Karten wachsen so wenig wie moeglich und eher mehrere ein
 * wenig als eine viel; keine reicht ueber das Ende ihrer Reihe. null, wenn es nicht geht.
 *
 * @param int[] $sizes
 * @return int[]|null
 */
function djs_media_wall_spans(array $sizes, int $cols): ?array {
    // [Spalte, an der die naechste Karte beginnt => [Kosten, Breiten bisher]]; Kosten: Summe der Quadrate des Zuwachses
    $best = [0 => [0, []]];
    foreach ($sizes as $size) {
        $next = [];
        foreach ($best as $at => [$cost, $spans]) {
            for ($span = 1; $at + $span <= $cols; $span++) {
                $end   = ($at + $span + $size) % $cols;
                $total = $cost + ($span - 1) ** 2;
                if (!isset($next[$end]) || $total < $next[$end][0]) {
                    $next[$end] = [$total, [...$spans, $span]];
                }
            }
        }
        $best = $next;
    }
    return isset($best[0]) ? $best[0][1] : null;
}

/**
 * Die Gruppen der Filmtipps: ["slug", "name", "entries", "ink"]. Stehen alle Tipps unter einem Thema, trennen seine
 * Unterthemen; die groessten Gruppen zuerst, "Sonstige" zuletzt.
 *
 * @param array<int, array<string, mixed>> $entries
 */
function djs_media_film_groups(array $entries): array {
    $tops   = array_unique(array_map(static fn(array $entry): string => (string) ($entry["area"]["slug"] ?? ""), $entries));
    $by_sub = count($tops) === 1;
    $groups = [];
    foreach ($entries as $entry) {
        $part = $by_sub && !empty($entry["sub"]["slug"]) ? (array) $entry["sub"] : (array) ($entry["area"] ?? []);
        $slug = (string) ($part["slug"] ?? DJS_MEDIA_NO_TOPIC);
        $groups[$slug] ??= ["slug" => $slug, "name" => (string) ($part["name"] ?? "") ?: __("Other", "djs-wallstreet-pro"), "entries" => []];
        $groups[$slug]["entries"][] = $entry;
    }
    $groups = array_values($groups);
    usort($groups, static fn(array $a, array $b): int => [$a["slug"] === DJS_MEDIA_NO_TOPIC, -count($a["entries"])] <=> [$b["slug"] === DJS_MEDIA_NO_TOPIC, -count($b["entries"])]);
    foreach ($groups as $n => $group) {
        $groups[$n]["ink"] = $n % DJS_MEDIA_DARK_INKS;
    }
    return $groups;
}

/** Die Gruppe eines Filmtipps (Name und Farbe wie an der Wand). */
function djs_media_film_group(array $groups, array $entry): array {
    foreach ($groups as $group) {
        if (in_array(djs_media_key($entry), array_map("djs_media_key", $group["entries"]), true)) {
            return $group;
        }
    }
    return ["name" => djs_media_topic_name($entry), "ink" => 0];
}

/**
 * Die Gruppen der Wand mit der Breite ihrer Karte: djs_media_film_groups() + "spans" => [Spalten => Breite].
 *
 * @param array<int, array<string, mixed>> $entries
 */
function djs_media_wall(array $entries): array {
    $groups = djs_media_film_groups($entries);
    $sizes  = array_map(static fn(array $group): int => count($group["entries"]), $groups);
    $spans  = [];
    foreach (DJS_MEDIA_WALL_COLUMNS as $cols) {
        $spans[$cols] = djs_media_wall_spans($sizes, $cols) ?? array_fill(0, count($groups), 1);
    }
    foreach ($groups as $n => $group) {
        $groups[$n]["spans"] = array_combine(DJS_MEDIA_WALL_COLUMNS, array_column($spans, $n));
    }
    return $groups;
}

/**
 * Wie gross der Titel auf einem Plakat sein darf: Teiler der Breite fuer das laengste Wort (media.css, --fit). Lange
 * Woerter werden getrennt, Grossbuchstaben sind breiter.
 */
function djs_media_poster_fit(string $title): string {
    $words = preg_split('~[\s-]+~u', trim($title)) ?: [$title];
    $long  = max(4, ...array_map("mb_strlen", $words));
    $upper = preg_match('~\p{Ll}~u', $title) !== 1;
    return number_format(($long >= DJS_MEDIA_POSTER_SPLIT ? ceil($long * 0.62) + 1 : $long) * ($upper ? 0.8 : 0.62), 2, ".", "");
}

/** Jahr, in dem ein Eintrag vorgestellt wurde (im Verzeichnis ein Zeitstempel); leer ohne. */
function djs_media_year(array $entry): string {
    $time = (int) ($entry["date"] ?? 0);
    return $time > 0 ? (string) wp_date("Y", $time) : "";
}

/* -------------------------------------------------------------------------
 *  Passt dazu
 * ---------------------------------------------------------------------- */

/**
 * Was unter einem Eintrag steht: gleiches Thema und aehnlicher Titel zuerst (djs_media_related). Reicht das Thema
 * nicht, fuellen die neuesten derselben Art auf. Die Anzahl ergibt in jeder Breite volle Reihen (DJS_MEDIA_MATES);
 * Geraeusche fuellen ihre Reihen selbst und bleiben beim Thema.
 */
function djs_media_mates(int $post_id, string $kind): array {
    $max   = max(DJS_MEDIA_MATES);
    $mates = djs_media_related($post_id, $max);
    if ($kind === "sounds") {
        return $mates;
    }
    return djs_media_full_rows(djs_media_fill_up($mates, djs_media_kind_entries($kind), $post_id), $kind === "own" ? 4 : $max);
}

/** Haengt an, was in $more noch fehlt, ohne den Eintrag selbst. */
function djs_media_fill_up(array $mates, array $more, int $post_id): array {
    $seen = array_map("djs_media_key", $mates);
    $seen[] = djs_media_key(["blog_id" => get_current_blog_id(), "id" => $post_id]);
    foreach ($more as $entry) {
        if (!in_array(djs_media_key($entry), $seen, true)) {
            $mates[] = $entry;
        }
    }
    return $mates;
}

/** So viele davon, wie volle Reihen ergeben, hoechstens $max. */
function djs_media_full_rows(array $entries, int $max): array {
    foreach (DJS_MEDIA_MATES as $count) {
        if ($count <= $max && $count <= count($entries)) {
            return array_slice($entries, 0, $count);
        }
    }
    return [];
}

/* -------------------------------------------------------------------------
 *  Musik: Kisten mit Platten
 * ---------------------------------------------------------------------- */

/**
 * Regale (Thema der obersten Ebene) mit Kisten (Unterthema), darin die Platten in der Reihenfolge ihrer Titel
 * (Vol. 2 vor Vol. 10): [["slug", "name", "crates" => [["slug", "name", "entries", "hue", "years", "service"]]]].
 *
 * @param array<int, array<string, mixed>> $entries
 */
function djs_media_crates(array $entries): array {
    $shelves = [];
    foreach ($entries as $entry) {
        $top  = (array) ($entry["area"] ?? []);
        $sub  = !empty($entry["sub"]["slug"]) ? (array) $entry["sub"] : $top;
        $slug = (string) ($top["slug"] ?? DJS_MEDIA_NO_TOPIC);
        $box  = (string) ($sub["slug"] ?? DJS_MEDIA_NO_TOPIC);
        $shelves[$slug] ??= ["slug" => $slug, "name" => (string) ($top["name"] ?? "") ?: __("Other", "djs-wallstreet-pro"), "crates" => []];
        $shelves[$slug]["crates"][$box] ??= ["slug" => $box, "name" => (string) ($sub["name"] ?? "") ?: __("Other", "djs-wallstreet-pro"), "entries" => []];
        $shelves[$slug]["crates"][$box]["entries"][] = $entry;
    }
    foreach ($shelves as &$shelf) {
        foreach ($shelf["crates"] as &$crate) {
            usort($crate["entries"], static fn(array $a, array $b): int => strnatcasecmp((string) $a["title"], (string) $b["title"]));
            $years            = array_filter(array_map("djs_media_year", $crate["entries"]));
            $crate["years"]   = $years ? (min($years) === max($years) ? min($years) : min($years) . "–" . max($years)) : "";
            $crate["hue"]     = crc32((string) $crate["slug"]) % 360;
            $crate["service"] = implode(", ", array_unique(array_filter(array_map(static fn(array $entry): string => (string) $entry["sender"], $crate["entries"]))));
        }
        unset($crate);
        $shelf["crates"] = array_values($shelf["crates"]);
        usort($shelf["crates"], "djs_media_crate_order");
        $shelf["entries"] = array_merge(...array_column($shelf["crates"], "entries"));
    }
    unset($shelf);
    $shelves = array_values($shelves);
    usort($shelves, "djs_media_crate_order");
    return $shelves;
}

/** Groesste Regale und Kisten zuerst, "Sonstige" zuletzt, sonst nach Namen. */
function djs_media_crate_order(array $a, array $b): int {
    return [$a["slug"] === DJS_MEDIA_NO_TOPIC, -count($a["entries"]), $a["name"]] <=> [$b["slug"] === DJS_MEDIA_NO_TOPIC, -count($b["entries"]), $b["name"]];
}

/**
 * Kurzer Name einer Platte fuer Ruecken und Huelle. Gehoert sie zu einer Reihe - ihr Titel ohne die Nummer ist der
 * Name der Kiste oder der einer anderen Platte darin -, ist es die Nummer: aus "Beats 4 Critical Mass Vol.12" die 12
 * (auf dem Ruecken "Vol. 12"), aus "Meine Tourenplaylist von 2019" das Jahr. Sonst der Titel ohne den Namen der Kiste;
 * ein "Vol." darin steht mit dem, was die Platte von der Reihe unterscheidet, auf dem Ruecken ("Special 1"), und eine
 * Jahreszahl gehoert einfach zum Titel ("Mayday 2018"). $titles: die Titel aller Platten der Kiste.
 *
 * @param array<int, string> $titles
 * @return array{0: string, 1: bool, 2: string} Name, ob er eine Nummer ist, Aufschrift des Rueckens
 */
function djs_media_sleeve_name(string $title, string $crate, array $titles = []): array {
    $rest = trim((string) preg_replace('~^' . preg_quote($crate, "~") . '\s*[-–:]?\s*~iu', "", $title));
    $rest = $rest !== "" ? $rest : $title;
    $own  = djs_media_sleeve_number($title);
    if (!$own) {
        return [$rest, false, $rest];
    }
    [$number, $spine, $stem, $before] = $own;
    $series = in_array($stem, ["", djs_media_sleeve_stem($crate)], true);
    foreach ($titles as $other) {
        $series = $series || ($other !== $title && (djs_media_sleeve_number((string) $other)[2] ?? null) === $stem);
    }
    if ($series) {
        return [$number, true, $spine];
    }
    $before = trim((string) preg_replace('~^' . preg_quote($crate, "~") . '\s*[-–:]?\s*~iu', "", $before), " -–:");
    return [$rest, false, str_starts_with($spine, "Vol.") && $before !== "" ? $before . " " . $number : $rest];
}

/**
 * Die Nummer in einem Titel ("Vol. 12", "Volume 3" oder eine Jahreszahl): [Nummer, Aufschrift, Titel ohne die Nummer
 * zum Vergleichen, Text davor]; leer ohne.
 *
 * @return array{0: string, 1: string, 2: string, 3: string}|array{}
 */
function djs_media_sleeve_number(string $title): array {
    if (preg_match('~\bvol(?:ume)?\.?\s*(\d+)~iu', $title, $m, PREG_OFFSET_CAPTURE)) {
        $spine = "Vol. " . $m[1][0];
    } elseif (preg_match('~\b(?:19|20)\d\d\b~', $title, $m, PREG_OFFSET_CAPTURE)) {
        $m[1]  = $m[0];
        $spine = $m[0][0];
    } else {
        return [];
    }
    $before = substr($title, 0, $m[0][1]);
    return [$m[1][0], $spine, djs_media_sleeve_stem($before . " " . substr($title, $m[0][1] + strlen($m[0][0]))), $before];
}

/** Ein Titel zum Vergleichen: klein, ohne Satzzeichen, Leerraum einfach. */
function djs_media_sleeve_stem(string $text): string {
    return trim((string) preg_replace('~[^\p{L}\p{N}]+~u', " ", mb_strtolower($text)));
}

/**
 * Farbe einer Platte: gewuerfelt in der Farbrichtung ihrer Kiste - Farbton hoechstens DJS_MEDIA_TONE_HUE Grad daneben,
 * Saettigung und Helligkeit im Spielraum. Gewuerfelt wird aus $seed (Schluessel der Platte): Dieselbe Platte hat
 * ueberall und bei jedem Aufruf dieselbe Farbe, auch wenn in ihrer Kiste eine dazukommt. Helle Farbtoene (Gelb, Gruen)
 * werden so weit abgedunkelt, dass weisse Schrift den Kontrast DJS_MEDIA_TONE_CONTRAST haelt.
 *
 * @return array{hue: int, sat: int, light: int} Farbton in Grad, Saettigung und Helligkeit in Prozent
 */
function djs_media_tone(int $hue, string $seed): array {
    $dice           = crc32("tone:" . $seed);
    [$sat, $sat_to] = DJS_MEDIA_TONE_SAT;
    [$dark, $light] = DJS_MEDIA_TONE_LIGHT;
    // Drei Wuerfe aus einer Zahl: Die Teiler sind Primzahlen, die Reste haengen nicht aneinander
    $hue   = (($hue + $dice % (2 * DJS_MEDIA_TONE_HUE + 1) - DJS_MEDIA_TONE_HUE) % 360 + 360) % 360;
    $sat  += intdiv($dice, 97) % ($sat_to - $sat + 1);
    $light = $dark + intdiv($dice, 9973) % ($light - $dark + 1);
    while ($light > $dark && djs_media_white_contrast($hue, $sat, $light) < DJS_MEDIA_TONE_CONTRAST) {
        $light--;
    }
    return ["hue" => $hue, "sat" => $sat, "light" => $light];
}

/** Kontrast weisser Schrift auf einer Farbe in HSL (Grad, Prozent, Prozent) nach WCAG. */
function djs_media_white_contrast(int $hue, int $sat, int $light): float {
    $l      = $light / 100;
    $chroma = (1 - abs(2 * $l - 1)) * $sat / 100;
    $second = $chroma * (1 - abs(fmod($hue / 60, 2) - 1));
    $rgb    = [[$chroma, $second, 0], [$second, $chroma, 0], [0, $chroma, $second], [0, $second, $chroma], [$second, 0, $chroma], [$chroma, 0, $second]][intdiv($hue % 360, 60)];
    $linear = array_map(static function (float $part) use ($l, $chroma): float {
        $part += $l - $chroma / 2;
        return $part <= 0.04045 ? $part / 12.92 : (($part + 0.055) / 1.055) ** 2.4;
    }, $rgb);
    return 1.05 / (0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2] + 0.05);
}

/**
 * Eine Platte fuer Ruecken, Huelle und Plattenteller: Kurzname, Zeile darunter, Player oder Datei, Farbe
 * (djs_media_tone um den Farbton der Kiste). $n: Platz in der Kiste (ab 1).
 */
function djs_media_record(array $entry, array $crate, int $n): array {
    [$name, $number, $spine] = djs_media_sleeve_name((string) $entry["title"], (string) $crate["name"], array_column($crate["entries"], "title"));
    $sender = (string) $entry["sender"];
    $what   = match (true) {
        /* translators: %s: name of a music service, e.g. "Spotify" */
        ($entry["kind"] ?? "") === "stream" => sprintf(__("Playlist at %s", "djs-wallstreet-pro"), $sender),
        ($entry["file"] ?? "") !== ""       => __("Own mix", "djs-wallstreet-pro"),
        /* translators: %s: name of a provider, e.g. "YouTube" */
        default                             => sprintf(__("Set at %s", "djs-wallstreet-pro"), $sender),
    };
    return [
        "key"   => djs_media_key($entry),
        "title" => (string) $entry["title"],
        "url"   => (string) $entry["url"],
        "crate" => (string) $crate["name"],
        "name"  => $name,
        "spine" => $spine,
        "big"   => $number ? $name : "",
        "line"  => implode(" · ", array_filter([
            $what,
            /* translators: %s: name of a series of playlists */
            sprintf(__("Series “%s”", "djs-wallstreet-pro"), (string) $crate["name"]),
            /* translators: 1: position of a playlist in its series, 2: number of playlists in the series */
            sprintf(__('%1$s of %2$s', "djs-wallstreet-pro"), number_format_i18n($n), number_format_i18n(count($crate["entries"]))),
            djs_media_length($entry),
        ])),
        "play"  => (string) ($entry["play"] ?? ""),
        "file"  => ($entry["kind"] ?? "") === "sound" ? (string) $entry["file"] : "",
        "list"  => ($entry["kind"] ?? "") === "stream",
        "from"  => djs_media_borrowed_from($entry),
        // Die Ruecken ungleich hoch wie in einer echten Kiste. Der Faktor ist teilerfremd zu 14: Nachbarn
        // unterscheiden sich, alle Stufen kommen vor.
        "lift"  => ($n * 9) % 14,
    ] + djs_media_tone((int) ($crate["hue"] ?? 0), djs_media_key($entry));
}

/**
 * Die Platten der Regale, wie sie in ihren Kisten stehen: Schluessel => djs_media_record(). $keys: nur diese Eintraege.
 *
 * @param array<int, string>|null $keys
 */
function djs_media_records(array $shelves, ?array $keys = null): array {
    $records = [];
    foreach ($shelves as $shelf) {
        foreach ($shelf["crates"] as $crate) {
            foreach ($crate["entries"] as $n => $entry) {
                $key = djs_media_key($entry);
                if ($keys === null || in_array($key, $keys, true)) {
                    $records[$key] = djs_media_record($entry, $crate, $n + 1);
                }
            }
        }
    }
    return $records;
}

/** Angaben einer Platte, mit denen media.js sie auflegt, als Attribute (maskiert). $record: djs_media_records(). */
function djs_media_record_data(array $record): string {
    $data = ["media" => $record["key"], "list" => $record["list"] ? "1" : "0", "hue" => (int) $record["hue"], "sat" => (int) $record["sat"], "light" => (int) $record["light"]]
        + array_intersect_key($record, array_flip(["title", "crate", "name", "big", "line", "play", "file", "from"]));
    $out  = "data-media-record";
    foreach ($data as $name => $value) {
        $out .= " data-" . $name . '="' . esc_attr((string) $value) . '"';
    }
    return $out;
}

/** Von einer anderen Seite des Netzwerks? Dann ihre Domain, sonst leer. */
function djs_media_borrowed_from(array $entry): string {
    return (int) ($entry["blog_id"] ?? 0) !== get_current_blog_id() ? djs_tool_link_host((string) $entry["url"]) : "";
}

/* -------------------------------------------------------------------------
 *  Geraeusche: nur zum Anhoeren
 * ---------------------------------------------------------------------- */

// Auf der Seite einer Aufnahme bietet der Player des Browsers kein Herunterladen an (Einstellung des Betreibers:
// Geraeusche und Zitate nur zum Anhoeren). Die Datei bleibt eine gewoehnliche Datei der Website.
add_filter("render_block_core/audio", static function (string $html): string {
    $entry = djs_media_pages()->is_single() ? djs_media_pages()->entry(get_queried_object_id()) : null;
    if (!$entry || djs_media_kind_of($entry) !== "sounds" || str_contains($html, "controlslist")) {
        return $html;
    }
    return (string) preg_replace('~<audio\b~', '<audio controlslist="nodownload"', $html, 1);
});

/* -------------------------------------------------------------------------
 *  Stylesheet und Skript
 * ---------------------------------------------------------------------- */

add_action("wp_enqueue_scripts", static function (): void {
    if (djs_media_pages()->is_single() || djs_media_pages()->is_overview()) {
        djs_catalog_stylesheet("media");
        djs_use_script("media");
    }
}, 20);
