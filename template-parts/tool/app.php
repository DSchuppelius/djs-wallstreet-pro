<?php
/*
 * Created on   : Fri Dec 11 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : app.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Fenster "Als App nutzen" (Web-App des Post-Types-Plugins ab 1.25.0): installieren und offline
 * speichern. Ausgegeben einmal je Seite am Ende (djs_tool_app_button meldet es an), geoeffnet von
 * den Knoepfen mit data-dialog-open="tool-app-dialog". Alles darin schaltet tools.js (initToolApp)
 * nach dem Zustand von window.djsApp: Installieren nur, wenn der Browser es anbietet, der Hinweis
 * fuer iPhone und iPad nur dort, die Anzahl gespeicherter Seiten nur bei eingeschaltetem Speichern.
 * Aufbau wie der Hinweis eines Tools: Glasfenster mit Titelzeile, Text und Fusszeile (layout.css, .glass-dialog).
 */
defined("ABSPATH") || exit;
?>
<dialog id="tool-app-dialog" class="modal glass-dialog tool-app-dialog" aria-labelledby="tool-app-dialog-title" data-tool-app-dialog>
    <div class="modal-box glass-dialog__box">
        <div class="glass-dialog__bar">
            <h2 class="glass-dialog__title" id="tool-app-dialog-title"><?php esc_html_e("Use as an app", "djs-wallstreet-pro"); ?></h2>
            <form method="dialog" class="glass-dialog__close">
                <button aria-label="<?php esc_attr_e("Close", "djs-wallstreet-pro"); ?>"><span class="material-icons" aria-hidden="true">close</span></button>
            </form>
        </div>
        <div class="glass-dialog__body">
            <p><?php esc_html_e("Install the website like an app: it opens without the browser bar, straight into the toolbox.", "djs-wallstreet-pro"); ?></p>
            <p class="tool-app__note" data-app-show="standalone" hidden><span class="material-icons" aria-hidden="true">check_circle</span><span><?php esc_html_e("You are using the app right now.", "djs-wallstreet-pro"); ?></span></p>
            <p class="tool-app__note" data-app-show="ios" hidden><span class="material-icons" aria-hidden="true">ios_share</span><span><?php esc_html_e("On iPhone and iPad: tap \"Share\", then \"Add to Home Screen\".", "djs-wallstreet-pro"); ?></span></p>
            <p class="tool-app__note" data-app-show="other" hidden><span class="material-icons" aria-hidden="true">info_outline</span><span><?php esc_html_e("No button to install? Then the menu of your browser offers it (\"Install app\" or \"Add to home screen\") - if the browser supports apps.", "djs-wallstreet-pro"); ?></span></p>

            <h3 class="tool-app__head"><?php esc_html_e("Without a network", "djs-wallstreet-pro"); ?></h3>
            <p><?php esc_html_e("\"Save offline\" keeps the start page of the toolbox, your remembered tools and every page you open afterwards on this device, so they also work without a network. Nothing is sent to us; switching it off deletes the saved pages again.", "djs-wallstreet-pro"); ?></p>
            <p class="tool-app__status" role="status" aria-live="polite" data-app-status
                <?php /* translators: %s: number of saved pages */ ?>
                data-one="<?php esc_attr_e("%s page saved on this device", "djs-wallstreet-pro"); ?>"
                <?php /* translators: %s: number of saved pages */ ?>
                data-many="<?php esc_attr_e("%s pages saved on this device", "djs-wallstreet-pro"); ?>"
                data-busy="<?php esc_attr_e("Saving …", "djs-wallstreet-pro"); ?>"
                data-failed="<?php esc_attr_e("Saving is not possible right now. Please try again with a network.", "djs-wallstreet-pro"); ?>"
                data-blocked="<?php esc_attr_e("This website does not allow saving pages on this device at the moment.", "djs-wallstreet-pro"); ?>"></p>
        </div>
        <div class="glass-dialog__foot">
            <button type="button" class="btn btn-primary" data-app-install hidden>
                <span class="material-icons" aria-hidden="true">install_mobile</span><span><?php esc_html_e("Install app", "djs-wallstreet-pro"); ?></span>
            </button>
            <button type="button" class="btn btn-primary" data-app-offline
                data-label-on="<?php esc_attr_e("Delete saved pages", "djs-wallstreet-pro"); ?>" data-label-off="<?php esc_attr_e("Save offline", "djs-wallstreet-pro"); ?>">
                <span class="material-icons" aria-hidden="true">download_for_offline</span><span data-app-label><?php esc_html_e("Save offline", "djs-wallstreet-pro"); ?></span>
            </button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button tabindex="-1"><?php esc_html_e("Close", "djs-wallstreet-pro"); ?></button>
    </form>
</dialog>
