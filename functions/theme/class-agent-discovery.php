<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-agent-discovery.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Was die Website KI-Agenten ueber sich sagt - ohne WordPress pruefbar (tests/agent-discovery.test.php):
 *   - llms.txt            Markdown nach llmstxt.org: Titel, Kurzbeschreibung, Abschnitte mit Links
 *   - Anleitung (Skill)   Markdown mit Kopf (name, description): wie ein Agent die Website benutzt
 *   - ARD-Manifest        /.well-known/ard.json nach Agentic Resource Discovery v0.91: verweist auf
 *                         die Anleitung. Die Website betreibt weder MCP-Server noch Agenten, also
 *                         steht dort auch keiner.
 *   - Werkzeuge (WebMCP)  Formulare, die der Browser als Werkzeug anbietet, und Werkzeuge, die
 *                         agent.js anmeldet - beschrieben in agent-tools.json. Texte fuer Agenten
 *                         sind englisch und nicht uebersetzt: Bezeichner, keine Oberflaeche.
 */
defined("ABSPATH") || exit;

final class DJS_Agent_Discovery {
    /** Adressen unterhalb der Startseite, die das Theme selbst beantwortet: Pfad => Dokument. */
    public const ROUTES = [
        "llms.txt" => "llms",
        ".well-known/ard.json" => "ard",
        ".well-known/agent-skills/site-guide/SKILL.md" => "skill",
    ];

    /** Medientyp je Dokument. llms.txt und die Anleitung als Text, damit der Browser sie zeigt. */
    public const CONTENT_TYPES = [
        "llms" => "text/plain; charset=utf-8",
        "skill" => "text/markdown; charset=utf-8",
        "ard" => "application/json; charset=utf-8",
    ];

    /** Medientyp des ARD-Eintrags: eine Anleitung fuer Agenten in Markdown (ARD v0.91, 3.3). */
    public const SKILL_TYPE = "application/agent-skills+md";

    /**
     * Fassung des Manifest-Formats (ARD 5.1, "specVersion", Major.Minor). Ein Manifest unter
     * /.well-known/ SOLL sie tragen; ohne sie meldet die Pruefung (Lighthouse ab 13.9, "ARD-Manifest
     * ist gueltig") eine Warnung, und ein Katalog, der sie verlangt, nimmt das Manifest nicht an.
     * Mit dem Format des Manifests anheben.
     */
    public const ARD_SPEC_VERSION = "0.91";

    /** @var array{forms: array<string, array{name: string, description: string, autosubmit: bool}>, fields: array<string, string>, tools: array<string, array{needs: string, description: string, inputSchema: array<string, mixed>}>}|null */
    private static ?array $definitions = null;

    /**
     * Werkzeuge der Website aus agent-tools.json:
     *   forms   Formulare des Themes: Name, Beschreibung, ob der Agent selbst absenden darf. Nur die
     *           Suche liest bloss - Kommentar und Nachricht sendet weiterhin der Mensch ab.
     *   fields  Beschreibung einzelner Felder, wo die Beschriftung einem Agenten nicht reicht
     *   tools   Werkzeuge, die agent.js anmeldet: Beschreibung, Eingaben, und was die Website dafuer
     *           haben muss (needs: search, tools, llms)
     * %s in einer Beschreibung ist der Name der Website.
     *
     * @return array{forms: array<string, array{name: string, description: string, autosubmit: bool}>, fields: array<string, string>, tools: array<string, array{needs: string, description: string, inputSchema: array<string, mixed>}>}
     */
    public static function definitions(): array {
        if (self::$definitions === null) {
            $data = json_decode((string) file_get_contents(__DIR__ . "/agent-tools.json"), true);
            $data = is_array($data) ? $data : [];
            self::$definitions = [
                "forms" => (array) ($data["forms"] ?? []),
                "fields" => (array) ($data["fields"] ?? []),
                "tools" => (array) ($data["tools"] ?? []),
            ];
        }
        return self::$definitions;
    }

    /** Name der Website in einem Satz fuer Agenten. */
    private static function site(string $name): string {
        $name = trim((string) preg_replace('/\s+/u', " ", $name));
        return $name !== "" ? $name : "this website";
    }

    /**
     * Die Werkzeuge fuer agent.js: nur die, deren Voraussetzung die Website erfuellt.
     *
     * @param array<string, string> $urls Voraussetzung => Adresse (search, tools, llms); leer = fehlt
     * @return array<string, array{description: string, inputSchema: array<string, mixed>, url: string}>
     */
    public static function tools(array $urls, string $site_name): array {
        $out = [];
        foreach (self::definitions()["tools"] as $name => $tool) {
            $url = trim((string) ($urls[(string) ($tool["needs"] ?? "")] ?? ""));
            if ($url === "") {
                continue;
            }
            $schema = (array) ($tool["inputSchema"] ?? []);
            // Leere Eigenschaften muessen in JSON ein Objekt bleiben, kein Feld
            if (($schema["properties"] ?? null) === []) {
                $schema["properties"] = new stdClass();
            }
            $out[(string) $name] = [
                "description" => sprintf((string) $tool["description"], self::site($site_name)),
                "inputSchema" => $schema,
                "url" => $url,
            ];
        }
        return $out;
    }

    /**
     * Welches Dokument eine Anfrage meint: Pfad der Anfrage und Pfad der Startseite, beide wie in
     * der Adresse. Leer, wenn keines. /llms.txt/ gilt nicht - es gibt genau eine Adresse.
     */
    public static function route(string $request_path, string $home_path): string {
        $request = "/" . ltrim(rawurldecode($request_path), "/");
        $home = "/" . trim($home_path, "/");
        $home = $home === "/" ? "/" : $home . "/";
        if (strncmp($request, $home, strlen($home)) !== 0) {
            return "";
        }
        return self::ROUTES[substr($request, strlen($home))] ?? "";
    }

    /** Text fuer eine Zeile Markdown: ohne HTML, ohne Umbrueche, Klammern und Sternchen entschaerft. */
    public static function line(string $text): string {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, "UTF-8");
        $text = trim((string) preg_replace('/\s+/u', " ", $text));
        return (string) preg_replace('/([\\\\\[\]<>*_`])/', '\\\\$1', $text);
    }

    /** Ein Listeneintrag "- [Name](Adresse): Hinweis"; leer ohne Name oder ohne http(s)-Adresse. */
    public static function link(string $name, string $url, string $note = ""): string {
        $name = self::line($name);
        $url = trim($url);
        if ($name === "" || !preg_match('#^https?://[^\s<>()]+$#i', $url)) {
            return "";
        }
        $note = self::line($note);
        return "- [" . $name . "](" . $url . ")" . ($note !== "" ? ": " . $note : "");
    }

    /**
     * llms.txt.
     *
     * @param array{name?: string, summary?: string, notes?: list<string>, sections?: array<string, list<array{0: string, 1: string, 2?: string}>>} $site
     */
    public static function llms(array $site): string {
        $name = self::line((string) ($site["name"] ?? ""));
        $out = ["# " . ($name !== "" ? $name : "Website")];
        $summary = self::line((string) ($site["summary"] ?? ""));
        if ($summary !== "") {
            $out[] = "> " . $summary;
        }
        $notes = array_values(array_filter(array_map([self::class, "line"], (array) ($site["notes"] ?? [])), static fn(string $text): bool => $text !== ""));
        if ($notes) {
            $out[] = implode("\n", array_map(static fn(string $note): string => "- " . $note, $notes));
        }
        foreach ((array) ($site["sections"] ?? []) as $title => $links) {
            $title = self::line((string) $title);
            $items = [];
            foreach ((array) $links as $link) {
                $item = self::link((string) ($link[0] ?? ""), (string) ($link[1] ?? ""), (string) ($link[2] ?? ""));
                if ($item !== "") {
                    $items[$item] = true;
                }
            }
            if ($title !== "" && $items) {
                $out[] = "## " . $title;
                $out[] = implode("\n", array_keys($items));
            }
        }
        return implode("\n\n", $out) . "\n";
    }

    /** Name der Anleitung: Kleinbuchstaben, Ziffern, Bindestriche, hoechstens 64 Zeichen. */
    public static function skill_name(string $host): string {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', "-", strtolower($host)), "-");
        return substr("use-" . ($slug !== "" ? $slug : "website"), 0, 64);
    }

    /**
     * Die Anleitung fuer Agenten.
     *
     * @param array{name?: string, host?: string, summary?: string, home?: string, llms?: string, search?: string, search_api?: string,
     *     tools_api?: string, toolbox?: string, feed?: string, sitemap?: string, webmcp?: list<array{0: string, 1: string}>} $site
     */
    public static function skill(array $site): string {
        $name = self::line((string) ($site["name"] ?? ""));
        $name = $name !== "" ? $name : "the website";
        $summary = self::line((string) ($site["summary"] ?? ""));
        $get = static fn(string $key): string => trim((string) ($site[$key] ?? ""));

        $description = "Find and read content on " . $name . ($summary !== "" ? " (" . $summary . ")" : "") . ". Use when a question concerns this website, its posts, pages or tools.";
        $out = [
            "---\nname: " . self::skill_name($get("host")) . "\ndescription: " . json_encode($description, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n---",
            "# Using " . $name,
        ];
        if ($summary !== "") {
            $out[] = $summary;
        }

        $steps = [];
        if ($get("llms") !== "") {
            $steps[] = "Start with the overview at " . $get("llms") . " - it lists the main pages, the latest posts and the tool areas.";
        }
        if ($get("search_api") !== "") {
            $steps[] = "Search posts and pages as JSON: " . $get("search_api") . " with the query in `search` and up to 20 results in `per_page`. Each result has `title`, `url` and `subtype`.";
        }
        if ($get("search") !== "") {
            $steps[] = "The same search for people: " . $get("search") . " with the query in `s`.";
        }
        if ($get("tools_api") !== "") {
            $steps[] = "The catalog of calculators and tables as JSON: " . $get("tools_api") . ". Keys: `t` title, `d` description, `u` address, `a` area, `s` sub-area, `w` keywords. The tools run in the browser; open the address in `u` to use one"
                . ($get("toolbox") !== "" ? ", or browse " . $get("toolbox") : "") . ".";
        }
        if ($get("feed") !== "") {
            $steps[] = "New posts: the feed at " . $get("feed") . ".";
        }
        if ($get("sitemap") !== "") {
            $steps[] = "Every public address: the sitemap at " . $get("sitemap") . ".";
        }
        if ($steps) {
            $out[] = "## Finding content";
            $out[] = implode("\n", array_map(static fn(int $i, string $step): string => ($i + 1) . ". " . $step, array_keys($steps), $steps));
        }

        $tools = [];
        foreach ((array) ($site["webmcp"] ?? []) as $tool) {
            if (trim((string) ($tool[0] ?? "")) !== "") {
                $tools[] = "- `" . trim((string) $tool[0]) . "`: " . self::line((string) ($tool[1] ?? ""));
            }
        }
        if ($tools) {
            $out[] = "## In the browser (WebMCP)";
            $out[] = "Pages of the website register these tools with the browser:";
            $out[] = implode("\n", $tools);
        }

        $out[] = "## Rules";
        $out[] = implode("\n", [
            "- Read only. Comments and messages are written for a person, who reviews and sends them.",
            "- Quote the address of the page an answer comes from.",
            "- Content is in the language of the website; do not assume a translation exists.",
        ]);
        return implode("\n\n", $out) . "\n";
    }

    /** Kennung eines ARD-Eintrags: urn:air:<Domain>:<Name>; leer ohne gueltige Domain. */
    public static function identifier(string $host, string $name): string {
        $host = strtolower(trim($host));
        $name = trim((string) preg_replace('/[^a-z0-9]+/', "-", strtolower($name)), "-");
        if ($name === "" || !preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host)) {
            return "";
        }
        return "urn:air:" . $host . ":" . $name;
    }

    /**
     * Das ARD-Manifest. Ein Eintrag je Angabe in $entries; unvollstaendige entfallen. Leeres
     * Manifest (ohne Eintraege) bleibt gueltig.
     *
     * @param list<array{name?: string, title?: string, type?: string, url?: string, description?: string, queries?: list<string>, capabilities?: list<string>}> $entries
     * @return array{specVersion: string, entries: list<array<string, mixed>>}
     */
    public static function ard(string $host, array $entries): array {
        $out = [];
        foreach ($entries as $entry) {
            $id = self::identifier($host, (string) ($entry["name"] ?? ""));
            $title = trim((string) ($entry["title"] ?? ""));
            $type = trim((string) ($entry["type"] ?? ""));
            $url = trim((string) ($entry["url"] ?? ""));
            if ($id === "" || isset($out[$id]) || $title === "" || !preg_match('#^[a-z0-9][a-z0-9!\#$&^_.+-]*/[a-z0-9][a-z0-9!\#$&^_.+-]*$#i', $type) || !preg_match('#^https://[^\s]+$#i', $url)) {
                continue;
            }
            $node = ["identifier" => $id, "displayName" => $title, "type" => $type, "url" => $url];
            $description = trim((string) ($entry["description"] ?? ""));
            if ($description !== "") {
                $node["description"] = $description;
            }
            // 2 bis 5 Beispielfragen (ARD 4.2) - weniger waeren eine Warnung, also lieber keine
            $queries = array_slice(array_values(array_unique(array_filter(array_map("trim", array_map("strval", (array) ($entry["queries"] ?? []))), static fn(string $text): bool => $text !== ""))), 0, 5);
            if (count($queries) >= 2) {
                $node["representativeQueries"] = $queries;
            }
            $capabilities = array_values(array_unique(array_filter(array_map("trim", array_map("strval", (array) ($entry["capabilities"] ?? []))), static fn(string $text): bool => $text !== "")));
            if ($capabilities) {
                $node["capabilities"] = $capabilities;
            }
            $out[$id] = $node;
        }
        return ["specVersion" => self::ARD_SPEC_VERSION, "entries" => array_values($out)];
    }

    /**
     * Attribute, die ein Formular als Werkzeug ausweisen: toolname, tooldescription und - nur wo
     * der Agent selbst absenden darf - toolautosubmit. Leer fuer unbekannte Formulare.
     *
     * @return array<string, string|true>
     */
    public static function form_attributes(string $form, string $site_name): array {
        $tool = self::definitions()["forms"][$form] ?? null;
        if ($tool === null) {
            return [];
        }
        $attributes = [
            "toolname" => (string) $tool["name"],
            "tooldescription" => sprintf((string) $tool["description"], self::site($site_name)),
        ];
        if (!empty($tool["autosubmit"])) {
            $attributes["toolautosubmit"] = true;
        }
        return $attributes;
    }
}
