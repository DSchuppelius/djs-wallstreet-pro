<?php
/*
 * Created on   : Mon Dec 07 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : not_found.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Seite nicht gefunden: Die aufgerufene Adresse verraet meist, was gesucht wurde
 * ("/projekte-details/meine-toolbox/fahrrad/felgenbelastung-berechnen/"). Ihre Woerter werden
 * mit den Tools (des ganzen Netzwerks - ein Rechner kann auf eine Schwesterseite umgezogen
 * sein) und mit Beitraegen und Seiten dieser Website abgeglichen. 404.php zeigt die Treffer.
 */
defined("ABSPATH") || exit;

/**
 * Woerter der aufgerufenen Adresse mit Gewicht: der letzte Abschnitt zaehlt dreifach, die
 * Abschnitte davor (frueher oft Bereich oder Oberseite) einfach.
 *
 * @return array<string, int> Wort (klein) => Gewicht
 */
function djs_404_words(?string $uri = null): array {
    $path = (string) parse_url($uri ?? (string) ($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH);
    $path = rawurldecode($path);
    if (!wp_check_invalid_utf8($path)) {
        return [];
    }
    $home = (string) parse_url(home_url("/"), PHP_URL_PATH);
    if ($home !== "" && $home !== "/" && strpos($path, $home) === 0) {
        $path = substr($path, strlen($home));
    }
    $segments = array_values(array_filter(explode("/", mb_strtolower($path)), static fn(string $part): bool => $part !== ""));
    $segments = array_slice($segments, -6);
    // Abfragen von Robotern nach Dateien (/.env, /wp-login.php, /backup.zip): keine Vorschlaege
    if (!$segments || preg_match('~^\.|\.(?!html?$)[a-z0-9]{2,5}$~', (string) end($segments))) {
        return [];
    }
    // Fuellwoerter, die in fast jeder Adresse stehen und nichts ueber das Ziel sagen
    $stop = array_flip((array) apply_filters("djs_404_stopwords", [
        "www", "html", "htm", "php", "index", "page", "seite", "der", "die", "das", "und", "oder", "fuer", "für", "mit", "von",
        "the", "and", "for", "meine", "mein", "details", "tag", "category", "kategorie", "feed", "amp",
    ]));
    $words = [];
    $last = count($segments) - 1;
    foreach ($segments as $i => $segment) {
        $segment = preg_replace('~\.(html?|php|aspx?)$~', "", $segment);
        foreach (preg_split('~[^\p{L}\p{N}]+~u', (string) $segment, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (mb_strlen($word) < 3 || isset($stop[$word]) || ctype_digit($word)) {
                continue;
            }
            $words[$word] = max($words[$word] ?? 0, $i === $last ? 3 : 1);
        }
    }
    return array_slice($words, 0, 12, true);
}

/**
 * Wie gut passt ein Ziel? Ein Wort im Adress-Slug des Ziels zaehlt am meisten, dann der Titel,
 * dann Suchbegriffe und Kurztext - jeweils mal Gewicht des Worts.
 */
function djs_404_score(array $words, string $url, string $title, string $more = "", string $joined = ""): int {
    $slug = " " . str_replace(["-", "_", "/"], " ", mb_strtolower((string) parse_url($url, PHP_URL_PATH))) . " ";
    $title = " " . preg_replace('~[^\p{L}\p{N}]+~u', " ", mb_strtolower($title));
    $more = " " . preg_replace('~[^\p{L}\p{N}]+~u', " ", mb_strtolower($more));
    $score = 0;
    // Alter und neuer Slug unterscheiden sich oft nur in der Trennung ("akku-pack" / "akkupack")
    if (mb_strlen($joined) >= 6 && strpos(str_replace(" ", "", $slug), $joined) !== false) {
        $score += 48;
    }
    foreach ($words as $word => $weight) {
        $word = (string) $word;
        // Kurze Woerter nur am Wortanfang ("env" steckt sonst in "Datenverkehr"), lange ueberall
        $needle = mb_strlen($word) < 5 ? " " . $word : $word;
        if (strpos($slug, " " . $word . " ") !== false) {
            $score += 4 * $weight;
        } elseif (strpos($slug, $needle) !== false || strpos($title, $needle) !== false) {
            $score += 3 * $weight;
        } elseif (strpos($more, $needle) !== false) {
            $score += $weight;
        }
    }
    return $score;
}

/**
 * Traegt das Ziel denselben Namen wie die aufgerufene Adresse? Verglichen wird der letzte
 * Abschnitt: entweder gleich ohne Trennzeichen ("akku-pack" = "akkupack"), oder das Ziel enthaelt
 * alle Woerter des aufgerufenen Namens und sonst nur Woerter, die in der aufgerufenen Adresse
 * davor standen (".../fahrrad/felgenbelastung-berechnen/" -> "felgenbelastung-berechnen-fahrrad").
 *
 * @param array<string, int> $words Woerter der aufgerufenen Adresse mit ihrem Gewicht (3 = letzter Abschnitt)
 */
function djs_404_same_slug(string $url, array $words): bool {
    $main = array_keys(array_filter($words, static function ($weight) { return $weight >= 3; }));
    if (mb_strlen(implode("", $main)) < 6) {
        return false;
    }
    $segments = array_values(array_filter(explode("/", (string) parse_url($url, PHP_URL_PATH)), static fn(string $part): bool => $part !== ""));
    $target = array_keys(djs_404_words("/" . (string) end($segments) . "/"));
    if (!$target) {
        return false;
    }
    if (implode("", $target) === implode("", $main)) {
        return true;
    }
    return !array_diff($main, $target) && !array_diff($target, array_keys($words));
}

/**
 * Moegliche Ziele zur aufgerufenen Adresse, die besten zuerst.
 *
 * @return array<int, array{title: string, url: string, site: string, icon: string, score: int, exact: bool}>
 */
function djs_404_suggestions(int $limit = 5, ?string $uri = null): array {
    // Weiterleitung und 404-Seite fragen im selben Aufruf dasselbe
    static $memo = [];
    $key = $limit . "|" . ($uri ?? (string) ($_SERVER["REQUEST_URI"] ?? ""));
    if (!isset($memo[$key])) {
        $memo[$key] = djs_404_suggestions_find($limit, $uri);
    }
    return $memo[$key];
}

function djs_404_suggestions_find(int $limit = 5, ?string $uri = null): array {
    $words = djs_404_words($uri);
    if (!$words) {
        return [];
    }
    // Schwelle: mindestens ein Wort des letzten Abschnitts im Slug oder Titel (3 * 3), sonst
    // mindestens zwei schwaechere Treffer
    $path_words = $words; // Gewichte nach Lage in der Adresse - $words wird unten nach Seltenheit umgerechnet
    $min = (int) apply_filters("djs_404_min_score", max(array_values($words)) >= 3 ? 9 : 6, $words);
    $found = [];
    // Woerter des letzten Abschnitts ohne Trennung
    $main = array_keys(array_filter($words, static function ($weight) { return $weight >= 3; }));
    $joined = implode("", $main);
    $main = $main ?: array_keys($words);
    $own_host = (string) parse_url(home_url("/"), PHP_URL_HOST);
    $tools = function_exists("djs_tools_available") && djs_tools_available() ? djs_tools_catalog(is_multisite() ? "network" : "own") : [];

    // Allerweltswoerter ("berechnen", "rechner", "generator") stehen in sehr vielen Tools: Sie
    // duerfen einen Treffer stuetzen, aber keinen allein begruenden. Dazu zaehlen die Gewichte
    // seltener Woerter (in weniger als 5 Tools) sechsfach, uebliche doppelt und haeufige (in mehr
    // als 3 % der Tools, mindestens 10) nur einfach.
    $common_from = max(10, (int) ceil(count($tools) * 0.03));
    $haystack = "";
    foreach ($tools as $tool) {
        $haystack .= mb_strtolower(($tool["url"] ?? "") . " " . ($tool["title"] ?? "")) . "\n";
    }
    foreach ($words as $word => $weight) {
        $count = $haystack !== "" ? (int) preg_match_all("~^.*" . preg_quote((string) $word, "~") . ".*$~mu", $haystack) : 0;
        $words[$word] = $count >= $common_from ? 1 : ($count > 0 && $count < 5 ? 6 : 2) * $weight;
    }
    $min *= 2;

    if ($tools) {
        foreach ($tools as $tool) {
            $url = (string) ($tool["url"] ?? "");
            if ($url === "") {
                continue;
            }
            $score = djs_404_score($words, $url, (string) ($tool["title"] ?? ""), ($tool["keywords"] ?? "") . " " . ($tool["text"] ?? "") . " " . ($tool["area"]["name"] ?? "") . " " . ($tool["sub"]["name"] ?? ""), $joined);
            if ($score >= $min) {
                $host = (string) parse_url($url, PHP_URL_HOST);
                $found[$url] = [
                    "title" => (string) $tool["title"],
                    "url" => $url,
                    "site" => $host !== $own_host ? $host : "",
                    "icon" => (string) ($tool["icon"] ?? "") ?: djs_tool_default_icon((string) ($tool["kind"] ?? "")),
                    "score" => $score + 1, // bei Gleichstand vor Beitraegen
                    "exact" => djs_404_same_slug($url, $path_words),
                ];
            }
        }
    }

    // Beitraege und Seiten dieser Website: Suche nach den Woertern des letzten Abschnitts
    $posts = get_posts([
        "s" => implode(" ", array_slice($main, 0, 4)),
        "post_type" => array_values(array_diff(get_post_types(["public" => true, "exclude_from_search" => false]), ["attachment"])),
        "post_status" => "publish",
        "posts_per_page" => 8,
        "no_found_rows" => true,
        "suppress_filters" => false,
        "orderby" => "relevance",
    ]);
    foreach ($posts as $post) {
        $url = (string) get_permalink($post);
        if ($url === "" || isset($found[$url])) {
            continue;
        }
        $title = wp_strip_all_tags(get_the_title($post));
        $score = djs_404_score($words, $url, $title, "x " . implode(" ", $main), $joined); // die Suche hat den Text schon geprueft
        if ($score >= $min) {
            $found[$url] = ["title" => $title, "url" => $url, "site" => "", "icon" => $post->post_type === "page" ? "description" : "article", "score" => $score, "exact" => djs_404_same_slug($url, $path_words)];
        }
    }

    $found = array_values($found);
    usort($found, static function (array $a, array $b): int {
        return [$b["score"], $a["title"]] <=> [$a["score"], $b["title"]];
    });
    // Weit abgeschlagene Treffer weglassen: nur, was mindestens halb so gut passt wie der beste
    if ($found) {
        $best = $found[0]["score"];
        $found = array_values(array_filter($found, static function (array $item) use ($best): bool {
            return $item["score"] * 2 >= $best;
        }));
    }
    return (array) apply_filters("djs_404_suggestions", array_slice($found, 0, max(1, $limit)), $words);
}

/**
 * Ziel fuer eine Weiterleitung - nur wenn es eindeutig ist: Genau ein Treffer traegt denselben
 * Namen wie die aufgerufene Adresse (die Seite ist umgezogen, ihr Name blieb). Alles andere
 * bleibt bei der 404-Seite mit Vorschlaegen.
 */
function djs_404_redirect_target(?string $uri = null): string {
    $exact = array_values(array_filter(djs_404_suggestions(5, $uri), static function (array $hit): bool {
        return !empty($hit["exact"]);
    }));
    return count($exact) === 1 ? (string) $exact[0]["url"] : "";
}

// Umgezogene Seite: dauerhaft weiterleiten statt 404 - alte Links und Suchmaschinen-Treffer
// kommen so wieder an. Abschalten: add_filter("djs_404_redirect", "__return_empty_string").
add_action("template_redirect", static function (): void {
    if (!is_404() || is_admin() || !in_array($_SERVER["REQUEST_METHOD"] ?? "GET", ["GET", "HEAD"], true)) {
        return;
    }
    $target = (string) apply_filters("djs_404_redirect", djs_404_redirect_target());
    if ($target === "" || !wp_http_validate_url($target)) {
        return;
    }
    // nie auf die aufgerufene Adresse selbst
    $here = (string) parse_url(home_url("/"), PHP_URL_HOST) . (string) parse_url((string) ($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH);
    $there = (string) parse_url($target, PHP_URL_HOST) . (string) parse_url($target, PHP_URL_PATH);
    if (untrailingslashit($here) === untrailingslashit($there)) {
        return;
    }
    wp_redirect($target, 301, "DJS Wallstreet Pro");
    exit;
}, 20);

/**
 * Vorschlaege zu einem Suchbegriff, der nichts gefunden hat: dieselbe Suche wie bei 404 - sie
 * kennt auch die Tools der Schwesterseiten, die die Suche dieser Website nicht sieht.
 */
function djs_search_suggestions(?string $query = null, int $limit = 5): array {
    $query = sanitize_title_with_dashes(remove_accents((string) ($query ?? get_search_query(false))));
    return $query === "" ? [] : djs_404_suggestions($limit, "/" . $query . "/");
}

/** Die Trefferliste als Markup (404.php und die leere Suchseite). */
function djs_404_hits_html(array $suggestions, string $id = "error-404-hits"): string {
    if (!$suggestions) {
        return "";
    }
    $html = '<nav class="error-404__hits" aria-labelledby="' . esc_attr($id) . '"><h3 id="' . esc_attr($id) . '" class="error-404__hits-title">'
        . esc_html__("Perhaps you were looking for this:", "djs-wallstreet-pro") . "</h3><ul>";
    foreach ($suggestions as $hit) {
        $html .= '<li><a href="' . esc_url($hit["url"]) . '"><span class="material-icons" aria-hidden="true">' . esc_html($hit["icon"]) . "</span>"
            . '<span class="error-404__hit-title">' . esc_html($hit["title"]) . "</span>"
            . ($hit["site"] !== "" ? '<span class="error-404__hit-site">' . esc_html($hit["site"]) . "</span>" : "")
            . "</a></li>";
    }
    return $html . "</ul></nav>";
}
