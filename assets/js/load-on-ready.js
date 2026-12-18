/*
 * DJS-Wallstreet-Pro - load-on-ready.js
 * Steht als Inline-Skript unmittelbar vor dem Skript eines Plugins, das erst mit window.load
 * startet, obwohl es nur die Seite braucht (functions/scripts/load_on_ready.php). Den
 * load-Hoerer, den jenes Skript beim Ausfuehren anmeldet, ruft der Browser dann schon mit
 * DOMContentLoaded auf - Skripte mit defer sind da gelaufen.
 * Gilt nur fuer dieses eine Skript: Das Inline-Skript dahinter ruft window.djsLoadOnReadyEnd()
 * und stellt das gewohnte addEventListener wieder her. Als Inline-Skript ohne diesen Kopf
 * ausgeliefert (Build ohne Kommentare).
 */
(function (w, d) {
    "use strict";
    var add = w.addEventListener;
    var call = function (listener, event) {
        if (typeof listener === "function") listener.call(w, event);
        else if (listener && typeof listener.handleEvent === "function") listener.handleEvent(event);
    };
    var redirect = function (type, listener) {
        if (type !== "load" || this !== w || !listener) return add.apply(this, arguments);
        if (d.readyState === "loading") {
            d.addEventListener("DOMContentLoaded", function (event) {
                call(listener, event);
            }, { once: true });
        } else {
            // Erst nach DOMContentLoaded ausgefuehrt (async): gleich danach starten
            w.setTimeout(function () {
                call(listener, new Event("load"));
            }, 0);
        }
    };
    w.addEventListener = redirect;
    w.djsLoadOnReadyEnd = function () {
        if (w.addEventListener === redirect) w.addEventListener = add;
        w.djsLoadOnReadyEnd = undefined;
    };
})(window, document);
