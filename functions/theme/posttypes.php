<?php
/*
 * Created on   : Thu Nov 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : posttypes.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Helfer fuer die Inhalte des Post-Types-Plugins (Team, Testimonials, Kunden ...) und gemeinsame Abschnitts-Bausteine.
 */
defined("ABSPATH") || exit;

/**
 * Abschnittsueberschrift (Startseiten-Sektionen, Team, Testimonials ...).
 * Titel/Beschreibung stammen aus dem Customizer und duerfen einfaches HTML enthalten.
 * Aufbau nach der Stil-Einstellung "Abschnittskopf" (section_head, style_options.php); $args:
 *   kicker  Schluessel einer Rubrik (djs_section_kicker_defaults()): Der Kopf "Gross mit Kennung" zeigt
 *           sie mit der laufenden Nummer ueber dem Titel, ohne Schluessel nur die Nummer.
 *   more    Link zur Gesamtansicht wie bei the_show_all(): ["link", "text", "target" (neues Fenster),
 *           "class" (Klassen des Knopfs)]. Die Koepfe "Links" und "Gross" zeigen ihn rechts im Kopf,
 *           der mittige wie bisher als Knopf unter dem Abschnitt (djs_section_more()).
 * Gibt zurueck, ob der Kopf den Link zeigt - dann laesst djs_section_more() den Knopf weg.
 */
function djs_section_heading(?string $title, ?string $description = '', string $tag = 'h2', array $args = []): bool {
    $title       = trim((string) $title);
    $description = trim((string) $description);
    if ($title === '' && $description === '') {
        return false;
    }
    $tag   = in_array($tag, ['h1', 'h2', 'h3'], true) ? $tag : 'h2';
    $style = djs_style_option('section_head');
    $more  = $style === 'center' ? null : djs_section_more_link((array) ($args['more'] ?? []));
    // Laufende Nummer der Ueberschrift auf der Seite (Akzentstil "Binaerzaehler", Kopf "Gross mit Kennung")
    static $number = 0;
    $number++; ?>
    <header class="section-heading section_heading_title">
        <?php if ($style === 'kicker') {
            $kicker = djs_section_kicker((string) ($args['kicker'] ?? '')); ?>
            <p class="section-heading__kicker"><span class="section-heading__num" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $number)); ?></span><?php
                if ($kicker !== '') { ?><span class="section-heading__label"><?php echo esc_html($kicker); ?></span><?php } ?></p>
        <?php } ?>
        <?php if ($title !== '') { ?>
            <<?php echo $tag; ?> class="section-heading__title"><?php echo wp_kses_post($title); ?></<?php echo $tag; ?>>
            <span class="section-heading__sep pagetitle-separator" aria-hidden="true"><span></span><?php echo djs_accent_heading_markup(djs_accent_style(), $title, $number); // Markup aus festen Teilen ?></span>
        <?php } ?>
        <?php if ($description !== '') { ?>
            <p class="section-heading__text"><?php echo wp_kses_post($description); ?></p>
        <?php } ?>
        <?php if ($more !== null) { ?>
            <a class="section-heading__more" href="<?php echo esc_url($more['link']); ?>"<?php echo $more['target'] ? ' target="_blank" rel="noopener"' : ''; ?>><span><?php echo esc_html($more['text']); ?></span><span class="material-icons" aria-hidden="true">arrow_forward</span></a>
        <?php } ?>
    </header>
    <?php
    return $more !== null;
}

/**
 * Link zur Gesamtansicht eines Abschnitts, aufgeraeumt: ["link", "text", "target", "class"] - oder
 * null, wenn Adresse oder Text fehlen (dann zeigt ihn auch the_show_all() nicht).
 *
 * @return array{link:string, text:string, target:bool, class:string}|null
 */
function djs_section_more_link(array $more): ?array {
    $link = trim((string) ($more['link'] ?? ''));
    $text = trim((string) ($more['text'] ?? ''));
    if ($link === '' || $text === '') {
        return null;
    }

    return ['link' => $link, 'text' => $text, 'target' => !empty($more['target']), 'class' => (string) ($more['class'] ?? 'more blog')];
}

/**
 * Knopf zur Gesamtansicht unter einem Abschnitt - nur, wenn der Kopf den Link nicht schon zeigt
 * ($in_head: Rueckgabe von djs_section_heading()).
 */
function djs_section_more(array $more, bool $in_head): void {
    $more = djs_section_more_link($more);
    if ($more !== null && !$in_head) {
        the_show_all($more['link'], $more['text'], $more['target'], $more['class']);
    }
}

/**
 * Daten eines Team-Mitglieds (Meta-Felder des Post-Types-Plugins).
 *
 * @return array{name:string, designation:string, description:string, image:string, links:array}
 */
function djs_team_member(?int $post_id = null): array {
    $post_id = $post_id ?: get_the_ID();
    $meta    = static fn(string $key) => sanitize_text_field((string) get_post_meta($post_id, $key, true));

    $networks = [
        'fb'    => ['fa-brands fa-facebook', 'Facebook'],
        'skype' => ['fa-brands fa-skype', 'Skype'],
        'rss'   => ['fa-solid fa-rss', 'RSS'],
        'lnkd'  => ['fa-brands fa-linkedin', 'LinkedIn'],
        'twt'   => ['fa-brands fa-x-twitter', 'X / Twitter'],
    ];

    $links = [];
    foreach ($networks as $key => [$icon, $label]) {
        $url = $meta($key . '_meta_save');
        if ($url !== '') {
            $links[] = [
                'url'     => $url,
                'icon'    => $icon,
                'label'   => $label,
                'new_tab' => (bool) $meta($key . '_meta_save_chkbx'),
            ];
        }
    }

    if (has_post_thumbnail($post_id)) {
        djs_ensure_image_sizes((int) get_post_thumbnail_id($post_id), 'port-thumb');
    }

    return [
        'name'        => get_the_title($post_id),
        'designation' => $meta('designation_meta_save'),
        'description' => $meta('description_meta_save'),
        'image'       => has_post_thumbnail($post_id) ? get_the_post_thumbnail($post_id, 'port-thumb', ['class' => 'team-card__img'] + djs_card_image_loading()) : '',
        'links'       => $links,
    ];
}

/**
 * Platzhalter-Team, solange keine Mitglieder angelegt sind (wie bisher).
 */
function djs_team_demo_members(int $count = 4): array {
    $names = ['Danial Creg', 'Alexia Doe', 'John Doe', 'Beatrix Doe'];
    $roles = [__('FOUNDER', 'djs-wallstreet-pro'), __('DEVELOPER', 'djs-wallstreet-pro'), __('DESIGNER', 'djs-wallstreet-pro'), __('DEVELOPER', 'djs-wallstreet-pro')];
    $out   = [];
    for ($i = 1; $i <= min($count, 4); $i++) {
        $out[] = [
            'name'        => $names[$i - 1],
            'designation' => $roles[$i - 1],
            'description' => 'Lorem ipsum dolor sit amet, conet adipis cing. Lorem ipsum dolore sit amet, consectetur adipisicings elit',
            'image'       => '<img class="team-card__img" src="' . esc_url(THEME_ASSETS_PATH_URI . '/images/team/team' . $i . '.jpg') . '" alt=""' . djs_image_loading_attrs(djs_card_image_loading()) . '>',
            'links'       => [],
        ];
    }
    return $out;
}

/**
 * Alle Team-Mitglieder (oder Platzhalter).
 */
function djs_team_members(): array {
    if (!defined('TEAM_POST_TYPE')) {
        return [];
    }
    $query = new WP_Query([
        'post_type'           => TEAM_POST_TYPE,
        'posts_per_page'      => -1,
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
    ]);
    if (!$query->have_posts()) {
        return djs_team_demo_members();
    }
    $members = [];
    while ($query->have_posts()) {
        $query->the_post();
        $members[] = djs_team_member();
    }
    wp_reset_postdata();
    return $members;
}

/* -------------------------------------------------------------------------
 *  Allgemein
 * ---------------------------------------------------------------------- */

/**
 * Einstellungen des Post-Types-Plugins (oder null, wenn es fehlt).
 */
function djs_pt(): ?object {
    return defined('DJS_POSTTYPE_PLUGIN') ? PostTypes_Plugin_Setup::instance() : null;
}

/**
 * Bootstrap-Spaltenbreite aus alten Optionen (col-md-N) -> Anzahl Spalten.
 */
function djs_cols_from_colmd($value, int $default = 3): int {
    $value = (int) $value;
    return $value > 0 && $value <= 12 ? max(1, min(6, intdiv(12, $value))) : $default;
}

/**
 * Bindet ein Frontend-Modul (assets/js/<name>.js) bei Bedarf ein - Aufruf aus Templates.
 */
function djs_use_script(string $name): void {
    $path = djs_script_file($name);
    wp_enqueue_script('djs-' . $name, djs_asset_uri($path), ['djs-wallstreet-pro'], djs_asset_version($path), ['strategy' => 'defer', 'in_footer' => true]);
}

/* -------------------------------------------------------------------------
 *  Services
 * ---------------------------------------------------------------------- */

function djs_service_item(?int $post_id = null): array {
    $post_id = $post_id ?: get_the_ID();
    $link    = (string) get_post_meta($post_id, 'meta_service_link', true);
    $use_icon = (bool) get_post_meta($post_id, 'service_icon_target', true);
    $icon     = sanitize_text_field((string) get_post_meta($post_id, 'service_icon_image', true));

    return [
        'title'   => get_the_title($post_id),
        'text'    => wp_kses_post((string) get_post_meta($post_id, 'service_description_text', true)),
        'icon'    => $use_icon && $icon !== '' ? $icon : '',
        'image'   => (!$use_icon || $icon === '') && has_post_thumbnail($post_id) ? get_the_post_thumbnail($post_id, 'service-thumb', ['class' => 'service-card__img'] + djs_card_image_loading()) : '',
        'url'     => $link !== '' ? $link : get_permalink($post_id),
        'new_tab' => (bool) get_post_meta($post_id, 'meta_service_target', true),
        'more'    => sanitize_text_field((string) get_post_meta($post_id, 'service_readmore_text', true)),
        // Farbe hinter dem Bild (Feld "Bildhintergrund" des Post-Types-Plugins), fuer Bilder mit durchsichtigen Stellen
        'image_bg' => djs_theme_hex_color((string) get_post_meta($post_id, 'service_image_bg', true)),
    ];
}

function djs_service_demo(): array {
    $titles = [__('Product designing', 'djs-wallstreet-pro'), __('WordPress themes', 'djs-wallstreet-pro'), __('Responsive designs', 'djs-wallstreet-pro')];
    $items  = [];
    foreach ($titles as $i => $title) {
        $items[] = [
            'title'   => $title,
            'text'    => 'Lorem ipsum dolor sit amet, consectetur adipisicing elit. Lorem ipsum dolor sit amet, consectetur adipisicing elit dignissim dapib tumst dign eger porta nisl.',
            'icon'    => '',
            'image'   => '<img class="service-card__img" src="' . esc_url(THEME_ASSETS_PATH_URI . '/images/service' . ($i + 1) . '.jpg') . '" alt=""' . djs_image_loading_attrs(djs_card_image_loading()) . '>',
            'url'     => '#',
            'new_tab' => false,
            'more'    => __('Read More', 'djs-wallstreet-pro'),
            'image_bg' => '',
        ];
    }
    return $items;
}

/**
 * Services als Liste. $limit -1 = alle, $offset fuer "weitere Services".
 */
function djs_service_items(int $limit = -1, int $offset = 0, bool $demo = true): array {
    if (!defined('SERVICE_POST_TYPE')) {
        return [];
    }
    $query = new WP_Query([
        'post_type'           => SERVICE_POST_TYPE,
        'posts_per_page'      => $limit,
        'offset'              => $offset,
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
    ]);
    if (!$query->have_posts()) {
        return ($demo && $offset === 0) ? djs_service_demo() : [];
    }
    $items = [];
    while ($query->have_posts()) {
        $query->the_post();
        $items[] = djs_service_item();
    }
    wp_reset_postdata();
    return $items;
}

/* -------------------------------------------------------------------------
 *  Portfolio
 * ---------------------------------------------------------------------- */

function djs_portfolio_item(?int $post_id = null, string $size = 'port-thumb', int $words = 30): array {
    $post_id   = $post_id ?: get_the_ID();
    $project   = (string) get_post_meta($post_id, 'meta_project_link', true);
    $button    = (string) get_post_meta($post_id, 'meta_button_link', true);
    $thumb_id  = get_post_thumbnail_id($post_id);
    if ($thumb_id) {
        djs_ensure_image_sizes((int) $thumb_id, $size); // kleinere Fassungen fuer die Kachel (theme_functions.php)
    }
    // Alt-Text aus der Mediathek, sonst der Projekttitel: die Kachel besteht sichtbar nur aus dem Bild
    $alt       = $thumb_id ? (trim((string) get_post_meta($thumb_id, '_wp_attachment_image_alt', true)) ?: djs_plain_title(get_the_title($post_id))) : '';

    return [
        'id'          => $post_id,
        'title'       => get_the_title($post_id),
        'excerpt'     => portfolio_excerpt($words, $post_id),
        'image'       => $thumb_id ? wp_get_attachment_image($thumb_id, $size, false, ['class' => 'portfolio-card__img', 'alt' => $alt] + djs_card_image_loading()) : '',
        'full'        => $thumb_id ? (string) wp_get_attachment_image_url($thumb_id, 'full') : '',
        'url'         => $project !== '' ? $project : get_permalink($post_id),
        'new_tab'     => (bool) get_post_meta($post_id, 'meta_project_target', true),
        'show_image'  => (bool) get_post_meta($post_id, 'show_project_picture_link', true),
        'button_url'  => $button !== '' ? $button : ($project !== '' ? $project : get_permalink($post_id)),
        'button_tab'  => (bool) get_post_meta($post_id, 'meta_button_target', true),
        'summary'     => (string) (get_post_meta($post_id, 'portfolio_project_summary', true) ?: __('Detail', 'djs-wallstreet-pro')),
    ];
}

/* -------------------------------------------------------------------------
 *  Testimonials
 * ---------------------------------------------------------------------- */

function djs_testimonial_items(): array {
    if (!defined('TESTIMONIAL_POST_TYPE')) {
        return [];
    }
    $query = new WP_Query([
        'post_type'           => TESTIMONIAL_POST_TYPE,
        'posts_per_page'      => -1,
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
    ]);
    $items = [];
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $items[] = [
                'name'  => get_the_title(),
                'text'  => sanitize_text_field((string) get_post_meta(get_the_ID(), 'testimonial_description_text', true)),
                'image' => has_post_thumbnail() ? get_the_post_thumbnail(null, 'widget-thumb', ['class' => 'quote-card__img', 'alt' => ''] + djs_card_image_loading()) : '',
            ];
        }
        wp_reset_postdata();
        return $items;
    }
    for ($i = 1; $i <= 4; $i++) {
        $items[] = [
            'name'  => 'David Warner',
            'text'  => 'Juis voluptatem sequi nesciunt. Neque porro quisquam est, qui don numquam eius modi ssim hen urlus mattis dignissim dapibctumst.',
            'image' => '<img class="quote-card__img" src="' . esc_url(THEME_ASSETS_PATH_URI . '/images/testi' . $i . '.jpg') . '" alt=""' . djs_image_loading_attrs(djs_card_image_loading()) . '>',
        ];
    }
    return $items;
}

/* -------------------------------------------------------------------------
 *  Kunden / Partner (Logo-Leisten)
 * ---------------------------------------------------------------------- */

function djs_logo_items(string $post_type, string $link_meta, string $target_meta, string $demo_dir): array {
    if (!post_type_exists($post_type)) {
        return [];
    }
    $query = new WP_Query([
        'post_type'           => $post_type,
        'posts_per_page'      => -1,
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
    ]);
    $items = [];
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $items[] = [
                'name'    => get_the_title(),
                'url'     => (string) get_post_meta(get_the_ID(), $link_meta, true),
                'new_tab' => (bool) get_post_meta(get_the_ID(), $target_meta, true),
                'image'   => has_post_thumbnail() ? get_the_post_thumbnail(null, 'medium', ['class' => 'logo-strip__img', 'alt' => get_the_title()] + djs_card_image_loading()) : '',
            ];
        }
        wp_reset_postdata();
        return $items;
    }
    for ($i = 1; $i <= 4; $i++) {
        $items[] = [
            'name'    => 'Demo',
            'url'     => '',
            'new_tab' => false,
            'image'   => '<img class="logo-strip__img" src="' . esc_url(THEME_ASSETS_PATH_URI . '/images/' . $demo_dir . '/' . rtrim($demo_dir, 's') . $i . '.png') . '" alt=""' . djs_image_loading_attrs(djs_card_image_loading()) . '>',
        ];
    }
    return $items;
}
