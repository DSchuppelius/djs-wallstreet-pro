<?php
/*
 * Created on   : Thu Dec 31 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : page_arrival.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ankommen und Seitenwechsel: Die Ladeblende (Customizer > Globale Einstellungen > Ladeanimation) erscheint nur,
 * wenn jemand von aussen kommt oder zwischen den Websites des Netzwerks wechselt. Innerhalb der Website blendet
 * auf Wunsch der Inhalt weich ueber ("Weicher Uebergang"), Kopf und Fuss bleiben stehen.
 * Der Server weiss nicht, woher ein Besucher kommt (Seiten-Cache): Das entscheidet assets/js/arrival.js im Browser,
 * inline vor dem ersten Zeichnen. PHP nennt ihm nur die Einstellungen und die Schwesterseiten.
 */
defined("ABSPATH") || exit;

/** So viele Schwesterseiten nennt die Seite hoechstens (jede steht im HTML jeder Seite). */
const DJS_NETWORK_HOSTS_MAX = 100;

/** Domain ohne "www." und klein - so vergleichen auch arrival.js und theme.js. */
function djs_bare_host(string $host): string {
    return (string) preg_replace('/^www\./', "", strtolower(trim($host)));
}

/**
 * Domains der anderen Websites des Netzwerks (ohne die eigene, ohne "www."). Websites im Unterverzeichnis
 * derselben Domain sind "innen" und fehlen hier. Ohne Multisite leer.
 * Filter djs_network_hosts: weitere eigene Domains, etwa Sprach-Subdomains.
 *
 * @return list<string>
 */
function djs_network_hosts(): array {
    static $hosts = null;
    if ($hosts === null) {
        $found = [];
        if (is_multisite()) {
            foreach (get_sites(["number" => DJS_NETWORK_HOSTS_MAX + 1, "archived" => 0, "spam" => 0, "deleted" => 0, "orderby" => "id"]) as $site) {
                $found[] = (string) $site->domain;
            }
        }
        $hosts = djs_network_hosts_clean((array) apply_filters("djs_network_hosts", $found), (string) wp_parse_url(home_url(), PHP_URL_HOST));
    }
    return $hosts;
}

/**
 * Liste der Domains saeubern: nur gueltige Hostnamen, ohne "www.", ohne Doppelte, ohne die eigene.
 *
 * @param array<mixed> $hosts
 * @return list<string>
 */
function djs_network_hosts_clean(array $hosts, string $own): array {
    $clean = [];
    foreach ($hosts as $host) {
        $host = is_string($host) ? djs_bare_host($host) : "";
        if ($host !== "" && $host !== djs_bare_host($own) && preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $host)) {
            $clean[$host] = true;
        }
    }
    return array_slice(array_keys($clean), 0, DJS_NETWORK_HOSTS_MAX);
}

/** Ist der weiche Uebergang zwischen den Seiten der Website eingeschaltet? */
function djs_soft_pages_enabled(): bool {
    return (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("page_soft_transition");
}

/**
 * Das Inline-Skript am Anfang des <body> (header.php), wenn Ladeblende oder weicher Uebergang an sind.
 * data-arrival: daran findet theme.js die Schwesterseiten wieder.
 */
function djs_page_arrival_script(): void {
    $fader = (bool) DJS_Wallstreet_Pro_Theme_Setup::instance()->get("page_fader_enabled");
    $soft  = djs_soft_pages_enabled();
    $code  = $fader || $soft ? djs_inline_script("arrival") : "";
    if ($code === "") {
        return;
    }
    echo '<script data-arrival data-fader="' . ($fader ? "1" : "0") . '" data-soft="' . ($soft ? "1" : "0") . '" data-hosts="' . esc_attr(implode(",", $fader ? djs_network_hosts() : [])) . '">' . $code . "</script>\n";
}
