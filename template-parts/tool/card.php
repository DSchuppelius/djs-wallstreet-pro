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
 * row: Zeile statt Kachel (Suchergebnisse), heading dann auch h2.
 * sizes: Breite der Karte fuer die Bildauswahl (srcset), wenn sie vom ueblichen Raster abweicht.
 */
defined("ABSPATH") || exit;

$tool = $args["tool"] ?? [];
if (!$tool) {
    return;
}
$index   = (int) ($args["index"] ?? 0);
$heading = (string) ($args["heading"] ?? "h3");
$heading = in_array($heading, ["h2", "h4"], true) ? $heading : "h3";
// Zeile statt Kachel (Suchergebnisse): Bild oder Icon links, daneben der Text; vor dem Bereich
// steht, aus welcher Box das Tool stammt ("Toolbox · Zeit").
$row     = !empty($args["row"]);
$area    = ($args["area"] ?? true) ? (string) ($tool["area"]["name"] ?? "") : (string) ($tool["sub"]["name"] ?? "");
$image   = (string) ($tool["image"] ?? "");
// Masse und kleinere Varianten liefert der Katalog mit (auch fuer Bilder anderer Seiten des
// Netzwerks): ohne Masse springt die Seite beim Laden, ohne srcset laedt ein Telefon zu viel.
$img_w   = (int) ($tool["image_w"] ?? 0);
$img_h   = (int) ($tool["image_h"] ?? 0);
$srcset  = (string) ($tool["image_srcset"] ?? "");
$sizes   = (string) ($args["sizes"] ?? "(min-width: 62rem) 18rem, (min-width: 36rem) 50vw, 100vw");
$icon    = $tool["icon"] !== "" ? $tool["icon"] : ($tool["kind"] === DJS_TOOL_KIND_DATA ? "table_chart" : "calculate");
$host    = djs_tool_link_host((string) $tool["url"]);
if ($row) {
    $area = implode(" · ", array_filter([djs_tool_overview_title((string) $tool["kind"]), (string) ($tool["area"]["name"] ?? "")]));
}
$search  = mb_strtolower(implode(" ", array_filter([$tool["title"], $tool["text"], $tool["area"]["name"] ?? "", $tool["sub"]["name"] ?? "", $host, $tool["keywords"] ?? ""]))); ?>

<article class="tool-card surface-card reveal<?php echo $image !== "" ? " tool-card--image" : ""; echo $row ? " tool-card--row" : ""; ?>" style="--i: <?php echo $index % 8; ?>" data-tool-card data-tool-item data-search="<?php echo esc_attr($search); ?>">
    <div class="tool-card__media" aria-hidden="true">
        <?php if ($image !== "") { ?>
            <img class="tool-card__img" src="<?php echo esc_url($image); ?>" alt="" loading="lazy" decoding="async"<?php
                echo $img_w && $img_h ? ' width="' . $img_w . '" height="' . $img_h . '"' : "";
                echo $srcset !== "" ? ' srcset="' . esc_attr($srcset) . '" sizes="' . esc_attr($sizes) . '"' : ""; ?>>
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
