/*!
 * DJS-Wallstreet-Pro - tools.js
 * Toolbox und Databox: wird nur dort geladen, wo es Tools gibt (Uebersichten, Bereichskacheln,
 * einzelnes Tool - djs_use_script("tools")). Speicher, Katalog und Rangfolge der Suche teilt
 * es sich mit theme.js (window.djsTheme), das davor geladen wird.
 *
 *  1. Uebersicht: Suchfeld filtert die Listen
 *  2. Tools merken
 *  3. Runde Zaehler mittig (Browser ohne CSS text-box)
 *  4. Uebersicht "hub": Suche im Katalog, Reiter, zuletzt benutzt
 *  5. Tabellen der Databox: suchen, sortieren, CSV
 *  6. Web-App: installieren und offline speichern (Post-Types-Plugin, window.djsApp)
 *  7. Tool einbetten: Code fuer einen Rahmen auf einer anderen Website
 */
(() => {
    "use strict";

    const shared = window.djsTheme;
    if (!shared) return;
    const { storage, loadToolCatalog, rankTool } = shared;
    const doc = document;
    const root = doc.documentElement;

    // Merken (initToolFavorites) fuer Eintraege, die initToolHub erst spaeter erzeugt
    let toolFavs = null;
    // Gemerkte Tools im Speicher des Browsers (initToolFavorites, pinFavorites)
    const FAV_KEY = "djs-tool-favs";


    /* ------------------------------------------------------------------
     * 10b. Toolbox-/Databox-Uebersicht: Suchfeld filtert die Listen im Browser.
     *      Jedes Wort der Eingabe muss in Titel, Beschreibung, Bereich oder Domain
     *      vorkommen. Kaesten und Zwischenueberschriften ohne Treffer verschwinden,
     *      der Zaehler nennt "x von y".
     * ---------------------------------------------------------------- */
    function initToolFilter() {
        doc.querySelectorAll("[data-tool-filter]").forEach((field) => {
            const root = field.closest("[data-tool-overview]");
            if (!root) return;
            const items = Array.from(root.querySelectorAll("[data-tool-item]"));
            const groups = Array.from(root.querySelectorAll("[data-tool-group]"));
            const empty = root.querySelector("[data-tool-empty]");
            const count = root.querySelector("[data-tool-count]");
            // Darstellung "Reiter": ohne Suche steht nur der Bereich des aktiven Reiters da,
            // waehrend einer Suche alle Bereiche mit Treffern.
            const tablist = root.querySelector("[data-tool-tabs]");
            const openPane = () => {
                const tab = tablist.querySelector('[role="tab"][aria-selected="true"]');
                return tab ? tab.getAttribute("aria-controls") : "";
            };

            const apply = () => {
                const words = field.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
                let hits = 0;
                items.forEach((item) => {
                    const text = item.dataset.search || "";
                    item.hidden = !words.every((word) => text.includes(word));
                    if (!item.hidden) hits += 1;
                });
                groups.forEach((group) => {
                    group.querySelectorAll("[data-tool-sub]").forEach((sub) => {
                        sub.hidden = !group.querySelector('[data-tool-item][data-sub="' + sub.dataset.toolSub + '"]:not([hidden])');
                    });
                    group.hidden = !group.querySelector("[data-tool-item]:not([hidden])");
                });
                if (tablist) {
                    tablist.classList.toggle("is-searching", words.length > 0);
                    if (!words.length) {
                        const open = openPane();
                        groups.forEach((group) => {
                            group.hidden = group.id !== open;
                        });
                    }
                }
                if (empty) empty.hidden = hits > 0;
                if (count) {
                    const total = Number(count.dataset.total) || items.length;
                    const label = total === 1 ? count.dataset.one : count.dataset.many;
                    count.textContent = (words.length ? hits + " " + count.dataset.of + " " : "") + total + " " + label;
                }
            };

            field.addEventListener("input", apply);
            // Ein Klick auf einen Reiter beendet die Suche (initTabs hat den Reiter dann schon umgeschaltet)
            if (tablist) {
                tablist.addEventListener("click", (event) => {
                    if (!field.value || !event.target.closest('[role="tab"]')) return;
                    field.value = "";
                    apply();
                });
            }
            if (field.value) apply();
        });
    }

    /* ------------------------------------------------------------------
     * 10c. Tools merken: der Stern an jedem Eintrag der Uebersicht und der Knopf "Merken"
     *      unter einem Tool. Die Liste (Adresse und Titel) liegt nur im Browser (localStorage)
     *      und entsteht allein durch Klick; die Uebersicht zeigt sie als Leiste "Gemerkt".
     *      Sie gilt je Domain - in der Uebersicht lassen sich aber auch Tools anderer Seiten
     *      des Netzwerks merken.
     * ---------------------------------------------------------------- */
    function initToolFavorites() {
        const KEY = FAV_KEY;
        const MAX = 50;
        const read = () => {
            try {
                const list = JSON.parse(storage.get(KEY) || "[]");
                return Array.isArray(list) ? list.filter((fav) => fav && typeof fav.u === "string" && typeof fav.t === "string").slice(0, MAX) : [];
            } catch (e) {
                return [];
            }
        };
        let favs = read();
        const toggles = [];
        const boxes = Array.from(doc.querySelectorAll("[data-tool-favs]"));
        const has = (url) => favs.some((fav) => fav.u === url);

        const makeButton = (url, title, labels) => {
            const button = doc.createElement("button");
            button.type = "button";
            button.className = "tool-fav";
            const glyph = doc.createElement("span");
            glyph.className = "material-icons";
            glyph.setAttribute("aria-hidden", "true");
            button.append(glyph);
            toggles.push({ button, url, title, labels });
            return button;
        };

        const paint = () => {
            toggles.forEach(({ button, url, title, labels }) => {
                const on = has(url);
                button.setAttribute("aria-pressed", on ? "true" : "false");
                button.setAttribute("aria-label", (on ? labels.remove : labels.add) + ": " + title);
                button.title = on ? labels.remove : labels.add;
                button.querySelector(".material-icons").textContent = on ? "star" : "star_border";
                const label = button.querySelector("[data-fav-label]");
                if (label) label.textContent = on ? labels.on : labels.add;
            });
            boxes.forEach((box) => {
                const list = box.querySelector("ul");
                const labels = box.closest("[data-tool-overview]")?.dataset || {};
                list.replaceChildren(
                    ...favs.map((fav) => {
                        const item = doc.createElement("li");
                        const link = doc.createElement("a");
                        link.href = fav.u;
                        link.textContent = fav.t;
                        const remove = doc.createElement("button");
                        remove.type = "button";
                        remove.className = "tool-fav";
                        remove.setAttribute("aria-pressed", "true");
                        remove.setAttribute("aria-label", (labels.favRemove || "") + ": " + fav.t);
                        remove.title = labels.favRemove || "";
                        const glyph = doc.createElement("span");
                        glyph.className = "material-icons";
                        glyph.setAttribute("aria-hidden", "true");
                        glyph.textContent = "close";
                        remove.append(glyph);
                        remove.addEventListener("click", () => toggle(fav.u, fav.t));
                        item.append(link, remove);
                        return item;
                    }),
                );
                box.hidden = !favs.length;
            });
        };

        const toggle = (url, title) => {
            // Frisch lesen: ein anderer Tab kann die Liste inzwischen geaendert haben
            favs = read();
            favs = has(url) ? favs.filter((fav) => fav.u !== url) : [{ u: url, t: title }, ...favs].slice(0, MAX);
            storage.set(KEY, JSON.stringify(favs));
            paint();
            // Speichert die Web-App offline, folgt sie dem Stern
            pinFavorites();
        };

        // Uebersicht: ein Stern je Eintrag (Listenzeile oder Kachel)
        doc.querySelectorAll("[data-tool-overview]").forEach((root) => {
            const labels = { add: root.dataset.favAdd || "", remove: root.dataset.favRemove || "" };
            root.querySelectorAll("[data-tool-item]").forEach((item) => {
                const link = item.querySelector("a[href]");
                if (!link) return;
                const url = link.href;
                const title = link.textContent.trim();
                const button = makeButton(url, title, labels);
                button.addEventListener("click", () => toggle(url, title));
                item.append(button);
            });
        });

        // Einzelnes Tool: der Knopf steht im HTML und wird erst hier sichtbar
        doc.querySelectorAll("[data-tool-fav]").forEach((button) => {
            const { url, title, favAdd, favRemove, on } = button.dataset;
            if (!url) return;
            toggles.push({ button, url, title: title || "", labels: { add: favAdd || "", remove: favRemove || "", on: on || "" } });
            button.addEventListener("click", () => toggle(url, title || ""));
            const row = button.closest("[data-tool-actions]");
            if (row) row.hidden = false;
        });

        toolFavs = {
            /** Stern fuer einen nachtraeglich erzeugten Eintrag; danach paint() aufrufen */
            button(url, title, labels) {
                const button = makeButton(url, title, labels);
                button.addEventListener("click", () => toggle(url, title));
                return button;
            },
            /** Sterne vergessen, deren Eintrag nicht mehr im Dokument steht */
            prune() {
                for (let i = toggles.length - 1; i >= 0; i -= 1) {
                    if (!toggles[i].button.isConnected) toggles.splice(i, 1);
                }
            },
            paint: () => paint(),
        };

        if (!toggles.length && !boxes.length) return;
        paint();
        window.addEventListener("storage", (event) => {
            if (event.key !== KEY) return;
            favs = read();
            paint();
        });
    }

    /* Runde Zaehler (.tool-box__count, .tool-favs__hits) in Browsern ohne CSS text-box: wie weit
       liegt die Mitte der Ziffern neben der Mitte der Zeile? sections.css gleicht das mit
       --count-nudge aus (in em, nach unten positiv). */
    function initCountNudge() {
        if (!window.CSS || CSS.supports("text-box: trim-both cap alphabetic")) return;
        const sample = doc.querySelector(".tool-box__count, .tool-favs__hits");
        if (!sample || !doc.fonts) return;
        doc.fonts.ready.then(() => {
            const style = window.getComputedStyle(sample);
            const pen = doc.createElement("canvas").getContext("2d");
            if (!pen) return;
            pen.font = style.fontWeight + " 100px " + style.fontFamily;
            const size = pen.measureText("0");
            if (!(size.fontBoundingBoxAscent > 0)) return;
            const nudge = (size.actualBoundingBoxAscent - size.actualBoundingBoxDescent - (size.fontBoundingBoxAscent - size.fontBoundingBoxDescent)) / 200;
            if (Number.isFinite(nudge) && Math.abs(nudge) < 0.3) root.style.setProperty("--count-nudge", nudge.toFixed(3));
        });
    }

    /* ------------------------------------------------------------------
     * 10e. Toolbox-/Databox-Uebersicht in der Darstellung "hub" (template-parts/tool/overview.php):
     *      - Das Suchfeld sucht im ganzen Katalog (derselbe wie fuer die Vorschlaege der
     *        Header-Suche, erst bei Benutzung geholt) und zeigt die Treffer darunter.
     *        Pfeiltasten gehen durch die Treffer, Enter oeffnet den ersten, Esc leert das Feld.
     *      - Reiter "Beliebt / Gemerkt / Zuletzt benutzt".
     *      - "Zuletzt benutzt": die zuletzt geoeffneten Tools (Adresse und Titel), wie das
     *        Merken nur im Browser (localStorage) - abschaltbar (Filter djs_tool_recent).
     *      - Ansicht eines Bereichs: die Tools stehen je Unterbereich in einer Gruppe, die
     *        Felder darueber zeigen nur eine davon.
     * ---------------------------------------------------------------- */
    function initToolHub() {
        const KEY = "djs-tool-recent";
        const MAX = 8;
        const FIRST = 8;
        const readRecent = () => {
            try {
                const list = JSON.parse(storage.get(KEY) || "[]");
                return Array.isArray(list) ? list.filter((item) => item && typeof item.u === "string" && typeof item.t === "string").slice(0, MAX) : [];
            } catch (e) {
                return [];
            }
        };
        const pushRecent = (url, title) => {
            if (!url || !title) return;
            storage.set(KEY, JSON.stringify([{ u: url, t: title }, ...readRecent().filter((item) => item.u !== url)].slice(0, MAX)));
        };
        const host = (url) => {
            try {
                const name = new URL(url, window.location.href).hostname;
                return name === window.location.hostname ? "" : name.replace(/^www\./, "");
            } catch (e) {
                return "";
            }
        };
        const node = (tag, className, text) => {
            const el = doc.createElement(tag);
            if (className) el.className = className;
            if (text) el.textContent = text;
            return el;
        };

        // Einzelnes Tool: der Aufruf selbst zaehlt als "benutzt"
        const single = doc.querySelector("[data-tool-fav][data-recent]");
        if (single) pushRecent(single.dataset.url, single.dataset.title);

        doc.querySelectorAll("[data-tool-hub]").forEach((root) => {
            const labels = { add: root.dataset.favAdd || "", remove: root.dataset.favRemove || "" };
            const withRecent = root.hasAttribute("data-recent");

            /* Reiter ueber den Listen */
            const tabs = root.querySelector("[data-hub-tabs]");
            const panes = Array.from(root.querySelectorAll("[data-hub-pane]"));
            if (tabs) {
                const buttons = Array.from(tabs.querySelectorAll("[data-hub-tab]"));
                tabs.addEventListener("click", (event) => {
                    const button = event.target.closest("[data-hub-tab]");
                    if (!button) return;
                    buttons.forEach((other) => other.setAttribute("aria-pressed", other === button ? "true" : "false"));
                    panes.forEach((pane) => {
                        pane.hidden = pane.dataset.hubPane !== button.dataset.hubTab;
                    });
                });
                tabs.hidden = buttons.length < 2;
            }
            // Ohne "Beliebt" haelt das Template die Ablage zurueck, bis das Skript sie fuellen kann
            const shelf = root.querySelector("[data-hub-shelf]");
            if (shelf) shelf.hidden = false;

            /* Zuletzt benutzt */
            const recentBox = root.querySelector("[data-hub-recent]");
            const paintRecent = () => {
                if (!recentBox) return;
                const list = readRecent();
                recentBox.querySelector("ul").replaceChildren(
                    ...list.map((item) => {
                        const row = node("li");
                        const link = node("a", "", item.t);
                        link.href = item.u;
                        row.append(link);
                        const from = host(item.u);
                        if (from) row.append(node("span", "tool-box__host", from));
                        return row;
                    }),
                );
                recentBox.hidden = !list.length;
            };
            if (withRecent) {
                root.addEventListener("click", (event) => {
                    const link = event.target.closest(":is(.tool-hub__cards, .tool-favs__list, .tool-area-card__list) a[href]");
                    if (link) pushRecent(link.href, link.textContent.trim());
                });
                paintRecent();
                // Zurueck aus einem Tool: die Liste zeigt es dann schon
                window.addEventListener("pageshow", paintRecent);
            }

            /* Suche im ganzen Katalog */
            const field = root.querySelector("[data-hub-filter]");
            const box = root.querySelector("[data-hub-results]");
            const url = root.dataset.suggest;
            if (field && box && url) {
                const status = box.querySelector("[data-hub-status]");
                const list = box.querySelector("[data-hub-list]");
                const more = box.querySelector("[data-hub-more]");
                const kind = Number(root.dataset.kind) || 0;
                const text = box.dataset;
                let limit = FIRST;
                let serial = 0;
                let loaded = false;

                const close = () => {
                    serial += 1;
                    box.hidden = true;
                    list.replaceChildren();
                };
                const render = (hits) => {
                    const shown = hits.slice(0, limit);
                    toolFavs?.prune();
                    list.replaceChildren(
                        ...shown.map((item) => {
                            const row = node("li");
                            const link = node("a", "", item.t);
                            link.href = item.u;
                            row.append(link);
                            if (item.d) row.append(node("span", "tool-hub__text", item.d));
                            row.append(node("span", "tool-hub__meta", [item.a, item.s, item.h].filter(Boolean).join(" · ")));
                            const star = toolFavs?.button(item.u, item.t, labels);
                            if (star) row.append(star);
                            return row;
                        }),
                    );
                    toolFavs?.paint();
                    status.textContent = !hits.length
                        ? text.none
                        : (shown.length < hits.length ? shown.length + " " + text.of + " " : "") + hits.length + " " + (hits.length === 1 ? text.one : text.many);
                    more.hidden = shown.length >= hits.length;
                    more.textContent = text.more + " (" + hits.length + ")";
                };
                const update = () => {
                    const words = field.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
                    if (words.join("").length < 2) {
                        close();
                        return;
                    }
                    const run = ++serial;
                    box.hidden = false;
                    if (!loaded) status.textContent = text.loading;
                    loadToolCatalog(url).then((items) => {
                        loaded = true;
                        // Eine aeltere Antwort darf eine neuere Eingabe nicht ueberschreiben
                        if (run !== serial) return;
                        const hits = [];
                        items.forEach((item, order) => {
                            if ((Number(item.k) || 0) !== kind) return;
                            const score = rankTool(item, words);
                            if (score >= 0) hits.push({ item, score, order });
                        });
                        hits.sort((a, b) => b.score - a.score || a.order - b.order);
                        render(hits.map((hit) => hit.item));
                    });
                };
                const links = () => Array.from(list.querySelectorAll("li > a"));

                field.addEventListener("focus", () => loadToolCatalog(url), { once: true });
                field.addEventListener("input", () => {
                    limit = FIRST;
                    update();
                });
                field.addEventListener("keydown", (event) => {
                    if (event.key === "Escape" && field.value) {
                        field.value = "";
                        close();
                    } else if (!box.hidden && (event.key === "ArrowDown" || event.key === "Enter")) {
                        const first = links()[0];
                        if (!first) return;
                        event.preventDefault();
                        if (event.key === "Enter") first.click();
                        else first.focus();
                    }
                });
                list.addEventListener("keydown", (event) => {
                    if (event.key !== "ArrowDown" && event.key !== "ArrowUp") return;
                    const all = links();
                    const at = all.indexOf(event.target.closest("a"));
                    if (at < 0) return;
                    event.preventDefault();
                    (all[at + (event.key === "ArrowDown" ? 1 : -1)] || (event.key === "ArrowUp" ? field : all[at])).focus();
                });
                more.addEventListener("click", () => {
                    limit = Infinity;
                    update();
                });
                // Der Browser kann die Eingabe wiederherstellen (Zurueck, Neuladen)
                if (field.value) update();
            }

            /* Ansicht eines Bereichs: Unterbereiche als Filter */
            const chips = root.querySelector("[data-hub-chips]");
            const groups = Array.from(root.querySelectorAll("[data-hub-cards] > [data-hub-group]"));
            if (chips && groups.length) {
                const buttons = Array.from(chips.querySelectorAll("[data-hub-sub]"));
                chips.addEventListener("click", (event) => {
                    const button = event.target.closest("[data-hub-sub]");
                    if (!button) return;
                    const sub = button.dataset.hubSub;
                    buttons.forEach((other) => other.setAttribute("aria-pressed", other === button ? "true" : "false"));
                    groups.forEach((group) => {
                        group.hidden = sub !== "*" && group.dataset.hubGroup !== sub;
                    });
                    // Ein einzelner Unterbereich: sein Name steht schon auf dem gewaehlten Feld
                    groups[0].parentElement.classList.toggle("is-single", sub !== "*");
                });
                chips.hidden = false;
                // Seite eines Unterbereichs: dessen Feld ist vorgewaehlt
                const open = chips.dataset.hubOpen;
                if (open) buttons.find((button) => button.dataset.hubSub === open)?.click();
            }
        });
    }

    /* Kachelstil "Schublade" (functions/theme/tile_style.php): Es ist immer nur eine offen. Klappt
       dabei eine darueber zu, rueckt die gerade geoeffnete nach oben aus dem Bild - Browser mit
       Scroll-Anker halten sie selbst, fuer die anderen holt sie das hier zurueck. */
    function initToolDrawers() {
        doc.querySelectorAll(".tool-area-card__drawer").forEach((drawer) => {
            const head = drawer.querySelector("summary");
            head?.addEventListener("click", () => {
                drawer.addEventListener("toggle", () => drawer.open && head.scrollIntoView({ block: "nearest" }), { once: true });
            });
        });
    }

    /* ------------------------------------------------------------------
     * 10d. Tabellen der Databox: ein Suchfeld fuer alle Tabellen der Seite, Sortieren per Klick
     *      auf eine Spalte (auf - ab - urspruengliche Reihenfolge) und Speichern als CSV.
     *      Nur fuer schlichte Tabellen: mit Kopfzeile, ohne verbundene Zellen und nicht von
     *      einem Skript gefuellt (AngularJS, eigene Filter). Klasse "no-tools" nimmt eine aus.
     *      Bringt der Inhalt ein eigenes Eingabefeld mit (eigene Suche), bleibt das Suchfeld weg;
     *      Sortieren und CSV gibt es trotzdem.
     * ---------------------------------------------------------------- */
    function initTableTools() {
        const bar = doc.querySelector("[data-table-tools]");
        const content = bar?.closest(".entry-content");
        if (!bar || !content) return;
        const text = bar.dataset;
        const collator = new Intl.Collator(root.lang || undefined, { numeric: true, sensitivity: "base" });
        // Zahlen in der Schreibweise der Seite: Auf Tool-Seiten liest sie der Zahlen-Baustein des Post-Types-
        // Plugins (window.djsNumber) - 1.234,5 auf Deutsch, 1,234.5 auf Englisch, 1 234,5 auf Franzoesisch,
        // dazu technisch mit Punkt. Eine Zelle zaehlt nur als Zahl, wenn sie ganz aus einer Zahl besteht.
        const PLAIN = /^[+-]?\d+(?:\.\d+)?$/;
        const NUMBER = /^[+-]?\d{1,3}(?:[.\s]?\d{3})*(?:,\d+)?$|^[+-]?\d+(?:\.\d+)?$/;
        const number = (value) => {
            const N = window.djsNumber;
            if (N) {
                const plain = N.normalize(value);
                return PLAIN.test(plain) ? parseFloat(plain) : NaN;
            }
            if (!NUMBER.test(value)) return NaN;
            return value.includes(",") ? parseFloat(value.replace(/[.\s]/g, "").replace(",", ".")) : parseFloat(value);
        };

        // Welche Tabellen Werkzeuge bekommen. Der Sortierknopf umschliesst den Inhalt der Kopfzelle: Ein
        // Knopf oder Link darin waere ein Bedienelement im Bedienelement (axe nested-interactive), also
        // bleiben Tabellen mit eigenen Bedienelementen, wie sie sind. Ergebnistabellen der Rechner ruestet
        // das Post-Types-Plugin aus (djs-tool-tables.js, Merker djsTools) - wer zuerst kommt, ruestet aus,
        // der andere laesst die Tabelle; sonst gab es Knopf im Knopf und zwei CSV-Leisten.
        const tableUsable = (table) => {
            const head = table.tHead?.rows;
            const body = table.tBodies[0];
            return Boolean(
                head?.length === 1 &&
                body &&
                body.rows.length >= 3 &&
                !table.djsTools &&
                !table.classList.contains("no-tools") &&
                !table.querySelector("[colspan], [rowspan], table, input, select, textarea, button, thead a[href], thead [tabindex]") &&
                !table.closest("[ng-app], [ng-controller], [data-ng-app], .ng-scope, .no-tools")
            );
        };

        const tables = Array.from(content.querySelectorAll("table"))
            .filter(tableUsable)
            .map((table) => {
                table.djsTools = true;
                const rows = Array.from(table.tBodies[0].rows);
                return { table, body: table.tBodies[0], rows, wrap: table.closest("figure.wp-block-table") || table, texts: rows.map((row) => row.textContent.toLowerCase()) };
            });
        if (!tables.length) return;
        const total = tables.reduce((sum, entry) => sum + entry.rows.length, 0);

        /* ---- Suchen ---- */
        const field = bar.querySelector("[data-table-filter]");
        const count = bar.querySelector("[data-table-count]");
        const empty = content.querySelector("[data-table-empty]");
        const headings = Array.from(content.querySelectorAll("h2, h3, h4, h5, h6"));
        const apply = () => {
            const words = field.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
            let hits = 0;
            tables.forEach((entry) => {
                let shown = 0;
                entry.rows.forEach((row, i) => {
                    row.hidden = !words.every((word) => entry.texts[i].includes(word));
                    if (!row.hidden) shown += 1;
                });
                entry.wrap.hidden = shown === 0;
                entry.bar.hidden = shown === 0;
                hits += shown;
            });
            // Eine Zwischenueberschrift verschwindet, wenn alle Tabellen ihres Abschnitts leer sind
            headings.forEach((heading) => {
                let found = 0;
                let visible = 0;
                for (let node = heading.nextElementSibling; node && !/^H[1-6]$/.test(node.tagName); node = node.nextElementSibling) {
                    tables.forEach((entry) => {
                        if (node === entry.wrap || node.contains(entry.wrap)) {
                            found += 1;
                            if (!entry.wrap.hidden) visible += 1;
                        }
                    });
                }
                heading.hidden = found > 0 && visible === 0;
            });
            if (empty) empty.hidden = hits > 0;
            count.textContent = (words.length ? hits + " " + text.of + " " : "") + total + " " + (total === 1 ? text.one : text.many);
        };

        /* ---- Sortieren und CSV je Tabelle ---- */
        tables.forEach((entry, index) => {
            const heads = Array.from(entry.table.tHead.rows[0].cells);
            let sorted = -1;
            let direction = 0;
            heads.forEach((cell, column) => {
                const button = doc.createElement("button");
                button.type = "button";
                button.className = "table-sort";
                button.title = text.sort + ": " + cell.textContent.trim();
                button.append(...cell.childNodes);
                cell.append(button);
                button.addEventListener("click", () => {
                    direction = sorted === column ? (direction === 1 ? -1 : direction === -1 ? 0 : 1) : 1;
                    sorted = column;
                    heads.forEach((other, i) => {
                        if (i === column && direction) other.setAttribute("aria-sort", direction === 1 ? "ascending" : "descending");
                        else other.removeAttribute("aria-sort");
                    });
                    const value = (row) => (row.cells[column]?.textContent || "").trim();
                    const order = entry.rows.map((row, i) => ({ row, i, value: value(row) }));
                    if (direction) {
                        const numeric = order.every((item) => item.value === "" || !Number.isNaN(number(item.value)));
                        order.sort((a, b) => {
                            // Leere Zellen stehen immer am Ende
                            if ((a.value === "") !== (b.value === "")) return a.value === "" ? 1 : -1;
                            const result = numeric ? number(a.value) - number(b.value) : collator.compare(a.value, b.value);
                            return (result || a.i - b.i) * (result ? direction : 1);
                        });
                    }
                    entry.body.append(...order.map((item) => item.row));
                });
            });

            // Leiste ueber der Tabelle: rechts der Knopf zum Speichern
            entry.bar = doc.createElement("div");
            entry.bar.className = "table-tools__bar";
            const save = doc.createElement("button");
            save.type = "button";
            save.className = "table-tools__csv";
            save.title = text.csv;
            save.setAttribute("aria-label", text.csv);
            const glyph = doc.createElement("span");
            glyph.className = "material-icons";
            glyph.setAttribute("aria-hidden", "true");
            glyph.textContent = "download";
            save.append(glyph, "CSV");
            save.addEventListener("click", () => {
                // Wie gezeigt: aktuelle Reihenfolge, nur die Zeilen der Suche. Semikolon und BOM fuer Excel.
                // innerText statt textContent: ein Zeilenumbruch (<br>) im Kopf wird zum Leerzeichen
                // Beginnt eine Zelle mit = + - @ (oder Tab/CR), fuehrt Excel sie als Formel aus: mit ' entschaerfen.
                // Reine Zahlen (-12,5 %, +3 EUR) und ein einzelnes - als Platzhalter bleiben, wie sie sind.
                const quote = (cell) => {
                    let value = cell.innerText.replace(/\s+/g, " ").trim();
                    if (/^[=+\-@\t\r]/.test(value) && !/^([+-]?\d[\d.,\s]*[^\d\s=+\-@*/^&|!<>(){}[\];:"']{0,4}|[+-])$/.test(value)) value = "'" + value;
                    return '"' + value.replace(/"/g, '""') + '"';
                };
                const shown = (row) => !row.hidden && row.style.display !== "none";
                const lines = [entry.table.tHead.rows[0], ...Array.from(entry.body.rows).filter(shown)].map((row) => Array.from(row.cells).map(quote).join(";"));
                const link = doc.createElement("a");
                link.href = URL.createObjectURL(new Blob(["\ufeff" + lines.join("\r\n")], { type: "text/csv;charset=utf-8" }));
                link.download = (text.file || "tabelle") + (tables.length > 1 ? "-" + (index + 1) : "") + ".csv";
                link.click();
                setTimeout(() => URL.revokeObjectURL(link.href), 1000);
            });
            entry.bar.append(save);
            entry.wrap.before(entry.bar);
        });

        // Eigene Suche im Inhalt: dann kein zweites Suchfeld
        if (content.querySelector("input:not([data-table-filter]), select, textarea")) return;
        bar.hidden = false;
        field.addEventListener("input", apply);
        apply();
    }

    /* ------------------------------------------------------------------
     * 10f. Web-App (Post-Types-Plugin ab 1.25.0, window.djsApp aus djs-app.js): der Knopf
     *      "App & offline" und das Fenster "Als App nutzen" (template-parts/tool/app.php).
     *      Installieren nur, wenn der Browser es anbietet; "Offline speichern" legt Start- und
     *      Ersatzseite, die gemerkten Tools und jede danach geoeffnete Seite auf dem Geraet ab.
     *      Die gemerkten Tools gleicht pinFavorites() bei jedem Aufruf und jedem Stern ab - der
     *      Service Worker holt dabei nur, was fehlt oder aelter als einen Tag ist.
     * ---------------------------------------------------------------- */

    /** Gemerkte Tools an die App melden - nur, solange sie offline speichert. Fremde Domains filtert djsApp. */
    function pinFavorites() {
        const app = window.djsApp;
        if (!app || !app.state.offline) return Promise.resolve(null);
        let favs = [];
        try {
            favs = JSON.parse(storage.get(FAV_KEY) || "[]");
        } catch (e) {
            favs = [];
        }
        const urls = (Array.isArray(favs) ? favs : []).map((fav) => fav && fav.u).filter((url) => typeof url === "string");
        return app.pin(urls).catch(() => null);
    }

    function initToolApp() {
        const app = window.djsApp;
        const buttons = Array.from(doc.querySelectorAll("[data-tool-app]"));
        if (!app || !app.state.supported || !buttons.length) return;
        // Zeigt Knopf und Zeile (data-app-only); das Post-Types-Plugin setzt die Klasse ab 1.27.4 schon im <head>
        root.classList.add("djs-app-capable");
        const dialog = doc.getElementById("tool-app-dialog");
        const status = dialog?.querySelector("[data-app-status]");
        const install = dialog?.querySelector("[data-app-install]");
        const offline = dialog?.querySelector("[data-app-offline]");
        const lang = root.lang || undefined;
        const here = window.location.href.split("#")[0];
        let busy = false;

        buttons.forEach((button) => {
            button.hidden = false;
            const row = button.closest("[data-tool-app-row]");
            if (row) row.hidden = false;
        });

        // Knopf an der Seite: Haken, sobald sie auf dem Geraet liegt
        const markStored = (stored) => {
            buttons.forEach((button) => {
                const glyph = button.querySelector(".material-icons");
                if (glyph) glyph.textContent = stored ? "offline_pin" : "install_mobile";
                button.classList.toggle("is-stored", stored);
            });
        };
        const describe = (info) => {
            if (!status || busy) return;
            if (!app.state.offline) {
                status.textContent = "";
                return;
            }
            const count = info.pages.length;
            let text = (count === 1 ? status.dataset.one : status.dataset.many).replace("%s", count.toLocaleString(lang));
            if (info.bytes > 0) text += " \u00b7 " + (info.bytes / 1048576).toLocaleString(lang, { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + " MB";
            status.textContent = text;
        };
        const refresh = () => {
            if (!app.state.offline) {
                describe({ pages: [], bytes: 0 });
                markStored(false);
                return Promise.resolve();
            }
            return app.status().then((info) => {
                describe(info);
                markStored(info.pages.some((page) => page.url === here));
            });
        };

        const paint = () => {
            const state = app.state;
            dialog?.querySelectorAll("[data-app-show]").forEach((note) => {
                const kind = note.dataset.appShow;
                note.hidden = kind === "standalone" ? !state.standalone : kind === "ios" ? !state.ios : state.standalone || state.ios || state.installable;
            });
            if (install) install.hidden = !state.installable;
            if (offline) {
                offline.disabled = busy;
                offline.querySelector(".material-icons").textContent = state.offline ? "delete_outline" : "download_for_offline";
                offline.querySelector("[data-app-label]").textContent = state.offline ? offline.dataset.labelOn : offline.dataset.labelOff;
            }
        };

        const work = (job) => {
            busy = true;
            if (status) status.textContent = status.dataset.busy;
            paint();
            // Gescheitert: "blocked" - die Website verbietet den Service Worker (Content-Security-Policy),
            // Netz hilft dann nicht; sonst der Hinweis, es mit Netz noch einmal zu versuchen
            const done = (failed, reason) => {
                busy = false;
                paint();
                if (failed && status) status.textContent = (reason === "blocked" && status.dataset.blocked) || status.dataset.failed;
                else refresh();
            };
            job().then(
                (result) => done(!!result && result.ok === false, result && result.error),
                () => done(true),
            );
        };

        install?.addEventListener("click", () => {
            app.install().then(paint);
        });
        offline?.addEventListener("click", () => {
            if (busy) return;
            if (app.state.offline) work(() => app.disable());
            else work(() => app.enable().then((result) => pinFavorites().then(() => result)));
        });
        // Beim Oeffnen des Fensters den Stand holen
        buttons.forEach((button) => button.addEventListener("click", () => refresh()));
        doc.addEventListener("djs-app:change", () => {
            paint();
            if (!busy) refresh();
        });

        paint();
        if (app.state.offline) pinFavorites().then(refresh, refresh);
    }

    /* ------------------------------------------------------------------
     * 10g. Tool einbetten (functions/theme/tool_embed.php): das Fenster "Einbetten"
     *      (template-parts/tool/embed-dialog.php). Es zeigt den Code fuer einen Rahmen mit dem
     *      Tool - Farbschema waehlbar - und fragt beim Oeffnen den Server, wo er Einbettungen
     *      zulaesst: Das legen die Kopfzeilen X-Frame-Options und Content-Security-Policy
     *      (frame-ancestors) fest, die der Server der Website setzt, nicht WordPress.
     * ---------------------------------------------------------------- */

    /** Bausteine ohne Seite (Tests: tests/tool-embed.test.mjs) */
    const embedKit = (() => {
        // Grenzen der Hoehe wie DJS_Tool_Embed::MIN_HEIGHT / MAX_HEIGHT
        const MIN = 200;
        const MAX = 5000;
        const CHARS = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";

        /** Kennung des Rahmens aus Zufallszahlen (crypto.getRandomValues), nur Buchstaben und Ziffern wie bei WordPress */
        const secret = (bytes) => Array.from(bytes, (byte) => CHARS[byte % CHARS.length]).join("");

        const attr = (text) => String(text).replace(/&/g, "&amp;").replace(/"/g, "&quot;").replace(/</g, "&lt;").replace(/>/g, "&gt;");

        /**
         * Code zum Einbetten: der Rahmen und ein Skript, das ihn so hoch macht, wie die Einbettung
         * meldet (assets/js/tool-embed.js). Es nimmt nur Nachrichten aus genau diesem Rahmen mit
         * genau diesem secret an. Ohne Skript (manche Baukaesten entfernen es) bleibt der Rahmen
         * bei der Anfangshoehe und scrollt. radius: Rundung der Ecken in Pixeln wie die Rahmen der Seite.
         */
        const snippet = ({ url, title, height, secret: key, radius }) => {
            const style = "display:block;width:100%;max-width:100%;height:" + Math.round(height) + "px;border:0" + (radius > 0 ? ";border-radius:" + Math.round(radius) + "px;overflow:hidden" : "");
            const frame = '<iframe src="' + attr(url + "#?secret=" + key) + '" title="' + attr(title) + '" style="' + style + '" loading="lazy" allow="clipboard-write" data-djs-embed="' + key + '"></iframe>';
            const script =
                "<script>(function(f){window.addEventListener(\"message\",function(e){var d=e.data;" +
                "if(!f||e.source!==f.contentWindow||!d||d.secret!==\"" + key + "\"||d.message!==\"height\")return;" +
                "var h=parseInt(d.value,10);if(h>0)f.style.height=Math.min(Math.max(h," + MIN + ")," + MAX + ")+\"px\"})})" +
                "(document.querySelector('iframe[data-djs-embed=\"" + key + "\"]'));</" + "script>";
            return frame + "\n" + script;
        };

        // Quelle aus frame-ancestors als Host (ohne Schema, Port und Pfad); "*" und reine Schemata erlauben alles
        const source = (value, host) => {
            const text = value.toLowerCase();
            if (text === "'self'") return host;
            if (text === "*" || /^[a-z][a-z0-9+.-]*:$/.test(text)) return "*";
            if (text.startsWith("'")) return "";
            return text.replace(/^[a-z][a-z0-9+.-]*:\/\//, "").replace(/[/?#].*$/, "").replace(/:(\d+|\*)$/, "");
        };

        /**
         * Wo zeigt ein Browser die Einbettung? Aus den Kopfzeilen der Antwort:
         *   { mode: "any" }                  ueberall
         *   { mode: "self" }                 nur auf Seiten dieser Website
         *   { mode: "list", hosts: [...] }   nur auf diesen Websites
         *   { mode: "none" }                 nirgends
         * frame-ancestors geht vor X-Frame-Options. Mehrere Richtlinien muessen alle zustimmen
         * (Schnittmenge). X-Frame-Options wie im HTML-Standard: mehrere verschiedene Werte mit
         * DENY, SAMEORIGIN oder ALLOWALL sperren, unbekannte Werte allein sperren nichts.
         */
        const frameRule = (csp, xfo, host) => {
            host = String(host || "").toLowerCase().replace(/:\d+$/, "");
            const policies = String(csp || "")
                .split(",")
                .map((policy) => {
                    const directive = policy
                        .split(";")
                        .map((part) => part.trim().split(/\s+/))
                        .find((parts) => parts[0].toLowerCase() === "frame-ancestors");
                    return directive ? directive.slice(1) : null;
                })
                .filter(Boolean);
            if (!policies.length) {
                const values = [...new Set(String(xfo || "").split(",").map((value) => value.trim().toLowerCase()).filter(Boolean))];
                if (values.length > 1) return values.some((value) => ["deny", "sameorigin", "allowall"].includes(value)) ? { mode: "none" } : { mode: "any" };
                if (values[0] === "deny") return { mode: "none" };
                if (values[0] === "sameorigin") return { mode: "self" };
                return { mode: "any" };
            }
            let hosts = null;
            for (const sources of policies) {
                const list = [...new Set(sources.map((value) => source(value, host)).filter(Boolean))];
                if (list.includes("*")) continue;
                hosts = hosts === null ? list : hosts.filter((entry) => list.includes(entry));
            }
            if (hosts === null) return { mode: "any" };
            if (!hosts.length) return { mode: "none" };
            if (hosts.length === 1 && hosts[0] === host) return { mode: "self" };
            return { mode: "list", hosts };
        };

        return { snippet, frameRule, secret };
    })();

    function initToolEmbed() {
        const dialog = doc.getElementById("tool-embed-dialog");
        const code = dialog?.querySelector("[data-embed-code]");
        const base = dialog?.dataset.embedUrl || "";
        if (!dialog || !code || !base) return;
        const schemes = Array.from(dialog.querySelectorAll("[data-embed-scheme]"));
        const preview = dialog.querySelector("[data-embed-preview]");
        const copy = dialog.querySelector("[data-embed-copy]");
        const note = dialog.querySelector("[data-embed-note]");
        let key = "";

        const scheme = () => (schemes.find((button) => button.getAttribute("aria-pressed") === "true") || schemes[0])?.dataset.embedScheme || "auto";
        const url = () => base + (base.includes("?") ? "&" : "?") + "scheme=" + scheme();
        // Rundung der Rahmen dieser Seite (--radius-box) in Pixeln - der Rahmen auf der fremden Seite sieht dann aus wie hier
        const radius = () => {
            const probe = doc.createElement("div");
            probe.style.cssText = "position:absolute;visibility:hidden;border-radius:var(--radius-box,0)";
            doc.body.appendChild(probe);
            const value = parseFloat(getComputedStyle(probe).borderTopLeftRadius) || 0;
            probe.remove();
            return value;
        };
        const render = () => {
            code.value = embedKit.snippet({ url: url(), title: dialog.dataset.embedTitle || "", height: Number(dialog.dataset.embedHeight) || 640, secret: key, radius: radius() });
            if (preview) preview.href = url();
        };

        // Beim ersten Oeffnen: Wo laesst der Server Einbettungen zu? Gefragt wird die Adresse der Einbettung selbst.
        let asked = false;
        const ask = () => {
            if (asked || !note || typeof fetch !== "function") return;
            asked = true;
            fetch(base, { method: "HEAD", credentials: "same-origin", cache: "no-store" })
                .then((response) => {
                    const rule = embedKit.frameRule(response.headers.get("content-security-policy"), response.headers.get("x-frame-options"), window.location.host);
                    const text = note.querySelector("[data-embed-note-text]");
                    if (rule.mode === "any" || !text) return;
                    text.textContent = rule.mode === "list" ? (note.dataset.list || "").replace("%s", rule.hosts.join(", ")) : note.dataset[rule.mode] || "";
                    note.hidden = false;
                })
                .catch(() => {
                    asked = false;
                });
        };

        const open = () => {
            key = embedKit.secret(window.crypto.getRandomValues(new Uint8Array(10)));
            render();
            ask();
        };
        doc.querySelectorAll('[data-dialog-open="tool-embed-dialog"]').forEach((button) => button.addEventListener("click", open));

        schemes.forEach((button) =>
            button.addEventListener("click", () => {
                schemes.forEach((other) => other.setAttribute("aria-pressed", String(other === button)));
                render();
            }),
        );

        // Kopieren: Zwischenablage, sonst markieren - dann kopiert der Besucher selbst
        let reset = 0;
        copy?.addEventListener("click", () => {
            const label = copy.querySelector("[data-embed-label]");
            const done = () => {
                if (!label) return;
                label.dataset.text = label.dataset.text || label.textContent;
                label.textContent = copy.dataset.copied || label.dataset.text;
                clearTimeout(reset);
                reset = setTimeout(() => (label.textContent = label.dataset.text), 2500);
            };
            const select = () => {
                code.focus();
                code.select();
            };
            if (navigator.clipboard?.writeText) navigator.clipboard.writeText(code.value).then(done, select);
            else select();
        });
        code.addEventListener("focus", () => code.select());
    }

    const init = () => {
        initToolFilter();
        initToolFavorites();
        initToolHub();
        initCountNudge();
        initToolDrawers();
        initTableTools();
        initToolApp();
        initToolEmbed();
    };

    if (doc.readyState === "loading") {
        doc.addEventListener("DOMContentLoaded", init, { once: true });
    } else {
        init();
    }
})();
