<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-crawler-trap.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Falle fuer Programme, die sich nicht an die robots.txt halten: ein Link, den Menschen nicht sehen
 * und den die robots.txt verbietet. Diese Klasse kennt WordPress nicht. Einbindung in
 * crawler_trap.php, die Sperre selbst macht der Server (server/README.md).
 * Tests: tests/crawler-trap.test.php.
 */
defined("ABSPATH") || exit;

final class DJS_Crawler_Trap {
    /** Steht auch in server/fail2ban/filter.d/djs-crawler-trap.conf - der Test vergleicht beide */
    public const PATH = "/djs-index/";
    /**
     * Der Link erscheint erst, wenn die robots.txt ihn so lange verbietet: Crawler duerfen sie einen Tag
     * lang aus dem Zwischenspeicher lesen (RFC 9309, 2.4). Sonst ginge ein braver Crawler in die Falle.
     */
    public const NOTICE = 2 * 86400;
    /** So lange zaehlt der letzte Abruf der robots.txt - danach liefert sie vielleicht jemand anders aus */
    public const FRESH = 30 * 86400;

    /** Ist die Adresse die Falle? Nur an der Wurzel des Hosts, denn nur dort liegt die robots.txt. */
    public static function route(string $request_path, string $home_path): bool {
        return ($home_path === "" || $home_path === "/") && str_starts_with($request_path . "/", self::PATH);
    }

    /** Verbietet die Falle in jeder Gruppe der robots.txt */
    public static function robots(string $robots): string {
        return DJS_Robots_Txt::add($robots, ["Disallow: " . self::PATH], true);
    }

    /**
     * Neuer Stand nach einem Abruf der robots.txt, oder null, wenn nichts zu speichern ist: gespeichert
     * wird hoechstens einmal am Tag. Nach einer langen Luecke beginnt die Frist von vorn.
     *
     * @param mixed $seen gespeicherter Stand: ["first" => Zeit, "last" => Zeit]
     * @return array{first: int, last: int}|null
     */
    public static function seen($seen, int $now): ?array {
        $first = is_array($seen) ? (int) ($seen["first"] ?? 0) : 0;
        $last = is_array($seen) ? (int) ($seen["last"] ?? 0) : 0;
        if ($first <= 0 || $first > $now || $last < $now - self::FRESH) {
            return ["first" => $now, "last" => $now];
        }
        return $last < $now - 86400 ? ["first" => $first, "last" => $now] : null;
    }

    /**
     * Steht das Verbot lange genug in der robots.txt?
     *
     * @param mixed $seen
     */
    public static function announced($seen, int $now): bool {
        return is_array($seen) && (int) ($seen["first"] ?? 0) > 0
            && (int) $seen["first"] <= $now - self::NOTICE
            && (int) ($seen["last"] ?? 0) >= $now - self::FRESH;
    }

    /**
     * Der Link. $key ist je Seite ein anderer: Programme rufen dieselbe Adresse nur einmal ab, und erst
     * mehrere Treffer sperren. "hidden" nimmt ihn aus Darstellung, Tastatur und Bildschirmleser.
     */
    public static function link(string $key): string {
        $key = substr((string) preg_replace('/[^a-z0-9]/', "", strtolower($key)), 0, 10);
        return '<div hidden><a href="' . self::PATH . ($key === "" ? "" : $key . "/") . '" rel="nofollow">Index</a></div>' . "\n";
    }
}
