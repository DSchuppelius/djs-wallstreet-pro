/*
 * Knopf "Theme Shortcode" im klassischen Editor (TinyMCE 4). Das Fenster kommt aus WordPress
 * (admin-ajax.php, siehe shortcode_popup.php) - die Adresse steht in den Einstellungen des Editors.
 */
(function () {
    tinymce.create("tinymce.plugins.wpex_shortcodesPlugin", {
        init: function (ed, url) {
            var title = ed.getParam("djs_shortcode_title", "Insert Shortcode");

            ed.addCommand("mcetheme_shortcodes_shortcodes", function () {
                var dialog = ed.getParam("djs_shortcode_dialog", "");
                if (!dialog) return;
                // Der Block-Editor (Classic-Block) isoliert seine Seite (Document-Isolation-Policy,
                // WordPress 7.1). Das Fenster muss dieselbe Vorgabe tragen, sonst gilt es dem
                // Browser als fremd und kommt nicht an den Editor heran.
                if (window.crossOriginIsolated) dialog += "&isolated=1";
                var view = tinymce.DOM.getViewPort();
                ed.windowManager.open(
                    {
                        title: title,
                        file: dialog,
                        width: Math.min(600, view.w - 40),
                        height: Math.min(700, view.h - 120),
                        inline: 1,
                    },
                    {
                        plugin_url: url,
                    },
                );
            });

            ed.addButton("theme_shortcodes", { title: title, cmd: "mcetheme_shortcodes_shortcodes", image: url + "/images/add1.png" });
        },

        getInfo: function () {
            return {
                longname: "Insert Shortcode",
                author: "Daniel Jörg Schuppelius",
                authorurl: "https://schuppelius.org",
                infourl: "https://schuppelius.org",
                version: tinymce.majorVersion + "." + tinymce.minorVersion,
            };
        },
    });

    // Der erste Name muss dem Knopf und dem Eintrag in mce_external_plugins entsprechen
    tinymce.PluginManager.add("theme_shortcodes", tinymce.plugins.wpex_shortcodesPlugin);
})();
