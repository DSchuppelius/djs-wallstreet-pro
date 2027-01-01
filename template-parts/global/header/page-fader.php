<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : page-fader.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ladeblende (Customizer "Ladeanimation"). Sie erscheint nur, wenn jemand von aussen kommt oder
 * zwischen den Websites des Netzwerks wechselt - das entscheidet das Inline-Skript davor
 * (functions/theme/page_arrival.php, assets/js/arrival.js). Ohne JavaScript bleibt sie
 * unsichtbar (Klasse .js wird erst per Skript gesetzt), statt die Seite zu verdecken.
 * Der leuchtende Rahmen (SVG) zeigt den Ladefortschritt, theme.js setzt --p.
 * inert: Der Logo-Link in der Blende ist nie per Tastatur erreichbar und fuer Vorleser nicht da -
 * auch nicht, solange die Blende noch durchsichtig auf ihren Auftritt wartet (layout.css blendet
 * nur ueber die Deckkraft ein, damit das auf der Grafikkarte laeuft).
 * Logo: das eigene der Ladeblende (Customizer > Globale Einstellungen > Ladeblende, je Farbschema
 * moeglich), ohne eigenes der Kopf der Seite wie im Header (Logo oder Titel).
 */
defined("ABSPATH") || exit;

$fader_logo = djs_fader_logo_markup();

?>
<div id="page_fader" class="page-fader" aria-hidden="true" inert>
    <div class="page-fader__card <?php row_frame_border(""); ?>">
        <svg class="page-fader__frame" focusable="false">
            <rect class="page-fader__track" width="100%" height="100%" rx="8" pathLength="100" />
            <rect class="page-fader__progress" width="100%" height="100%" rx="8" pathLength="100" />
            <rect class="page-fader__glint" width="100%" height="100%" rx="8" pathLength="100" />
        </svg>
        <?php if ($fader_logo !== "") { ?>
            <div class="site-logo-area with-Logo no-Text page-fader__logo">
                <span class="site-logo"><?php echo $fader_logo; ?></span>
            </div>
        <?php } else {
            get_template_part("template-parts/global/header/navbar", "logo");
        } ?>
        <p class="page-fader__text"><?php esc_html_e("Loading content...", "djs-wallstreet-pro"); ?></p>
    </div>
</div>
