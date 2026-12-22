<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : crawler-trap.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Falle und die Regeln des Servers, ohne WordPress: php tests/crawler-trap.test.php
 *   - robots.txt verbietet die Falle in jeder Gruppe, auch in denen anderer Plugins
 *   - Der Link kommt erst nach der Frist und nur, solange die robots.txt von WordPress kommt
 *   - Filter fuer fail2ban (server/): treffen Falle und Seiten, nicht Bilder, Skripte, Verwaltung
 *   - Theme und Filter nennen dieselbe Adresse; die .htaccess sperrt die Ordner der Entwicklung
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

require $wurzel . "/functions/theme/class-robots-txt.php";
require $wurzel . "/functions/theme/class-crawler-trap.php";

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

/* ---------- Adresse und robots.txt ---------- */

foreach (["/djs-index/", "/djs-index", "/djs-index/ab12/", "/djs-index/ab12/tiefer"] as $path) {
    check("Falle: $path", DJS_Crawler_Trap::route($path, "/"), true);
}
foreach (["/", "/djs-indexierung/", "/blog/djs-index/", "/robots.txt"] as $path) {
    check("Keine Falle: $path", DJS_Crawler_Trap::route($path, "/"), false);
}
check("Keine Falle: Website im Unterordner", DJS_Crawler_Trap::route("/djs-index/", "/seite/"), false);

$robots = DJS_Crawler_Trap::robots("User-agent: *\nDisallow: /wp-admin/\n\nUser-agent: Foo\nDisallow:\n\nUser-agent: *\nDisallow: /x/\n");
check("robots.txt: Verbot in jeder Gruppe", substr_count($robots, "Disallow: /djs-index/"), 3);
check("robots.txt: Verbot auch ohne Gruppe", DJS_Crawler_Trap::robots(""), "User-agent: *\nDisallow: /djs-index/\n");

/* ---------- Frist ---------- */

$tag = 86400;
$jetzt = 1_800_000_000;
check("Stand: erster Abruf", DJS_Crawler_Trap::seen(false, $jetzt), ["first" => $jetzt, "last" => $jetzt]);
check("Stand: am selben Tag nichts zu speichern", DJS_Crawler_Trap::seen(["first" => $jetzt - 100, "last" => $jetzt - 100], $jetzt), null);
check("Stand: naechster Tag", DJS_Crawler_Trap::seen(["first" => $jetzt - 3 * $tag, "last" => $jetzt - 2 * $tag], $jetzt), ["first" => $jetzt - 3 * $tag, "last" => $jetzt]);
check("Stand: nach langer Luecke von vorn", DJS_Crawler_Trap::seen(["first" => $jetzt - 90 * $tag, "last" => $jetzt - 31 * $tag], $jetzt), ["first" => $jetzt, "last" => $jetzt]);
check("Stand: Zeit in der Zukunft von vorn", DJS_Crawler_Trap::seen(["first" => $jetzt + $tag, "last" => $jetzt + $tag], $jetzt), ["first" => $jetzt, "last" => $jetzt]);
check("Link: noch nie abgerufen", DJS_Crawler_Trap::announced(false, $jetzt), false);
check("Link: nach einem Tag noch nicht", DJS_Crawler_Trap::announced(["first" => $jetzt - $tag, "last" => $jetzt], $jetzt), false);
check("Link: nach zwei Tagen", DJS_Crawler_Trap::announced(["first" => $jetzt - 2 * $tag, "last" => $jetzt - $tag], $jetzt), true);
check("Link: robots.txt kommt nicht mehr von WordPress", DJS_Crawler_Trap::announced(["first" => $jetzt - 90 * $tag, "last" => $jetzt - 31 * $tag], $jetzt), false);

$link = DJS_Crawler_Trap::link("AB12cd34\"><x>efghij");
check("Link: unsichtbar, nofollow, Schluessel nur aus a-z und 0-9", $link, "<div hidden><a href=\"/djs-index/ab12cd34xe/\" rel=\"nofollow\">Index</a></div>\n");
check("Link: fuehrt in die Falle", DJS_Crawler_Trap::route("/djs-index/ab12cd34xe/", "/"), true);

/* ---------- Filter fuer fail2ban ---------- */

/** Der Ausdruck eines Filters als PCRE: Platzhalter einsetzen, <ADDR> wird zur Adresse */
$filter = static function (string $name) use ($lies): string {
    preg_match_all('/^(\w+)\s*=[ ]?(.*)$/m', $lies("server/fail2ban/filter.d/$name.conf"), $found, PREG_SET_ORDER);
    $values = array_column($found, 2, 1);
    $regex = preg_replace_callback('/%\((\w+)\)s/', static fn(array $m): string => trim($values[$m[1]] ?? "FEHLT"), $values["failregex"] ?? "");
    return "\x01" . str_replace("<ADDR>", "(?<adresse>[0-9a-fA-F.:]+)", $regex) . "\x01"; // Trennzeichen, das in keinem Filter steht
};
/** Eine Zeile aus dem Protokoll; fail2ban schneidet das Datum vor dem Vergleich heraus */
$zeile = static fn(string $anfrage, int $code = 200, string $host = "", string $nutzer = "-"): string =>
    $host . "203.0.113.5 - $nutzer [] \"$anfrage\" $code 5123 \"https://a.example/djs-index/x/\" \"Mozilla/5.0 \\\"GET /djs-index/ HTTP/1.1\\\"\"";

$falle = $filter("djs-crawler-trap");
foreach (["GET /djs-index/ab12/ HTTP/1.1", "GET /djs-index HTTP/2.0", "HEAD /djs-index/x/?a=1 HTTP/1.1", "GET /djs-index?x=1 HTTP/1.1"] as $anfrage) {
    check("Filter Falle trifft: $anfrage", preg_match($falle, $zeile($anfrage, 403)), 1);
}
check("Filter Falle: Name der Website davor", preg_match($falle, $zeile("GET /djs-index/a/ HTTP/1.1", 403, "a.example:443 ")), 1);
check("Filter Falle: Adresse des Besuchers", preg_match($falle, $zeile("GET /djs-index/a/ HTTP/1.1", 403, "", "max muster"), $found) ? $found["adresse"] : "", "203.0.113.5");
check("Filter Falle: IPv6", preg_match($falle, '2001:db8::7 - - [] "GET /djs-index/a/ HTTP/1.1" 403 1 "-" "-"', $found) ? $found["adresse"] : "", "2001:db8::7");
foreach (["GET /djs-indexierung/ HTTP/1.1", "GET /blog/djs-index/ HTTP/1.1", "GET /?u=/djs-index/ HTTP/1.1", "GET / HTTP/1.1"] as $anfrage) {
    check("Filter Falle trifft nicht: $anfrage", preg_match($falle, $zeile($anfrage)), 0);
}
check("Filter Falle: Adresse aus dem Theme", str_contains($falle, rtrim(DJS_Crawler_Trap::PATH, "/")), true);

$seiten = $filter("djs-page-flood");
foreach (["GET / HTTP/1.1", "GET /blog/ HTTP/2.0", "GET /en/blog/ HTTP/1.1", "GET /seite.html HTTP/1.1", "GET /index.php?p=12 HTTP/1.1", "GET /foo.php/bar HTTP/1.1", "GET /?s=wp-content HTTP/1.1", "GET /tools/version-1.2-erklaert/ HTTP/1.1", "GET /tools/x/?datei=bild.png&y=1 HTTP/1.1", "GET /feed/ HTTP/1.1", "GET /loesungen/wp-config-php-bearbeiten/ HTTP/1.1", "GET /?s=/.env HTTP/1.1", "POST /kontakt/ HTTP/1.1"] as $anfrage) {
    check("Filter Seiten zaehlt: $anfrage", preg_match($seiten, $zeile($anfrage)), 1);
}
check("Filter Seiten zaehlt auch Fehler", preg_match($seiten, $zeile("GET /x/ HTTP/1.1", 404)) . preg_match($seiten, $zeile("GET /x/ HTTP/1.1", 503)), "11");
check("Filter Seiten: Name der Website davor", preg_match($seiten, $zeile("GET /blog/ HTTP/1.1", 200, "a.example:443 ")), 1);
foreach (["GET /wp-content/uploads/a.jpg HTTP/1.1", "GET /wp-json/djs/v1/media HTTP/1.1", "GET /en/wp-json/djs/v1/media HTTP/1.1", "POST /wp-admin/admin-ajax.php HTTP/1.1", "GET /wp-login.php HTTP/1.1", "GET /favicon.ico HTTP/1.1", "GET /robots.txt HTTP/1.1", "GET /sitemap.xml HTTP/1.1", "GET /.well-known/security.txt HTTP/1.1", "GET /wp-includes/js/x.js?ver=1.2 HTTP/1.1", "GET /bild.webp?x=1 HTTP/1.1", "GET /.env HTTP/1.1", "GET /.env.production HTTP/1.1", "GET /shop/.git/config HTTP/1.1", "GET /.aws/credentials HTTP/1.1", "GET /wp-config.php~ HTTP/1.1", "GET /wp-config.php.save HTTP/1.1", "GET /alt/.wp-config.php.swp HTTP/1.1", "POST /wp-cron.php?doing_wp_cron=1.2 HTTP/1.1", "OPTIONS / HTTP/1.1"] as $anfrage) {
    check("Filter Seiten zaehlt nicht: $anfrage", preg_match($seiten, $zeile($anfrage)), 0);
}
check("Filter Seiten: Weiterleitung und unveraendert nicht", preg_match($seiten, $zeile("GET /x/ HTTP/1.1", 301)) . preg_match($seiten, $zeile("GET /x/ HTTP/1.1", 304)), "00");

/* ---------- Jails, Suchmaschinen, .htaccess ---------- */

$jails = $lies("server/fail2ban/jail.d/djs-wordpress.conf");
preg_match_all('/^filter\s*=\s*(\S+)$/m', $jails, $found);
check("Jails: jeder Filter ist da", array_filter($found[1], static fn(string $name): bool => !is_file("$wurzel/server/fail2ban/filter.d/$name.conf")), []);
check("Jails: Vorgabe ist Zuschauen", preg_match('/^djs_action =\s*$/m', $jails), 1);
check("Jails: Suchmaschinen sind ueberall ausgenommen", substr_count($jails, "ignorecommand = %(djs_ignorecommand)s"), count($found[1]));
$bekannt = json_decode($lies("server/known-crawlers.json"), true)["crawlers"] ?? [];
check("Suchmaschinen: nur https", array_filter($bekannt, static fn(array $c): bool => !str_starts_with($c["url"] ?? "", "https://")), []);
check("Suchmaschinen: jede einmal", count(array_unique(array_column($bekannt, "name"))), count($bekannt));

preg_match_all('/^\s*RedirectMatch 404 "([^"]+)"/m', $lies(".htaccess"), $found);
$gesperrt = static fn(string $path): bool => (bool) array_filter($found[1], static fn(string $regex): bool => (bool) preg_match("~$regex~", $path));
foreach ([".git/HEAD", ".git/config", ".gitignore", ".github/workflows/x.yml", "tests/a.test.php", "tools/check.mjs", "server/install.sh", "vendor/bin/phpstan", "node_modules/a.js", ".venv/bin/python", "composer.json", "composer.lock", "package.json", "package-lock.json", "phpstan.neon.dist"] as $path) {
    check(".htaccess sperrt: $path", $gesperrt("/wp-content/themes/djs-wallstreet-pro/$path"), true);
}
foreach (["style.css", "assets/dist/css/style.min.css", "assets/js/tools.js", "assets/images/server/a.png", "screenshot.png", "languages/de_DE.json", "assets/tests/x.png"] as $path) {
    check(".htaccess laesst durch: $path", $gesperrt("/tools/wp/wp-content/themes/djs-wallstreet-pro/$path"), false);
}

check("Datei wird geladen", str_contains($lies("functions.php"), "'theme/crawler_trap'"), true);
$prioritaet = static fn(string $datei): string => preg_match('/add_filter\("robots_txt".*?\n\}, ([^)]+)\);/s', $lies($datei), $found) ? $found[1] : "";
check("robots.txt: nach allen Plugins, die Falle vor dem Vorbehalt", [$prioritaet("functions/theme/crawler_trap.php"), $prioritaet("functions/theme/ai_training.php")], ["PHP_INT_MAX - 1", "PHP_INT_MAX"]);
check("Vorgabe im Setup: an", str_contains($lies("theme_setup_data.php"), '"crawler_trap_enabled" => true,'), true);
check("Customizer: Einstellung", str_contains($lies("functions/customizer/childs/customizer-global.php"), '"crawler_trap_enabled", ['), true);

echo $failed === 0 ? "OK: $passed Faelle bestanden\n" : "$failed von " . ($failed + $passed) . " Faellen fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
