/*
 * Created on   : Thu Dec 31 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : arrival.js
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Woher kommt der Besucher? Laeuft inline vor dem ersten Zeichnen (functions/theme/page_arrival.php) und setzt
 * am <html> genau eine der Klassen
 *   arrive-inside   von einer Seite dieser Website (gleicher Ursprung), auch Neuladen und Vor/Zurueck
 *   arrive-switch   von einer Schwesterseite des Netzwerks (data-hosts am Skript, ohne "www.")
 *   arrive-entry    von aussen oder ohne Herkunft (Adresszeile, Lesezeichen, Suchmaschine)
 * Danach richten sich Ladeblende und weicher Seitenuebergang (layout.css, theme.js):
 *   data-fader="1"  has-page-fader; innen bleibt die Blende aus (fader-off), beim Wechsel der Website steht sie
 *                   sofort (fader-continue) - sie hat auf der Seite davor schon mit dem Klick begonnen
 *   data-soft="1"   soft-pages: innen blendet der Inhalt der neuen Seite kurz ein (nur CSS, layout.css)
 * Die Herkunft nennt der Browser (document.referrer); wer sie nicht sendet, kommt "von aussen". Kein Cookie,
 * nichts verlaesst den Browser.
 */
(function (root) {
    var script = document.currentScript;
    var data = function (name) {
        return (script && script.getAttribute("data-" + name)) || "";
    };
    var bare = function (host) {
        return String(host).toLowerCase().replace(/^www\./, "");
    };
    var from = null;
    try {
        from = document.referrer ? new URL(document.referrer) : null;
    } catch (e) {}
    var entry = window.performance && performance.getEntriesByType ? performance.getEntriesByType("navigation")[0] : null;
    var again = !!entry && (entry.type === "reload" || entry.type === "back_forward");
    var hosts = data("hosts").split(",");
    var kind = again || (from && from.origin === location.origin) ? "inside" : from && hosts.indexOf(bare(from.hostname)) > -1 ? "switch" : "entry";
    var classes = ["js", "arrive-" + kind];
    if (data("fader") === "1") {
        classes.push("has-page-fader");
        if (kind === "inside") classes.push("fader-off");
        if (kind === "switch") classes.push("fader-continue");
    }
    if (data("soft") === "1") {
        classes.push("soft-pages");
    }
    root.classList.add.apply(root.classList, classes);
})(document.documentElement);
