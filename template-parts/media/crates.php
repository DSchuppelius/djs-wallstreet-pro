<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : crates.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Musik: je Thema ein Regal mit Kisten (Unterthemen), darin die Platten als Ruecken, jede in ihrer eigenen Farbe aus
 * der Farbrichtung der Kiste (djs_media_tone). Die Vorderseite (.media-record__face) zeigen nur die Stile Huellen und
 * Kassetten (Customizer: Theme-Stil), sonst bleibt sie verborgen. Der Name einer Kiste fuehrt zu
 * ihrer eigenen Seite (collection.php).
 * $args: shelves (djs_media_crates), records (djs_media_records), deck (Schluessel der aufgelegten Platte), topic.
 */
defined("ABSPATH") || exit;

$shelves = (array) ($args["shelves"] ?? []);
$records = (array) ($args["records"] ?? []);
$deck    = (string) ($args["deck"] ?? "");
$topic   = (string) ($args["topic"] ?? "");
$kinds   = djs_media_page_kinds();

foreach ($shelves as $s => $shelf) {
    $title_id = "media-shelf-" . $s;
    // Ein Thema ohne Unterthemen ist Regal und Kiste zugleich: Der Name steht dann nur an der Kiste
    $solo = count($shelf["crates"]) === 1 && $shelf["crates"][0]["slug"] === $shelf["slug"]; ?>
    <section class="media-records" aria-labelledby="<?php echo esc_attr($title_id); ?>">
        <h2 class="media-records__title<?php echo $solo ? " screen-reader-text" : ""; ?>" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html($shelf["name"]); ?></h2>
        <div class="media-crates">
            <?php foreach ($shelf["crates"] as $crate) { ?>
                <div class="media-crate" style="--hue:<?php echo (int) $crate["hue"]; ?>;--n:<?php echo count($crate["entries"]); ?>">
                    <div class="media-crate__head">
                        <h3 class="media-crate__name"><?php echo djs_media_collection_link($crate, "music", $kinds, $topic); // maskiert ?></h3>
                        <span class="media-crate__count" data-of="<?php echo esc_attr(djs_media_part_of(count($crate["entries"]))); ?>"><?php
                            /* translators: %s: number of playlists or sets in a crate */
                            echo esc_html(sprintf(_n("%s record", "%s records", count($crate["entries"]), "djs-wallstreet-pro"), number_format_i18n(count($crate["entries"])))); ?></span>
                    </div>
                    <ul class="media-crate__row">
                        <?php foreach ($crate["entries"] as $entry) {
                            $record = $records[djs_media_key($entry)]; ?>
                            <li><a class="media-record" href="<?php echo esc_url($record["url"]); ?>" style="--hue:<?php echo (int) $record["hue"]; ?>;--s:<?php echo (int) $record["sat"]; ?>%;--l:<?php echo (int) $record["light"]; ?>%;--j:<?php echo (int) $record["lift"]; ?>px" title="<?php echo esc_attr($record["title"]); ?>"<?php echo $record["key"] === $deck ? ' aria-current="true"' : ""; ?> <?php echo djs_media_record_data($record); // maskiert ?>><span><?php echo esc_html($record["spine"]); ?></span><i class="media-record__face" aria-hidden="true"><span class="media-record__series"><?php echo esc_html($record["crate"]); ?></span><span class="media-record__big"><?php echo esc_html($record["big"]); ?></span></i></a></li>
                        <?php } ?>
                    </ul>
                    <div class="media-crate__foot"><span><?php echo esc_html($crate["years"]); ?></span><span><?php echo esc_html($crate["service"]); ?></span></div>
                </div>
            <?php } ?>
        </div>
    </section>
<?php } ?>
