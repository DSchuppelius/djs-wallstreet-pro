<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : comment_guard.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Spamschutz fuer Kommentare (Customizer "Keep automated comments out", Vorgabe: an). Kommentare von
 * Programmen werden abgewiesen, bevor WordPress sie anlegt - sie erreichen weder die Datenbank noch
 * Akismet. Geprueft wird nur das Kommentarformular (wp-comments-post.php) und nur bei Besuchern, die
 * nicht angemeldet sind; Pingbacks, die REST-Schnittstelle und Kommentare anderer Plugins (Jetpack
 * Carousel) gehen andere Wege und bleiben, wie sie sind. Regeln: class-comment-guard.php.
 * Abgewiesene werden gezaehlt; die Zahl steht im Backend ueber der Liste der Kommentare und im
 * Dashboard unter "Auf einen Blick".
 */
defined("ABSPATH") || exit;

require_once __DIR__ . "/class-comment-guard.php";

/** Ist der Spamschutz an? Filter djs_comment_guard_enabled. */
function djs_comment_guard_enabled(): bool {
    return (bool) apply_filters("djs_comment_guard_enabled", (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("comment_guard_enabled"));
}

/** Der Schluessel des Formulars eines Beitrags. */
function djs_comment_guard_key(int $post_id): string {
    return substr(wp_hash("djs-comment|" . $post_id), 0, 24);
}

/* Die beiden Felder im Formular - nur fuer Besucher, angemeldete werden nicht geprueft. */
add_action("comment_form", static function ($post_id): void {
    if (is_user_logged_in() || !djs_comment_guard_enabled()) {
        return;
    }
    $trap = DJS_Comment_Guard::TRAP_FIELD;
    /* Lockfeld fuer Bots - nicht ausfuellen */
    echo '<p class="comment-form-trap" aria-hidden="true"><label>' . esc_html__("Leave this field empty", "djs-wallstreet-pro")
        . ' <input type="text" name="' . esc_attr($trap) . '" value="" tabindex="-1" autocomplete="off"' . (function_exists("djs_agent_field_attr") ? djs_agent_field_attr("comment_note") : "") . "></label></p>";
    echo '<input type="hidden" name="' . esc_attr(DJS_Comment_Guard::KEY_FIELD) . '" value="" data-key="' . esc_attr(djs_comment_guard_key((int) $post_id)) . '">';
    wp_print_inline_script_tag(DJS_Comment_Guard::script());
    echo '<noscript><p class="comment-notes">' . esc_html__("Comments need JavaScript - it keeps automated spam out.", "djs-wallstreet-pro") . "</p></noscript>";
}, 5);

/* Die Pruefung: vor dem Anlegen des Kommentars, nur fuer das Formular. */
add_action("pre_comment_on_post", static function ($post_id): void {
    if (is_user_logged_in() || !djs_comment_guard_enabled()) {
        return;
    }
    $verdict = DJS_Comment_Guard::verdict((array) wp_unslash($_POST), djs_comment_guard_key((int) $post_id)); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Kommentare von Besuchern haben keinen Nonce
    if (!apply_filters("djs_comment_guard_reject", $verdict !== DJS_Comment_Guard::PASSED, $verdict, (int) $post_id)) {
        return;
    }
    do_action("djs_comment_guard_rejected", $verdict, (int) $post_id);
    wp_die(
        "<p>" . esc_html__("Your comment could not be accepted. Please go back, reload the page and send it again - JavaScript has to be enabled.", "djs-wallstreet-pro") . "</p>",
        esc_html__("Comment not accepted", "djs-wallstreet-pro"),
        ["response" => 403, "back_link" => true]
    );
});

/* -------------------------------------------------------------------------
 *  Zaehler: wie viele Kommentare abgewiesen wurden
 * ---------------------------------------------------------------------- */

/** Option je Website mit dem Zaehler (nicht automatisch geladen - nur das Backend liest sie). */
const DJS_COMMENT_GUARD_STATS_OPTION = "djs_comment_guard_stats";

/**
 * Stand des Zaehlers.
 *
 * @return array{since: string, total: int, trap: int, key: int, days: array<string, int>}
 */
function djs_comment_guard_stats(): array {
    return DJS_Comment_Guard::stats(get_option(DJS_COMMENT_GUARD_STATS_OPTION, []));
}

/*
 * Mitzaehlen. Zwei gleichzeitige Abweisungen koennen sich ueberschreiben, dann fehlt eine - der
 * Zaehler ist eine Groessenordnung, keine Buchhaltung, und kostet dafuer nur einen Schreibzugriff.
 */
add_action("djs_comment_guard_rejected", static function ($verdict): void {
    update_option(DJS_COMMENT_GUARD_STATS_OPTION, DJS_Comment_Guard::count(get_option(DJS_COMMENT_GUARD_STATS_OPTION, []), (string) $verdict, wp_date("Y-m-d")), false);
});

/** Der Satz zum Zaehler fuers Backend; leer, solange nichts abgewiesen wurde. */
function djs_comment_guard_summary(): string {
    $stats = djs_comment_guard_stats();
    if ($stats["total"] < 1) {
        return "";
    }
    $since = $stats["since"] !== "" ? wp_date((string) get_option("date_format"), (int) strtotime($stats["since"] . " 12:00:00")) : "";
    return sprintf(
        /* translators: 1: number of rejected comments, 2: date of the first one, 3: number in the last 30 days, 4: number caught by the trap field, 5: number without the key */
        __('Comment spam protection: %1$s automated comments rejected since %2$s, %3$s of them in the last 30 days (trap field: %4$s, without key: %5$s).', "djs-wallstreet-pro"),
        number_format_i18n($stats["total"]),
        $since,
        number_format_i18n(DJS_Comment_Guard::recent($stats, wp_date("Y-m-d"))),
        number_format_i18n($stats["trap"]),
        number_format_i18n($stats["key"])
    );
}

/* Auf der Seite "Kommentare": der Satz ueber der Liste. */
add_action("admin_notices", static function (): void {
    $screen = function_exists("get_current_screen") ? get_current_screen() : null;
    if (!$screen || $screen->id !== "edit-comments" || !current_user_can("moderate_comments")) {
        return;
    }
    $summary = djs_comment_guard_summary();
    if ($summary === "") {
        $summary = djs_comment_guard_enabled() ? __("Comment spam protection: no automated comment rejected yet.", "djs-wallstreet-pro") : "";
    }
    if ($summary !== "") {
        echo '<div class="notice notice-info inline"><p>' . esc_html($summary) . "</p></div>";
    }
});

/* Im Dashboard unter "Auf einen Blick": die Zahl der Abgewiesenen. */
add_filter("dashboard_glance_items", static function ($items) {
    $total = djs_comment_guard_stats()["total"];
    if ($total < 1 || !current_user_can("moderate_comments")) {
        return $items;
    }
    $items = (array) $items;
    $items[] = '<a class="comment-count" href="' . esc_url(admin_url("edit-comments.php")) . '">' . esc_html(sprintf(
        /* translators: %s: number of rejected comments */
        _n("%s comment rejected", "%s comments rejected", $total, "djs-wallstreet-pro"),
        number_format_i18n($total)
    )) . "</a>";
    return $items;
});
