/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : tool-embed.js
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Einbettung eines Tools (template-parts/tool/embed.php): meldet der Seite, die den Rahmen zeigt,
 * die Hoehe des Tools und oeffnet Links ausserhalb des Rahmens. Laeuft inline am Ende der Seite.
 *
 * Hoehe: Nachricht {message: "height", value, secret} an die Seite darueber - so, wie wp-embed.js
 * von WordPress sie liest (oEmbed: WordPress-Seiten, die nur die Adresse einfuegen), und so, wie das
 * Skript im Code zum Einbetten sie liest (tools.js, embedKit.snippet). Das secret steht im Anker der
 * Adresse (#?secret=...): Daran erkennt die Seite darueber ihren Rahmen. Gemessen wird der Rahmen der
 * Kachel, nicht body - body ist mindestens so hoch wie das Fenster, der Rahmen koennte so nur
 * wachsen. Neu gemeldet wird, sobald sich seine Groesse aendert (Ergebnisse, aufgeklappte Teile,
 * Schriften, andere Breite) und wenn WordPress darueber fragt ("ready").
 *
 * Links: in einem neuen Fenster. In einem Rahmen ohne eigene Rechte (oEmbed von WordPress:
 * sandbox="allow-scripts", Herkunft "null") darf die Einbettung kein Fenster oeffnen - sie bittet
 * dann die Seite darueber ({message: "link"}), die den Link oeffnet, wenn er zur selben Website fuehrt.
 */
(function (win, doc) {
    "use strict";

    if (win.parent === win) return;

    const frame = doc.querySelector("[data-embed-frame]") || doc.body;
    const secret = () => (/secret=([A-Za-z0-9]+)/.exec(win.location.hash) || [])[1] || "";
    const send = (message, value) => {
        win.parent.postMessage({ message: message, value: value, secret: secret() }, "*");
    };

    let last = 0;
    const report = (again) => {
        const height = Math.ceil(frame.getBoundingClientRect().height);
        if (height > 0 && (again === true || height !== last)) {
            last = height;
            send("height", height);
        }
    };

    if ("ResizeObserver" in win) new ResizeObserver(() => report()).observe(frame);
    win.addEventListener("load", () => report(true));
    win.addEventListener("resize", () => report());
    // wp-embed.js haengt das secret erst nach dem Laden an, wenn es noch fehlt
    win.addEventListener("hashchange", () => report(true));
    win.addEventListener("message", (event) => {
        const data = event.data;
        if (event.source === win.parent && data && data.message === "ready" && data.secret === secret()) report(true);
    });
    report(true);

    // Links: neues Fenster, im Rahmen ohne eigene Rechte ueber die Seite darueber
    const sandboxed = win.origin === "null";
    doc.addEventListener("click", (event) => {
        const link = event.target instanceof Element ? event.target.closest("a[href]") : null;
        if (!link || event.defaultPrevented || !/^https?:$/.test(link.protocol)) return;
        // Sprungmarken in der Einbettung selbst bleiben im Rahmen
        if (link.hash && link.href.split("#")[0] === win.location.href.split("#")[0]) return;
        if (sandboxed) {
            if (event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            send("link", link.href);
            return;
        }
        if (!link.target) link.target = "_blank";
        link.relList.add("noopener");
    });
})(window, document);
