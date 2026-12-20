/*
 * Befehle kopieren: der Knopf in einem Rahmen um <pre> (djs_catalog_code_blocks in functions/theme/catalog.php -
 * "Fehler und Loesungen", "Ratgeber"). Geladen wird das Modul nur auf Seiten mit einem solchen Block.
 * Passt ein Befehl nicht in die Breite, laesst er sich auch mit der Tastatur scrollen: Dann ist der Block ein Halt
 * beim Durchgehen der Seite, sonst nicht.
 */
(() => {
    "use strict";

    const reach = "ResizeObserver" in window ? new ResizeObserver((entries) => {
        entries.forEach(({ target }) => {
            if (target.scrollWidth > target.clientWidth + 1) target.tabIndex = 0;
            else target.removeAttribute("tabindex");
        });
    }) : null;

    const initCopy = () => {
        document.querySelectorAll("[data-copy-code]").forEach((button) => {
            const code = button.parentElement?.querySelector("pre");
            const label = button.querySelector("[data-label]");
            if (!code || !label) return;
            reach?.observe(code);
            const text = label.textContent;
            let reset = 0;
            label.setAttribute("aria-live", "polite");
            // Zu sehen ist nur das Symbol (data-action); Name und Hinweis am Zeiger sagen dasselbe
            const show = (name, action) => {
                label.textContent = name;
                button.title = name;
                button.dataset.action = action;
            };
            const done = () => {
                show(button.dataset.done || text, "done");
                clearTimeout(reset);
                reset = setTimeout(() => show(text, "copy"), 2500);
            };
            // Ohne Zwischenablage (kein HTTPS, nicht erlaubt): markieren, dann kopiert der Besucher selbst
            const select = () => window.getSelection()?.selectAllChildren(code);
            button.addEventListener("click", () => {
                const value = code.textContent.replace(/\n+$/, "");
                if (navigator.clipboard?.writeText) navigator.clipboard.writeText(value).then(done, select);
                else select();
            });
        });
    };

    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", initCopy, { once: true });
    else initCopy();
})();
