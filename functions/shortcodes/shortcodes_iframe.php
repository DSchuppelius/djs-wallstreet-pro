<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : shortcodes_iframe.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Inhalt des Fensters "Theme Shortcode" (eigenes Dokument im iframe von TinyMCE). Ausgeliefert
 * von shortcode_popup.php ueber admin-ajax.php - dort stehen Anmeldung, Nonce und Rechtepruefung.
 * jQuery und tiny_mce_popup.js kommen aus WordPress.
 */
defined("ABSPATH") || exit;

$djs_sc_dir   = get_template_directory_uri() . "/functions/shortcodes";
$djs_sc_css   = get_template_directory() . "/functions/shortcodes/css/shortcode_tinymce.css";
$djs_sc_types = djs_shortcode_dialog_types();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php echo esc_attr(get_bloginfo("charset")); ?>">
    <meta name="robots" content="noindex">
    <title><?php esc_html_e("Insert Shortcode", "djs-wallstreet-pro"); ?></title>
    <script src="<?php echo esc_url(includes_url("js/jquery/jquery.min.js")); ?>"></script>
    <script src="<?php echo esc_url(includes_url("js/tinymce/tiny_mce_popup.js")); ?>"></script>
    <link rel="stylesheet" href="<?php echo esc_url($djs_sc_dir . "/css/shortcode_tinymce.css?ver=" . (string) @filemtime($djs_sc_css)); ?>">
    <script>
    jQuery(function($) {
        var formUrl = <?php echo wp_json_encode(djs_shortcode_dialog_url("__type__") . (empty($_GET["isolated"]) ? "" : "&isolated=1")); ?>;
        var idle = <?php echo wp_json_encode(__("Select your shortcode above to get started", "djs-wallstreet-pro")); ?>;
        var failed = <?php echo wp_json_encode(__("The form could not be loaded.", "djs-wallstreet-pro")); ?>;
        var editor = <?php echo wp_json_encode(__("Shortcode Editor", "djs-wallstreet-pro")); ?>;
        $("#shortcode-select").on("change", function() {
            var type = $(this).val();
            var label = $(this).find("option:selected").text().trim();
            var box = $("#selected-shortcode");
            if (type === "default") {
                box.text(idle).addClass("padding-bottom");
                $(".shortcode-editor-title").text(editor);
                return;
            }
            box.removeClass("padding-bottom").load(formUrl.replace("__type__", encodeURIComponent(type)), function(response, status) {
                if (status === "error") {
                    box.text(failed).addClass("padding-bottom");
                }
                $(".shortcode-editor-title").text(label + " – " + editor);
            });
        }).trigger("change");
    });
    </script>
</head>

<body>
    <div id="wpex-shortcodes-popup">
        <h2 id="shortcode-selector-title"><?php esc_html_e("Shortcode Selector", "djs-wallstreet-pro"); ?></h2>
        <div id="select-shortcode">
            <div id="select-shortcode-inner">
                <form action="#" method="get" accept-charset="utf-8" onsubmit="return false">
                    <div>
                        <select name="shortcode-select" id="shortcode-select" size="1" aria-labelledby="shortcode-selector-title">
                            <option value="default" selected="selected"><?php esc_html_e("Shortcodes", "djs-wallstreet-pro"); ?></option>
                            <?php foreach ($djs_sc_types as $djs_sc_type => $djs_sc_label) { ?>
                                <option value="<?php echo esc_attr($djs_sc_type); ?>"><?php echo esc_html($djs_sc_label); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>
        <h2 class="shortcode-editor-title"></h2>
        <div id="shortcode-editor">
            <div id="shortcode-editor-inner" class="clearfix">
                <div id="selected-shortcode"> </div>
            </div>
        </div>
    </div>
</body>

</html>
