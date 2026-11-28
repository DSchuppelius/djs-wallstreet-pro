<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : card.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Karte eines Tools. $args: tool (Eintrag aus djs_tools_catalog), index (fuer das gestaffelte
 * Einblenden), heading (h3 oder h4). Die ganze Karte ist ueber den Titel-Link klickbar.
 * Tools anderer Seiten des Netzwerks tragen den Namen ihrer Seite.
 */

$tool = $args["tool"] ?? [];
if (!$tool) {
    return;
}
$index   = (int) ($args["index"] ?? 0);
$heading = ($args["heading"] ?? "h3") === "h4" ? "h4" : "h3";
$foreign = djs_tools_is_foreign($tool);
$icon    = $tool["icon"] !== "" ? $tool["icon"] : ($tool["kind"] === DJS_TOOL_KIND_DATA ? "table_chart" : "calculate");
$search  = mb_strtolower(implode(" ", array_filter([
    $tool["title"],
    $tool["text"],
    $tool["area"]["name"] ?? "",
    $tool["sub"]["name"] ?? "",
    $foreign ? $tool["site"] : "",
]))); ?>

<article class="tool-card surface-card reveal" style="--i: <?php echo $index % 8; ?>" data-tool-card data-search="<?php echo esc_attr($search); ?>">
    <span class="tool-card__icon" aria-hidden="true"><span class="material-icons"><?php echo esc_html($icon); ?></span></span>
    <div class="tool-card__body">
        <<?php echo $heading; ?> class="tool-card__title"><a href="<?php echo esc_url($tool["url"]); ?>"><?php echo esc_html($tool["title"]); ?></a></<?php echo $heading; ?>>
        <?php if ($tool["text"] !== "") { ?>
            <p class="tool-card__text"><?php echo esc_html($tool["text"]); ?></p>
        <?php } ?>
        <?php if ($foreign) { ?>
            <p class="tool-card__site"><span class="material-icons" aria-hidden="true">open_in_new</span><?php echo esc_html($tool["site"]); ?></p>
        <?php } ?>
    </div>
</article>
