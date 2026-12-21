<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-ai-training.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Kein Training von KI-Modellen mit den Inhalten der Website, Suche und KI-Suche aber gern. Diese
 * Klasse kennt WordPress nicht - sie baut die Texte und erkennt die Adressen. Woher die Angaben
 * kommen, steht in ai_training.php. Tests: tests/ai-training.test.php.
 *
 * Gesagt wird es in den Formen, die gelesen werden:
 *   - robots.txt, "User-agent: __usage_ai-training": das gemeinsame Zeichen fuer alle Anbieter
 *     (draft-kelley-aipref-training-preference-signal), seit Oktober 2026 von Anthropic, Google,
 *     Microsoft und OpenAI angekuendigt
 *   - robots.txt, Crawler mit Namen (ai-training-crawlers.json): bis das Zeichen ueberall gilt, und
 *     fuer Anbieter, die es nicht kennen
 *   - robots.txt, "Content-Signal" (contentsignals.org): sagt ausdruecklich, was erlaubt bleibt
 *   - TDMRep (W3C Community Group): tdmrep.json, Kopfzeile und <meta>. Das <meta> bleibt auch an
 *     einer Seite, die jemand ohne die robots.txt weitergibt
 */
defined("ABSPATH") || exit;

final class DJS_AI_Training {
    public const TOKEN = "__usage_ai-training";
    public const SIGNAL = "Content-Signal: search=yes, ai-input=yes, ai-train=no";
    public const RULES_PATH = "/.well-known/tdmrep.json";
    public const POLICY_PATH = "/tdm-policy.json";
    /** Vorbehalt in Worten: robots.txt und llms.txt */
    public const NOTE = [
        "No training of AI models with the content of this website. This is an express reservation of rights",
        "under Article 4(3) of Directive (EU) 2019/790 (Germany: section 44b(3) UrhG).",
        "Welcome: indexing for search, and use as a source in answers that link to the page.",
    ];

    /**
     * Welche Adresse wurde aufgerufen? "rules", "policy" oder "". Nur an der Wurzel des Hosts, wie bei
     * security.txt: Eine Website in einem Unterordner ueberlaesst die Adressen der Hauptseite.
     */
    public static function route(string $request_path, string $home_path): string {
        if ($home_path !== "" && $home_path !== "/") {
            return "";
        }
        return [self::RULES_PATH => "rules", self::POLICY_PATH => "policy"][$request_path] ?? "";
    }

    /**
     * Namen der Crawler aus der Datenliste. Nur, was RFC 9309 als Namen kennt (Buchstaben, "_", "-"),
     * dazu Ziffern: "Ai2Bot" heisst wirklich so.
     *
     * @param mixed $data Inhalt von ai-training-crawlers.json
     * @return list<string>
     */
    public static function crawlers($data): array {
        $names = [];
        foreach ((array) (is_array($data) ? $data["crawlers"] ?? [] : []) as $crawler) {
            $name = is_array($crawler) ? (string) ($crawler["name"] ?? "") : (string) $crawler;
            if (preg_match('/^[A-Za-z0-9_-]+$/', $name) && !in_array(strtolower($name), array_map("strtolower", $names), true)) {
                $names[] = $name;
            }
        }
        return $names;
    }

    /**
     * Die robots.txt mit dem Vorbehalt: das Signal in der Gruppe fuer alle, danach das gemeinsame
     * Zeichen und die Crawler mit Namen.
     *
     * @param list<string> $crawlers
     */
    public static function robots(string $robots, array $crawlers): string {
        $robots = DJS_Robots_Txt::add($robots, [self::SIGNAL]);
        $robots = DJS_Robots_Txt::append($robots, array_merge(
            array_map(static fn(string $line): string => "# " . $line, self::NOTE),
            ["User-agent: " . self::TOKEN, "Disallow: /"]
        ));
        if (!$crawlers) {
            return $robots;
        }
        return DJS_Robots_Txt::append($robots, array_merge(
            ["# Crawlers and tokens that collect training data"],
            array_map(static fn(string $name): string => "User-agent: " . $name, $crawlers),
            ["Disallow: /"]
        ));
    }

    /**
     * Inhalt von /.well-known/tdmrep.json: ein Vorbehalt fuer die ganze Website.
     *
     * @return list<array<string, mixed>>
     */
    public static function rules(string $policy): array {
        return [["location" => "/", "tdm-reservation" => 1] + ($policy === "" ? [] : ["tdm-policy" => $policy])];
    }

    /**
     * Die Bedingungen dazu (ODRL, Profil TDMRep): Auswertung nur mit Zustimmung, und wer sie gibt. Fuer
     * Suche und KI-Suche steht die Zustimmung in der robots.txt - TDMRep hat dafuer keinen Begriff.
     *
     * @return array<string, mixed>
     */
    public static function policy(string $uid, string $home, string $name, string $contact): array {
        return [
            "@context" => ["http://www.w3.org/ns/odrl.jsonld", "http://www.w3.org/ns/tdmrep.jsonld"],
            "@type" => "Offer",
            "profile" => "http://www.w3.org/ns/tdmrep",
            "uid" => $uid,
            "assigner" => ["uid" => $home, "vcard:fn" => $name, "vcard:hasURL" => $contact === "" ? $home : $contact],
            "permission" => [["target" => $home, "action" => "tdm:mine", "duty" => [["action" => "obtainConsent"]]]],
        ];
    }

    /** Das <meta> fuer den Kopf jeder Seite; es gilt auch in Seiten aus dem Zwischenspeicher */
    public static function meta(string $policy): string {
        $meta = '<meta name="tdm-reservation" content="1">' . "\n";
        return $policy === "" ? $meta : $meta . '<meta name="tdm-policy" content="' . htmlspecialchars($policy, ENT_QUOTES) . '">' . "\n";
    }
}
