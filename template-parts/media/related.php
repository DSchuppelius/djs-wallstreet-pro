<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : related.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * "Passt dazu" auf der Seite eines Eintrags: Jede Art zeigt ihre eigenen Gegenstaende wie in ihrer Uebersicht -
 * Plattenhuellen, Plakate, Bilder vom Filmstreifen, Huellen, Tasten der Geraeusche. Ohne Luecke: djs_media_mates()
 * liefert nur Anzahlen, die in jeder Breite volle Reihen ergeben (media.css, .media-mates).
 * $args: post_id, gone (das Video gibt es nicht mehr), path (Themen des Eintrags, oberstes zuerst).
 */
defined("ABSPATH") || exit;

$post_id = (int) ($args["post_id"] ?? 0);
$self    = djs_media_pages()->entry($post_id);
$kind    = $self ? djs_media_kind_of($self) : "shows";
$mates   = djs_media_mates($post_id, $kind);
if (!$mates) {
    return;
}
$path    = (array) ($args["path"] ?? []);
$records = $kind === "music" ? djs_media_records(djs_media_crates(djs_media_kind_entries("music")), array_map("djs_media_key", $mates)) : [];
$posters = $kind === "films" ? djs_media_film_groups(djs_media_kind_entries("films")) : []; ?>
<section class="tool-related media-related surface-card" aria-labelledby="media-related-title"<?php echo $kind === "sounds" ? " data-media-sounds" : ""; ?>>
    <h2 class="tool-related__title" id="media-related-title"><?php echo esc_html(!empty($args["gone"]) ? __("Watch instead", "djs-wallstreet-pro") : __("Goes well with this", "djs-wallstreet-pro")); ?></h2>
    <ul class="<?php echo $kind === "sounds" ? "media-pads" : "media-mates media-mates--" . esc_attr($kind); ?>" data-count="<?php echo count($mates); ?>">
        <?php foreach ($mates as $entry) {
            if ($kind === "sounds") {
                get_template_part("template-parts/media/pad", null, ["entry" => $entry]);
                continue;
            } ?>
            <li><?php
                if ($kind === "music") {
                    get_template_part("template-parts/media/sleeve", null, ["record" => $records[djs_media_key($entry)]]);
                } elseif ($kind === "films") {
                    $group = djs_media_film_group($posters, $entry);
                    get_template_part("template-parts/media/poster", null, ["entry" => $entry, "name" => $group["name"], "ink" => $group["ink"]]);
                } elseif ($kind === "own") {
                    get_template_part("template-parts/media/frame", null, ["entry" => $entry]);
                } else { ?><a class="media-mate" href="<?php echo esc_url((string) $entry["url"]); ?>"><?php echo djs_media_front($entry); // maskiert ?></a><?php } ?></li>
        <?php } ?>
    </ul>
    <?php // Musik und Filmtipps haben eigene Themen; bei eigenen Videos teilen sie sich das Thema mit den Sendungen
    if (in_array($kind, ["sounds", "own"], true) || !$path) {
        $page = $kind === "sounds" ? ["url" => djs_media_sounds_url(), "title" => djs_media_sounds_page()["title"]] : djs_media_kind_page($kind);
        the_show_all($page["url"], $page["title"], false, "media-all media-all--" . $kind);
    } else {
        // Playlists und Filmtipps stehen in Sammlungen (Unterthemen), Sendungen auf dem Brett ihres Themas
        $path = $kind === "shows" ? [$path[0]] : $path;
        /* translators: %s: name of a topic, e.g. "History" */
        the_show_all(djs_media_collection_of($path, $kind), sprintf(__("All on %s", "djs-wallstreet-pro"), (string) end($path)["name"]), false, "media-all media-all--" . $kind);
    } ?>
</section>
