<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-site-profile.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Profil der Website: wer hinter ihr steht - ein Unternehmen oder eine Person. Die Angaben werden
 * einmal gepflegt (Customizer > Profil) und zweimal gezeigt: sichtbar als Abschnitt der Startseite
 * (template-parts/index/index-profile.php) und als strukturierte Daten fuer Suchmaschinen (JSON-LD
 * im <head> der Startseite, functions/theme/site_profile.php).
 *
 * Diese Klasse kennt WordPress nicht: Sie bekommt die Angaben als Array und liefert die Daten -
 * damit laesst sie sich ohne WordPress pruefen (tests/site-profile.test.php).
 */
defined("ABSPATH") || exit;

final class DJS_Site_Profile {
    /** Die Felder des Profils mit ihrem leeren Wert. */
    public const FIELDS = [
        "type" => "", "name" => "", "alternate_name" => "", "job_title" => "", "text" => "", "url" => "", "image" => "", "logo" => "",
        "telephone" => "", "email" => "", "street" => "", "postal_code" => "", "city" => "", "region" => "", "country" => "",
        "founding_date" => "", "founder" => "", "same_as" => [],
    ];

    /** @var array<string, array{kind: string}>|null */
    private static ?array $types = null;

    /**
     * Arten des Profils aus site-profile-types.json: [Typ bei schema.org => ["kind" => person|organization]].
     *
     * @return array<string, array{kind: string}>
     */
    public static function types(): array {
        if (self::$types === null) {
            self::$types = [];
            $data = json_decode((string) file_get_contents(__DIR__ . "/site-profile-types.json"), true);
            foreach (is_array($data["types"] ?? null) ? $data["types"] : [] as $type => $entry) {
                $kind = is_array($entry) ? (string) ($entry["kind"] ?? "") : "";
                if (is_string($type) && preg_match('/^[A-Z][A-Za-z]+$/', $type) && in_array($kind, ["person", "organization"], true)) {
                    self::$types[$type] = ["kind" => $kind];
                }
            }
        }
        return self::$types;
    }

    /** person, organization oder "" (keine oder unbekannte Art - dann gibt es kein Profil). */
    public static function kind(string $type): string {
        return self::types()[$type]["kind"] ?? "";
    }

    /** Text ohne HTML in einer Zeile, auf $limit Zeichen gekuerzt (am Wortende, mit Auslassungszeichen). */
    public static function plain(string $html, int $limit = 0): string {
        $text = html_entity_decode(strip_tags((string) preg_replace('/<(br|\/p|\/li|\/h[1-6]|\/div)\b[^>]*>/i', " ", $html)), ENT_QUOTES | ENT_HTML5, "UTF-8");
        $text = trim((string) preg_replace('/\s+/u', " ", $text));
        if ($limit <= 0 || mb_strlen($text) <= $limit) {
            return $text;
        }
        $cut = mb_substr($text, 0, $limit - 1);
        $space = mb_strrpos($cut, " ");
        return rtrim($space !== false && $space > $limit / 2 ? mb_substr($cut, 0, $space) : $cut, " ,;:.-–") . "…";
    }

    /**
     * Adressen aus einem Textfeld: eine je Zeile (oder durch Leerraum oder Komma getrennt), nur http(s),
     * jede einmal.
     *
     * @param string|array<int, mixed> $value
     * @return array<int, string>
     */
    public static function urls($value): array {
        $parts = is_array($value) ? $value : (preg_split('/[\s,]+/', (string) $value) ?: []);
        $urls = [];
        foreach ($parts as $part) {
            $url = trim((string) $part);
            if (preg_match('~^https?://[^\s<>"\']+$~i', $url) && !in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }
        return $urls;
    }

    /** Jahr (2000) oder Datum (2000-04-01) - alles andere gilt als nicht angegeben. */
    public static function date(string $value): string {
        $value = trim($value);
        if (preg_match('/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?$/', $value, $m)) {
            $month = isset($m[2]) ? (int) $m[2] : 1;
            $day = isset($m[3]) ? (int) $m[3] : 1;
            return checkdate($month, $day, (int) $m[1]) ? $value : "";
        }
        return "";
    }

    /**
     * Angaben auf die bekannten Felder bringen: Text beschnitten, Unbekanntes entfernt.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed> wie FIELDS
     */
    public static function normalize(array $data): array {
        $profile = self::FIELDS;
        foreach ($profile as $field => $empty) {
            if ($field === "same_as") {
                $profile[$field] = self::urls($data[$field] ?? []);
            } elseif ($field === "text") {
                $profile[$field] = trim((string) ($data[$field] ?? ""));
            } else {
                $profile[$field] = trim(strip_tags((string) ($data[$field] ?? "")));
            }
        }
        $profile["type"] = self::kind($profile["type"]) !== "" ? $profile["type"] : "";
        $profile["founding_date"] = self::date($profile["founding_date"]);
        foreach (["url", "image", "logo"] as $field) {
            $profile[$field] = self::urls($profile[$field])[0] ?? "";
        }
        return $profile;
    }

    /** Gibt es ein Profil? Erst mit Art und Name. */
    public static function exists(array $profile): bool {
        return self::kind((string) ($profile["type"] ?? "")) !== "" && trim((string) ($profile["name"] ?? "")) !== "";
    }

    /**
     * Postanschrift fuer schema.org - leer, solange weder Strasse noch Ort angegeben sind.
     *
     * @return array<string, string>
     */
    public static function address(array $profile): array {
        if (($profile["street"] ?? "") === "" && ($profile["city"] ?? "") === "") {
            return [];
        }
        $address = ["@type" => "PostalAddress"];
        foreach (["streetAddress" => "street", "postalCode" => "postal_code", "addressLocality" => "city", "addressRegion" => "region", "addressCountry" => "country"] as $property => $field) {
            if (($profile[$field] ?? "") !== "") {
                $address[$property] = (string) $profile[$field];
            }
        }
        return $address;
    }

    /**
     * Strukturierte Daten des Profils (ein Knoten, ohne @context) - leer ohne Profil.
     * Nur was angegeben ist, kommt hinein. Gruendung und Gruender gehoeren zu einem Unternehmen,
     * die Berufsbezeichnung zu einer Person.
     *
     * @param array<string, mixed> $data Angaben wie FIELDS
     * @return array<string, mixed>
     */
    public static function schema(array $data): array {
        $profile = self::normalize($data);
        if (!self::exists($profile)) {
            return [];
        }
        $person = self::kind($profile["type"]) === "person";
        $node = ["@type" => $profile["type"]];
        if ($profile["url"] !== "") {
            $node["@id"] = rtrim($profile["url"], "/") . "/#profile";
        }
        $node["name"] = $profile["name"];
        $description = self::plain($profile["text"], 300);
        foreach ([
            "alternateName" => $profile["alternate_name"],
            "jobTitle" => $person ? $profile["job_title"] : "",
            "description" => $description,
            "url" => $profile["url"],
            "image" => $profile["image"],
            "logo" => $person ? "" : $profile["logo"],
            "telephone" => $profile["telephone"],
            "email" => $profile["email"],
        ] as $property => $value) {
            if ($value !== "") {
                $node[$property] = $value;
            }
        }
        $address = self::address($profile);
        if ($address) {
            $node["address"] = $address;
        }
        if (!$person) {
            if ($profile["founding_date"] !== "") {
                $node["foundingDate"] = $profile["founding_date"];
            }
            if ($profile["founder"] !== "") {
                $node["founder"] = ["@type" => "Person", "name" => $profile["founder"]];
            }
        }
        if ($profile["same_as"]) {
            $node["sameAs"] = $profile["same_as"];
        }
        return $node;
    }
}
