<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : solutions.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Fehler und Loesungen: Helfer fuer den Inhaltstyp "Fehler und Loesung" des Post-Types-Plugins (ab
 * 1.28.0). Die Daten (Katalog, auf Wunsch ueber alle Seiten des Netzwerks) liefert das Plugin, das
 * Theme gestaltet Uebersicht (template-parts/solution/archive.php) und Eintrag (.../single.php).
 * Ohne Plugin oder mit einer aelteren Version bleibt hier alles still.
 */
defined("ABSPATH") || exit;

// Das Plugin ueberlaesst damit Uebersicht und Systeme dem Theme (und warnt sonst in seinen Einstellungen)
add_action('after_setup_theme', static function (): void {
    add_theme_support('djs-solutions');
});

/** Ansichten der Uebersicht; die erste gilt, wenn die Einstellung fehlt. */
const DJS_SOLUTION_VIEWS = ['search', 'log'];
/** Parameter fuer Ansicht und System in der Adresse der Uebersicht. */
const DJS_SOLUTION_VIEW_VAR = 'view';
const DJS_SOLUTION_SYSTEM_VAR = 'system';

function djs_solutions_available(): bool {
    return defined('SOLUTION_POST_TYPE') && function_exists('djs_solutions_catalog');
}

function djs_is_solution_single(): bool {
    return djs_solutions_available() && is_singular(SOLUTION_POST_TYPE);
}

/** Uebersicht: Archiv des Inhaltstyps oder Seite eines Systems. */
function djs_is_solution_overview(): bool {
    return djs_solutions_available() && (is_post_type_archive(SOLUTION_POST_TYPE) || is_tax(SOLUTION_TAXONOMY));
}

/* -------------------------------------------------------------------------
 *  Was die Uebersicht zeigt
 * ---------------------------------------------------------------------- */

/** Die Ansicht der Uebersicht: ?view= des Besuchers, sonst die Vorgabe aus den Einstellungen. */
function djs_solution_view(): string {
    $view = sanitize_key(djs_request_text(DJS_SOLUTION_VIEW_VAR));
    return in_array($view, DJS_SOLUTION_VIEWS, true) ? $view : djs_solution_default_view();
}

function djs_solution_default_view(): string {
    $view = (string) apply_filters('djs_solution_default_view', (string) djs_pt()?->get('solution_overview_style'));
    return in_array($view, DJS_SOLUTION_VIEWS, true) ? $view : DJS_SOLUTION_VIEWS[0];
}

/**
 * Eintraege eines Systems (Kurzname), auch eines Unterbegriffs ("outlook" unter "office"); ohne
 * Angabe alle.
 *
 * @return array<int, array<string, mixed>>
 */
function djs_solution_entries(string $system = ''): array {
    $entries = djs_solutions_catalog();
    if ($system === '') {
        return $entries;
    }
    return array_values(array_filter($entries, static fn(array $entry): bool => in_array($system, djs_solution_system_slugs($entry), true)));
}

/** Kurznamen der Systeme eines Eintrags: oberste Ebene, dann der Unterbegriff. Ohne System "sonstige". */
function djs_solution_system_slugs(array $entry): array {
    $top = (string) ($entry['area']['slug'] ?? DJS_SOLUTIONS_NO_SYSTEM);
    $sub = (string) ($entry['sub']['slug'] ?? '');
    return $sub !== '' ? [$top, $sub] : [$top];
}

/**
 * Das System, auf das die Uebersicht gerade eingeschraenkt ist (?system=<Kurzname> oder die Seite des
 * Systems) - sonst null. Ein unbekanntes System in der Adresse zaehlt nicht.
 *
 * @return array{slug: string, name: string, icon: string}|null
 */
function djs_solution_system(): ?array {
    static $system = false;
    if ($system !== false) {
        return $system;
    }
    if (!did_action('wp')) {
        return null;
    }
    $system = null;
    if (!djs_is_solution_overview()) {
        return null;
    }
    $term = is_tax(SOLUTION_TAXONOMY) ? get_queried_object() : null;
    $slug = sanitize_title(djs_request_text(DJS_SOLUTION_SYSTEM_VAR));
    $slug = $slug !== '' ? $slug : ($term instanceof WP_Term ? rawurldecode($term->slug) : '');
    if ($slug === '') {
        return null;
    }
    foreach (djs_solutions_by_system(djs_solutions_catalog()) as $top) {
        if ($top['slug'] === $slug) {
            return $system = ['slug' => $slug, 'name' => $top['name'], 'icon' => $top['icon']];
        }
        foreach ($top['entries'] as $entry) {
            if (($entry['sub']['slug'] ?? '') === $slug) {
                $icon = (string) ($entry['sub']['icon'] ?? '');
                return $system = ['slug' => $slug, 'name' => (string) $entry['sub']['name'], 'icon' => $icon !== '' ? $icon : $top['icon']];
            }
        }
    }
    // Seite eines Systems, das noch keinen Eintrag hat
    if ($term instanceof WP_Term) {
        $system = ['slug' => $slug, 'name' => $term->name, 'icon' => djs_solution_default_icon()];
    }
    return $system;
}

function djs_solution_overview_title(): string {
    $title = trim((string) djs_pt()?->get('solution_archive_title'));
    return $title !== '' ? $title : __('Errors & Solutions', 'djs-wallstreet-pro');
}

/** Titel fuer Banner und Browser: der Name der Uebersicht, in der Ansicht eines Systems mit diesem. */
function djs_solution_overview_heading(): string {
    $system = djs_solution_system();
    return djs_solution_overview_title() . ($system ? ' – ' . $system['name'] : '');
}

/**
 * Station der Uebersicht fuer Brotkruemel und Verweise eines Eintrags: die gemeinsame der Hauptseite,
 * sobald sie die Eintraege aller Seiten zeigt (djs_solutions_hub), sonst die eigene.
 *
 * @return array{label: string, url: string}
 */
function djs_solution_box(string $system = ''): array {
    $hub = djs_solutions_hub();
    if ($hub) {
        return ['label' => $hub['title'], 'url' => $system !== '' ? add_query_arg(DJS_SOLUTION_SYSTEM_VAR, rawurlencode($system), $hub['url']) : $hub['url']];
    }
    return ['label' => djs_solution_overview_title(), 'url' => djs_solution_archive_url(rawurlencode($system))];
}

/** Adresse der eigenen Uebersicht mit System und Ansicht; die Vorgabe steht nicht in der Adresse. */
function djs_solution_view_url(string $view, string $system = ''): string {
    $url = djs_solution_archive_url(rawurlencode($system));
    return $view === djs_solution_default_view() ? $url : add_query_arg(DJS_SOLUTION_VIEW_VAR, $view, $url);
}

/* -------------------------------------------------------------------------
 *  Angaben eines Eintrags fuer die Ausgabe
 * ---------------------------------------------------------------------- */

/** Text eines Felds als HTML: maskiert, `Befehle` als <code>, Zeilenumbrueche erhalten. */
function djs_solution_html(string $text): string {
    return DJS_Solution_Text::format($text);
}

/** Ein Fehlercode als HTML. Lange Namen (SEC_ERROR_UNKNOWN_ISSUER) duerfen hinter einem Unterstrich umbrechen. */
function djs_solution_code_html(string $code): string {
    return str_replace('_', '_<wbr>', esc_html($code));
}

/** "Stand Mai 2024" - in Listen genuegt der Monat; mit $full der ganze Tag ohne das Wort. */
function djs_solution_date(string $checked, bool $full = false): string {
    if ($checked === '') {
        return '';
    }
    if ($full) {
        return (string) mysql2date((string) get_option('date_format'), $checked . ' 00:00:00');
    }
    /* translators: %s: month and year, e.g. "May 2024" - when the solution was last checked */
    return sprintf(__('As of %s', 'djs-wallstreet-pro'), mysql2date('F Y', $checked . ' 00:00:00'));
}

/** Zeile unter einem Treffer: System, Stand und - auf einer anderen Seite des Netzwerks - deren Adresse. */
function djs_solution_meta_line(array $entry): string {
    return implode(' · ', array_filter([
        djs_solutions_system_name($entry),
        djs_solution_date((string) $entry['checked']),
        djs_tool_link_host((string) $entry['url']),
    ]));
}

/** Der Katalog-Eintrag zu einem Beitrag dieser Seite (Suche, Vorschaubild); null, wenn er fehlt. */
function djs_solution_entry(int $post_id): ?array {
    if (!djs_solutions_available()) {
        return null;
    }
    foreach (djs_solutions_catalog() as $entry) {
        if ((int) $entry['id'] === $post_id && (int) $entry['blog_id'] === get_current_blog_id()) {
            return $entry;
        }
    }
    return null;
}

/**
 * Das Symbol des Systems eines Eintrags (Systeme > Symbol), sonst das des Inhaltstyps.
 */
function djs_solution_icon(array $entry): string {
    $icon = (string) ($entry['sub']['icon'] ?? '') ?: (string) ($entry['area']['icon'] ?? '');
    return $icon !== '' ? $icon : djs_solution_default_icon();
}

/**
 * Der Katalog fuer das Suchfeld (assets/js/solutions.js). Er steht in der Seite: Was jemand einfuegt -
 * oft eine Meldung mit Rechner- oder Benutzernamen -, verlaesst den Browser so nie. Kurze Schluessel
 * halten ihn klein: t Titel, u Adresse, c Fehlercodes, m Meldung, w weitere Suchwoerter, f kurze
 * Loesung (`Befehle` in Backticks), d Kurztext ohne Loesung, i Symbol, e Zeile darunter.
 *
 * @param array<int, array<string, mixed>> $entries
 * @return array<int, array<string, mixed>>
 */
function djs_solution_search_items(array $entries): array {
    $items = [];
    foreach ($entries as $entry) {
        $items[] = array_filter([
            't' => djs_tool_plain((string) $entry['title']),
            'u' => (string) $entry['url'],
            'c' => djs_solution_codes((string) $entry['code']),
            'm' => DJS_Solution_Text::unmark((string) $entry['message']),
            'w' => trim(implode(' ', array_filter([$entry['keywords'], $entry['service'], djs_solutions_system_name($entry)]))),
            'f' => (string) $entry['fix'],
            'd' => $entry['fix'] === '' ? (string) $entry['text'] : '',
            'i' => djs_solution_icon($entry),
            'e' => djs_solution_meta_line($entry),
        ]);
    }
    return $items;
}

/** Daten fuer solutions.js als <script type="application/json"> - kein ausfuehrbares Skript. */
function djs_solution_json(array $data, string $attribute): string {
    return '<script type="application/json" ' . esc_attr($attribute) . '>'
        . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}

/** Nachschlage-Tools fuer Codes ohne Eintrag: p Muster, t Name, u Adresse, d Kurztext, i Symbol. */
function djs_solution_lookup_items(): array {
    return array_map(static fn(array $lookup): array => [
        'p' => $lookup['pattern'],
        't' => djs_tool_plain((string) $lookup['tool']['title']),
        'u' => (string) $lookup['tool']['url'],
        'd' => djs_tool_plain((string) $lookup['tool']['text']),
        'i' => (string) $lookup['tool']['icon'] !== '' ? (string) $lookup['tool']['icon'] : djs_tool_default_icon((string) $lookup['tool']['kind']),
    ], djs_solution_lookup_tools());
}

/**
 * Setzt um jeden Befehlsblock (<pre>) einen Rahmen mit Knopf "Kopieren" (solutions.js). Der Knopf
 * steht schon im HTML, damit nichts nachrueckt; ohne Skript ist er weg (data-script-only). Ein <pre>
 * mit eigenem Knopf oder Link bleibt, wie es ist.
 */
function djs_solution_code_blocks(string $html): string {
    if (stripos($html, '<pre') === false) {
        return $html;
    }
    $button = '<button type="button" class="btn btn-primary btn-sm solution-code__copy" data-action="copy" data-solution-copy data-script-only'
        . ' data-done="' . esc_attr__('Copied', 'djs-wallstreet-pro') . '"><span data-label>' . esc_html__('Copy', 'djs-wallstreet-pro') . '</span></button>';
    return (string) preg_replace_callback('~<pre\b[^>]*>(?:(?!</pre>).)*</pre>~is', static fn(array $m): string =>
        preg_match('~<(?:button|a)\b~i', $m[0]) ? $m[0] : '<div class="solution-code">' . $button . $m[0] . '</div>', $html) ?: $html;
}

/**
 * Setzt die Felder eines Eintrags um seinen Inhalt: davor Meldung, kurze Loesung und Ursache, dahinter
 * "Worauf achten?". Der Inhalt selbst sind die Schritte; die Ueberschrift "Loesung" steht nur davor,
 * wenn es Felder gibt (sonst ist er ein freier Text) und er nicht selbst mit einer Ueberschrift beginnt.
 * Mit Passwort bleibt alles weg, bis es eingegeben ist.
 */
function djs_solution_compose(int $post_id, string $content): string {
    if (post_password_required($post_id)) {
        return $content;
    }
    $values = array_intersect_key(djs_solution_values($post_id), array_flip(['message', 'fix', 'cause', 'note']));
    $html   = '';
    if ($values['message'] !== '') {
        $html .= '<p class="solution-message"><span class="screen-reader-text">' . esc_html__('Message:', 'djs-wallstreet-pro') . ' </span>' . djs_solution_html($values['message']) . '</p>';
    }
    if ($values['fix'] !== '') {
        $html .= '<div class="solution-fix"><span class="material-icons" aria-hidden="true">bolt</span><p><span class="screen-reader-text">'
            . esc_html__('Solution in brief:', 'djs-wallstreet-pro') . ' </span>' . djs_solution_html($values['fix']) . '</p></div>';
    }
    if ($values['cause'] !== '') {
        $html .= '<h2>' . esc_html__('Cause', 'djs-wallstreet-pro') . '</h2><p>' . djs_solution_html($values['cause']) . '</p>';
    }
    if (trim($content) !== '') {
        $own = (bool) preg_match('~^\s*(?:<!--.*?-->\s*)*(?:<div\b[^>]*>\s*)*<h[1-6]\b~is', $content);
        if ($html !== '' && !$own) {
            $html .= '<h2>' . esc_html__('Solution', 'djs-wallstreet-pro') . '</h2>';
        }
        $html .= djs_solution_code_blocks($content);
    }
    if ($values['note'] !== '') {
        $html .= '<h2>' . esc_html__('What to watch out for', 'djs-wallstreet-pro') . '</h2><p>' . djs_solution_html($values['note']) . '</p>';
    }
    return $html;
}

/**
 * Gibt den Inhalt eines Eintrags samt Feldern aus. Die Felder kommen ueber the_content hinein, nach
 * den Filtern fuer Absaetze und Bloecke (9 bis 12) und vor denen, die am Ende etwas anhaengen (Teilen,
 * aehnliche Beitraege): So steht "Worauf achten?" noch davor.
 */
function djs_solution_content(int $post_id): void {
    $compose = static fn($content): string => get_the_ID() === $post_id ? djs_solution_compose($post_id, (string) $content) : (string) $content;
    add_filter('the_content', $compose, 14);
    the_content();
    remove_filter('the_content', $compose, 14);
}

/* -------------------------------------------------------------------------
 *  Stylesheet und Skript
 * ---------------------------------------------------------------------- */

/**
 * Eigenes Stylesheet (assets/dist/solutions.css, npm run build:solutions): Uebersicht und Eintrag laden
 * es im <head>. In der Suche weiss erst die Liste, ob ein Eintrag darunter ist - dort steht der <link>
 * vor der ersten Karte (wie djs_tile_stylesheet).
 */
function djs_solution_stylesheet(): void {
    $file = 'dist/solutions.css';
    wp_register_style('djs-wallstreet-pro-solutions', djs_asset_uri($file), ['djs-wallstreet-pro'], djs_asset_version($file));
    if (did_action('wp_head')) {
        wp_print_styles('djs-wallstreet-pro-solutions');
    } else {
        wp_enqueue_style('djs-wallstreet-pro-solutions');
    }
}

add_action('wp_enqueue_scripts', static function (): void {
    if (djs_is_solution_single() || djs_is_solution_overview()) {
        djs_solution_stylesheet();
        djs_use_script('solutions');
    }
}, 20);

/* -------------------------------------------------------------------------
 *  Titel, Brotkruemel, Suchmaschinen
 * ---------------------------------------------------------------------- */

/* Start > Fehler & Loesungen > System > Eintrag */
add_filter('djs_breadcrumb_trail', static function (array $trail): array {
    if (!$trail || !djs_solutions_available()) {
        return $trail;
    }
    if (is_singular(SOLUTION_POST_TYPE)) {
        $post_id = get_queried_object_id();
        $box     = djs_solution_box();
        $out     = [$trail[0], ['label' => esc_html($box['label']), 'url' => $box['url']]];
        $path    = djs_tools_area_path($post_id, SOLUTION_TAXONOMY);
        if ($path) {
            $out[] = ['label' => esc_html((string) $path[0]['name']), 'url' => djs_solution_box((string) $path[0]['slug'])['url']];
        }
        $out[] = ['label' => esc_html(get_the_title($post_id))];
        return $out;
    }
    if (djs_is_solution_overview()) {
        $system = djs_solution_system();
        $title  = esc_html(djs_solution_overview_title());
        return $system
            ? [$trail[0], ['label' => $title, 'url' => djs_solution_archive_url()], ['label' => esc_html($system['name'])]]
            : [$trail[0], ['label' => $title]];
    }
    return $trail;
});

add_filter('document_title_parts', static function (array $parts): array {
    if (djs_is_solution_overview()) {
        $parts['title'] = djs_solution_overview_heading();
    }
    return $parts;
});

/**
 * Meta-Beschreibung der Uebersicht: die Beschreibung des Systems bzw. die Einleitung aus den
 * Einstellungen. Hat ein System keine, nennt sie seine neuesten Eintraege. Leer ausserhalb.
 */
function djs_solution_overview_description(): string {
    if (!djs_is_solution_overview()) {
        return '';
    }
    $system = djs_solution_system();
    $text   = '';
    if ($system) {
        $text = is_tax(SOLUTION_TAXONOMY) ? trim(wp_strip_all_tags((string) term_description(), true)) : '';
        if ($text === '') {
            $titles = array_map(static fn(array $entry): string => (string) $entry['title'], array_slice(djs_solution_entries($system['slug']), 0, 5));
            $text   = djs_solution_overview_heading() . ($titles ? ': ' . implode(', ', $titles) : '');
        }
    } else {
        $text = wp_strip_all_tags((string) djs_pt()?->get('solution_archive_intro'), true);
    }
    return djs_trim_description(djs_tool_plain($text));
}

/**
 * Adresse der Uebersicht ohne ?view=: Beide Ansichten zeigen dieselben Eintraege. Ein System ist eine
 * eigene Seite - unter ?system=, denn nur so gibt es auch die Systeme der anderen Seiten im Netzwerk;
 * die Seite des Begriffs (/loesungen-system/...) zeigt dasselbe und verweist dorthin.
 */
function djs_solution_overview_canonical(): string {
    if (!djs_is_solution_overview()) {
        return '';
    }
    $system = djs_solution_system();
    return djs_solution_archive_url($system ? rawurlencode($system['slug']) : '');
}

add_action('wp_head', static function (): void {
    $url = function_exists('djs_seo_plugin_active') && djs_seo_plugin_active() ? '' : djs_solution_overview_canonical();
    if ($url !== '') {
        echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
    }
}, 5);

// Die Seiten der Systeme verweisen mit ihrem Canonical auf ?system= - in der Sitemap waeren sie ein
// Widerspruch dazu.
add_filter('wp_sitemaps_taxonomies', static function ($taxonomies) {
    if (is_array($taxonomies) && djs_solutions_available()) {
        unset($taxonomies[SOLUTION_TAXONOMY]);
    }
    return $taxonomies;
});

// Keine Blog-Liste fuer Suchmaschinen (Plugin "Schema & Structured Data for WP"): Die Uebersicht hat
// ihre eigene (ItemList), siehe tools.php.
add_filter('djs_schema_plugin_overrides', static function (array $overrides): array {
    if (djs_is_solution_overview()) {
        $overrides['saswp_archive_schema'] = 0;
    }
    return $overrides;
});

// Sprachverweise (hreflang) behalten ?system=, aber nicht ?view= - wie der Canonical.
add_filter('djs_ml_hreflang_query_args', static function ($keep) {
    if (is_array($keep) && djs_is_solution_overview() && djs_solution_system()) {
        $keep[] = DJS_SOLUTION_SYSTEM_VAR;
    }
    return $keep;
});

/** Schlagwoerter eines Eintrags fuer <meta name="keywords">: Fehlercodes, System, Dienst, Stichwoerter. */
function djs_solution_meta_keywords(int $post_id): string {
    $entry = post_password_required($post_id) ? null : djs_solution_entry($post_id);
    if (!$entry) {
        return '';
    }
    $words = array_merge(
        djs_solution_codes((string) $entry['code']),
        [djs_solutions_system_name($entry), (string) $entry['service']],
        array_map('trim', explode(',', DJS_Solution_Text::unmark(djs_solution_get($post_id, 'keywords'))))
    );
    return implode(', ', array_unique(array_filter($words)));
}

/* -------------------------------------------------------------------------
 *  Suche im Header: Eintraege als Vorschlaege
 * ---------------------------------------------------------------------- */

/** Eintraege fuer die Header-Suche: wie bei den Tools die des Netzwerks, wenn es eine gemeinsame Uebersicht gibt. */
function djs_solution_suggest_scope(): string {
    $network = is_multisite() && (djs_solutions_scope() === 'network' || djs_solutions_hub());
    return (string) apply_filters('djs_solution_suggest_scope', $network ? 'network' : 'own');
}

/** Adresse der Vorschlagsliste (JSON); leer, wenn es keine Eintraege gibt. */
function djs_solution_suggest_url(): string {
    if (!djs_solutions_available() || !djs_solutions_catalog(djs_solution_suggest_scope())) {
        return '';
    }
    return rest_url('djs/v1/solutions');
}

/* Aufbau wie djs/v1/tools (tools.php): t Titel, d kurze Loesung, u Adresse, a Fehlercode, s System, h Domain,
   i Symbol, w Suchbegriffe (Meldung, Dienst, Stichwoerter). Geholt wird sie erst, wenn jemand sucht. */
add_action('rest_api_init', static function (): void {
    if (!djs_solutions_available()) {
        return;
    }
    register_rest_route('djs/v1', '/solutions', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => static function (): WP_REST_Response {
            $items = [];
            foreach (djs_solutions_catalog(djs_solution_suggest_scope()) as $entry) {
                $items[] = [
                    't' => djs_tool_plain((string) $entry['title']),
                    'd' => DJS_Solution_Text::unmark((string) $entry['fix']),
                    'u' => (string) $entry['url'],
                    'a' => (string) (djs_solution_codes((string) $entry['code'])[0] ?? ''),
                    's' => djs_solutions_system_name($entry),
                    'h' => djs_tool_link_host((string) $entry['url']),
                    'i' => djs_solution_icon($entry),
                    'w' => trim(implode(' ', array_filter([$entry['code'], DJS_Solution_Text::unmark((string) $entry['message']), $entry['service'], $entry['keywords']]))),
                ];
            }
            $response = new WP_REST_Response($items);
            $response->header('Cache-Control', 'public, max-age=600');
            return $response;
        },
    ]);
});
