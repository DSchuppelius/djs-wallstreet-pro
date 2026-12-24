<?php
/*
 * Created on   : Thu Dec 24 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : widget-icons.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Symbole vor den Widget-Titeln der Seitenleiste (Stil-Einstellung "Symbole in der Seitenleiste",
 * style_options.php). Das Symbol passt zur Art des Widgets: welche Bloecke und klassischen Widgets
 * welches Symbol bekommen, steht in widget-icons.json; Widgets ohne bekannten Inhalt (nur Text, HTML)
 * bekommen das Rueckfall-Symbol. In den Einstellungen einer Widget-Gruppe (Block-Editor,
 * assets/js/widget-icons-editor.js) und eines klassischen Widgets laesst sich ein anderes oder keins
 * waehlen. Gesetzt wird es als <span class="material-icons widget-icon"> vorn in den Titel:
 *   - Widget-Gruppe: hinter before_title der Seitenleiste (so gibt WordPress den Titel der Gruppe aus)
 *   - Suchblock: in seine Beschriftung, Ueberschrift-Block am Anfang: in die Ueberschrift - dann passend
 *     zu den Bloecken danach; steht sie allein (im Block-Editor ist jedes Block-Widget ein Block), passend
 *     zum naechsten Widget der Seitenleiste, das sie betitelt
 *   - klassisches Widget: an before_title (dynamic_sidebar_params)
 * Aussehen: components.css (.widget-icon), das Inhaltsverzeichnis der Leseansicht hat sein Symbol immer.
 */
defined("ABSPATH") || exit;

/** Attribut der Widget-Gruppe (Block core/widget-group) und Feld des klassischen Widgets fuer die Wahl */
const DJS_WIDGET_ICON_ATTRIBUTE = "djsIcon";
const DJS_WIDGET_ICON_FIELD     = "djs_icon";
/** Gewaehlter Wert "kein Symbol"; leer heisst automatisch */
const DJS_WIDGET_ICON_NONE      = "none";

/** Inhalt von widget-icons.json: sidebars, fallback, blocks (Blockname => Symbol), widgets (id_base => Symbol) */
function djs_widget_icon_data(): array {
    static $data = null;
    if ($data === null) {
        $file = __DIR__ . "/widget-icons.json";
        $read = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        $read = is_array($read) ? $read : [];
        $data = [
            "sidebars" => array_values(array_filter((array) ($read["sidebars"] ?? []), "is_string")),
            "fallback" => is_string($read["fallback"] ?? null) ? $read["fallback"] : "",
            "blocks"   => array_filter((array) ($read["blocks"] ?? []), "is_string"),
            "widgets"  => array_filter((array) ($read["widgets"] ?? []), "is_string"),
        ];
    }
    return $data;
}

/**
 * Symbole zur Wahl (Material Icons) => Name, in der Reihenfolge der Auswahl. Jedes Symbol der Zuordnung
 * steht hier (tests/widget-icons.test.php).
 */
function djs_widget_icon_choices(): array {
    return [
        "search"             => _x("Search", "sidebar icon", "djs-wallstreet-pro"),
        "article"            => _x("Posts", "sidebar icon", "djs-wallstreet-pro"),
        "trending_up"        => _x("Popular", "sidebar icon", "djs-wallstreet-pro"),
        "schedule"           => _x("Recent", "sidebar icon", "djs-wallstreet-pro"),
        "forum"              => _x("Comments", "sidebar icon", "djs-wallstreet-pro"),
        "folder"             => _x("Categories", "sidebar icon", "djs-wallstreet-pro"),
        "sell"               => _x("Tags", "sidebar icon", "djs-wallstreet-pro"),
        "calendar_month"     => _x("Archive", "sidebar icon", "djs-wallstreet-pro"),
        "calendar_today"     => _x("Calendar", "sidebar icon", "djs-wallstreet-pro"),
        "event"              => _x("Events", "sidebar icon", "djs-wallstreet-pro"),
        "dashboard"          => _x("Post formats", "sidebar icon", "djs-wallstreet-pro"),
        "insights"           => _x("Statistics", "sidebar icon", "djs-wallstreet-pro"),
        "mail"               => _x("Subscribe", "sidebar icon", "djs-wallstreet-pro"),
        "rss_feed"           => _x("Feed", "sidebar icon", "djs-wallstreet-pro"),
        "volunteer_activism" => _x("Support", "sidebar icon", "djs-wallstreet-pro"),
        "favorite"           => _x("Favorites", "sidebar icon", "djs-wallstreet-pro"),
        "person"             => _x("About", "sidebar icon", "djs-wallstreet-pro"),
        "info"               => _x("Information", "sidebar icon", "djs-wallstreet-pro"),
        "campaign"           => _x("Announcement", "sidebar icon", "djs-wallstreet-pro"),
        "link"               => _x("Links", "sidebar icon", "djs-wallstreet-pro"),
        "share"              => _x("Social media", "sidebar icon", "djs-wallstreet-pro"),
        "menu"               => _x("Menu", "sidebar icon", "djs-wallstreet-pro"),
        "description"        => _x("Pages", "sidebar icon", "djs-wallstreet-pro"),
        "login"              => _x("Login", "sidebar icon", "djs-wallstreet-pro"),
        "image"              => _x("Image", "sidebar icon", "djs-wallstreet-pro"),
        "photo_library"      => _x("Gallery", "sidebar icon", "djs-wallstreet-pro"),
        "movie"              => _x("Video", "sidebar icon", "djs-wallstreet-pro"),
        "music_note"         => _x("Audio", "sidebar icon", "djs-wallstreet-pro"),
        "notes"              => _x("Text", "sidebar icon", "djs-wallstreet-pro"),
        "shopping_cart"      => _x("Shop", "sidebar icon", "djs-wallstreet-pro"),
        "handyman"           => _x("Tools", "sidebar icon", "djs-wallstreet-pro"),
        "lightbulb"          => _x("Tips", "sidebar icon", "djs-wallstreet-pro"),
        "help"               => _x("Help", "sidebar icon", "djs-wallstreet-pro"),
        "toc"                => _x("Contents", "sidebar icon", "djs-wallstreet-pro"),
    ];
}

/** Ist die Stil-Einstellung an? */
function djs_widget_icons_enabled(): bool {
    return djs_style_option("sidebar_icons") === "icons";
}

/** Gespeicherte Wahl: "" (automatisch), DJS_WIDGET_ICON_NONE oder ein Symbol der Auswahl; alles andere gilt als automatisch. */
function djs_widget_icon_sanitize($value): string {
    $value = is_string($value) ? trim($value) : "";
    return $value === DJS_WIDGET_ICON_NONE || isset(djs_widget_icon_choices()[$value]) ? $value : "";
}

/** Symbol aus Wahl und Erkennung: keins, das gewaehlte, das erkannte oder das Rueckfall-Symbol. */
function djs_widget_icon_resolve(string $chosen, string $detected): string {
    if ($chosen === DJS_WIDGET_ICON_NONE) {
        return "";
    }
    if ($chosen !== "") {
        return $chosen;
    }
    return $detected !== "" ? $detected : djs_widget_icon_data()["fallback"];
}

/**
 * Erkanntes Symbol einer Folge von Bloecken (parse_blocks): der erste Block mit bekanntem Symbol, der Reihe
 * nach und in die Tiefe - ein klassisches Widget in einer Gruppe (core/legacy-widget) nach seiner id_base.
 * Text, HTML und Ueberschriften haben keins, sie stehen in jedem Widget. "" wenn nichts passt.
 */
function djs_widget_icon_from_blocks(array $blocks): string {
    $data = djs_widget_icon_data();
    foreach ($blocks as $block) {
        if (!is_array($block)) {
            continue;
        }
        $name = (string) ($block["blockName"] ?? "");
        $icon = $name === "core/legacy-widget"
            ? ($data["widgets"][(string) ($block["attrs"]["idBase"] ?? "")] ?? "")
            : ($data["blocks"][$name] ?? "");
        if ($icon === "") {
            $icon = djs_widget_icon_from_blocks((array) ($block["innerBlocks"] ?? []));
        }
        if ($icon !== "") {
            return $icon;
        }
    }
    return "";
}

/** Markup des Symbols (fuer Vorleser verborgen: der Titel sagt alles) */
function djs_widget_icon_html(string $icon): string {
    return '<span class="material-icons widget-icon" aria-hidden="true">' . esc_html($icon) . "</span>";
}

/**
 * Symbol in die Ausgabe eines Block-Widgets setzen. $html: die fertige Ausgabe, $blocks: sein Inhalt
 * (parse_blocks), $before_title: before_title der Seitenleiste, $following: erkanntes Symbol des naechsten
 * Widgets (nur gefragt, wenn eine Ueberschrift allein steht). Ohne Titel bleibt die Ausgabe, wie sie ist.
 */
function djs_widget_icon_block_widget(string $html, array $blocks, string $before_title, ?callable $following = null): string {
    $blocks = array_values(array_filter($blocks, static fn($block): bool => is_array($block) && !empty($block["blockName"])));
    $first  = $blocks[0] ?? null;
    if ($first === null) {
        return $html;
    }

    switch ($first["blockName"]) {
        case "core/widget-group":
            // Titel der Gruppe: before_title steht am Anfang der Ausgabe
            if (trim((string) ($first["attrs"]["title"] ?? "")) === "" || $before_title === "") {
                return $html;
            }
            $at = strpos($html, $before_title);
            if ($at === false || trim(substr($html, 0, $at)) !== "") {
                return $html;
            }
            $icon = djs_widget_icon_resolve(djs_widget_icon_sanitize($first["attrs"][DJS_WIDGET_ICON_ATTRIBUTE] ?? ""), djs_widget_icon_from_blocks((array) ($first["innerBlocks"] ?? [])));
            return $icon === "" ? $html : substr_replace($html, djs_widget_icon_html($icon), $at + strlen($before_title), 0);

        case "core/search":
            // Die Beschriftung ist der Titel - ausgeblendet (nur fuer Vorleser) bekommt sie keins
            if (($first["attrs"]["showLabel"] ?? true) === false) {
                return $html;
            }
            $pattern = '~<label\b[^>]*\bclass="(?![^"]*\bscreen-reader-text\b)[^"]*\bwp-block-search__label\b[^"]*"[^>]*>~';
            $icon    = djs_widget_icon_resolve("", djs_widget_icon_from_blocks([$first]));
            break;

        case "core/heading":
            $pattern  = '~<h[1-6]\b[^>]*>~';
            $detected = djs_widget_icon_from_blocks(array_slice($blocks, 1));
            if ($detected === "" && count($blocks) === 1 && $following !== null) {
                $detected = (string) $following();
            }
            $icon = djs_widget_icon_resolve("", $detected);
            break;

        default:
            return $html;
    }

    if ($icon === "") {
        return $html;
    }
    return (string) preg_replace_callback($pattern, static fn(array $tag): string => $tag[0] . djs_widget_icon_html($icon), $html, 1);
}

/**
 * Erkanntes Symbol des Widgets, das in der Seitenleiste auf $widget folgt: ein Block-Widget nach seinen Bloecken,
 * ein klassisches nach seiner id_base. "" wenn keins folgt oder nichts passt.
 */
function djs_widget_icon_following(string $sidebar, $widget): string {
    global $wp_registered_widgets;
    if (!$widget instanceof WP_Widget || !function_exists("wp_get_sidebars_widgets")) {
        return "";
    }
    $ids  = array_values((array) (wp_get_sidebars_widgets()[$sidebar] ?? []));
    $at   = array_search($widget->id, $ids, true);
    $next = $at === false ? null : ($ids[$at + 1] ?? null);
    $obj  = is_string($next) ? ($wp_registered_widgets[$next]["callback"][0] ?? null) : null;
    if (!$obj instanceof WP_Widget) {
        return "";
    }
    if ($obj->id_base !== "block") {
        return djs_widget_icon_data()["widgets"][$obj->id_base] ?? "";
    }
    $number   = $wp_registered_widgets[$next]["params"][0]["number"] ?? null;
    $settings = $obj->get_settings();
    $instance = is_scalar($number) && is_array($settings[$number] ?? null) ? $settings[$number] : [];
    return function_exists("parse_blocks") ? djs_widget_icon_from_blocks(parse_blocks((string) ($instance["content"] ?? ""))) : "";
}

/** Seitenleiste, die gerade ausgegeben wird und Symbole bekommt (sonst null) - fuer die Block-Widgets */
function djs_widget_icon_sidebar(?string $set = null, bool $clear = false): ?string {
    static $current = null;
    if ($clear) {
        $current = null;
    } elseif ($set !== null) {
        $current = $set;
    }
    return $current;
}

function djs_widget_icons_sidebar_before($index): void {
    $index = is_string($index) ? $index : "";
    $use   = $index !== "" && in_array($index, djs_widget_icon_data()["sidebars"], true) && djs_widget_icons_enabled();
    djs_widget_icon_sidebar($use ? $index : null, !$use);
}
add_action("dynamic_sidebar_before", "djs_widget_icons_sidebar_before");

function djs_widget_icons_sidebar_after(): void {
    djs_widget_icon_sidebar(null, true);
}
add_action("dynamic_sidebar_after", "djs_widget_icons_sidebar_after");

/** Block-Widgets: nach do_blocks (9), do_shortcode (11) und wp_filter_content_tags (12) */
function djs_widget_icons_block_content($content, $instance = [], $widget = null) {
    global $wp_registered_sidebars;
    $sidebar = djs_widget_icon_sidebar();
    if ($sidebar === null || !is_string($content) || !function_exists("parse_blocks")) {
        return $content;
    }
    $before = (string) ($wp_registered_sidebars[$sidebar]["before_title"] ?? "");
    return djs_widget_icon_block_widget($content, parse_blocks((string) ($instance["content"] ?? "")), $before, static fn(): string => djs_widget_icon_following($sidebar, $widget));
}
add_filter("widget_block_content", "djs_widget_icons_block_content", 20, 3);

/**
 * Klassische Widgets: Symbol an before_title. $params[0] sind die Angaben der Seitenleiste (mit "id" und
 * "widget_id"), $params[1] die Nummer der Instanz.
 */
function djs_widget_icon_classic_params(array $params, $widget, array $instance): array {
    if (!$widget instanceof WP_Widget || $widget->id_base === "block" || !isset($params[0]["before_title"])) {
        return $params;
    }
    $icon = djs_widget_icon_resolve(djs_widget_icon_sanitize($instance[DJS_WIDGET_ICON_FIELD] ?? ""), djs_widget_icon_data()["widgets"][$widget->id_base] ?? "");
    if ($icon !== "") {
        $params[0]["before_title"] .= djs_widget_icon_html($icon);
    }
    return $params;
}

function djs_widget_icons_sidebar_params($params) {
    global $wp_registered_widgets;
    if (!is_array($params) || !isset($params[0]) || !is_array($params[0]) || !djs_widget_icons_enabled()
        || !in_array((string) ($params[0]["id"] ?? ""), djs_widget_icon_data()["sidebars"], true)) {
        return $params;
    }
    $widget = $wp_registered_widgets[(string) ($params[0]["widget_id"] ?? "")]["callback"][0] ?? null;
    if (!$widget instanceof WP_Widget) {
        return $params;
    }
    $number   = $params[1]["number"] ?? null;
    $settings = $widget->get_settings();
    $instance = is_scalar($number) && is_array($settings[$number] ?? null) ? $settings[$number] : [];
    return djs_widget_icon_classic_params($params, $widget, $instance);
}
add_filter("dynamic_sidebar_params", "djs_widget_icons_sidebar_params");

/** Auswahlliste fuer Formular und Editor: automatisch, keins, dann die Symbole */
function djs_widget_icon_options(): array {
    return ["" => __("Automatic (matching the widget)", "djs-wallstreet-pro"), DJS_WIDGET_ICON_NONE => __("No icon", "djs-wallstreet-pro")] + djs_widget_icon_choices();
}

/** Klassische Widgets: Feld "Symbol" unter ihrem Formular (auch im Block-Editor der Widgets) */
function djs_widget_icon_form($widget, $return = null, $instance = []): void {
    if (!$widget instanceof WP_Widget || $widget->id_base === "block" || !djs_widget_icons_enabled()) {
        return;
    }
    $value = djs_widget_icon_sanitize(is_array($instance) ? ($instance[DJS_WIDGET_ICON_FIELD] ?? "") : "");
    $id    = $widget->get_field_id(DJS_WIDGET_ICON_FIELD);
    echo '<p><label for="' . esc_attr($id) . '">' . esc_html__("Icon", "djs-wallstreet-pro") . '</label>';
    echo '<select class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr($widget->get_field_name(DJS_WIDGET_ICON_FIELD)) . '">';
    foreach (djs_widget_icon_options() as $key => $label) {
        echo '<option value="' . esc_attr((string) $key) . '"' . selected($value, (string) $key, false) . ">" . esc_html($label) . "</option>";
    }
    echo "</select>";
    echo '<small class="description">' . esc_html__("Shown in front of the title in the sidebar.", "djs-wallstreet-pro") . "</small></p>";
}
add_action("in_widget_form", "djs_widget_icon_form", 10, 3);

/** Wahl speichern - nur wenn das Feld im Formular stand (Einstellung aus: gespeicherte Wahl bleibt) */
function djs_widget_icon_update($instance, $new_instance = [], $old_instance = [], $widget = null) {
    if (!is_array($instance) || !is_array($new_instance) || !array_key_exists(DJS_WIDGET_ICON_FIELD, $new_instance)) {
        return $instance;
    }
    $value = djs_widget_icon_sanitize($new_instance[DJS_WIDGET_ICON_FIELD]);
    if ($value === "") {
        unset($instance[DJS_WIDGET_ICON_FIELD]);
    } else {
        $instance[DJS_WIDGET_ICON_FIELD] = $value;
    }
    return $instance;
}
add_filter("widget_update_callback", "djs_widget_icon_update", 10, 4);

/** Attribut der Widget-Gruppe auch auf dem Server: der Editor bekommt es mit der Blockbeschreibung */
function djs_widget_icon_block_args($args, $name = "") {
    if ($name === "core/widget-group" && is_array($args)) {
        $args["attributes"]                             = (array) ($args["attributes"] ?? []);
        $args["attributes"][DJS_WIDGET_ICON_ATTRIBUTE] = ["type" => "string", "default" => ""];
    }
    return $args;
}
add_filter("register_block_type_args", "djs_widget_icon_block_args", 10, 2);

/** Auswahl in den Einstellungen der Widget-Gruppe: Block-Editor der Widgets und im Customizer */
function djs_widget_icon_editor_assets(): void {
    $screen = function_exists("get_current_screen") ? get_current_screen() : null;
    if (!$screen || !in_array($screen->id, ["widgets", "customize"], true) || !djs_widget_icons_enabled()) {
        return;
    }
    $path = djs_script_file("widget-icons-editor");
    wp_enqueue_script("djs-widget-icons-editor", djs_asset_uri($path), ["wp-hooks", "wp-compose", "wp-element", "wp-block-editor", "wp-components"], djs_asset_version($path), true);
    wp_add_inline_script("djs-widget-icons-editor", "window.djsWidgetIcons=" . wp_json_encode([
        "attribute" => DJS_WIDGET_ICON_ATTRIBUTE,
        "options"   => array_map(static fn($value, string $label): array => ["value" => (string) $value, "label" => $label], array_keys(djs_widget_icon_options()), djs_widget_icon_options()),
        "none"      => DJS_WIDGET_ICON_NONE,
        "panel"     => __("Icon", "djs-wallstreet-pro"),
        "help"      => __("Shown in front of the title in the sidebar.", "djs-wallstreet-pro"),
    ]) . ";", "before");
}
add_action("enqueue_block_editor_assets", "djs_widget_icon_editor_assets");
