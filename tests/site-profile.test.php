<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : site-profile.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer das Profil der Website (Unternehmen oder Person), ohne WordPress: php tests/site-profile.test.php
 *   - Arten: die Datei ist lesbar, jede Art hat eine Bezeichnung im Customizer und umgekehrt
 *   - Strukturierte Daten: nur was angegeben ist; Gruendung und Gruender nur beim Unternehmen,
 *     Berufsbezeichnung nur bei der Person; ohne Art oder Name gar nichts
 *   - Eingaben: Adressen (nur http/https, jede einmal), Datum, Text ohne HTML und gekuerzt
 *   - Jedes Feld des Profils hat eine Einstellung mit Vorgabe im Theme-Setup, jede Einstellung
 *     site_profile_* ist im Customizer angemeldet
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

function __($text, $domain = "") { return $text; }
function esc_html__($text, $domain = "") { return $text; }
function esc_html($text) { return $text; }
function add_action(...$args): bool { return true; }
function djs_register_customizer(string $class): void {}
abstract class DJS_Theme_Customizer {}

require $wurzel . "/functions/theme/class-site-profile.php";
require $wurzel . "/functions/customizer/childs/customizer-profile.php";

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

/* ---------- Arten ---------- */

$types = DJS_Site_Profile::types();
check("Arten: Person und Organisation sind dabei", [isset($types["Person"]), isset($types["Organization"])], [true, true]);
check("Arten: Person ist ein Mensch", DJS_Site_Profile::kind("Person"), "person");
check("Arten: Steuerberatung ist ein Unternehmen", DJS_Site_Profile::kind("AccountingService"), "organization");
check("Arten: unbekannt", DJS_Site_Profile::kind("Thing"), "");
check("Arten: leer", DJS_Site_Profile::kind(""), "");
$labels = djs_site_profile_type_labels();
check("Arten: jede hat eine Bezeichnung im Customizer", array_values(array_diff(array_keys($types), array_keys($labels))), []);
check("Arten: keine Bezeichnung ohne Art", array_values(array_diff(array_keys($labels), array_keys($types))), []);
check("Arten: keine leere Bezeichnung", array_filter($labels, static fn($label): bool => trim((string) $label) === ""), []);

/* ---------- Strukturierte Daten ---------- */

$kanzlei = [
    "type" => "AccountingService",
    "name" => " Steuerbüro Muster ",
    "alternate_name" => "Muster & Partner",
    "job_title" => "Steuerberater",
    "text" => "<p>Seit <strong>2000</strong> für kleine Unternehmen da.</p><p>Persönlich erreichbar.</p>",
    "url" => "https://example.org/",
    "image" => "https://example.org/bild.jpg",
    "logo" => "https://example.org/logo.png",
    "telephone" => "030 123 45 67",
    "email" => "kanzlei@example.org",
    "street" => "Musterstraße 1",
    "postal_code" => "12345",
    "city" => "Berlin",
    "region" => "Berlin",
    "country" => "DE",
    "founding_date" => "2000",
    "founder" => "Erika Muster",
    "same_as" => "https://www.linkedin.com/company/muster\nhttps://www.xing.com/pages/muster",
];
check("Unternehmen: alle Angaben", DJS_Site_Profile::schema($kanzlei), [
    "@type" => "AccountingService",
    "@id" => "https://example.org/#profile",
    "name" => "Steuerbüro Muster",
    "alternateName" => "Muster & Partner",
    "description" => "Seit 2000 für kleine Unternehmen da. Persönlich erreichbar.",
    "url" => "https://example.org/",
    "image" => "https://example.org/bild.jpg",
    "logo" => "https://example.org/logo.png",
    "telephone" => "030 123 45 67",
    "email" => "kanzlei@example.org",
    "address" => ["@type" => "PostalAddress", "streetAddress" => "Musterstraße 1", "postalCode" => "12345", "addressLocality" => "Berlin", "addressRegion" => "Berlin", "addressCountry" => "DE"],
    "foundingDate" => "2000",
    "founder" => ["@type" => "Person", "name" => "Erika Muster"],
    "sameAs" => ["https://www.linkedin.com/company/muster", "https://www.xing.com/pages/muster"],
]);

$person = DJS_Site_Profile::schema(["type" => "Person"] + $kanzlei);
check("Person: Berufsbezeichnung ja", $person["jobTitle"] ?? null, "Steuerberater");
check("Person: kein Logo, keine Gruendung, kein Gruender", [isset($person["logo"]), isset($person["foundingDate"]), isset($person["founder"])], [false, false, false]);
check("Unternehmen: keine Berufsbezeichnung", isset(DJS_Site_Profile::schema($kanzlei)["jobTitle"]), false);

check("Nur Art und Name: sonst nichts", DJS_Site_Profile::schema(["type" => "Organization", "name" => "Muster GmbH"]), ["@type" => "Organization", "name" => "Muster GmbH"]);
check("Ohne Art: nichts", DJS_Site_Profile::schema(["type" => "", "name" => "Muster GmbH"]), []);
check("Unbekannte Art: nichts", DJS_Site_Profile::schema(["type" => "Thing", "name" => "Muster GmbH"]), []);
check("Ohne Name: nichts", DJS_Site_Profile::schema(["type" => "Organization", "name" => "  "]), []);
check("Nur der Ort: Anschrift mit dem, was da ist", DJS_Site_Profile::schema(["type" => "Organization", "name" => "M", "city" => "Potsdam"])["address"] ?? null, ["@type" => "PostalAddress", "addressLocality" => "Potsdam"]);
check("Nur die Postleitzahl: keine Anschrift", isset(DJS_Site_Profile::schema(["type" => "Organization", "name" => "M", "postal_code" => "14467"])["address"]), false);
check("HTML im Namen entfernt", DJS_Site_Profile::schema(["type" => "Organization", "name" => "<b>Muster</b><script>x</script>"])["name"] ?? null, "Musterx");
check("Bild ohne http(s) entfaellt", isset(DJS_Site_Profile::schema(["type" => "Organization", "name" => "M", "image" => "javascript:alert(1)"])["image"]), false);
check("Ungueltiges Gruendungsdatum entfaellt", isset(DJS_Site_Profile::schema(["type" => "Organization", "name" => "M", "founding_date" => "im Jahr 2000"])["foundingDate"]), false);

/* ---------- Eingaben ---------- */

check("Adressen: je Zeile, doppelte und fremde entfernt", DJS_Site_Profile::urls("https://a.example/x\n  https://b.example \nhttps://a.example/x\nftp://c.example\nkein-link\njavascript:alert(1)"), ["https://a.example/x", "https://b.example"]);
check("Adressen: auch als Liste", DJS_Site_Profile::urls(["https://a.example", 7, "http://b.example"]), ["https://a.example", "http://b.example"]);
check("Adressen: mit Anfuehrungszeichen abgelehnt", DJS_Site_Profile::urls('https://a.example/"onload="x'), []);
check("Datum: Jahr", DJS_Site_Profile::date(" 2000 "), "2000");
check("Datum: Jahr und Monat", DJS_Site_Profile::date("2000-04"), "2000-04");
check("Datum: Tag", DJS_Site_Profile::date("2000-04-01"), "2000-04-01");
check("Datum: unmoeglicher Tag", DJS_Site_Profile::date("2000-02-31"), "");
check("Datum: deutsch geschrieben", DJS_Site_Profile::date("01.04.2000"), "");
check("Text: ohne HTML, Absaetze mit Leerzeichen", DJS_Site_Profile::plain("<p>Eins.</p><p>Zwei &amp; drei.<br>Vier.</p>"), "Eins. Zwei & drei. Vier.");
$long = DJS_Site_Profile::plain(str_repeat("Wort ", 100), 50);
check("Text: gekuerzt am Wortende mit Auslassungszeichen", [mb_strlen($long) <= 50, str_ends_with($long, "Wort…")], [true, true]);
check("Text: kurz bleibt ganz", DJS_Site_Profile::plain("Kurz.", 50), "Kurz.");
check("Beschreibung der strukturierten Daten hoechstens 300 Zeichen", mb_strlen(DJS_Site_Profile::schema(["type" => "Organization", "name" => "M", "text" => str_repeat("Wort ", 200)])["description"]) <= 300, true);

/* ---------- Einstellungen ---------- */

$glue = (string) file_get_contents($wurzel . "/functions/theme/site_profile.php");
preg_match('/const DJS_SITE_PROFILE_OPTIONS = \[(.*?)\];/s', $glue, $m);
preg_match_all('/"([a-z_]+)"\s*=>\s*"(site_profile_[a-z_]+)"/', $m[1] ?? "", $pairs, PREG_SET_ORDER);
$options = array_column($pairs, 2, 1);
$from_site = ["url", "logo"]; // kommen aus der Website, nicht aus einer Einstellung
check("Jedes Feld des Profils hat eine Einstellung", array_values(array_diff(array_keys(DJS_Site_Profile::FIELDS), array_keys($options), $from_site)), []);
check("Keine Einstellung ohne Feld", array_values(array_diff(array_keys($options), array_keys(DJS_Site_Profile::FIELDS))), []);

$setup = (string) file_get_contents($wurzel . "/theme_setup_data.php");
preg_match_all('/"(site_profile_[a-z_]+)"\s*=>/', $setup, $in_setup);
$customizer = (string) file_get_contents($wurzel . "/functions/customizer/childs/customizer-profile.php");
preg_match_all('/"(site_profile_[a-z_]+)"|\[(site_profile_[a-z_]+)\]/', $customizer, $in_customizer);
$registered = array_values(array_unique(array_filter(array_merge($in_customizer[1], $in_customizer[2]))));
check("Jede Einstellung des Profils hat eine Vorgabe im Setup", array_values(array_diff(array_values($options), $in_setup[1])), []);
check("Jede Vorgabe site_profile_* ist im Customizer angemeldet", array_values(array_diff($in_setup[1], $registered)), []);
check("Jede im Customizer angemeldete hat eine Vorgabe", array_values(array_diff($registered, $in_setup[1])), []);

$template = (string) file_get_contents($wurzel . "/template-parts/index/selector.php");
check("Die Startseite kennt den Abschnitt profile", (bool) preg_match('~\$sections = \[[^\]]*"profile"~', $template), true);

echo "$passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
