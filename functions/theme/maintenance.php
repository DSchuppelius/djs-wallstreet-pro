<?php
/*
 * Created on   : Mon Dec 07 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : maintenance.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Wartungsseite im Stil des Themes. WordPress zeigt waehrend Aktualisierungen
 * wp-content/maintenance.php, wenn es die Datei gibt - ein Theme kann sich dort nicht einklinken,
 * weil es zu dem Zeitpunkt noch nicht geladen ist. Die Vorlage (maintenance-page.php) wird deshalb
 * dorthin kopiert: einmal, und wieder, wenn sie sich mit einer neuen Theme-Version geaendert hat.
 * Eine fremde maintenance.php (ohne die Kennung des Themes) bleibt unangetastet.
 * Abschalten: add_filter("djs_maintenance_dropin", "__return_false").
 */
defined("ABSPATH") || exit;

/** Versionsnummer aus der Kennzeile einer Wartungsseite - 0, wenn sie nicht vom Theme stammt. */
function djs_maintenance_version(string $file): int {
    if (!is_readable($file)) {
        return 0;
    }
    $head = (string) file_get_contents($file, false, null, 0, 600);
    return preg_match('~djs-maintenance-version:\s*(\d+)~', $head, $m) ? (int) $m[1] : 0;
}

/**
 * Legt die Wartungsseite ab oder erneuert sie.
 *
 * @return string "installed", "current", "foreign" (fremde Datei vorhanden), "disabled" oder "failed"
 */
function djs_maintenance_install(): string {
    if (!apply_filters("djs_maintenance_dropin", true)) {
        return "disabled";
    }
    $source = __DIR__ . "/maintenance-page.php";
    $target = WP_CONTENT_DIR . "/maintenance.php";
    $version = djs_maintenance_version($source);
    if ($version === 0) {
        return "failed";
    }
    if (file_exists($target)) {
        $installed = djs_maintenance_version($target);
        if ($installed === 0) {
            return "foreign";
        }
        if ($installed >= $version) {
            return "current";
        }
    }
    if (!wp_is_writable(WP_CONTENT_DIR) && !(file_exists($target) && wp_is_writable($target))) {
        return "failed";
    }
    return @copy($source, $target) ? "installed" : "failed";
}

// Im Backend, nur fuer Verwalter der Installation, und nur wenn sich seit dem letzten Mal etwas
// geaendert haben kann (neue Theme-Version oder die Datei fehlt)
add_action("admin_init", static function (): void {
    if (wp_doing_ajax() || !(is_multisite() ? is_super_admin() : current_user_can("manage_options"))) {
        return;
    }
    $stamp = wp_get_theme(get_template())->get("Version") . "|" . (file_exists(WP_CONTENT_DIR . "/maintenance.php") ? 1 : 0);
    if (get_site_option("djs_maintenance_checked") === $stamp) {
        return;
    }
    $result = djs_maintenance_install();
    update_site_option("djs_maintenance_checked", wp_get_theme(get_template())->get("Version") . "|" . (in_array($result, ["installed", "current", "foreign"], true) ? 1 : 0));
});
