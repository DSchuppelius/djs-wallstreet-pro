<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : security-txt.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer security.txt (RFC 9116), ohne WordPress: php tests/security-txt.test.php
 *   - Adressen: /.well-known/security.txt, /security.txt leitet weiter, nur an der Wurzel des Hosts
 *   - Kontakte: E-Mail (mit und ohne mailto:), https, tel:; kein http, keine Anmeldedaten, nichts
 *     mit Leerzeichen oder spitzen Klammern; mehrere getrennt, jeder einmal
 *   - Sprachen aus WordPress-Sprachen, Ablaufdatum unter einem Jahr, ruht auf dem Tag
 *   - Text: Pflichtfelder, Reihenfolge, keine Zeilenumbrueche in Werten, ohne Kontakt keine Datei
 *   - Einbindung: Einstellungen mit Vorgabe im Setup und im Customizer, Datei wird geladen
 *   - Mit nachgebildetem WordPress: Kontaktkette je Website, im Netzwerk Rueckfall auf die
 *     Hauptseite (danach wieder die eigene Website, auch nach einem Fehler), keine Rateweiterleitung
 *     unter /.well-known/
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

require $wurzel . "/functions/theme/class-security-txt.php";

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

check("Adresse: Datei", DJS_Security_Txt::route("/.well-known/security.txt", "/"), "file");
check("Adresse: alter Ort", DJS_Security_Txt::route("/security.txt", "/"), "legacy");
check("Adresse: leerer Pfad der Website ist die Wurzel", DJS_Security_Txt::route("/.well-known/security.txt", ""), "file");
check("Adresse: mit Schraegstrich am Ende nicht", DJS_Security_Txt::route("/.well-known/security.txt/", "/"), "");
check("Adresse: Gross geschrieben nicht", DJS_Security_Txt::route("/.well-known/Security.txt", "/"), "");
check("Adresse: tiefer nicht", DJS_Security_Txt::route("/blog/.well-known/security.txt", "/"), "");
check("Adresse: Sprachordner nicht", DJS_Security_Txt::route("/en/.well-known/security.txt", "/"), "");
check("Adresse: Website im Unterordner, Anfrage dort", DJS_Security_Txt::route("/seite/.well-known/security.txt", "/seite/"), "");
check("Adresse: Website im Unterordner, Anfrage an die Wurzel", DJS_Security_Txt::route("/.well-known/security.txt", "/seite/"), "");
check("Adresse: Startseite nicht", DJS_Security_Txt::route("/", "/"), "");

check("Reserviert: die Datei", DJS_Security_Txt::reserved("/.well-known/security.txt"), true);
check("Reserviert: alter Ort", DJS_Security_Txt::reserved("/security.txt"), true);
check("Reserviert: alles unter /.well-known/", DJS_Security_Txt::reserved("/.well-known/change-password"), true);
check("Reserviert: der Ordner selbst", DJS_Security_Txt::reserved("/.well-known"), true);
check("Reserviert: aehnlicher Beitrag nicht", DJS_Security_Txt::reserved("/security-txt-generator/"), false);
check("Reserviert: tiefer nicht", DJS_Security_Txt::reserved("/blog/.well-known/security.txt"), false);
check("Reserviert: aehnlicher Ordner nicht", DJS_Security_Txt::reserved("/.well-knownx/a"), false);
check("Reserviert: Startseite nicht", DJS_Security_Txt::reserved("/"), false);

/* ---------- Kontakte ---------- */

check("Kontakt: E-Mail", DJS_Security_Txt::contact("security@example.org"), "mailto:security@example.org");
check("Kontakt: E-Mail mit mailto:", DJS_Security_Txt::contact("mailto:security@example.org"), "mailto:security@example.org");
check("Kontakt: MAILTO: gross", DJS_Security_Txt::contact("MAILTO:security@example.org"), "mailto:security@example.org");
check("Kontakt: Leerraum aussen faellt weg", DJS_Security_Txt::contact("  security@example.org \n"), "mailto:security@example.org");
check("Kontakt: E-Mail ohne Domain nicht", DJS_Security_Txt::contact("security@"), null);
check("Kontakt: zwei @ nicht", DJS_Security_Txt::contact("a@b@example.org"), null);
check("Kontakt: E-Mail mit Kopfzeile nicht", DJS_Security_Txt::contact("a@example.org?bcc=b@example.org"), null);
check("Kontakt: https", DJS_Security_Txt::contact("https://example.org/kontakt/"), "https://example.org/kontakt/");
check("Kontakt: https mit Anfrage und Anker", DJS_Security_Txt::contact("https://example.org/k/?a=1#form"), "https://example.org/k/?a=1#form");
check("Kontakt: HTTPS gross", DJS_Security_Txt::contact("HTTPS://example.org/"), "HTTPS://example.org/");
check("Kontakt: http nicht (RFC 9116 verlangt https)", DJS_Security_Txt::contact("http://example.org/kontakt/"), null);
check("Kontakt: https ohne Host nicht", DJS_Security_Txt::contact("https:///kontakt"), null);
check("Kontakt: https mit Anmeldedaten nicht", DJS_Security_Txt::contact("https://user:pass@example.org/"), null);
check("Kontakt: https mit Benutzer nicht", DJS_Security_Txt::contact("https://user@example.org/"), null);
check("Kontakt: javascript nicht", DJS_Security_Txt::contact("javascript:alert(1)"), null);
check("Kontakt: Adresse ohne Schema nicht", DJS_Security_Txt::contact("example.org/kontakt"), null);
check("Kontakt: Protokoll-relativ nicht", DJS_Security_Txt::contact("//example.org/kontakt"), null);
check("Kontakt: Telefon", DJS_Security_Txt::contact("tel:+49-30-1234567"), "tel:+49-30-1234567");
check("Kontakt: Telefon mit Klammern und Punkten", DJS_Security_Txt::contact("tel:+49(30)123.4567"), "tel:+49(30)123.4567");
check("Kontakt: Telefon zu kurz nicht", DJS_Security_Txt::contact("tel:123"), null);
check("Kontakt: Telefon mit Buchstaben nicht", DJS_Security_Txt::contact("tel:+49-HALLO-1"), null);
check("Kontakt: Leerzeichen nicht", DJS_Security_Txt::contact("https://example.org/a b"), null);
check("Kontakt: spitze Klammer nicht", DJS_Security_Txt::contact("https://example.org/<script>"), null);
check("Kontakt: Anfuehrungszeichen nicht", DJS_Security_Txt::contact('https://example.org/"x'), null);
check("Kontakt: leer", DJS_Security_Txt::contact(""), null);

check(
    "Kontakte: getrennt durch Leerzeichen, Komma, Semikolon, Zeile",
    DJS_Security_Txt::contacts("a@example.org, https://example.org/k/;tel:+4930123456\nb@example.org"),
    ["mailto:a@example.org", "https://example.org/k/", "tel:+4930123456", "mailto:b@example.org"]
);
check("Kontakte: doppelte einmal", DJS_Security_Txt::contacts("a@example.org mailto:a@example.org"), ["mailto:a@example.org"]);
check("Kontakte: ungueltige fallen weg", DJS_Security_Txt::contacts("http://example.org/ a@example.org kein-kontakt"), ["mailto:a@example.org"]);
check("Kontakte: leer", DJS_Security_Txt::contacts("  ,; "), []);

/* ---------- Sprachen und Ablaufdatum ---------- */

check("Sprachen: aus WordPress-Sprachen", DJS_Security_Txt::languages(["de_DE", "en_US", "en", "de-AT", "fr"]), ["de", "en", "fr"]);
check("Sprachen: gross wird klein", DJS_Security_Txt::languages(["DE_de"]), ["de"]);
check("Sprachen: Unfug faellt weg", DJS_Security_Txt::languages(["", "x", "deutsch", "d3", "de\nContact: x"]), []);
check("Sprachen: dreibuchstabig erlaubt", DJS_Security_Txt::languages(["nds_DE"]), ["nds"]);

$jetzt = gmmktime(15, 30, 0, 12, 18, 2026);
check("Ablauf: 180 Tage, Mitternacht UTC", DJS_Security_Txt::expires($jetzt), "2027-06-16T00:00:00Z");
check("Ablauf: am selben Tag gleich", DJS_Security_Txt::expires(gmmktime(0, 0, 1, 12, 18, 2026)), DJS_Security_Txt::expires(gmmktime(23, 59, 59, 12, 18, 2026)));
check("Ablauf: eigene Dauer", DJS_Security_Txt::expires($jetzt, 1), "2026-12-19T00:00:00Z");
check("Ablauf: Vorgabe unter einem Jahr (RFC 9116, 2.5.5)", DJS_Security_Txt::EXPIRES_DAYS > 0 && DJS_Security_Txt::EXPIRES_DAYS < 365, true);
check("Ablauf: Format RFC 3339", (bool) preg_match('/^\d{4}-\d{2}-\d{2}T00:00:00Z$/', DJS_Security_Txt::expires(time())), true);

check("Canonical: https an der Wurzel", DJS_Security_Txt::canonical("https://example.org"), ["https://example.org/.well-known/security.txt"]);
check("Canonical: Pfad der Website zaehlt nicht", DJS_Security_Txt::canonical("https://example.org/en/"), ["https://example.org/.well-known/security.txt"]);
check("Canonical: Host klein, Port bleibt", DJS_Security_Txt::canonical("HTTPS://Example.ORG:8443/"), ["https://example.org:8443/.well-known/security.txt"]);
check("Canonical: Port 443 faellt weg", DJS_Security_Txt::canonical("https://example.org:443/"), ["https://example.org/.well-known/security.txt"]);
check("Canonical: http nicht", DJS_Security_Txt::canonical("http://example.org/"), []);
check("Canonical: ohne Host nicht", DJS_Security_Txt::canonical("https:///"), []);
check("Canonical: mit Anmeldedaten nicht", DJS_Security_Txt::canonical("https://a:b@example.org/"), []);

/* ---------- Text ---------- */

check("Text: ohne Kontakt keine Datei", DJS_Security_Txt::text(["expires" => "2027-06-16T00:00:00Z"]), "");
check("Text: leere Kontakte zaehlen nicht", DJS_Security_Txt::text(["contacts" => ["", ""], "expires" => "2027-06-16T00:00:00Z"]), "");
check("Text: ohne Ablaufdatum keine Datei", DJS_Security_Txt::text(["contacts" => ["mailto:a@example.org"]]), "");
check(
    "Text: nur Pflichtfelder",
    DJS_Security_Txt::text(["contacts" => ["mailto:a@example.org"], "expires" => "2027-06-16T00:00:00Z"]),
    "Contact: mailto:a@example.org\nExpires: 2027-06-16T00:00:00Z\n"
);
check(
    "Text: alle Felder in fester Reihenfolge",
    DJS_Security_Txt::text([
        "encryption" => "https://example.org/pgp.asc",
        "canonical" => ["https://example.org/.well-known/security.txt"],
        "languages" => ["de", "en"],
        "expires" => "2027-06-16T00:00:00Z",
        "contacts" => ["mailto:a@example.org", "https://example.org/k/"],
        "policy" => "https://example.org/policy/",
        "name" => "Beispiel",
    ]),
    "# Beispiel\n"
        . "Contact: mailto:a@example.org\n"
        . "Contact: https://example.org/k/\n"
        . "Expires: 2027-06-16T00:00:00Z\n"
        . "Preferred-Languages: de, en\n"
        . "Canonical: https://example.org/.well-known/security.txt\n"
        . "Policy: https://example.org/policy/\n"
        . "Encryption: https://example.org/pgp.asc\n"
);
$eingeschleust = DJS_Security_Txt::text([
    "name" => "Name\nContact: mailto:boese@example.org",
    "contacts" => ["mailto:a@example.org\r\nExpires: 1999-01-01T00:00:00Z"],
    "expires" => "2027-06-16T00:00:00Z",
]);
check("Text: Zeilenumbrueche beginnen kein Feld", preg_match_all('/^(Contact|Expires):/m', $eingeschleust), 2);
check("Text: der Name bleibt Kommentar", strpos($eingeschleust, "# Name Contact: mailto:boese@example.org\n") === 0, true);
check("Text: endet mit Zeilenumbruch, ohne \\r", [substr($eingeschleust, -1), strpos($eingeschleust, "\r")], ["\n", false]);
check("Text: Medientyp nach RFC 9116, 3", DJS_Security_Txt::CONTENT_TYPE, "text/plain; charset=utf-8");

/* ---------- Einbindung im Theme ---------- */

$glue = $lies("functions/theme/security_txt.php");
check("Einstellung an: Vorgabe im Setup", (bool) preg_match('/"security_txt_enabled" => true,/', $lies("theme_setup_data.php")), true);
check("Kontaktfeld: Vorgabe im Setup", (bool) preg_match('/"security_txt_contact" => "",/', $lies("theme_setup_data.php")), true);
foreach (["security_txt_enabled", "security_txt_contact"] as $einstellung) {
    check("Einstellung $einstellung steht im Customizer", strpos($lies("functions/customizer/childs/customizer-global.php"), '"' . $einstellung . '"') !== false, true);
    check("Einstellung $einstellung wird gelesen", strpos($glue, '$setup->get("' . $einstellung . '")') !== false || strpos($glue, 'instance()->get("' . $einstellung . '")') !== false, true);
}
check("Datei wird geladen", strpos($lies("functions.php"), "'theme/security_txt'") !== false, true);
check("Klasse wird mit __DIR__ geladen", strpos($glue, 'require_once __DIR__ . "/class-security-txt.php";') !== false, true);
check("Kontakt: E-Mail aus dem Profil als Rueckfall", strpos($glue, '$setup->get("site_profile_email")') !== false, true);
check("Kontakt: nie die Adresse des Administrators", preg_match('/admin_email|get_option\(\s*"admin/', $glue), 0);
check("Gefilterte Kontakte werden erneut geprueft", strpos($glue, 'array_map([DJS_Security_Txt::class, "contact"]') !== false, true);
check("Alter Ort leitet dauerhaft weiter", strpos($glue, "wp_safe_redirect(home_url(DJS_Security_Txt::PATH), 301") !== false, true);
check("HEAD ohne Inhalt", strpos($glue, '($_SERVER["REQUEST_METHOD"] ?? "GET") !== "HEAD"') !== false, true);

/* ---------- Einbindung mit nachgebildetem WordPress ---------- */

// Je Website: Optionen und Kontaktseite. Website 1 ist die Hauptseite des Netzwerks.
$GLOBALS["wp"] = ["blog" => 2, "main" => 1, "multisite" => true, "stack" => [], "filters" => [], "options" => [], "pages" => [], "fail" => 0, "query" => []];
final class DJS_Wallstreet_Pro_Theme_Setup {
    public static function instance(): self {
        return new self();
    }
    public function get(string $key) {
        return $GLOBALS["wp"]["options"][$GLOBALS["wp"]["blog"]][$key] ?? "";
    }
}
function add_action(...$arguments): void {}
function add_filter(string $hook, callable $callback): void {
    $GLOBALS["wp"]["filters"][$hook][] = $callback;
}
function apply_filters(string $hook, $value) {
    foreach ($GLOBALS["wp"]["filters"][$hook] ?? [] as $callback) {
        $value = $callback($value);
    }
    return $value;
}
function is_multisite(): bool {
    return $GLOBALS["wp"]["multisite"];
}
function is_main_site(): bool {
    return $GLOBALS["wp"]["blog"] === $GLOBALS["wp"]["main"];
}
function get_main_site_id(): int {
    return $GLOBALS["wp"]["main"];
}
function switch_to_blog(int $id): void {
    $GLOBALS["wp"]["stack"][] = $GLOBALS["wp"]["blog"];
    $GLOBALS["wp"]["blog"] = $id;
}
function restore_current_blog(): void {
    $GLOBALS["wp"]["blog"] = array_pop($GLOBALS["wp"]["stack"]);
}
function get_posts(array $args): array {
    $GLOBALS["wp"]["query"] = $args;
    if ($GLOBALS["wp"]["fail"] === $GLOBALS["wp"]["blog"]) {
        throw new RuntimeException("Datenbank weg");
    }
    return isset($GLOBALS["wp"]["pages"][$GLOBALS["wp"]["blog"]]) ? [$GLOBALS["wp"]["blog"] * 100] : [];
}
function post_password_required(int $id): bool {
    return false;
}
function get_permalink(int $id): string {
    return $GLOBALS["wp"]["pages"][intdiv($id, 100)];
}
function wp_unslash($value) {
    return $value;
}
function wp_parse_url(string $url, int $component = -1) {
    return parse_url($url, $component);
}
require $wurzel . "/functions/theme/security_txt.php";

$lage = static function (int $blog, array $options, array $pages, bool $multisite = true) {
    $GLOBALS["wp"] = array_merge($GLOBALS["wp"], ["blog" => $blog, "multisite" => $multisite, "stack" => [], "options" => $options, "pages" => $pages, "fail" => 0, "query" => []]);
};

$lage(2, [2 => ["security_txt_contact" => "sicherheit@example.org"], 1 => ["site_profile_email" => "haupt@example.org"]], []);
check("Netzwerk: eigener Kontakt der Website", djs_security_txt_contacts(), ["mailto:sicherheit@example.org"]);

$lage(2, [], [1 => "https://haupt.example/kontakt/"]);
check("Netzwerk: ohne eigenen Kontakt die Kontaktseite der Hauptseite", djs_security_txt_contacts(), ["https://haupt.example/kontakt/"]);
check("Netzwerk: danach wieder die eigene Website", [$GLOBALS["wp"]["blog"], $GLOBALS["wp"]["stack"]], [2, []]);
check("Kontaktseite: gesucht wird die Vorlage Contact Us", [$GLOBALS["wp"]["query"]["meta_value"] ?? "", $GLOBALS["wp"]["query"]["post_status"] ?? ""], ["template/contact-us.php", "publish"]);

$lage(2, [1 => ["site_profile_email" => "haupt@example.org"]], [1 => "https://haupt.example/kontakt/"]);
check("Netzwerk: bei der Hauptseite zuerst ihre Profil-E-Mail", djs_security_txt_contacts(), ["mailto:haupt@example.org"]);

$lage(2, [], [2 => "http://unsicher.example/kontakt/", 1 => "https://haupt.example/kontakt/"]);
check("Netzwerk: eigene Kontaktseite nur mit http zaehlt nicht", djs_security_txt_contacts(), ["https://haupt.example/kontakt/"]);

$lage(2, [2 => ["site_profile_email" => "eigen@example.org"]], [1 => "https://haupt.example/kontakt/"]);
check("Netzwerk: eigene Profil-E-Mail vor der Hauptseite", djs_security_txt_contacts(), ["mailto:eigen@example.org"]);

$lage(1, [], []);
check("Netzwerk: die Hauptseite ohne Kontakt hat keinen", [djs_security_txt_contacts(), $GLOBALS["wp"]["blog"]], [[], 1]);

$lage(2, [], [1 => "https://haupt.example/kontakt/"], false);
check("Einzelne Website: kein Rueckfall", [djs_security_txt_contacts(), $GLOBALS["wp"]["stack"]], [[], []]);

$lage(2, [], [1 => "https://haupt.example/kontakt/"]);
$GLOBALS["wp"]["fail"] = 1;
try {
    djs_security_txt_contacts();
    $fehler = "";
} catch (RuntimeException $error) {
    $fehler = $error->getMessage();
}
check("Netzwerk: nach einem Fehler bei der Hauptseite wieder die eigene Website", [$fehler, $GLOBALS["wp"]["blog"], $GLOBALS["wp"]["stack"]], ["Datenbank weg", 2, []]);

$lage(2, [2 => ["security_txt_contact" => "a@example.org"]], []);
$GLOBALS["wp"]["filters"]["djs_security_txt_contacts"] = [static fn(array $contacts): array => array_merge($contacts, ["http://unsicher.example/", "b@example.org"])];
check("Filter: Kontakte werden erneut geprueft", djs_security_txt_contacts(), ["mailto:a@example.org", "mailto:b@example.org"]);
unset($GLOBALS["wp"]["filters"]["djs_security_txt_contacts"]);

check("Rateweiterleitung: Filter ist eingehaengt", count($GLOBALS["wp"]["filters"]["do_redirect_guess_404_permalink"] ?? []), 1);
foreach (["/.well-known/security.txt" => false, "/.well-known/security.txt?x=1" => false, "/security.txt" => false, "/.well-known/ard.json" => false, "/security-txt/" => true, "/blog/.well-known/security.txt" => true] as $uri => $erwartet) {
    $_SERVER["REQUEST_URI"] = $uri;
    check("Rateweiterleitung: $uri", apply_filters("do_redirect_guess_404_permalink", true), $erwartet);
}
$_SERVER["REQUEST_URI"] = "/security-txt/";
check("Rateweiterleitung: aus bleibt aus", apply_filters("do_redirect_guess_404_permalink", false), false);

echo $failed === 0 ? "OK: $passed Faelle bestanden\n" : "$failed von " . ($failed + $passed) . " Faellen fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
