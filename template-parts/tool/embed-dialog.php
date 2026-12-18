<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : embed-dialog.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Fenster "Einbetten" unter einem Tool (functions/theme/tool_embed.php): Code fuer einen Rahmen, der
 * das Tool auf einer anderen Website zeigt. Ausgegeben einmal je Seite am Ende (djs_tool_embed_button
 * meldet es an), geoeffnet von den Knoepfen mit data-dialog-open="tool-embed-dialog".
 * tools.js (initToolEmbed) setzt den Code zusammen - je Oeffnen mit neuem secret, damit zwei
 * Einbettungen auf einer Seite sich nicht in die Quere kommen - und fragt beim Server, wo er
 * Einbettungen zulaesst (X-Frame-Options, Content-Security-Policy). Farbschema waehlbar mit den
 * Reitern der Uebersicht (.tool-hub__tab). Aufbau wie das Fenster "Als App nutzen" (app.php).
 * $args: tool (ID des Tools)
 */
defined("ABSPATH") || exit;

$tool_id = (int) ($args["tool"] ?? get_the_ID());
$modes   = [
    "auto"  => ["contrast", __("System", "djs-wallstreet-pro")],
    "light" => ["light_mode", __("Light", "djs-wallstreet-pro")],
    "dark"  => ["dark_mode", __("Dark", "djs-wallstreet-pro")],
];
$default = djs_color_mode();
?>
<dialog id="tool-embed-dialog" class="modal glass-dialog tool-embed-dialog" aria-labelledby="tool-embed-dialog-title"
    data-embed-url="<?php echo esc_url(djs_tool_embed_url($tool_id)); ?>"
    data-embed-title="<?php echo esc_attr(wp_strip_all_tags(get_the_title($tool_id)) . " – " . get_bloginfo("name")); ?>"
    data-embed-height="<?php echo (int) DJS_Tool_Embed::HEIGHT; ?>">
    <div class="modal-box glass-dialog__box">
        <div class="glass-dialog__bar">
            <h2 class="glass-dialog__title" id="tool-embed-dialog-title"><?php esc_html_e("Embed on your website", "djs-wallstreet-pro"); ?></h2>
            <form method="dialog" class="glass-dialog__close">
                <button aria-label="<?php esc_attr_e("Close", "djs-wallstreet-pro"); ?>"><span class="material-icons" aria-hidden="true">close</span></button>
            </form>
        </div>
        <div class="glass-dialog__body">
            <p><?php esc_html_e("Copy this code into the HTML of your page. The tool appears in a frame that grows with its content and links back here.", "djs-wallstreet-pro"); ?></p>

            <h3 class="tool-app__head" id="tool-embed-scheme-label"><?php esc_html_e("Color scheme", "djs-wallstreet-pro"); ?></h3>
            <div class="tool-hub__tabs tool-embed__schemes" role="group" aria-labelledby="tool-embed-scheme-label" data-embed-schemes>
                <?php foreach ($modes as $mode => [$icon, $label]) { ?>
                    <button type="button" class="tool-hub__tab tool-hub__chip" data-embed-scheme="<?php echo esc_attr($mode); ?>" aria-pressed="<?php echo $mode === $default ? "true" : "false"; ?>">
                        <span class="material-icons" aria-hidden="true"><?php echo esc_html($icon); ?></span><span><?php echo esc_html($label); ?></span>
                    </button>
                <?php } ?>
            </div>

            <h3 class="tool-app__head"><label for="tool-embed-code"><?php esc_html_e("HTML code", "djs-wallstreet-pro"); ?></label></h3>
            <textarea id="tool-embed-code" class="tool-embed__code" rows="7" readonly spellcheck="false" autocomplete="off" data-embed-code></textarea>

            <p class="tool-app__note tool-embed__note" role="status" aria-live="polite" data-embed-note hidden
                data-none="<?php esc_attr_e("This website does not allow embedding its pages at the moment.", "djs-wallstreet-pro"); ?>"
                data-self="<?php esc_attr_e("At the moment, this website only allows embedding on its own pages.", "djs-wallstreet-pro"); ?>"
                <?php /* translators: %s: list of website addresses, e.g. "example.org, example.com" */ ?>
                data-list="<?php esc_attr_e("At the moment, embedding only works on these websites: %s", "djs-wallstreet-pro"); ?>">
                <span class="material-icons" aria-hidden="true">info_outline</span><span data-embed-note-text></span>
            </p>
        </div>
        <div class="glass-dialog__foot">
            <a class="btn btn-primary" href="<?php echo esc_url(djs_tool_embed_url($tool_id, $default)); ?>" target="_blank" rel="noopener" data-embed-preview>
                <span class="material-icons" aria-hidden="true">open_in_new</span><span><?php esc_html_e("Preview", "djs-wallstreet-pro"); ?></span>
            </a>
            <button type="button" class="btn btn-primary" data-embed-copy data-copied="<?php esc_attr_e("Code copied", "djs-wallstreet-pro"); ?>">
                <span class="material-icons" aria-hidden="true">content_copy</span><span data-embed-label><?php esc_html_e("Copy code", "djs-wallstreet-pro"); ?></span>
            </button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button tabindex="-1"><?php esc_html_e("Close", "djs-wallstreet-pro"); ?></button>
    </form>
</dialog>
