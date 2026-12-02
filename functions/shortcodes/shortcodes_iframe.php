<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : shortcodes_iframe.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
// Das Verzeichnis von WordPress: von hier aus nach oben, bis wp-load.php gefunden ist.
function djs_find_wp_load(string $directory): string {
    for ($i = 0; $i < 12; $i++) {
        if (is_file($directory . "/wp-load.php")) {
            return $directory . "/wp-load.php";
        }
        $parent = dirname($directory);
        if ($parent === $directory) {
            break;
        }
        $directory = $parent;
    }
    return "";
}
if (!defined("ABSPATH")) {
    $wp_load = djs_find_wp_load(__DIR__);
    if ($wp_load === "") {
        http_response_code(500);
        exit;
    }
    include_once $wp_load;
}

// Diese Datei ist direkt ueber ihre URL aufrufbar und bootet dabei WordPress komplett.
// Ohne Rechtepruefung konnte das jeder ausloesen. Der Dialog dient dem Einfuegen von
// Shortcodes im Editor - dafuer reicht edit_posts.
if (!function_exists("current_user_can") || !current_user_can("edit_posts")) {
    if (function_exists("wp_die")) {
        wp_die(esc_html__("You are not allowed to access this page.", "djs-wallstreet-pro"), "", ["response" => 403]);
    }
    header("HTTP/1.1 403 Forbidden");
    exit;
}
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <title><?php esc_html_e("Insert Shortcode", "djs-wallstreet-pro"); ?></title>
    <script type="text/javascript" src="<?php echo THEME_ASSETS_PATH_URI;?>/jquery/1.6.1/jquery.js"></script>
    <script language="javascript" type="text/javascript"
        src="<?php echo esc_url(home_url()); ?>/wp-includes/js/tinymce/tiny_mce_popup.js"></script>
    <style type="text/css"
        src="<?php echo esc_url(home_url()); ?>/wp-includes/js/tinymce/themes/advanced/skins/wp_theme/dialog.css">
    </style>
    <link rel="stylesheet" href="css/shortcode_tinymce.css" />
    <script>
    jQuery(document).ready(function($) {
        //select shortcode
        $("#shortcode-select").change(function ramboselect() {
                var shortcodeSelectVal = "";
                var shortcodeSelectText = "";
                $("#shortcode-select option:selected").each(function ramboselect() {
                    shortcodeSelectVal += $(this).val();
                    shortcodeSelectText += $(this).text();
                });

                if (shortcodeSelectVal != 'default') {
                    $('#selected-shortcode').load('types/' + shortcodeSelectVal + '.php',
                        function ramboselect() {
                            $('.shortcode-editor-title').text(shortcodeSelectText + ' Editor');
                        });
                } else {
                    $('#selected-shortcode').text('Select Your Shortcode Above To Get Started').addClass(
                        'padding-bottom');
                    $('.shortcode-editor-title').text('Shortcode Editor');
                }
            })
            .trigger('change');
    });
    </script>
</head>

<body>
    <div id="wpex-shortcodes-popup">
        <h2 id="shortcode-selector-title"><?php esc_html_e("Shortcode Selector", "djs-wallstreet-pro"); ?></h2>
        <div id="select-shortcode">
            <div id="select-shortcode-inner">
                <form action="/" method="get" accept-charset="utf-8">
                    <div>
                        <select name="shortcode-select" id="shortcode-select" size="1">
                            <option value="default" selected="selected">
                                <?php esc_html_e("Shortcodes", "djs-wallstreet-pro"); ?></option>
                            <option value="column"><?php esc_html_e("column", "djs-wallstreet-pro"); ?></option>
                            <option value="tabs"><?php esc_html_e("Tabs", "djs-wallstreet-pro"); ?></option>
                            <option value="accordion"><?php esc_html_e("Accordion", "djs-wallstreet-pro"); ?></option>
                            <option value="alert"><?php esc_html_e("Alert", "djs-wallstreet-pro"); ?></option>
                            <option value="drop"><?php esc_html_e("Drop-Caps", "djs-wallstreet-pro"); ?></option>
                            <option value="button"><?php esc_html_e("Button", "djs-wallstreet-pro"); ?></option>
                            <option value="heading"><?php esc_html_e("Heading", "djs-wallstreet-pro"); ?></option>
                            <option value="tooltip"><?php esc_html_e("Tool Tip", "djs-wallstreet-pro"); ?></option>
                            <option value="list"><?php esc_html_e("List", "djs-wallstreet-pro"); ?></option>
                            <?php // Eintrag ergaenzt: types/gridsystemlayout.php existiert und wird per
                                    // jQuery nachgeladen, war ueber das Auswahlmenue aber nicht erreichbar.
                                    // Der Shortcode [gridsystemlayout] selbst ist regulaer registriert. ?>
                            <option value="gridsystemlayout"><?php esc_html_e("Grid system layout", "djs-wallstreet-pro"); ?></option>
                        </select>
                    </div>
                </form>
            </div>
            <!-- /select-shortcode-inner -->
        </div>
        <!-- /select-shortcode-wrap -->
        <h2 class="shortcode-editor-title"></h2>
        <div id="shortcode-editor">
            <div id="shortcode-editor-inner" class="clearfix">
                <div id="selected-shortcode"> </div>
            </div>
        </div>
    </div>
</body>

</html>