<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : structured_data.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Strukturierte Daten des Plugins "Schema & Structured Data for WP": Berichtigungen, wo das Plugin
 * etwas Falsches ueber eine Seite sagt oder eine Angabe leer laesst, die das Theme kennt.
 * Die eigenen Daten des Themes stehen in site_profile.php (Profil) und tools.php (Uebersicht der Tools).
 */
defined("ABSPATH") || exit;

/**
 * Einstellungen des Plugins, die fuer die aufgerufene Seite anders gelten: Schluessel => Wert.
 * Fuer diese Stellen kennt das Plugin keinen Filter, nur seine Einstellungen - das globale $sd_data
 * und die Option sd_data, aus der es an manchen Stellen neu liest. Weitere Teile des Themes melden
 * ihre Werte ueber den Filter djs_schema_plugin_overrides.
 *
 * @return array<string, mixed>
 */
function djs_schema_plugin_overrides(): array {
    $overrides = [];
    // Ein Video beschreibt das Plugin "nur, wenn eines im Beitrag steht" - es liest dafuer aber den
    // gerade geladenen Beitrag. Auf Uebersichten (Startseite mit Beitraegen, Archive) ist das der erste
    // der Liste: Die Startseite gab sich so als dessen Video aus.
    if (!is_singular()) {
        $overrides["saswp-default-videoobject"] = 0;
    }
    $filtered = apply_filters("djs_schema_plugin_overrides", $overrides);
    return is_array($filtered) ? $filtered : $overrides;
}

/** Die Werte von djs_schema_plugin_overrides() in die Einstellungen $data uebernehmen. */
function djs_schema_plugin_apply_overrides($data) {
    if (!is_array($data)) {
        return $data;
    }
    foreach (djs_schema_plugin_overrides() as $key => $value) {
        $data[$key] = $value;
    }
    return $data;
}

// Erst ab "wp" steht fest, welche Seite es ist.
add_action("wp", static function (): void {
    global $sd_data;
    if (is_array($sd_data)) {
        $sd_data = djs_schema_plugin_apply_overrides($sd_data);
    }
}, 1);
add_filter("option_sd_data", static function ($data) {
    return did_action("wp") && !is_admin() ? djs_schema_plugin_apply_overrides($data) : $data;
});

// Die Person oder Firma hinter der Website (Einstellungen des Plugins > Knowledge Graph): Ohne eigene
// Liste von Profilen gab das Plugin "sameAs": [] aus. Dann gelten die des Themes - das Profil im
// Customizer und die Social-Media-Leiste (djs_site_profile()).
add_filter("saswp_modify_organization_output", static function ($node) {
    if (!is_array($node) || !$node || !empty($node["sameAs"]) || !function_exists("djs_site_profile")) {
        return $node;
    }
    $same_as = djs_site_profile()["same_as"];
    if ($same_as) {
        $node["sameAs"] = $same_as;
    }
    return $node;
});
