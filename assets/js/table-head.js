/*
 * Tabellenkoepfe bleiben beim Scrollen stehen. Geladen, wenn der Inhalt eine Tabelle hat
 * (functions/content/content.php), auf den Rechnern der Toolbox immer: Ihre Ergebnistabellen entstehen erst
 * im Browser (template-parts/tool/single.php).
 *
 * Die erste Kopfzeile ist sticky (plugins.css) - unter der Kopfleiste (--sticky-offset). Das CSS allein
 * reicht nicht:
 *   - Ein Kasten, der rollen kann (Tabellenblock, Ergebniskarte der Rechner), haelt den Kopf in sich fest.
 *     Passt die Tabelle hinein, gibt es nichts zu rollen: Er wird flach (table-flat - overflow: clip, also
 *     kein Scroll-Container) und der Kopf steht unter der Kopfleiste. Ist sie breiter, rollt er weiter
 *     seitlich, und der Kopf steht oben in ihm (--table-head-top: 0); ist sie dazu hoeher als der sichtbare
 *     Platz, wird er so hoch wie dieser (table-box): Der Kopf bleibt im Blick, die seitliche Leiste
 *     erreichbar. Nur Kaesten, die als Block laufen - flex und grid bleiben, wie sie sind.
 *   - Steht der Kopf, traegt die Tabelle data-head-stuck (Schatten, Flaeche fuer durchsichtige Koepfe):
 *     Die Zeile bleibt an ihrem Platz, nur ihre Zellen wandern - liegt eine Zelle tiefer als ihre Zeile,
 *     steht sie.
 * Neue Tabellen (die Rechner zeichnen bei jeder Eingabe neu) werden im naechsten Bild eingerichtet,
 * Groessen beobachtet; gelesen wird je Bild einmal, geschrieben nur, was sich aendert.
 */
(() => {
    "use strict";

    const doc = document;
    const PASSIVE = { passive: true };
    const HAS = window.CSS?.supports?.("selector(:has(a))") ?? false;
    const SCROLLING = /^(auto|scroll|hidden)$/;
    const BLOCK = /^(block|flow-root|list-item)$/;

    /** Erste Kopfzelle - dieselbe Auswahl wie in plugins.css: Zeile im thead, sonst eine erste Zeile nur aus th. */
    const headCell = (table) => {
        if (table.matches(".input, .output")) return null;
        if (table.tHead) return table.querySelector(":scope > thead > tr:first-child > th");
        return HAS ? table.querySelector(":scope > tbody:first-of-type > tr:first-child:not(:has(> td)) > th") : null;
    };

    const tables = new Map(); // Tabelle -> { cell, home }
    const visible = new Set();
    let frame = 0;
    let dirty = true;

    const offset = () => parseFloat(getComputedStyle(doc.documentElement).getPropertyValue("--sticky-offset")) || 0;

    // Kaesten zwischen Tabelle und Seite, die rollen koennten (auch die schon flachen), von innen nach aussen
    const boxesAround = (table) => {
        const boxes = [];
        for (let el = table.parentElement; el && el !== doc.body; el = el.parentElement) {
            const style = getComputedStyle(el);
            if (el.classList.contains("table-flat") || SCROLLING.test(style.overflowX) || SCROLLING.test(style.overflowY)) boxes.push([el, style]);
        }
        return boxes;
    };

    // Flach, was nichts zu rollen hat; der erste Kasten, der rollt, haelt den Kopf (home). Die Bedingungen
    // haengen nur am Kasten - mehrere Tabellen in einem Kasten kommen zum selben Ergebnis.
    const arrange = (table, state) => {
        let home = null;
        let homeStyle = null;
        for (const [box, style] of boxesAround(table)) {
            const ours = box.classList.contains("table-flat") || box.classList.contains("table-box");
            const wide = box.scrollWidth > box.clientWidth + 1;
            const tall = !ours && box.scrollHeight > box.clientHeight + 1;
            if (!wide && !tall && BLOCK.test(style.display)) {
                box.classList.remove("table-box");
                box.classList.add("table-flat");
                continue;
            }
            box.classList.remove("table-flat");
            home = box;
            homeStyle = style;
            break;
        }
        if (state.home && state.home !== home) state.home.classList.remove("table-box");
        state.home = home;
        if (home) {
            // Rollt seitlich und ist hoeher als der sichtbare Platz: so hoch wie dieser
            const sideways = /^(auto|scroll)$/.test(homeStyle.overflowX) && home.scrollWidth > home.clientWidth + 1;
            home.classList.toggle("table-box", sideways && home.scrollHeight > window.innerHeight - offset());
            table.style.setProperty("--table-head-top", "0px");
        } else {
            table.style.removeProperty("--table-head-top");
        }
    };

    const watchSize = "ResizeObserver" in window ? new ResizeObserver(() => schedule(true)) : null;
    const watchView =
        "IntersectionObserver" in window
            ? new IntersectionObserver((entries) => {
                  entries.forEach((entry) => (entry.isIntersecting ? visible.add(entry.target) : visible.delete(entry.target)));
                  schedule(false);
              })
            : null;

    const collect = () => {
        doc.querySelectorAll(".entry-content table").forEach((table) => {
            if (tables.has(table)) return;
            const cell = headCell(table);
            if (!cell) return;
            tables.set(table, { cell, home: null });
            watchSize?.observe(table);
            if (watchView) watchView.observe(table);
            else visible.add(table);
        });
        // Entfernte Tabellen vergessen
        tables.forEach((state, table) => {
            if (table.isConnected) return;
            state.home?.classList.remove("table-box");
            watchSize?.unobserve(table);
            watchView?.unobserve(table);
            visible.delete(table);
            tables.delete(table);
        });
    };

    const update = () => {
        frame = 0;
        if (dirty) {
            dirty = false;
            collect();
            tables.forEach((state, table) => {
                if (table.offsetParent !== null) arrange(table, state);
            });
        }
        // Lesen, dann schreiben
        const stuck = [];
        visible.forEach((table) => {
            const state = tables.get(table);
            if (!state) return;
            const row = state.cell.parentElement;
            stuck.push([table, state.cell.getBoundingClientRect().top > row.getBoundingClientRect().top + 0.5]);
        });
        stuck.forEach(([table, on]) => table.toggleAttribute("data-head-stuck", on));
    };

    function schedule(layout) {
        if (layout) dirty = true;
        if (!frame) frame = window.requestAnimationFrame(update);
    }

    const init = () => {
        const contents = doc.querySelectorAll(".entry-content");
        if (!contents.length) return;
        // Rollen der Seite und jedes Kastens (scroll steigt nicht auf - deshalb in der Fangphase)
        doc.addEventListener("scroll", () => schedule(false), { capture: true, passive: true });
        window.addEventListener("resize", () => schedule(true), PASSIVE);
        if ("MutationObserver" in window) {
            const watchTree = new MutationObserver(() => schedule(true));
            contents.forEach((content) => watchTree.observe(content, { childList: true, subtree: true }));
        }
        schedule(true);
    };

    if (doc.readyState === "loading") doc.addEventListener("DOMContentLoaded", init, { once: true });
    else init();
})();
