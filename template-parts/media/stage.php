<?php
/*
 * Created on   : Sun Dec 20 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : stage.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein eigenes Video auf der Leinwand (own.php): das Video, daneben wann und wo es entstand. Nur das erste ist zu sehen;
 * media.js wechselt, wenn jemand im Streifen ein anderes waehlt. $args: entry, first (das sichtbare).
 */
defined("ABSPATH") || exit;

$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
$first    = !empty($args["first"]);
$key      = djs_media_key($entry);
$file     = (string) ($entry["file"] ?? "");
$title_id = "media-stage-" . str_replace(":", "-", $key);
$made     = (int) ($entry["made"] ?? 0);
$facts    = array_filter([
    __("Recorded", "djs-wallstreet-pro")       => $made > 0 ? wp_date((string) get_option("date_format"), $made) : "",
    __("Place", "djs-wallstreet-pro")          => (string) ($entry["place"] ?? ""),
    __("Topic", "djs-wallstreet-pro")          => djs_media_topic_name($entry),
    __("Running time", "djs-wallstreet-pro")   => djs_media_length($entry),
    __("Presented on", "djs-wallstreet-pro")   => (int) $entry["date"] > 0 ? wp_date((string) get_option("date_format"), (int) $entry["date"]) : "",
]); ?>
<section class="media-stage" data-media-stage="<?php echo esc_attr($key); ?>" aria-labelledby="<?php echo esc_attr($title_id); ?>"<?php echo $first ? "" : " hidden"; ?>>
    <div class="media-stage__screen">
        <?php if ($file !== "") { ?>
            <video controls playsinline preload="<?php echo $first ? "metadata" : "none"; ?>" src="<?php echo esc_url($file); ?>"></video>
        <?php } else {
            get_template_part("template-parts/media/player", null, ["url" => (string) ($entry["play"] ?? ""), "title" => (string) $entry["title"], "page" => (string) $entry["url"], "kind" => "wide", "key" => $key]);
        } ?>
    </div>
    <div class="media-stage__body">
        <span class="media-stage__kicker"><span class="material-icons" aria-hidden="true"><?php echo $file !== "" ? "videocam" : "smart_display"; ?></span><?php
            echo esc_html($file !== "" ? __("Filmed myself", "djs-wallstreet-pro")
                /* translators: %s: name of a provider, e.g. "YouTube" */
                : sprintf(__("My channel at %s", "djs-wallstreet-pro"), (string) $entry["sender"])); ?></span>
        <h2 class="media-stage__title" id="<?php echo esc_attr($title_id); ?>" tabindex="-1"><?php echo esc_html((string) $entry["title"]); ?></h2>
        <dl class="catalog-facts">
            <?php foreach ($facts as $label => $value) { ?><div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd></div><?php } ?>
        </dl>
        <?php if ((string) $entry["text"] !== "") { ?><p><?php echo esc_html((string) $entry["text"]); ?></p><?php } ?>
        <p class="media-stage__acts"><?php get_template_part("template-parts/media/marks", null, ["key" => $key, "seen" => false]); ?><a class="media-link" href="<?php echo esc_url((string) $entry["url"]); ?>"><span class="material-icons" aria-hidden="true">arrow_forward</span><?php esc_html_e("To the page of the video", "djs-wallstreet-pro"); ?></a></p>
    </div>
</section>
