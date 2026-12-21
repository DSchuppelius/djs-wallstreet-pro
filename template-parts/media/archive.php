<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Uebersicht der Mediathek (Archiv des Inhaltstyps, Seiten der Arten und Themen): Kopf mit der Leiste der Arten,
 * darunter die Seite der aufgerufenen Art. Die Sendungen haben drei Ansichten (Regal, Abendprogramm, Katalog), die
 * anderen Arten je eine eigene Vorlage (films, own, music, sounds). Mit ?area=<Kurzname> oder auf der Seite eines
 * Themas geht es nur um dieses, in der Art seiner meisten Eintraege.
 */
defined("ABSPATH") || exit;

get_template_parts(["template-parts/index/index", "banner"], true);

djs_layout_start(["sidebar" => "none", "class" => "page-full-width media-overview"]);

$pages = djs_media_pages();
$area  = $pages->area();
$topic = $area ? $area["slug"] : "";
$kind  = djs_media_kind_now();
$shows = $kind === "shows" || !djs_media_has_sections();
$view  = $kind === "shows" ? djs_media_view() : $kind;
$page  = djs_media_kind_page($kind);
$intro = $area ? "" : ($kind === "shows" ? $pages->intro() : $page["intro"]);

// Kopf: Arten, Einleitung, Weg zurueck, Ansichten. Eine Website mit nur einer Art und ohne Einleitung hat keinen.
ob_start();
get_template_part("template-parts/media/kinds", null, ["kind" => $kind, "topic" => $topic]);
if ($intro !== "") { ?><p class="catalog-head__intro"><?php echo wp_kses_post($intro); ?></p><?php }
if ($area) { ?><p class="catalog-head__back"><a href="<?php echo esc_url($kind === "shows" ? djs_media_view_url($view) : $page["url"]); ?>"><?php echo esc_html($kind === "music" ? __("All collections", "djs-wallstreet-pro") : __("All topics", "djs-wallstreet-pro")); ?></a></p><?php }
if ($shows) {
    get_template_part("template-parts/catalog/views", null, ["views" => djs_media_views($topic), "view" => $view]);
    if ($view === "shelf") {
        get_template_part("template-parts/media/kept", null, ["entries" => djs_media_kind_entries("shows", $topic)]);
    }
}
$head = trim((string) ob_get_clean()); ?>
<div class="media-library media-library--<?php echo esc_attr($kind); ?>" data-media-library data-text-keep="<?php esc_attr_e("saved", "djs-wallstreet-pro"); ?>" data-text-seen="<?php esc_attr_e("watched", "djs-wallstreet-pro"); ?>">
    <?php if ($head !== "") { ?>
        <article class="entry entry--page surface-card">
            <div class="entry__body">
                <div class="catalog-head"><?php echo $head; // Markup der Vorlagen, dort escaped ?></div>
            </div>
        </article>
    <?php }
    get_template_part("template-parts/media/" . $view, null, ["topic" => $topic]);
    // Spenden-Abschnitt (Customizer: Globale Optionen > Unterstuetzung)
    echo djs_support_box("media", "surface-card", $kind);
    get_template_part("template-parts/catalog/foot", null, ["hub" => djs_media_hub()]); ?>
</div>
<?php
// Strukturierte Daten: die neuesten - die ganze Liste waere laenger als die Seite selbst
djs_tool_overview_schema(array_slice(djs_media_kind_entries($kind, $topic), 0, 50), $pages->heading(), $pages->canonical());

djs_layout_end();
get_footer();
