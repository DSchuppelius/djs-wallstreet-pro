<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : ai-training.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer den Vorbehalt gegen KI-Training und die Sperre der SEO-Werkzeuge, ohne WordPress:
 * php tests/ai-training.test.php
 *   - robots.txt: Signal in der Gruppe fuer alle, gemeinsames Zeichen, Crawler mit Namen; die Gruppen
 *     anderer Plugins bleiben, wie sie sind
 *   - Suche und KI-Suche stehen nie in der Liste
 *   - TDMRep: Adressen nur an der Wurzel, Pflichtfelder, <meta> maskiert
 *   - Einbindung: Einstellungen mit Vorgabe im Setup und im Customizer, Dateien werden geladen
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

require $wurzel . "/functions/theme/class-robots-txt.php";
require $wurzel . "/functions/theme/class-ai-training.php";

$failed = 0;
$passed = 0;
function check(string $name, $actual, $expected): void {
    global $failed, $passed;
    if ($actual === $expected) {
        $passed++;
        return;
    }
    $failed++;
    echo "FEHLER: $name\n  erwartet: " . var_export($expected, true) . "\n  erhalten: " . var_export($actual, true) . "\n";
}
$lies = static fn(string $datei): string => str_replace("\r\n", "\n", (string) file_get_contents($wurzel . "/" . $datei));

/**
 * Darf der Crawler die Adresse laden? Kleiner Leser nach RFC 9309: Gruppen mit gleichem Namen
 * zusammen, sonst "*", die laengste Regel gewinnt, bei Gleichstand Allow.
 */
function darf(string $robots, string $agent, string $path): bool {
    $groups = [];
    $names = [];
    $open = false;
    foreach (explode("\n", $robots) as $line) {
        $line = trim((string) preg_replace('/#.*$/', "", $line));
        if (!preg_match('/^([a-z-]+)\s*:\s*(.*)$/i', $line, $found)) {
            continue;
        }
        $field = strtolower($found[1]);
        if ($field === "user-agent") {
            $names = $open ? $names : [];
            $names[] = strtolower($found[2]);
            $open = true;
            continue;
        }
        $open = false;
        if ($field === "allow" || $field === "disallow") {
            foreach ($names as $name) {
                $groups[$name][] = [$field, $found[2]];
            }
        }
    }
    $best = -1;
    $allowed = true;
    foreach ($groups[strtolower($agent)] ?? $groups["*"] ?? [] as [$field, $rule]) {
        if ($rule !== "" && str_starts_with($path, $rule) && (strlen($rule) > $best || (strlen($rule) === $best && $field === "allow"))) {
            $best = strlen($rule);
            $allowed = $field === "allow";
        }
    }
    return $allowed;
}

/* ---------- Regeln einsetzen ---------- */

$wp = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n";
check("Einsetzen: direkt hinter der Gruppe", DJS_Robots_Txt::add($wp, ["X: 1"]), "User-agent: *\nX: 1\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n");
check("Einsetzen: nur in die erste Gruppe fuer alle", DJS_Robots_Txt::add("$wp\n$wp", ["X: 1"]), DJS_Robots_Txt::add($wp, ["X: 1"]) . "\n" . $wp);
check("Einsetzen: in jede Gruppe", substr_count(DJS_Robots_Txt::add("$wp\nUser-agent: Foo\nDisallow: /a/\n\n$wp", ["X: 1"], true), "X: 1"), 3);
check("Einsetzen: mehrere Namen bleiben eine Gruppe", DJS_Robots_Txt::add("User-agent: Foo\n\n# auch\nUser-agent: *\nDisallow: /a/\n", ["X: 1"]), "User-agent: Foo\n\n# auch\nUser-agent: *\nX: 1\nDisallow: /a/\n");
check("Einsetzen: Schreibweise und Kommentar", DJS_Robots_Txt::add("user-AGENT :  *  # alle\ndisallow: /a/", ["X: 1"]), "user-AGENT :  *  # alle\nX: 1\ndisallow: /a/");
check("Einsetzen: ohne Gruppe fuer alle kommt eine dazu", DJS_Robots_Txt::add("Sitemap: https://a.example/s.xml\n", ["X: 1"]), "Sitemap: https://a.example/s.xml\n\nUser-agent: *\nX: 1\n");
check("Einsetzen: jede Gruppe, keine fuer alle", DJS_Robots_Txt::add("User-agent: Foo\nDisallow:\n", ["X: 1"], true), "User-agent: Foo\nX: 1\nDisallow:\n\nUser-agent: *\nX: 1\n");
check("Einsetzen: leere Datei", DJS_Robots_Txt::add("", ["X: 1"]), "User-agent: *\nX: 1\n");
check("Einsetzen: Windows-Zeilenenden", DJS_Robots_Txt::add("User-agent: *\r\nDisallow: /a/\r\n", ["X: 1"]), "User-agent: *\nX: 1\nDisallow: /a/\n");
check("Einsetzen: ohne Regeln unveraendert", DJS_Robots_Txt::add($wp, []), $wp);

/* ---------- Crawler ---------- */

$data = json_decode($lies("functions/theme/ai-training-crawlers.json"), true);
$crawlers = DJS_Robots_Txt::names($data);
check("Crawler: alle Eintraege der Datenliste gelten", count($crawlers), count($data["crawlers"] ?? []));
check("Crawler: jeder mit Betreiber", array_filter($data["crawlers"], static fn(array $c): bool => ($c["operator"] ?? "") === ""), []);
check("Crawler: keine Zeilenumbrueche, Leerzeichen, Platzhalter", DJS_Robots_Txt::names(["crawlers" => ["Gut-Bot", "a\nDisallow: /", "*", "mit Leerzeichen", "", "gut-bot", ["name" => "Zwei"]]]), ["Gut-Bot", "Zwei"]);
check("Crawler: kaputte Daten", DJS_Robots_Txt::names(null), []);

/* ---------- robots.txt wie live: Sitemap oben, WordPress, Gruppe eines Plugins ---------- */

$live = "Sitemap: https://a.example/sitemap.xml\n" . $wp . "\n\nUser-agent: *\nDisallow: /wp-content/uploads/wpo/liste.json";
$robots = DJS_AI_Training::robots($live, $crawlers);
check("robots.txt: Signal genau einmal, in der ersten Gruppe", preg_match_all('/^Content-Signal: search=yes, ai-input=yes, ai-train=no$/m', $robots) . strpos($robots, "User-agent: *\nContent-Signal:"), "1" . strpos($live, "User-agent"));
check("robots.txt: gemeinsames Zeichen als eigene Gruppe", str_contains($robots, "\nUser-agent: __usage_ai-training\nDisallow: /\n"), true);
check("robots.txt: bisheriger Inhalt bleibt", array_values(array_diff(array_filter(explode("\n", $live)), explode("\n", $robots))), []);
check("robots.txt: Rechtsgrundlage steht dabei", str_contains($robots, "# under Article 4(3) of Directive (EU) 2019/790"), true);
check("robots.txt: Vorbehalt als Kommentar", preg_match_all('/^# /m', $robots), count(DJS_AI_Training::NOTE) + 1);
check("robots.txt: Zeichen auch ohne Liste", str_contains(DJS_AI_Training::robots($live, []), "User-agent: __usage_ai-training\nDisallow: /"), true);
foreach (["__usage_ai-training", "GPTBot", "ClaudeBot", "Google-Extended", "CCBot", "Bytespider", "meta-externalagent", "Applebot-Extended"] as $agent) {
    check("Training: $agent bleibt draussen", darf($robots, $agent, "/blog/"), false);
}
$suche = ["Googlebot", "Googlebot-Image", "Bingbot", "Applebot", "DuckDuckBot", "YandexBot", "OAI-SearchBot", "ChatGPT-User", "Claude-SearchBot", "Claude-User", "PerplexityBot", "Perplexity-User", "MistralAI-Index", "MistralAI-User", "Amzn-SearchBot", "facebookexternalhit", "WhatsApp"];
foreach ($suche as $agent) {
    check("Suche: $agent darf", darf($robots, $agent, "/blog/"), true);
    check("Suche: $agent steht nicht in der Liste", in_array(strtolower($agent), array_map("strtolower", $crawlers), true), false);
    check("Suche: $agent haelt sich an die Regeln fuer alle", darf($robots, $agent, "/wp-content/uploads/wpo/liste.json"), false);
}

/* ---------- SEO-Werkzeuge ---------- */

$seo = json_decode($lies("functions/theme/seo-crawlers.json"), true);
$werkzeuge = DJS_Robots_Txt::names($seo);
check("SEO: alle Eintraege der Datenliste gelten", count($werkzeuge), count($seo["crawlers"] ?? []));
check("SEO: niemand steht in beiden Listen", array_values(array_intersect(array_map("strtolower", $werkzeuge), array_map("strtolower", $crawlers))), []);
$beide = DJS_Robots_Txt::refuse($robots, "Crawlers of SEO tools", $werkzeuge);
foreach (["SemrushBot", "SemrushBot-BA", "SiteAuditBot", "SERankingBacklinksBot"] as $agent) {
    check("SEO: $agent durfte bisher", darf($robots, $agent, "/blog/"), true);
    check("SEO: $agent bleibt draussen", darf($beide, $agent, "/blog/"), false);
}
foreach ($suche as $agent) {
    check("SEO: $agent darf weiterhin", darf($beide, $agent, "/blog/"), true);
}
check("SEO: KI-Training bleibt verboten", darf($beide, "GPTBot", "/") || darf($beide, "__usage_ai-training", "/"), false);
check("SEO: ohne Namen keine leere Gruppe", DJS_Robots_Txt::refuse($robots, "x", []), $robots);

/* ---------- TDMRep ---------- */

check("Adresse: Regeln", DJS_AI_Training::route("/.well-known/tdmrep.json", "/"), "rules");
check("Adresse: Bedingungen, leerer Pfad ist die Wurzel", DJS_AI_Training::route("/tdm-policy.json", ""), "policy");
check("Adresse: Website im Unterordner nicht", DJS_AI_Training::route("/.well-known/tdmrep.json", "/seite/"), "");
check("Adresse: andere nicht", DJS_AI_Training::route("/.well-known/", "/") . DJS_AI_Training::route("/", "/") . DJS_AI_Training::route("/en/tdm-policy.json", "/"), "");
check("Regeln: Pflichtfelder", DJS_AI_Training::rules(""), [["location" => "/", "tdm-reservation" => 1]]);
check("Regeln: mit Bedingungen", DJS_AI_Training::rules("https://a.example/tdm-policy.json")[0]["tdm-policy"] ?? "", "https://a.example/tdm-policy.json");
$policy = DJS_AI_Training::policy("https://a.example/tdm-policy.json", "https://a.example/", "A & B", "");
check("Bedingungen: nur mit Zustimmung", $policy["permission"][0]["duty"], [["action" => "obtainConsent"]]);
check("Bedingungen: ohne Kontaktseite die Startseite", $policy["assigner"]["vcard:hasURL"], "https://a.example/");
check("Meta: ohne Bedingungen", DJS_AI_Training::meta(""), "<meta name=\"tdm-reservation\" content=\"1\">\n");
check("Meta: Adresse maskiert", str_contains(DJS_AI_Training::meta('https://a.example/"><script>'), "<script>"), false);

/* ---------- Einbindung ---------- */

check("Datei wird geladen", str_contains($lies("functions.php"), "'theme/ai_training'"), true);
check("Vorgabe im Setup: an", str_contains($lies("theme_setup_data.php"), '"ai_training_refused" => true,'), true);
check("SEO: Datei, Vorgabe, Customizer", [str_contains($lies("functions.php"), "'theme/seo_crawlers'"), str_contains($lies("theme_setup_data.php"), '"seo_crawlers_refused" => true,'), str_contains($lies("functions/customizer/childs/customizer-global.php"), '"seo_crawlers_refused", [')], [true, true, true]);
check("Customizer: Einstellung", str_contains($lies("functions/customizer/childs/customizer-global.php"), '"ai_training_refused", ['), true);

echo $failed === 0 ? "OK: $passed Faelle bestanden\n" : "$failed von " . ($failed + $passed) . " Faellen fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
