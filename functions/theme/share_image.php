<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : share_image.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Vorschaubilder fuer soziale Netzwerke: Seiten ohne eigenes grosses Bild bekommen eines im Aussehen
 * des Themes (gezeichnet von DJS_Share_Image, class-share-image.php).
 *
 * Ablauf:
 *   1. Beim Aufruf einer Seite prueft das Theme das Bild, das das OG-Plugin gewaehlt hat ("OG" von
 *      iworks oder Jetpack). Ist es zu schwach - keins, das Symbol der Website, schmaler als 600
 *      Pixel -, tritt das Vorschaubild an seine Stelle. Gezeichnet wird dabei nichts: Die Seite
 *      beschreibt nur, was das Bild zeigt, und daraus ergibt sich sein Name (mit Pruefsumme).
 *   2. Liegt das Bild schon in uploads/djs-share/, zeigt og:image dorthin. Sonst auf
 *      /djs-share/<Name>, und die Beschreibung wartet als Transient (DJS_SHARE_IMAGE_TTL).
 *   3. Holt ein Netzwerk das Bild dort ab, zeichnet das Theme es einmal, legt es in uploads ab und
 *      liefert es aus. Seiten, die danach entstehen, verweisen direkt auf die Datei.
 * So entstehen Bilder nur fuer Seiten, die geteilt werden - nicht fuer jede, die eine Suchmaschine
 * aufruft -, und gezeichnet wird nur, was eine Seite selbst beschrieben hat: Ueber die Adresse laesst
 * sich kein Text einschleusen.
 *
 * Nebenbei werden http-Adressen von Bildern bekannter Hosts zu https (DJS_SHARE_IMAGE_HTTPS_HOSTS).
 *
 * Filter: djs_share_image_enabled (bool), djs_share_image_context (Inhalt einer Seite),
 *         djs_share_image_https_hosts (Hosts fuer https).
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-share-image.php";

/** Ordner in uploads und Pfad der Adresse, unter der ein Bild beim ersten Abruf entsteht */
const DJS_SHARE_IMAGE_DIR = "djs-share";
/** So lange wartet die Beschreibung eines Bildes auf den ersten Abruf (Sekunden, 90 Tage) */
const DJS_SHARE_IMAGE_TTL = 7776000;
/**
 * Hosts, die Bilder auch ueber https ausliefern. Das Plugin "OG" speichert Vorschaubilder von YouTube
 * mit http (img.youtube.com) - Netzwerke laden sie teils nicht, auf https-Seiten sind sie gemischter
 * Inhalt. Dazu kommt der Host der Website, wenn sie selbst https hat.
 */
const DJS_SHARE_IMAGE_HTTPS_HOSTS = [
    "img.youtube.com", "i.ytimg.com", "i.vimeocdn.com",
    "secure.gravatar.com", "0.gravatar.com", "1.gravatar.com", "2.gravatar.com",
    "s0.wp.com", "i0.wp.com", "i1.wp.com", "i2.wp.com",
];

/** Darf und kann die Seite Vorschaubilder zeichnen? Nicht in Vorschauen (Customizer, Entwurf). */
function djs_share_image_enabled(): bool {
    $enabled = DJS_Share_Image::supported() && !is_customize_preview() && !is_preview();
    return (bool) apply_filters("djs_share_image_enabled", $enabled);
}

/**
 * Adressen des Website-Symbols in den Groessen, die Plugins als Ersatzbild nehmen
 *
 * @return string[]
 */
function djs_share_image_site_icons(): array {
    $urls = [];
    foreach ([512, 270, 192, 180, 32] as $size) {
        $urls[] = (string) get_site_icon_url($size);
    }
    return array_values(array_unique(array_filter($urls)));
}

/** @return string[] */
function djs_share_image_https_hosts(): array {
    $hosts = DJS_SHARE_IMAGE_HTTPS_HOSTS;
    if (wp_parse_url(home_url(), PHP_URL_SCHEME) === "https") {
        $hosts[] = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    }
    $hosts = (array) apply_filters("djs_share_image_https_hosts", $hosts);
    return array_values(array_unique(array_map(static fn($host): string => strtolower((string) $host), $hosts)));
}

/* -------------------------------------------------------------------------
 *  Was eine Seite zeigt
 * ---------------------------------------------------------------------- */

/**
 * Was das Vorschaubild der aktuellen Seite zeigt:
 *   key    je Seite einer (post-12, term-7, tools-tool-netzwerk, home ...) - Teil des Dateinamens
 *   title  Titel; auf Einzelseiten der des OG-Plugins ($title), sonst der der Seite
 *   kicker Zeile darueber: Bereich eines Tools, System und Code eines Fehlers, Kategorie eines Beitrags, Art eines Archivs
 *   text   ein Satz darunter (Startseite, Uebersichten, Archive)
 *   icon   Name aus Material Icons (Tools, Fehler & Loesungen und ihre Uebersichten)
 * null, wo kein eigenes Bild entsteht - Suche, Datums- und Autorenarchive: Dort bleibt das Bild des
 * Plugins, und die Zahl der Bilder bleibt begrenzt.
 *
 * @return array{key: string, title: string, kicker: string, text: string, icon: string}|null
 */
function djs_share_image_context(string $title = ""): ?array {
    $context = null;
    if (is_front_page()) {
        $context = ["key" => "home", "title" => get_bloginfo("name"), "text" => get_bloginfo("description")];
    } elseif (is_home()) {
        $page    = (int) get_option("page_for_posts");
        $context = ["key" => "blog", "title" => $page ? get_the_title($page) : $title];
    } elseif (function_exists("djs_is_tool_overview") && djs_is_tool_overview()) {
        // Bereich: seine Seite oder die Ansicht ?tab=<Bereich>, sonst die ganze Uebersicht (auch ?view=new)
        $kind = djs_tool_view_kind();
        $term = get_queried_object();
        $area = djs_tool_hub_area();
        if ($term instanceof WP_Term) {
            $key  = "term-" . $term->term_id;
            $icon = function_exists("djs_tool_area_icon") ? djs_tool_area_icon($term->term_id) : "";
        } else {
            $key  = "tools-" . $kind . ($area ? "-" . $area["slug"] : (djs_tool_hub_view() === "new" ? "-new" : ""));
            $icon = (string) ($area["icon"] ?? "");
        }
        $context = [
            "key"   => $key,
            "title" => djs_tool_overview_heading(),
            "text"  => djs_tool_overview_description(),
            "icon"  => $icon ?: djs_tool_default_icon($kind),
        ];
    } elseif ($catalog = djs_catalog_overview()) {
        $area    = $catalog->area();
        $context = [
            "key"   => array_search($catalog, djs_catalogs(), true) . ($area ? "-" . $area["slug"] : ""),
            "title" => $catalog->heading(),
            "text"  => $catalog->description(),
            "icon"  => $area["icon"] ?? $catalog->icon([]),
        ];
    } elseif (is_singular()) {
        $post = get_queried_object();
        if (!$post instanceof WP_Post || !is_post_publicly_viewable($post)) {
            return null;
        }
        $context = ["key" => "post-" . $post->ID, "title" => $title !== "" ? $title : get_the_title($post), "kicker" => djs_share_image_kicker($post)];
        $tool    = function_exists("djs_is_tool_single") && djs_is_tool_single() ? djs_tool_entry($post->ID) : null;
        if ($tool) {
            $context["kicker"] = (string) ($tool["area"]["name"] ?? "");
            $context["icon"]   = (string) $tool["icon"] ?: ((string) ($tool["area"]["icon"] ?? "") ?: djs_tool_default_icon((string) $tool["kind"]));
        }
        // Fehler & Loesung, Ratgeber: ueber dem Titel der Bereich (und der Fehlercode)
        $catalog = djs_catalog_single();
        $entry   = $catalog?->entry($post->ID);
        if ($entry) {
            $context["kicker"] = $catalog->kicker($entry);
            $context["icon"]   = $catalog->icon($entry);
        }
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        if (!$term instanceof WP_Term) {
            return null;
        }
        $taxonomy = get_taxonomy($term->taxonomy);
        $context  = [
            "key"    => "term-" . $term->term_id,
            "title"  => $term->name,
            "kicker" => $taxonomy ? (string) $taxonomy->labels->singular_name : "",
            "text"   => term_description($term->term_id),
        ];
    } elseif (is_post_type_archive()) {
        $type    = get_query_var("post_type");
        $type    = is_array($type) ? (string) reset($type) : (string) $type;
        $context = ["key" => "archive-" . $type, "title" => post_type_archive_title("", false)];
    }
    if ($context === null) {
        return null;
    }
    $context = (array) apply_filters("djs_share_image_context", $context + ["kicker" => "", "text" => "", "icon" => ""]);
    foreach (["key", "title", "kicker", "text", "icon"] as $field) {
        $context[$field] = DJS_Share_Image::clean((string) ($context[$field] ?? ""));
    }
    return $context["key"] !== "" && $context["title"] !== "" ? $context : null;
}

/** Zeile ueber dem Titel eines Beitrags: seine Kategorie (nicht die Standard-Kategorie), bei eigenen Inhaltstypen deren Name */
function djs_share_image_kicker(WP_Post $post): string {
    if ($post->post_type === "post") {
        $default = (int) get_option("default_category");
        foreach (get_the_category($post->ID) as $category) {
            if ((int) $category->term_id !== $default) {
                return (string) $category->name;
            }
        }
        return "";
    }
    if ($post->post_type === "page") {
        return "";
    }
    $type = get_post_type_object($post->post_type);
    return $type ? (string) $type->labels->singular_name : "";
}

/* -------------------------------------------------------------------------
 *  Aussehen
 * ---------------------------------------------------------------------- */

/**
 * Beschreibung des Bildes fuer DJS_Share_Image::render(): Texte aus $context, das Aussehen aus dem
 * Theme - Farbschema, Themefarbe (lesbar auf der Flaeche), Seitenschrift, Hintergrund und Schleier
 * des Schemas, Symbol der Website.
 *
 * @param array{key: string, title: string, kicker: string, text: string, icon: string} $context
 * @return array<string, mixed>
 */
function djs_share_image_spec(array $context): array {
    $scheme  = djs_color_scheme();
    $palette = DJS_Share_Image::PALETTES[$scheme] ?? DJS_Share_Image::PALETTES["dark"];
    $icons   = get_template_directory() . "/assets/css/fonts/icon-material-design";
    $host    = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    return [
        "title"      => $context["title"],
        "kicker"     => $context["kicker"],
        "text"       => $context["text"],
        "icon"       => $context["icon"],
        "site"       => DJS_Share_Image::clean((string) get_bloginfo("name")),
        "host"       => (string) preg_replace('/^www\./', "", $host),
        "scheme"     => $scheme,
        "accent"     => djs_theme_readable_color(get_theme_link_color(), $palette["panel"]),
        "background" => djs_share_image_file((string) djs_scheme_value("background_image", $scheme)),
        "veil"       => djs_background_veil($scheme),
        "logo"       => djs_share_image_logo($scheme),
        "fonts"      => djs_share_image_fonts() + ["icon" => "$icons/MaterialIcons-Regular.ttf"],
        "codepoints" => "$icons/MaterialIcons-Regular.codepoints",
    ];
}

/**
 * Schriften des Bildes: der Titel halbfett (600) in der Schrift der Ueberschriften, sonst wie der
 * Rest (mittel, 500) in der Seitenschrift - je aus der Font-Face-Datei der Schrift
 * (djs_site_font_file()), die zu jeder Staerke die TTF nennt.
 *
 * @return array{title: string, text: string}
 */
function djs_share_image_fonts(): array {
    static $fonts = null;
    if ($fonts === null) {
        $faces = static function (string $relative): array {
            $css = get_template_directory() . "/assets/" . $relative;
            return DJS_Share_Image::font_faces(is_readable($css) ? (string) file_get_contents($css) : "", dirname($css));
        };
        $site    = $faces(djs_site_font_file());
        $heading = djs_heading_font();
        $fonts   = [
            "title" => DJS_Share_Image::font_weight($heading !== "" ? $faces(djs_site_font_file($heading)) : $site, 600),
            "text"  => DJS_Share_Image::font_weight($site, 500),
        ];
    }
    return $fonts;
}

/**
 * Datei hinter einer Adresse in uploads, im Theme oder sonst in wp-content - "" fuer alles andere:
 * Fremde Bilder laedt das Theme nicht.
 */
function djs_share_image_file(string $url): string {
    $url = (string) preg_replace('~[?#].*$~', "", trim($url));
    if ($url === "") {
        return "";
    }
    $upload = wp_upload_dir(null, false);
    $roots  = [
        [(string) ($upload["baseurl"] ?? ""), (string) ($upload["basedir"] ?? "")],
        [get_stylesheet_directory_uri(), get_stylesheet_directory()],
        [get_template_directory_uri(), get_template_directory()],
        // Im Netzwerk: ein Bild aus den Uploads einer anderen Seite
        [content_url(), WP_CONTENT_DIR],
    ];
    $plain = (string) preg_replace('~^https?:~i', "", $url);
    foreach ($roots as [$base, $dir]) {
        $base = (string) preg_replace('~^https?:~i', "", untrailingslashit($base));
        $root = $dir !== "" ? realpath($dir) : false;
        if ($base === "" || !$root || !str_starts_with($plain, $base . "/")) {
            continue;
        }
        $file = realpath($root . rawurldecode(substr($plain, strlen($base))));
        if ($file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) {
            return $file;
        }
    }
    return "";
}

/** Symbol der Website (Customizer > Website-Informationen), sonst das Logo des Schemas - als Datei */
function djs_share_image_logo(string $scheme): string {
    $id   = (int) get_option("site_icon") ?: (int) djs_scheme_value("custom_logo", $scheme);
    $file = $id ? (string) get_attached_file($id) : "";
    return $file !== "" && is_file($file) ? $file : "";
}

/* -------------------------------------------------------------------------
 *  Bild einer Seite, Ablage und Abruf
 * ---------------------------------------------------------------------- */

/** Ordner der Bilder in uploads (dieser Website), "" wenn uploads nicht bereitsteht */
function djs_share_image_dir(): string {
    $upload = wp_upload_dir(null, false);
    return empty($upload["error"]) ? $upload["basedir"] . "/" . DJS_SHARE_IMAGE_DIR : "";
}

function djs_share_image_transient(string $name): string {
    return "djs_share_" . md5($name);
}

/**
 * Vorschaubild der aktuellen Seite - Adresse, Masse, Art und Alternativtext - oder null (keins
 * vorgesehen, oder der Server kann nicht zeichnen). Zeichnet selbst nichts, siehe oben.
 *
 * @return array{url: string, width: int, height: int, type: string, alt: string}|null
 */
function djs_share_image(string $title = ""): ?array {
    if (!djs_share_image_enabled()) {
        return null;
    }
    $context = djs_share_image_context($title);
    $dir     = djs_share_image_dir();
    if ($context === null || $dir === "") {
        return null;
    }
    $spec = djs_share_image_spec($context);
    $name = DJS_Share_Image::file_name($context["key"], determine_locale(), $spec);
    if ($name === "" || !is_readable((string) $spec["fonts"]["title"])) {
        return null;
    }
    if (is_file("$dir/$name")) {
        $upload = wp_upload_dir(null, false);
        $url    = $upload["baseurl"] . "/" . DJS_SHARE_IMAGE_DIR . "/" . $name;
    } else {
        $transient = djs_share_image_transient($name);
        if (get_transient($transient) === false) {
            set_transient($transient, $spec, DJS_SHARE_IMAGE_TTL);
        }
        $url = home_url("/" . DJS_SHARE_IMAGE_DIR . "/" . $name);
    }
    return [
        "url"    => set_url_scheme($url),
        "width"  => DJS_Share_Image::WIDTH,
        "height" => DJS_Share_Image::HEIGHT,
        "type"   => "image/jpeg",
        "alt"    => $context["title"],
    ];
}

/**
 * Zeichnet das Bild $name nach $spec in $dir. Gleichzeitige Abrufe (einen Beitrag auf Mastodon holen
 * viele Server auf einmal ab) zeichnen nur einmal: Die anderen warten auf die Sperre und finden dann
 * das fertige Bild. Aeltere Fassungen desselben Bildes (gleiche Seite und Sprache) werden geloescht.
 *
 * @param array<string, mixed> $spec
 */
function djs_share_image_render(array $spec, string $dir, string $name): bool {
    if (!preg_match(DJS_Share_Image::NAME_PATTERN, $name, $parts) || !wp_mkdir_p($dir) || !wp_is_writable($dir)) {
        return false;
    }
    $file = "$dir/$name";
    $lock = fopen("$file.lock", "c");
    if ($lock) {
        flock($lock, LOCK_EX);
    }
    try {
        if (is_file($file)) {
            return true;
        }
        if (!DJS_Share_Image::render($spec, $file)) {
            return false;
        }
        foreach (glob("$dir/{$parts[1]}.{$parts[2]}.*.jpg") ?: [] as $old) {
            if ($old !== $file) {
                wp_delete_file($old);
            }
        }
        delete_transient(djs_share_image_transient($name));
        return true;
    } finally {
        if ($lock) {
            flock($lock, LOCK_UN);
            fclose($lock);
            wp_delete_file("$file.lock");
        }
    }
}

/**
 * Abruf von /djs-share/<Name>: das Bild aus uploads, beim ersten Mal erst gezeichnet. Ohne wartende
 * Beschreibung (unbekannter Name, abgelaufen) 404. Das Bild aendert sich unter seinem Namen nie,
 * Netzwerke und Browser duerfen es ein Jahr behalten.
 */
function djs_share_image_serve(string $name): void {
    $dir  = djs_share_image_dir();
    $file = "$dir/$name";
    if ($dir === "" || !is_file($file)) {
        $spec = get_transient(djs_share_image_transient($name));
        if ($dir === "" || !is_array($spec) || !djs_share_image_render($spec, $dir, $name)) {
            status_header(404);
            nocache_headers();
            header("Content-Type: text/plain; charset=utf-8");
            echo "Not Found";
            exit;
        }
    }
    // Seiten-Caches (WP-Optimize u. a.) sollen das Bild nicht als Seite ablegen
    if (!defined("DONOTCACHEPAGE")) {
        define("DONOTCACHEPAGE", true);
    }
    status_header(200);
    header("Content-Type: image/jpeg");
    header("Content-Length: " . (int) filesize($file));
    header("Cache-Control: public, max-age=31536000, immutable");
    header("Last-Modified: " . gmdate("D, d M Y H:i:s", (int) filemtime($file)) . " GMT");
    header("X-Content-Type-Options: nosniff");
    if (strtoupper((string) ($_SERVER["REQUEST_METHOD"] ?? "GET")) !== "HEAD") {
        readfile($file);
    }
    exit;
}

// Vor allem anderen der Anfrage: Der Pfad endet auf /djs-share/<Name> (auch hinter einer Sprache, /en/djs-share/...)
add_action("parse_request", static function (): void {
    $path = (string) wp_parse_url((string) wp_unslash($_SERVER["REQUEST_URI"] ?? ""), PHP_URL_PATH);
    $at   = strrpos($path, "/" . DJS_SHARE_IMAGE_DIR . "/");
    if ($at === false) {
        return;
    }
    $name = substr($path, $at + strlen(DJS_SHARE_IMAGE_DIR) + 2);
    if (preg_match(DJS_Share_Image::NAME_PATTERN, $name) && djs_share_image_enabled()) {
        djs_share_image_serve($name);
    }
}, 1);

/** Bilder einer Seite loeschen (Seite oder Begriff geloescht) */
function djs_share_image_forget(string $key): void {
    $dir = djs_share_image_dir();
    if ($dir !== "" && preg_match('/^[a-z0-9-]+$/', $key)) {
        foreach (glob("$dir/$key.*.jpg") ?: [] as $file) {
            wp_delete_file($file);
        }
    }
}
add_action("deleted_post", static fn($post_id) => djs_share_image_forget("post-" . (int) $post_id));
add_action("delete_term", static fn($term_id) => djs_share_image_forget("term-" . (int) $term_id));

/* -------------------------------------------------------------------------
 *  OG-Plugins
 * ---------------------------------------------------------------------- */

/**
 * Plugin "OG" (iworks): schwaches Bild ersetzen, grosse Karte fuer X, http zu https. Das Plugin
 * fasst sein Ergebnis je Beitrag in einem Transient zusammen - dieser Filter laeuft danach, bei
 * jedem Aufruf.
 */
add_filter("og_array", static function ($og) {
    if (!is_array($og) || !isset($og["og"]) || !is_array($og["og"])) {
        return $og;
    }
    if (DJS_Share_Image::weak($og["og"]["image"] ?? null, djs_share_image_site_icons())) {
        $title = is_singular() && is_string($og["og"]["title"] ?? null) ? $og["og"]["title"] : "";
        $card  = djs_share_image($title);
        if ($card) {
            $image = ["url" => $card["url"]];
            if (str_starts_with($card["url"], "https://")) {
                $image["secure_url"] = $card["url"];
            }
            $og["og"]["image"] = [$image + ["width" => $card["width"], "height" => $card["height"], "type" => $card["type"], "alt" => $card["alt"]]];
            $og["twitter"] = (is_array($og["twitter"] ?? null) ? $og["twitter"] : []);
            $og["twitter"]["card"]  = "summary_large_image";
            $og["twitter"]["image"] = ["image" => $card["url"], "alt" => $card["alt"]];
            if (isset($og["schema"]["image"])) {
                $og["schema"]["image"] = $card["url"];
            }
        }
    }
    return djs_share_image_og_https($og);
}, 20);

/**
 * Bildadressen im Ergebnis des Plugins "OG" auf https (DJS_SHARE_IMAGE_HTTPS_HOSTS)
 *
 * @param array<string, mixed> $og
 * @return array<string, mixed>
 */
function djs_share_image_og_https(array $og): array {
    $hosts = djs_share_image_https_hosts();
    $fix   = static fn($url) => is_string($url) ? DJS_Share_Image::https($url, $hosts) : $url;
    $image = $og["og"]["image"] ?? null;
    if (is_string($image)) {
        $og["og"]["image"] = $fix($image);
    } elseif (is_array($image)) {
        foreach ($image as $index => $entry) {
            if (is_array($entry)) {
                foreach (["url", "secure_url"] as $field) {
                    if (isset($entry[$field])) {
                        $og["og"]["image"][$index][$field] = $fix($entry[$field]);
                    }
                }
            } else {
                $og["og"]["image"][$index] = $fix($entry);
            }
        }
    }
    if (isset($og["twitter"]["image"]["image"])) {
        $og["twitter"]["image"]["image"] = $fix($og["twitter"]["image"]["image"]);
    }
    if (isset($og["schema"]["image"])) {
        $og["schema"]["image"] = $fix($og["schema"]["image"]);
    }
    return $og;
}

/** Jetpack (Open Graph und Twitter Cards), falls es die Tags ausgibt: wie oben */
add_filter("jetpack_open_graph_tags", static function ($tags) {
    if (!is_array($tags)) {
        return $tags;
    }
    $image = $tags["og:image"] ?? "";
    $first = is_array($image) ? (string) reset($image) : (string) $image;
    if (DJS_Share_Image::weak($first, djs_share_image_site_icons(), (int) ($tags["og:image:width"] ?? 0))) {
        $card = djs_share_image(is_singular() ? (string) ($tags["og:title"] ?? "") : "");
        if ($card) {
            unset($tags["og:image:secure_url"]);
            $tags["og:image"]        = $card["url"];
            $tags["og:image:width"]  = $card["width"];
            $tags["og:image:height"] = $card["height"];
            $tags["og:image:alt"]    = $card["alt"];
            $tags["twitter:image"]   = $card["url"];
            $tags["twitter:card"]    = "summary_large_image";
        }
    }
    $hosts = djs_share_image_https_hosts();
    foreach (["og:image", "og:image:secure_url", "twitter:image"] as $field) {
        if (isset($tags[$field])) {
            $tags[$field] = is_array($tags[$field])
                ? array_map(static fn($url) => is_string($url) ? DJS_Share_Image::https($url, $hosts) : $url, $tags[$field])
                : DJS_Share_Image::https((string) $tags[$field], $hosts);
        }
    }
    return $tags;
}, 20);
