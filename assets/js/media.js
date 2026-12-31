/*
 * Mediathek (Inhaltstyp des Post-Types-Plugins): Huelle im Regal, Abendprogramm, Filter im Katalog, Aufnahmen zum
 * Antippen, Gemerktes und Gesehenes. Eigenes Modul, geladen von functions/theme/media.php.
 *
 *  1. Rechnen (mediaTools): Programm, Filter, Stand des Besuchers - ohne DOM
 *  2. Speicher: localStorage, nur im Browser des Besuchers. Ist nichts mehr gemerkt, verschwindet der Eintrag
 *  3. Merken und Gesehen (marks.php), Schalter "Gemerkt" (kept.php), Zahl an der Leiste der Arten (kinds.php)
 *  4. Regal (shelf.php, cover.php)
 *  5. Abendprogramm (evening.php) und seine Leinwand (show.php)
 *  6. Katalog (catalog.php, line.php)
 *  7. Aufnahmen (sounds.php, pad.php) und das Brett der Zitate (quotes.php)
 *  8. Player von aussen (player.php): laden erst auf Knopfdruck, wenn noetig erst nach der Einwilligung
 *  9. Filmtipps (films.php): Text und Trailer unter der Reihe des Plakats
 * 10. Eigene Videos (own.php, stage.php): Leinwand und Filmstreifen
 * 11. Musik (music.php): eine Platte auflegen, aus der Kiste (crates.php) oder der Sammlung (collection.php)
 * Angaben zu den Videos: djs/v1/media (djs_media_suggestion), geholt erst, wenn sie jemand braucht.
 */
(() => {
    "use strict";

    const doc = document;
    const root = doc.documentElement;

    /* ------------------------------------------------------------------
     * 1. Rechnen (tests/media-tools.test.mjs liest diesen Block)
     * ---------------------------------------------------------------- */
    const mediaTools = (() => {
        /** Stand des Besuchers: { keep: { "blog:beitrag": 1 }, seen: {...} }. Was nicht passt, faellt weg. */
        const parse = (raw) => {
            let data = null;
            try {
                data = JSON.parse(raw);
            } catch (e) {
                // unbrauchbar: wie leer
            }
            const keys = (list) => Object.fromEntries((list && typeof list === "object" && !Array.isArray(list) ? Object.keys(list) : []).filter((key) => /^\d+:\d+$/.test(key)).map((key) => [key, 1]));
            return { keep: keys(data && data.keep), seen: keys(data && data.seen) };
        };
        const isEmpty = (marks) => !Object.keys(marks.keep).length && !Object.keys(marks.seen).length;
        const toggle = (marks, mark, key) => {
            const list = { ...marks[mark] };
            if (list[key]) delete list[key];
            else list[key] = 1;
            return { ...marks, [mark]: list };
        };

        /** Zufallszahlen mit festem Anfang (mulberry32): gleicher Anfang, gleiche Folge. */
        const random = (seed) => () => {
            seed = (seed + 0x6d2b79f5) | 0;
            let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
            t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        };
        const daySeed = (date) => date.getFullYear() * 10000 + (date.getMonth() + 1) * 100 + date.getDate();

        /**
         * Programm aus [{ m Minuten, g Thema }]: hoechstens fuenf Videos, zusammen moeglichst genau $span Minuten lang, zwei zum selben
         * Thema nicht hintereinander (ausser es gibt nur eins). Das beste aus vielen Versuchen.
         */
        const plan = (seed, pool, span) => {
            const next = random(seed);
            const mixed = new Set(pool.map((item) => item.g)).size > 1;
            let best = [];
            let off = Infinity;
            for (let round = 0; round < 500 && pool.length && off > 2; round++) {
                const pick = [];
                let left = span + 4;
                for (let n = 0; n < 14 && pick.length < 5; n++) {
                    const item = pool[Math.floor(next() * pool.length)];
                    if (item.m <= left && !pick.includes(item) && !(mixed && pick.length && pick[pick.length - 1].g === item.g)) {
                        pick.push(item);
                        left -= item.m;
                    }
                }
                const sum = pick.reduce((all, item) => all + item.m, 0);
                // Ein einziges langes Video ist kein Programm
                const miss = Math.abs(span - sum) + (pick.length < 2 && span > 60 ? 30 : 0);
                if (pick.length && miss < off) {
                    off = miss;
                    best = pick;
                }
            }
            return best;
        };

        /** Ein anderes Video aehnlicher Laenge, das noch nicht im Programm steht; null ohne Ersatz. */
        const replacement = (pool, program, old, next) => {
            const fits = (room) => pool.filter((item) => !program.includes(item) && Math.abs(item.m - old.m) <= room);
            const list = fits(6).length ? fits(6) : fits(15);
            return list.length ? list[Math.floor(next() * list.length)] : null;
        };

        /**
         * Ein Programm als Folge einzelner Videos: Ein Mehrteiler (q) wird zu seinen Teilen; part und of sagen, der wievielte
         * von wie vielen es ist.
         */
        const clips = (program) => program.flatMap((item) => (item.q ? item.q.map((one, n) => ({ ...item, ...one, part: n + 1, of: item.q.length })) : [item]));

        const minutes = (time) => {
            const [h, m] = time.split(":").map(Number);
            return h * 60 + m;
        };
        const clock = (total) => [Math.floor(total / 60) % 24, total % 60].map((part) => String(part).padStart(2, "0")).join(":");
        /** Vorschlag fuer den Beginn (Minuten seit Mitternacht): 20:15, abends danach die naechsten vollen fuenf Minuten. */
        const evening = (now) => Math.max(1215, Math.ceil(now / 5) * 5);

        /**
         * Uhrzeiten, waehrend das Programm laeuft: left Minuten bis zum Ende des laufenden Videos (Nummer at), now Minuten
         * seit Mitternacht. starts: Beginn der folgenden, null fuer das laufende und die davor.
         */
        const upcoming = (program, at, left, now) => {
            let next = now + left;
            const starts = program.map((item, n) => {
                if (n <= at) return null;
                next += item.m;
                return Math.round(next - item.m);
            });
            return { starts, end: Math.round(next) };
        };

        /** Nachricht des Players von YouTube: { state, time, length, error } - nur, was darin steht; null bei allem anderen. */
        const heard = (raw) => {
            let data = null;
            try {
                data = typeof raw === "string" ? JSON.parse(raw) : null;
            } catch (e) {
                // nicht vom Player
            }
            if (!data || typeof data !== "object") return null;
            const info = data.info;
            const out = {};
            if (data.event === "onError") out.error = Number(info) || 1;
            else if (data.event === "onStateChange") out.state = Number(info);
            else if ((data.event === "infoDelivery" || data.event === "initialDelivery") && info && typeof info === "object") {
                [["state", "playerState"], ["time", "currentTime"], ["length", "duration"]].forEach(([name, key]) => typeof info[key] === "number" && (out[name] = info[key]));
            }
            return Object.keys(out).length ? out : null;
        };

        /**
         * Gemerkter Stand des Abendprogramms (Text aus dem Speicher); null, wenn er von einem anderen Tag oder einer anderen
         * Seite ist. show.at zaehlt die einzelnen Videos (clips), show.keys nennt die Eintraege.
         */
        const session = (raw, day, page) => {
            let data = null;
            try {
                data = JSON.parse(raw);
            } catch (e) {
                // unbrauchbar: wie leer
            }
            const keys = (list) => Array.isArray(list) && list.every((key) => /^\d+:\d+$/.test(key));
            if (!data || data.day !== day || data.page !== page || !keys(data.keys)) return null;
            const show = data.show && keys(data.show.keys) && data.show.keys.length && Number.isInteger(data.show.at) && data.show.at >= 0 ? data.show : null;
            return { ...data, topics: Array.isArray(data.topics) ? data.topics : [], show };
        };

        /** Suchtext: klein, ohne Punkte und Akzente auf den Buchstaben ("Universitat" findet "Universität"), ohne Apostrophe ("dont" findet "Don’t"). */
        const plain = (text) => text.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f'’‘`´]/g, "").replace(/ß/g, "ss");
        const words = (text) => plain(text).split(/\s+/).filter(Boolean);

        const inBin = (length, bin) => length > 0 && length >= bin.from && (!bin.to || length < bin.to);

        /**
         * Zeilen des Katalogs filtern. rows: [{ topics, source, minutes, gone, key, text }], state: { topic, source, words,
         * keep, seen, bins }. Rueckgabe: sichtbare Zeilen und die Zahl je Saeule (ohne die Wahl der Saeulen selbst).
         * Verschwundene haben weder Laufzeit noch Sender: Filtert jemand danach, fallen sie weg.
         */
        const filter = (rows, state, bins, marks) => {
            const base = rows.filter((row) =>
                (!state.topic || row.topics.includes(state.topic)) && (!state.source || (!row.gone && row.source === state.source))
                && (!state.keep || marks.keep[row.key]) && (!state.seen || !marks.seen[row.key]) && state.words.every((word) => row.text.includes(word)));
            const chosen = state.bins.map((n) => bins[n]);
            return {
                counts: bins.map((bin) => base.filter((row) => !row.gone && inBin(row.minutes, bin)).length),
                rows: chosen.length ? base.filter((row) => !row.gone && chosen.some((bin) => inBin(row.minutes, bin))) : base,
            };
        };

        /** Reihenfolgen; ohne Laufzeit bzw. Frist ans Ende, sonst wie ausgeliefert (neueste zuerst). */
        const ORDER = {
            new: (a, b) => a.n - b.n,
            short: (a, b) => (a.minutes || 1e6) - (b.minutes || 1e6) || a.n - b.n,
            long: (a, b) => b.minutes - a.minutes || a.n - b.n,
            end: (a, b) => (a.until || "9").localeCompare(b.until || "9") || a.n - b.n,
        };

        /** Wie viele Eintraege gemerkt sind. keys: alle Schluessel in Kurzform (djs_media_keys), "1:12.13 5:3". */
        const kept = (keys, keep) => keys.split(" ").filter(Boolean).reduce((sum, part) => {
            const [blog, ids] = part.split(":");
            return sum + ids.split(".").filter((id) => keep[blog + ":" + id]).length;
        }, 0);

        /**
         * Breiten der Trennkarten an der Plakatwand, damit jede Reihe voll ist - dieselbe Rechnung wie
         * djs_media_wall_spans(), fuer die Wand, die nur Gemerktes zeigt. sizes: Plakate je Gruppe.
         */
        const wallSpans = (sizes, cols) => {
            let best = new Map([[0, [0, []]]]);
            sizes.forEach((size) => {
                const next = new Map();
                best.forEach(([cost, spans], at) => {
                    for (let span = 1; at + span <= cols; span++) {
                        const end = (at + span + size) % cols;
                        const total = cost + (span - 1) ** 2;
                        if (!next.has(end) || total < next.get(end)[0]) next.set(end, [total, [...spans, span]]);
                    }
                });
                best = next;
            });
            return best.has(0) ? best.get(0)[1] : sizes.map(() => 1);
        };

        /**
         * Zitate filtern. rows: [{ key, source, text }], state: { film (null alle, "" ohne Angabe), words, kept }.
         * Rueckgabe: die passenden Zeilen und die Zahl je Film (ohne die Wahl des Films selbst).
         */
        const quotes = (rows, state, keep) => {
            const base = rows.filter((row) => (!state.kept || keep[row.key]) && state.words.every((word) => row.text.includes(word)));
            const counts = new Map();
            base.forEach((row) => counts.set(row.source, (counts.get(row.source) || 0) + 1));
            return { all: base.length, counts, rows: state.film === null ? base : base.filter((row) => row.source === state.film) };
        };

        /* Huellen und Kassetten (Customizer: Theme-Stil) stehen aufgefaechert in der Kiste, eine Vorderseite je
         * Reihe steht offen, die folgenden derselben Reihe ruecken zur Seite. rows: je Platz die Reihe (ihre
         * Unterkante), null fuer einen verborgenen; hot: Platz unter Maus oder Tastatur, current: Platz der
         * aufgelegten (-1: keiner). Die aufgelegte steht offen, solange in ihrer Reihe keine andere gewaehlt ist -
         * fuer zwei reicht der Platz nicht. Zurueck kommt je Platz "", "open" oder "aside". */
        const fan = (rows, hot, current) => {
            const state = rows.map(() => "");
            const there = (at) => Number.isInteger(at) && at >= 0 && at < rows.length && rows[at] !== null;
            const open = there(hot) ? [hot] : [];
            if (there(current) && current !== hot && (!open.length || rows[current] !== rows[hot])) open.push(current);
            open.forEach((at) => {
                state[at] = "open";
                for (let i = at + 1; i < rows.length; i++) {
                    if (rows[i] === null) continue;
                    if (rows[i] !== rows[at]) break;
                    state[i] = "aside";
                }
            });
            return state;
        };

        return { parse, isEmpty, toggle, random, daySeed, plan, replacement, clips, minutes, clock, evening, upcoming, heard, session, plain, words, inBin, filter, ORDER, kept, wallSpans, quotes, fan };
    })();

    /* ------------------------------------------------------------------
     * 2. Speicher und Daten
     * ---------------------------------------------------------------- */
    const STORE = "djs-media";
    const load = () => {
        try {
            return mediaTools.parse(window.localStorage.getItem(STORE));
        } catch (e) {
            return mediaTools.parse("");
        }
    };
    let marks = load();
    const save = () => {
        try {
            if (mediaTools.isEmpty(marks)) window.localStorage.removeItem(STORE);
            else window.localStorage.setItem(STORE, JSON.stringify(marks));
        } catch (e) {
            // Speicher gesperrt oder voll: Gemerktes gilt dann nur, solange die Seite offen ist
        }
    };

    const requests = {};
    /** Liste der Videos (djs/v1/media), einmal je Seite; schlaegt es fehl, beim naechsten Mal noch einmal. */
    const items = (url) => {
        requests[url] = requests[url] || fetch(url, { credentials: "same-origin" })
            .then((response) => (response.ok ? response.json() : Promise.reject(new Error(String(response.status)))))
            .catch(() => {
                delete requests[url];
                return [];
            });
        return requests[url];
    };

    const make = (tag, className, text) => {
        const el = doc.createElement(tag);
        if (className) el.className = className;
        if (text !== undefined) el.textContent = text;
        return el;
    };
    const locale = root.lang || undefined;
    const longDate = (value) => {
        const [y, m, d] = value.split("-").map(Number);
        return new Date(y, m - 1, d).toLocaleDateString(locale, { day: "numeric", month: "long", year: "numeric" });
    };
    const calm = () => window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const glide = () => (calm() ? "auto" : "smooth");

    /* ------------------------------------------------------------------
     * 3. Merken und Gesehen
     * ---------------------------------------------------------------- */
    const listeners = [];
    const paintMarks = (box) => {
        const key = box.dataset.mediaMarks;
        box.querySelectorAll("[data-media-mark]").forEach((button) => {
            const on = !!marks[button.dataset.mediaMark][key];
            const icon = button.querySelector("[data-on]");
            button.setAttribute("aria-pressed", String(on));
            if (icon) icon.textContent = on ? icon.dataset.on : icon.dataset.off;
        });
    };
    const setMarks = (box, key) => {
        box.dataset.mediaMarks = key;
        paintMarks(box);
    };

    // Ruecken, Plakate, Bilder und Platten einer Uebersicht: Band und Haken (media.css), auch als Wort fuer Screenreader.
    // Zeilen des Katalogs und Tasten tragen dafuer eigene Knoepfe
    const ITEMS = "[data-media]:not(.media-line, .media-pad)";
    const library = doc.querySelector("[data-media-library]");
    const paintItem = (item) => {
        const on = ["keep", "seen"].filter((mark) => marks[mark][item.dataset.media]);
        item.classList.toggle("is-kept", on.includes("keep"));
        item.classList.toggle("is-seen", on.includes("seen"));
        let note = item.querySelector("[data-media-state]");
        if (!on.length) {
            if (note) note.remove();
            return;
        }
        if (!note) {
            note = make("span", "screen-reader-text");
            note.dataset.mediaState = "";
            item.append(note);
        }
        note.textContent = on.map((mark) => ", " + library.dataset[mark === "keep" ? "textKeep" : "textSeen"]).join("");
    };
    const paintItems = (box, key) => library && box.querySelectorAll(ITEMS).forEach((item) => (!key || item.dataset.media === key) && paintItem(item));

    /** Zahl des Gemerkten an der Leiste der Arten. */
    const paintKinds = () => doc.querySelectorAll("[data-media-kept]").forEach((badge) => {
        const n = mediaTools.kept(badge.dataset.mediaKept, marks.keep);
        const number = make("span", "", n.toLocaleString(locale));
        number.setAttribute("aria-hidden", "true");
        badge.replaceChildren(number, make("span", "screen-reader-text", ", " + badge.dataset.text.replace("%s", n)));
        badge.hidden = !n;
    });

    const paint = (key) => {
        doc.querySelectorAll("[data-media-marks]").forEach((box) => (!key || box.dataset.mediaMarks === key) && paintMarks(box));
        paintItems(doc, key);
        paintKinds();
        listeners.forEach((listener) => listener(key));
    };

    /** Wahl in der Adresse: Zurueck von einem Eintrag, neu laden und weitergeben behalten sie. Leere Werte fallen weg. */
    const remember = (values) => {
        const url = new URL(window.location.href);
        Object.entries(values).forEach(([name, value]) => (value ? url.searchParams.set(name, value) : url.searchParams.delete(name)));
        window.history.replaceState(null, "", url);
    };
    const asked = (name) => new URLSearchParams(window.location.search).get(name) || "";

    /** "2 von 120" statt der ganzen Zahl, solange nur Gemerktes zu sehen ist; n = null stellt sie wieder hin. */
    const paintPart = (node, n) => {
        if (!node) return;
        node.dataset.all = node.dataset.all ?? node.textContent;
        node.textContent = n === null ? node.dataset.all : node.dataset.of.replace("%s", n.toLocaleString(locale));
    };

    /**
     * Schalter "Gemerkt" einer Uebersicht: show(true) laesst dort nur Gemerktes stehen, show(false) wieder alles. Ist
     * nichts gemerkt, steht vor area ein Hinweis.
     */
    const onlyKept = (area, show) => {
        const button = doc.querySelector("[data-media-only]");
        if (!button) return;
        const none = make("p", "media-none");
        none.setAttribute("role", "status");
        area.before(none);
        let on = asked("keep") === "1";
        let used = on;
        const draw = () => {
            const n = mediaTools.kept(button.dataset.mediaOnly, marks.keep);
            button.querySelector("[data-media-number]").textContent = n.toLocaleString(locale);
            button.setAttribute("aria-pressed", String(on));
            none.textContent = on && !n ? button.dataset.none : "";
            if (used) show(on);
        };
        button.addEventListener("click", () => {
            on = !on;
            used = true;
            remember({ keep: on ? "1" : "" });
            draw();
        });
        listeners.push(draw);
        draw();
    };

    // Spalten einer Wand je Breite (DJS_MEDIA_WALL_COLUMNS, media.css)
    const COLUMNS = [8, 6, 4, 3, 2];
    /**
     * Wand aus Karten, jede vor ihren Plakaten oder Platten (films.php, collection.php): on laesst nur Gemerktes stehen.
     * Gruppen ohne Band verschwinden, die uebrigen Karten bekommen neue Breiten, damit keine Luecke bleibt.
     */
    const keptWall = (wall) => {
        const groups = [];
        [...wall.children].forEach((cell) => (cell.matches(".media-wall__card") ? groups.push({ card: cell, style: cell.style.cssText, items: [] }) : groups[groups.length - 1].items.push(cell)));
        return (on) => {
            const left = groups.map((group) => {
                group.items.forEach((item) => (item.hidden = on && !marks.keep[item.dataset.media]));
                const n = group.items.filter((item) => !item.hidden).length;
                group.card.hidden = !n;
                group.card.style.cssText = group.style;
                paintPart(group.card.querySelector("[data-of]"), on ? n : null);
                return { card: group.card, n };
            }).filter((group) => group.n);
            if (on) COLUMNS.forEach((cols) => mediaTools.wallSpans(left.map((group) => group.n), cols).forEach((span, n) => left[n].card.style.setProperty("--s" + cols, span)));
        };
    };

    /* ------------------------------------------------------------------
     * 4. Regal
     * ---------------------------------------------------------------- */
    function initShelf(shelf) {
        const template = doc.querySelector("template[data-media-cover]");
        const source = shelf.dataset.source;
        let cover = null;
        let opened = null;

        const fit = (board) => {
            const row = board.querySelector("[data-media-row]");
            const move = board.querySelector(".media-plank__move");
            if (move) move.hidden = row.scrollWidth <= row.clientWidth + 1;
        };
        // Ein Brett hat bis zu hundert Ruecken: Nur einer liegt auf der Tabulator-Reihe, die uebrigen erreicht man mit den Pfeilen
        const linksOf = (row) => [...row.querySelectorAll("a")].filter((link) => !link.closest("li").hidden);
        const enter = (board) => linksOf(board.querySelector("[data-media-row]")).forEach((link, n) => (link.tabIndex = n ? -1 : 0));
        const initBoard = (board) => {
            board.querySelectorAll(".media-spine").forEach((spine) => spine.setAttribute("aria-expanded", "false"));
            paintItems(board);
            enter(board);
            fit(board);
        };
        const boards = () => shelf.querySelectorAll(".media-board");
        boards().forEach(initBoard);
        window.addEventListener("resize", () => boards().forEach(fit));

        const close = (focus) => {
            if (!cover) return;
            cover.remove();
            opened.setAttribute("aria-expanded", "false");
            if (focus) opened.focus();
            cover = opened = null;
        };

        const fill = (item) => {
            const set = (name, value) => cover.querySelectorAll(`[data-fill="${name}"]`).forEach((el) => {
                el.textContent = value;
                const line = el.closest("li") || (el.matches("p") ? el : null);
                if (line) line.hidden = !value;
            });
            set("title", item.t);
            set("series", item.r);
            set("prime", item.m ? item.m + "′" : "");
            set("length", item.a);
            set("source", item.o);
            const until = cover.querySelector('[data-fill="until"]').closest("li");
            set("until", item.e ? until.dataset.label.replace("%s", longDate(item.e)) : "");
            set("text", item.d);
            const dial = cover.querySelector(".media-dial");
            dial.replaceChildren();
            for (let rest = Math.min(item.m, 180); rest > 0; rest -= 60) {
                const part = make("i");
                part.style.setProperty("--m", Math.min(rest, 60));
                dial.append(part);
            }
        };

        const open = (spine) => {
            const same = opened === spine;
            close(same);
            if (same) return;
            opened = spine;
            spine.setAttribute("aria-expanded", "true");
            cover = template.content.firstElementChild.cloneNode(true);
            const own = cover;
            const ink = /media-ink-\d+/.exec(spine.className);
            cover.querySelector(".media-front").classList.add(ink ? ink[0] : "media-ink-0");
            cover.querySelector('[data-fill="url"]').href = spine.href;
            setMarks(cover.querySelector("[data-media-marks]"), spine.dataset.media);
            // Titel und Laufzeit stehen schon am Ruecken, der Rest kommt gleich dazu
            const minutes = parseInt(spine.querySelector(".media-spine__min").textContent.replace(/\D/g, ""), 10) || 0;
            fill({ t: spine.querySelector(".media-spine__title").textContent, r: "", m: minutes, a: "", o: "", e: "", d: "" });
            spine.closest(".media-board").append(cover);
            const title = cover.querySelector(".media-cover__title");
            title.focus({ preventScroll: true });
            cover.scrollIntoView({ block: "nearest", behavior: glide() });
            items(source).then((list) => {
                const item = list.find((one) => one.k === spine.dataset.media);
                if (item && cover === own) fill(item);
            });
        };

        // Wer ueber das Regal faehrt, wird gleich etwas herausziehen
        shelf.addEventListener("pointerover", () => items(source), { once: true });

        shelf.addEventListener("click", (event) => {
            const spine = event.target.closest(".media-spine");
            if (spine && !event.defaultPrevented && event.button === 0 && !(event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) {
                event.preventDefault();
                open(spine);
                return;
            }
            if (event.target.closest("[data-media-close]")) close(true);
            const move = event.target.closest("[data-media-move]");
            if (move) {
                const row = move.closest(".media-board").querySelector("[data-media-row]");
                row.scrollBy({ left: Number(move.dataset.mediaMove) * row.clientWidth * 0.8, behavior: glide() });
            }
        });

        shelf.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && cover) {
                close(true);
                return;
            }
            const link = event.target.closest("[data-media-row] a");
            if (!link || !["ArrowLeft", "ArrowRight", "Home", "End"].includes(event.key)) return;
            const links = linksOf(link.closest("[data-media-row]"));
            const at = links.indexOf(link);
            const next = { ArrowLeft: at - 1, ArrowRight: at + 1, Home: 0, End: links.length - 1 }[event.key];
            if (!links[next]) return;
            event.preventDefault();
            link.tabIndex = -1;
            links[next].tabIndex = 0;
            links[next].focus();
        });

        // Die uebrigen Bretter, ohne neu zu laden; klappt das nicht, fuehrt der Link dorthin
        const all = doc.querySelector("[data-media-all]");
        let rest = null;
        const loadRest = () => {
            all.setAttribute("aria-busy", "true");
            rest = rest || fetch(all.href, { credentials: "same-origin" })
                .then((response) => (response.ok ? response.text() : Promise.reject(new Error(String(response.status)))))
                .then((html) => {
                    const page = new DOMParser().parseFromString(html, "text/html");
                    const more = [...page.querySelectorAll("[data-media-shelf] .media-board")].slice(boards().length);
                    if (!more.length) throw new Error("leer");
                    more.forEach((board) => {
                        shelf.append(doc.adoptNode(board));
                        initBoard(board);
                    });
                    all.closest("p").remove();
                    // Zurueck von einem Video: Alle Bretter sind wieder da
                    remember(Object.fromEntries(new URL(all.href).searchParams));
                    return more;
                })
                .catch((error) => {
                    rest = null;
                    throw error;
                });
            return rest;
        };
        if (all) {
            all.addEventListener("click", (event) => {
                if (!plainClick(event)) return;
                event.preventDefault();
                loadRest().then((more) => linksOf(more[0].querySelector("[data-media-row]"))[0].focus({ preventScroll: true })).catch(() => {
                    window.location.href = all.href;
                });
            });
        }

        // Nur Gemerktes: Bretter ohne Band verschwinden. Es kann auch auf einem Brett stehen, das noch nicht geladen ist
        const showKept = (on) => {
            if (opened && on && !marks.keep[opened.dataset.media]) close(false);
            boards().forEach((board) => {
                const cells = [...board.querySelectorAll("[data-media-row] > li")];
                cells.forEach((cell) => {
                    const spine = cell.querySelector(".media-spine");
                    cell.hidden = on && !(spine && marks.keep[spine.dataset.media]);
                });
                const n = cells.filter((cell) => !cell.hidden).length;
                board.hidden = on && !n;
                paintPart(board.querySelector("[data-of]"), on ? n : null);
                enter(board);
                fit(board);
            });
        };
        onlyKept(shelf, (on) => {
            showKept(on);
            if (!all || !all.isConnected) return;
            all.closest("p").hidden = on;
            if (on) loadRest().then(() => showKept(doc.querySelector("[data-media-only]").getAttribute("aria-pressed") === "true")).catch(() => {});
        });
    }

    /* ------------------------------------------------------------------
     * 5. Abendprogramm
     * ---------------------------------------------------------------- */
    const EVENING = "djs-media-evening";
    const minuteOfDay = () => new Date().getHours() * 60 + new Date().getMinutes();
    const symbol = (name) => {
        const icon = make("span", "material-icons", name);
        icon.setAttribute("aria-hidden", "true");
        return icon;
    };

    /** Hakt ein Video als gesehen ab; ein Haken, den es schon hat, bleibt. */
    const see = (key) => {
        marks = load();
        if (marks.seen[key]) return;
        marks = mediaTools.toggle(marks, "seen", key);
        save();
        paint(key);
    };

    /**
     * Hoert dem Player von YouTube zu (nur Nachrichten, ohne ein Skript von dort): report({ state, time, length, error }).
     * say(name, werte) gibt ihm einen Befehl - erst wenn ready(), vorher ginge er verloren; leave() hoert auf.
     */
    const listen = (frame, report) => {
        const host = new URL(frame.src).origin;
        const post = (data) => frame.contentWindow && frame.contentWindow.postMessage(JSON.stringify({ id: "djs", channel: "widget", ...data }), host);
        const say = (func, args = []) => post({ event: "command", func, args });
        let tries = 0;
        // Er antwortet erst, wenn er geladen ist; bis dahin wird er gefragt
        const knock = window.setInterval(() => {
            if (++tries > 60) window.clearInterval(knock);
            post({ event: "listening" });
        }, 500);
        const hear = (event) => {
            if (event.source !== frame.contentWindow || event.origin !== host) return;
            if (tries >= 0) {
                window.clearInterval(knock);
                tries = -1;
                ["onStateChange", "onError"].forEach((name) => say("addEventListener", [name]));
            }
            const data = mediaTools.heard(event.data);
            if (data) report(data);
        };
        window.addEventListener("message", hear);
        return {
            say,
            ready: () => tries < 0,
            leave: () => {
                window.clearInterval(knock);
                window.removeEventListener("message", hear);
            },
        };
    };

    // So viele Sekunden stehen zwischen zwei Videos
    const BREAK = 10;
    /**
     * Die Leinwand: open(programm, nummer, { play, time }) spielt es ab dieser Nummer, close() raeumt auf, state() nennt den
     * Stand. changed() laeuft bei jedem Schritt, closed() nach dem Ende.
     */
    function initShow(stage, { changed, closed }) {
        const part = Object.fromEntries([...stage.querySelectorAll("[data-show]")].map((node) => [node.dataset.show, node]));
        const text = stage.dataset;
        const buttons = (name) => stage.querySelectorAll(`[data-show-do="${name}"]`);
        const hold = buttons("hold")[0];
        let chosen = [];    // die Eintraege; ein Mehrteiler steht im Programm mit jedem Teil
        let program = [];
        let at = 0;
        let began = [];
        let player = null;
        let watch = null;
        let countdown = 0;
        let clockwork = 0;
        // since: Beginn (Zeitstempel, 0 = steht noch); time und length meldet nur YouTube; live: spielt oder hat gespielt;
        // over: zu Ende; again: nach einer Stoerung schon einmal neu geladen
        let run = { since: 0, time: 0, length: 0, live: false, over: false };

        const progress = () => {
            const item = program[at];
            const share = run.length ? run.time / run.length : run.since ? (Date.now() - run.since) / (item.m * 60000) : 0;
            return Math.min(1, Math.max(0, share));
        };
        /** "Teil 2 von 3"; leer bei einem einzelnen Video. */
        const piece = (item) => (item.of ? text.textPiece.replace("%1$s", item.part).replace("%2$s", item.of) : "");
        const named = (item) => (item.of ? item.t + " (" + piece(item) + ")" : item.t);
        /** Gesehen ist ein Mehrteiler erst mit seinem letzten Teil. */
        const seen = (item) => {
            if (!item.of || item.part === item.of) see(item.k);
        };
        const paintPlan = () => {
            const { starts, end } = mediaTools.upcoming(program, at, program[at].m * (1 - progress()), minuteOfDay());
            [...part.plan.children].forEach((cell, n) => {
                const button = cell.firstElementChild;
                if (n === at) button.setAttribute("aria-current", "true");
                else button.removeAttribute("aria-current");
                button.querySelector("time").textContent = n === at ? text.textNow : starts[n] === null ? began[n] || "" : mediaTools.clock(starts[n]);
                cell.style.setProperty("--p", (n === at ? Math.round(progress() * 100) : 0) + "%");
            });
            part.end.textContent = text.textEnd.replace("%s", mediaTools.clock(end));
        };

        const calmDown = () => {
            window.clearInterval(countdown);
            countdown = 0;
            part.count.textContent = "";
        };
        const clear = () => {
            calmDown();
            part.next.hidden = true;
            part.say.textContent = "";
        };
        const unload = () => {
            if (watch) watch.leave();
            watch = null;
            if (player) player.remove();
            player = null;
        };

        /** Das Video ist vorbei. why: "next" (gemeldet), "guess" (nach der Laufzeit) oder "broken" (laesst sich nicht abspielen). */
        const finish = (why) => {
            if (run.over) return;
            run.over = true;
            const next = program[at + 1];
            if (why === "next") seen(program[at]);
            part.say.textContent = [why === "broken" ? text.textBroken : "", next ? (why === "guess" ? text.textGuess : text.textNext).replace("%s", named(next)) : text.textLast].filter(Boolean).join(" ");
            part.next.classList.toggle("is-hint", why === "guess");
            part.next.querySelector('[data-show-do="next"]').hidden = !next;
            part.next.querySelector('[data-show-do="end"]').hidden = !!next;
            hold.hidden = !next && why !== "guess";
            hold.textContent = why === "guess" ? text.textLater : text.textHold;
            part.next.hidden = false;
            paintPlan();
            if (!next || why === "guess") return;
            let left = BREAK;
            part.count.textContent = String(left);
            countdown = window.setInterval(() => {
                left--;
                part.count.textContent = String(left);
                if (left < 1) go(at + 1);
            }, 1000);
        };

        const report = (data) => {
            if (data.error) {
                // 5 ist eine Stoerung beim Abspielen (Netz weg, Geraet aus dem Schlaf): einmal an derselben Stelle neu laden
                if (data.error !== 5 || !run.live || run.again) return finish("broken");
                run.again = true;
                watch.say("loadVideoById", [youtube(program[at]), run.time]);
                return;
            }
            if (data.state === 1) {
                // Noch einmal angesehen, statt weiterzugehen
                if (run.over) clear();
                run.live = true;
                run.over = false;
                run.since = run.since || Date.now();
            }
            // Bis ein neues Video laeuft, meldet der Player noch das vorige
            if (!run.live) return;
            if (data.length) run.length = data.length;
            if ("time" in data) run.time = data.time;
            if (data.state === 0) finish("next");
        };

        /** Kennung des Videos bei YouTube; leer bei anderen Anbietern. */
        const youtube = (item) => (hostOf(item.p) === "YouTube" ? new URL(item.p).pathname.split("/").pop() : "");
        const show = (item, play, time) => {
            const url = new URL(item.p, window.location.href);
            const id = youtube(item);
            // Von YouTube zu YouTube bleibt der Player stehen: Er darf weiterspielen, ohne dass der Browser wieder einen Druck
            // auf "Abspielen" verlangt (Safari), und sein Vollbild bleibt
            if (id && watch && watch.ready() && play) {
                watch.say("loadVideoById", [id, time]);
                player.dataset.key = item.k;
                player.querySelector("iframe").title = named(item);
                run.since = Date.now();
                return;
            }
            unload();
            if (id) {
                url.searchParams.set("enablejsapi", "1");
                url.searchParams.set("origin", window.location.origin);
                if (time > 0) url.searchParams.set("start", String(Math.floor(time)));
            }
            player = makePlayer(url.href, named(item), item.k, false);
            if (!player) return;
            part.player.replaceChildren(player);
            // Ohne Einwilligung steht dort, von wem das Video kommt, und der Knopf dafuer
            if (player.dataset.consent !== "1" || agreed()) startPlayer(player, play);
        };

        const go = (n, play = true, time = 0) => {
            // Wer fast bis zum Ende dabei war, hat es gesehen - auch ohne Meldung des Players
            if (n !== at && progress() >= 0.9) seen(program[at]);
            clear();
            at = n;
            run = { since: 0, time, length: 0, live: false, over: false };
            const item = program[at];
            began[at] = mediaTools.clock(minuteOfDay());
            part.part.textContent = text.textNow + " · " + text.textPart.replace("%1$s", at + 1).replace("%2$s", program.length);
            part.title.textContent = item.t;
            part.line.textContent = [piece(item), item.s, item.o, item.a].filter(Boolean).join(" · ");
            part.page.href = item.u;
            setMarks(stage.querySelector("[data-media-marks]"), item.k);
            buttons("back")[0].disabled = !at;
            buttons("next")[1].disabled = at === program.length - 1;
            show(item, play, time);
            paintPlan();
            changed();
        };

        const tick = () => {
            // Wer keinen Stand meldet, ist nach der Laufzeit vermutlich fertig
            if (!watch && run.since && progress() >= 1) finish("guess");
            paintPlan();
            if (watch && !run.over) changed();
        };

        const open = (list, n = 0, { play = true, time = 0 } = {}) => {
            chosen = list;
            program = mediaTools.clips(list);
            began = [];
            at = n;
            run = { since: 0, time: 0, length: 0, live: false, over: false };
            part.plan.replaceChildren(...program.map((item, i) => {
                const cell = make("li");
                cell.style.setProperty("--m", item.m);
                const button = make("button", "media-show__item media-ink-" + item.c);
                button.type = "button";
                button.dataset.media = item.k;
                button.dataset.showGo = String(i);
                button.append(make("time"), make("span", "media-show__name", item.t), make("span", "media-show__length", [piece(item), item.a].filter(Boolean).join(" · ")));
                paintItem(button);
                cell.append(button);
                return cell;
            }));
            stage.hidden = false;
            buttons("full")[0].hidden = !doc.fullscreenEnabled;
            window.clearInterval(clockwork);
            clockwork = window.setInterval(tick, 5000);
            go(n, play, time);
        };
        const close = () => {
            if (progress() >= 0.9) seen(program[at]);
            window.clearInterval(clockwork);
            clear();
            unload();
            if (doc.fullscreenElement === part.screen) doc.exitFullscreen();
            stage.hidden = true;
            closed();
        };

        stage.addEventListener("click", (event) => {
            const button = event.target.closest("[data-show-do], [data-show-go]");
            if (!button) return;
            if (button.dataset.showGo) return go(Number(button.dataset.showGo));
            const act = button.dataset.showDo;
            if (act === "back" || act === "next") go(at + (act === "next" ? 1 : -1));
            else if (act === "end") close();
            else if (act === "full") part.screen.requestFullscreen().catch(() => {});
            else if (countdown) {
                calmDown();
                hold.hidden = true;
                part.next.querySelector('[data-show-do="next"]').focus({ preventScroll: true });
            } else clear();
        });
        // Der Player steht (startPlayer): zuhoeren, wenn er etwas meldet, sonst die Zeit nehmen
        stage.addEventListener("djs-media-player", (event) => {
            const frame = player.querySelector("iframe");
            if (hostOf(frame.src) === "YouTube") watch = listen(frame, report);
            else if (event.detail.play) run.since = Date.now();
        });
        // Player ohne Meldungen: Ein Druck hinein startet ihn wohl
        window.addEventListener("blur", () => {
            if (!watch && !run.since && player && doc.activeElement === player.querySelector("iframe")) run.since = Date.now();
        });

        return { open, close, state: () => (stage.hidden ? null : { keys: chosen.map((item) => item.k), at, time: run.over ? 0 : Math.floor(run.time) }) };
    }

    function initEvening(box) {
        const days = box.querySelector("[data-media-days]");
        const form = box.querySelector("[data-media-choose]");
        const stage = box.querySelector("[data-media-show]");
        const from = box.querySelector("#media-from");
        const skip = box.dataset.skip.split(" ").filter(Boolean);
        const pressed = (name) => [...box.querySelectorAll(`[data-media-${name}][aria-pressed="true"]`)].map((button) => button.dataset[name === "span" ? "mediaSpan" : "mediaTopic"]);
        const press = (name, values) => box.querySelectorAll(`[data-media-${name}]`).forEach((button) => button.setAttribute("aria-pressed", String(values.includes(button.dataset[name === "span" ? "mediaSpan" : "mediaTopic"]))));
        const page = window.location.pathname + window.location.search;
        let list = [];
        let mix = 0;
        let today = [];
        let programs = [];
        let chosen = "";    // Beginn, den jemand eingetragen hat
        let started = 0;    // Tag, dessen Programm laeuft

        // Stand im Browser, nur fuer diesen Tab: Neu laden (auch nach der Einwilligung) und Zurueck von einem Video behalten
        // Auswahl, getauschte Videos und das laufende Programm
        const note = () => {
            try {
                window.sessionStorage.setItem(EVENING, JSON.stringify({ day: mediaTools.daySeed(new Date()), page, from: chosen, span: pressed("span")[0], topics: pressed("topic"), mix, keys: today.map((item) => item.k), show: show.state() }));
            } catch (e) {
                // Speicher gesperrt: Der Stand gilt, solange die Seite offen ist
            }
        };
        const show = initShow(stage, {
            changed: note,
            closed: () => {
                form.hidden = days.hidden = false;
                draw(true);
                const button = days.querySelector(`[data-media-start="${started}"]`);
                if (button) button.focus({ preventScroll: true });
                box.scrollIntoView({ block: "start", behavior: glide() });
            },
        });
        const start = (program, n, options) => {
            form.hidden = days.hidden = true;
            show.open(program, n, options);
            stage.querySelector(".media-show__title").focus({ preventScroll: true });
            stage.scrollIntoView({ block: "start", behavior: glide() });
        };

        const pool = () => {
            const topics = pressed("topic");
            // Einen Player (p) nennt die Liste nur bei Sendungen, die lang genug sind und sich hier abspielen lassen
            return list.filter((item) => item.p && !skip.includes(item.g) && (!topics.length || topics.includes(item.g))
                && !marks.seen[item.k] && (!box.dataset.blog || item.k.startsWith(box.dataset.blog + ":")));
        };

        const slot = (item, at, n, first) => {
            const row = make("li", "media-slot");
            row.style.setProperty("--ht", Math.max(first ? 96 : 70, Math.round(item.m * 3.1)) + "px");
            row.append(make("time", "", mediaTools.clock(at)));
            const card = make("div", "media-slot__card media-ink-" + item.c);
            card.dataset.media = item.k;
            const title = make("h3");
            const link = make("a", "", item.t);
            link.href = item.u;
            title.append(link);
            card.append(title, make("p", "", [item.s, item.o, item.a].filter(Boolean).join(" · ")));
            if (first) {
                if (item.d && item.m > 34) card.append(make("p", "media-slot__text", item.d));
                const swap = make("button", "media-slot__swap");
                swap.type = "button";
                swap.dataset.mediaSwap = String(n);
                swap.append(symbol("swap_horiz"), box.dataset.textSwap, make("span", "screen-reader-text", ": " + item.t));
                card.append(swap);
            }
            paintItem(card);
            row.append(card);
            return row;
        };
        /** Zeile unter dem Tag: starten, Zahl und Dauer. */
        const starter = (program, n, name) => {
            const row = make("p", "media-day__go");
            const button = make("button", n ? "catalog-chip" : "btn btn-primary btn-sm media-go", n ? undefined : box.dataset.textStart);
            button.type = "button";
            button.dataset.mediaStart = String(n);
            if (n) button.append(symbol("play_arrow"), box.dataset.textStart);
            button.append(make("span", "screen-reader-text", ": " + name));
            const count = mediaTools.clips(program).length;
            row.append(button, make("span", "", (count === 1 ? box.dataset.textOne : box.dataset.textMany).replace("%s", count)));
            return row;
        };

        // same: das Programm von heute behalten, nur neu zeichnen
        const draw = (same) => {
            const span = Number(pressed("span")[0]) || 120;
            const start = mediaTools.minutes(from.value || "20:15");
            const choice = pool();
            const now = new Date();
            const plans = [0, 1, 2].map((n) => {
                const date = new Date(now.getFullYear(), now.getMonth(), now.getDate() + n);
                return { date, program: !n && same ? today : mediaTools.plan(mediaTools.daySeed(date) + mix * 7919 + span, choice, span) };
            });
            today = plans[0].program;
            programs = plans.map((plan) => plan.program);
            days.replaceChildren(...plans.map(({ date, program }, n) => {
                const day = make("section", "media-day");
                const name = date.toLocaleDateString(locale, { weekday: "long", day: "numeric", month: "long" });
                day.append(make("h2", "media-day__title", n ? name : box.dataset.textToday.replace("%s", name)));
                if (!program.length) {
                    day.append(make("p", "media-day__end", box.dataset.textNone));
                    return day;
                }
                day.append(starter(program, n, name));
                let at = start;
                const slots = make("ol", "media-slots");
                program.forEach((item, i) => {
                    slots.append(slot(item, at, i, !n));
                    at += item.m;
                });
                day.append(slots, make("p", "media-day__end", box.dataset.textEnd.replace("%s", mediaTools.clock(at))));
                return day;
            }));
            note();
        };

        box.addEventListener("click", (event) => {
            const button = event.target.closest("button");
            if (!button || stage.contains(button)) return;
            if (button.dataset.mediaStart) {
                started = Number(button.dataset.mediaStart);
                start(programs[started], 0);
                return;
            }
            if (button.dataset.mediaSpan) {
                press("span", [button.dataset.mediaSpan]);
            } else if (button.dataset.mediaTopic) {
                button.setAttribute("aria-pressed", String(button.getAttribute("aria-pressed") !== "true"));
            } else if ("mediaMix" in button.dataset) {
                mix++;
            } else if (button.dataset.mediaSwap) {
                const n = Number(button.dataset.mediaSwap);
                const other = mediaTools.replacement(pool(), today, today[n], Math.random);
                if (!other) return;
                today = today.map((item, i) => (i === n ? other : item));
                draw(true);
                days.querySelector(`[data-media-swap="${n}"]`).focus({ preventScroll: true });
                return;
            }
            draw(false);
        });
        from.addEventListener("change", () => {
            if (!from.value) return;
            chosen = from.value;
            draw(true);
        });

        let old = null;
        try {
            old = mediaTools.session(window.sessionStorage.getItem(EVENING), mediaTools.daySeed(new Date()), page);
        } catch (e) {
            // Speicher gesperrt: ein neues Programm
        }
        items(box.dataset.source).then((all) => {
            list = all;
            const known = new Map(all.map((item) => [item.k, item]));
            const find = (keys) => (keys.every((key) => known.has(key)) ? keys.map((key) => known.get(key)) : []);
            from.value = (old && old.from) || mediaTools.clock(mediaTools.evening(minuteOfDay()));
            if (old) {
                chosen = old.from || "";
                mix = Number(old.mix) || 0;
                press("span", [old.span]);
                press("topic", old.topics);
                today = find(old.keys);
            }
            draw(today.length > 0);
            const running = old && old.show ? find(old.show.keys) : [];
            const current = running.length ? mediaTools.clips(running)[old.show.at] : null;
            // Nach der Einwilligung spielt das Video gleich, an dem zugestimmt wurde; sonst steht es bereit
            if (current) start(running, old.show.at, { play: resume === current.k, time: Number(old.show.time) || 0 });
        });
    }

    /* ------------------------------------------------------------------
     * 6. Katalog
     * ---------------------------------------------------------------- */
    const STEP = 40;
    function initCatalog(form) {
        const list = form.querySelector("[data-media-list]");
        const find = form.querySelector("[data-media-find]");
        const next = form.querySelector("[data-media-next]");
        const none = form.querySelector("[data-media-none]");
        const count = form.querySelector("[data-media-count]");
        const select = (name) => form.querySelector(`[data-media-select="${name}"]`);
        const check = (name) => form.querySelector(`[data-media-check="${name}"]`);
        const buttons = [...form.querySelectorAll("[data-media-bin]")];
        const bins = buttons.map((button) => ({ from: Number(button.dataset.from), to: Number(button.dataset.to) }));
        const rows = [...list.children].map((el, n) => ({
            el,
            n,
            key: el.dataset.media,
            topics: el.dataset.topic.split(" "),
            source: el.dataset.source,
            minutes: Number(el.dataset.minutes),
            until: el.dataset.until || "",
            gone: el.classList.contains("is-gone"),
            text: mediaTools.plain(el.querySelector("div").textContent),
        }));
        // Die Seite eines Themas traegt seinen Namen: Ein anderes Thema ist dort eine andere Seite
        const fixedTopic = select("topic").value;
        const template = doc.querySelector("template[data-media-line-marks]");
        let order = "new";
        let limit = STEP;

        // Merken und Gesehen: erst, wenn eine Zeile zu sehen ist - bei tausend Videos waeren es sonst tausende Knoepfe
        const addMarks = (row) => {
            if (row.marked || row.gone) return;
            row.marked = true;
            const box = template.content.firstElementChild.cloneNode(true);
            box.dataset.mediaMarks = row.key;
            const title = row.el.querySelector("a").textContent;
            box.querySelectorAll("button").forEach((button) => button.setAttribute("aria-label", button.getAttribute("aria-label") + ": " + title));
            paintMarks(box);
            row.el.append(box);
        };

        // Wahl in der Adresse: Zurueck von einem Video, neu laden und weitergeben behalten sie
        const PARAMS = { q: () => find.value.trim(), len: () => chosen().join("-"), from: () => select("source").value, sort: () => (order === "new" ? "" : order), keep: () => (check("keep").checked ? "1" : ""), seen: () => (check("seen").checked ? "1" : "") };
        const chosen = () => buttons.flatMap((button, n) => (button.getAttribute("aria-pressed") === "true" ? [n] : []));
        const address = () => {
            const url = new URL(window.location.href);
            const put = (name, value) => (value ? url.searchParams.set(name, value) : url.searchParams.delete(name));
            Object.entries(PARAMS).forEach(([name, read]) => put(name, read()));
            put(select("topic").name, select("topic").value);
            return url;
        };
        const restore = () => {
            const params = new URLSearchParams(window.location.search);
            find.value = params.get("q") || "";
            (params.get("len") || "").split("-").filter(Boolean).forEach((n) => buttons[n] && buttons[n].setAttribute("aria-pressed", "true"));
            select("source").value = params.get("from") || "";
            if (select("source").selectedIndex < 0) select("source").value = "";
            order = mediaTools.ORDER[params.get("sort")] ? params.get("sort") : "new";
            select("sort").value = order;
            check("keep").checked = params.get("keep") === "1";
            check("seen").checked = params.get("seen") === "1";
        };

        let sorted = "new";
        const draw = () => {
            const state = { topic: select("topic").value, source: select("source").value, words: mediaTools.words(find.value), keep: check("keep").checked, seen: check("seen").checked, bins: chosen() };
            const result = mediaTools.filter(rows, state, bins, marks);
            const top = Math.max(1, ...result.counts);
            buttons.forEach((button, n) => {
                button.querySelector("i").style.setProperty("--p", (result.counts[n] / top) * 100 + "%");
                button.title = label(result.counts[n]);
            });
            const shown = result.rows.slice().sort(mediaTools.ORDER[order]);
            if (sorted !== order) {
                sorted = order;
                list.append(...rows.slice().sort(mediaTools.ORDER[order]).map((row) => row.el));
            }
            const visible = new Set(shown.slice(0, limit));
            rows.forEach((row) => {
                row.el.hidden = !visible.has(row);
            });
            visible.forEach(addMarks);
            list.dataset.ready = "";
            count.textContent = label(shown.length);
            none.hidden = shown.length > 0;
            next.hidden = shown.length <= limit;
        };
        const label = (n) => (n === 1 ? count.dataset.one : count.dataset.many).replace("%s", n.toLocaleString(locale));
        const change = () => {
            limit = STEP;
            draw();
            window.history.replaceState(null, "", address());
        };

        // Kurztext und Suchbegriffe kennt erst die Liste; bis sie da ist, sucht das Feld in dem, was in der Zeile steht
        const widen = () => items(form.dataset.source).then((all) => {
            const texts = new Map(all.map((item) => [item.k, mediaTools.plain(item.d + " " + item.w)]));
            rows.forEach((row) => {
                row.text += " " + (texts.get(row.key) || "");
            });
            if (find.value) draw();
        });
        find.addEventListener("focus", widen, { once: true });

        let wait = 0;
        find.addEventListener("input", () => {
            window.clearTimeout(wait);
            wait = window.setTimeout(change, 120);
        });
        form.addEventListener("submit", (event) => {
            event.preventDefault();
            change();
        });
        form.addEventListener("change", (event) => {
            if (event.target === find) return;
            if (event.target === select("topic") && fixedTopic) {
                const url = address();
                window.location.href = url.href;
                return;
            }
            order = select("sort").value;
            change();
        });
        form.addEventListener("click", (event) => {
            const bin = event.target.closest("[data-media-bin]");
            if (bin) {
                bin.setAttribute("aria-pressed", String(bin.getAttribute("aria-pressed") !== "true"));
                change();
                return;
            }
            if (event.target.closest("[data-media-next]")) {
                const first = rows.filter((row) => !row.el.hidden).length;
                limit += STEP;
                draw();
                // Weiter mit dem ersten neuen Video, nicht am Ende der Seite
                const links = [...list.children].filter((el) => !el.hidden);
                if (links[first]) links[first].querySelector("a").focus({ preventScroll: true });
                return;
            }
            const lost = event.target.closest("[data-media-lost]");
            if (lost) {
                // Die Wahl geht mit: Der Link kennt nur das Thema
                const url = address();
                const on = new URL(lost.href).searchParams.has("gone");
                if (on) url.searchParams.set("gone", "1");
                else url.searchParams.delete("gone");
                lost.href = url.href;
            }
        });
        listeners.push(() => (check("keep").checked || check("seen").checked) && draw());

        restore();
        draw();
        if (find.value) widen();
    }

    /* ------------------------------------------------------------------
     * 7. Aufnahmen
     * ---------------------------------------------------------------- */
    const playing = new Map();
    const stop = (pad) => {
        const audio = playing.get(pad);
        if (!audio) return;
        playing.delete(pad);
        audio.pause();
        pad.querySelector(".media-pad__play").setAttribute("aria-pressed", "false");
        const done = pad.querySelector(".media-wave__done");
        if (done) done.remove();
        quiet();
        tell(pad, "stop");
    };
    // Das Brett der Zitate zeigt an, was laeuft
    const tell = (pad, what) => pad.dispatchEvent(new CustomEvent("djs-media-" + what, { bubbles: true }));
    const quiet = () => doc.querySelectorAll("[data-media-quiet]").forEach((button) => {
        button.disabled = !playing.size;
    });
    // Wellenform der Anzeige, die mit einer Taste mitlaeuft: { pad, path }
    let mirror = null;
    const tick = () => {
        playing.forEach((audio, pad) => {
            if (!audio.duration) return;
            [pad.querySelector(".media-wave__done"), mirror && mirror.pad === pad ? mirror.path : null].forEach((path) => path && path.style.setProperty("--p", (audio.currentTime / audio.duration) * 100 + "%"));
        });
        if (playing.size) window.requestAnimationFrame(tick);
    };
    const play = (pad) => {
        const audio = new Audio(pad.dataset.mediaPad);
        const idle = !playing.size;
        playing.set(pad, audio);
        audio.addEventListener("ended", () => stop(pad));
        audio.addEventListener("error", () => stop(pad));
        const path = pad.querySelector(".media-wave path").cloneNode();
        path.classList.add("media-wave__done");
        pad.querySelector(".media-wave").append(path);
        pad.querySelector(".media-pad__play").setAttribute("aria-pressed", "true");
        quiet();
        tell(pad, "play");
        audio.play().catch(() => stop(pad));
        if (idle) window.requestAnimationFrame(tick);
    };

    // Das Band zum Merken bekommt eine Taste erst, wenn sie zu sehen ist - sonst waeren es Hunderte Knoepfe
    const padMark = doc.querySelector("template[data-media-pad-mark]");
    const addPadMark = (pad) => {
        if (!padMark || pad.querySelector("[data-media-marks]")) return;
        const box = padMark.content.firstElementChild.cloneNode(true);
        const button = box.querySelector("button");
        button.setAttribute("aria-label", button.getAttribute("aria-label").replace("%s", pad.querySelector(".media-pad__name").textContent));
        setMarks(box, pad.dataset.media);
        pad.querySelector(".media-pad__play").after(box);
        pad.classList.add("has-mark");
    };

    const PHONE = window.matchMedia("(width < 40rem)");
    function initQuotes(box) {
        const part = (name) => box.querySelector(`[data-media-${name}]`);
        const now = (name) => box.querySelector(`[data-now="${name}"]`);
        const list = part("quote-list");
        const find = part("find");
        const toggle = part("films");
        const films = box.querySelector(".media-films");
        const only = part("kept-quotes");
        const none = part("none");
        const next = part("next");
        const hush = part("hush");
        const rows = [...list.children].map((el) => ({ el, key: el.dataset.media, source: el.dataset.source, text: mediaTools.plain(el.querySelector(".media-pad__name").textContent + " " + el.dataset.source) }));
        const step = () => (PHONE.matches ? 12 : 24);
        const put = (node, n) => (node.querySelector("[data-media-number]").textContent = n.toLocaleString(locale));

        // film: null = alle, "" = ohne Angabe. In der Adresse steht dafuer "-"
        const state = { film: null, words: [], kept: asked("keep") === "1" };
        const wanted = asked("film") === "-" ? "" : asked("film");
        if (asked("film") && rows.some((row) => row.source === wanted)) state.film = wanted;
        find.value = asked("q");
        let limit = step();
        let hits = rows;

        const draw = () => {
            state.words = mediaTools.words(find.value);
            const result = mediaTools.quotes(rows, state, marks.keep);
            hits = result.rows;
            const visible = new Set(hits.slice(0, limit));
            rows.forEach((row) => {
                row.el.hidden = !visible.has(row);
            });
            visible.forEach((row) => addPadMark(row.el));
            list.dataset.ready = "";

            const kept = mediaTools.kept(rows.map((row) => row.key).join(" "), marks.keep);
            put(only, kept);
            only.setAttribute("aria-pressed", String(state.kept));
            if (films) {
                films.querySelectorAll("button").forEach((button) => {
                    const every = "mediaFilmAll" in button.dataset;
                    const n = every ? result.all : result.counts.get(button.dataset.mediaSource) || 0;
                    const chosen = every ? state.film === null : state.film === button.dataset.mediaSource;
                    button.setAttribute("aria-pressed", String(chosen));
                    button.hidden = !n && !chosen && !every;
                    put(button, n);
                    if (chosen) part("chosen").textContent = every ? toggle.dataset.text : button.firstElementChild.textContent;
                });
                toggle.classList.toggle("is-chosen", state.film !== null);
            }

            none.hidden = hits.length > 0;
            none.querySelector("p").textContent = hits.length ? "" : state.kept && !kept ? none.dataset.kept : none.dataset.hits;
            const left = hits.length - visible.size;
            next.hidden = !left;
            next.textContent = next.dataset.text.replace("%s", Math.min(step(), left).toLocaleString(locale));
            const shown = part("shown");
            shown.hidden = !hits.length;
            shown.textContent = shown.dataset.text.replace("%1$s", visible.size.toLocaleString(locale)).replace("%2$s", hits.length.toLocaleString(locale));
        };
        const change = () => {
            limit = step();
            draw();
            remember({ q: find.value.trim(), film: state.film === null ? "" : state.film || "-", keep: state.kept ? "1" : "" });
        };
        const openFilms = (open, focus) => {
            films.hidden = !open;
            toggle.setAttribute("aria-expanded", String(open));
            if (focus) toggle.focus();
        };

        // Anzeige: Zitate laufen einzeln, das naechste loest das vorige ab. Name und Film bleiben danach stehen
        box.addEventListener("djs-media-play", (event) => {
            const pad = event.target;
            [...playing.keys()].forEach((other) => other !== pad && box.contains(other) && stop(other));
            const wave = pad.querySelector(".media-wave").cloneNode(true);
            now("wave").replaceChildren(wave);
            mirror = { pad, path: wave.querySelector(".media-wave__done") };
            now("title").textContent = pad.querySelector(".media-pad__name").textContent;
            now("line").textContent = pad.querySelector(".media-pad__length").firstChild.textContent.trim();
            box.classList.add("is-playing");
            hush.disabled = false;
        });
        box.addEventListener("djs-media-stop", (event) => {
            if (!mirror || mirror.pad !== event.target) return;
            mirror.path.remove();
            mirror = null;
            box.classList.remove("is-playing");
            hush.disabled = true;
        });

        let last = null;
        let wait = 0;
        find.addEventListener("input", () => {
            window.clearTimeout(wait);
            wait = window.setTimeout(change, 120);
        });
        box.addEventListener("click", (event) => {
            const button = event.target.closest("button");
            if (!button) return;
            if (button === toggle) {
                openFilms(films.hidden);
            } else if (films && films.contains(button)) {
                state.film = "mediaFilmAll" in button.dataset ? null : button.dataset.mediaSource;
                openFilms(false, true);
                change();
            } else if (button === only) {
                state.kept = !state.kept;
                change();
            } else if (button === part("reset")) {
                find.value = "";
                state.film = null;
                state.kept = false;
                change();
                find.focus();
            } else if (button === part("random")) {
                const pool = hits.length > 1 ? hits.filter((row) => row !== last) : hits.length ? hits : rows;
                last = pool[Math.floor(Math.random() * pool.length)];
                if (playing.has(last.el)) stop(last.el);
                play(last.el);
            } else if (button === hush) {
                if (mirror) stop(mirror.pad);
            } else if (button === next) {
                const first = limit;
                limit += step();
                draw();
                // Weiter mit dem ersten neuen Zitat, nicht am Ende der Seite
                if (hits[first]) hits[first].el.querySelector(".media-pad__play").focus({ preventScroll: true });
            }
        });
        if (films) {
            toggle.dataset.text = part("chosen").textContent;
            box.addEventListener("keydown", (event) => event.key === "Escape" && !films.hidden && openFilms(false, true));
            // Klick daneben schliesst die Liste
            doc.addEventListener("click", (event) => !films.hidden && !films.contains(event.target) && !toggle.contains(event.target) && openFilms(false));
        }
        listeners.push(() => {
            // Nimmt jemand das Band ab, solange nur Gemerktes zu sehen ist, verschwindet die Taste: Der Fokus bleibt am Schalter
            const inside = state.kept && list.contains(doc.activeElement);
            draw();
            if (inside && doc.activeElement === doc.body) only.focus({ preventScroll: true });
        });
        draw();
    }

    /* ------------------------------------------------------------------
     * 8. Player von aussen
     * ---------------------------------------------------------------- */
    // Ohne Einwilligung laedt ein Player erst auf Knopfdruck. Hat jemand externen Inhalten zugestimmt, steht er gleich
    // da, ohne Knopf: auf der Seite und sobald etwas gewaehlt ist; spielen laesst ihn erst ein Druck auf seinen Knopf.
    // Nach der Einwilligung spielt der Player, an dem zugestimmt wurde, sofort: DJS-Wallstreet-Pro Extensions meldet sie
    // als Ereignis (djs-cookie-consent). Bis 1.29 laedt es die Seite neu, dann geht es danach weiter (RESUME). Den Stand kennt
    // deren Skript (cookie.js): Dieses hier liest und schreibt keine Cookies.
    const RESUME = "djs-media-resume";
    const agreed = () => typeof window.getConsentCookie === "function" && window.getConsentCookie("cookieconsent_estatus") === "allow";
    // Namen der Anbieter nach einem Teil ihrer Domain (DJS_MEDIA_HOSTS)
    const HOSTS = { spotify: "Spotify", youtube: "YouTube", "zdf.de": "ZDF", "3sat.de": "3sat", "arte.tv": "ARTE", "ardmediathek.de": "ARD", "facebook.com": "Facebook" };
    // So bittet man einen Player, gleich zu spielen; die ARD kennt dafuer nichts, Facebook schaltet dann nur den Ton aus
    const AUTOPLAY = { YouTube: ["autoplay", "1"], ZDF: ["autoPlay", "true"], "3sat": ["autoPlay", "true"], ARTE: ["autoplay", "true"] };
    const hostOf = (url) => {
        try {
            const host = new URL(url).hostname;
            const known = Object.keys(HOSTS).find((part) => host.includes(part));
            return known ? HOSTS[known] : host.replace(/^www\./, "");
        } catch (e) {
            return "";
        }
    };
    const plainClick = (event) => !(event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button);
    // Schluessel des Players, der nach dem Neuladen gleich startet (players() liest ihn)
    let resume = "";
    const takeResume = () => {
        try {
            const key = window.sessionStorage.getItem(RESUME);
            window.sessionStorage.removeItem(RESUME);
            return key && agreed() ? key : "";
        } catch (e) {
            return "";
        }
    };

    /** Beschriftung nach dem Stand der Einwilligung (ohne Einwilligungsverwaltung steht nur "Abspielen" da). */
    const readyPlayer = (box) => {
        const open = box.dataset.consent !== "1" || agreed();
        box.querySelectorAll("[data-media-ask]").forEach((node) => (node.hidden = open));
        box.querySelectorAll("[data-media-open]").forEach((node) => (node.hidden = !open));
        box.querySelectorAll("[data-media-host]").forEach((node) => (node.textContent = hostOf(box.dataset.mediaPlayer)));
        const button = box.querySelector("[data-media-load]");
        if (button && open) button.textContent = button.dataset.textPlay;
    };

    // Die Einwilligung kam auf dieser Seite, ohne sie neu zu laden: Hier und an einem Hinweis im Inhalt
    let consented = false;
    doc.addEventListener("djs-cookie-consent", (event) => {
        event.preventDefault();
        consented = true;
        // Erst spielt der Player, an dem zugestimmt wurde, dann stehen die uebrigen da
        window.setTimeout(() => {
            const boxes = [...doc.querySelectorAll("[data-media-player]")].filter((box) => !box.classList.contains("is-playing"));
            boxes.forEach(readyPlayer);
            boxes.forEach((box) => offerPlayer(box, false));
        });
    });

    // Was ein Platz vor dem Laden zeigte: stopPlayer stellt es wieder hin
    const idle = new WeakMap();
    /** Setzt den Player ein; play: er spielt gleich (soweit der Anbieter das zulaesst). */
    const startPlayer = (box, play = true) => {
        if (!box || box.classList.contains("is-playing")) return;
        if (box.dataset.consent === "1" && !agreed()) {
            if (typeof window.allowCookieConsent !== "function") return;
            try {
                window.sessionStorage.setItem(RESUME, box.dataset.key || "");
            } catch (e) {
                // ohne Speicher startet der Player nach dem Neuladen nicht von selbst
            }
            window.allowCookieConsent();
            if (!consented) return;
            takeResume();
        }
        const url = new URL(box.dataset.mediaPlayer, window.location.href);
        const wish = AUTOPLAY[hostOf(url.href)];
        if (play && wish) url.searchParams.set(...wish);
        const frame = doc.createElement("iframe");
        frame.src = url.href;
        frame.title = box.dataset.title || hostOf(url.href);
        frame.allow = "autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture";
        frame.allowFullscreen = true;
        frame.referrerPolicy = "strict-origin-when-cross-origin";
        // Der Knopf verschwindet; der Fokus bleibt am Platz, sonst faellt er an den Anfang der Seite (und Escape
        // erreicht die Plakatwand nicht mehr)
        const focused = box.contains(doc.activeElement);
        idle.set(box, [...box.childNodes]);
        box.replaceChildren(frame);
        box.classList.add("is-playing");
        if (focused) {
            box.tabIndex = -1;
            box.focus({ preventScroll: true });
        }
        box.dispatchEvent(new CustomEvent("djs-media-player", { bubbles: true, detail: { play } }));
    };

    /** Nimmt den Player heraus (er verstummt) und stellt den Platz wieder hin wie vor dem Laden. */
    const stopPlayer = (box) => {
        if (!box || !idle.has(box)) return;
        box.replaceChildren(...idle.get(box));
        idle.delete(box);
        box.classList.remove("is-playing");
        box.removeAttribute("tabindex");
        readyPlayer(box);
    };

    /** Ein Platz ist zu sehen: Er spielt, wenn jemand darum gebeten hat, und steht nach der Einwilligung gleich da. */
    const offerPlayer = (box, play) => {
        if (!box || box.closest("[hidden]")) return;
        if (play) startPlayer(box);
        else if (agreed()) startPlayer(box, false);
    };

    /** Ein neuer Platz aus der Vorlage der Seite (template[data-media-player-template]); null ohne Adresse. */
    const makePlayer = (url, title, key, list) => {
        const template = doc.querySelector("template[data-media-player-template]");
        if (!template || !url) return null;
        const box = template.content.firstElementChild.cloneNode(true);
        box.dataset.mediaPlayer = url;
        box.dataset.title = title;
        box.dataset.key = key;
        box.className = "media-player media-player--" + (list ? "list" : "wide");
        box.querySelector(".media-player__icon").textContent = list ? "queue_music" : "smart_display";
        box.querySelectorAll("noscript").forEach((node) => node.remove());
        readyPlayer(box);
        return box;
    };

    /* ------------------------------------------------------------------
     * 9. Filmtipps
     * ---------------------------------------------------------------- */
    function initWall(wall) {
        const template = doc.querySelector("template[data-media-film-panel]");
        if (!template) return;
        const posters = [...wall.querySelectorAll("[data-media-film]")];
        let panel = null;
        let current = null;
        let width = wall.clientWidth;
        posters.forEach((poster) => poster.setAttribute("aria-expanded", "false"));

        // Das Feld fuellt eine ganze Reihe direkt unter der des Plakats: Die Wand bleibt ohne Luecke.
        const place = () => {
            if (!panel || !current) return;
            panel.remove();
            const top = current.offsetTop;
            const row = [...wall.children].filter((cell) => !cell.hidden && Math.abs(cell.offsetTop - top) < 2);
            row[row.length - 1].after(panel);
        };
        const close = () => {
            if (!panel) return;
            panel.querySelectorAll("iframe").forEach((frame) => frame.remove());
            panel.remove();
            panel = null;
            current.setAttribute("aria-expanded", "false");
            current = null;
        };
        const open = (poster, play) => {
            const same = current === poster;
            close();
            if (same) return;
            const data = poster.dataset;
            panel = template.content.firstElementChild.cloneNode(true);
            const fill = (name, value) => {
                const node = panel.querySelector(`[data-fill="${name}"]`);
                node.textContent = value;
                node.hidden = !value;
            };
            fill("group", data.group);
            fill("title", poster.querySelector(".media-poster__title").textContent);
            fill("meta", data.meta);
            fill("text", data.text);
            panel.querySelector('a[data-fill="url"]').href = poster.href;
            const screen = panel.querySelector("[data-media-screen]");
            const player = makePlayer(data.play, poster.querySelector(".media-poster__title").textContent, data.media, false);
            if (player) screen.append(player);
            else screen.remove();
            panel.classList.toggle("has-screen", !!player);
            panel.querySelector("[data-media-close]").addEventListener("click", () => {
                const back = current;
                close();
                back.focus();
            });
            setMarks(panel.querySelector("[data-media-marks]"), data.media);
            current = poster;
            poster.setAttribute("aria-expanded", "true");
            place();
            panel.querySelector(".media-film__title").focus({ preventScroll: true });
            panel.scrollIntoView({ block: "nearest", behavior: glide() });
            offerPlayer(player, play);
        };

        wall.addEventListener("click", (event) => {
            const poster = event.target.closest("[data-media-film]");
            if (!poster || !plainClick(event)) return;
            event.preventDefault();
            open(poster);
        });
        wall.addEventListener("keydown", (event) => {
            if (event.key !== "Escape" || !panel) return;
            const back = current;
            close();
            back.focus();
        });
        // Andere Breite, andere Reihen: das Feld wandert mit
        new ResizeObserver(() => {
            if (wall.clientWidth === width) return;
            width = wall.clientWidth;
            place();
        }).observe(wall);

        const draw = keptWall(wall);
        onlyKept(wall, (on) => {
            if (current && on && !marks.keep[current.dataset.media]) close();
            draw(on);
            place();
        });
        const back = resume && posters.find((poster) => poster.dataset.media === resume);
        if (back) open(back, true);
    }

    /* ------------------------------------------------------------------
     * 10. Eigene Videos
     * ---------------------------------------------------------------- */
    function initReel(reel) {
        const frames = [...reel.querySelectorAll("[data-media-frame]")];
        const stages = [...reel.querySelectorAll("[data-media-stage]")];
        const show = (key, play) => {
            const stage = stages.find((item) => item.dataset.mediaStage === key);
            if (!stage) return;
            stages.forEach((item) => {
                if (item === stage) return;
                item.querySelectorAll("video").forEach((video) => video.pause());
                item.querySelectorAll("[data-media-player]").forEach(stopPlayer);
                item.hidden = true;
            });
            stage.hidden = false;
            stage.querySelectorAll("video").forEach((video) => (video.preload = "metadata"));
            frames.forEach((frame) => (frame.dataset.media === key ? frame.setAttribute("aria-current", "true") : frame.removeAttribute("aria-current")));
            stage.querySelector(".media-stage__title").focus({ preventScroll: true });
            stage.scrollIntoView({ block: "nearest", behavior: glide() });
            offerPlayer(stage.querySelector("[data-media-player]"), play);
        };
        // Reihenfolge im Streifen: wie geliefert (neueste zuerst) oder nach Ort, Videos ohne Ort zuletzt
        const strip = reel.querySelector(".media-strip");
        const items = strip ? [...strip.children] : [];
        const order = (how) => {
            const byPlace = (a, b) => !a.dataset.place - !b.dataset.place || a.dataset.place.localeCompare(b.dataset.place, doc.documentElement.lang || undefined, { numeric: true });
            (how === "place" ? [...items].sort(byPlace) : items).forEach((item) => strip.append(item));
            reel.querySelectorAll("[data-media-order]").forEach((button) => button.setAttribute("aria-pressed", String(button.dataset.mediaOrder === how)));
        };
        reel.addEventListener("click", (event) => {
            const button = event.target.closest("[data-media-order]");
            if (button) return order(button.dataset.mediaOrder);
            const frame = event.target.closest("[data-media-frame]");
            if (!frame || !plainClick(event)) return;
            event.preventDefault();
            show(frame.dataset.media);
        });
        if (strip) onlyKept(strip, (on) => {
            items.forEach((item) => (item.hidden = on && !marks.keep[item.querySelector("[data-media]").dataset.media]));
            strip.hidden = items.every((item) => item.hidden);
        });
        if (resume) show(resume, true);
    }

    /* ------------------------------------------------------------------
     * 11. Musik
     * ---------------------------------------------------------------- */
    function initFan(box) {
        if (!root.classList.contains("crates-sleeves") && !root.classList.contains("crates-cassettes")) return () => {};
        const crates = [...box.querySelectorAll(".media-crate__row")];
        const rowOf = (record) => (record ? record.closest(".media-crate__row") : null);
        let hot = null;
        // Erst alle Reihen messen, dann schreiben: Verschoben wird mit transform, am Umbruch aendert sich nichts
        const fan = (list) => {
            const plans = list.map((crate) => {
                const places = [...crate.children];
                const own = places.map((place) => place.firstElementChild);
                return mediaTools.fan(places.map((place) => (place.hidden ? null : place.offsetTop + place.offsetHeight)), own.indexOf(hot), own.findIndex((record) => record.hasAttribute("aria-current")));
            });
            list.forEach((crate, n) => [...crate.children].forEach((place, i) => {
                place.classList.toggle("is-open", plans[n][i] === "open");
                place.classList.toggle("is-aside", plans[n][i] === "aside");
            }));
        };
        const heat = (record) => {
            if (record === hot) return;
            const touched = [...new Set([rowOf(hot), rowOf(record)])].filter(Boolean);
            hot = record;
            fan(touched);
        };
        // Alles neu: nach dem Auflegen, nach "Nur Gemerktes" und wenn die Reihen anders umbrechen
        let queued = 0;
        const all = () => {
            queued ||= requestAnimationFrame(() => {
                queued = 0;
                fan(crates);
                // Erst ab dem naechsten Bild gleiten sie: Beim Laden stehen sie gleich richtig
                requestAnimationFrame(() => crates.forEach((crate) => crate.classList.add("is-live")));
            });
        };
        // Die Maus waehlt, solange sie in der Reihe ist: Zwischen zwei Platten faellt nichts zurueck
        box.addEventListener("pointerover", (event) => {
            const record = event.pointerType === "touch" ? null : event.target.closest("[data-media-record]");
            if (record) heat(record);
        });
        box.addEventListener("pointerout", (event) => {
            if (hot && !hot.matches(":focus-visible") && !rowOf(hot).contains(event.relatedTarget)) heat(null);
        });
        box.addEventListener("focusin", (event) => {
            const record = event.target.closest("[data-media-record]");
            if (record && record.matches(":focus-visible")) heat(record);
        });
        box.addEventListener("focusout", (event) => {
            if (event.target === hot) heat(null);
        });
        new ResizeObserver(all).observe(box);
        return all;
    }

    function initMusic(box) {
        const deck = box.querySelector("[data-media-deck]");
        const sleeve = deck.querySelector("[data-media-sleeve]");
        const screen = deck.querySelector("[data-media-screen]");
        const fromText = (doc.querySelector("template[data-media-from-text]")?.content.textContent || "%s").trim();
        const records = [...box.querySelectorAll("[data-media-record]")];
        const refan = initFan(box);
        const fill = (name, value) => deck.querySelectorAll(`[data-fill="${name}"]`).forEach((node) => (node.textContent = value));
        const put = (record, play) => {
            const data = record.dataset;
            fill("crate", data.crate);
            fill("big", data.big);
            fill("sleeve", data.big ? "" : data.name);
            fill("title", data.title);
            fill("line", data.line);
            const from = deck.querySelector('[data-fill="from"]');
            from.hidden = !data.from;
            from.textContent = fromText.replace("%s", data.from);
            deck.querySelector('a[data-fill="url"]').href = record.href;
            setMarks(deck.querySelector("[data-media-marks]"), data.media);
            sleeve.style.setProperty("--hue", data.hue);
            sleeve.style.setProperty("--s", data.sat + "%");
            sleeve.style.setProperty("--l", data.light + "%");
            screen.querySelectorAll("audio, video").forEach((media) => media.pause());
            const player = makePlayer(data.play, data.title, data.media, data.list === "1");
            if (player) {
                screen.replaceChildren(player);
            } else if (data.file) {
                const audio = make("audio");
                audio.controls = true;
                audio.preload = "none";
                audio.src = data.file;
                screen.replaceChildren(audio);
            } else {
                screen.replaceChildren();
            }
            records.forEach((item) => (item === record ? item.setAttribute("aria-current", "true") : item.removeAttribute("aria-current")));
            refan();
            deck.querySelector(".media-deck__title").focus({ preventScroll: true });
            deck.scrollIntoView({ block: "nearest", behavior: glide() });
            offerPlayer(player, play);
        };
        box.addEventListener("click", (event) => {
            const record = event.target.closest("[data-media-record]");
            if (!record || !plainClick(event)) return;
            event.preventDefault();
            put(record);
        });

        const wall = box.querySelector(".media-wall");
        if (wall) onlyKept(wall, keptWall(wall));
        // Nur Gemerktes: Kisten und Regale ohne Band verschwinden, die uebrigen werden so breit wie ihre Platten
        const shelves = [...box.querySelectorAll(".media-records")];
        if (shelves.length) onlyKept(shelves[0], (on) => shelves.forEach((shelf) => {
            const crates = [...shelf.querySelectorAll(".media-crate")];
            crates.forEach((crate) => {
                const own = [...crate.querySelectorAll("[data-media-record]")];
                own.forEach((record) => (record.closest("li").hidden = on && !marks.keep[record.dataset.media]));
                const n = own.filter((record) => !record.closest("li").hidden).length;
                crate.hidden = !n;
                crate.style.setProperty("--n", n);
                paintPart(crate.querySelector("[data-of]"), on ? n : null);
            });
            shelf.hidden = crates.every((crate) => crate.hidden);
            refan();
        }));
        const back = resume && records.find((record) => record.dataset.media === resume);
        if (back) put(back, true);
    }

    /* ------------------------------------------------------------------
     * Start
     * ---------------------------------------------------------------- */
    doc.addEventListener("click", (event) => {
        const start = event.target.closest("[data-media-load]");
        if (start) {
            startPlayer(start.closest("[data-media-player]"));
            return;
        }
        const mark = event.target.closest("[data-media-mark]");
        if (mark) {
            const key = mark.closest("[data-media-marks]").dataset.mediaMarks;
            // frisch gelesen: In einem anderen Tab kann sich etwas geaendert haben
            marks = mediaTools.toggle(load(), mark.dataset.mediaMark, key);
            save();
            paint(key);
            return;
        }
        const button = event.target.closest(".media-pad__play");
        if (button) {
            const pad = button.closest("[data-media-pad]");
            if (playing.has(pad)) stop(pad);
            else play(pad);
            return;
        }
        if (event.target.closest("[data-media-quiet]")) [...playing.keys()].forEach(stop);
    });
    window.addEventListener("storage", (event) => {
        if (event.key === STORE) {
            marks = load();
            paint();
        }
    });

    doc.querySelectorAll("[data-media-shelf]").forEach(initShelf);
    doc.querySelectorAll("[data-media-catalog]").forEach(initCatalog);
    doc.querySelectorAll("[data-media-sounds] .media-pad:not(.media-pad--quote)").forEach(addPadMark);
    doc.querySelectorAll("[data-media-quotes]").forEach(initQuotes);
    // Player, Abendprogramm, Plakatwand, Leinwand und Plattenteller erst nach allen verzoegerten Skripten: cookie.js der Extensions
    // kann nach diesem laufen. Erst spielt der Player, an dem zugestimmt wurde, dann stehen die uebrigen da.
    const players = () => {
        resume = takeResume();
        doc.querySelectorAll("[data-media-player]").forEach(readyPlayer);
        doc.querySelectorAll("[data-media-evening]").forEach(initEvening);
        doc.querySelectorAll("[data-media-wall]").forEach(initWall);
        doc.querySelectorAll("[data-media-reel]").forEach(initReel);
        doc.querySelectorAll("[data-media-music]").forEach(initMusic);
        doc.querySelectorAll("[data-media-player]").forEach((box) => offerPlayer(box, false));
    };
    const nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType("navigation")[0] : null;
    if (nav && !nav.domContentLoadedEventStart) doc.addEventListener("DOMContentLoaded", players, { once: true });
    else players();
    paint();
})();
