<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-catalog-pages.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht und Einzelseite eines Inhaltstyps mit eigenem Verzeichnis (Post-Types-Plugin: "Fehler und
 * Loesungen", "Ratgeber", "Mediathek"): welcher Bereich gerade gilt, Titel, Brotkruemel, Canonical, Beschreibung und die
 * Vorschlaege der Suche im Header. Was ein Inhaltstyp darueber hinaus zeigt, steht in seiner eigenen Datei
 * (solutions.php, guides.php, media.php). Ohne Plugin oder mit einer aelteren Version bleibt alles still.
 */
defined("ABSPATH") || exit;

final class DJS_Catalog_Pages {
    /** Der Bereich der aufgerufenen Uebersicht; false = noch nicht bestimmt */
    private array|null|false $area = false;

    /**
     * $config:
     *   feature      add_theme_support - das Plugin ueberlaesst damit Uebersicht und Bereiche dem Theme
     *   type         Name der Konstante mit dem Inhaltstyp
     *   taxonomy     Name der Konstante mit seiner Taxonomie
     *   none         Name der Konstante mit dem Kurznamen fuer Eintraege ohne Bereich
     *   catalog      Funktion: Eintraege (mit Angabe "own" oder "network")
     *   groups       Funktion: Eintraege nach Bereich
     *   hub          Funktion: gemeinsame Uebersicht der Hauptseite
     *   scope        Funktion: zeigt diese Seite die eigenen Eintraege oder die des Netzwerks?
     *   archive      Funktion: Adresse der Uebersicht, auf Wunsch mit Bereich
     *   default_icon Funktion: Symbol ohne eigenes
     *   param        Parameter des Bereichs in der Adresse
     *   settings     Anfang der Einstellungen (<settings>_archive_title, <settings>_archive_intro)
     *   title        Titel ohne Einstellung (Funktion, damit die Sprache schon feststeht)
     *   route        Adresse der Vorschlaege (djs/v1/<route>)
     *   scope_filter Filter fuer ihren Umfang ("own" oder "network")
     *   suggest      Funktion(Eintrag): ein Vorschlag - t Titel, d Kurztext, u Adresse, a Kennung, s Bereich,
     *                h Domain, i Symbol, w Suchbegriffe
     *   part         Ordner in template-parts/ (hit.php: ein Eintrag als Zeile)
     *   area_name    Funktion(Eintrag): Name des Bereichs
     *   similar      Ueberschrift ueber aehnlichen Eintraegen (Funktion)
     *   related      Funktion(Beitrags-ID, Anzahl): weitere Eintraege desselben Bereichs, wie sie die Seite eines Eintrags zeigt
     *   badge        Funktion(Eintrag): Kennung vor dem Titel, z. B. der Fehlercode
     *   keywords     Funktion(Eintrag): Schlagwoerter fuer <meta name="keywords">
     *   about        Ein Satz auf Englisch fuer Programme (llms.txt)
     * Auf Wunsch:
     *   all          Funktion wie catalog, dazu Eintraege, die eine Seite haben, aber nicht in der Uebersicht stehen
     *   index        Funktion: das Verzeichnis (DJS_Network_Index) - sagt, ob es Eintraege gibt, ohne sie zu laden
     *   shown        Funktion(Eintrag): der Eintrag, wie ihn die Website zeigt, z. B. unter einem gemeinsamen Bereich
     *   moved        Funktion(Kurzname): der Bereich, unter dem ein frueherer jetzt steht, "" ohne; seine Adresse zeigt diesen
     *   page         Funktion: die aufgerufene Seite unterhalb der Uebersicht ["title", "url", "intro", "entries"] oder null
     *   stations     Funktion(Beitrags-ID): Stationen vor dem Eintrag statt seines Bereichs, je ["label", "url"]; leer = der Bereich
     *   area_page    Funktion(Bereich): der Bereich innerhalb einer Unterseite ["title", "url", "entries"] oder null
     *   in_menu_group false: behaelt im Hauptmenue seinen eigenen Punkt (functions/menu/catalog_menu.php); ohne Angabe true
     *   above        Funktion: Stationen zwischen der Uebersicht und der Seite eines Bereichs, je ["label", "url"]
     */
    public function __construct(private array $config) {
    }

    private function call(string $name, ...$args) {
        return $this->config[$name](...$args);
    }

    /** Eintraege aus einer Funktion der Einstellungen (catalog, all), wie die Website sie zeigt (shown). */
    private function load(string $name, ...$args): array {
        $entries = $this->call($name, ...$args);
        return isset($this->config["shown"]) ? array_map($this->config["shown"], $entries) : $entries;
    }

    private function type(): string {
        return (string) constant($this->config["type"]);
    }

    private function taxonomy(): string {
        return (string) constant($this->config["taxonomy"]);
    }

    private function setting(string $key): string {
        return trim((string) djs_pt()?->get($this->config["settings"] . "_" . $key));
    }

    public function available(): bool {
        return defined($this->config["type"]) && is_callable($this->config["catalog"]);
    }

    public function is_single(): bool {
        return $this->available() && is_singular($this->type());
    }

    /** Ist das ein Beitrag dieses Inhaltstyps? */
    public function owns(string $post_type): bool {
        return $this->available() && $post_type === $this->type();
    }

    /** Uebersicht: Archiv des Inhaltstyps oder Seite eines Bereichs. */
    public function is_overview(): bool {
        return $this->available() && (is_post_type_archive($this->type()) || is_tax($this->taxonomy()));
    }

    /* ---------- Eintraege und Bereiche ---------- */

    /**
     * Eintraege eines Bereichs (Kurzname), auch eines Unterbegriffs ("outlook" unter "office"); ohne Angabe alle.
     *
     * @return array<int, array<string, mixed>>
     */
    public function entries(string $area = ""): array {
        $entries = $this->load("catalog");
        if ($area === "") {
            return $entries;
        }
        return array_values(array_filter($entries, fn(array $entry): bool => in_array($area, $this->slugs($entry), true)));
    }

    /** Kurznamen der Bereiche eines Eintrags: oberste Ebene, dann der Unterbegriff. */
    public function slugs(array $entry): array {
        $top = (string) ($entry["area"]["slug"] ?? constant($this->config["none"]));
        $sub = (string) ($entry["sub"]["slug"] ?? "");
        return $sub !== "" ? [$top, $sub] : [$top];
    }

    /** Alle Eintraege mit einer Seite, auch die, die in der Uebersicht fehlen. */
    private function all(): array {
        return $this->load(isset($this->config["all"]) ? "all" : "catalog");
    }

    /** Gibt es Eintraege? Das fragt jede Seite der Website (Suche im Header, Menue). */
    private function any(bool $network): bool {
        $index = isset($this->config["index"]) ? $this->call("index") : null;
        return is_object($index) && method_exists($index, "any")
            ? $index->any($network)
            : (bool) $this->call("catalog", $network ? "network" : "own");
    }

    /** Die aufgerufene Seite unterhalb der Uebersicht, sonst null. */
    private function page(): ?array {
        return isset($this->config["page"]) && $this->is_overview() ? $this->call("page") : null;
    }

    /** Der aufgerufene Bereich als Teil einer Unterseite, sonst null. */
    private function area_page(): ?array {
        $area = isset($this->config["area_page"]) ? $this->area() : null;
        return $area ? $this->call("area_page", $area) : null;
    }

    /** Der Katalog-Eintrag zu einem Beitrag dieser Seite (Suche, Vorschaubild); null, wenn er fehlt. */
    public function entry(int $post_id): ?array {
        foreach ($this->available() ? $this->all() : [] as $entry) {
            if ((int) $entry["id"] === $post_id && (int) $entry["blog_id"] === get_current_blog_id()) {
                return $entry;
            }
        }
        return null;
    }

    /** Das Symbol des Bereichs eines Eintrags, sonst das des Inhaltstyps. */
    public function icon(array $entry): string {
        $icon = (string) ($entry["sub"]["icon"] ?? "") ?: (string) ($entry["area"]["icon"] ?? "");
        return $icon !== "" ? $icon : $this->call("default_icon");
    }

    /**
     * Der Bereich, auf den die Uebersicht gerade eingeschraenkt ist (?<param>=<Kurzname> oder die Seite des
     * Bereichs) - sonst null. Ein unbekannter Bereich in der Adresse zaehlt nicht.
     *
     * @return array{slug: string, name: string, icon: string}|null
     */
    public function area(): ?array {
        if ($this->area === false) {
            if (!did_action("wp")) {
                return null;
            }
            $this->area = $this->is_overview() ? $this->find_area() : null;
        }
        return $this->area;
    }

    private function find_area(): ?array {
        $term = is_tax($this->taxonomy()) ? get_queried_object() : null;
        $slug = sanitize_title(djs_request_text($this->config["param"]));
        $slug = $slug !== "" ? $slug : ($term instanceof WP_Term ? rawurldecode($term->slug) : "");
        if ($slug === "") {
            return null;
        }
        $area = $this->named_area($slug);
        if (!$area && isset($this->config["moved"]) && ($moved = $this->call("moved", $slug)) !== "") {
            $area = $this->named_area($moved);
        }
        // Seite eines Bereichs, der noch keinen Eintrag hat
        return $area ?? ($term instanceof WP_Term ? ["slug" => $slug, "name" => $term->name, "icon" => $this->call("default_icon")] : null);
    }

    /** Der Bereich mit diesem Kurznamen, sofern es dort Eintraege gibt. */
    private function named_area(string $slug): ?array {
        foreach ($this->call("groups", $this->all()) as $top) {
            if ($top["slug"] === $slug) {
                return ["slug" => $slug, "name" => $top["name"], "icon" => $top["icon"]];
            }
            foreach ($top["entries"] as $entry) {
                if (($entry["sub"]["slug"] ?? "") === $slug) {
                    $icon = (string) ($entry["sub"]["icon"] ?? "");
                    return ["slug" => $slug, "name" => (string) $entry["sub"]["name"], "icon" => $icon !== "" ? $icon : $top["icon"]];
                }
            }
        }
        return null;
    }

    /** Zeile ueber dem Titel (Vorschaubild): Bereich und Kennung. */
    public function kicker(array $entry): string {
        return implode(" · ", array_filter([$this->call("area_name", $entry), $this->call("badge", $entry)]));
    }

    /** Schlagwoerter der aufgerufenen Einzelseite fuer <meta name="keywords">; hinter einem Passwort keine. */
    public function keywords(): string {
        $post_id = get_queried_object_id();
        $entry   = post_password_required($post_id) ? null : $this->entry($post_id);
        return $entry ? implode(", ", array_unique(array_filter($this->call("keywords", $entry)))) : "";
    }

    /** Ein Eintrag als Zeile. $args: siehe template-parts/catalog/hit.php */
    public function show_hit(array $entry, array $args = []): void {
        get_template_part("template-parts/" . $this->config["part"] . "/hit", null, ["entry" => $entry] + $args);
    }

    /**
     * Die Uebersicht und ihre Bereiche fuer Programme (llms.txt): [Titel, Adresse, Beschreibung]; leer ohne
     * Eintraege.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public function outline(): array {
        $entries = $this->load("catalog");
        if (!$entries) {
            return [];
        }
        $links = [[djs_tool_plain($this->title()), $this->call("archive"), $this->config["about"]]];
        foreach ($this->call("groups", $entries) as $slug => $group) {
            $count   = count($group["entries"]);
            $links[] = [djs_tool_plain((string) $group["name"]), $this->call("archive", rawurlencode((string) $slug)), $count === 1 ? "1 entry" : $count . " entries"];
        }
        return $links;
    }

    /* ---------- Titel, Adressen, Texte ---------- */

    public function title(): string {
        $title = $this->setting("archive_title");
        return $title !== "" ? $title : $this->call("title");
    }

    /** Nennt die aufgerufene Einzelseite selbst weitere Eintraege ("Mehr zu ...")? */
    public function shows_related(): bool {
        return $this->is_single() && $this->call("related", get_queried_object_id(), 1) !== [];
    }

    /** Ueberschrift ueber aehnlichen Eintraegen (Jetpack). */
    public function similar(): string {
        return $this->call("similar");
    }

    /**
     * Adressen, unter denen die Uebersicht im Menue stehen kann: die eigene und die gemeinsame.
     *
     * @return string[]
     */
    public function urls(): array {
        return array_values(array_unique([$this->call("archive"), $this->box()["url"]]));
    }

    /** Fuehrt ein Menuepunkt zur Uebersicht - als Archiv des Inhaltstyps oder als Link mit ihrer Adresse? */
    public function is_menu_target(object $item): bool {
        $type = (string) ($item->type ?? "");
        if ($type === "post_type_archive") {
            return $this->owns((string) ($item->object ?? ""));
        }
        return $type === "custom" && $this->available()
            && in_array(untrailingslashit((string) ($item->url ?? "")), array_map("untrailingslashit", $this->urls()), true);
    }

    /** Steht die Uebersicht im Hauptmenue unter dem gemeinsamen Punkt? */
    public function in_menu_group(): bool {
        return (bool) ($this->config["in_menu_group"] ?? true);
    }

    /** Einleitung aus den Einstellungen (HTML, wie eingegeben). */
    public function intro(): string {
        return $this->setting("archive_intro");
    }

    /** Titel fuer Banner und Browser: der Name der Uebersicht, in der Ansicht eines Bereichs mit diesem. */
    public function heading(): string {
        $page = $this->page();
        if ($page) {
            return $page["title"];
        }
        $area = $this->area();
        return ($this->area_page()["title"] ?? $this->title()) . ($area ? " – " . $area["name"] : "");
    }

    /**
     * Station der Uebersicht fuer Brotkruemel und Verweise eines Eintrags: die gemeinsame der Hauptseite,
     * sobald sie die Eintraege aller Seiten zeigt, sonst die eigene.
     *
     * @return array{label: string, url: string}
     */
    public function box(string $area = ""): array {
        $hub = $this->call("hub");
        if ($hub) {
            return ["label" => $hub["title"], "url" => $area !== "" ? add_query_arg($this->config["param"], rawurlencode($area), $hub["url"]) : $hub["url"]];
        }
        return ["label" => $this->title(), "url" => $this->call("archive", rawurlencode($area))];
    }

    /**
     * Meta-Beschreibung der Uebersicht: die Beschreibung des Bereichs bzw. die Einleitung aus den
     * Einstellungen. Hat ein Bereich oder eine Unterseite keine, nennt sie die neuesten Eintraege. Leer ausserhalb.
     */
    public function description(): string {
        if (!$this->is_overview()) {
            return "";
        }
        $page = $this->page();
        $area = $page ? null : $this->area();
        $text = trim(wp_strip_all_tags($page ? $page["intro"] : ($area ? (is_tax($this->taxonomy()) ? (string) term_description() : "") : $this->intro()), true));
        if ($text === "" && ($page || $area)) {
            $shown  = $page["entries"] ?? $this->area_page()["entries"] ?? $this->entries($area["slug"] ?? "");
            $titles = array_map(static fn(array $entry): string => (string) $entry["title"], array_slice($shown, 0, 5));
            $text   = $this->heading() . ($titles ? ": " . implode(", ", $titles) : "");
        }
        return djs_trim_description(djs_tool_plain($text));
    }

    /**
     * Adresse der Uebersicht ohne Ansicht: Alle Ansichten zeigen dieselben Eintraege. Ein Bereich ist eine
     * eigene Seite - unter ?<param>=, denn nur so gibt es auch die Bereiche der anderen Seiten im Netzwerk;
     * die Seite des Begriffs zeigt dasselbe und verweist dorthin.
     */
    public function canonical(): string {
        if (!$this->is_overview()) {
            return "";
        }
        $page = $this->page();
        if ($page) {
            return $page["url"];
        }
        $area = $this->area();
        return $this->area_page()["url"] ?? $this->call("archive", $area ? rawurlencode($area["slug"]) : "");
    }

    /* Start > Uebersicht > Bereich > Eintrag */
    private function trail(array $trail): array {
        if (!$trail) {
            return $trail;
        }
        if ($this->is_single()) {
            $post_id = get_queried_object_id();
            $box     = $this->box();
            $out     = [$trail[0], ["label" => esc_html($box["label"]), "url" => $box["url"]]];
            $between = $this->stations("stations", $post_id);
            $path    = $between ? [] : djs_tools_area_path($post_id, $this->taxonomy());
            if ($between) {
                $out = array_merge($out, $between);
            } elseif ($path) {
                $out[] = ["label" => esc_html((string) $path[0]["name"]), "url" => $this->box((string) $path[0]["slug"])["url"]];
            }
            $out[] = ["label" => esc_html(get_the_title($post_id))];
            return $out;
        }
        if ($this->is_overview()) {
            $page  = $this->page();
            $area  = $page ? ["name" => $page["title"]] : $this->area();
            $title = esc_html($this->title());
            return $area
                ? [$trail[0], ["label" => $title, "url" => $this->call("archive")], ...($page ? [] : $this->stations("above")), ["label" => esc_html($area["name"])]]
                : [$trail[0], ["label" => $title]];
        }
        return $trail;
    }

    /** Stationen aus einer Funktion der Einstellungen, maskiert; ohne sie keine. */
    private function stations(string $name, ...$args): array {
        return array_map(
            static fn(array $station): array => ["label" => esc_html($station["label"]), "url" => $station["url"]],
            isset($this->config[$name]) ? $this->call($name, ...$args) : []
        );
    }

    /* ---------- Suche im Header ---------- */

    /** Umfang der Vorschlaege: wie bei den Tools das Netzwerk, wenn es eine gemeinsame Uebersicht gibt. */
    private function suggest_scope(): string {
        $network = is_multisite() && ($this->call("scope") === "network" || $this->call("hub"));
        return (string) apply_filters($this->config["scope_filter"], $network ? "network" : "own");
    }

    /**
     * Adresse der Vorschlagsliste (JSON); leer, wenn es keine Eintraege gibt. Mit der Version des Themes: Browser heben
     * die Liste auf, und eine aeltere kennt neue Angaben noch nicht.
     */
    public function suggest_url(): string {
        return $this->available() && $this->any($this->suggest_scope() === "network")
            ? add_query_arg("v", (string) wp_get_theme(get_template())->get("Version"), rest_url("djs/v1/" . $this->config["route"])) : "";
    }

    /* Aufbau wie djs/v1/tools (tools.php). Geholt wird die Liste erst, wenn jemand sucht. */
    private function register_route(): void {
        register_rest_route("djs/v1", "/" . $this->config["route"], [
            "methods"             => "GET",
            "permission_callback" => "__return_true",
            "callback"            => function (): WP_REST_Response {
                $response = new WP_REST_Response(array_map($this->config["suggest"], $this->load("catalog", $this->suggest_scope())));
                $response->header("Cache-Control", "public, max-age=600");
                return $response;
            },
        ]);
    }

    /* ---------- Anmelden ---------- */

    public function hooks(): void {
        add_action("after_setup_theme", function (): void {
            add_theme_support($this->config["feature"]);
        });

        add_filter("djs_breadcrumb_trail", fn(array $trail): array => $this->trail($trail));

        add_filter("document_title_parts", function (array $parts): array {
            if ($this->is_overview()) {
                $parts["title"] = $this->heading();
            }
            return $parts;
        });

        add_action("wp_head", function (): void {
            $url = function_exists("djs_seo_plugin_active") && djs_seo_plugin_active() ? "" : $this->canonical();
            if ($url !== "") {
                echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
            }
        }, 5);

        // Die Seiten der Bereiche verweisen mit ihrem Canonical auf ?<param>= - in der Sitemap waeren sie
        // ein Widerspruch dazu.
        add_filter("wp_sitemaps_taxonomies", function ($taxonomies) {
            if (is_array($taxonomies) && $this->available()) {
                unset($taxonomies[$this->taxonomy()]);
            }
            return $taxonomies;
        });

        // Keine Blog-Liste fuer Suchmaschinen (Plugin "Schema & Structured Data for WP"): Die Uebersicht hat
        // ihre eigene (ItemList), siehe tools.php.
        add_filter("djs_schema_plugin_overrides", function (array $overrides): array {
            if ($this->is_overview()) {
                $overrides["saswp_archive_schema"] = 0;
            }
            return $overrides;
        });

        // Sprachverweise (hreflang) behalten den Bereich, aber nicht die Ansicht - wie der Canonical.
        add_filter("djs_ml_hreflang_query_args", function ($keep) {
            if (is_array($keep) && $this->is_overview() && $this->area()) {
                $keep[] = $this->config["param"];
            }
            return $keep;
        });

        add_action("rest_api_init", function (): void {
            if ($this->available()) {
                $this->register_route();
            }
        });
    }
}
