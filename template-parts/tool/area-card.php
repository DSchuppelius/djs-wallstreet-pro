<?php
/*
 * Created on   : Sun Nov 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : area-card.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Karte eines Bereichs (Startseite, Darstellung "areas"): Icon, Name, Anzahl, Beschreibung,
 * die ersten Tools als Links und der Weg zur ganzen Liste. $args: area (Eintrag aus
 * djs_tools_by_area), index (gestaffeltes Einblenden), limit (Anzahl der Links, Standard 4).
 * Fuer die Uebersicht in der Darstellung "hub": url (Adresse des Bereichs, wenn sie nicht die des
 * Archivs ist), sorted (die Tools stehen schon in der gewuenschten Reihenfolge), subs (Zeile mit
 * den Unterbereichen), total (Anzahl der Bereiche - fuer die Blattnummer im Akzentstil "Schriftfeld"),
 * max (Anzahl des groessten Bereichs - fuer den Stapel im Akzentstil "Schichten").
 * Akzentstile mit eigenem Markup (Signatur statt Icon, Binaerzaehler, Schriftfeld, Sternbild ...):
 * djs_accent_card_markup(), mit eigener Klasse (Schichten): djs_accent_card_class().
 * Kachelstil (tile_style.php), nur in der Uebersicht: tile (Name des Stils), cells (Felder im Mosaik),
 * symbol (Kuerzel im Stil "Element", Anfangsbuchstabe im Stil "Inhalt"), flaps (Fallblaetter je Zeile
 * auf der Anzeigetafel). Er bestimmt, welche Teile die Karte zeigt (djs_tile_parts()).
 * texts (nur dort): 1 - unter jedem Eintrag sein ganzer Kurztext statt einer Zeile davon, auch wenn der Stil
 * ihn sonst weglaesst; 2 - davor noch sein zweiter Text ("lead"). Ein Eintrag darf statt eines Tools auch einer
 * von "Fehler und Loesungen" sein (kind DJS_TILE_KIND_ENTRY); dann steht vor dem Titel seine Kennung ("badge",
 * fertiges HTML), und "lead" sagt, woran man den Fehler erkennt.
 * level: Ebene des Titels (Standard 3, unter einer Abschnittsueberschrift; 2, wo die Karten
 * direkt unter dem Seitentitel stehen - sonst fehlte in der Gliederung eine Ebene).
 */
defined("ABSPATH") || exit;

$area = $args["area"] ?? [];
if (!$area || empty($area["tools"])) {
    return;
}
// Zaehler mittig (tools.js, initCountNudge)
djs_use_script("tools");
$index = (int) ($args["index"] ?? 0);
$limit = max(1, (int) ($args["limit"] ?? 4));
$tools = $area["tools"];
$kind  = (string) $tools[0]["kind"];
$url   = (string) ($args["url"] ?? "") ?: djs_tool_archive_url($kind, (string) $area["slug"]);
// Das Icon: das des Bereichs (Tools > Bereiche, ab Post-Types 1.26.0), sonst das des ersten Tools,
// das eines hat, sonst das Standard-Icon der Art. Die Namen hat der Katalog schon auf die Schrift gebracht.
$icon  = (string) ($area["icon"] ?? "");
if ($icon === "") {
    $icon = djs_tool_default_icon($kind);
    foreach ($tools as $tool) {
        if ($tool["icon"] !== "") {
            $icon = $tool["icon"];
            break;
        }
    }
}
// Tools mit Haekchen "im Menue zeigen" zuerst (usort ist stabil)
if (empty($args["sorted"])) {
    usort($tools, static fn(array $a, array $b): int => (int) !empty($b["in_menu"]) <=> (int) !empty($a["in_menu"]));
}
$subs  = !empty($args["subs"]) ? array_values((array) ($area["subs"] ?? [])) : [];
$tile  = (string) ($args["tile"] ?? "");
$limit = min($limit, DJS_TILE_LIMITS[$tile] ?? $limit);
$count = count($tools);
$shown = array_slice($tools, 0, $limit);
$accent = djs_accent_style();
$facts  = ["name" => (string) $area["name"], "count" => $count, "index" => $index + 1, "total" => (int) ($args["total"] ?? 0), "max" => (int) ($args["max"] ?? 0),
    "label" => djs_tile_kind_label($kind)];
$glyph  = djs_accent_card_markup($accent, "icon", $facts);
$face   = $glyph !== "" ? $glyph /* SVG aus festen Teilen */ : '<span class="material-icons">' . esc_html($icon) . "</span>";
$cells  = max(1, (int) ($args["cells"] ?? 1));
$part   = djs_tile_parts($tile, $cells);
$full   = (int) ($args["texts"] ?? 0);
$symbol = in_array($tile, ["element", "toc"], true) ? (string) ($args["symbol"] ?? "") : "";
$rest   = $count - count($shown);
// Schublade: Die Karte klappt auf, der Kopf ist ihr Griff - der Weg zum Bereich steht deshalb immer darin
$drawer = $tile === "drawer";
$class  = "tool-area-card" . (!empty($args["subs"]) ? " tool-area-card--hub" : "") . ($cells > 1 ? " tool-area-card--x" . $cells : "") . djs_accent_card_class($accent, $facts);
$css    = "--i: " . $index % 8 . djs_tile_vars($tile, $count, $facts["max"]);
$title  = djs_tile_title_markup($tile, (string) $area["name"], (int) ($args["flaps"] ?? DJS_TILE_FLAPS));
$level  = (int) ($args["level"] ?? 3);
$level  = in_array($level, [2, 3, 4], true) ? $level : 3; ?>

<article class="<?php echo esc_attr($class); ?> surface-card reveal" style="<?php echo esc_attr($css); ?>"<?php echo djs_tile_scheme($tile); ?>>
    <?php if ($drawer) { ?><details class="tool-area-card__drawer" name="tool-drawers"<?php echo $index === 0 ? " open" : ""; ?>><?php } ?>
    <<?php echo $drawer ? "summary" : "header"; ?> class="tool-area-card__head">
        <span class="tool-area-card__icon" aria-hidden="true"><?php echo $face; // oben maskiert ?></span>
        <?php echo djs_tile_figure_markup($tile, $face, $facts["max"]); ?>
        <h<?php echo $level; ?> class="tool-area-card__title"><?php if ($drawer) { echo $title; } else { ?><a href="<?php echo esc_url($url); ?>"><?php echo $title; // maskiert von djs_tile_title_markup() ?></a><?php } ?></h<?php echo $level; ?>>
        <span class="tool-box__count"><?php echo djs_tile_count_markup($tile, $count, $kind); ?></span>
        <?php if ($symbol !== "") { ?><b class="tool-area-card__symbol" aria-hidden="true"><?php echo esc_html($symbol); ?></b><?php } ?>
        <?php if ($drawer) { ?><span class="tool-area-card__grip" aria-hidden="true"></span><?php } ?>
    </<?php echo $drawer ? "summary" : "header"; ?>>
    <?php echo djs_accent_card_markup($accent, "head", $facts); // Texte darin sind maskiert ?>
    <?php if ($part["desc"] && ($area["desc"] ?? "") !== "") { ?>
        <p class="tool-area-card__desc"><?php echo esc_html($area["desc"]); ?></p>
    <?php } ?>
    <?php if ($part["subs"] && $subs) { ?>
        <p class="tool-area-card__subs"><?php echo esc_html(implode(" · ", array_slice($subs, 0, 4)) . (count($subs) > 4 ? " …" : "")); ?></p>
    <?php } ?>
    <?php if ($part["list"]) { ?>
        <ul class="tool-area-card__list">
            <?php if ($tile === "tree") { // Unterbereiche als Ordner ueber den Tools
                foreach (array_slice($subs, 0, 3) as $sub) { ?>
                    <li class="tool-area-card__folder"><span class="material-icons" aria-hidden="true">folder</span><?php echo esc_html($sub); ?></li>
                <?php }
            }
            foreach ($shown as $tool) { ?>
                <li><?php if (($tool["badge"] ?? "") !== "") { ?><code class="tool-area-card__badge"><?php echo $tool["badge"]; // maskiert, siehe oben ?></code><?php } ?><a href="<?php echo esc_url($tool["url"]); ?>"<?php echo $tool["text"] !== "" ? ' title="' . esc_attr($tool["text"]) . '"' : ""; ?>><?php echo esc_html($tool["title"]); ?></a><?php
                    if ($full > 1 && ($tool["lead"] ?? "") !== "") { ?><span class="tool-area-card__text tool-area-card__text--full"><?php echo esc_html($tool["lead"]); ?></span><?php }
                    // Uebersicht "hub": darunter eine Zeile aus dem Kurztext des Tools (der ganze Text steht im title des Links)
                    if (($part["text"] || $full) && !empty($args["subs"]) && $tool["text"] !== "") { ?><span class="tool-area-card__text<?php echo $full ? " tool-area-card__text--full" : ""; ?>"><?php echo esc_html($tool["text"]); ?></span><?php } ?></li>
            <?php }
            if ($rest > 0 && in_array($tile, DJS_TILE_REST_LINE, true)) { ?>
                <li><a class="tool-area-card__rest" href="<?php echo esc_url($url); ?>"><?php echo esc_html(djs_tile_rest_label($kind, $rest)); ?></a></li>
            <?php } ?>
        </ul>
    <?php } ?>
    <?php if ($part["more"] && ($rest > 0 || $drawer)) { ?>
        <a class="tool-area-card__more" href="<?php echo esc_url($url); ?>"><?php
            /* translators: %s: name of a tool area, e.g. "Netzwerk" */
            echo esc_html(sprintf(__("All in %s", "djs-wallstreet-pro"), $area["name"])); ?><span class="material-icons" aria-hidden="true">arrow_forward</span></a>
    <?php } ?>
    <?php echo djs_accent_card_markup($accent, "foot", $facts); // Texte darin sind maskiert ?>
    <?php if ($drawer) { ?></details><?php } ?>
</article>
