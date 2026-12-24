/*
 * Symbole der Seitenleiste (functions/widget/widget-icons.php): Auswahl "Symbol" in den Einstellungen der
 * Widget-Gruppe (Block core/widget-group) im Block-Editor der Widgets und im Customizer. Die Wahl steht als
 * Attribut an der Gruppe (Name, Auswahlliste und Texte aus PHP: window.djsWidgetIcons). Leer heisst
 * automatisch - das Symbol passt dann zum Inhalt der Gruppe; darunter eine Vorschau des gewaehlten.
 * Geladen nur, wenn die Stil-Einstellung an ist.
 */
((wp, data) => {
    "use strict";

    if (!wp?.hooks || !wp.compose || !wp.element || !wp.blockEditor || !wp.components || !data?.attribute) return;

    const NAME = "core/widget-group";
    const ATTRIBUTE = data.attribute;
    const el = wp.element.createElement;

    // Der Server meldet das Attribut mit der Blockbeschreibung; fehlt sie, kommt es hier dazu
    wp.hooks.addFilter("blocks.registerBlockType", "djs-wallstreet-pro/widget-icon-attribute", (settings, name) => {
        if (name !== NAME || settings.attributes?.[ATTRIBUTE]) return settings;
        return { ...settings, attributes: { ...settings.attributes, [ATTRIBUTE]: { type: "string", default: "" } } };
    });

    const preview = (value) =>
        el(
            "span",
            {
                "aria-hidden": "true",
                style: { display: "inline-block", marginTop: "12px", fontFamily: '"Material Icons"', fontSize: "28px", lineHeight: 1, fontFeatureSettings: '"liga"' },
            },
            value
        );

    const withIcon = wp.compose.createHigherOrderComponent(
        (BlockEdit) => (props) => {
            if (props.name !== NAME) return el(BlockEdit, props);
            const value = props.attributes[ATTRIBUTE] || "";
            return el(
                wp.element.Fragment,
                null,
                el(BlockEdit, props),
                el(
                    wp.blockEditor.InspectorControls,
                    null,
                    el(
                        wp.components.PanelBody,
                        { title: data.panel, initialOpen: true },
                        el(wp.components.SelectControl, {
                            label: data.panel,
                            hideLabelFromVision: true,
                            value,
                            options: data.options,
                            help: data.help,
                            onChange: (next) => props.setAttributes({ [ATTRIBUTE]: next }),
                            __nextHasNoMarginBottom: true,
                            __next40pxDefaultSize: true,
                        }),
                        value && value !== data.none ? preview(value) : null
                    )
                )
            );
        },
        "withDjsWidgetIcon"
    );

    wp.hooks.addFilter("editor.BlockEdit", "djs-wallstreet-pro/widget-icon-control", withIcon);
})(window.wp, window.djsWidgetIcons);
