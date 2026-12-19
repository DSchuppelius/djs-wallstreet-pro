<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : area-grid.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Je Bereich eine Karte, alle auf einer gemeinsamen Flaeche und im gewaehlten Kachelstil
 * (tile_style.php): Startansicht der Toolbox und der Databox in der Darstellung "hub"
 * (overview.php) und die Systeme unter "Fehler und Loesungen" (solution/overview-search.php). Der
 * Rahmen darum traegt .tool-hub und die Klassen des Stils (djs_tile_class()), sein Stylesheet muss
 * schon da sein (djs_tile_stylesheet()).
 * $args: areas ([Schluessel => Eintrag wie aus djs_tools_by_area]), kind (Art der Eintraege, auch
 * DJS_TILE_KIND_ENTRY), url (Funktion: Kurzname des Bereichs => Adresse seiner Ansicht), rank (auf
 * Wunsch Funktion: Eintrag => Rang, die hoechsten zuerst), symbols (Kuerzel im Stil "Element"), limit (Eintraege je Karte),
 * fill (volle Reihen, fuer Verzeichnisse mit wenigen Bereichen: Die letzte Reihe nimmt die ganze Breite ein. Neben
 * kurzen Listen zeigt auch die laengste nur drei Eintraege, und die kurzen fuellen sich mit ihren Kurztexten).
 */
defined("ABSPATH") || exit;

$args    = (array) ($args ?? []);
$areas   = (array) ($args["areas"] ?? []);
$kind    = (string) ($args["kind"] ?? "");
$url     = $args["url"] ?? null;
$rank    = $args["rank"] ?? null;
$symbols = (array) ($args["symbols"] ?? []);
$limit   = max(1, (int) ($args["limit"] ?? 4));
$fill    = !empty($args["fill"]);
$tile    = djs_tile_style();
$n       = 0;
$sizes   = array_map(static fn(array $area): int => count($area["tools"]), $areas);
$most    = $sizes ? max($sizes) : 0;
$names   = array_column($areas, "name", "slug");
if ($fill) {
    // Nur ein Bereich mit langer Liste: so viele Eintraege wie der zweitgroesste, mindestens drei
    $ranks = array_values($sizes);
    rsort($ranks);
    $limit = min($limit, max(3, $ranks[1] ?? $limit));
}
$shown = min($limit, $most); // Eintraege in der laengsten Liste ?>
<section class="tool-area surface-card" aria-label="<?php esc_attr_e("Areas", "djs-wallstreet-pro"); ?>">
    <div class="card-grid card-grid--3 tool-area-grid<?php echo $fill ? " card-grid--fill" : ""; ?>"<?php echo djs_tile_grid_style($tile, $names, $most, $kind); ?>>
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
            if (is_callable($rank)) {
                usort($area["tools"], static fn(array $a, array $b): int => $rank($b) <=> $rank($a));
            }
            get_template_part("template-parts/tool/area-card", null, [
                "area"   => $area,
                "index"  => $n++,
                "total"  => count($areas),
                "max"    => $most,
                "limit"  => $limit,
                "sorted" => true,
                "subs"   => true,
                "url"    => is_callable($url) ? (string) $url((string) $area["slug"]) : "",
                "tile"   => $tile,
                "cells"  => $cells[$key] ?? 1,
                "symbol" => $symbols[$area["slug"]] ?? "",
                "flaps"  => djs_tile_longest($names, DJS_TILE_FLAPS),
                "level"  => 2,
                // Kuerzer als die laengste Liste: Dort ist Platz fuer die ganzen Kurztexte, bei weniger als halb
                // so vielen Eintraegen auch fuer zwei je Eintrag
                "texts"  => !$fill || $sizes[$key] >= $shown ? 0 : (2 * $sizes[$key] < $shown ? 2 : 1),
            ]);
        } ?>
    </div>
</section>
