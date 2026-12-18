<?php
/*
 * Created on   : Sun Nov 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : overview.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht der Toolbox bzw. Databox - fuer das Archiv (template-parts/tool/archive.php) und
 * die Seitentemplates "Tools: ..." (template-parts/tool/page.php). Die Daten kommen aus dem
 * Katalog des Post-Types-Plugins.
 *
 * $args:
 *   kind   Rechner oder Tabellen (DJS_TOOL_KIND_TOOL / DJS_TOOL_KIND_DATA)
 *   style  list  = je Bereich ein Kasten mit Linkliste (Aufbau der frueheren, von Hand gepflegten Seite)
 *          tiles = je Bereich eine Flaeche mit Kacheln (Bild oder Icon, Kurztext)
 *          tabs  = wie tiles, aber je Bereich ein Reiter - es steht immer nur ein Bereich da
 *          hub   = Startansicht mit Suche ueber den ganzen Katalog (tools.js, initToolHub), den Listen
 *                  "Beliebt", "Gemerkt" und "Zuletzt benutzt" und je Bereich einer Karte; die Tools
 *                  selbst stehen erst in der Ansicht eines Bereichs (focus), dort als dichte Karten
 *                  je Unterbereich, mit den Unterbereichen als Filter. Wie ihre Karten aufgebaut
 *                  sind, bestimmt der Kachelstil (Customizer, functions/theme/tile_style.php)
 *          Gibt es nur einen Bereich, gilt immer "hub" (djs_tool_overview_style), und die Startansicht
 *          zeigt gleich die Ansicht dieses Bereichs - ohne "Alle zeigen", mit Titel und Adresse der
 *          ganzen Uebersicht
 *   focus  Slug eines Bereichs: list/tiles/hub zeigen dann nur ihn (list/tiles: Unterbereiche als
 *          eigene Kaesten), tabs oeffnet seinen Reiter
 *   base   Adresse dieser Uebersicht ohne ?tab= (fuer "Alle zeigen" und die Reiter)
 *   intro  Einleitung ueber dem Suchfeld (HTML, bereits bereinigt)
 *   other  Hinweis auf die jeweils andere Uebersicht (Databox bzw. Toolbox) zeigen
 *   only   es gibt hier nur den Bereich aus "focus" (Seite fuer einen Bereich): kein "Alle zeigen"
 *
 * Das Suchfeld filtert im Browser (tools.js, initToolFilter) ueber Titel, Kurztext, Bereich und
 * die Suchbegriffe des Tools (data-search). Ebenfalls im Browser: der Stern
 * an jedem Eintrag und die Leiste "Gemerkt" unter dem Suchfeld (tools.js, initToolFavorites).
 * Darunter die Leiste "Beliebt" mit den meistaufgerufenen Tools dieser Uebersicht
 * (djs_tool_popular), jedes mit seiner Zahl der Aufrufe - sie entfaellt, solange es dafuer zu wenige Aufrufe gibt.
 */
defined("ABSPATH") || exit;

$kind    = ($args["kind"] ?? "") === DJS_TOOL_KIND_DATA ? DJS_TOOL_KIND_DATA : DJS_TOOL_KIND_TOOL;
$style   = djs_tool_overview_style($kind, (string) ($args["style"] ?? ""));
djs_use_script("tools");
$base    = (string) ($args["base"] ?? djs_tool_archive_url($kind));
$is_data = $kind === DJS_TOOL_KIND_DATA;
$other   = $is_data ? DJS_TOOL_KIND_TOOL : DJS_TOOL_KIND_DATA;
$catalog = djs_tools_catalog();
$areas   = djs_tools_by_area(djs_tools_of_kind($catalog, $kind));
$focus   = (string) ($args["focus"] ?? "");
$focus   = isset($areas[$focus]) ? $focus : "";
$only    = !empty($args["only"]) && $focus !== "";
$tabs    = $style === "tabs" && count($areas) > 1 && !$only;
// Reiter zeigen immer alle Bereiche; "focus" waehlt dort nur den offenen Reiter.
$active  = $tabs ? ($focus !== "" ? $focus : (string) array_key_first($areas)) : "";
$narrow  = !$tabs && $focus !== "";
$intro   = $narrow && !$only ? "" : trim((string) ($args["intro"] ?? ""));
// Nur ein Bereich (dann gilt immer die Darstellung "hub", djs_tool_overview_style): Die Startansicht
// zeigt gleich die Ansicht dieses Bereichs, nur ohne "Alle zeigen" und mit Titel und Adresse der Uebersicht.
$single  = $style === "hub" && !$narrow && count($areas) === 1;
$other   = !empty($args["other"]) && djs_tools_of_kind($catalog, $other) ? $other : "";

// Tools eines Bereichs nach Unterbereich: zuerst die ohne, dann je Unterbereich eine Gruppe.
$split = static function (array $area): array {
    $parts = ["" => ["slug" => "", "name" => "", "tools" => []]];
    foreach ($area["subs"] as $slug => $name) {
        $parts[$slug] = ["slug" => (string) $slug, "name" => $name, "tools" => []];
    }
    foreach ($area["tools"] as $tool) {
        $slug = (string) ($tool["sub"]["slug"] ?? "");
        $parts[isset($parts[$slug]) ? $slug : ""]["tools"][] = $tool;
    }
    return array_filter($parts, static fn(array $part): bool => (bool) $part["tools"]);
};

// Kaesten: in der Gesamtansicht einer je Bereich, in der Ansicht eines Bereichs einer je Unterbereich.
$boxes = [];
if ($narrow) {
    $area = $areas[$focus];
    foreach ($split($area) as $part) {
        $boxes[] = [
            "id"    => "bereich-" . $area["slug"] . ($part["slug"] !== "" ? "-" . $part["slug"] : ""),
            "slug"  => $area["slug"],
            "name"  => $part["name"] !== "" ? $part["name"] : $area["name"],
            "desc"  => $part["name"] !== "" ? "" : (string) ($area["desc"] ?? ""),
            "parts" => [["slug" => "", "name" => "", "tools" => $part["tools"]]],
        ];
    }
} else {
    foreach ($areas as $area) {
        $boxes[] = ["id" => "bereich-" . $area["slug"], "slug" => (string) $area["slug"], "name" => $area["name"], "desc" => (string) ($area["desc"] ?? ""), "parts" => $split($area)];
    }
}
if (!$boxes) {
    get_template_part("template-parts/content/content", "none");
    return;
}

// Strukturierte Daten: alle Tools dieser Uebersicht in der gezeigten Reihenfolge
$listed = [];
foreach ($boxes as $box) {
    foreach ($box["parts"] as $part) {
        array_push($listed, ...$part["tools"]);
    }
}
// Die Startansicht der Darstellung "hub" zeigt keine Tools, sondern die Bereiche
$newest = $style === "hub" ? djs_tool_newest($kind) : [];
// Darstellung "hub": ?view=new zeigt statt der Bereiche die neuesten Tools (nicht in der Ansicht eines Bereichs)
$fresh  = $newest && !$narrow && ($_GET["view"] ?? "") === "new";
if ($fresh) {
    $listed = $newest;
} elseif ($style === "hub" && !$narrow && !$single) {
    $listed = array_map(static fn(array $area): array => ["title" => $area["name"], "url" => add_query_arg("tab", $area["slug"], $base)], array_values($areas));
}
djs_tool_overview_schema(
    $listed,
    $narrow ? (string) $areas[$focus]["name"] : djs_tool_overview_title($kind) . ($fresh ? " – " . _x("New", "newest tools", "djs-wallstreet-pro") : ""),
    $narrow ? add_query_arg("tab", $focus, $base) : ($fresh ? add_query_arg("view", "new", $base) : $base)
);

$counts = [];
foreach ($boxes as $i => $box) {
    $counts[$i] = array_sum(array_map(static fn(array $part): int => count($part["tools"]), $box["parts"]));
}
$total = array_sum($counts);
$one   = $is_data ? __("table", "djs-wallstreet-pro") : __("tool", "djs-wallstreet-pro");
$many  = $is_data ? __("tables", "djs-wallstreet-pro") : __("tools", "djs-wallstreet-pro");
$popular = djs_tool_popular($kind, $narrow ? $focus : "", $total);

/* Kopf: Einleitung, "Alle zeigen" und Suchleiste - in allen Darstellungen gleich */
$head = static function () use ($intro, $narrow, $only, $base, $is_data, $total, $one, $many, $popular): void {
    if ($intro !== "") { ?>
        <p class="tool-box__intro"><?php echo wp_kses_post($intro); ?></p>
    <?php }
    if ($narrow && !$only) { ?>
        <p class="tool-box__back"><a class="btn btn-primary btn-sm" href="<?php echo esc_url($base); ?>"><?php echo esc_html($is_data ? __("Show all tables", "djs-wallstreet-pro") : __("Show all tools", "djs-wallstreet-pro")); ?></a></p>
    <?php } ?>

    <div class="tool-box__search">
        <label for="tool-box-q"><?php echo esc_html($is_data ? __("Find a table", "djs-wallstreet-pro") : __("Find a tool", "djs-wallstreet-pro")); ?></label>
        <input type="text" id="tool-box-q" data-tool-filter autocomplete="off" spellcheck="false" placeholder="<?php echo esc_attr($is_data ? __("Find a table …", "djs-wallstreet-pro") : __("Find a tool …", "djs-wallstreet-pro")); ?>">
        <span class="tool-box__n" role="status" aria-live="polite" data-tool-count data-total="<?php echo (int) $total; ?>"
            data-one="<?php echo esc_attr($one); ?>" data-many="<?php echo esc_attr($many); ?>" data-of="<?php esc_attr_e("of", "djs-wallstreet-pro"); ?>"><?php echo (int) $total . " " . esc_html($total === 1 ? $one : $many); ?></span>
    </div>

    <section class="tool-favs" aria-labelledby="tool-favs-title" data-tool-favs hidden>
        <h2 class="tool-favs__title" id="tool-favs-title"><?php esc_html_e("Remembered", "djs-wallstreet-pro"); ?></h2>
        <ul class="tool-favs__list"></ul>
    </section>

    <?php if ($popular) { /* haeufigstes Tool zuerst; dahinter klein die Aufrufe im Zeitfenster des Plugins */
        $days = defined("DJS_TOOLS_HITS_DAYS") ? (int) DJS_TOOLS_HITS_DAYS : 30; ?>
        <section class="tool-favs tool-favs--popular" aria-labelledby="tool-popular-title">
            <h2 class="tool-favs__title" id="tool-popular-title"><?php /* translators: heading of the list of the most viewed tools */ echo esc_html_x("Popular", "most viewed tools", "djs-wallstreet-pro"); ?></h2>
            <ol class="tool-favs__list">
                <?php foreach ($popular as $tool) { ?>
                    <li><a href="<?php echo esc_url($tool["url"]); ?>"<?php echo $tool["text"] !== "" ? ' title="' . esc_attr($tool["text"]) . '"' : ""; ?>><?php echo esc_html($tool["title"]); ?></a><?php
                        $hits  = number_format_i18n((int) $tool["hits"]);
                        /* translators: 1: number of views, 2: number of days */
                        $label = sprintf(_n('%1$s view in the last %2$d days', '%1$s views in the last %2$d days', (int) $tool["hits"], "djs-wallstreet-pro"), $hits, $days);
                        ?><span class="tool-favs__hits" title="<?php echo esc_attr($label); ?>"><span aria-hidden="true"><?php echo esc_html($hits); ?></span><span class="screen-reader-text"><?php echo esc_html($label); ?></span></span></li>
                <?php } ?>
            </ol>
        </section>
    <?php }

    if (djs_tool_app_available()) { /* Installieren und offline speichern - sichtbar, wenn der Browser es kann (djs-app-capable) */ ?>
        <div class="tool-app-row" data-tool-app-row data-app-only><?php djs_tool_app_button(); ?></div>
    <?php }
};

/* Fuss: "nichts gefunden" und der Hinweis auf die andere Uebersicht */
$foot = static function (string $class = "") use ($other, $is_data): void { ?>
    <p class="tool-box__empty<?php echo esc_attr($class); ?>" data-tool-empty hidden><?php esc_html_e("Nothing matches your search.", "djs-wallstreet-pro"); ?></p>

    <?php if ($other !== "") { ?>
        <p class="tool-box__other<?php echo esc_attr($class); ?>"><?php
            $link = '<a href="' . esc_url(djs_tool_archive_url($other)) . '">' . esc_html(djs_tool_overview_title($other)) . "</a>";
            /* translators: %s: link to the other overview (Databox or Toolbox) */
            printf(esc_html($is_data ? __("Calculators and generators are in the %s.", "djs-wallstreet-pro") : __("Reference tables are in the %s.", "djs-wallstreet-pro")), $link); ?></p>
    <?php }
};

/* ---- Hub --------------------------------------------------------------- */
if ($style === "hub") {
    $recent  = djs_tool_recent_enabled();
    $days    = defined("DJS_TOOLS_HITS_DAYS") ? (int) DJS_TOOLS_HITS_DAYS : 30;
    $by_hits = function_exists("djs_tools_hits_of") && function_exists("djs_tools_hits_enabled") && djs_tools_hits_enabled();
    $shelf   = ($popular ? ["popular" => _x("Popular", "most viewed tools", "djs-wallstreet-pro")] : [])
        + ($newest ? ["new" => _x("New", "newest tools", "djs-wallstreet-pro")] : [])
        + ["favs" => __("Remembered", "djs-wallstreet-pro")]
        + ($recent ? ["recent" => __("Recently used", "djs-wallstreet-pro")] : []);
    $open    = (string) array_key_first($shelf);
    // Das Suchfeld durchsucht den ganzen Katalog - sein Platzhalter nennt, wie viele Tools das sind
    $all     = count(djs_tools_of_kind($catalog, $kind));
    /* translators: %s: number of tools or tables */
    $find    = sprintf($is_data ? _n("Search %s table …", "Search %s tables …", $all, "djs-wallstreet-pro") : _n("Search %s tool …", "Search %s tools …", $all, "djs-wallstreet-pro"), number_format_i18n($all));
    $tile    = djs_tile_style();
    $symbols = $tile === "element" ? djs_tile_symbols(array_column($areas, "name", "slug")) : [];
    $number  = 0;

    // Eine Gruppe dichter Karten: je Tool Titel, Kurztext und eine Zeile Herkunft ($meta), dazu das
    // Feld des Kachelstils. Im Mosaik ist die Karte des meistaufgerufenen Tools der Gruppe breiter.
    $cards = static function (array $tools, callable $meta) use ($tile, $areas, $symbols, $by_hits, $is_data, &$number): void {
        $lead = -1;
        if ($tile === "mosaic") {
            $hits = array_map(static fn(array $tool): int => $by_hits ? djs_tools_hits_of($tool) : 0, array_values($tools));
            $lead = (int) array_search(max($hits ?: [0]), $hits, true);
        } ?>
        <ul class="tool-hub__cards">
            <?php foreach (array_values($tools) as $i => $tool) {
                $line = (string) $meta($tool);
                $slug = (string) ($tool["area"]["slug"] ?? "");
                $mark = djs_tile_tool_markup($tile, [
                    "icon"   => $tool["icon"] ?: ((string) ($areas[$slug]["icon"] ?? "") ?: djs_tool_default_icon($is_data ? DJS_TOOL_KIND_DATA : DJS_TOOL_KIND_TOOL)),
                    "place"  => (string) ($tool["sub"]["name"] ?? $tool["area"]["name"] ?? ""),
                    "symbol" => $symbols[$slug] ?? "",
                    "number" => ++$number,
                ]); ?>
                <li data-tool-item<?php echo $i === $lead ? ' class="is-lead"' : ""; echo djs_tile_scheme($tile, true); ?>>
                    <?php echo $mark; // Texte darin sind maskiert ?>
                    <a href="<?php echo esc_url($tool["url"]); ?>"><?php echo esc_html($tool["title"]); ?></a>
                    <?php if ($tool["text"] !== "") { ?>
                        <span class="tool-hub__text"><?php echo esc_html($tool["text"]); ?></span>
                    <?php }
                    if ($line !== "") { ?>
                        <span class="tool-hub__meta"><?php echo esc_html($line); ?></span>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php };
    djs_tile_stylesheet($tile); ?>
    <div class="tool-shelf tool-hub<?php echo esc_attr(djs_tile_class($tile)); ?>" data-tool-overview data-tool-hub<?php echo djs_tool_fav_labels(); ?> data-kind="<?php echo $is_data ? 1 : 0; ?>"
        data-suggest="<?php echo esc_url(djs_tool_suggest_url()); ?>"<?php echo $recent ? " data-recent" : ""; ?>>
        <article class="entry entry--page surface-card tool-box tool-shelf__head">
            <div class="entry__body">
                <div class="entry-content">
                    <?php if ($intro !== "" && !$fresh) { ?>
                        <p class="tool-box__intro"><?php echo wp_kses_post($intro); ?></p>
                    <?php }
                    if (($narrow && !$only) || $fresh) { ?>
                        <p class="tool-box__back"><a class="btn btn-primary btn-sm" href="<?php echo esc_url($base); ?>"><?php echo esc_html($is_data ? __("Show all tables", "djs-wallstreet-pro") : __("Show all tools", "djs-wallstreet-pro")); ?></a></p>
                    <?php } ?>

                    <div class="tool-box__search tool-hub__search">
                        <label for="tool-box-q"><?php echo esc_html($is_data ? __("Find a table", "djs-wallstreet-pro") : __("Find a tool", "djs-wallstreet-pro")); ?></label>
                        <input type="text" id="tool-box-q" data-hub-filter autocomplete="off" spellcheck="false" placeholder="<?php echo esc_attr($find); ?>">
                    </div>
                    <?php /* Treffer aus dem ganzen Katalog - erst das Skript fuellt und zeigt sie */ ?>
                    <div class="tool-hub__results" data-hub-results hidden data-loading="<?php esc_attr_e("Loading …", "djs-wallstreet-pro"); ?>"
                        data-none="<?php esc_attr_e("Nothing matches your search.", "djs-wallstreet-pro"); ?>" data-one="<?php esc_attr_e("hit", "djs-wallstreet-pro"); ?>"
                        data-many="<?php esc_attr_e("hits", "djs-wallstreet-pro"); ?>" data-of="<?php esc_attr_e("of", "djs-wallstreet-pro"); ?>" data-more="<?php esc_attr_e("Show all", "djs-wallstreet-pro"); ?>">
                        <p class="tool-hub__status" role="status" aria-live="polite" data-hub-status></p>
                        <ul class="tool-hub__cards tool-hub__cards--rows" data-hub-list></ul>
                        <p class="tool-hub__more"><button type="button" class="btn btn-primary btn-sm" data-hub-more hidden></button></p>
                    </div>

                    <?php /* Die Reiter schaltet das Skript: ohne es steht nur die erste Liste da. Ist das keine
                             fertige Liste ("Beliebt"), sondern eine, die erst das Skript fuellt, bleibt die Ablage
                             ohne Skript ganz weg - sonst stuende dort nur der Hinweis auf den Stern, den es dann nicht gibt.
                             Mit Skript stehen Reiter und Ablage schon im ersten Bild (data-script-only). */ ?>
                    <section class="tool-hub__shelf" data-hub-shelf<?php echo in_array($open, ["popular", "new"], true) ? "" : " data-script-only"; ?> aria-label="<?php esc_attr_e("Your tools", "djs-wallstreet-pro"); ?>">
                        <?php /* data-script-only: nur mit Skript sichtbar, aber vom ersten Bild an (sections.css) -
                                 zeigte erst tools.js die Reiter, rutschte alles darunter nach */ ?>
                        <div class="tool-hub__tabs" data-hub-tabs<?php echo count($shelf) < 2 ? " hidden" : " data-script-only"; ?>>
                            <?php foreach ($shelf as $name => $label) { ?>
                                <button type="button" class="tool-hub__tab" data-hub-tab="<?php echo esc_attr($name); ?>" aria-pressed="<?php echo $name === $open ? "true" : "false"; ?>"><?php echo esc_html($label); ?></button>
                            <?php } ?>
                        </div>
                        <?php if ($popular) { ?>
                            <?php /* dieselben Felder wie die Leisten "Beliebt" und "Gemerkt" der anderen Darstellungen */ ?>
                            <div class="tool-hub__pane tool-favs--popular" data-hub-pane="popular">
                                <ol class="tool-favs__list">
                                    <?php foreach ($popular as $tool) {
                                        $hits  = number_format_i18n((int) $tool["hits"]);
                                        /* translators: 1: number of views, 2: number of days */
                                        $label = sprintf(_n('%1$s view in the last %2$d days', '%1$s views in the last %2$d days', (int) $tool["hits"], "djs-wallstreet-pro"), $hits, $days); ?>
                                        <li><a href="<?php echo esc_url($tool["url"]); ?>"<?php echo $tool["text"] !== "" ? ' title="' . esc_attr($tool["text"]) . '"' : ""; ?>><?php echo esc_html($tool["title"]); ?></a><span class="tool-favs__hits" title="<?php echo esc_attr($label); ?>"><span aria-hidden="true"><?php echo esc_html($hits); ?></span><span class="screen-reader-text"><?php echo esc_html($label); ?></span></span></li>
                                    <?php } ?>
                                </ol>
                            </div>
                        <?php } ?>
                        <?php if ($newest) { /* die juengsten als Felder, dahinter der Weg zur ganzen Liste */ ?>
                            <div class="tool-hub__pane" data-hub-pane="new"<?php echo $open === "new" ? "" : " hidden"; ?>>
                                <ol class="tool-favs__list">
                                    <?php foreach (array_slice($newest, 0, 8) as $tool) { ?>
                                        <li><a href="<?php echo esc_url($tool["url"]); ?>"<?php echo $tool["text"] !== "" ? ' title="' . esc_attr($tool["text"]) . '"' : ""; ?>><?php echo esc_html($tool["title"]); ?></a></li>
                                    <?php } ?>
                                </ol>
                                <?php if (!$fresh && !$only) { ?>
                                    <p class="tool-hub__all"><a class="tool-area-card__more" href="<?php echo esc_url(add_query_arg("view", "new", $base)); ?>"><?php
                                        /* translators: %s: number of tools */
                                        echo esc_html(sprintf(__("Show the %s newest", "djs-wallstreet-pro"), number_format_i18n(count($newest)))); ?><span class="material-icons" aria-hidden="true">arrow_forward</span></a></p>
                                <?php } ?>
                            </div>
                        <?php } ?>
                        <div class="tool-hub__pane" data-hub-pane="favs"<?php echo $open === "favs" ? "" : " hidden"; ?>>
                            <div data-tool-favs hidden><ul class="tool-favs__list"></ul></div>
                            <p class="tool-hub__none"><?php esc_html_e("Nothing remembered yet. The star on a tool puts it here.", "djs-wallstreet-pro"); ?></p>
                        </div>
                        <?php if ($recent) { ?>
                            <div class="tool-hub__pane" data-hub-pane="recent" hidden>
                                <div data-hub-recent hidden><ul class="tool-favs__list"></ul></div>
                                <p class="tool-hub__none"><?php esc_html_e("Nothing opened yet. The tools you used last appear here.", "djs-wallstreet-pro"); ?></p>
                            </div>
                        <?php } ?>
                    </section>
                    <?php if (djs_tool_app_available()) { /* Installieren und offline speichern - sichtbar, wenn der Browser es kann (djs-app-capable) */ ?>
                        <div class="tool-app-row" data-tool-app-row data-app-only><?php djs_tool_app_button(); ?></div>
                    <?php } ?>
                </div>
            </div>
        </article>

        <?php if ($fresh) { /* Die neuesten Tools: dichte Karten wie in der Ansicht eines Bereichs, je Monat eine Gruppe */
            $months = [];
            foreach ($newest as $tool) {
                $months[wp_date("Y-m", (int) $tool["date"])][] = $tool;
            } ?>
            <section class="tool-area surface-card" id="neu" data-tool-group aria-label="<?php echo esc_attr_x("New", "newest tools", "djs-wallstreet-pro"); ?>">
                <?php /* Im Archiv nennt das Seitenbanner die Ansicht ("Toolbox – Neu"); ein Seitentemplate braucht die Ueberschrift hier.
                         Ohne sie stehen die Monate eine Ebene hoeher, direkt unter dem Seitentitel. */
                $sub_level = 2;
                if (!djs_is_tool_overview()) {
                    djs_section_heading(esc_html_x("New", "newest tools", "djs-wallstreet-pro"), "");
                    $sub_level = 3;
                } ?>
                <div class="tool-hub__groups" data-hub-cards>
                    <?php foreach ($months as $month => $tools) { ?>
                        <fieldset class="tool-hub__group" data-hub-group="<?php echo esc_attr($month); ?>">
                            <legend class="tool-hub__legend"><h<?php echo $sub_level; ?> class="tool-hub__sub"><?php echo esc_html(wp_date("F Y", (int) $tools[0]["date"])); ?><span class="tool-box__count"><?php echo count($tools); ?></span></h<?php echo $sub_level; ?>></legend>
                            <?php $cards($tools, static fn(array $tool): string => implode(" · ", array_filter([(string) ($tool["area"]["name"] ?? ""), djs_tool_link_host((string) $tool["url"])]))); ?>
                        </fieldset>
                    <?php } ?>
                </div>
            </section>
        <?php } elseif (!$narrow && !$single) { /* Startansicht: je Bereich eine Karte mit seinen meistbenutzten Tools */ ?>
            <?php /* Ohne Ueberschrift: im Archiv nennen die Brotkruemel die Ansicht (Start > Toolbox > Bereiche).
                     Die Bereiche stehen deshalb direkt unter dem Seitentitel: ihre Titel sind <h2>. */ ?>
            <section class="tool-area surface-card" aria-label="<?php esc_attr_e("Areas", "djs-wallstreet-pro"); ?>">
                <?php $n = 0;
                $sizes = array_map(static fn(array $area): int => count($area["tools"]), $areas);
                $most  = $sizes ? max($sizes) : 0;
                $names = array_column($areas, "name", "slug"); ?>
                <div class="card-grid card-grid--3 tool-area-grid"<?php echo djs_tile_grid_style($tile, $names, $most, $kind); ?>>
                    <?php echo djs_tile_grid_head($tile, $kind); // Texte darin sind maskiert
                    $cells = $tile === "mosaic" ? djs_tile_spans($sizes) : [];
                    // Mosaik: die groesste Karte zuerst - daneben und darunter fuellen die anderen das Raster ohne Luecke
                    $order = array_keys($areas);
                    usort($order, static fn($a, $b): int => (int) (($cells[$b] ?? 1) === DJS_TILE_LEAD_CELLS) <=> (int) (($cells[$a] ?? 1) === DJS_TILE_LEAD_CELLS));
                    // Inhalt: von A bis Z, der Anfangsbuchstabe steht nur vor dem ersten seiner Bereiche
                    if ($tile === "toc") {
                        $order   = djs_tile_alphabet(array_map(static fn(array $area): string => (string) $area["name"], $areas));
                        $names   = array_column(array_replace(array_fill_keys($order, null), $areas), "name", "slug");
                        $symbols = djs_tile_initials($names);
                    }
                    foreach ($order as $key) {
                        $area = $areas[$key];
                        // Meistaufgerufene zuerst, dann die mit Haekchen "im Menue zeigen" (usort ist stabil)
                        $rank = static fn(array $tool): array => [$by_hits ? djs_tools_hits_of($tool) : 0, (int) !empty($tool["in_menu"])];
                        usort($area["tools"], static fn(array $a, array $b): int => $rank($b) <=> $rank($a));
                        get_template_part("template-parts/tool/area-card", null, ["area" => $area, "index" => $n++, "total" => count($areas), "max" => $most, "limit" => 4, "sorted" => true, "subs" => true, "url" => add_query_arg("tab", $area["slug"], $base), "tile" => $tile, "cells" => $cells[$key] ?? 1, "symbol" => $symbols[$area["slug"]] ?? "", "flaps" => djs_tile_longest($names, DJS_TILE_FLAPS), "level" => 2]);
                    } ?>
                </div>
            </section>
        <?php } else { /* Ein Bereich: seine Tools als dichte Karten, nach Unterbereichen gruppiert; die Felder darueber zeigen nur einen davon */
            $area  = $areas[$single ? (string) array_key_first($areas) : $focus];
            $parts = $split($area);
            // Seite eines Unterbereichs (/netzwerk/ipv4/): das Skript waehlt dessen Feld vor
            $chosen = "";
            if (count($parts) > 1 && is_tax(TOOL_TAXONOMY) && ($term = get_queried_object()) instanceof WP_Term) {
                foreach (array_merge([$term->term_id], get_ancestors($term->term_id, TOOL_TAXONOMY, "taxonomy")) as $id) {
                    $slug = rawurldecode((string) (get_term((int) $id, TOOL_TAXONOMY)->slug ?? ""));
                    if ($slug !== "" && $slug !== (string) $area["slug"] && isset($parts[$slug])) {
                        $chosen = $slug;
                        break;
                    }
                }
            } ?>
            <section class="tool-area surface-card" id="bereich-<?php echo esc_attr($area["slug"]); ?>" data-tool-group aria-label="<?php echo esc_attr($area["name"]); ?>">
                <?php /* Im Archiv nennt das Seitenbanner den Bereich ("Toolbox – Netzwerk", djs_tool_overview_heading),
                         auf der Seite fuer einen festen Bereich der Seitentitel. Nur ein Seitentemplate mit ?tab=
                         braucht die Ueberschrift hier (mittig, mit Trenner). Die Anzahlen stehen auf den Feldern darunter.
                         Gibt es nur diesen einen Bereich, steht er wie im Archiv ohne Ueberschrift da. */
                $sub_level = 2; // ohne Abschnittsueberschrift stehen die Unterbereiche direkt unter dem Seitentitel
                if (!$single && !djs_is_tool_overview() && !$only) {
                    djs_section_heading(esc_html($area["name"]), esc_html((string) ($area["desc"] ?? "")));
                    $sub_level = 3;
                } elseif (($area["desc"] ?? "") !== "") { ?>
                    <p class="tool-area__desc tool-hub__desc"><?php echo esc_html($area["desc"]); ?></p>
                <?php }
                if (count($parts) > 1) { ?>
                    <div class="tool-hub__chips" data-hub-chips hidden<?php echo $chosen !== "" ? ' data-hub-open="' . esc_attr($chosen) . '"' : ""; ?> role="group" aria-label="<?php esc_attr_e("Sub-areas", "djs-wallstreet-pro"); ?>">
                        <button type="button" class="tool-hub__tab tool-hub__chip" data-hub-sub="*" aria-pressed="true"><?php esc_html_e("All", "djs-wallstreet-pro"); ?><span class="tool-favs__hits"><?php echo (int) $total; ?></span></button>
                        <?php foreach ($parts as $part) { ?>
                            <button type="button" class="tool-hub__tab tool-hub__chip" data-hub-sub="<?php echo esc_attr($part["slug"]); ?>" aria-pressed="false"><?php echo esc_html($part["name"] !== "" ? $part["name"] : __("General", "djs-wallstreet-pro")); ?><span class="tool-favs__hits"><?php echo count($part["tools"]); ?></span></button>
                        <?php } ?>
                    </div>
                <?php } ?>
                <?php /* Je Unterbereich eine Gruppe im Aussehen der Gruppen der Rechner (fieldset mit legend) - bei nur einer Gruppe ohne Ueberschrift */ ?>
                <div class="tool-hub__groups" data-hub-cards>
                    <?php foreach ($parts as $part) { ?>
                        <fieldset class="tool-hub__group" data-hub-group="<?php echo esc_attr($part["slug"]); ?>">
                            <?php if (count($parts) > 1) { ?>
                                <legend class="tool-hub__legend"><h<?php echo $sub_level; ?> class="tool-hub__sub"><?php echo esc_html($part["name"] !== "" ? $part["name"] : __("General", "djs-wallstreet-pro")); ?><span class="tool-box__count"><?php echo count($part["tools"]); ?></span></h<?php echo $sub_level; ?>></legend>
                            <?php } ?>
                            <?php $cards($part["tools"], static fn(array $tool): string => djs_tool_link_host((string) $tool["url"])); ?>
                        </fieldset>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>

        <?php $foot(" tool-shelf__note surface-card"); ?>
    </div>
    <?php return;
}

/* ---- Liste ------------------------------------------------------------ */
if ($style === "list") { ?>
    <article class="entry entry--page surface-card tool-box" data-tool-overview<?php echo djs_tool_fav_labels(); ?>>
        <div class="entry__body">
            <div class="entry-content">
                <?php $head(); ?>

                <div class="tool-box__groups">
                    <?php foreach ($boxes as $i => $box) { ?>
                        <section class="tool-box__group" id="<?php echo esc_attr($box["id"]); ?>" data-tool-group>
                            <h2 class="tool-box__title"><?php echo esc_html($box["name"]); ?><span class="tool-box__count"><?php echo (int) $counts[$i]; ?></span></h2>
                            <?php if ($box["desc"] !== "") { ?>
                                <p class="tool-box__desc"><?php echo esc_html($box["desc"]); ?></p>
                            <?php } ?>
                            <ul class="tool-box__list">
                                <?php foreach ($box["parts"] as $part) {
                                    if ($part["name"] !== "") { ?>
                                        <li class="tool-box__sub" data-tool-sub="<?php echo esc_attr($part["slug"]); ?>"><?php echo esc_html($part["name"]); ?></li>
                                    <?php }
                                    foreach ($part["tools"] as $tool) {
                                        // Wie auf der frueheren Seite steht bei Links auf eine andere Domain deren Name dahinter
                                        $host   = djs_tool_link_host((string) $tool["url"]);
                                        $search = mb_strtolower(implode(" ", array_filter([$tool["title"], $tool["text"], $box["name"], $part["name"], $host, $tool["keywords"] ?? ""]))); ?>
                                        <li data-tool-item data-sub="<?php echo esc_attr($part["slug"]); ?>" data-search="<?php echo esc_attr($search); ?>">
                                            <a href="<?php echo esc_url($tool["url"]); ?>"<?php echo $tool["text"] !== "" ? ' title="' . esc_attr($tool["text"]) . '"' : ""; ?>><?php echo esc_html($tool["title"]); ?></a>
                                            <?php if ($host !== "") { ?>
                                                <span class="tool-box__host"><?php echo esc_html($host); ?></span>
                                            <?php } ?>
                                        </li>
                                    <?php }
                                } ?>
                            </ul>
                        </section>
                    <?php } ?>
                </div>

                <?php $foot(); ?>
            </div>
        </div>
    </article>
    <?php return;
}

/* ---- Kacheln / Reiter -------------------------------------------------- */ ?>
<div class="tool-shelf tool-shelf--<?php echo $tabs ? "tabs" : "tiles"; ?>" data-tool-overview<?php echo djs_tool_fav_labels(); ?>>
    <article class="entry entry--page surface-card tool-box tool-shelf__head">
        <div class="entry__body">
            <div class="entry-content">
                <?php $head(); ?>
            </div>
        </div>
    </article>

    <?php if ($tabs) { /* Ohne JS normale Links (?tab=slug), mit JS ohne Neuladen (theme.js, initTabs) */ ?>
        <nav class="portfolio-tabs tool-tabs" aria-label="<?php esc_attr_e("Areas", "djs-wallstreet-pro"); ?>">
            <div class="portfolio-tabs__list" role="tablist" data-tabs data-tool-tabs>
                <?php foreach ($boxes as $i => $box) {
                    $on = $box["slug"] === $active; ?>
                    <a role="tab" class="btn btn-primary portfolio-tab<?php echo $on ? " tab-active" : ""; ?>" id="tab-<?php echo esc_attr($box["id"]); ?>"
                        aria-selected="<?php echo $on ? "true" : "false"; ?>" aria-controls="<?php echo esc_attr($box["id"]); ?>"
                        href="<?php echo esc_url(add_query_arg("tab", $box["slug"], $base)); ?>"><?php echo esc_html($box["name"]); ?></a>
                <?php } ?>
            </div>
        </nav>
    <?php } ?>

    <?php foreach ($boxes as $i => $box) {
        $pane = $tabs ? ' role="tabpanel" aria-labelledby="tab-' . esc_attr($box["id"]) . '"' . ($box["slug"] === $active ? "" : " hidden") : ""; ?>
        <section class="tool-area surface-card" id="<?php echo esc_attr($box["id"]); ?>" data-tool-group<?php echo $pane; ?>>
            <h2 class="tool-area__title"><?php echo esc_html($box["name"]); ?><span class="tool-box__count"><?php echo (int) $counts[$i]; ?></span></h2>
            <?php if ($box["desc"] !== "") { ?>
                <p class="tool-area__desc"><?php echo esc_html($box["desc"]); ?></p>
            <?php } ?>
            <div class="card-grid card-grid--4 tool-grid">
                <?php $n = 0;
                foreach ($box["parts"] as $part) {
                    foreach ($part["tools"] as $tool) {
                        // Der Bereich steht darueber: auf der Kachel der Unterbereich
                        get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $n++, "area" => false]);
                    }
                } ?>
            </div>
        </section>
    <?php } ?>

    <?php $foot(" tool-shelf__note surface-card"); ?>
</div>
