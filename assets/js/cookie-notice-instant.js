/*
 * DJS-Wallstreet-Pro - cookie-notice-instant.js
 * Cookie-Hinweis des GDPR Framework (Bibliothek cookieconsent 3) ohne Einblenden: Die Bibliothek
 * legt ihn mit Deckkraft 0 an (cc-invisible) und blendet ihn ueber 1 s ein. Text, der unsichtbar
 * gezeichnet wurde, zaehlt Chrome erst beim naechsten echten Neuzeichnen als sichtbar - der
 * Hinweis stand als groesstes Element so fast drei Sekunden zu spaet in der Messung (mobil 9,3-9,7
 * statt 6,6 s, Dezember 2026). Ohne hasTransition nimmt die Bibliothek ihren Weg fuer Browser ohne
 * Uebergaenge: gleich sichtbar anlegen, beim Schliessen gleich ausblenden.
 * Steht als Inline-Skript vor dem Skript des Plugins, nach load-on-ready.js: Dieser Hoerer ist vor
 * dem des Plugins angemeldet und laeuft deshalb zuerst - die Bibliothek (defer) ist dann geladen.
 */
(function (w, d) {
    "use strict";
    var instant = function () {
        if (w.cookieconsent) w.cookieconsent.hasTransition = false;
    };
    if (d.readyState === "loading") d.addEventListener("DOMContentLoaded", instant, { once: true });
    else instant();
})(window, document);
