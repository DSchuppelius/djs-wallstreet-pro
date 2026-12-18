/*
 * DJS-Wallstreet-Pro - cookie-notice-instant.js
 * Cookie-Hinweis des GDPR Framework (Bibliothek cookieconsent 3), vom Theme eingerichtet, bevor das
 * Plugin ihn anlegt. Steht als Inline-Skript vor dem Skript des Plugins, nach load-on-ready.js:
 * Dieser Hoerer ist vor dem des Plugins angemeldet und laeuft deshalb zuerst - die Bibliothek
 * (defer) ist dann geladen. Davor setzt load_on_ready.php die Texte (window.djsCookieNotice).
 *
 * Ohne Einblenden: Die Bibliothek legt den Hinweis mit Deckkraft 0 an (cc-invisible) und blendet
 * ihn ueber 1 s ein. Text, der unsichtbar gezeichnet wurde, zaehlt Chrome erst beim naechsten echten
 * Neuzeichnen als sichtbar - der Hinweis stand als groesstes Element so fast drei Sekunden zu spaet
 * in der Messung (mobil 9,3-9,7 statt 6,6 s, Dezember 2026). Ohne hasTransition nimmt die
 * Bibliothek ihren Weg fuer Browser ohne Uebergaenge: gleich sichtbar anlegen, beim Schliessen
 * gleich ausblenden.
 *
 * Echte Knoepfe: Die Bibliothek baut "Akzeptieren", "Ablehnen" und das Schliessen-Kreuz als <a> bzw.
 * <span> mit role=button und hoert nur auf Klicks - Enter und Leertaste taten nichts, per Tastatur
 * liess sich der Hinweis weder annehmen noch ablehnen noch schliessen (live geprueft Dezember 2026).
 * Dazu trugen sie englische Namen ("deny cookies"), die die sichtbare Beschriftung verdeckten
 * (WCAG 2.5.3). Das Theme gibt der Bibliothek eigene Vorlagen mit <button> (Optionen elements,
 * window, revokeBtn) und macht das Kreuz in den Layouts des Plugins zum <button>. Klassen und
 * Aufbau bleiben: Die Bibliothek erkennt ihre Knoepfe an der Klasse des angeklickten Elements, das
 * Plugin und das Theme (Zustimmung melden, Aussehen) ebenso.
 */
(function (w, d) {
    "use strict";
    var text = w.djsCookieNotice || {};
    var attr = function (s) {
        return String(s).replace(/&/g, "&amp;").replace(/"/g, "&quot;").replace(/</g, "&lt;");
    };
    var close = attr(text.close || "Close");
    var button = function (cls, inner, label) {
        return '<button type="button" class="' + cls + '"' + (label ? ' aria-label="' + label + '"' : "") + ">" + inner + "</button>";
    };
    // Der Link fuehrt zur Datenschutzerklaerung: ein Link, kein Knopf - sein Name ist sein Text
    var link = '<a class="cc-link" href="{{href}}" rel="noopener noreferrer nofollow" target="{{target}}">{{link}}</a>';
    var elements = {
        dismiss: button("cc-btn cc-dismiss", "{{dismiss}}"),
        allow: button("cc-btn cc-allow", "{{allow}}"),
        deny: button("cc-btn cc-deny", "{{deny}}"),
        link: link,
        messagelink: '<span id="cookieconsent:desc" class="cc-message">{{message}} ' + link + "</span>",
        close: button("cc-close", "{{close}}", close)
    };
    // Kreuz des Plugins: <span role=button class="gdpr-close"><span class="... cc-close">X</span></span>.
    // Das aeussere bleibt die Huelle (ohne Rolle), das innere wird der Knopf; sonst bleibt das Layout.
    var crossButton = function (layout) {
        return String(layout)
            .replace(/<span\b[^>]*\bclass="gdpr-close"[^>]*>/g, '<span class="gdpr-close">')
            .replace(/<span\b[^>]*?(\sclass="[^"]*\bcc-close\b[^"]*")[^>]*>([\s\S]*?)<\/span>/g, '<button type="button"$1 aria-label="' + close + '">$2</button>');
    };
    var adapt = function (options) {
        if (!options || typeof options !== "object") {
            return;
        }
        options.elements = Object.assign({}, options.elements, elements);
        options.window = '<div role="dialog" aria-live="polite" aria-label="' + attr(text.label || "Cookie notice") + '" aria-describedby="cookieconsent:desc" class="cc-window {{classes}}"><!--googleoff: all-->{{children}}<!--googleon: all--></div>';
        options.revokeBtn = button("cc-revoke {{classes}}", "{{policy}}");
        var layouts = options.layouts;
        if (layouts && typeof layouts === "object") {
            Object.keys(layouts).forEach(function (name) {
                layouts[name] = crossButton(layouts[name]);
            });
        }
    };
    var instant = function () {
        var cc = w.cookieconsent;
        if (!cc) {
            return;
        }
        cc.hasTransition = false;
        var initialise = cc.initialise;
        if (typeof initialise === "function" && !initialise.djs) {
            cc.initialise = function (options) {
                adapt(options);
                return initialise.apply(this, arguments);
            };
            cc.initialise.djs = true;
        }
    };
    if (d.readyState === "loading") d.addEventListener("DOMContentLoaded", instant, { once: true });
    else instant();
})(window, document);
