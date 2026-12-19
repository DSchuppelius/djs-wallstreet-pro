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

/** Ansichten der Uebersicht; die erste gilt, wenn die Einstellung fehlt. */
const DJS_SOLUTION_VIEWS = ['search', 'log'];
/** Parameter fuer Ansicht und System in der Adresse der Uebersicht. */
const DJS_SOLUTION_VIEW_VAR = 'view';
const DJS_SOLUTION_SYSTEM_VAR = 'system';

/** Uebersicht, Systeme, Titel und Adressen (DJS_Catalog_Pages). */
function djs_solution_pages(): DJS_Catalog_Pages {
    static $pages = null;
    return $pages ??= new DJS_Catalog_Pages([
        'feature'      => 'djs-solutions',
        'type'         => 'SOLUTION_POST_TYPE',
        'taxonomy'     => 'SOLUTION_TAXONOMY',
        'none'         => 'DJS_SOLUTIONS_NO_SYSTEM',
        'catalog'      => 'djs_solutions_catalog',
        'groups'       => 'djs_solutions_by_system',
        'hub'          => 'djs_solutions_hub',
        'scope'        => 'djs_solutions_scope',
        'archive'      => 'djs_solution_archive_url',
        'default_icon' => 'djs_solution_default_icon',
        'param'        => DJS_SOLUTION_SYSTEM_VAR,
        'settings'     => 'solution',
        'title'        => static fn(): string => __('Errors & Solutions', 'djs-wallstreet-pro'),
        'route'        => 'solutions',
        'scope_filter' => 'djs_solution_suggest_scope',
        'suggest'      => 'djs_solution_suggestion',
        'part'         => 'solution',
        'similar'      => static fn(): string => __('Similar entries', 'djs-wallstreet-pro'),
        'badge'        => static fn(array $entry): string => (string) (djs_solution_codes((string) $entry['code'])[0] ?? ''),
        'area_name'    => 'djs_solutions_system_name',
        'keywords'     => 'djs_solution_keywords',
        'about'        => 'Error messages and codes with cause and solution, all systems',
    ]);
}
djs_solution_pages()->hooks();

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

/** Adresse der eigenen Uebersicht mit System und Ansicht; die Vorgabe steht nicht in der Adresse. */
function djs_solution_view_url(string $view, string $system = ''): string {
    $url = djs_solution_archive_url(rawurlencode($system));
    return $view === djs_solution_default_view() ? $url : add_query_arg(DJS_SOLUTION_VIEW_VAR, $view, $url);
}

/* -------------------------------------------------------------------------
 *  Angaben eines Eintrags fuer die Ausgabe
 * ---------------------------------------------------------------------- */

/**
 * Ein System (djs_solutions_by_system) als Bereich fuer das Raster der Toolbox (template-parts/tool/area-grid.php):
 * Kurztext ist die kurze Loesung, davor ("lead") steht, woran man den Fehler erkennt, vor dem Titel der erste
 * Fehlercode; die genaueren Begriffe ("Windows Server") sind die Unterbereiche.
 */
function djs_solution_area(array $system): array {
    $tools = [];
    $subs  = [];
    foreach ($system['entries'] as $entry) {
        $code    = (string) (djs_solution_codes((string) $entry['code'])[0] ?? '');
        // Befehle stehen im Text zwischen `...` - hier ist Platz fuer wenige Zeilen, nicht fuer <code>
        $fix     = DJS_Solution_Text::unmark((string) ($entry['fix'] ?? ''));
        $sign    = DJS_Solution_Text::unmark((string) ($entry['text'] ?? ''));
        $tools[] = [
            'kind'  => DJS_TILE_KIND_ENTRY,
            'title' => (string) $entry['title'],
            'url'   => (string) $entry['url'],
            'icon'  => '',
            'text'  => $fix !== '' ? $fix : $sign,
            // Woran man den Fehler erkennt - ohne eigene Angabe nimmt der Katalog dafuer die Loesung
            'lead'  => $fix !== '' && $sign !== $fix ? $sign : '',
            'badge' => $code !== '' ? djs_solution_code_html($code) : '',
        ];
        if (is_array($entry['sub'] ?? null)) {
            $subs[(string) $entry['sub']['slug']] = (string) $entry['sub']['name'];
        }
    }

    return ['slug' => (string) $system['slug'], 'name' => (string) $system['name'], 'icon' => (string) $system['icon'], 'desc' => '', 'subs' => $subs, 'tools' => $tools];
}

/** Text eines Felds als HTML: maskiert, `Befehle` als <code>, Zeilenumbrueche erhalten. */
function djs_solution_html(string $text): string {
    return DJS_Solution_Text::format($text);
}

/** Ein Fehlercode als HTML. Lange Namen (SEC_ERROR_UNKNOWN_ISSUER) duerfen hinter einem Unterstrich umbrechen. */
function djs_solution_code_html(string $code): string {
    return str_replace('_', '_<wbr>', esc_html($code));
}

/** Zeile unter einem Treffer: System, Stand und - auf einer anderen Seite des Netzwerks - deren Adresse. */
function djs_solution_meta_line(array $entry): string {
    return implode(' · ', array_filter([
        djs_solutions_system_name($entry),
        djs_catalog_date((string) $entry['checked']),
        djs_tool_link_host((string) $entry['url']),
    ]));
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
            'i' => djs_solution_pages()->icon($entry),
            'e' => djs_solution_meta_line($entry),
        ]);
    }
    return $items;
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
        $html .= djs_catalog_code_blocks($content);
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
 *  Stylesheet, Skript, Suche
 * ---------------------------------------------------------------------- */

add_action('wp_enqueue_scripts', static function (): void {
    $single = djs_solution_pages()->is_single();
    if ($single || djs_solution_pages()->is_overview()) {
        djs_catalog_stylesheet('solutions');
        if (!$single) {
            djs_use_script('solutions');
        }
    }
}, 20);

/** Schlagwoerter eines Eintrags fuer <meta name="keywords">: Fehlercodes, System, Dienst, Stichwoerter. */
function djs_solution_keywords(array $entry): array {
    return array_merge(
        djs_solution_codes((string) $entry['code']),
        [djs_solutions_system_name($entry), (string) $entry['service']],
        array_map('trim', explode(',', DJS_Solution_Text::unmark(djs_solution_get((int) $entry['id'], 'keywords'))))
    );
}

/** Ein Vorschlag der Suche im Header (djs/v1/solutions), Aufbau: DJS_Catalog_Pages. */
function djs_solution_suggestion(array $entry): array {
    return [
        't' => djs_tool_plain((string) $entry['title']),
        'd' => DJS_Solution_Text::unmark((string) $entry['fix']),
        'u' => (string) $entry['url'],
        'a' => (string) (djs_solution_codes((string) $entry['code'])[0] ?? ''),
        's' => djs_solutions_system_name($entry),
        'h' => djs_tool_link_host((string) $entry['url']),
        'i' => djs_solution_pages()->icon($entry),
        'w' => trim(implode(' ', array_filter([$entry['code'], DJS_Solution_Text::unmark((string) $entry['message']), $entry['service'], $entry['keywords']]))),
    ];
}
