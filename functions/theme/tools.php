<?php
/*
 * Created on   : Sat Nov 28 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tools.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Toolbox / Databox: Helfer fuer den Inhaltstyp "Tool" des Post-Types-Plugins.
 * Die Daten (Katalog, auf Wunsch ueber alle Seiten des Netzwerks) liefert das Plugin;
 * ohne Plugin oder mit einer aelteren Plugin-Version bleibt hier alles still.
 */

function djs_tools_available(): bool {
    return defined('TOOL_POST_TYPE') && function_exists('djs_tools_catalog');
}

function djs_is_tool_single(): bool {
    return djs_tools_available() && is_singular(TOOL_POST_TYPE);
}

/** Uebersicht der Tools: Archiv des Inhaltstyps oder eines Bereichs. */
function djs_is_tool_overview(): bool {
    return djs_tools_available() && (is_post_type_archive(TOOL_POST_TYPE) || is_tax(TOOL_TAXONOMY));
}

/** Art, die die aktuelle Uebersicht zeigt (Rechner oder Tabellen). */
function djs_tool_view_kind(): string {
    return get_query_var(DJS_TOOL_KIND_VAR) === DJS_TOOL_KIND_DATA ? DJS_TOOL_KIND_DATA : DJS_TOOL_KIND_TOOL;
}

function djs_tool_overview_title(string $kind): string {
    $title = (string) djs_pt()?->get($kind === DJS_TOOL_KIND_DATA ? 'tool_data_title' : 'tool_archive_title');
    if ($title !== '') {
        return $title;
    }
    return $kind === DJS_TOOL_KIND_DATA ? __('Databox', 'djs-wallstreet-pro') : __('Toolbox', 'djs-wallstreet-pro');
}

/** Titel fuer das Seitenbanner der Uebersicht. */
function djs_tool_overview_heading(): string {
    return is_tax() ? (string) single_term_title('', false) : djs_tool_overview_title(djs_tool_view_kind());
}

/** Vorbelegter Reiter: ?tab=, sonst auf einer Bereichsseite deren oberster Bereich. */
function djs_tool_requested_tab(): string {
    $tab = sanitize_title(wp_unslash($_GET['tab'] ?? ''));
    if ($tab !== '' || !is_tax(TOOL_TAXONOMY)) {
        return $tab;
    }
    $term = get_queried_object();
    if (!$term instanceof WP_Term) {
        return '';
    }
    $ancestors = get_ancestors($term->term_id, TOOL_TAXONOMY, 'taxonomy');
    $top       = $ancestors ? get_term((int) end($ancestors), TOOL_TAXONOMY) : $term;
    return $top instanceof WP_Term ? rawurldecode($top->slug) : '';
}

/** Domain eines Links, wenn er auf eine andere Seite fuehrt (steht dann hinter dem Link). */
function djs_tool_link_host(string $url): string {
    static $own = null;
    $own ??= strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    $host  = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    return $host !== '' && $host !== $own ? (string) preg_replace('/^www\./', '', $host) : '';
}

/* Brotkruemel: Start > Toolbox > Bereich > Tool */
add_filter('djs_breadcrumb_trail', static function (array $trail): array {
    if (!djs_tools_available() || !$trail) {
        return $trail;
    }

    if (is_singular(TOOL_POST_TYPE)) {
        $post_id = get_queried_object_id();
        $kind    = djs_tool_kind($post_id);
        $out     = [$trail[0], ['label' => esc_html(djs_tool_overview_title($kind)), 'url' => djs_tool_archive_url($kind)]];
        $path    = djs_tools_area_path($post_id);
        if ($path) {
            $out[] = ['label' => esc_html($path[0]['name']), 'url' => djs_tool_archive_url($kind, $path[0]['slug'])];
        }
        $out[] = ['label' => esc_html(get_the_title($post_id))];
        return $out;
    }

    if (is_tax(TOOL_TAXONOMY)) {
        return [
            $trail[0],
            ['label' => esc_html(djs_tool_overview_title(DJS_TOOL_KIND_TOOL)), 'url' => djs_tool_archive_url()],
            ['label' => esc_html((string) single_term_title('', false))],
        ];
    }

    if (is_post_type_archive(TOOL_POST_TYPE)) {
        return [$trail[0], ['label' => esc_html(djs_tool_overview_title(djs_tool_view_kind()))]];
    }

    return $trail;
});

/* Seitentitel im Browser fuer die Databox (sonst stuende dort der Name des Inhaltstyps) */
add_filter('document_title_parts', static function (array $parts): array {
    if (djs_tools_available() && is_post_type_archive(TOOL_POST_TYPE)) {
        $parts['title'] = djs_tool_overview_title(djs_tool_view_kind());
    }
    return $parts;
});
