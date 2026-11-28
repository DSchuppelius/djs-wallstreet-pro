<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht der Toolbox bzw. Databox: alle Tools aus dem Katalog des Plugins (nur diese Seite
 * oder das ganze Netzwerk), nach Bereichen gruppiert. Reiter je Bereich wie im Portfolio
 * (Links mit ?tab=slug, theme.js schaltet ohne Neuladen um), dazu ein Suchfeld, das im Browser
 * filtert. Ohne JavaScript bleiben Reiter und Liste voll benutzbar.
 */

get_template_parts(["template-parts/index/index", "banner"], true);

$kind       = djs_tool_view_kind();
$other      = $kind === DJS_TOOL_KIND_DATA ? DJS_TOOL_KIND_TOOL : DJS_TOOL_KIND_DATA;
$catalog    = djs_tools_catalog();
$areas      = djs_tools_by_area(djs_tools_of_kind($catalog, $kind));
$has_other  = (bool) djs_tools_of_kind($catalog, $other);
$base_url   = djs_tool_archive_url($kind);
$with_tabs  = count($areas) > 1;
$all        = "alle";
$tab        = djs_tool_requested_tab();
if (!isset($areas[$tab])) {
    $tab = $all;
}

// Tools eines Bereichs: zuerst die ohne Unterbereich, dann je Unterbereich eine Gruppe.
$groups_of = static function (array $area): array {
    $groups = ["" => ["name" => "", "tools" => []]];
    foreach ($area["subs"] as $slug => $name) {
        $groups[$slug] = ["name" => $name, "tools" => []];
    }
    foreach ($area["tools"] as $tool) {
        $slug = (string) ($tool["sub"]["slug"] ?? "");
        $groups[isset($groups[$slug]) ? $slug : ""]["tools"][] = $tool;
    }
    return array_filter($groups, static fn(array $group): bool => (bool) $group["tools"]);
};

$grid = static function (array $tools, string $heading): void { ?>
    <div class="card-grid card-grid--4 tool-grid">
        <?php foreach ($tools as $i => $tool) {
            get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $i, "heading" => $heading]);
        } ?>
    </div>
<?php }; ?>

<div class="page-shell site-wrap tool-overview" data-tool-overview>
    <?php if (!$areas) {
        get_template_part("template-parts/content/content", "none");
    } else { ?>
        <div class="tool-overview__head surface-card">
            <?php if ($has_other) { ?>
                <nav class="tool-kinds" aria-label="<?php esc_attr_e("Kind", "djs-wallstreet-pro"); ?>">
                    <?php foreach ([DJS_TOOL_KIND_TOOL, DJS_TOOL_KIND_DATA] as $value) { ?>
                        <a class="btn btn-primary btn-sm" href="<?php echo esc_url(djs_tool_archive_url($value)); ?>"<?php echo $value === $kind ? ' aria-current="page"' : ""; ?>><?php echo esc_html(djs_tool_overview_title($value)); ?></a>
                    <?php } ?>
                </nav>
            <?php } ?>
            <label class="tool-search">
                <span class="material-icons" aria-hidden="true">search</span>
                <span class="screen-reader-text"><?php esc_html_e("Filter this list", "djs-wallstreet-pro"); ?></span>
                <input type="search" class="tool-search__field" data-tool-filter autocomplete="off" placeholder="<?php echo esc_attr($kind === DJS_TOOL_KIND_DATA ? __("Find a table …", "djs-wallstreet-pro") : __("Find a tool …", "djs-wallstreet-pro")); ?>">
            </label>
        </div>

        <?php if ($with_tabs) { ?>
            <nav class="portfolio-tabs tool-tabs" aria-label="<?php esc_attr_e("Areas", "djs-wallstreet-pro"); ?>">
                <div class="portfolio-tabs__list" role="tablist" data-tabs>
                    <a role="tab" class="btn btn-primary portfolio-tab<?php echo $tab === $all ? " tab-active" : ""; ?>" id="tab-<?php echo esc_attr($all); ?>" data-tool-all
                        aria-selected="<?php echo $tab === $all ? "true" : "false"; ?>" aria-controls="pane-<?php echo esc_attr($all); ?>"
                        href="<?php echo esc_url($base_url); ?>"><?php esc_html_e("All", "djs-wallstreet-pro"); ?></a>
                    <?php foreach ($areas as $slug => $area) { ?>
                        <a role="tab" class="btn btn-primary portfolio-tab<?php echo $slug === $tab ? " tab-active" : ""; ?>" id="tab-<?php echo esc_attr($slug); ?>"
                            aria-selected="<?php echo $slug === $tab ? "true" : "false"; ?>" aria-controls="pane-<?php echo esc_attr($slug); ?>"
                            href="<?php echo esc_url(djs_tool_archive_url($kind, (string) $slug)); ?>"><?php echo esc_html($area["name"]); ?></a>
                    <?php } ?>
                </div>
            </nav>

            <section id="pane-<?php echo esc_attr($all); ?>" class="portfolio-pane tool-pane" role="tabpanel" aria-labelledby="tab-<?php echo esc_attr($all); ?>"<?php echo $tab === $all ? "" : " hidden"; ?>>
                <?php foreach ($areas as $area) { ?>
                    <div class="tool-group" data-tool-group>
                        <h2 class="tool-group__title"><?php echo esc_html($area["name"]); ?> <span class="tool-group__count"><?php echo count($area["tools"]); ?></span></h2>
                        <?php $grid($area["tools"], "h3"); ?>
                    </div>
                <?php } ?>
            </section>
        <?php } ?>

        <?php foreach ($areas as $slug => $area) { ?>
            <section id="pane-<?php echo esc_attr($slug); ?>" class="portfolio-pane tool-pane"<?php if ($with_tabs) { ?> role="tabpanel" aria-labelledby="tab-<?php echo esc_attr($slug); ?>"<?php echo $slug === $tab ? "" : " hidden"; } ?>>
                <?php foreach ($groups_of($area) as $group) { ?>
                    <div class="tool-group" data-tool-group>
                        <?php if ($group["name"] !== "") { ?>
                            <h2 class="tool-group__title"><?php echo esc_html($group["name"]); ?> <span class="tool-group__count"><?php echo count($group["tools"]); ?></span></h2>
                        <?php } ?>
                        <?php $grid($group["tools"], "h3"); ?>
                    </div>
                <?php } ?>
            </section>
        <?php } ?>

        <p class="tool-overview__empty surface-card" data-tool-empty hidden><?php esc_html_e("Nothing matches your search.", "djs-wallstreet-pro"); ?></p>
    <?php } ?>
</div>

<?php get_footer();
