/*
 * Fehler und Loesungen (Inhaltstyp des Post-Types-Plugins): Suchfeld und Ereignisprotokoll der
 * Uebersicht, Befehle kopieren auf der Seite eines Eintrags. Eigenes Modul, geladen von
 * functions/theme/solutions.php.
 *
 *  1. Suche: eine eingefuegte Meldung oder ein Fehlercode gegen den Katalog (solutionSearch) -
 *     rein rechnend, ohne DOM und ohne Netz: Was jemand einfuegt, verlaesst den Browser nicht
 *  2. Ansicht "Suchfeld" (template-parts/solution/overview-search.php)
 *  3. Ansicht "Ereignisprotokoll" (template-parts/solution/overview-log.php)
 *  4. Befehle kopieren (djs_solution_code_blocks)
 */
(() => {
    "use strict";

    const doc = document;

    /* ------------------------------------------------------------------
     * 1. Suche (tests/solution-search.test.mjs liest diesen Block)
     * ---------------------------------------------------------------- */
    const solutionSearch = (() => {
        // Woerter, die in jeder Meldung stehen und nichts unterscheiden
        const STOP = new Set(
            ("der die das den dem des ein eine einen einem einer eines und oder aber ist sind war waren wird werden wurde wurden kann konnte koennen können nicht kein keine " +
                "bei beim von vom mit auf für zum zur nach sich als aus noch hat haben hatte diese dieser dieses dies durch über unter wenn dass fehler folgender folgenden folgendes vorgang meldung " +
                "the and for not was were are has have had with from this that can could cannot error following your you").split(" "),
        );

        // Klein, Hexcodes ohne fuehrende Nullen: 0x00000709 und 0x709 sind derselbe Code
        const norm = (text) =>
            String(text || "")
                .toLowerCase()
                .replace(/\b0x0*(?=[0-9a-f])/g, "0x");

        const words = (text) => [...new Set(norm(text).split(/[^\p{L}\p{N}_]+/u))].filter((word) => word.length > 2 && !STOP.has(word));

        // Bestandteile, aus denen Codes bestehen: 10016, 0x709, 5.7.1, sec_error_unknown_issuer, kb5012345
        const tokens = (text) =>
            norm(text)
                .split(/[^\p{L}\p{N}_.\-]+/u)
                .map((token) => token.replace(/^[.\-]+|[.\-]+$/g, ""))
                .filter(Boolean);

        // Ein Code trifft, wenn seine Teile mit Ziffer oder Unterstrich alle als ganzes Wort vorkommen
        // ("Ereignis 4012" also auch in "Event-ID: 4012"); ohne solche Teile zaehlt der ganze Code.
        const codeParts = (code) => {
            const all = tokens(code);
            const telling = all.filter((token) => /[\d_]/.test(token));
            return telling.length ? telling : all;
        };

        /** Bereitet einen Eintrag vor: { t, c: [], m, w, f, d } - Titel, Codes, Meldung, Suchwoerter, Loesung, Kurztext. */
        const prepare = (item, index) => ({
            item,
            index,
            title: norm(item.t),
            message: norm(item.m),
            rest: norm([...(item.c || []), item.w, item.f, item.d].join(" ")),
            codes: (item.c || []).map(codeParts).filter((parts) => parts.length),
            own: words([item.t, item.m].join(" ")),
        });

        /**
         * Bewertet einen Eintrag; 0 heisst kein Treffer. Ein Code aus der Eingabe schlaegt alles andere.
         * Sonst muessen genug Woerter passen: zwei Fuenftel der Eingabe - oder, bei einem langen
         * eingefuegten Protokoll, der groesste Teil der Woerter aus Titel und Meldung des Eintrags.
         */
        const score = (entry, query) => {
            const hit = entry.codes.some((parts) => parts.every((part) => query.tokens.has(part)));
            // Waehrend des Tippens: der Anfang eines Codes
            const start = !hit && query.single !== "" && /\d/.test(query.single) && entry.codes.some((parts) => parts.some((part) => part.startsWith(query.single)));
            let points = 0;
            let found = 0;
            for (const word of query.words) {
                const value = entry.title.includes(word) ? 3 : entry.message.includes(word) ? 2 : entry.rest.includes(word) ? 1 : 0;
                points += value;
                if (value) found++;
            }
            const enough = query.words.length > 0 && found >= Math.max(1, Math.ceil(query.words.length * 0.4));
            const inside = entry.own.length >= 3 && entry.own.filter((word) => query.set.has(word)).length >= entry.own.length * 0.6;
            if (!hit && !start && !enough && !inside) return 0;
            return points + (hit ? 1000 : 0) + (start ? 100 : 0) + (inside ? 50 : 0) + 0.5;
        };

        const read = (text) => {
            const list = words(text);
            const all = tokens(text);
            return { words: list, set: new Set(list), tokens: new Set(all), single: all.length === 1 && all[0].length > 1 ? all[0] : "" };
        };

        /** Treffer fuer einen Text, der beste zuerst: [{ item, index, code }]. Leer ohne brauchbare Eingabe. */
        const find = (entries, text) => {
            const query = read(text);
            if (!query.words.length && !query.tokens.size) return [];
            return entries
                .map((entry) => ({ item: entry.item, index: entry.index, points: score(entry, query) }))
                .filter((hit) => hit.points > 0)
                .sort((a, b) => b.points - a.points || a.index - b.index)
                .map((hit) => ({ item: hit.item, index: hit.index, code: hit.points >= 1000 }));
        };

        /** Nachschlage-Tool zu einem Code im Text: { code, lookup } - lookups: [{ p: Muster, ... }]. */
        const lookup = (lookups, text) => {
            for (const entry of lookups || []) {
                try {
                    const match = new RegExp(entry.p, "iu").exec(text);
                    if (match && match[0].trim()) return { code: match[0].trim(), lookup: entry };
                } catch (e) {
                    // ungueltiges Muster aus einem Filter: das naechste
                }
            }
            return null;
        };

        return { prepare, find, lookup };
    })();

    const make = (tag, className, text) => {
        const node = doc.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    const icon = (name, className) => {
        const node = make("span", className + " material-icons", name);
        node.setAttribute("aria-hidden", "true");
        return node;
    };

    /** Text mit `Befehlen` in Backticks: als <code>, alles andere bleibt Text. */
    const withCode = (node, text) => {
        String(text)
            .split(/`([^`\n]+)`/)
            .forEach((part, i) => part && node.append(i % 2 ? make("code", "", part) : part));
        return node;
    };

    const countText = (box, count) => (count === 0 ? box.dataset.none : count === 1 ? box.dataset.one : (box.dataset.many || "").replace("%s", String(count))) || "";

    /* ------------------------------------------------------------------
     * 2. Ansicht "Suchfeld"
     * ---------------------------------------------------------------- */
    // Aufbau wie template-parts/solution/hit.php
    const renderHit = (item) => {
        const row = make("li", "solution-hit" + (item.tool ? " solution-hit--tool" : ""));
        const body = make("div", "solution-hit__body");
        if (item.c?.length) body.append(make("code", "solution-badge", item.c[0]));
        const title = make("h2", "solution-hit__title");
        const link = make("a", "", item.t);
        link.href = item.u;
        title.append(link);
        body.append(title);
        if (item.f || item.d) body.append(item.f ? withCode(make("p", "solution-hit__text"), item.f) : make("p", "solution-hit__text", item.d));
        if (item.e) body.append(make("p", "solution-hit__meta", item.e));
        row.append(icon(item.i || "report_problem", "solution-hit__icon"), body, icon("arrow_forward", "solution-hit__go"));
        return row;
    };

    function initSearch() {
        const MAX = 10;
        doc.querySelectorAll("[data-solutions]").forEach((root) => {
            const field = root.querySelector("[data-solution-ask]");
            const box = root.querySelector("[data-solution-hits]");
            const list = root.querySelector("[data-solution-list]");
            const status = root.querySelector("[data-solution-count]");
            const help = root.querySelector("[data-solution-help]");
            const source = root.querySelector("[data-solution-data]");
            if (!field || !box || !list || !source) return;
            let data;
            try {
                data = JSON.parse(source.textContent);
            } catch (e) {
                return;
            }
            const entries = (data.items || []).map(solutionSearch.prepare);

            const update = () => {
                const text = field.value.trim();
                const active = text.length > 1;
                const hits = active ? solutionSearch.find(entries, text).slice(0, MAX) : [];
                // Ein Eintrag zum Code selbst macht das Nachschlagen ueberfluessig
                const known = active && !hits.some((hit) => hit.code) ? solutionSearch.lookup(data.lookups, text) : null;
                const rows = hits.map((hit) => renderHit(hit.item));
                if (known) {
                    const tool = known.lookup;
                    rows.push(renderHit({ tool: true, t: (box.dataset.lookup || "%s").replace("%s", known.code), u: tool.u, d: tool.t + (tool.d ? ": " + tool.d : ""), i: tool.i }));
                }
                list.replaceChildren(...rows);
                box.classList.toggle("is-active", active);
                // Nicht bei jedem Tastendruck denselben Satz neu ansagen
                const words = active ? countText(box, hits.length) : "";
                if (status && status.textContent !== words) status.textContent = words;
                if (help) help.hidden = !active || hits.length > 0;
            };
            field.addEventListener("input", update);
            // Der Browser stellt nach "Zurueck" den Text des Felds wieder her
            window.addEventListener("pageshow", update);
            update();
        });
    }

    /* ------------------------------------------------------------------
     * 3. Ansicht "Ereignisprotokoll"
     *    Die Zeilen sind Links auf die Eintraege. Hier werden sie zu Schaltern: Klick, Enter oder
     *    Leertaste zeigt die Vorschau (rechts, auf schmalen Bildschirmen unter der Zeile). Als Link
     *    bleiben sie erhalten - in neuem Tab oeffnen geht weiter, ein Doppelklick fuehrt hin.
     * ---------------------------------------------------------------- */
    function initLog() {
        doc.querySelectorAll("[data-solution-log]").forEach((root) => {
            const pane = root.querySelector("[data-solution-pane]");
            const rows = Array.from(root.querySelectorAll("[data-solution-rows] > li[data-systems]"));
            const none = root.querySelector("[data-solution-none]");
            const status = root.querySelector("[data-solution-count]");
            const field = root.querySelector("[data-solution-filter]");
            const chips = Array.from(root.querySelectorAll("[data-solution-system]"));
            if (!pane || !rows.length) return;
            // Derselbe Umbruch wie in solutions.css: darunter steht die Vorschau in der Liste
            const wide = window.matchMedia("(min-width: 62rem)");
            const entries = rows.map((row, i) =>
                solutionSearch.prepare(
                    {
                        row,
                        t: row.querySelector(".solution-log__title")?.textContent,
                        c: (row.dataset.codes || "").split("\n").filter(Boolean),
                        m: row.dataset.message,
                        w: row.dataset.words,
                        d: row.querySelector(".solution-log__detail")?.textContent,
                    },
                    i,
                ),
            );
            const linkOf = (row) => row.querySelector(".solution-log__row");
            const detailOf = (row) => row.querySelector(".solution-log__detail");
            let system = root.dataset.system || "";

            const open = (row) => {
                rows.forEach((other) => {
                    const on = other === row;
                    other.classList.toggle("is-open", on);
                    linkOf(other).setAttribute("aria-expanded", String(on));
                });
                if (row) pane.replaceChildren(...Array.from(detailOf(row).childNodes, (node) => node.cloneNode(true)));
                pane.classList.toggle("is-empty", !row);
            };
            const current = () => rows.find((row) => row.classList.contains("is-open"));
            const visible = () => rows.filter((row) => !row.hidden);

            rows.forEach((row) => {
                const link = linkOf(row);
                link.setAttribute("role", "button");
                link.setAttribute("aria-controls", "solution-pane " + detailOf(row).id);
                link.setAttribute("aria-expanded", "false");
                link.addEventListener("click", (event) => {
                    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                    event.preventDefault();
                    open(row.classList.contains("is-open") && !wide.matches ? null : row);
                });
                link.addEventListener("dblclick", () => window.location.assign(link.href));
                link.addEventListener("keydown", (event) => {
                    if (event.key === " ") {
                        event.preventDefault();
                        link.click();
                        return;
                    }
                    const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
                    if (!step) return;
                    const list = visible();
                    const next = list[list.indexOf(row) + step];
                    if (!next) return;
                    event.preventDefault();
                    linkOf(next).focus();
                    if (wide.matches) open(next);
                });
            });

            const update = () => {
                const text = field ? field.value.trim() : "";
                const hits = text.length > 1 ? solutionSearch.find(entries, text) : null;
                const match = hits && new Set(hits.map((hit) => hit.item.row));
                rows.forEach((row) => (row.hidden = !((!match || match.has(row)) && (system === "" || row.dataset.systems.split(" ").includes(system)))));
                const list = visible();
                if (none) none.hidden = list.length > 0;
                const words = match || system !== root.dataset.system ? countText(status, list.length) : "";
                if (status.textContent !== words) status.textContent = words;
                // Breit zeigt die Vorschau immer etwas: den besten Treffer, sonst die erste Zeile
                const best = hits?.find((hit) => !hit.item.row.hidden)?.item.row || list[0];
                if (wide.matches) {
                    if (match || !list.includes(current())) open(best);
                } else if (current() && !list.includes(current())) {
                    open(null);
                }
            };

            field?.addEventListener("input", update);
            // Auf der Gesamtansicht filtern die Systeme sofort. Auf der Seite eines Systems (?system=) nennen
            // Titel und Brotkruemel dieses - dort bleiben sie Links, damit beides stimmt.
            if (!root.dataset.system) {
                chips.forEach((chip) =>
                    chip.addEventListener("click", (event) => {
                        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                        event.preventDefault();
                        system = chip.dataset.solutionSystem;
                        chips.forEach((other) => (other === chip ? other.setAttribute("aria-current", "true") : other.removeAttribute("aria-current")));
                        update();
                    }),
                );
            }
            wide.addEventListener?.("change", () => wide.matches && !current() && open(visible()[0]));
            window.addEventListener("pageshow", update);

            // Die erste Zeile ist vom Server aus gewaehlt, ihre Vorschau steht schon rechts. Schmal faengt
            // die Liste geschlossen an.
            const first = current();
            if (!wide.matches) open(null);
            else if (first) linkOf(first).setAttribute("aria-expanded", "true");
            root.classList.add("is-ready");
            update();
            // Erst jetzt ansagen, was sich in der Vorschau aendert
            pane.setAttribute("aria-live", "polite");
        });
    }

    /* ------------------------------------------------------------------
     * 4. Befehle kopieren
     * ---------------------------------------------------------------- */
    function initCopy() {
        doc.querySelectorAll("[data-solution-copy]").forEach((button) => {
            const code = button.parentElement?.querySelector("pre");
            const label = button.querySelector("[data-label]");
            if (!code || !label) return;
            const text = label.textContent;
            let reset = 0;
            label.setAttribute("aria-live", "polite");
            const done = () => {
                label.textContent = button.dataset.done || text;
                button.dataset.action = "done";
                clearTimeout(reset);
                reset = setTimeout(() => {
                    label.textContent = text;
                    button.dataset.action = "copy";
                }, 2500);
            };
            // Ohne Zwischenablage (kein HTTPS, nicht erlaubt): markieren, dann kopiert der Besucher selbst
            const select = () => window.getSelection()?.selectAllChildren(code);
            button.addEventListener("click", () => {
                const value = code.textContent.replace(/\n+$/, "");
                if (navigator.clipboard?.writeText) navigator.clipboard.writeText(value).then(done, select);
                else select();
            });
        });
    }

    const init = () => {
        initSearch();
        initLog();
        initCopy();
    };

    if (doc.readyState === "loading") doc.addEventListener("DOMContentLoaded", init, { once: true });
    else init();
})();
