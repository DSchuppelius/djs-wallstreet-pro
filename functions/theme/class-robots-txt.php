<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-robots-txt.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Regeln in eine fertige robots.txt einsetzen. Diese Klasse kennt WordPress nicht.
 *
 * Ein Crawler liest nur eine Gruppe: die mit seinem Namen, sonst die mit "*" (RFC 9309, 2.2.1). Was
 * fuer alle gelten soll, muss deshalb in jeder Gruppe stehen - auch in denen, die Plugins anhaengen.
 * Genutzt von ai_training.php, seo_crawlers.php und crawler_trap.php. Tests: tests/ai-training.test.php.
 */
defined("ABSPATH") || exit;

final class DJS_Robots_Txt {
    /**
     * Setzt Regeln direkt hinter die User-agent-Zeilen einer Gruppe: in die erste Gruppe fuer "*"
     * oder ($every) in jede Gruppe. Gibt es keine Gruppe fuer "*", kommt eine dazu.
     *
     * @param string[] $rules fertige Zeilen, z. B. "Disallow: /ordner/"
     */
    public static function add(string $robots, array $rules, bool $every = false): string {
        if (!$rules) {
            return $robots;
        }
        $lines = preg_split('/\r\n|\r|\n/', $robots) ?: [];
        $groups = self::groups($lines);
        $star = array_values(array_filter($groups, static fn(array $group): bool => in_array("*", $group["agents"], true)));
        $targets = $every ? $groups : array_slice($star, 0, 1);
        foreach (array_reverse($targets) as $group) {
            array_splice($lines, $group["rules"], 0, $rules);
        }
        $text = implode("\n", $lines);
        return $star ? $text : self::append($text, array_merge(["User-agent: *"], $rules));
    }

    /**
     * Haengt einen Abschnitt an, durch eine Leerzeile getrennt.
     *
     * @param string[] $lines
     */
    public static function append(string $robots, array $lines): string {
        $robots = rtrim($robots);
        return ($robots === "" ? "" : $robots . "\n\n") . implode("\n", $lines) . "\n";
    }

    /**
     * Namen der Crawler aus einer Datenliste. Nur, was RFC 9309 als Namen kennt (Buchstaben, "_", "-"),
     * dazu Ziffern: "Ai2Bot" heisst wirklich so.
     *
     * @param mixed $data Inhalt von ai-training-crawlers.json oder seo-crawlers.json
     * @return list<string>
     */
    public static function names($data): array {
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
     * Sperrt Crawler mit Namen aus: eine gemeinsame Gruppe mit "Disallow: /".
     *
     * @param list<string> $names
     */
    public static function refuse(string $robots, string $comment, array $names): string {
        return $names ? self::append($robots, array_merge(
            ["# " . $comment],
            array_map(static fn(string $name): string => "User-agent: " . $name, $names),
            ["Disallow: /"]
        )) : $robots;
    }

    /**
     * Die Gruppen: ihre Namen und die Zeile, an der ihre Regeln beginnen. Mehrere User-agent-Zeilen
     * nacheinander sind eine Gruppe, auch mit Leerzeilen oder Kommentaren dazwischen.
     *
     * @param string[] $lines
     * @return list<array{agents: list<string>, rules: int}>
     */
    private static function groups(array $lines): array {
        $groups = [];
        $open = false;
        foreach ($lines as $index => $line) {
            $line = trim((string) preg_replace('/#.*$/', "", $line));
            if ($line === "") {
                continue;
            }
            if (!preg_match('/^user-agent\s*:\s*(.*)$/i', $line, $found)) {
                $open = false;
                continue;
            }
            if (!$open) {
                $groups[] = ["agents" => [], "rules" => 0];
                $open = true;
            }
            $last = count($groups) - 1;
            $groups[$last]["agents"][] = $found[1];
            $groups[$last]["rules"] = $index + 1;
        }
        return $groups;
    }
}
