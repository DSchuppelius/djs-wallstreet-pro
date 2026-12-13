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
    $icon = $kind === DJS_TOOL_KIND_DATA ? "table_chart" : "calculate";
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
$count = count($tools);
$shown = array_slice($tools, 0, $limit);
$accent = djs_accent_style();
$facts  = ["name" => (string) $area["name"], "count" => $count, "index" => $index + 1, "total" => (int) ($args["total"] ?? 0), "max" => (int) ($args["max"] ?? 0),
    "label" => $kind === DJS_TOOL_KIND_DATA ? __("Tables", "djs-wallstreet-pro") : __("Tools", "djs-wallstreet-pro")];
$glyph  = djs_accent_card_markup($accent, "icon", $facts); ?>

<article class="tool-area-card<?php echo !empty($args["subs"]) ? " tool-area-card--hub" : ""; echo esc_attr(djs_accent_card_class($accent, $facts)); ?> surface-card reveal" style="--i: <?php echo $index % 8; ?>">
    <header class="tool-area-card__head">
        <span class="tool-area-card__icon" aria-hidden="true"><?php if ($glyph !== "") { echo $glyph; /* SVG aus festen Teilen */ } else { ?><span class="material-icons"><?php echo esc_html($icon); ?></span><?php } ?></span>
        <h3 class="tool-area-card__title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($area["name"]); ?></a></h3>
        <span class="tool-box__count"><?php echo (int) $count; ?></span>
    </header>
    <?php echo djs_accent_card_markup($accent, "head", $facts); // Texte darin sind maskiert ?>
    <?php if (($area["desc"] ?? "") !== "") { ?>
        <p class="tool-area-card__desc"><?php echo esc_html($area["desc"]); ?></p>
    <?php } ?>
    <?php if ($subs) { ?>
        <p class="tool-area-card__subs"><?php echo esc_html(implode(" · ", array_slice($subs, 0, 4)) . (count($subs) > 4 ? " …" : "")); ?></p>
    <?php } ?>
    <ul class="tool-area-card__list">
        <?php foreach ($shown as $tool) { ?>
            <li><a href="<?php echo esc_url($tool["url"]); ?>"<?php echo $tool["text"] !== "" ? ' title="' . esc_attr($tool["text"]) . '"' : ""; ?>><?php echo esc_html($tool["title"]); ?></a><?php
                // Uebersicht "hub": darunter eine Zeile aus dem Kurztext des Tools (der ganze Text steht im title des Links)
                if (!empty($args["subs"]) && $tool["text"] !== "") { ?><span class="tool-area-card__text"><?php echo esc_html($tool["text"]); ?></span><?php } ?></li>
        <?php } ?>
    </ul>
    <?php if ($count > count($shown)) { ?>
        <a class="tool-area-card__more" href="<?php echo esc_url($url); ?>"><?php
            /* translators: %s: name of a tool area, e.g. "Netzwerk" */
            echo esc_html(sprintf(__("All in %s", "djs-wallstreet-pro"), $area["name"])); ?><span class="material-icons" aria-hidden="true">arrow_forward</span></a>
    <?php } ?>
    <?php echo djs_accent_card_markup($accent, "foot", $facts); // Texte darin sind maskiert ?>
</article>
