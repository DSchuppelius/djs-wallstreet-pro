<?php
/*
 * Created on   : Thu Nov 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : layout.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Seitenlayout (Hauptspalte + Sidebar), Beitrags-Meta, Blog-Schleife.
 * Ersetzt die Bootstrap-Spalten (col-md-8/col-md-4) in allen Templates.
 */
defined("ABSPATH") || exit;

/* -------------------------------------------------------------------------
 *  Hauptspalte + Sidebar
 * ---------------------------------------------------------------------- */

/**
 * Oeffnet den Inhaltsbereich unter dem Seitenbanner.
 *
 * @param array $args {
 *     @type string $sidebar  "right" (Standard), "left" oder "none"
 *     @type string $area     Widget-Bereich der Sidebar (Standard sidebar_primary)
 *     @type string $class    zusaetzliche Klassen fuer den Container
 *     @type bool   $wide     breiter Inhalt ohne Sidebar (Masonry, Portfolio ...)
 * }
 */
function djs_layout_start(array $args = []): void {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $args = wp_parse_args($args, [
        'sidebar' => 'right',
        'area'    => 'sidebar_primary',
        'class'   => '',
        'wide'    => false,
    ]);

    // Ohne Widgets keine Seitenspalte - es sei denn, die Leseansicht braucht sie fuer das Inhaltsverzeichnis
    if ($args['sidebar'] !== 'none' && !is_active_sidebar($args['area']) && !djs_reading_side($args['area'])) {
        $args['sidebar'] = 'none';
    }

    DJS_Context::push('layout', $args);

    $classes = ['page-shell', 'site-wrap', 'layout', 'layout--sidebar-' . $args['sidebar']];
    if ($args['wide']) {
        $classes[] = 'layout--wide';
    }
    if ($current_setup->get('flexelements')) {
        $classes[] = 'layout--stretch';
    }
    if ($args['class']) {
        $classes[] = $args['class'];
    } ?>
    <div class="<?php echo esc_attr(implode(' ', $classes)); ?>">
        <main id="main" class="layout__main">
    <?php
}

/**
 * Schliesst die Hauptspalte, gibt die Sidebar aus und schliesst den Container.
 */
function djs_layout_end(): void {
    $args = DJS_Context::pop('layout', ['sidebar' => 'right', 'area' => 'sidebar_primary']);
    // Fuellflaeche gleicht die Hauptspalte an die Sidebar an - ohne Sidebar gibt es nichts auszugleichen
    if ($args['sidebar'] !== 'none') {
        get_template_part('template-parts/content/filler');
    } ?>
        </main>
        <?php if ($args['sidebar'] !== 'none') {
            get_sidebar($args['area'] === 'woocommerce' ? 'woocommerce' : null);
        } ?>
    </div>
    <?php
}

/* -------------------------------------------------------------------------
 *  Meta-Angaben (Autor, Datum, Kategorien, Tags)
 * ---------------------------------------------------------------------- */

/**
 * Darf Beitrags-Meta angezeigt werden? Kontext:
 *  blog     Blogliste und Einzelbeitrag  (Customizer: "Meta auf der Beitragsseite ausblenden")
 *  archive  Archive und Suche            ("... auf Archivseiten ausblenden")
 *  page     Seiten                       ("... auf Seiten ausblenden")
 *  home     Blog-Teaser der Startseite   ("... auf der Startseite ausblenden")
 */
function djs_show_post_meta(string $context = ''): bool {
    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();

    if ($context === '') {
        $context = djs_meta_context();
    }
    if ($context === 'page' && is_page_template('template/page-full-width-no-meta.php')) {
        return false;
    }
    // Fehler & Loesungen, Ratgeber: Dort zaehlt der Stand des Eintrags, er steht auf der Seite selbst
    if (djs_catalog_single()) {
        return false;
    }
    // Tools: Autor und Datum nur, wenn es in den Toolbox-Einstellungen eingeschaltet ist
    if ($context === 'page' && djs_is_tool_single()) {
        return (bool) djs_pt()?->get('tool_show_meta');
    }

    $setting = [
        'blog'    => 'blog_meta_section_settings',
        'archive' => 'archive_page_meta_section_settings',
        'page'    => 'page_meta_section_settings',
        'home'    => 'home_meta_section_settings',
    ][$context] ?? 'blog_meta_section_settings';

    return !$current_setup->get($setting);
}

/**
 * Datum zeigen? Die "dateless"-Seitentemplates und die Ueber-uns-Seite verzichten darauf.
 */
function djs_show_post_date(string $context = ''): bool {
    if (!djs_show_post_meta($context)) {
        return false;
    }
    // Tools verhalten sich wie die "dateless"-Seiten, als die sie frueher angelegt waren
    if (djs_is_tool_single()) {
        return false;
    }
    return !is_page_template(['template/page-full-width-dateless.php', 'template/about-us.php']);
}

/**
 * Kontext aus der aktuellen Anfrage; Blog-Seitentemplates zaehlen als "blog".
 */
function djs_meta_context(): string {
    // gesetzt, solange eine Beitragsliste laeuft (djs_blog_loop, Blog-Abschnitt der Startseite)
    $context = (string) DJS_Context::current('meta_context', '');
    if ($context !== '') {
        return $context;
    }
    if (is_archive() || is_search()) {
        return 'archive';
    }
    if ((is_page() && !djs_is_blog_template()) || djs_is_tool_single()) {
        return 'page';
    }
    return 'blog';
}

function djs_is_blog_template(): bool {
    $slug = get_page_template_slug();
    return is_string($slug) && str_starts_with($slug, 'template-blog/');
}

/**
 * Beschriftung des Beitragsformats ("Video", "Zitat" ...); leer fuer Seiten/eigene Typen.
 */
function djs_post_format_label(?int $post_id = null): string {
    $post_id = $post_id ?: get_the_ID();
    if (get_post_type($post_id) !== 'post') {
        return '';
    }
    $format = get_post_format($post_id) ?: 'standard';
    $labels = [
        'aside'    => __('Aside', 'djs-wallstreet-pro'),
        'audio'    => __('Audio', 'djs-wallstreet-pro'),
        'video'    => __('Video', 'djs-wallstreet-pro'),
        'chat'     => __('Chat', 'djs-wallstreet-pro'),
        'gallery'  => __('Gallery', 'djs-wallstreet-pro'),
        'image'    => __('Image', 'djs-wallstreet-pro'),
        'link'     => __('Link', 'djs-wallstreet-pro'),
        'quote'    => __('Quote', 'djs-wallstreet-pro'),
        'status'   => __('Status', 'djs-wallstreet-pro'),
        'standard' => __('Blog Post', 'djs-wallstreet-pro'),
    ];
    return $labels[$format] ?? '';
}

/**
 * Icon (Material Icons) je Beitragsformat.
 */
function djs_post_format_icon(?int $post_id = null): string {
    $format = get_post_format($post_id ?: get_the_ID()) ?: 'standard';
    return [
        'aside'    => 'sticky_note_2',
        'audio'    => 'headphones',
        'video'    => 'smart_display',
        'chat'     => 'forum',
        'gallery'  => 'photo_library',
        'image'    => 'image',
        'link'     => 'link',
        'quote'    => 'format_quote',
        'status'   => 'terminal',
        'standard' => 'article',
    ][$format] ?? 'article';
}

/* -------------------------------------------------------------------------
 *  Blog-Schleife fuer alle Listen (Index, Archive, Suche, Blog-Seitentemplates)
 * ---------------------------------------------------------------------- */

/**
 * Gibt eine Beitragsliste aus.
 *
 * @param WP_Query|null $query  null = Hauptabfrage
 * @param array $args {
 *     @type string $view     "stack" (Karten untereinander), "list" (Bild links),
 *                            "switcher" (Bild abwechselnd links/rechts), "masonry"
 *     @type int    $columns  Spalten fuer masonry (2-4)
 *     @type string $context  Meta-Kontext (blog, archive)
 *     @type string $page_param  eigener Query-Parameter fuer die Pagination
 * }
 */
function djs_blog_loop(?WP_Query $query = null, array $args = []): void {
    // $more ist der Schalter von WordPress fuer "nur bis zum Weiterlesen-Trenner" - nur global erreichbar
    global $more;

    $current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
    $main  = djs_main_query();
    $query = $query ?: $main;
    $args  = wp_parse_args($args, [
        'view'       => 'stack',
        'columns'    => 3,
        'context'    => '',
        'page_param' => null,
    ]);

    $mode = $current_setup->get('blog_template_content_excerpt_get_setting') === 'content' ? 'content' : 'excerpt';
    DJS_Context::push('meta_context', $args['context'] ?: djs_meta_context());

    if (!$query->have_posts()) {
        get_template_part('template-parts/content/content', 'none');
        DJS_Context::pop('meta_context');
        return;
    }

    $columns = max(2, min(4, (int) $args['columns']));
    $classes = ['post-list', 'post-list--' . $args['view']];
    if ($args['view'] === 'masonry') {
        $classes[] = 'post-list--cols-' . $columns;
    } ?>
    <div class="<?php echo esc_attr(implode(' ', $classes)); ?>">
        <?php
        $index = 0;
        while ($query->have_posts()) {
            $query->the_post();
            $more = 0;

            $variant = match ($args['view']) {
                'list'     => 'media',
                'switcher' => $index % 2 === 0 ? 'media' : 'media-reverse',
                'masonry'  => 'compact',
                default    => 'stack',
            };

            // Tools stehen auch zwischen Beitraegen als Tool da: Bild oder Icon, Bereich, Titel und
            // Kurztext - ohne Datum, Autor, Kommentarzahl und "Weiterlesen"
            $tool = defined('TOOL_POST_TYPE') && get_post_type() === TOOL_POST_TYPE && function_exists('djs_tool_entry') ? djs_tool_entry(get_the_ID()) : null;
            if ($tool) {
                get_template_part('template-parts/tool/card', null, [
                    'tool'    => $tool,
                    'index'   => $index,
                    'heading' => 'h2',
                    'row'     => true,
                    'sizes'   => '(min-width: 40rem) 13rem, 5rem',
                ]);
                $index++;
                continue;
            }

            // Ebenso Fehler & Loesungen: Fehlercode, kurze Loesung, System und Stand
            $catalog = djs_catalog_of((string) get_post_type());
            $entry   = $catalog?->entry(get_the_ID());
            if ($entry) {
                $catalog->show_hit($entry, ['tag' => 'article', 'heading' => 'h2', 'class' => 'surface-card']);
                $index++;
                continue;
            }

            get_template_part('template-parts/content/content', null, [
                'mode'    => $mode,
                'variant' => $variant,
                'first'   => $index === 0,
                // Datums-Plakette wie bisher in Standard- und Masonry-Ansicht
                'badge'   => in_array($args['view'], ['stack', 'masonry'], true),
            ]);
            $index++;
        } ?>
    </div>
    <?php
    $paged = max(1, (int) ($args['page_param'] ? ($_GET[$args['page_param']] ?? 1) : get_query_var('paged')));
    the_pagination($paged, $query, $args['page_param']);

    if ($query !== $main) {
        wp_reset_postdata();
    }
    DJS_Context::pop('meta_context');
}

/**
 * Komplette Blog-Seite fuer die Seitentemplates in template-blog/.
 */
function djs_blog_page(array $args = []): void {
    $args = wp_parse_args($args, [
        'view'    => 'stack',
        'sidebar' => 'right',
        'columns' => 3,
    ]);

    get_template_parts(['template-parts/index/index', 'banner'], true);

    $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
    $query = new WP_Query([
        'post_type'           => 'post',
        'paged'               => $paged,
        'ignore_sticky_posts' => false,
    ]);

    djs_layout_start([
        'sidebar' => $args['sidebar'],
        'wide'    => $args['view'] === 'masonry',
        'class'   => 'blog-page blog-page--' . $args['view'],
    ]);

    // Inhalt der Seite selbst (Einleitungstext ueber der Liste), falls vorhanden
    while (have_posts()) {
        the_post();
        if (trim(get_the_content()) !== '') { ?>
            <div class="page-intro surface-card entry-content"><?php the_content(); ?></div>
        <?php }
    }

    djs_blog_loop($query, ['view' => $args['view'], 'columns' => $args['columns'], 'context' => 'blog']);
    djs_layout_end();

    get_footer();
}
