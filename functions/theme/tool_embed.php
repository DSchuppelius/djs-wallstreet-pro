<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tool_embed.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tools einbetten: Jedes Tool laesst sich in eine andere Website einsetzen - als Rahmen (iframe), der
 * nur das Tool zeigt: Titel, Inhalt, Hinweis "ohne Gewaehr" und woher es kommt.
 *
 * Ablauf:
 *   - WordPress kennt fuer jeden Beitrag die Adresse <Permalink>/embed/ (oEmbed). Fuer Tools zeigt sie
 *     nicht die Karte von WordPress (Titel und Auszug), sondern das Tool selbst
 *     (template-parts/tool/embed.php): ohne Kopf, Menue, Seitenleiste, Einwilligung und Statistik,
 *     nur mit den Dateien von WordPress, des Themes und der Plugins, die Tools mitbringen.
 *   - Unter jedem Tool bietet "Einbetten" den Code dafuer an (template-parts/tool/embed-dialog.php,
 *     tools.js): den Rahmen mit waehlbarem Farbschema und ein kleines Skript, das ihn so hoch macht
 *     wie das Tool (assets/js/tool-embed.js meldet die Hoehe).
 *   - WordPress-Seiten, die nur die Adresse des Tools einfuegen (oEmbed), bekommen dieselbe
 *     Einbettung; die Hoehe meldet sie so, wie wp-embed.js von WordPress es erwartet.
 *
 * Ob ein Browser die Einbettung auf einer fremden Seite zeigt, entscheidet der Server mit den
 * Kopfzeilen X-Frame-Options und Content-Security-Policy (frame-ancestors) - das Fenster
 * "Einbetten" prueft sie und sagt dazu, wo es geht.
 *
 * Filter: djs_tool_embed_enabled (bool, je Tool), djs_tool_embed_asset_prefixes (Ordner, aus denen
 *         Dateien kommen duerfen), djs_tool_embed_dequeue (Handles, die nicht mitkommen).
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-tool-embed.php";

/**
 * Plugins, deren Dateien in die Einbettung duerfen: Sie bringen die Rechner, Tabellen und Diagramme
 * mit. Andere Plugins (Einwilligung, Statistik, Pop-ups, Cache) haben in einem Rahmen nichts zu tun.
 */
const DJS_TOOL_EMBED_PLUGINS = ["djs-wallstreet-pro-post-types", "djs-wallstreet-pro-angularjs"];

/**
 * Dateien aus diesen Ordnern, die trotzdem nicht mitkommen: das Skript des Themes (Kopf, Menue,
 * Einstellungen des Besuchers), Rellax, die Web-App (Service Worker gehoert nicht in fremde Seiten),
 * Antworten auf Kommentare und das Stylesheet fuer den Druck.
 */
const DJS_TOOL_EMBED_DEQUEUE = [
    "scripts" => ["djs-wallstreet-pro", "rellax", "djs-app", "comment-reply"],
    "styles"  => ["djs-wallstreet-pro-print"],
];

/**
 * Handles ohne eigene Datei, die nur Code von WordPress tragen (Stile der Bloecke aus theme.json und
 * der Block-Einstellungen). Andere ohne Datei kommen nur mit, wenn sie keinen Code tragen - sie
 * fassen dann nur Abhaengigkeiten zusammen (z. B. "jquery").
 */
const DJS_TOOL_EMBED_CORE_INLINE = ["global-styles", "core-block-supports", "core-block-supports-duotone", "wp-block-library-theme"];

/** Darf dieses Tool eingebettet werden? Nur veroeffentlichte Tools ohne Passwort. */
function djs_tool_embed_enabled($post = null): bool {
    if (!djs_tools_available()) {
        return false;
    }
    $post = get_post($post);
    if (!$post instanceof WP_Post || $post->post_type !== TOOL_POST_TYPE || $post->post_status !== "publish" || post_password_required($post)) {
        return false;
    }
    return (bool) apply_filters("djs_tool_embed_enabled", true, $post);
}

/** Ist die aufgerufene Seite die Einbettung eines Tools (<Permalink>/embed/)? */
function djs_is_tool_embed(): bool {
    return is_embed() && djs_is_tool_single() && djs_tool_embed_enabled(get_queried_object_id());
}

/** Farbschema der Einbettung: ?scheme=light|dark|auto, sonst das der Website */
function djs_tool_embed_scheme(): string {
    $value = isset($_GET["scheme"]) && is_string($_GET["scheme"]) ? sanitize_key(wp_unslash($_GET["scheme"])) : "";
    return DJS_Tool_Embed::scheme($value, djs_color_mode());
}

/** Adresse der Einbettung eines Tools; mit $scheme fuer ein bestimmtes Farbschema */
function djs_tool_embed_url($post = null, string $scheme = ""): string {
    $url = (string) get_post_embed_url($post);
    return $scheme === "" ? $url : DJS_Tool_Embed::url($url, $scheme);
}

/**
 * Ordner, aus denen die Einbettung Skripte und Stylesheets laedt: WordPress, das Theme (und ein
 * Child-Theme) und die Plugins aus DJS_TOOL_EMBED_PLUGINS.
 *
 * @return string[]
 */
function djs_tool_embed_asset_prefixes(): array {
    $prefixes = [includes_url(), trailingslashit(get_template_directory_uri()), trailingslashit(get_stylesheet_directory_uri())];
    foreach (DJS_TOOL_EMBED_PLUGINS as $plugin) {
        $prefixes[] = trailingslashit(plugins_url($plugin));
    }
    $prefixes = apply_filters("djs_tool_embed_asset_prefixes", $prefixes);
    return array_values(array_unique(array_filter(array_map("strval", is_array($prefixes) ? $prefixes : []))));
}

/**
 * Nur die Dateien aus den erlaubten Ordnern drucken (Filter print_scripts_array und
 * print_styles_array, gesetzt von djs_tool_embed_assets).
 *
 * @param string[] $handles
 * @return string[]
 */
function djs_tool_embed_filter_handles($handles, WP_Dependencies $deps): array {
    $prefixes = djs_tool_embed_asset_prefixes();
    $home     = home_url("/");
    $keep     = [];
    foreach ((array) $handles as $handle) {
        $item = $deps->registered[$handle] ?? null;
        if (!$item instanceof _WP_Dependency) {
            continue;
        }
        $src = is_string($item->src) ? $item->src : "";
        if ($src === "") {
            $code = !empty($item->extra["before"]) || !empty($item->extra["after"]) || !empty($item->extra["data"]);
            if (!$code || in_array($handle, DJS_TOOL_EMBED_CORE_INLINE, true)) {
                $keep[] = $handle;
            }
            continue;
        }
        if (DJS_Tool_Embed::allowed($src, $prefixes, $home)) {
            $keep[] = $handle;
        }
    }
    return $keep;
}

/**
 * Dateien der Einbettung anmelden: wie auf jeder Seite (wp_enqueue_scripts) - so kommt alles, was
 * ein Tool braucht, auf dem gewohnten Weg -, dann bleibt nur, was aus den erlaubten Ordnern stammt.
 * Aufgerufen von template-parts/tool/embed.php vor der ersten Ausgabe.
 */
function djs_tool_embed_assets(): void {
    add_filter("print_scripts_array", static fn($handles) => djs_tool_embed_filter_handles($handles, wp_scripts()), 100);
    add_filter("print_styles_array", static fn($handles) => djs_tool_embed_filter_handles($handles, wp_styles()), 100);

    /*
     * Farben, Schriftgroessen und Abstaende aus theme.json und dem Editor (etwa die Klasse
     * has-vivid-cyan-blue-color): Fuer Themes ohne Block-Vorlagen meldet WordPress sie seit 6.9 erst in
     * wp_footer an, und den gibt es hier nicht. Vor allem anderen, damit die Stile des Themes wie auf
     * der Seite danach kommen. Die eigene Anmeldung von WordPress entfaellt, sonst stuenden sie
     * doppelt da, wenn es die Stile der Bloecke nicht nach Bedarf laedt.
     */
    remove_action("wp_enqueue_scripts", "wp_enqueue_global_styles");
    wp_enqueue_global_styles();

    do_action("wp_enqueue_scripts");

    $dequeue = apply_filters("djs_tool_embed_dequeue", DJS_TOOL_EMBED_DEQUEUE);
    foreach ((array) ($dequeue["scripts"] ?? []) as $handle) {
        wp_dequeue_script((string) $handle);
    }
    foreach ((array) ($dequeue["styles"] ?? []) as $handle) {
        wp_dequeue_style((string) $handle);
    }
}

/* Tools zeigen unter /embed/ sich selbst statt der Karte von WordPress */
add_filter("embed_template", static function ($template) {
    if (!djs_is_tool_embed()) {
        return $template;
    }
    $own = locate_template("template-parts/tool/embed.php");
    return $own !== "" ? $own : $template;
});

/*
 * Klassen am <body> der Einbettung: kein Hintergrund aus dem Customizer - Bild und Schleier gehoeren
 * zur Seite, nicht in einen Rahmen auf einer fremden Seite.
 */
add_filter("body_class", static function ($classes) {
    if (!is_array($classes) || !djs_is_tool_embed()) {
        return $classes;
    }
    return array_values(array_diff($classes, ["custom-background", "fixed-background"]));
}, 20);

/*
 * oEmbed (WordPress-Seiten, die nur die Adresse eines Tools einfuegen): Der Rahmen beginnt nicht bei
 * WordPress' 16:9 der Breite, sondern bei DJS_Tool_Embed::HEIGHT - danach meldet die Einbettung ihre
 * Hoehe selbst. Der Code dazu entsteht mit der neuen Hoehe noch einmal.
 */
add_filter("oembed_response_data", static function ($data, $post, $width, $height) {
    if (!is_array($data) || !djs_tool_embed_enabled($post)) {
        return $data;
    }
    $data["height"] = DJS_Tool_Embed::height($data["height"] ?? $height);
    if (isset($data["html"])) {
        $html = get_post_embed_html((int) ($data["width"] ?? $width), $data["height"], $post);
        if (is_string($html) && $html !== "") {
            $data["html"] = $html;
        }
    }
    return $data;
}, 20, 4);

/**
 * Knopf "Einbetten" in der Abschlusszeile eines Tools (template-parts/tool/single.php). Das Fenster
 * dazu steht einmal am Ende der Seite (template-parts/tool/embed-dialog.php).
 */
function djs_tool_embed_button(string $class = "btn btn-primary btn-sm"): void {
    if (!djs_tool_embed_enabled()) {
        return;
    }
    static $dialog = false;
    if (!$dialog) {
        $dialog  = true;
        $tool_id = (int) get_the_ID();
        add_action("wp_footer", static function () use ($tool_id): void {
            get_template_part("template-parts/tool/embed-dialog", null, ["tool" => $tool_id]);
        }, 5);
    } ?>
    <button type="button" class="<?php echo esc_attr($class); ?> tool-embed-btn" data-tool-embed data-dialog-open="tool-embed-dialog" aria-haspopup="dialog">
        <span class="material-icons" aria-hidden="true">code</span><span><?php esc_html_e("Embed", "djs-wallstreet-pro"); ?></span>
    </button>
<?php }
