<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : pad.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Eine Tonaufnahme zum Antippen: Wellenform, Name, Laenge, daneben der Weg zu ihrer Seite. Eine lange Aufnahme bekommt
 * eine doppelt breite Taste, ein Zitat eine nach der Laenge seines Wortlauts; es nennt dazu seinen Film. Fehlt er, sehen
 * das nur Redakteure. In der Uebersicht haengt media.js das Band zum Merken an (Vorlage in sounds.php).
 * $args: entry (Eintrag aus djs_media_sounds), quote (als Zitat zeigen).
 */
defined("ABSPATH") || exit;

$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
$title  = (string) $entry["title"];
$quote  = !empty($args["quote"]);
$source = (string) $entry["source"];
$length = djs_media_length($entry);
$class  = !$quote && (int) $entry["seconds"] >= DJS_MEDIA_LONG_SOUND ? " media-pad--long" : "";
if ($quote) {
    $size  = mb_strlen($title);
    $class = " media-pad--quote" . ($size >= DJS_MEDIA_WIDE_QUOTE ? " media-pad--wide" : "") . ($size >= DJS_MEDIA_FULL_QUOTE ? " media-pad--full" : "");
}
// Fehlt der Film, sieht das nur, wer den Eintrag bearbeiten darf
$missing = $quote && $source === "" && (int) ($entry["blog_id"] ?? 0) === get_current_blog_id() && current_user_can("edit_post", (int) $entry["id"]); ?>
<li class="media-pad<?php echo esc_attr($class); ?>" data-media="<?php echo esc_attr(djs_media_key($entry)); ?>" data-media-pad="<?php echo esc_url((string) $entry["file"]); ?>"<?php if ($quote) { ?> data-source="<?php echo esc_attr($source); ?>"<?php } ?>>
    <button type="button" class="media-pad__play" aria-pressed="false">
        <?php echo djs_media_wave_svg((array) $entry["wave"]); // festes Markup ?>
        <span class="media-pad__name"><?php echo esc_html($title); ?></span>
        <span class="media-pad__length"><?php echo esc_html($quote ? implode(" · ", array_filter([$length, $source])) : $length);
            if ($missing) { ?> <span class="media-pad__missing"><?php esc_html_e("Film missing", "djs-wallstreet-pro"); ?></span><?php } ?></span>
    </button>
    <a class="media-pad__page" href="<?php echo esc_url((string) $entry["url"]); ?>" aria-label="<?php
        /* translators: %s: title of a recording */
        echo esc_attr(sprintf(__("Page of “%s”", "djs-wallstreet-pro"), $title)); ?>"><span class="material-icons" aria-hidden="true">arrow_forward</span></a>
</li>
