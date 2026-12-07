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
add_filter("jetpack_relatedposts_filter_headline", static function ($headline) {
    if (trim((string) $headline) !== "") {
        return $headline;
    }
    $text = function_exists("djs_is_tool_single") && djs_is_tool_single()
        ? __("Similar tools", "djs-wallstreet-pro")
        : __("Similar posts", "djs-wallstreet-pro");
    return '<h3 class="jp-relatedposts-headline"><em>' . esc_html($text) . "</em></h3>";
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

// Verlinkte Bilder im Inhalt, deren Link auf die Bilddatei zeigt, oeffnen sich im Dialog statt
// als nackte Datei, von der nur "Zurueck" im Browser wieder wegfuehrt (assets/js/lightbox.js).
// Das Skript wird nur geladen, wenn der Inhalt ein solches Bild hat.
add_filter("the_content", static function ($content) {
    if (is_string($content) && preg_match('~<a\b[^>]+href=["\'][^"\']+\.(?:jpe?g|png|gif|webp|avif|svg)(?:\?[^"\']*)?["\'][^>]*>\s*(?:<[a-z]+\b[^>]*>\s*)?<img\b~i', $content)) {
        djs_use_script("lightbox");
    }
    return $content;
}, 20);
