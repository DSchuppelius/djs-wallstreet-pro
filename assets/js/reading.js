/*
 * Leseansicht (Stil-Einstellung "Leseansicht" = Inhalt, functions/theme/reading.php): zeigt beim Lesen eines
 * Beitrags, wo man steht. Geladen wird das Modul nur auf solchen Beitraegen.
 *   - Lesefortschritt: 0, sobald der Text oben unter der Kopfleiste ankommt, 1, wenn sein Ende unten im Fenster
 *     steht. Als --read-progress (0 bis 1) an der Kopfleiste - deren Linie fuellt sich (style-options.css) -
 *     und als Anteil unter dem Inhaltsverzeichnis ("53 % gelesen").
 *   - Inhaltsverzeichnis: Aktuell ist der letzte Abschnitt, dessen Ueberschrift die Lesezeile (ein Drittel des
 *     sichtbaren Fensters unter der Kopfleiste) erreicht hat. Ein Abschnitt davor ist erledigt, wenn auch sein
 *     Ende erreicht ist - die naechste Ueberschrift gleicher oder hoeherer Ebene; sonst liest man gerade darin
 *     (is-within: die Ueberschriften ueber dem aktuellen Unterabschnitt). Am Ende des Texts ist alles erledigt.
 *     Der aktuelle Verweis traegt aria-current="location". Passt die Liste nicht in die Hoehe, rollt sie so,
 *     dass er sichtbar bleibt.
 *   - Folgen dem Verzeichnis Widgets, laufen sie beim Lesen unter seinem Kasten durch: Solange sie darunter
 *     liegen, traegt der Kasten is-over und wirft einen Schatten auf sie (style-options.css).
 * Gelesen wird pro Bild einmal (requestAnimationFrame), geschrieben nur, was sich geaendert hat.
 */
(() => {
    "use strict";

    const PASSIVE = { passive: true };

    const init = () => {
        const doc = document.documentElement;
        const content = document.querySelector(".entry--single .entry-content");
        if (!content) return;
        const header = document.getElementById("site-header");
        const toc = document.querySelector("[data-reading-toc]");
        const list = toc?.querySelector(".reading-toc__list");
        const links = toc ? [...toc.querySelectorAll(".reading-toc__link")] : [];
        const targets = links.map((link) => {
            const id = link.hash.slice(1);
            let decoded = id;
            try {
                decoded = decodeURIComponent(id);
            } catch {
                // Kein gueltiges Prozent-Format: dann ist die id genau so geschrieben
            }
            return document.getElementById(decoded) || document.getElementById(id);
        });
        // Ebene je Verweis (verschachtelte Listen) und wo sein Abschnitt endet: beim naechsten Verweis, der
        // nicht tiefer steht
        const depths = links.map((link) => {
            let depth = 0;
            for (let el = link.parentElement; el && el !== list; el = el.parentElement) if (el.matches(".reading-toc__sub")) depth++;
            return depth;
        });
        const ends = depths.map((depth, i) => {
            let end = i + 1;
            while (end < depths.length && depths[end] > depth) end++;
            return end;
        });
        // Kasten des Verzeichnisses und was ihm in der Spalte folgt (wie in style-options.css: keine Fuellflaeche)
        const side = toc?.closest(".reading-side");
        let below = side?.nextElementSibling;
        while (below && below.matches(".columnfiller, script, style, template")) below = below.nextElementSibling;
        const share = toc?.querySelector("[data-reading-progress]");
        const percent = new Intl.NumberFormat(doc.lang || undefined, { style: "percent", maximumFractionDigits: 0 });
        header?.classList.add("is-reading");

        let lastShare = -1;
        let lastCurrent = -2;
        let lastOver = false;
        let queued = false;

        const offset = () => parseFloat(getComputedStyle(doc).getPropertyValue("--sticky-offset")) || 0;

        const keepVisible = (link) => {
            if (!list || !link || list.scrollHeight <= list.clientHeight) return;
            const top = link.getBoundingClientRect().top - list.getBoundingClientRect().top + list.scrollTop;
            if (top < list.scrollTop) list.scrollTop = top;
            else if (top + link.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = top + link.offsetHeight - list.clientHeight;
        };

        const update = () => {
            queued = false;
            // Lesen
            const top = offset();
            const height = window.innerHeight;
            const box = content.getBoundingClientRect();
            const range = box.height - (height - top);
            const progress = range > 0 ? Math.min(1, Math.max(0, (top - box.top) / range)) : (box.bottom <= height ? 1 : 0);
            const line = top + (height - top) / 3;
            let current = -1;
            targets.forEach((target, i) => {
                if (target && target.getBoundingClientRect().top <= line) current = i;
            });
            if (progress >= 1) current = targets.length;
            // Einspaltig ist der Kasten ausgeblendet (Hoehe 0): dann liegt nichts darunter
            const sideBox = side?.getBoundingClientRect();
            const over = !!below && !!sideBox && sideBox.height > 0 && below.getBoundingClientRect().top < sideBox.bottom - 1;

            // Schreiben
            header?.style.setProperty("--read-progress", progress.toFixed(4));
            if (over !== lastOver) {
                lastOver = over;
                side.classList.toggle("is-over", over);
            }
            const value = Math.round(progress * 100);
            if (share && value !== lastShare) {
                lastShare = value;
                share.textContent = (share.dataset.text || "%s").replace("%s", percent.format(value / 100));
            }
            if (current !== lastCurrent) {
                lastCurrent = current;
                links.forEach((link, i) => {
                    link.classList.toggle("is-done", i < current && ends[i] <= current);
                    link.classList.toggle("is-within", i < current && ends[i] > current);
                    link.classList.toggle("is-current", i === current);
                    if (i === current) link.setAttribute("aria-current", "location");
                    else link.removeAttribute("aria-current");
                });
                keepVisible(links[Math.min(current, links.length - 1)]);
            }
        };

        const schedule = () => {
            if (queued) return;
            queued = true;
            window.requestAnimationFrame(update);
        };

        window.addEventListener("scroll", schedule, PASSIVE);
        window.addEventListener("resize", schedule, PASSIVE);
        // Bilder und eingebettete Inhalte laden nach und verschieben die Ueberschriften
        if ("ResizeObserver" in window) new ResizeObserver(schedule).observe(content);
        schedule();
    };

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init, { once: true });
    else init();
})();
