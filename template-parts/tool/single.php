<?php
/*
 * Created on   : Sun Nov 29 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Einzelnes Tool (zwischen get_header und get_footer). $args: layout
 *   full     volle Breite, kein Datum - wie das Seitentemplate "Page Full Width (without date)",
 *            das die Rechner frueher als Seiten nutzten
 *   sidebar  mit der Sidebar der Seite
 *   narrow   schmale, mittige Spalte fuer kleine Rechner und Texte
 *   bare     ohne Innenabstand: der Inhalt (eingebettete Anwendung, breite Tabelle) fuellt die Flaeche
 * Ohne Angabe gilt Toolbox > Einstellungen; je Tool waehlbar ueber die Templates "Tool: ..."
 * (template-single/tool-*.php). Darunter weitere Tools aus demselben Bereich (der Bereich selbst
 * steht in den Brotkruemeln). Autor und Datum unter dem Inhalt nur, wenn es in den
 * Toolbox-Einstellungen eingeschaltet ist (siehe djs_show_post_meta).
 * Am Ende der Kachel: "App & offline" (Web-App des Post-Types-Plugins, tools.js initToolApp),
 * "Einbetten" (Code fuer andere Websites, functions/theme/tool_embed.php, tools.js initToolEmbed) und
 * "Merken" (erscheinen mit JavaScript, tools.js initToolFavorites). Darunter
 * der Weg zum vorherigen und naechsten Tool des Bereichs - im Aufbau der Beitragsnavigation.
 */
defined("ABSPATH") || exit;

$layout = djs_tool_style("single", (string) ($args["layout"] ?? ""));

// Merken, zuletzt benutzt, Tabellen suchen und sortieren
djs_use_script("tools");
// Stehende Tabellenkoepfe - die Ergebnistabellen der Rechner entstehen erst im Browser
djs_use_script("table-head");

get_template_part("template-parts/index/index", "banner");

djs_layout_start([
    "sidebar" => $layout === "sidebar" ? "right" : "none",
    "class"   => ($layout === "sidebar" ? "" : "page-full-width ") . "tool-detail tool-detail--" . $layout,
]);

while (have_posts()) {
    the_post();

    $tool_id = get_the_ID();
    $kind    = djs_tool_kind($tool_id);
    $path    = djs_tools_area_path($tool_id);

    // Hinweis "ohne Gewaehr" (Post-Types-Plugin ab 1.19.0, Toolbox > Einstellungen > Hinweis). Zwei
    // Formen, einzeln oder zusammen: eine eigene Kachel zwischen dem Tool und dem, was darauf folgt,
    // und ein rotes Symbol in der Ecke oben rechts des Tools, das den Text in einem Dialog zeigt.
    $notice      = function_exists("djs_tool_notice") ? djs_tool_notice($tool_id) : [];
    $notice_form = $notice ? (string) ($notice["style"] ?? "tile") : "";
    $notice_icon = in_array($notice_form, ["icon", "both"], true);
    $notice_name = $notice ? rtrim((string) $notice["label"], ":") : "";
    // $label: mit dem fett gesetzten "Hinweis:" davor (Kachel) - im Dialog steht er in der Titelzeile
    $notice_text = static function (bool $label = true) use ($notice): void {
        if ($label) { ?><strong><?php echo esc_html((string) $notice["label"]); ?></strong> <?php }
        echo wp_kses_post((string) $notice["text"]);
        if (!empty($notice["url"])) { ?> <a href="<?php echo esc_url((string) $notice["url"]); ?>"><?php echo esc_html((string) $notice["link"]); ?></a><?php }
    };

    // "Merken" steht als Abschlusszeile in der Kachel des Tools (nicht lose zwischen den Kacheln)
    get_template_part("template-parts/content/content", "complete", ["corner" => !$notice_icon ? null : static function () use ($notice_name): void { ?>
        <button type="button" class="tool-notice-btn" data-dialog-open="tool-notice-dialog" aria-haspopup="dialog"
            aria-label="<?php echo esc_attr($notice_name); ?>" title="<?php echo esc_attr($notice_name); ?>">
            <span class="material-icons" aria-hidden="true">error_outline</span>
        </button>
    <?php }, "footer" => static function (): void { ?>
        <p class="tool-actions" data-tool-actions data-script-only>
            <?php djs_tool_app_button(); ?>
            <?php djs_tool_embed_button(); ?>
            <button type="button" class="btn btn-primary btn-sm tool-fav-btn" aria-pressed="false" data-tool-fav<?php echo djs_tool_fav_labels(); ?><?php echo djs_tool_recent_enabled() ? " data-recent" : ""; ?>
                data-on="<?php esc_attr_e("Remembered", "djs-wallstreet-pro"); ?>" data-url="<?php echo esc_url(get_permalink()); ?>" data-title="<?php echo esc_attr(wp_strip_all_tags(get_the_title())); ?>">
                <span class="material-icons" aria-hidden="true">star_border</span><span data-fav-label><?php esc_html_e("Remember", "djs-wallstreet-pro"); ?></span>
            </button>
        </p>
    <?php }]);

    // Die Kachel steht auch beim Symbol allein in der Seite - nur fuer den Druck, wo es keinen
    // Dialog gibt. <div> statt <aside>: Die Druckansicht der Tools blendet <aside> aus.
    if ($notice) { ?>
        <div class="tool-notice surface-card<?php echo !empty($notice["strict"]) ? " tool-notice--strict" : ""; echo $notice_form === "icon" ? " tool-notice--print" : ""; ?>" role="note">
            <span class="material-icons tool-notice__icon" aria-hidden="true">error_outline</span>
            <p class="tool-notice__text"><?php $notice_text(); ?></p>
        </div>
    <?php }
    if ($notice_icon) { /* Fenster wie Einwilligung und Suche: Glasrahmen, Titelzeile mit rotem Schliessen-Knopf, Fusszeile (layout.css, .glass-dialog) */ ?>
        <dialog id="tool-notice-dialog" class="modal glass-dialog tool-notice-dialog" aria-labelledby="tool-notice-dialog-title">
            <div class="modal-box glass-dialog__box">
                <div class="glass-dialog__bar">
                    <h2 class="glass-dialog__title" id="tool-notice-dialog-title"><?php echo esc_html($notice_name); ?></h2>
                    <form method="dialog" class="glass-dialog__close">
                        <button aria-label="<?php esc_attr_e("Close", "djs-wallstreet-pro"); ?>"><span class="material-icons" aria-hidden="true">close</span></button>
                    </form>
                </div>
                <div class="glass-dialog__body">
                    <p><?php $notice_text(false); ?></p>
                </div>
                <form method="dialog" class="glass-dialog__foot">
                    <button class="btn btn-primary"><?php esc_html_e("Understood", "djs-wallstreet-pro"); ?></button>
                </form>
            </div>
            <form method="dialog" class="modal-backdrop">
                <button tabindex="-1"><?php esc_html_e("Close", "djs-wallstreet-pro"); ?></button>
            </form>
        </dialog>
    <?php }

    $near = djs_tool_neighbors($tool_id);
    if ($near["prev"] || $near["next"]) {
        $is_data = $kind === DJS_TOOL_KIND_DATA;
        $labels  = [
            "prev" => $is_data ? __("Previous table", "djs-wallstreet-pro") : __("Previous tool", "djs-wallstreet-pro"),
            "next" => $is_data ? __("Next table", "djs-wallstreet-pro") : __("Next tool", "djs-wallstreet-pro"),
        ]; ?>
        <nav class="navigation post-nav tool-nav" aria-label="<?php echo esc_attr($path ? sprintf(__("More from %s", "djs-wallstreet-pro"), $path[0]["name"]) : $labels["next"]); ?>">
            <div class="nav-links">
                <?php foreach (["prev" => "nav-previous", "next" => "nav-next"] as $dir => $class) {
                    if ($near[$dir]) { ?>
                        <div class="<?php echo $class; ?>"><a href="<?php echo esc_url($near[$dir]["url"]); ?>" rel="<?php echo $dir; ?>"><span class="post-nav__label"><?php echo esc_html($labels[$dir]); ?></span><span class="post-nav__title"><?php echo esc_html($near[$dir]["title"]); ?></span></a></div>
                    <?php }
                } ?>
            </div>
        </nav>
    <?php }

    $related = djs_tools_related($tool_id, 4);
    if ($related && $path) { ?>
        <section class="tool-related surface-card" aria-labelledby="tool-related-title">
            <h2 class="tool-related__title" id="tool-related-title"><?php
                /* translators: %s: name of a tool area, e.g. "Netzwerk" */
                echo esc_html(sprintf(__("More from %s", "djs-wallstreet-pro"), $path[0]["name"])); ?></h2>
            <div class="card-grid card-grid--4 tool-grid">
                <?php // Die Kacheln teilen sich die Zeile: bei weniger als vier sind sie breiter als im Raster
                $sizes = count($related) < 4 ? "(min-width: 62rem) " . (int) ceil(72 / count($related)) . "rem, 100vw" : "";
                foreach ($related as $i => $tool) {
                    get_template_part("template-parts/tool/card", null, ["tool" => $tool, "index" => $i, "area" => false] + ($sizes !== "" ? ["sizes" => $sizes] : []));
                } ?>
            </div>
            <?php /* Wie unter den anderen Kachel-Abschnitten: der Theme-Button zur Gesamtansicht */
            /* translators: %s: name of a tool area, e.g. "Netzwerk" */
            the_show_all(djs_tool_archive_url($kind, $path[0]["slug"]), sprintf(__("All in %s", "djs-wallstreet-pro"), $path[0]["name"]), false, "project"); ?>
        </section>
    <?php }

    // Spenden-Abschnitt (Customizer: Globale Optionen > Unterstuetzung)
    echo djs_support_box("tool");

    comments_template("", true);
}

djs_layout_end();
