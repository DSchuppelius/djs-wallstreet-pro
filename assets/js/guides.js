/*
 * Ratgeber (Inhaltstyp des Post-Types-Plugins): Schritte abhaken, Werte notieren, zwischen Strecke und Werkbank
 * wechseln, Tools beim Schritt aufklappen, angefangene Ratgeber in der Uebersicht. Eigenes Modul, geladen von
 * functions/theme/guides.php.
 *
 *  1. Stand eines Ratgebers (guideState) - rein rechnend, ohne DOM
 *  2. Speicher: localStorage, nur im Browser des Besuchers. Geschrieben wird erst, wenn jemand etwas
 *     abhakt oder eintraegt; sind alle Haken und Werte weg, verschwindet auch der Eintrag
 *  3. Seite eines Ratgebers (template-parts/guide/single.php, sheet.php)
 *  4. Tools beim Schritt (djs_guide_tool_html)
 *  5. Listen: erledigte Punkte, "Weitermachen" (template-parts/guide/archive.php)
 */
(() => {
    "use strict";

    const doc = document;
    const root = doc.documentElement;

    /* ------------------------------------------------------------------
     * 1. Stand (tests/guide-state.test.mjs liest diesen Block)
     *    { d: [Kennungen erledigter Schritte], v: {Kennung: Wert}, a: Kennung des Schritts der Werkbank,
     *      m: "1101" je Schritt, x: { i, t } naechster offener Schritt, s: Zeitpunkt }
     *    m und x braucht die Uebersicht: Sie kennt die Schritte nicht, nur ihre Zahl.
     * ---------------------------------------------------------------- */
    const guideState = (() => {
        const empty = () => ({ d: [], v: {}, a: "", m: "", x: null, s: 0 });
        const text = (value) => (typeof value === "string" ? value : "");

        /** Aus dem Speicher: Was nicht passt (andere Version, von Hand geaendert), faellt weg. */
        const parse = (raw) => {
            let data;
            try {
                data = JSON.parse(raw);
            } catch (e) {
                return empty();
            }
            if (!data || typeof data !== "object" || Array.isArray(data)) return empty();
            const values = data.v && typeof data.v === "object" && !Array.isArray(data.v) ? data.v : {};
            return {
                d: Array.isArray(data.d) ? [...new Set(data.d.filter((key) => typeof key === "string"))] : [],
                v: Object.fromEntries(Object.entries(values).filter(([, value]) => typeof value === "string" && value !== "")),
                a: text(data.a),
                m: /^[01]+$/.test(text(data.m)) ? data.m : "",
                x: data.x && Number.isInteger(data.x.i) && data.x.i >= 0 && typeof data.x.t === "string" ? { i: data.x.i, t: data.x.t } : null,
                s: Number(data.s) || 0,
            };
        };

        const isEmpty = (state) => !state.d.length && !Object.keys(state.v).length;
        const has = (state, key) => state.d.includes(key);
        const tick = (state, key, on) => ({ ...state, d: on ? [...new Set([...state.d, key])] : state.d.filter((other) => other !== key) });
        const note = (state, key, value) => {
            const values = { ...state.v };
            if (value) values[key] = value;
            else delete values[key];
            return { ...state, v: values };
        };

        /** Wie viele der Schritte [{ key, name }] erledigt sind und welcher als naechster offen ist (-1: keiner). */
        const count = (state, steps) => steps.filter((step) => has(state, step.key)).length;
        const nextOpen = (state, steps) => steps.findIndex((step) => !has(state, step.key));

        /** Ergaenzt, was die Uebersicht braucht. now: Zeitpunkt in Millisekunden. */
        const stamp = (state, steps, now) => {
            const open = nextOpen(state, steps);
            return { ...state, m: steps.map((step) => (has(state, step.key) ? "1" : "0")).join(""), x: open < 0 ? null : { i: open, t: steps[open].name }, s: now };
        };

        /** Angefangene Ratgeber aus [{ item, state }], zuletzt benutzte zuerst: etwas ist erledigt, aber nicht alles. */
        const started = (list) => list.filter(({ state }) => state.m.includes("1") && state.x).sort((a, b) => b.state.s - a.state.s);

        return { empty, parse, isEmpty, has, tick, note, count, nextOpen, stamp, started };
    })();

    /* ------------------------------------------------------------------
     * 2. Speicher
     * ---------------------------------------------------------------- */
    const PREFIX = "djs-guide:";
    const load = (key) => {
        try {
            return guideState.parse(window.localStorage.getItem(PREFIX + key));
        } catch (e) {
            return guideState.empty();
        }
    };
    const save = (key, state) => {
        try {
            if (guideState.isEmpty(state)) window.localStorage.removeItem(PREFIX + key);
            else window.localStorage.setItem(PREFIX + key, JSON.stringify(state));
        } catch (e) {
            // Speicher gesperrt oder voll: Haken gelten dann nur, solange die Seite offen ist
        }
    };

    const fill = (text, ...values) => values.reduce((out, value, i) => out.replace("%" + (i + 1) + "$s", String(value)), text || "");

    /** Ein Feld liefert 2026-12-19 und 95.88; gezeigt wird beides in der Schreibweise der Seite. */
    const shown = (value, type) => {
        if (!value) return "";
        const locale = root.lang || undefined;
        const date = type === "date" ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(value) : null;
        if (date) return new Date(+date[1], date[2] - 1, +date[3]).toLocaleDateString(locale, { day: "2-digit", month: "2-digit", year: "numeric" });
        return type === "number" && Number.isFinite(Number(value)) ? Number(value).toLocaleString(locale, { maximumFractionDigits: 12 }) : value;
    };

    /* ------------------------------------------------------------------
     * 3. Seite eines Ratgebers
     * ---------------------------------------------------------------- */
    function initGuide(box) {
        const key = box.dataset.guide;
        const all = (selector) => Array.from(box.querySelectorAll(selector));
        const one = (selector) => box.querySelector(selector);
        const nodes = all("[data-guide-step]");
        const steps = nodes.map((node) => ({ key: node.dataset.guideStep, name: node.dataset.name || "" }));
        if (!steps.length) return;

        const bench = one(".guide-bench");
        const segments = all("[data-guide-go]");
        const before = one("[data-guide-before]");
        const back = one("[data-guide-back]");
        const next = one("[data-guide-next]");
        const chips = all(".catalog-views [data-view]");
        const status = doc.createElement("p");
        const nextText = next?.textContent || "";
        let state = load(key);
        let current = 0;

        const inBench = () => box.dataset.view === "bench";

        const draw = () => {
            const done = guideState.count(state, steps);
            nodes.forEach((node, i) => {
                const on = guideState.has(state, steps[i].key);
                node.classList.toggle("is-done", on);
                node.classList.toggle("is-current", i === current);
                node.querySelector("[data-guide-tick]")?.setAttribute("aria-pressed", String(on));
                const segment = segments[i];
                if (!segment) return;
                segment.classList.toggle("is-done", on);
                if (i === current && inBench()) segment.setAttribute("aria-current", "step");
                else segment.removeAttribute("aria-current");
            });

            const title = one("[data-guide-count]");
            if (title) {
                const words = fill(title.dataset.text, done, steps.length);
                if (title.textContent !== words) title.textContent = words;
            }
            const bar = one("[data-guide-bar]");
            if (bar) bar.style.width = (done / steps.length) * 100 + "%";
            const reset = one("[data-guide-reset]");
            if (reset) reset.hidden = !done;

            all("[data-guide-note]").forEach((node) => (node.textContent = shown(state.v[node.dataset.guideNote], node.dataset.type) || node.dataset.empty || ""));
            all("[data-guide-value]").forEach((field) => {
                const value = state.v[field.dataset.guideValue] || "";
                if (field !== doc.activeElement && field.value !== value) field.value = value;
            });
            const clear = one("[data-guide-clear]");
            if (clear) clear.hidden = !Object.keys(state.v).length;

            if (back) back.disabled = current === 0;
            if (next) {
                const on = guideState.has(state, steps[current].key);
                const others = steps.some((step, i) => i !== current && !guideState.has(state, step.key));
                const last = current === steps.length - 1;
                next.textContent = done === steps.length ? next.dataset.all : on ? next.dataset.skip : last && !others ? next.dataset.last : nextText;
                next.classList.toggle("is-finished", done === steps.length);
            }
        };

        const change = (changed) => {
            state = guideState.stamp(changed, steps, Date.now());
            save(key, state);
            draw();
        };

        /** Werkbank: zu einem Schritt; say: ihn auch ansagen */
        const go = (index, say) => {
            current = Math.max(0, Math.min(index, steps.length - 1));
            state = { ...state, a: steps[current].key };
            save(key, state);
            draw();
            if (say) status.textContent = segments[current]?.textContent || "";
            // Auf dem Telefon steht man nach einem langen Schritt weit unten: zurueck zum Anfang der Werkbank
            if (bench && bench.getBoundingClientRect().top < 0) bench.scrollIntoView({ block: "start" });
        };

        const setView = (view) => {
            box.dataset.view = view;
            chips.forEach((chip) => (chip.dataset.view === view ? chip.setAttribute("aria-current", "true") : chip.removeAttribute("aria-current")));
            // Die Strecke zeigt die Einleitung immer; an der Werkbank steht sie im Weg, sobald es losgegangen ist
            if (before) before.open = view !== "bench" || !state.d.length;
            draw();
        };

        box.addEventListener("click", (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const button = target.closest("[data-guide-tick]");
            if (button) {
                const step = steps[nodes.indexOf(button.closest("[data-guide-step]"))];
                if (step) change(guideState.tick(state, step.key, !guideState.has(state, step.key)));
            } else if (target.closest("[data-guide-reset] button")) {
                current = 0;
                change({ ...state, d: [], a: "" });
                one("[data-guide-count]")?.focus();
            } else if (target.closest("[data-guide-clear] button")) {
                change({ ...state, v: {} });
                one("#guide-notes-title")?.focus();
            } else if (target.closest("[data-guide-back]")) {
                go(current - 1, true);
            } else if (target.closest("[data-guide-next]")) {
                change(guideState.tick(state, steps[current].key, true));
                const open = guideState.nextOpen(state, steps);
                if (current < steps.length - 1) go(current + 1, true);
                else if (open >= 0) go(open, true);
            } else if (target.closest("[data-guide-go]") && inBench()) {
                event.preventDefault();
                go(Number(target.closest("[data-guide-go]").dataset.guideGo), true);
            } else if (target.closest("[data-guide-print]")) {
                window.print();
            } else {
                const chip = target.closest(".catalog-views [data-view]");
                if (!chip || chip.dataset.view === "sheet" || box.dataset.view === "sheet") return;
                event.preventDefault();
                window.history.replaceState(window.history.state, "", chip.href);
                setView(chip.dataset.view);
            }
        });

        box.addEventListener("input", (event) => {
            const field = event.target.closest?.("[data-guide-value]");
            if (field) change(guideState.note(state, field.dataset.guideValue, field.value.trim()));
        });

        // Pfeiltasten blaettern an der Werkbank - nicht, wo sie schon etwas bedeuten (Felder, Befehle, Einbettung)
        bench?.addEventListener("keydown", (event) => {
            const move = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
            if (!move || !inBench() || event.ctrlKey || event.metaKey || event.altKey || event.target.closest("input, select, textarea, pre, video, audio")) return;
            const index = current + move;
            if (index < 0 || index >= steps.length) return;
            event.preventDefault();
            const onSegment = event.target.closest("[data-guide-go]");
            go(index, !onSegment);
            if (onSegment) segments[index]?.focus();
        });

        // Dieselbe Anleitung in einem zweiten Fenster, oder zurueck aus dem Verlauf
        const refresh = () => {
            state = load(key);
            draw();
        };
        window.addEventListener("storage", (event) => event.key === PREFIX + key && refresh());
        window.addEventListener("pageshow", (event) => event.persisted && refresh());

        status.className = "screen-reader-text";
        status.setAttribute("role", "status");
        bench?.prepend(status);

        // Werkbank: der Schritt aus der Adresse (#step-3), sonst der zuletzt offene, sonst der erste offene
        const linked = nodes.findIndex((node) => node.id && "#" + node.id === window.location.hash);
        const kept = steps.findIndex((step) => step.key === state.a);
        current = Math.max(0, linked >= 0 ? linked : kept >= 0 ? kept : guideState.nextOpen(state, steps));
        if (box.dataset.view === "sheet") draw();
        else setView(box.dataset.view === "bench" ? "bench" : "route");
    }

    /* ------------------------------------------------------------------
     * 4. Tools beim Schritt: Der Knopf klappt die Einbettung auf und laedt sie erst dann. Ihre Hoehe meldet sie
     *    selbst (assets/js/tool-embed.js); angenommen wird sie nur aus genau diesem Rahmen mit seinem secret.
     * ---------------------------------------------------------------- */
    const frames = new Map();

    const scheme = () => (/-(light|dark)$/.exec(root.dataset.theme || "") || [])[1] || "auto";

    const openFrame = (tool) => {
        const secret = Array.from(window.crypto.getRandomValues(new Uint8Array(10)), (byte) => (byte % 36).toString(36)).join("");
        const url = tool.dataset.embed;
        const frame = doc.createElement("iframe");
        frame.className = "guide-tool__frame";
        frame.title = tool.dataset.title || "";
        frame.allow = "clipboard-write";
        frame.src = url + (url.includes("?") ? "&" : "?") + "scheme=" + scheme() + "#?secret=" + secret;
        frames.set(secret, frame);
        tool.querySelector(".guide-tool__panel").prepend(frame);
    };

    function initTools() {
        const tools = doc.querySelectorAll("[data-guide-tool]");
        if (!tools.length) return;
        window.addEventListener("message", (event) => {
            const frame = event.data && event.data.message === "height" ? frames.get(event.data.secret) : null;
            const height = parseInt(event.data?.value, 10);
            // Grenzen wie DJS_Tool_Embed::MIN_HEIGHT / MAX_HEIGHT
            if (frame && event.source === frame.contentWindow && height > 0) frame.style.height = Math.min(Math.max(height, 200), 5000) + "px";
        });
        tools.forEach((tool) => {
            const button = tool.querySelector("[aria-expanded]");
            button?.addEventListener("click", () => {
                const open = !tool.classList.contains("is-open");
                const top = button.getBoundingClientRect().top;
                tool.classList.toggle("is-open", open);
                button.setAttribute("aria-expanded", String(open));
                if (open && !tool.querySelector("iframe")) openFrame(tool);
                // Auf der Strecke macht ein offenes Tool auch den Text breiter (guides.css): Der Knopf bleibt, wo er ist
                window.scrollBy({ top: button.getBoundingClientRect().top - top, behavior: "instant" });
            });
        });
    }

    /* ------------------------------------------------------------------
     * 5. Listen
     * ---------------------------------------------------------------- */
    const dots = (box, map) => Array.from(box.children).forEach((dot, i) => dot.classList.toggle("is-done", map[i] === "1"));

    const make = (tag, className, text) => {
        const node = doc.createElement(tag);
        node.className = className;
        if (text) node.textContent = text;
        return node;
    };

    function initLists() {
        const cards = Array.from(doc.querySelectorAll("[data-guide-card]"));
        const section = doc.querySelector("[data-guide-continue]");
        const source = doc.querySelector("[data-guide-items]");
        if (!cards.length && !section) return;
        let items = [];
        try {
            items = JSON.parse(source?.textContent || "[]");
        } catch (e) {
            // ohne Daten bleibt "Weitermachen" weg
        }

        const update = () => {
            cards.forEach((card) => {
                const line = card.querySelector(".guide-dots");
                if (line) dots(line, load(card.dataset.guideCard).m);
            });
            if (!section) return;
            const started = guideState.started(items.map((item) => ({ item, state: load(item.k) }))).slice(0, 6);
            section.querySelector("ul").replaceChildren(
                ...started.map(({ item, state }) => {
                    const row = doc.createElement("li");
                    const link = make("a", "guide-continue__card");
                    link.href = item.u;
                    const line = make("span", "guide-dots");
                    line.setAttribute("aria-hidden", "true");
                    line.append(...Array.from(state.m.slice(0, 40), () => doc.createElement("i")));
                    dots(line, state.m);
                    link.append(make("strong", "", item.t), line, make("span", "", fill(section.dataset.next, state.x.i + 1, state.x.t)));
                    row.append(link);
                    return row;
                }),
            );
            section.hidden = !started.length;
        };
        update();
        window.addEventListener("pageshow", (event) => event.persisted && update());
        window.addEventListener("storage", update);
    }

    const init = () => {
        doc.querySelectorAll("[data-guide]").forEach(initGuide);
        initTools();
        initLists();
    };

    if (doc.readyState === "loading") doc.addEventListener("DOMContentLoaded", init, { once: true });
    else init();
})();
