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
    $segments = array_values(array_filter(explode("/", mb_strtolower($path)), "strlen"));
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
 * Moegliche Ziele zur aufgerufenen Adresse, die besten zuerst.
 *
 * @return array<int, array{title: string, url: string, site: string, icon: string, score: int}>
 */
function djs_404_suggestions(int $limit = 5, ?string $uri = null): array {
    $words = djs_404_words($uri);
    if (!$words) {
        return [];
    }
    // Schwelle: mindestens ein Wort des letzten Abschnitts im Slug oder Titel (3 * 3), sonst
    // mindestens zwei schwaechere Treffer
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
                    "icon" => (string) ($tool["icon"] ?? "") ?: "calculate",
                    "score" => $score + 1, // bei Gleichstand vor Beitraegen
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
            $found[$url] = ["title" => $title, "url" => $url, "site" => "", "icon" => $post->post_type === "page" ? "description" : "article", "score" => $score];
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
