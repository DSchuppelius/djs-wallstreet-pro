/*
 * Customizer: Textfeld mit dem kleinen Editor von WordPress (fett, kursiv, Listen, Link).
 * Gehoert zu DJS_Editor_Customize_Control (functions/customizer/customizer-controls.php).
 * Ohne den Editor bleibt das Textfeld, wie es ist - es nimmt dann HTML an.
 */
(function (api) {
    "use strict";
    if (!api || !api.controlConstructor) return;

    api.controlConstructor.djs_editor = api.Control.extend({
        ready: function () {
            var control = this;
            var textarea = control.container.find("textarea.djs-customize-editor")[0];
            var started = false;
            if (!textarea || !window.wp || !wp.editor || typeof wp.editor.initialize !== "function") return;

            function start() {
                if (started) return;
                started = true;
                wp.editor.initialize(textarea.id, {
                    tinymce: {
                        wpautop: true,
                        toolbar1: "bold,italic,bullist,numlist,link,unlink,undo,redo",
                        toolbar2: "",
                        setup: function (editor) {
                            // Jede Aenderung ins Textfeld und von dort in die Einstellung - die Vorschau zieht nach
                            editor.on("change keyup input ExecCommand Undo Redo", function () {
                                editor.save();
                                control.setting.set(textarea.value);
                            });
                        }
                    },
                    quicktags: true,
                    mediaButtons: false
                });
            }

            // Erst beim Oeffnen des Bereichs: In einem verborgenen Bereich misst der Editor seine Groesse falsch
            api.section(control.section(), function (section) {
                if (section.expanded()) start();
                section.expanded.bind(function (expanded) {
                    if (expanded) start();
                });
            });
        }
    });
})(window.wp && wp.customize);
