<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : card.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Karte eines Tools (Startseite, "Mehr aus ..."). $args: tool (Eintrag aus djs_tools_catalog),
 * index (fuer das gestaffelte Einblenden), heading (h3 oder h4), area (false blendet den Bereich
 * aus, wenn er ohnehin darueber steht).
 * Oben das Beitragsbild; ohne Bild eine Flaeche in Themefarbe mit dem Icon. Die ganze Karte ist
 * ueber den Titel-Link klickbar. Fuehrt der Link auf eine andere Domain, steht sie darunter.
 */

$tool = $args["tool"] ?? [];
if (!$tool) {
    return;
}
$index   = (int) ($args["index"] ?? 0);
$heading = ($args["heading"] ?? "h3") === "h4" ? "h4" : "h3";
$area    = ($args["area"] ?? true) ? (string) ($tool["area"]["name"] ?? "") : (string) ($tool["sub"]["name"] ?? "");
$image   = (string) ($tool["image"] ?? "");
$icon    = $tool["icon"] !== "" ? $tool["icon"] : ($tool["kind"] === DJS_TOOL_KIND_DATA ? "table_chart" : "calculate");
$host    = djs_tool_link_host((string) $tool["url"]);
$search  = mb_strtolower(implode(" ", array_filter([$tool["title"], $tool["text"], $tool["area"]["name"] ?? "", $tool["sub"]["name"] ?? "", $host]))); ?>

<article class="tool-card surface-card reveal<?php echo $image !== "" ? " tool-card--image" : ""; ?>" style="--i: <?php echo $index % 8; ?>" data-tool-card data-tool-item data-search="<?php echo esc_attr($search); ?>">
    <div class="tool-card__media" aria-hidden="true">
        <?php if ($image !== "") { ?>
            <img class="tool-card__img" src="<?php echo esc_url($image); ?>" alt="" loading="lazy" decoding="async">
        <?php } else { ?>
            <span class="material-icons"><?php echo esc_html($icon); ?></span>
        <?php } ?>
    </div>
    <div class="tool-card__body">
        <?php if ($area !== "") { ?>
            <p class="tool-card__area"><?php echo esc_html($area); ?></p>
        <?php } ?>
        <<?php echo $heading; ?> class="tool-card__title"><a href="<?php echo esc_url($tool["url"]); ?>"><?php echo esc_html($tool["title"]); ?></a></<?php echo $heading; ?>>
        <?php if ($tool["text"] !== "") { ?>
            <p class="tool-card__text"><?php echo esc_html($tool["text"]); ?></p>
        <?php } ?>
        <?php if ($host !== "") { ?>
            <p class="tool-card__site"><?php echo esc_html($host); ?></p>
        <?php } ?>
    </div>
</article>
