<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht der Mediathek (Archiv des Inhaltstyps, Seiten der Themen): Kopf mit Wahl der Ansicht, darunter das Regal,
 * das Abendprogramm oder der Katalog. Die Seite der Aufnahmen hat denselben Kopf; ein Thema, das nur Aufnahmen hat, zeigt
 * sie ebenfalls. Mit ?area=<Kurzname> oder auf der Seite eines Themas geht es nur um dieses.
 */
defined("ABSPATH") || exit;

get_template_parts(["template-parts/index/index", "banner"], true);

djs_layout_start(["sidebar" => "none", "class" => "page-full-width media-overview"]);

$pages  = djs_media_pages();
$area   = $pages->area();
$topic  = $area ? $area["slug"] : "";
$sounds = djs_media_shows_sounds();
$view   = $sounds ? "sounds" : djs_media_view();
$intro  = $area ? "" : ($sounds ? djs_media_sounds_page()["intro"] : $pages->intro()); ?>
<div class="media-library" data-media-library>
    <article class="entry entry--page surface-card">
        <div class="entry__body">
            <div class="catalog-head">
                <?php if ($intro !== "") { ?><p class="catalog-head__intro"><?php echo wp_kses_post($intro); ?></p><?php }
                if ($area) { ?><p class="catalog-head__back"><a href="<?php echo esc_url($sounds ? djs_media_sounds_url() : djs_media_view_url($view)); ?>"><?php esc_html_e("All topics", "djs-wallstreet-pro"); ?></a></p><?php }
                get_template_part("template-parts/catalog/views", null, ["views" => djs_media_views($topic), "view" => $view]); ?>
            </div>
        </div>
    </article>
    <?php get_template_part("template-parts/media/" . $view, null, ["topic" => $topic]);
    get_template_part("template-parts/catalog/foot", null, ["hub" => djs_media_hub()]); ?>
</div>
<?php
// Strukturierte Daten: die neuesten - die ganze Liste waere laenger als die Seite selbst
djs_tool_overview_schema(array_slice(djs_media_of_topic($sounds ? djs_media_sounds() : djs_media_videos(), $topic), 0, 50), $pages->heading(), $pages->canonical());

djs_layout_end();
get_footer();
