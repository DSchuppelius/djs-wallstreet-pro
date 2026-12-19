<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : related-headline.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests ohne WordPress: php tests/related-headline.test.php
 *   - Filter jetpack_relatedposts_filter_headline (functions/content/content.php): Die Ueberschrift
 *     der "Aehnlichen Beitraege" ist ein Abschnitt der Seite wie "Mehr aus ..." und steht deshalb auf
 *     Ebene 2 - die des Themes (Jetpack ohne Ueberschrift) wie Jetpacks eigene. Was ein anderer
 *     Filter gebaut hat, bleibt.
 *   - Filter jetpack_relatedposts_filter_enabled_for_request: Der Block fehlt, wo die Seite eines Eintrags
 *     selbst weitere nennt ("Mehr zu ..."), sonst bleibt Jetpacks Entscheidung.
 *   - Die Stile haengen an der Klasse, nicht am Tag (src/css/plugins.css).
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");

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

// WordPress, so weit content.php beim Laden und der Filter es brauchen
$filters = [];
function add_filter($hook, $callback, $priority = 10, $args = 1) { global $filters; $filters[$hook][] = $callback; }
function add_action($hook, $callback, $priority = 10, $args = 1) {}
function __($text, $domain = "") { return ["Similar tools" => "Ähnliche Tools", "Similar posts" => "Ähnliche Beiträge"][$text] ?? $text; }
function esc_html($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8", false); }
$is_tool = false;
function djs_is_tool_single(): bool { global $is_tool; return $is_tool; }
$related = false; // nennt die Seite des Eintrags selbst weitere?
$similar = "";  // Beitragstyp mit eigenem Verzeichnis (DJS_Catalog_Pages): seine Ueberschrift
function djs_catalog_single(): ?object {
    global $similar;
    return $similar === "" ? null : new class ($similar) {
        public function __construct(private string $similar) {
        }
        public function similar(): string {
            return $this->similar;
        }
        public function shows_related(): bool {
            return $GLOBALS["related"];
        }
    };
}

require __DIR__ . "/../functions/content/content.php";

check("ein Filter fuer die Ueberschrift", count($filters["jetpack_relatedposts_filter_headline"] ?? []), 1);
$headline = $filters["jetpack_relatedposts_filter_headline"][0];

// Jetpack ohne Ueberschrift: das Theme setzt eine
check("Beitrag", $headline(""), '<h2 class="jp-relatedposts-headline"><em>Ähnliche Beiträge</em></h2>');
check("nur Leerraum zaehlt als keine", $headline("  \n"), '<h2 class="jp-relatedposts-headline"><em>Ähnliche Beiträge</em></h2>');
$is_tool = true;
check("Tool", $headline(""), '<h2 class="jp-relatedposts-headline"><em>Ähnliche Tools</em></h2>');
$is_tool = false;
$similar = "Ähnliche Ratgeber";
check("Beitragstyp mit eigenem Verzeichnis", $headline(""), '<h2 class="jp-relatedposts-headline"><em>Ähnliche Ratgeber</em></h2>');
$similar = "";

// Jetpacks eigene Ueberschrift (eingeschaltet, Markup aus get_headline())
check("Jetpacks Ueberschrift wird h2", $headline('<h3 class="jp-relatedposts-headline"><em>Verwandt &amp; mehr</em></h3>'), '<h2 class="jp-relatedposts-headline"><em>Verwandt &amp; mehr</em></h2>');
check("mit Leerraum drumherum", $headline("\n\t<h3 class=\"jp-relatedposts-headline\"><em>Mehr</em></h3>\n"), "\n\t<h2 class=\"jp-relatedposts-headline\"><em>Mehr</em></h2>\n");
// Anderer Filter (jetpack_sharing_headline_html) - bleibt
foreach ([
    "eigenes Markup" => '<p class="eigene">Mehr</p>',
    "h3 ohne die Klasse" => "<h3>Mehr</h3>",
    "zwei Ueberschriften" => '<h3 class="jp-relatedposts-headline">A</h3><h3>B</h3>x',
    "zwei Ueberschriften am Ende" => '<h3 class="jp-relatedposts-headline">A</h3><h3>B</h3>',
] as $name => $html) {
    check("bleibt: $name", $headline($html), $html);
}

// Doppelt: Die Seite eines Eintrags nennt selbst weitere
check("ein Filter fuer den Block", count($filters["jetpack_relatedposts_filter_enabled_for_request"] ?? []), 1);
$enabled = $filters["jetpack_relatedposts_filter_enabled_for_request"][0];
check("Beitrag: wie Jetpack entscheidet", [$enabled(true), $enabled(false)], [true, false]);
$similar = "Ähnliche Einträge";
check("Eintrag ohne eigene Liste: der Block bleibt", $enabled(true), true);
$related = true;
check("Eintrag mit eigener Liste: kein Block", [$enabled(true), $enabled(false)], [false, false]);
$similar = "";

// Stile nach der Klasse
$css = (string) file_get_contents(__DIR__ . "/../src/css/plugins.css");
check("kein Stil fragt nach h3.jp-relatedposts-headline", preg_match('~\bh[1-6]\.jp-relatedposts-headline~', $css), 0);
check("Stil der Ueberschrift nach der Klasse", (bool) preg_match('~#jp-relatedposts\.jp-relatedposts \.jp-relatedposts-headline \{~', $css), true);

echo "related-headline: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
