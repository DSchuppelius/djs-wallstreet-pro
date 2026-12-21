<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : collection.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Musik: eine einzelne Sammlung, z. B. "Beats 4 Critical Mass" - jede Platte in ihrer Huelle, davor die Karte mit
 * Namen, Zahl, Jahren und Dienst. Aufbau und Rechnung wie die Plakatwand (djs_media_wall_spans): Die Karte ist so breit,
 * dass alle Reihen voll sind. Darunter der Weg zu den anderen Sammlungen.
 * $args: shelves (djs_media_crates, mit genau einer Kiste), records (djs_media_records), deck (Schluessel der
 * aufgelegten Platte), topic (Kurzname des Themas).
 */
defined("ABSPATH") || exit;

$crate   = $args["shelves"][0]["crates"][0] ?? null;
$records = (array) ($args["records"] ?? []);
if (!is_array($crate)) {
    return;
}
$count = count($crate["entries"]);
$spans = implode(";", array_map(static fn(int $cols): string => "--s" . $cols . ":" . (djs_media_wall_spans([$count], $cols)[0] ?? 1), DJS_MEDIA_WALL_COLUMNS)); ?>
<div class="media-wall media-wall--records" style="--hue:<?php echo (int) $crate["hue"]; ?>">
    <div class="media-wall__card" style="<?php echo esc_attr($spans); ?>">
        <span class="media-wall__count" data-of="<?php echo esc_attr(djs_media_part_of($count)); ?>"><?php echo esc_html(djs_media_kind_note("music", $crate["entries"])); ?></span>
        <h2 class="media-wall__name"><?php echo esc_html($crate["name"]); ?></h2>
        <span class="media-wall__line"><?php echo esc_html(implode(" · ", array_filter([$crate["years"], $crate["service"]]))); ?></span>
    </div>
    <?php foreach ($crate["entries"] as $entry) {
        $record = $records[djs_media_key($entry)];
        get_template_part("template-parts/media/sleeve", null, ["record" => $record, "deck" => $record["key"] === ($args["deck"] ?? "")]);
    } ?>
</div>
<?php get_template_part("template-parts/media/collections", null, ["groups" => array_merge(...array_column(djs_media_crates(djs_media_kind_entries("music")), "crates")), "kind" => "music", "topic" => (string) ($args["topic"] ?? "")]);
