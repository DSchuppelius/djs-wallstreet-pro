<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : agent-discovery.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer das Angebot an KI-Agenten, ohne WordPress: php tests/agent-discovery.test.php
 *   - Adressen: welche Anfrage welches Dokument meint, auch bei einer Website im Unterordner
 *   - llms.txt: Titel immer, Abschnitte nur mit Links, Text entschaerft, nur http(s)-Adressen
 *   - Anleitung: Kopf mit Name und Beschreibung, nur Schritte, fuer die es eine Adresse gibt
 *   - ARD-Manifest: Pflichtfelder, Kennung urn:air:<Domain>:<Name>, 2 bis 5 Beispielfragen
 *   - Werkzeuge: jedes Formular hat Name und Beschreibung, Namen sind eindeutig, nur die Suche
 *     sendet selbst ab; jedes Werkzeug aus agent-tools.json hat eine Umsetzung in agent.js
 *   - Die Formulare des Themes tragen die Attribute, die Einstellung hat eine Vorgabe
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

require $wurzel . "/functions/theme/class-agent-discovery.php";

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

/* ---------- Adressen ---------- */

check("Adresse: llms.txt", DJS_Agent_Discovery::route("/llms.txt", "/"), "llms");
check("Adresse: Manifest", DJS_Agent_Discovery::route("/.well-known/ard.json", "/"), "ard");
check("Adresse: Anleitung", DJS_Agent_Discovery::route("/.well-known/agent-skills/site-guide/SKILL.md", "/"), "skill");
check("Adresse: mit Schraegstrich am Ende nicht", DJS_Agent_Discovery::route("/llms.txt/", "/"), "");
check("Adresse: Startseite nicht", DJS_Agent_Discovery::route("/", "/"), "");
check("Adresse: tiefer nicht", DJS_Agent_Discovery::route("/blog/llms.txt", "/"), "");
check("Adresse: Website im Unterordner", DJS_Agent_Discovery::route("/seite/llms.txt", "/seite/"), "llms");
check("Adresse: Unterordner ohne Schraegstrich angegeben", DJS_Agent_Discovery::route("/seite/llms.txt", "/seite"), "llms");
check("Adresse: Unterordner, Anfrage an die Wurzel", DJS_Agent_Discovery::route("/llms.txt", "/seite/"), "");
check("Adresse: aehnlicher Ordnername", DJS_Agent_Discovery::route("/seite2/llms.txt", "/seite"), "");
check("Adresse: jedes Dokument hat einen Medientyp", array_values(array_diff(array_values(DJS_Agent_Discovery::ROUTES), array_keys(DJS_Agent_Discovery::CONTENT_TYPES))), []);

/* ---------- llms.txt ---------- */

check("llms: nur ein Name", DJS_Agent_Discovery::llms(["name" => "Beispiel"]), "# Beispiel\n");
check("llms: ohne alles", DJS_Agent_Discovery::llms([]), "# Website\n");
$llms = DJS_Agent_Discovery::llms([
    "name" => "Kanzlei <b>Muster</b> &amp; Partner",
    "summary" => "Steuerberatung\nin Berlin",
    "notes" => ["Language: de-DE", "  "],
    "sections" => [
        "Pages" => [["Über uns", "https://example.org/ueber-uns/", "Wer wir sind"], ["Kontakt", "https://example.org/kontakt/"], ["Kontakt", "https://example.org/kontakt/"]],
        "Leer" => [],
        "Kaputt" => [["Ohne Adresse", ""], ["", "https://example.org/"], ["Skript", "javascript:alert(1)"], ["Klammer", "https://example.org/a) boese"]],
    ],
]);
check("llms: vollstaendig", $llms, "# Kanzlei Muster & Partner\n\n> Steuerberatung in Berlin\n\n- Language: de-DE\n\n## Pages\n\n- [Über uns](https://example.org/ueber-uns/): Wer wir sind\n- [Kontakt](https://example.org/kontakt/)\n");
check("llms: genau eine Ueberschrift erster Ebene", preg_match_all('/^# /m', $llms), 1);
check("Zeile: Markdown entschaerft", DJS_Agent_Discovery::line("a [b](c) *d* _e_ `f`"), 'a \[b\](c) \*d\* \_e\_ \`f\`');
check("Link: Name mit Klammern", DJS_Agent_Discovery::link("A [neu]", "https://example.org/"), '- [A \[neu\]](https://example.org/)');

/* ---------- Anleitung ---------- */

check("Anleitung: Name aus der Domain", DJS_Agent_Discovery::skill_name("www.Beispiel-Seite.de"), "use-www-beispiel-seite-de");
check("Anleitung: Name ohne Domain", DJS_Agent_Discovery::skill_name(""), "use-website");
check("Anleitung: Name hoechstens 64 Zeichen", strlen(DJS_Agent_Discovery::skill_name(str_repeat("abc.", 30) . "de")) <= 64, true);
$skill = DJS_Agent_Discovery::skill([
    "name" => "Beispiel", "host" => "example.org", "summary" => "Ein \"Blog\"", "llms" => "https://example.org/llms.txt",
    "search_api" => "https://example.org/wp-json/wp/v2/search", "webmcp" => [["find_content", "Find posts."], ["", "leer"]],
]);
check("Anleitung: beginnt mit dem Kopf", strncmp($skill, "---\nname: use-example-org\ndescription: \"", 40), 0);
check("Anleitung: Beschreibung ist gueltiges JSON (und damit YAML)", is_string(json_decode((string) preg_replace('/^.*\ndescription: (.*?)\n---.*$/s', '$1', $skill))), true);
check("Anleitung: Schritte nur mit Adresse", [strpos($skill, "1. Start with the overview") !== false, strpos($skill, "2. Search posts and pages as JSON") !== false, strpos($skill, "feed") !== false, strpos($skill, "catalog") !== false], [true, true, false, false]);
check("Anleitung: Werkzeuge", [strpos($skill, "- `find_content`: Find posts.") !== false, strpos($skill, "- ``") !== false], [true, false]);
check("Anleitung: ohne Angaben", strpos(DJS_Agent_Discovery::skill([]), "# Using the website") !== false, true);

/* ---------- ARD-Manifest ---------- */

check("Kennung", DJS_Agent_Discovery::identifier("Example.org", "Site Guide"), "urn:air:example.org:site-guide");
check("Kennung: ohne Domain", DJS_Agent_Discovery::identifier("localhost", "site-guide"), "");
check("Kennung: IP-Adresse", DJS_Agent_Discovery::identifier("192.168.1.2", "site-guide"), "");
check("Kennung: ohne Name", DJS_Agent_Discovery::identifier("example.org", " "), "");
$gut = ["name" => "site-guide", "title" => "Guide", "type" => DJS_Agent_Discovery::SKILL_TYPE, "url" => "https://example.org/SKILL.md"];
check("Manifest: leer bleibt gueltig", DJS_Agent_Discovery::ard("example.org", []), ["specVersion" => "0.91", "entries" => []]);
check("Manifest: Fassung des Formats als Major.Minor (ARD 5.1)", (bool) preg_match('~^\d+\.\d+$~', DJS_Agent_Discovery::ard("example.org", [])["specVersion"]), true);
check("Manifest: Pflichtfelder", DJS_Agent_Discovery::ard("example.org", [$gut]), ["specVersion" => "0.91", "entries" => [[
    "identifier" => "urn:air:example.org:site-guide", "displayName" => "Guide", "type" => "application/agent-skills+md", "url" => "https://example.org/SKILL.md",
]]]);
$voll = DJS_Agent_Discovery::ard("example.org", [$gut + ["description" => "Text", "queries" => ["a", "b", "b", "", "c", "d", "e", "f"], "capabilities" => ["x", "x", "y"]]])["entries"][0];
check("Manifest: hoechstens fuenf Beispielfragen, jede einmal", $voll["representativeQueries"], ["a", "b", "c", "d", "e"]);
check("Manifest: Faehigkeiten, jede einmal", $voll["capabilities"], ["x", "y"]);
check("Manifest: eine Beispielfrage ist keine", isset(DJS_Agent_Discovery::ard("example.org", [$gut + ["queries" => ["a"]]])["entries"][0]["representativeQueries"]), false);
check("Manifest: nie url und data zugleich", isset($voll["data"]), false);
check("Manifest: unvollstaendige und doppelte Eintraege entfallen", count(DJS_Agent_Discovery::ard("example.org", [
    $gut, $gut, ["title" => ""] + $gut, ["type" => "kein medientyp"] + $gut, ["url" => "http://example.org/x"] + $gut, ["url" => ""] + $gut, ["name" => ""] + $gut,
])["entries"]), 1);
check("Manifest: ohne Domain keine Eintraege", DJS_Agent_Discovery::ard("localhost", [$gut]), ["specVersion" => "0.91", "entries" => []]);

/* ---------- Werkzeuge ---------- */

$definitionen = DJS_Agent_Discovery::definitions();
check("Werkzeuge: Formulare des Themes", array_keys($definitionen["forms"]), ["search", "comment", "contact"]);
$namen = array_merge(array_column($definitionen["forms"], "name"), array_keys($definitionen["tools"]));
check("Werkzeuge: Namen sind eindeutig", count($namen), count(array_unique($namen)));
check("Werkzeuge: Namen aus Kleinbuchstaben und Unterstrichen", array_values(array_filter($namen, static fn($name): bool => !preg_match('/^[a-z][a-z0-9_]{2,63}$/', (string) $name))), []);
check("Werkzeuge: nur die Suche sendet selbst ab", array_keys(array_filter($definitionen["forms"], static fn(array $form): bool => !empty($form["autosubmit"]))), ["search"]);
check("Formular: Suche", DJS_Agent_Discovery::form_attributes("search", "Mein  Blog"), [
    "toolname" => "search_site", "tooldescription" => "Search the posts and pages of Mein Blog. Opens the list of results.", "toolautosubmit" => true,
]);
check("Formular: Kommentar sendet der Mensch", array_keys(DJS_Agent_Discovery::form_attributes("comment", "")), ["toolname", "tooldescription"]);
check("Formular: ohne Name der Website", DJS_Agent_Discovery::form_attributes("contact", " ")["tooldescription"], "Fill in a message to the operator of this website. The visitor reviews the text and sends it.");
check("Formular: unbekannt", DJS_Agent_Discovery::form_attributes("newsletter", "Blog"), []);
foreach ($definitionen["forms"] as $form => $definition) {
    check("Formular $form: Name und Beschreibung, beide oder keines", [trim((string) $definition["name"]) !== "", substr_count((string) $definition["description"], "%s")], [true, 1]);
}
foreach ($definitionen["tools"] as $name => $tool) {
    check("Werkzeug $name: Beschreibung, Voraussetzung, Eingaben", [substr_count((string) $tool["description"], "%s"), in_array($tool["needs"], ["search", "tools", "llms"], true), $tool["inputSchema"]["type"] ?? ""], [1, true, "object"]);
    foreach ((array) $tool["inputSchema"]["properties"] as $feld => $eigenschaft) {
        check("Werkzeug $name: Feld $feld ist beschrieben", trim((string) ($eigenschaft["description"] ?? "")) !== "", true);
    }
}
$alle = DJS_Agent_Discovery::tools(["search" => "https://example.org/s", "tools" => "", "llms" => "https://example.org/llms.txt"], "Blog");
check("Werkzeuge: nur was die Website hat", array_keys($alle), ["find_content", "get_site_overview"]);
check("Werkzeuge: leere Eingaben bleiben in JSON ein Objekt", json_encode($alle["get_site_overview"]["inputSchema"]), '{"type":"object","properties":{}}');
check("Werkzeuge: ohne Adressen keines", DJS_Agent_Discovery::tools([], "Blog"), []);

$skript = $lies("assets/js/agent.js");
foreach (array_keys($definitionen["tools"]) as $name) {
    check("agent.js setzt $name um", (bool) preg_match('/^\s+' . preg_quote((string) $name, "/") . ': function \(/m', $skript), true);
}
preg_match_all('/^        ([a-z_]+): function \(tool, input, signal\)/m', $skript, $treffer);
check("agent.js: keine Umsetzung ohne Beschreibung", array_values(array_diff($treffer[1], array_keys($definitionen["tools"]))), []);
check("agent.js ist im Build", strpos($lies("package.json"), "assets/js/agent.js -c -m -o assets/dist/agent.min.js") !== false, true);

/* ---------- Einbindung im Theme ---------- */

foreach (["searchform.php" => "search", "template-parts/global/header/search-overlay.php" => "search", "template/contact-us.php" => "contact"] as $datei => $form) {
    check("$datei weist das Formular aus", strpos($lies($datei), 'djs_agent_form_attrs("' . $form . '")') !== false, true);
}
// Der Puffer darf vorher berichtigt werden (djs_gdpr_terms_label, form_names.php)
check("comments.php weist das Formular aus", (bool) preg_match('~djs_agent_form_html\((?:\w+\()*\(string\) ob_get_clean\(\)\)*, "comment"\)~', $lies("comments.php")), true);
foreach (array_keys($definitionen["fields"]) as $feld) {
    $gefunden = false;
    foreach (["searchform.php", "template-parts/global/header/search-overlay.php", "template/contact-us.php", "functions/theme/comment_guard.php"] as $datei) {
        $gefunden = $gefunden || strpos($lies($datei), 'djs_agent_field_attr("' . $feld . '")') !== false;
    }
    check("Feld $feld: Beschreibung steht in einem Formular", $gefunden, true);
}
check("Einstellung hat eine Vorgabe im Setup", (bool) preg_match('/"agent_discovery_enabled" => true,/', $lies("theme_setup_data.php")), true);
check("Einstellung steht im Customizer", strpos($lies("functions/customizer/childs/customizer-global.php"), '"agent_discovery_enabled"') !== false, true);
check("Datei wird geladen", strpos($lies("functions.php"), "'theme/agent_discovery'") !== false, true);

echo $failed === 0 ? "OK: $passed Faelle bestanden\n" : "$failed von " . ($failed + $passed) . " Faellen fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
