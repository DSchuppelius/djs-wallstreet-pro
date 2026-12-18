<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-security-txt.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * security.txt (RFC 9116): wohin Sicherheitsluecken gemeldet werden. Diese Klasse kennt WordPress
 * nicht - sie prueft Kontakte und Sprachen, rechnet das Ablaufdatum, erkennt die Adresse und setzt
 * den Text zusammen. Woher die Angaben kommen, steht in security_txt.php.
 * Tests: tests/security-txt.test.php.
 */
defined("ABSPATH") || exit;

final class DJS_Security_Txt {
    /** Ort der Datei (RFC 9116, 3) und der alte Ort an der Wurzel, der dorthin weiterleitet */
    public const PATH = "/.well-known/security.txt";
    public const LEGACY_PATH = "/security.txt";
    /**
     * So lange gelten die Angaben (Tage). RFC 9116 empfiehlt weniger als ein Jahr. Der Text entsteht
     * bei jedem Abruf aus den aktuellen Einstellungen, das Datum ruht auf dem Tag - so bleibt die
     * Datei einen Tag lang gleich und darf so lange im Zwischenspeicher liegen.
     */
    public const EXPIRES_DAYS = 180;
    public const CONTENT_TYPE = "text/plain; charset=utf-8";

    /**
     * Welche Adresse wurde aufgerufen? "file" fuer /.well-known/security.txt, "legacy" fuer
     * /security.txt, sonst "". Nur an der Wurzel des Hosts: Liegt die Website in einem
     * Unterordner ($home_path nicht "/"), gehoert die Datei nicht ihr.
     */
    public static function route(string $request_path, string $home_path): string {
        $home_path = $home_path === "" ? "/" : $home_path;
        if ($home_path !== "/") {
            return "";
        }
        if ($request_path === self::PATH) {
            return "file";
        }
        return $request_path === self::LEGACY_PATH ? "legacy" : "";
    }

    /**
     * Gehoert die Adresse zu den festen Orten nach RFC 8615 (/.well-known/...) oder ist sie der alte Ort
     * der Datei? Dort leitet WordPress eine 404 nicht auf einen aehnlich benannten Beitrag weiter - wer
     * /.well-known/security.txt abruft, will die Datei oder eine 404, nie den Beitrag
     * "security.txt-Generator".
     */
    public static function reserved(string $request_path): bool {
        return $request_path === self::LEGACY_PATH || $request_path === "/.well-known" || str_starts_with($request_path, "/.well-known/");
    }

    /**
     * Ein Kontakt als URI fuer "Contact:": E-Mail (mit oder ohne mailto:), https-Adresse oder
     * Telefonnummer (tel:). null, wenn es keins davon ist - http-Adressen auch nicht, RFC 9116
     * verlangt https.
     */
    public static function contact(string $value): ?string {
        $value = trim($value);
        if ($value === "" || preg_match('/[\s<>"]/', $value)) {
            return null;
        }
        if (stripos($value, "mailto:") === 0) {
            $value = substr($value, 7);
        }
        if (str_contains($value, "@") && !str_contains($value, "/")) {
            return filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? "mailto:" . $value : null;
        }
        if (stripos($value, "tel:") === 0) {
            $number = substr($value, 4);
            return preg_match('/^\+?[0-9][0-9().\-]{4,}$/', $number) ? "tel:" . $number : null;
        }
        $parts = parse_url($value);
        if (!is_array($parts) || strtolower((string) ($parts["scheme"] ?? "")) !== "https" || empty($parts["host"]) || isset($parts["user"])) {
            return null;
        }
        return $value;
    }

    /**
     * Kontakte aus einem Eingabefeld: getrennt durch Leerzeichen, Komma, Semikolon oder Zeilen;
     * ungueltige fallen weg, doppelte auch.
     *
     * @return string[]
     */
    public static function contacts(string $text): array {
        $found = [];
        foreach (preg_split('/[\s,;]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            $contact = self::contact($part);
            if ($contact !== null && !in_array($contact, $found, true)) {
                $found[] = $contact;
            }
        }
        return $found;
    }

    /**
     * Sprachen fuer "Preferred-Languages": aus WordPress-Sprachen (de_DE, en_US) die Sprachkuerzel,
     * jedes einmal, in der gegebenen Reihenfolge.
     *
     * @param string[] $locales
     * @return string[]
     */
    public static function languages(array $locales): array {
        $found = [];
        foreach ($locales as $locale) {
            $language = strtolower((string) preg_replace('/[_-].*$/', "", trim((string) $locale)));
            if (preg_match('/^[a-z]{2,3}$/', $language) && !in_array($language, $found, true)) {
                $found[] = $language;
            }
        }
        return $found;
    }

    /**
     * Adresse fuer "Canonical": die Datei an der Wurzel des Hosts der Website. Nur bei https - die
     * Datei gilt nur, wenn sie per https abgerufen wird (RFC 9116, 3); eine http-Adresse waere falsch.
     *
     * @return string[] eine Adresse oder keine
     */
    public static function canonical(string $home_url): array {
        $parts = parse_url(trim($home_url));
        if (!is_array($parts) || strtolower((string) ($parts["scheme"] ?? "")) !== "https" || empty($parts["host"]) || isset($parts["user"])) {
            return [];
        }
        $port = isset($parts["port"]) && (int) $parts["port"] !== 443 ? ":" . (int) $parts["port"] : "";
        return ["https://" . strtolower((string) $parts["host"]) . $port . self::PATH];
    }

    /** Ablaufdatum: $days Tage nach $now, um Mitternacht UTC, im Format von RFC 3339 */
    public static function expires(int $now, int $days = self::EXPIRES_DAYS): string {
        return gmdate("Y-m-d", $now + $days * 86400) . "T00:00:00Z";
    }

    /**
     * Der Text der Datei. $data: contacts (Pflicht), expires (Pflicht), languages, canonical,
     * policy, acknowledgments, hiring, encryption (je Adresse oder Liste von Adressen), name
     * (Kommentar oben). Ohne Kontakt oder Ablaufdatum "" - eine Datei ohne sie waere ungueltig.
     *
     * @param array<string, mixed> $data
     */
    public static function text(array $data): string {
        $contacts = array_values(array_filter(array_map("strval", (array) ($data["contacts"] ?? []))));
        $expires = (string) ($data["expires"] ?? "");
        if (!$contacts || $expires === "") {
            return "";
        }
        $lines = [];
        $name = self::line((string) ($data["name"] ?? ""));
        if ($name !== "") {
            $lines[] = "# " . $name;
        }
        foreach ($contacts as $contact) {
            $lines[] = "Contact: " . self::line($contact);
        }
        $lines[] = "Expires: " . self::line($expires);
        $languages = array_filter(array_map("strval", (array) ($data["languages"] ?? [])));
        if ($languages) {
            $lines[] = "Preferred-Languages: " . implode(", ", array_map([self::class, "line"], $languages));
        }
        foreach (["canonical" => "Canonical", "policy" => "Policy", "acknowledgments" => "Acknowledgments", "hiring" => "Hiring", "encryption" => "Encryption"] as $key => $field) {
            foreach (array_filter(array_map("strval", (array) ($data[$key] ?? []))) as $uri) {
                $lines[] = $field . ": " . self::line($uri);
            }
        }
        return implode("\n", $lines) . "\n";
    }

    /** Ein Wert auf einer Zeile: Zeilenumbrueche wuerden ein eigenes Feld beginnen */
    private static function line(string $value): string {
        return trim((string) preg_replace('/[\r\n]+/', " ", $value));
    }
}
