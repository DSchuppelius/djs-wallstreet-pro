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
 *   data-soft="1"   soft-pages: innen blendet der Inhalt weich ein. Wie dicht der Schleier auf der Seite davor
 *                   beim Verlassen schon war, hat theme.js im Speicher des Tabs hinterlegt ("Zeit:Deckkraft",
 *                   sessionStorage djsSoft) - von dort loest er sich auf (--soft-page-reached, die Grenzen setzt
 *                   layout.css). Safari haelt die alte Seite beim Seitenwechsel an: Dort kam er nicht weit.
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
        if (kind === "inside") {
            var reached = 0;
            try {
                var left = String(sessionStorage.getItem("djsSoft") || "").split(":");
                sessionStorage.removeItem("djsSoft");
                if (+left[0] && Date.now() - left[0] < 10000) reached = Math.min(1, Math.max(0, parseFloat(left[1]) || 0));
            } catch (e) {}
            root.style.setProperty("--soft-page-reached", String(reached));
        }
    }
    root.classList.add.apply(root.classList, classes);
})(document.documentElement);
