<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht der Toolbox bzw. Databox - im Aufbau der frueheren, von Hand gepflegten
 * Uebersichtsseite: Einleitung, Suchleiste mit Zaehler, darunter je Bereich ein Kasten mit
 * Beschreibung und Linkliste; Unterbereiche als Zwischenueberschriften, Tools anderer Seiten
 * des Netzwerks mit deren Domain. Die Daten kommen aus dem Katalog des Post-Types-Plugins.
 *
 * Mit ?tab=<bereich> oder auf einer Bereichsseite steht nur dieser Bereich da, seine
 * Unterbereiche dann als eigene Kaesten. Das Suchfeld filtert im Browser (theme.js).
 */

get_template_parts(["template-parts/index/index", "banner"], true);

$pt        = djs_pt();
$kind      = djs_tool_view_kind();
$is_data   = $kind === DJS_TOOL_KIND_DATA;
$other     = $is_data ? DJS_TOOL_KIND_TOOL : DJS_TOOL_KIND_DATA;
$catalog   = djs_tools_catalog();
$areas     = djs_tools_by_area(djs_tools_of_kind($catalog, $kind));
$has_other = (bool) djs_tools_of_kind($catalog, $other);
$focus     = djs_tool_requested_tab();
$focus     = isset($areas[$focus]) ? $focus : "";
$intro     = $focus !== "" ? "" : trim((string) $pt->get($is_data ? "tool_data_intro" : "tool_archive_intro"));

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
if ($focus !== "") {
    $area = $areas[$focus];
    foreach ($split($area) as $part) {
        $boxes[] = [
            "id"    => "bereich-" . $area["slug"] . ($part["slug"] !== "" ? "-" . $part["slug"] : ""),
            "name"  => $part["name"] !== "" ? $part["name"] : $area["name"],
            "desc"  => $part["name"] !== "" ? "" : (string) ($area["desc"] ?? ""),
            "parts" => [["slug" => "", "name" => "", "tools" => $part["tools"]]],
        ];
    }
} else {
    foreach ($areas as $area) {
        $boxes[] = ["id" => "bereich-" . $area["slug"], "name" => $area["name"], "desc" => (string) ($area["desc"] ?? ""), "parts" => $split($area)];
    }
}
$total = 0;
foreach ($boxes as $box) {
    foreach ($box["parts"] as $part) {
        $total += count($part["tools"]);
    }
}
// Wie auf der frueheren Seite steht bei Links auf eine andere Domain deren Name dahinter.
$own_host = strtolower((string) wp_parse_url(home_url("/"), PHP_URL_HOST));
$host_of  = static function (string $url) use ($own_host): string {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    return $host !== "" && $host !== $own_host ? (string) preg_replace("/^www\\./", "", $host) : "";
};
$one  = $is_data ? __("table", "djs-wallstreet-pro") : __("tool", "djs-wallstreet-pro");
$many = $is_data ? __("tables", "djs-wallstreet-pro") : __("tools", "djs-wallstreet-pro");

djs_layout_start(["sidebar" => "none", "class" => "page-full-width tool-overview"]);

if (!$boxes) {
    get_template_part("template-parts/content/content", "none");
} else { ?>
    <article class="entry entry--page surface-card tool-box" data-tool-overview>
        <div class="entry__body">
            <div class="entry-content">
                <?php if ($intro !== "") { ?>
                    <p class="tool-box__intro"><?php echo wp_kses_post($intro); ?></p>
                <?php } ?>
                <?php if ($focus !== "") { ?>
                    <p class="tool-box__back"><a href="<?php echo esc_url(djs_tool_archive_url($kind)); ?>"><?php echo esc_html($is_data ? __("Show all tables", "djs-wallstreet-pro") : __("Show all tools", "djs-wallstreet-pro")); ?></a></p>
                <?php } ?>

                <div class="tool-box__search">
                    <label for="tool-box-q"><?php echo esc_html($is_data ? __("Find a table", "djs-wallstreet-pro") : __("Find a tool", "djs-wallstreet-pro")); ?></label>
                    <input type="text" id="tool-box-q" data-tool-filter autocomplete="off" spellcheck="false" placeholder="<?php echo esc_attr($is_data ? __("Find a table …", "djs-wallstreet-pro") : __("Find a tool …", "djs-wallstreet-pro")); ?>">
                    <span class="tool-box__n" role="status" aria-live="polite" data-tool-count data-total="<?php echo (int) $total; ?>"
                        data-one="<?php echo esc_attr($one); ?>" data-many="<?php echo esc_attr($many); ?>" data-of="<?php esc_attr_e("of", "djs-wallstreet-pro"); ?>"><?php echo (int) $total . " " . esc_html($total === 1 ? $one : $many); ?></span>
                </div>

                <div class="tool-box__groups">
                    <?php foreach ($boxes as $box) {
                        $count = array_sum(array_map(static fn(array $part): int => count($part["tools"]), $box["parts"])); ?>
                        <section class="tool-box__group" id="<?php echo esc_attr($box["id"]); ?>" data-tool-group>
                            <h2 class="tool-box__title"><?php echo esc_html($box["name"]); ?><span class="tool-box__count"><?php echo (int) $count; ?></span></h2>
                            <?php if ($box["desc"] !== "") { ?>
                                <p class="tool-box__desc"><?php echo esc_html($box["desc"]); ?></p>
                            <?php } ?>
                            <ul class="tool-box__list">
                                <?php foreach ($box["parts"] as $part) {
                                    if ($part["name"] !== "") { ?>
                                        <li class="tool-box__sub" data-tool-sub="<?php echo esc_attr($part["slug"]); ?>"><?php echo esc_html($part["name"]); ?></li>
                                    <?php }
                                    foreach ($part["tools"] as $tool) {
                                        $host   = $host_of((string) $tool["url"]);
                                        $search = mb_strtolower(implode(" ", array_filter([$tool["title"], $tool["text"], $box["name"], $part["name"], $host]))); ?>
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

                <p class="tool-box__empty" data-tool-empty hidden><?php esc_html_e("Nothing matches your search.", "djs-wallstreet-pro"); ?></p>

                <?php if ($has_other) { ?>
                    <p class="tool-box__other"><?php
                        $link = '<a href="' . esc_url(djs_tool_archive_url($other)) . '">' . esc_html(djs_tool_overview_title($other)) . "</a>";
                        /* translators: %s: link to the other overview (Databox or Toolbox) */
                        printf(esc_html($is_data ? __("Calculators and generators are in the %s.", "djs-wallstreet-pro") : __("Reference tables are in the %s.", "djs-wallstreet-pro")), $link); ?></p>
                <?php } ?>
            </div>
        </div>
    </article>
<?php }

djs_layout_end();
get_footer();
