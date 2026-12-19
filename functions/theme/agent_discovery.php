<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : agent_discovery.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Die Website fuer KI-Agenten (Customizer "Help AI agents use the website", Vorgabe: an):
 *   /llms.txt                                        Ueberblick in Markdown
 *   /.well-known/ard.json                            ARD-Manifest, im <head> als rel="ard" verlinkt
 *   /.well-known/agent-skills/site-guide/SKILL.md    Anleitung, auf die das Manifest zeigt
 *   Formulare (Suche, Kommentar, Kontakt)            toolname/tooldescription (WebMCP, deklarativ)
 *   assets/js/agent.js                               meldet Werkzeuge an (WebMCP), nur in Browsern,
 *                                                    die das koennen
 * Die drei Adressen gibt es nicht als Dateien: das Theme beantwortet sie, je Seite des Netzwerks
 * mit deren Inhalt. Eine Website, die Suchmaschinen aussperrt (Einstellungen > Lesen), bietet
 * auch Agenten nichts an. Inhalte und Regeln: class-agent-discovery.php, agent-tools.json.
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-agent-discovery.php";

/** Ist das Angebot fuer Agenten an? Filter djs_agent_discovery_enabled. */
function djs_agent_discovery_enabled(): bool {
    static $enabled = null;
    if ($enabled === null) {
        $on = (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("agent_discovery_enabled") && (string) get_option("blog_public") !== "0";
        $enabled = (bool) apply_filters("djs_agent_discovery_enabled", $on);
    }
    return $enabled;
}

/** Adresse eines der Dokumente (llms, ard, skill). */
function djs_agent_url(string $document): string {
    $path = array_search($document, DJS_Agent_Discovery::ROUTES, true);
    return $path === false ? "" : home_url("/" . $path);
}

/** Name der Website als Text. */
function djs_agent_site_name(): string {
    return wp_specialchars_decode((string) get_bloginfo("name"), ENT_QUOTES);
}

/** Kurzbeschreibung: der Anfang des Profiltexts, sonst der Untertitel der Website. */
function djs_agent_site_summary(): string {
    $text = function_exists("djs_site_profile_exists") && djs_site_profile_exists() ? DJS_Site_Profile::plain((string) djs_site_profile()["text"], 300) : "";
    return $text !== "" ? $text : wp_specialchars_decode((string) get_bloginfo("description"), ENT_QUOTES);
}

/** Adressen, die Werkzeuge und Anleitung brauchen: search, search_api, tools, llms, feed, sitemap, toolbox. */
function djs_agent_endpoints(): array {
    $tools = function_exists("djs_tool_suggest_url") ? djs_tool_suggest_url() : "";
    $sitemap = function_exists("get_sitemap_url") ? (string) get_sitemap_url("index") : "";
    return (array) apply_filters("djs_agent_endpoints", [
        "search" => home_url("/"),
        "search_api" => rest_url("wp/v2/search"),
        "tools" => $tools,
        "toolbox" => $tools !== "" && function_exists("djs_tool_archive_url") ? djs_tool_archive_url() : "",
        "llms" => djs_agent_url("llms"),
        "feed" => (string) get_bloginfo("rss2_url"),
        "sitemap" => $sitemap,
    ]);
}

/**
 * Die Werkzeuge, die agent.js anmeldet, mit ihrer Adresse.
 *
 * @return array<string, array{description: string, inputSchema: array<string, mixed>, url: string}>
 */
function djs_agent_tools(): array {
    $urls = djs_agent_endpoints();
    return (array) apply_filters("djs_agent_tools", DJS_Agent_Discovery::tools([
        "search" => (string) ($urls["search_api"] ?? ""),
        "tools" => (string) ($urls["tools"] ?? ""),
        "llms" => (string) ($urls["llms"] ?? ""),
    ], djs_agent_site_name()));
}

/**
 * Abschnitte der llms.txt: Titel => Liste aus [Name, Adresse, Hinweis].
 *
 * @return array<string, list<array{0: string, 1: string, 2?: string}>>
 */
function djs_agent_sections(): array {
    $sections = [];

    // Seiten: das Hauptmenue, wie Besucher es sehen - ohne Menue die Seiten der obersten Ebene
    $pages = [];
    $locations = get_nav_menu_locations();
    $items = !empty($locations["primary"]) ? wp_get_nav_menu_items((int) $locations["primary"]) : [];
    foreach (is_array($items) ? $items : [] as $item) {
        $pages[] = [(string) $item->title, (string) $item->url, (string) $item->description];
    }
    if (!$pages) {
        foreach (get_pages(["parent" => 0, "sort_column" => "menu_order,post_title", "number" => 20]) ?: [] as $page) {
            $pages[] = [get_the_title($page), (string) get_permalink($page)];
        }
    }
    $sections["Pages"] = array_slice($pages, 0, 40);

    $posts = [];
    foreach (get_posts(["numberposts" => 10, "post_status" => "publish", "has_password" => false, "suppress_filters" => false]) as $post) {
        $posts[] = [get_the_title($post), (string) get_permalink($post), (string) get_the_date("Y-m-d", $post)];
    }
    $sections["Latest posts"] = $posts;

    if (function_exists("djs_tools_available") && djs_tools_available() && function_exists("djs_tools_menu_tree")) {
        foreach ([DJS_TOOL_KIND_TOOL, DJS_TOOL_KIND_DATA] as $kind) {
            $areas = djs_tools_menu_tree($kind);
            if (!$areas) {
                continue;
            }
            $title = djs_tool_plain(djs_tool_overview_title($kind));
            $links = [[$title, djs_tool_archive_url($kind), $kind === DJS_TOOL_KIND_DATA ? "Reference tables, all areas" : "Calculators and tools that run in the browser, all areas"]];
            foreach ($areas as $slug => $area) {
                $links[] = [djs_tool_plain((string) ($area["name"] ?? "")), djs_tool_archive_url($kind, (string) $slug), (int) ($area["total"] ?? 0) === 1 ? "1 entry" : (int) ($area["total"] ?? 0) . " entries"];
            }
            $sections[$title] = $links;
        }
    }

    if (function_exists("djs_solutions_available") && djs_solutions_available()) {
        $entries = djs_solutions_catalog();
        if ($entries) {
            $title = djs_tool_plain(djs_solution_overview_title());
            $links = [[$title, djs_solution_archive_url(), "Error messages and codes with cause and solution, all systems"]];
            foreach (djs_solutions_by_system($entries) as $slug => $system) {
                $count   = count($system["entries"]);
                $links[] = [djs_tool_plain((string) $system["name"]), djs_solution_archive_url(rawurlencode((string) $slug)), $count === 1 ? "1 entry" : $count . " entries"];
            }
            $sections[$title] = $links;
        }
    }

    $urls = djs_agent_endpoints();
    $sections["Optional"] = [
        ["Feed", (string) ($urls["feed"] ?? ""), "New posts (RSS)"],
        ["Sitemap", (string) ($urls["sitemap"] ?? ""), "Every public address"],
        ["Guide for agents", djs_agent_url("skill"), "How to search this website and use its tools"],
    ];
    return (array) apply_filters("djs_agent_sections", $sections);
}

/** Inhalt eines Dokuments (llms, skill, ard) als Text. Filter djs_agent_document. */
function djs_agent_document(string $document): string {
    $name = djs_agent_site_name();
    $summary = djs_agent_site_summary();
    $urls = djs_agent_endpoints();
    $host = (string) wp_parse_url(home_url("/"), PHP_URL_HOST);
    $webmcp = [];
    foreach (djs_agent_tools() as $tool => $definition) {
        $webmcp[] = [(string) $tool, (string) $definition["description"]];
    }
    foreach (DJS_Agent_Discovery::definitions()["forms"] as $form => $definition) {
        $webmcp[] = [(string) $definition["name"], (string) DJS_Agent_Discovery::form_attributes((string) $form, $name)["tooldescription"]];
    }

    switch ($document) {
        case "llms":
            $text = DJS_Agent_Discovery::llms([
                "name" => $name,
                "summary" => $summary,
                "notes" => ["Language: " . str_replace("_", "-", (string) get_locale()), "Address: " . home_url("/")],
                "sections" => djs_agent_sections(),
            ]);
            break;
        case "skill":
            $text = DJS_Agent_Discovery::skill([
                "name" => $name,
                "host" => $host,
                "summary" => $summary,
                "llms" => (string) ($urls["llms"] ?? ""),
                "search" => (string) ($urls["search"] ?? ""),
                "search_api" => (string) ($urls["search_api"] ?? ""),
                "tools_api" => (string) ($urls["tools"] ?? ""),
                "toolbox" => (string) ($urls["toolbox"] ?? ""),
                "feed" => (string) ($urls["feed"] ?? ""),
                "sitemap" => (string) ($urls["sitemap"] ?? ""),
                "webmcp" => $webmcp,
            ]);
            break;
        case "ard":
            $entries = (array) apply_filters("djs_agent_ard_entries", [[
                "name" => "site-guide",
                "title" => "Guide to " . $name,
                "type" => DJS_Agent_Discovery::SKILL_TYPE,
                "url" => djs_agent_url("skill"),
                "description" => "How an agent finds and reads the content of " . $name . ($summary !== "" ? " - " . $summary : "") . ".",
                "queries" => array_merge(
                    ["What is " . $name . " about?", "Find posts on " . $name . " about a topic", "What is new on " . $name . "?"],
                    ($urls["tools"] ?? "") !== "" ? ["Which calculators and tables does " . $name . " offer?"] : []
                ),
                "capabilities" => array_column($webmcp, 0),
            ]]);
            $text = (string) wp_json_encode(DJS_Agent_Discovery::ard($host, $entries), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
            break;
        default:
            $text = "";
    }
    return (string) apply_filters("djs_agent_document", $text, $document);
}

/*
 * Auslieferung. parse_request laeuft, bevor WordPress nach Beitraegen sucht - die Adressen gibt es
 * dort nicht, es kaeme die Fehlerseite. Keine Rewrite-Regeln: nichts zu leeren, auf keiner Seite.
 */
add_action("parse_request", static function (): void {
    $document = DJS_Agent_Discovery::route(
        (string) wp_parse_url((string) wp_unslash($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH),
        (string) wp_parse_url(home_url("/"), PHP_URL_PATH)
    );
    if ($document === "" || !djs_agent_discovery_enabled()) {
        return;
    }
    $text = djs_agent_document($document);
    if ($text === "") {
        return;
    }
    status_header(200);
    header("Content-Type: " . DJS_Agent_Discovery::CONTENT_TYPES[$document]);
    header("Cache-Control: public, max-age=3600");
    header("X-Robots-Tag: noindex");
    header("Access-Control-Allow-Origin: *");
    echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown bzw. JSON, kein HTML
    exit;
}, 0);

/* Das Manifest im <head> verlinken (ARD 5.1). */
add_action("wp_head", static function (): void {
    if (djs_agent_discovery_enabled()) {
        echo '<link rel="ard" href="' . esc_url(djs_agent_url("ard")) . '">' . "\n";
    }
}, 4);

/* -------------------------------------------------------------------------
 *  Formulare als Werkzeug (WebMCP, deklarativ)
 * ---------------------------------------------------------------------- */

/**
 * Attribute fuer das <form>-Tag eines Formulars (search, comment, contact). Jedes Werkzeug gibt es
 * je Seite einmal: steht die Suche im Header und noch einmal in der Seitenleiste, traegt nur das
 * erste Formular den Namen - zwei Werkzeuge gleichen Namens kann ein Agent nicht unterscheiden.
 *
 * @return array<string, string|true>
 */
function djs_agent_form_attributes(string $form): array {
    static $used = [];
    if (isset($used[$form]) || !djs_agent_discovery_enabled()) {
        return [];
    }
    $attributes = DJS_Agent_Discovery::form_attributes($form, djs_agent_site_name());
    if ($attributes) {
        $used[$form] = true;
    }
    return $attributes;
}

/** Dieselben Attribute als Text fuers Template, mit fuehrendem Leerzeichen. */
function djs_agent_form_attrs(string $form): string {
    $html = "";
    foreach (djs_agent_form_attributes($form) as $name => $value) {
        $html .= " " . $name . ($value === true ? "" : '="' . esc_attr((string) $value) . '"');
    }
    return $html;
}

/** Beschreibung eines Felds fuers Template (toolparamdescription), mit fuehrendem Leerzeichen. */
function djs_agent_field_attr(string $field): string {
    $text = (string) (DJS_Agent_Discovery::definitions()["fields"][$field] ?? "");
    return $text !== "" && djs_agent_discovery_enabled() ? ' toolparamdescription="' . esc_attr($text) . '"' : "";
}

/**
 * Fertiges HTML (Suchblock, Kommentarformular): das erste <form> wird zum Werkzeug, beschriebene
 * Felder bekommen ihre Beschreibung. Ohne Formular bleibt das HTML, wie es ist.
 */
function djs_agent_form_html(string $html, string $form): string {
    if (!djs_agent_discovery_enabled() || stripos($html, "<form") === false) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor($html);
    if (!$tags->next_tag(["tag_name" => "FORM"])) {
        return $html;
    }
    $attributes = djs_agent_form_attributes($form);
    if (!$attributes) {
        return $html;
    }
    foreach ($attributes as $name => $value) {
        $tags->set_attribute($name, $value);
    }
    $fields = DJS_Agent_Discovery::definitions()["fields"];
    while ($tags->next_tag()) {
        $name = $tags->get_attribute("name");
        if (in_array($tags->get_tag(), ["INPUT", "TEXTAREA", "SELECT"], true) && is_string($name) && isset($fields[$name]) && $tags->get_attribute("toolparamdescription") === null) {
            $tags->set_attribute("toolparamdescription", (string) $fields[$name]);
        }
    }
    return $tags->get_updated_html();
}

add_filter("render_block_core/search", static fn($html) => is_string($html) ? djs_agent_form_html($html, "search") : $html, 20);

/* -------------------------------------------------------------------------
 *  Werkzeuge per Skript (WebMCP, imperativ)
 * ---------------------------------------------------------------------- */

/*
 * agent.js wird nur geladen, wo der Browser Werkzeuge annimmt - alle anderen Besucher laden nichts.
 */
add_action("wp_footer", static function (): void {
    if (!djs_agent_discovery_enabled()) {
        return;
    }
    $tools = djs_agent_tools();
    if (!$tools) {
        return;
    }
    $file = djs_script_file("agent");
    $src = add_query_arg("ver", rawurlencode((string) djs_asset_version($file)), djs_asset_uri($file));
    wp_print_inline_script_tag(
        "(function(d){var m=d.modelContext||navigator.modelContext;if(!m||typeof m.registerTool!=='function')return;"
        . "window.djsAgent=" . wp_json_encode(["tools" => $tools], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ";"
        . "var s=d.createElement('script');s.src=" . wp_json_encode($src, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ";s.async=true;d.head.appendChild(s);})(document);"
    );
}, 30);
