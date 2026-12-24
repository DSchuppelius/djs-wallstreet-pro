<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : content.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Weiterlesen-/Alle-anzeigen-Buttons. Frueher GET-Formulare (dabei ging der Anker
 * #more-ID verloren, und Screenreader meldeten ein Formular) - jetzt echte Links.
 */
defined("ABSPATH") || exit;

function form_more_button($more = "") {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $more_text     = empty($more) ? $current_setup->get("blog_template_read_more") : $more;
    $url           = get_permalink() . "#more-" . (int) get_the_ID();
    $label         = sprintf(
        /* translators: 1: button text, 2: post title */
        __('%1$s: %2$s', "djs-wallstreet-pro"),
        wp_strip_all_tags($more_text),
        wp_strip_all_tags(get_the_title())
    );

    return sprintf(
        '<a href="%s" class="btn btn-primary btn-sm more blog-btn" aria-label="%s">%s<span class="material-icons" aria-hidden="true">read_more</span></a>',
        esc_url($url),
        esc_attr($label),
        esc_html($more_text)
    );
}

function get_the_read_more($class = "blog-btn-col") {
    return '<div class="' . esc_attr($class) . '">' . form_more_button() . "</div>";
}

function the_read_more($class = "blog-btn-col") {
    echo get_the_read_more($class);
}

function get_the_show_all($link, $text, $target = false, $button_class = "more blog") {
    if (empty($text) || empty($link)) {
        return "";
    }
    return sprintf(
        '<div class="show-all-btn"><a href="%s" %s class="btn btn-primary btn-wide %s">%s</a></div>',
        esc_url($link),
        get_blank_target($target) . ($target ? ' rel="noopener"' : ""),
        esc_attr($button_class),
        esc_html($text)
    );
}

function the_show_all($link, $text, $target = false, $button_class = "more blog") {
    echo get_the_show_all($link, $text, $target, $button_class);
}

// Der Weiterlesen-Link aus <!--more--> bekommt denselben Button.
function new_content_more($more) {
    return '<span class="blog-btn-col">' . form_more_button() . "</span>";
}
add_filter("the_content_more_link", "new_content_more");

function content_width() {
    global $content_width;
    if (is_page_template("template-blog/blog-fullwidth.php")) {
        $content_width = 950;
    }
}
add_action("template_redirect", "content_width");

/**
 * Akismet-Datenschutzhinweis wie bisher im Rahmen des Kommentarformulars (unter dem Senden-Knopf)
 * statt lose dahinter: Akismet haengt ihn an "comment_form_after", das Theme setzt ihn in das
 * Formular ("comment_form"). So wandert er auch beim Antworten mit dem Formular mit.
 */
add_action("comment_form_before", static function () {
    $callback = ["Akismet", "display_comment_form_privacy_notice"];
    if (class_exists("Akismet") && has_action("comment_form_after", $callback) !== false) {
        remove_action("comment_form_after", $callback);
        add_action("comment_form", static fn() => Akismet::display_comment_form_privacy_notice());
    }
});

/**
 * Inhaltsbilder ohne Breite/Hoehe im Markup (Jetpack-Galerien, Slideshows, von Hand eingefuegte
 * Bilder) bekommen von WordPress kein loading="lazy" - die Blogliste lud deshalb alle auf einmal,
 * oft die Originale in voller Groesse. Die Entscheidung trifft weiter der Core (die ersten Bilder
 * einer Seite bleiben sofort ladend); das Theme liefert ihm nur die fehlenden Masse, soweit das
 * Markup sie kennt (data-orig-size), und setzt selbst keine width/height-Attribute.
 */
add_filter("wp_content_img_tag", static function ($html, $context) {
    if (!is_string($html) || str_contains($html, " loading=") || !function_exists("wp_get_loading_optimization_attributes")) {
        return $html;
    }
    $width  = 1000;
    $height = 1000;
    if (preg_match('/\sdata-orig-size="(\d+),(\d+)"/', $html, $m)) {
        [$width, $height] = [(int) $m[1], (int) $m[2]];
    }
    $attrs = wp_get_loading_optimization_attributes("img", ["width" => $width, "height" => $height], $context);
    if (($attrs["loading"] ?? "") !== "lazy") {
        return $html;
    }
    return preg_replace('/^<img\b/i', '<img loading="lazy"', $html, 1);
}, 10, 2);

// Jetpack "Aehnliche Beitraege": Ist in Jetpack keine Ueberschrift eingeschaltet, steht der Block
// ohne jeden Hinweis im Inhalt. Dann bekommt er hier eine - bei Tools "Aehnliche Tools".
// Ebene 2 statt Jetpacks h3: Der Block ist ein Abschnitt der Seite wie "Mehr aus ..." und die
// Kommentare. Als h3 hing er unter der letzten Zwischenueberschrift des Beitrags, und ohne eine
// solche fehlte in der Gliederung eine Ebene (h1 -> h3). Jetpacks eigene Ueberschrift wird ebenso
// h2; was ein anderer Filter daraus gemacht hat, bleibt. Aussehen: plugins.css (nach der Klasse).
add_filter("jetpack_relatedposts_filter_headline", static function ($headline) {
    $headline = (string) $headline;
    if (trim($headline) !== "") {
        return (string) preg_replace('~^(\s*)<h3(\s[^>]*\bclass="jp-relatedposts-headline"[^>]*>(?:(?!</?h3\b).)*)</h3>(\s*)$~s', '$1<h2$2</h2>$3', $headline);
    }
    $text = __("Similar posts", "djs-wallstreet-pro");
    if (function_exists("djs_is_tool_single") && djs_is_tool_single()) {
        $text = __("Similar tools", "djs-wallstreet-pro");
    } elseif ($catalog = djs_catalog_single()) {
        $text = $catalog->similar();
    }
    return '<h2 class="jp-relatedposts-headline"><em>' . esc_html($text) . "</em></h2>";
});

// Jetpack "Aehnliche Beitraege" auf der Seite eines Eintrags mit eigenem Verzeichnis (Fehler & Loesungen, Ratgeber,
// Mediathek): Nennt die Seite darunter selbst weitere ("Mehr zu ..."), standen dieselben Eintraege zweimal da.
// Ohne eigene Liste bleibt der Block.
add_filter("jetpack_relatedposts_filter_enabled_for_request", static function ($enabled) {
    return $enabled && !(function_exists("djs_catalog_single") && djs_catalog_single()?->shows_related());
});

// Jetpack "Aehnliche Beitraege": Ohne Beitragsbild nimmt Jetpack irgendein Bild aus dem Inhalt -
// bei Tools etwa eine Formel, die auf Kachelgroesse gezogen unscharf dasteht. Als Bild gilt nur
// das Beitragsbild (oder das Vorschaubild eines Videos aus dem Extensions-Plugin); alles andere
// bekommt die Platzhalterflaeche des Themes (plugins.css). Filter: djs_related_content_image
add_filter("jetpack_relatedposts_returned_results", static function ($results) {
    if (!is_array($results)) {
        return $results;
    }
    foreach ($results as $i => $item) {
        $id = (int) ($item["id"] ?? 0);
        if (!$id || empty($item["img"]["src"])) {
            continue;
        }
        $own = has_post_thumbnail($id) || (string) get_post_meta($id, "_djs_video_preview", true) !== "";
        if (!$own && !apply_filters("djs_related_content_image", false, $id)) {
            $results[$i]["img"] = array_merge((array) $item["img"], ["src" => "", "srcset" => "", "width" => 0, "height" => 0, "alt_text" => ""]);
        }
    }
    return $results;
});

/**
 * Die Bildgroessen eines Anhangs, die ein Wasserzeichen tragen - so wie es das Wasserzeichen-Plugin
 * festgehalten hat (DJS Watermark je Anhang, Image Watermark ueber seine Einstellung). Leer, wenn
 * kein Plugin etwas markiert hat.
 *
 * @return string[]
 */
function djs_image_marked_sizes(int $attachment_id): array {
    $sizes = get_post_meta($attachment_id, "_djs_watermarked_sizes", true);
    if (!is_array($sizes) || !$sizes) {
        $sizes = [];
        if ((int) get_post_meta($attachment_id, "iw-is-watermarked", true) === 1) {
            $options = get_option("image_watermark_options");
            $on      = is_array($options) && is_array($options["watermark_on"] ?? null) ? $options["watermark_on"] : [];
            $sizes   = array_keys(array_filter($on, static fn($v): bool => (int) $v === 1));
        }
    }
    return array_map("strval", (array) apply_filters("djs_image_marked_sizes", $sizes, $attachment_id));
}

/**
 * Adresse, unter der ein Bild gross gezeigt wird (Dialog): die groesste Fassung mit Wasserzeichen.
 * Das Original nur, wenn es selbst markiert ist oder kein Plugin etwas markiert hat.
 */
function djs_image_view_url(int $attachment_id): string {
    static $cache = [];
    if (isset($cache[$attachment_id])) {
        return $cache[$attachment_id];
    }
    $url    = (string) wp_get_attachment_url($attachment_id);
    $marked = djs_image_marked_sizes($attachment_id);
    if ($marked && !in_array("full", $marked, true)) {
        // Die breiteste markierte Fassung im Seitenverhaeltnis des Originals; beschnittene
        // Fassungen (Banner, Quadrat) nur, wenn es keine andere gibt.
        $meta  = wp_get_attachment_metadata($attachment_id);
        $ratio = !empty($meta["width"]) && !empty($meta["height"]) ? $meta["width"] / $meta["height"] : 0;
        $best  = "";
        $score = 0;
        foreach ($marked as $size) {
            $width  = (int) ($meta["sizes"][$size]["width"] ?? 0);
            $height = (int) ($meta["sizes"][$size]["height"] ?? 0);
            if (!$width || !$height) {
                continue;
            }
            $whole = $ratio > 0 && abs($width / $height - $ratio) <= 0.02 * $ratio;
            $value = $width + ($whole ? 1000000 : 0);
            if ($value > $score) {
                $best  = $size;
                $score = $value;
            }
        }
        $src = $best !== "" ? wp_get_attachment_image_src($attachment_id, $best) : false;
        if ($src) {
            $url = (string) $src[0];
        }
    }
    return $cache[$attachment_id] = (string) apply_filters("djs_image_view_url", $url, $attachment_id);
}

// Verlinkte Bilder im Inhalt, deren Link auf die Bilddatei zeigt, oeffnen sich im Dialog statt
// als nackte Datei, von der nur "Zurueck" im Browser wieder wegfuehrt (assets/js/lightbox.js).
// Das Skript wird nur geladen, wenn der Inhalt ein solches Bild hat. Der Link zeigt danach auf die
// Fassung mit Wasserzeichen (djs_image_view_url), nicht mehr auf das Original.
add_filter("the_content", static function ($content) {
    if (!is_string($content) || stripos($content, "<img") === false) {
        return $content;
    }
    $found  = false;
    $result = preg_replace_callback('~(<a\b[^>]+href=["\'])([^"\']+\.(?:jpe?g|png|gif|webp|avif|svg)(?:\?[^"\']*)?)(["\'][^>]*>\s*(?:<[a-z]+\b[^>]*>\s*)?<img\b[^>]*>)~i', static function (array $m) use (&$found): string {
        $found = true;
        $id    = preg_match('~\bwp-image-(\d+)\b~', $m[3], $c) ? (int) $c[1] : (int) attachment_url_to_postid(html_entity_decode($m[2]));
        $view  = $id ? djs_image_view_url($id) : "";
        return $m[1] . ($view !== "" ? esc_url($view) : $m[2]) . $m[3];
    }, $content);
    if ($found) {
        djs_use_script("lightbox");
    }
    return is_string($result) ? $result : $content;
}, 20);

// Tabellenkoepfe bleiben beim Scrollen stehen (assets/js/table-head.js, plugins.css): Das Skript wird nur
// geladen, wenn der Inhalt eine Tabelle hat. Die Rechner der Toolbox laden es selbst
// (template-parts/tool/single.php) - ihre Ergebnistabellen entstehen erst im Browser.
add_filter("the_content", static function ($content) {
    if (is_string($content) && stripos($content, "<table") !== false) {
        djs_use_script("table-head");
    }
    return $content;
}, 20);

// Block "Reiter" (WordPress): Jedes Feld traegt den Namen seines Reiters als data-label. Auf Papier
// entfaellt die Reiterleiste, und print.css setzt den Namen als Ueberschrift ueber das Feld - sonst
// stuenden die Felder ohne Zuordnung untereinander.
add_filter("render_block_core/tab-panel", static function ($html, $block) {
    $label = trim(wp_strip_all_tags((string) ($block["attrs"]["label"] ?? "")));
    if (!is_string($html) || $label === "") {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor($html);
    if (!$tags->next_tag(["class_name" => "wp-block-tab-panel"])) {
        return $html;
    }
    $tags->set_attribute("data-label", $label);
    return $tags->get_updated_html();
}, 10, 2);

/**
 * Das Beitragsbild einer Einzelansicht als Link, der es im Dialog gross zeigt (Fassung mit
 * Wasserzeichen). Laedt das Skript des Dialogs.
 */
function djs_lead_image(string $size): void {
    $id = (int) get_post_thumbnail_id();
    djs_use_script("lightbox"); ?>
    <a class="entry__zoom" href="<?php echo esc_url(djs_image_view_url($id)); ?>" data-lightbox="image">
        <?php the_post_thumbnail($size, ["class" => "entry__img", "loading" => "eager", "fetchpriority" => djs_lead_priority()]); ?>
    </a>
    <?php
}
