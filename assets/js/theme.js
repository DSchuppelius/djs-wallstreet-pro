/*!
 * DJS-Wallstreet-Pro - theme.js
 * Seitenverhalten ohne jQuery/Bootstrap. Ersetzt menu.js, page.js, page_fader.js,
 * parallax/enabled.js, parallax.min.js und djs.js.
 *
 *  1. Hauptnavigation (mobil: Panel + Akkordeon, Desktop: Hover/Fokus/Klick)
 *  2. Fester Header (Customizer "Fixed header")
 *  3. Pop-overs im Header (Suche, Darstellung)
 *  4. Vollbild-Suche (<dialog>), Tastenkuerzel und Vorschlaege aus der Toolbox
 *  5. Schriftgroesse und Farbschema
 *  6. Fester Footer (Customizer "Fixed footer")
 *  7. Nach-oben-Button
 *  8. Ladeblende (Customizer "Fader")
 *  9. Parallax (Hintergrund, Header-Bild, Rellax-Ebenen)
 * 10. Tabs
 * 11. Kleinigkeiten (leere Embeds markieren)
 * 12. Verschiebbare Dialoge
 * 13. Einwilligungs-Fenster: gleich breite Button-Paare
 */
(() => {
    "use strict";

    const doc = document;
    const root = doc.documentElement;
    const mqNav = window.matchMedia("(min-width: 70rem)");
    const mqHover = window.matchMedia("(hover: hover) and (pointer: fine)");
    const mqReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const PASSIVE = { passive: true };

    const storage = {
        get(key) {
            try {
                return window.localStorage.getItem(key);
            } catch (e) {
                return null;
            }
        },
        set(key, value) {
            try {
                window.localStorage.setItem(key, value);
            } catch (e) {
                /* Privater Modus o. ae. - dann eben ohne Speichern */
            }
        },
        remove(key) {
            try {
                window.localStorage.removeItem(key);
            } catch (e) {
                /* siehe oben */
            }
        },
    };

    const rafThrottle = (fn) => {
        let queued = false;
        return (...args) => {
            if (queued) return;
            queued = true;
            window.requestAnimationFrame(() => {
                queued = false;
                fn(...args);
            });
        };
    };

    /** Effekte nur auf Geraeten, die sie fluessig darstellen und wenn niemand weniger Bewegung wuenscht. */
    const effectsAllowed = () => {
        if (mqReducedMotion.matches) return false;
        const cores = navigator.hardwareConcurrency || 4;
        const memory = typeof navigator.deviceMemory === "number" ? navigator.deviceMemory : 8;
        return cores >= 4 && memory >= 4;
    };

    /* ------------------------------------------------------------------
     * 1. Hauptnavigation
     * ---------------------------------------------------------------- */
    function initNavigation() {
        const header = doc.querySelector("[data-site-header]");
        const nav = doc.getElementById("site-navigation");
        if (!header || !nav) return;

        const toggle = header.querySelector("[data-nav-toggle]");
        const submenuButton = (li) => li.querySelector(":scope > .site-menu__row > .site-menu__toggle, :scope > .site-menu__parent");

        // Hoehe: Ein Untermenue, das unten aus dem Fenster ragt, rueckt nach oben (ab der zweiten
        // Ebene) bzw. wird so hoch wie der Platz unter dem Menuepunkt und laesst sich dann rollen
        // (.is-scroll). In einem rollbaren Menue wuerden seitlich aufklappende Untermenues
        // abgeschnitten - sie klappen dort innerhalb der Liste auf (Klick auf den Pfeil, layout.css).
        const fitSubmenu = (li, sub) => {
            const edge = 8;
            const frame = sub.offsetParent;
            if (!frame) return;
            const top = frame.getBoundingClientRect().top + frame.clientTop + sub.offsetTop;
            const height = sub.offsetHeight;
            // unten endet der Platz am Fensterrand bzw. an der Kante des festen Footers davor
            const bar = doc.querySelector(".site-footer--fixed [data-footer-bar]:not(.is-open)");
            const floor = bar && getComputedStyle(bar).position === "fixed" ? Math.min(window.innerHeight, bar.getBoundingClientRect().top) : window.innerHeight;
            const room = floor - edge;
            if (top + height <= room) return;
            let space = room - top;
            if (li.parentElement.closest(".sub-menu")) {
                // nach oben hoechstens bis unter den Header - nicht ueber ihn und nicht unter die
                // Adminleiste von WordPress (deren Eintraege waeren dort verdeckt)
                const adminbar = doc.getElementById("wpadminbar");
                const barBottom = adminbar && getComputedStyle(adminbar).position === "fixed" ? adminbar.getBoundingClientRect().bottom : 0;
                const ceiling = Math.max(edge, barBottom + edge, header.getBoundingClientRect().bottom);
                const shift = Math.max(0, Math.min(top - ceiling, top + height - room));
                sub.style.marginTop = `${-shift}px`;
                space = room - (top - shift);
            }
            if (height > space) {
                sub.style.maxHeight = `${Math.max(space, 96)}px`;
                sub.classList.add("is-scroll");
            }
        };

        const placeSubmenu = (li) => {
            const sub = li.querySelector(":scope > .sub-menu");
            if (!sub) return;
            sub.style.marginTop = "";
            sub.style.maxHeight = "";
            sub.classList.remove("is-scroll");
            // in einem rollbaren Menue liegt das Untermenue in der Liste: nichts auszurichten
            if (!mqNav.matches || li.closest(".sub-menu.is-scroll")) return;
            li.classList.remove("flip");
            const rect = sub.getBoundingClientRect();
            // Ab der dritten Ebene der Richtung der Ebene darueber folgen: Klappte die nach links,
            // laege das naechste Untermenue rechts davon sonst ueber dem ersten Aufklappmenue.
            const parent = li.parentElement.closest("li");
            const follow = !!parent && parent.classList.contains("flip") && !!parent.parentElement.closest(".sub-menu") && rect.width + 8 < li.getBoundingClientRect().left;
            if (rect.right > window.innerWidth - 8 || follow) li.classList.add("flip");
            fitSubmenu(li, sub);
        };

        const setSubmenu = (li, open) => {
            li.classList.toggle("is-open", open);
            submenuButton(li)?.setAttribute("aria-expanded", String(open));
            if (open) placeSubmenu(li);
            if (!open) li.querySelectorAll("li.is-open").forEach((child) => setSubmenu(child, false));
        };

        const closeAll = (except = null) => {
            nav.querySelectorAll("li.is-open").forEach((li) => {
                if (!except || !li.contains(except)) setSubmenu(li, false);
            });
        };

        // Aufgeklapptes Menue schmaler Bildschirme: Es reicht hoechstens bis zum unteren Fensterrand
        // und laesst sich dann rollen. Gemessen wird, wo das Panel wirklich beginnt - ueber dem
        // Header steht je nach Seite noch die Topbar, die Seite selbst ist solange gesperrt.
        const fitNavPanel = () => {
            if (mqNav.matches || !header.classList.contains("nav-open")) return;
            const panel = [header.querySelector(".site-header__menubar"), nav].find((el) => el && getComputedStyle(el).overflowY === "auto");
            const frame = panel?.offsetParent;
            if (frame) {
                // ohne die Einblend-Bewegung des Panels (transform) gerechnet
                const top = frame.getBoundingClientRect().top + frame.clientTop + panel.offsetTop;
                header.style.setProperty("--nav-room", `${Math.max(96, Math.floor(window.innerHeight - top))}px`);
            }
        };

        // Aufgeklapptes Menue auf schmalen Bildschirmen: der Inhalt dahinter ist nicht bedienbar
        // (inert), der Fokus geht ins Menue und beim Schliessen zurueck auf den Schalter. Sonst
        // wanderte die Tabulatortaste in die Seite hinter dem Menue.
        const behind = [doc.getElementById("site-content"), doc.querySelector(".site-footer")].filter(Boolean);
        const setNavOpen = (open) => {
            const was = header.classList.contains("nav-open");
            const narrow = !mqNav.matches;
            header.classList.toggle("nav-open", open);
            toggle?.setAttribute("aria-expanded", String(open));
            root.classList.toggle("nav-locked", open && narrow);
            behind.forEach((el) => {
                el.inert = open && narrow;
            });
            if (!open) closeAll();
            fitNavPanel();
            if (!narrow || open === was) return;
            if (open) {
                nav.querySelector("a[href], button:not([disabled])")?.focus({ preventScroll: true });
            } else if (nav.contains(doc.activeElement)) {
                toggle?.focus({ preventScroll: true });
            }
        };
        // Breiter Bildschirm: nichts bleibt gesperrt
        mqNav.addEventListener?.("change", () => {
            if (mqNav.matches) behind.forEach((el) => (el.inert = false));
        });

        window.addEventListener("resize", fitNavPanel, { passive: true });

        toggle?.addEventListener("click", () => setNavOpen(!header.classList.contains("nav-open")));

        nav.addEventListener("click", (event) => {
            const button = event.target.closest(".site-menu__toggle, .site-menu__parent");
            if (!button || !nav.contains(button)) return;
            const li = button.closest("li");
            const open = !li.classList.contains("is-open");
            li.parentElement.querySelectorAll(":scope > li.is-open").forEach((sibling) => {
                if (sibling !== li) setSubmenu(sibling, false);
            });
            setSubmenu(li, open);
        });

        // Desktop mit Maus: Untermenues oeffnen per Hover (CSS); hier nur Ausrichtung + Aufraeumen.
        nav.querySelectorAll(".menu-item-has-children, .page_item_has_children").forEach((li) => {
            li.addEventListener("mouseenter", () => {
                if (mqNav.matches && mqHover.matches) placeSubmenu(li);
            });
            li.addEventListener("mouseleave", () => {
                // in einem rollbaren Menue bleibt ein per Klick aufgeklappter Bereich offen,
                // bis das Menue selbst zugeht
                if (!mqNav.matches || !mqHover.matches || li.closest(".sub-menu.is-scroll")) return;
                if (li.classList.contains("is-open")) {
                    setSubmenu(li, false);
                } else {
                    li.querySelectorAll("li.is-open").forEach((child) => setSubmenu(child, false));
                }
            });
        });

        // Tastatur: Fokus verlaesst ein offenes Untermenue -> schliessen (Desktop)
        nav.addEventListener("focusout", (event) => {
            if (!mqNav.matches) return;
            nav.querySelectorAll("li.is-open").forEach((li) => {
                if (!li.contains(event.relatedTarget)) setSubmenu(li, false);
            });
        });

        doc.addEventListener("keydown", (event) => {
            if (event.key !== "Escape") return;
            const openItems = nav.querySelectorAll("li.is-open");
            if (openItems.length) {
                const last = openItems[openItems.length - 1];
                setSubmenu(last, false);
                submenuButton(last)?.focus();
                return;
            }
            if (header.classList.contains("nav-open")) {
                setNavOpen(false);
                toggle?.focus();
            }
        });

        doc.addEventListener("click", (event) => {
            if (!header.contains(event.target)) {
                closeAll();
                if (header.classList.contains("nav-open")) setNavOpen(false);
            } else if (!nav.contains(event.target)) {
                closeAll();
            }
        });

        // Tools nachladen: Bei grossen Katalogen stehen im Menue nur Bereiche und je Gruppe ein
        // Platzhalter (a[data-tool-menu="Art|Bereich|Unterbereich"], functions/menu/tool_menu.php).
        // Sobald Zeiger oder Fokus das Menue erreichen, kommen die Tools aller Gruppen in einem
        // Abruf und ersetzen die Platzhalter. Scheitert der Abruf, bleiben die Platzhalter, was
        // sie ohne JavaScript sind: Links zum Bereich.
        const lazyLinks = () => Array.from(nav.querySelectorAll("a[data-tool-menu]"));
        const api = doc.querySelector('link[rel="https://api.w.org/"]');
        if (lazyLinks().length && api && window.fetch) {
            const here = location.origin + location.pathname;
            let request = null;
            const fill = (menu) => {
                lazyLinks().forEach((holder) => {
                    const [kind, area, group] = holder.dataset.toolMenu.split("|");
                    const tools = menu?.[kind]?.[area]?.[group || ""];
                    const li = holder.closest("li");
                    if (!Array.isArray(tools) || !tools.length || !li) return;
                    const hadFocus = doc.activeElement === holder;
                    const items = tools.map(([label, url, title]) => {
                        const item = doc.createElement("li");
                        item.className = "menu-item menu-item-type-custom djs-tool-menu__item menu-item-object-custom";
                        const link = doc.createElement("a");
                        link.className = "site-menu__link";
                        link.href = url;
                        link.textContent = label;
                        if (title) link.title = title;
                        if (link.origin + link.pathname === here) {
                            item.classList.add("current-menu-item", "active");
                            link.setAttribute("aria-current", "page");
                        }
                        item.append(link);
                        return item;
                    });
                    li.replaceWith(...items);
                    if (hadFocus) items[0].querySelector("a").focus();
                });
                // Offene Untermenues sind jetzt laenger: neu ausrichten (innen nach aussen wie beim Oeffnen)
                nav.querySelectorAll("li.is-open, .menu-item-has-children:hover").forEach((li) => placeSubmenu(li));
            };
            const load = () => {
                request ??= fetch(api.href + "djs/v1/tools/menu", { credentials: "same-origin" })
                    .then((response) => (response.ok ? response.json() : Promise.reject(new Error(String(response.status)))))
                    .then(fill)
                    .catch(() => {
                        // beim naechsten Anlass noch einmal versuchen
                        request = null;
                    });
            };
            ["pointerenter", "focusin", "touchstart"].forEach((type) => nav.addEventListener(type, load, { passive: true }));
            toggle?.addEventListener("click", load);
        }

        mqNav.addEventListener("change", () => setNavOpen(false));
    }

    /* ------------------------------------------------------------------
     * 2. Fester Header
     * ---------------------------------------------------------------- */
    function initStickyHeader() {
        const header = doc.querySelector("[data-site-header]");
        if (!header) return;

        const sticky = header.classList.contains("is-sticky");
        const topbar = doc.querySelector(".site-topbar");
        const bar = header.querySelector(".site-header__bar");
        const stacked = header.classList.contains("site-header--stacked");

        const measure = () => {
            // Seitenbreite ohne Scrollbalken (CSS: --page-w, z. B. fuer die Bannerhoehe)
            root.style.setProperty("--page-w", `${root.clientWidth}px`);
            // Glas-Header: Banner und Slider liegen darunter (CSS: --header-h). Gemessen wird nur
            // im Ausgangszustand, der verkleinerte Header soll den Seitenkopf nicht verschieben.
            if (!header.classList.contains("is-scrolled")) {
                const margin = parseFloat(getComputedStyle(header).marginTop) || 0;
                root.style.setProperty("--header-h", `${Math.round(header.offsetHeight + margin)}px`);
            }
            if (!sticky) return;
            // Gestapelte Header: die Logo-Zeile scrollt weg, die Menueleiste bleibt stehen.
            const hide = stacked && mqNav.matches && bar ? bar.offsetHeight : 0;
            header.style.setProperty("--header-hide", `${hide}px`);
            root.style.setProperty("--sticky-offset", `${header.offsetHeight - hide}px`);
        };

        // Fester Platz im Seitenfluss: Der Header ist sticky (liegt im Fluss). Verkleinert er sich,
        // wuerde der ganze Inhalt nachruecken und ruckeln. Die Differenz zur Ausgangshoehe wird
        // deshalb als Aussenabstand unten ausgeglichen - der Inhalt bleibt stehen wie beim bisherigen
        // fixierten Header. Laeuft auch waehrend der Uebergaenge (ResizeObserver, vor dem Zeichnen).
        let baseHeight = 0;
        const keepFlow = () => {
            if (!header.classList.contains("is-scrolled")) {
                header.style.marginBottom = "";
                baseHeight = header.offsetHeight;
                return;
            }
            const diff = baseHeight - header.offsetHeight;
            header.style.marginBottom = diff !== 0 ? `${diff}px` : "";
        };

        // Hysterese: Der verkleinerte Header verschiebt den Inhalt, und das Scroll-Anchoring des
        // Browsers zieht scrollY um genau diese Differenz zurueck. Mit nur einer Schwelle kippt der
        // Zustand dabei hin und her (Flackern). Verkleinert wird deshalb erst, wenn scrollY auch nach
        // dem Schrumpfen noch ueber der Schwelle liegt (Differenz <= aktuelle Header-Hoehe);
        // vergroessert wird erst, wenn die Schwelle wieder unterschritten ist.
        let scrolled = false;
        const update = rafThrottle(() => {
            const threshold = (topbar ? topbar.offsetHeight : 0) + 16;
            const y = window.scrollY;
            const next = scrolled ? y > threshold : y > threshold + header.offsetHeight;
            if (next === scrolled) return;
            scrolled = next;
            header.classList.toggle("is-scrolled", scrolled);
            doc.body.classList.toggle("body-fixed-top", scrolled);
            keepFlow();
        });

        measure();
        keepFlow();
        if (sticky) {
            update();
            window.addEventListener("scroll", update, PASSIVE);
        }
        if ("ResizeObserver" in window) {
            const throttledMeasure = rafThrottle(measure);
            new ResizeObserver(() => {
                if (sticky) keepFlow();
                throttledMeasure();
            }).observe(header);
        } else {
            window.addEventListener("resize", rafThrottle(measure), PASSIVE);
        }
        mqNav.addEventListener("change", measure);
    }

    /* ------------------------------------------------------------------
     * 3. Pop-overs (<details data-popover>)
     * ---------------------------------------------------------------- */
    function initPopovers() {
        const popovers = Array.from(doc.querySelectorAll("details[data-popover]"));
        if (!popovers.length) return;

        popovers.forEach((details) => {
            details.addEventListener("toggle", () => {
                if (!details.open) return;
                popovers.forEach((other) => {
                    if (other !== details) other.open = false;
                });
                details.querySelector("input[type=search], input[type=text]")?.focus();
            });
        });

        doc.addEventListener("click", (event) => {
            popovers.forEach((details) => {
                if (details.open && !details.contains(event.target)) details.open = false;
            });
        });

        doc.addEventListener("keydown", (event) => {
            if (event.key !== "Escape") return;
            popovers.forEach((details) => {
                if (details.open) {
                    details.open = false;
                    details.querySelector("summary")?.focus();
                }
            });
        });
    }

    /* ------------------------------------------------------------------
     * 4. Vollbild-Suche
     * ---------------------------------------------------------------- */
    function initSearchDialog() {
        const dialog = doc.getElementById("site-search");
        if (!dialog || typeof dialog.showModal !== "function") return;

        doc.querySelectorAll("[data-search-open]").forEach((button) => {
            button.addEventListener("click", () => {
                dialog.showModal();
                dialog.querySelector("input[type=search]")?.focus();
            });
        });
    }

    /* ------------------------------------------------------------------
     * 4a. Tastenkuerzel fuer die Suche im Header: "/" und Strg+K (Mac: Cmd+K).
     *     "/" gilt nicht, waehrend jemand in ein Feld schreibt (Rechner, Kommentar).
     * ---------------------------------------------------------------- */
    function initSearchShortcut() {
        const dialog = doc.getElementById("site-search");
        const popover = doc.querySelector(".site-popover__panel--search")?.closest("details");
        if (!dialog && !popover) return;

        doc.addEventListener("keydown", (event) => {
            if (event.defaultPrevented || event.altKey || event.isComposing) return;
            const combo = (event.ctrlKey || event.metaKey) && !event.shiftKey && event.key.toLowerCase() === "k";
            const slash = event.key === "/" && !event.ctrlKey && !event.metaKey;
            if (!combo && !slash) return;
            const target = event.target;
            if (slash && target instanceof Element && (target.closest("input, textarea, select, [contenteditable]") || target.isContentEditable)) return;
            // Ein anderes Fenster (Einwilligung, Lightbox) ist offen: nicht dazwischenfunken
            const modal = doc.querySelector("dialog[open]");
            if (modal && modal !== dialog) return;

            event.preventDefault();
            if (dialog && typeof dialog.showModal === "function") {
                if (!dialog.open) dialog.showModal();
                dialog.querySelector("input[type=search]")?.focus();
            } else if (popover) {
                // Das toggle-Ereignis (initPopovers) setzt den Fokus ins Feld
                if (popover.open) popover.querySelector("input[type=search]")?.focus();
                else popover.open = true;
            }
        });
    }

    /* ------------------------------------------------------------------
     * 4b. Katalog der Toolbox fuer die Suche (Header-Suche und Uebersicht "hub"): wird einmal
     *     geholt, sobald jemand eine der beiden Suchen benutzt. Jedes Wort der Eingabe muss in
     *     Titel, Kurztext, Bereich, Domain oder den Suchbegriffen vorkommen; Treffer im Titel
     *     stehen oben.
     * ---------------------------------------------------------------- */
    let toolCatalog = null;
    const loadToolCatalog = (url) => {
        toolCatalog ??= fetch(url, { credentials: "same-origin" })
            .then((response) => (response.ok ? response.json() : []))
            .then((items) =>
                (Array.isArray(items) ? items : []).map((item) => ({
                    ...item,
                    title: String(item.t || "").toLowerCase(),
                    // w: Suchbegriffe des Tools (Synonyme, Abkuerzungen) - nur zum Finden, nie angezeigt
                    text: [item.t, item.d, item.a, item.s, item.h, item.w].join(" ").toLowerCase(),
                })),
            )
            .catch(() => []);
        return toolCatalog;
    };

    // Rang: Titel beginnt mit der Eingabe, ein Titelwort beginnt damit, Titel enthaelt sie, Rest
    const rankTool = (item, words) => {
        let score = 0;
        for (const word of words) {
            if (!item.text.includes(word)) return -1;
            const at = item.title.indexOf(word);
            if (at === 0) score += 8;
            else if (at > 0 && /[\s\-/(]/.test(item.title[at - 1])) score += 4;
            else if (at > 0) score += 2;
        }
        return score;
    };

    // Merken (initToolFavorites) fuer Eintraege, die ein anderes Skript erst spaeter erzeugt
    let toolFavs = null;

    /* ------------------------------------------------------------------
     * 4c. Vorschlaege unter dem Suchfeld: passende Rechner und Tabellen aus der Toolbox.
     *     Der Katalog wird einmal geholt, sobald jemand die Suche benutzt. Jedes Wort der
     *     Eingabe muss in Titel, Kurztext, Bereich, Domain oder den Suchbegriffen vorkommen; Treffer im Titel
     *     stehen oben. Pfeiltasten waehlen, Enter oeffnet die Auswahl - ohne Auswahl sucht
     *     Enter wie bisher in Beitraegen und Seiten.
     * ---------------------------------------------------------------- */
    function initSearchSuggest() {
        const MAX = 6;
        const load = loadToolCatalog;
        const rank = rankTool;

        doc.querySelectorAll("[data-search-suggest]").forEach((box) => {
            const scope = box.closest("form, .site-popover__panel");
            const field = scope?.querySelector("input[type=search]");
            const list = box.querySelector("[role=listbox]");
            if (!field || !list) return;
            const url = box.dataset.searchSuggest;
            let active = -1;
            let serial = 0;

            field.setAttribute("role", "combobox");
            field.setAttribute("aria-autocomplete", "list");
            field.setAttribute("aria-controls", list.id);
            field.setAttribute("aria-expanded", "false");
            field.setAttribute("autocomplete", "off");

            const options = () => Array.from(list.children);
            const mark = (index) => {
                const all = options();
                active = all.length ? (index + all.length + 1) % (all.length + 1) : -1;
                // Position "hinter dem letzten" = keine Auswahl: Enter sucht dann normal
                if (active === all.length) active = -1;
                all.forEach((option, i) => option.setAttribute("aria-selected", i === active ? "true" : "false"));
                if (active >= 0) {
                    field.setAttribute("aria-activedescendant", all[active].id);
                    all[active].scrollIntoView({ block: "nearest" });
                } else {
                    field.removeAttribute("aria-activedescendant");
                }
            };
            const close = () => {
                box.hidden = true;
                list.replaceChildren();
                active = -1;
                field.setAttribute("aria-expanded", "false");
                field.removeAttribute("aria-activedescendant");
            };

            const render = (items) => {
                list.replaceChildren(
                    ...items.map((item, i) => {
                        const option = doc.createElement("li");
                        option.id = list.id + "-" + i;
                        option.setAttribute("role", "option");
                        option.setAttribute("aria-selected", "false");
                        const link = doc.createElement("a");
                        link.className = "search-suggest__item";
                        link.href = item.u;
                        link.tabIndex = -1;
                        const icon = doc.createElement("span");
                        icon.className = "search-suggest__icon";
                        icon.setAttribute("aria-hidden", "true");
                        const glyph = doc.createElement("span");
                        glyph.className = "material-icons";
                        glyph.textContent = item.i;
                        icon.append(glyph);
                        const name = doc.createElement("span");
                        name.className = "search-suggest__name";
                        name.textContent = item.t;
                        const meta = doc.createElement("span");
                        meta.className = "search-suggest__meta";
                        meta.textContent = [item.a, item.s, item.h].filter(Boolean).join(" · ");
                        link.append(icon, name, meta);
                        option.append(link);
                        return option;
                    }),
                );
                active = -1;
                box.hidden = !items.length;
                field.setAttribute("aria-expanded", items.length ? "true" : "false");
                field.removeAttribute("aria-activedescendant");
            };

            const update = () => {
                const words = field.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
                const run = ++serial;
                if (!words.length || words.join("").length < 2) {
                    close();
                    return;
                }
                load(url).then((items) => {
                    // Eine aeltere Antwort darf eine neuere Eingabe nicht ueberschreiben
                    if (run !== serial) return;
                    const hits = [];
                    items.forEach((item, order) => {
                        const score = rank(item, words);
                        if (score >= 0) hits.push({ item, score, order });
                    });
                    hits.sort((a, b) => b.score - a.score || a.order - b.order);
                    render(hits.slice(0, MAX).map((hit) => hit.item));
                });
            };

            field.addEventListener("focus", () => load(url), { once: true });
            field.addEventListener("input", update);
            field.addEventListener("keydown", (event) => {
                if (box.hidden) return;
                if (event.key === "ArrowDown" || event.key === "ArrowUp") {
                    event.preventDefault();
                    mark(active + (event.key === "ArrowDown" ? 1 : active < 0 ? 0 : -1));
                } else if (event.key === "Enter" && active >= 0) {
                    event.preventDefault();
                    options()[active].querySelector("a")?.click();
                }
            });
            // Zeiger und Tastatur teilen sich die Auswahl
            list.addEventListener("pointermove", (event) => {
                const index = options().indexOf(event.target.closest("[role=option]"));
                if (index >= 0 && index !== active) mark(index);
            });
            // Das Fenster wird wiederverwendet: beim Schliessen aufraeumen
            box.closest("dialog")?.addEventListener("close", close);
            box.closest("details")?.addEventListener("toggle", (event) => {
                if (!event.target.open) close();
            });
        });
    }

    /* ------------------------------------------------------------------
     * 5. Schriftgroesse und Farbschema
     * ---------------------------------------------------------------- */
    function initDisplaySettings() {
        const FONT_KEY = "fontSize";
        const COLOR_KEY = "djs-color-mode";

        const baseSize = parseFloat(getComputedStyle(root).getPropertyValue("--general-font-size")) || 16;
        const minSize = baseSize - 2;
        const maxSize = baseSize + 3;

        doc.querySelectorAll("[data-font-size]").forEach((button) => {
            button.addEventListener("click", () => {
                const step = parseInt(button.dataset.fontSize, 10);
                if (step === 0) {
                    root.style.removeProperty("font-size");
                    storage.remove(FONT_KEY);
                    return;
                }
                const current = parseFloat(getComputedStyle(root).fontSize) || baseSize;
                const next = Math.min(maxSize, Math.max(minSize, current + step));
                root.style.fontSize = `${next}px`;
                storage.set(FONT_KEY, String(next));
            });
        });

        const colorButtons = doc.querySelectorAll("[data-color-mode]");
        if (!colorButtons.length) return;

        const serverDefault = root.dataset.colorDefault || "auto";
        const markActive = () => {
            const active = storage.get(COLOR_KEY) || serverDefault;
            colorButtons.forEach((button) => {
                const on = button.dataset.colorMode === active;
                button.setAttribute("aria-checked", String(on));
                button.classList.toggle("btn-active", on);
                // Auswahlgruppe (radiogroup): nur der gewaehlte Knopf liegt in der Tab-Reihenfolge,
                // gewechselt wird mit den Pfeiltasten
                button.tabIndex = on ? 0 : -1;
            });
            if (!Array.from(colorButtons).some((button) => button.tabIndex === 0)) colorButtons[0].tabIndex = 0;
        };
        const colorList = Array.from(colorButtons);
        colorList.forEach((button, at) => {
            button.addEventListener("keydown", (event) => {
                const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
                if (!step) return;
                event.preventDefault();
                const next = colorList[(at + step + colorList.length) % colorList.length];
                next.click();
                next.focus();
            });
        });

        colorButtons.forEach((button) => {
            button.addEventListener("click", () => {
                const mode = button.dataset.colorMode;
                if (mode === "auto") {
                    root.removeAttribute("data-theme");
                } else {
                    root.setAttribute("data-theme", `wallstreet-${mode}`);
                }
                storage.set(COLOR_KEY, mode);
                markActive();
            });
        });

        markActive();
    }

    /* ------------------------------------------------------------------
     * 6. Fester Footer: auf Touch-Geraeten per Button aufklappen
     * ---------------------------------------------------------------- */
    function initFixedFooter() {
        const peek = doc.querySelector("[data-footer-peek]");
        const bar = doc.querySelector("[data-footer-bar]");
        if (!peek || !bar) return;

        const setOpen = (open) => {
            bar.classList.toggle("is-open", open);
            peek.setAttribute("aria-expanded", String(open));
        };

        peek.addEventListener("click", () => setOpen(!bar.classList.contains("is-open")));

        // Das Info-Symbol blendet beim Aufklappen aus - geschlossen wird per Klick daneben oder Escape
        doc.addEventListener("click", (event) => {
            if (bar.classList.contains("is-open") && !bar.contains(event.target) && !peek.contains(event.target)) setOpen(false);
        });
        doc.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && bar.classList.contains("is-open")) {
                setOpen(false);
                peek.focus();
            }
        });
    }

    /* ------------------------------------------------------------------
     * 6b. Cookie-Knopf der Extensions: am Desktop links in der Kopfleiste
     *     (wie bisher), auf schmalen Bildschirmen unten links
     * ---------------------------------------------------------------- */
    function initCookieControl() {
        const control = doc.querySelector(".cookie-control");
        const bar = doc.querySelector("[data-site-header] .site-header__bar");
        if (!control || !bar) return;

        const place = () => {
            const target = mqNav.matches ? bar : doc.body;
            if (control.parentNode !== target) target.appendChild(control);
        };

        place();
        mqNav.addEventListener("change", place);
    }

    /* ------------------------------------------------------------------
     * 7. Nach oben
     * ---------------------------------------------------------------- */
    function initScrollTop() {
        const button = doc.querySelector("[data-scroll-top]");
        if (!button) return;

        const update = rafThrottle(() => button.classList.toggle("is-visible", window.scrollY > 400));
        window.addEventListener("scroll", update, PASSIVE);
        update();

        button.addEventListener("click", (event) => {
            event.preventDefault();
            window.scrollTo({ top: 0, behavior: mqReducedMotion.matches ? "auto" : "smooth" });
            doc.getElementById("site-content")?.focus({ preventScroll: true });
        });
    }

    /* ------------------------------------------------------------------
     * 8. Ladeblende
     * Sie erscheint nur, wenn das Laden dauert (CSS: 0,3 s Verzoegerung), zeigt den echten
     * Fortschritt (Seite, Schriften, noch ladende Bilder) als Lichtlinie im Glasrahmen und geht
     * mit dem load-Ereignis. Seitenwechsel laufen ohne kuenstliche Wartezeit. Die Blende faengt
     * keine Klicks ab (CSS pointer-events: none), auch nicht beim Ausblenden.
     * ---------------------------------------------------------------- */
    function initPageFader() {
        const fader = doc.getElementById("page_fader");
        if (!fader) return;

        const setProgress = (value) => fader.style.setProperty("--p", String(Math.round(Math.min(100, Math.max(0, value)))));
        let leaveTimer = 0;

        const hide = (instant = false) => {
            window.clearTimeout(leaveTimer);
            if (fader.classList.contains("is-hidden")) return;
            setProgress(100);
            const opacity = parseFloat(getComputedStyle(fader).opacity) || 0;
            if (instant || opacity < 0.05 || mqReducedMotion.matches || typeof fader.animate !== "function") {
                fader.classList.add("is-hidden");
                root.classList.remove("fader-continue");
                root.style.removeProperty("--fader-from");
                return;
            }
            // Schon sichtbar: den vollen Rahmen kurz zeigen, dann weich ausblenden
            fader
                .animate([{ opacity }, { opacity: 0 }], { duration: 350, delay: 200, easing: "ease", fill: "forwards" })
                .finished.then(() => {
                    fader.classList.add("is-hidden");
                    root.classList.remove("fader-continue");
                    root.style.removeProperty("--fader-from");
                    fader.getAnimations().forEach((animation) => animation.cancel());
                })
                .catch(() => {});
        };

        // Seitenwechsel mit schon sichtbarer Blende: die naechste Seite uebernimmt sie nahtlos
        // (Inline-Skript in page-fader.php), statt sie nach 0,3 s ein zweites Mal einzublenden.
        // Das gilt, sobald sie ueberhaupt zu sehen ist: Kommt die naechste Seite schnell (aus dem
        // Cache), ist die Blende beim Wechsel erst halb eingeblendet - frueher zaehlte das nicht,
        // sie verschwand und erschien auf der neuen Seite ein zweites Mal. Die Deckkraft geht mit,
        // damit sie dort von derselben Stelle aus weiter einblendet.
        window.addEventListener("pagehide", () => {
            if (fader.classList.contains("is-hidden")) return;
            const opacity = parseFloat(getComputedStyle(fader).opacity) || 0;
            if (opacity < 0.03) return;
            try {
                sessionStorage.setItem("djsFader", Date.now() + ":" + opacity.toFixed(2));
            } catch (e) {}
        });

        // Fortschritt: die Seite selbst (das Skript laeuft deferred), die Schriften und alle Bilder,
        // die gerade noch laden (spaet nachladende loading="lazy"-Bilder zaehlen nicht).
        const pending = Array.from(doc.images).filter((img) => !img.complete && img.loading !== "lazy");
        const total = pending.length + 2;
        let done = 1;
        const step = () => {
            done += 1;
            setProgress((done / total) * 100);
        };
        setProgress((done / total) * 100);
        pending.forEach((img) => {
            img.addEventListener("load", step, { once: true });
            img.addEventListener("error", step, { once: true });
        });
        if (doc.fonts) doc.fonts.ready.then(step);
        else step();

        if (doc.readyState === "complete") {
            hide(true);
        } else {
            window.addEventListener("load", () => hide(), { once: true });
            // Spaetestens nach 2,5 s freigeben, auch wenn ein externes Bild haengt.
            window.setTimeout(() => hide(), 2500);
        }

        const skipFile = /\.(jpe?g|png|gif|webp|avif|svg|pdf|zip|mp3|mp4|m4a|webm)$/i;

        doc.addEventListener("click", (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            const link = event.target.closest("a[href]");
            if (!link || link.hasAttribute("download")) return;
            if (link.target && link.target !== "_self") return;
            if (link.hasAttribute("data-carousel-extra") || link.hasAttribute("data-vc-accordion") || link.hasAttribute("data-no-fader") || link.hasAttribute("data-lightbox")) return;

            let url;
            try {
                url = new URL(link.href, window.location.href);
            } catch (e) {
                return;
            }
            if (url.origin !== window.location.origin) return;
            if (url.pathname === window.location.pathname && url.search === window.location.search) return;
            if (skipFile.test(url.pathname) || url.pathname.includes("/wp-admin")) return;

            // Keine kuenstliche Wartezeit: der Browser navigiert sofort, die Blende erscheint (CSS)
            // erst, wenn die naechste Seite auf sich warten laesst. Faengt ein spaeteres Skript den
            // Klick doch noch ab, bleibt sie aus.
            window.setTimeout(() => {
                if (event.defaultPrevented) return;
                fader.getAnimations().forEach((animation) => animation.cancel());
                setProgress(0);
                fader.classList.remove("is-hidden");
                // Kein Seitenwechsel gefolgt (Download, 204 ...): wieder freigeben
                leaveTimer = window.setTimeout(() => hide(), 8000);
            }, 0);
        });

        // Zurueck-Button (bfcache): Blende sofort entfernen
        window.addEventListener("pageshow", (event) => {
            if (event.persisted) hide(true);
        });
    }

    /* ------------------------------------------------------------------
     * 9. Parallax
     * ---------------------------------------------------------------- */
    function initParallax() {
        if (!effectsAllowed()) return;

        // Seitenhintergrund (Customizer "Parallax Background")
        const body = doc.body;
        const parallaxBg = body.classList.contains("parallax-background") && body.classList.contains("custom-background");

        // Header-Bild (Customizer "Parallax Header")
        const images = Array.from(doc.querySelectorAll("img[data-parallax]"));

        if (parallaxBg || images.length) {
            const update = rafThrottle(() => {
                const y = window.scrollY;
                // Wie bisher: das feste Hintergrundbild wandert ganz langsam mit (1/68 der Strecke).
                // Inline, weil WordPress' Customizer-<style> sonst die Position vorgibt.
                if (parallaxBg) body.style.backgroundPositionY = `${(y / 68).toFixed(1)}px`;
                // Bild bleibt um den Faktor hinter der Seite zurueck (0.8 = laeuft mit 20 % Tempo, wie
                // parallax.js mit speed 0.2), sobald der Banner oben aus dem Bild laeuft.
                images.forEach((img) => {
                    const box = img.parentElement.getBoundingClientRect();
                    if (box.bottom < 0 || box.top > window.innerHeight) return;
                    const factor = parseFloat(img.dataset.parallax) || 0.8;
                    img.style.transform = `translate3d(0, ${Math.round(Math.max(0, -box.top) * factor)}px, 0)`;
                });
            });
            window.addEventListener("scroll", update, PASSIVE);
            update();
        }

        // Rellax-Ebenen (Customizer "Rellax Speed ..."). Nur Elemente mit Geschwindigkeit != 0 -
        // ein transform auf grossen Containern bricht sonst position:fixed darin.
        if (typeof window.Rellax === "function") {
            const layers = Array.from(doc.querySelectorAll(".rellax")).filter((el) => parseFloat(el.dataset.rellaxSpeed || "0") !== 0);
            if (layers.length) {
                layers.forEach((el) => el.classList.add("rellax-active"));
                window.rellax = new window.Rellax(".rellax-active", { center: false });
            }
        }
    }

    /* ------------------------------------------------------------------
     * 10. Tabs ([data-tabs] mit role="tab"-Links, z. B. Portfolio-Kategorien)
     *     Ohne JS sind es normale Links (?tab=slug); mit JS wird ohne Neuladen umgeschaltet.
     * ---------------------------------------------------------------- */
    function initTabs() {
        doc.querySelectorAll("[data-tabs]").forEach((list) => {
            const tabs = Array.from(list.querySelectorAll('[role="tab"]'));
            const activate = (tab, focus) => {
                tabs.forEach((t) => {
                    const on = t === tab;
                    t.classList.toggle("tab-active", on);
                    t.setAttribute("aria-selected", String(on));
                    t.tabIndex = on ? 0 : -1;
                    const pane = doc.getElementById(t.getAttribute("aria-controls"));
                    if (pane) pane.hidden = !on;
                });
                if (focus) tab.focus();
                if (tab.href) window.history.replaceState(null, "", tab.href);
            };

            tabs.forEach((tab) => {
                tab.tabIndex = tab.getAttribute("aria-selected") === "true" ? 0 : -1;
                tab.addEventListener("click", (event) => {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
                    event.preventDefault();
                    activate(tab, false);
                });
            });

            list.addEventListener("keydown", (event) => {
                const current = tabs.indexOf(doc.activeElement);
                if (current < 0) return;
                const moves = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
                if (event.key in moves) {
                    event.preventDefault();
                    activate(tabs[(current + moves[event.key] + tabs.length) % tabs.length], true);
                } else if (event.key === "Home" || event.key === "End") {
                    event.preventDefault();
                    activate(tabs[event.key === "Home" ? 0 : tabs.length - 1], true);
                }
            });
        });
    }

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
     * 11. Kleinigkeiten
     * ---------------------------------------------------------------- */
    /** Schliessen-Button in Hinweisen ([alert]-Shortcode) */
    /* ------------------------------------------------------------------
     * 10c. Tools merken: der Stern an jedem Eintrag der Uebersicht und der Knopf "Merken"
     *      unter einem Tool. Die Liste (Adresse und Titel) liegt nur im Browser (localStorage)
     *      und entsteht allein durch Klick; die Uebersicht zeigt sie als Leiste "Gemerkt".
     *      Sie gilt je Domain - in der Uebersicht lassen sich aber auch Tools anderer Seiten
     *      des Netzwerks merken.
     * ---------------------------------------------------------------- */
    function initToolFavorites() {
        const KEY = "djs-tool-favs";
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
    /* Runde Zaehler (.tool-box__count, .tool-favs__hits) in Browsern ohne CSS text-box: wie weit
       liegt die Mitte der Ziffern neben der Mitte der Zeile? sections.css gleicht das mit
       --count-nudge aus (in em, nach unten positiv). */
    /* Kontextmenue nur auf Bildern sperren (Customizer "Enable Contextmenu": "Blocked on images only").
       Links, Text und das Menue der Tastatur bleiben wie gewohnt. */
    function initImageMenu() {
        if (doc.body?.dataset.imageMenu !== "off") return;
        doc.addEventListener("contextmenu", (event) => {
            if (event.target instanceof Element && event.target.closest("img, picture, canvas, video, svg image")) event.preventDefault();
        });
        // Ziehen eines Bildes auf den Schreibtisch waere derselbe Weg
        doc.addEventListener("dragstart", (event) => {
            if (event.target instanceof HTMLImageElement) event.preventDefault();
        });
    }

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
        const NUMBER = /^[+-]?\d{1,3}(?:[.\s]?\d{3})*(?:,\d+)?$|^[+-]?\d+(?:\.\d+)?$/;
        const number = (value) => {
            if (!NUMBER.test(value)) return NaN;
            return value.includes(",") ? parseFloat(value.replace(/[.\s]/g, "").replace(",", ".")) : parseFloat(value);
        };

        const tables = Array.from(content.querySelectorAll("table"))
            .filter((table) => {
                const head = table.tHead?.rows;
                const body = table.tBodies[0];
                return (
                    head?.length === 1 &&
                    body &&
                    body.rows.length >= 3 &&
                    !table.classList.contains("no-tools") &&
                    !table.querySelector("[colspan], [rowspan], table, input, select, textarea") &&
                    !table.closest("[ng-app], [ng-controller], [data-ng-app], .ng-scope, .no-tools")
                );
            })
            .map((table) => {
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
                const quote = (cell) => '"' + cell.innerText.replace(/\s+/g, " ").trim().replace(/"/g, '""') + '"';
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

    /* Knopf mit data-dialog-open="<id>" oeffnet den <dialog> mit dieser ID (z. B. der Hinweis eines Tools) */
    function initDialogButtons() {
        doc.addEventListener("click", (event) => {
            const button = event.target instanceof Element ? event.target.closest("[data-dialog-open]") : null;
            const dialog = button ? doc.getElementById(button.dataset.dialogOpen) : null;
            if (dialog && typeof dialog.showModal === "function" && !dialog.open) dialog.showModal();
        });
    }

    function initDismiss() {
        doc.addEventListener("click", (event) => {
            const button = event.target.closest('[data-dismiss="alert"]');
            if (!button) return;
            button.closest(".alert")?.remove();
        });
    }

    /** Anker auf eine Akkordeon-Sektion (<details id>) oeffnet sie */
    function openTargetDetails() {
        const open = () => {
            if (!window.location.hash) return;
            let target;
            try {
                target = doc.querySelector(decodeURIComponent(window.location.hash));
            } catch (e) {
                return;
            }
            const details = target?.closest("details");
            if (details) {
                details.open = true;
                details.scrollIntoView({ block: "start" });
            }
        };
        open();
        window.addEventListener("hashchange", open);
    }

    /* ------------------------------------------------------------------
     * 12. Verschiebbare Dialoge
     * Fenster lassen sich am Griff (Titelzeile) mit Maus, Stift oder Finger verschieben.
     * Die Position steht in --drag-x/--drag-y (CSS) und wird beim Schliessen zurueckgesetzt.
     * ---------------------------------------------------------------- */
    const DRAGGABLE = [
        ["#script_fullscreen", ".title_row"], // Einwilligung (DJS-Extensions)
        [".site-search__box", null], // Vollbild-Suche: das ganze Fenster ausser Eingaben
        [".glass-dialog__box", ".glass-dialog__bar"], // Meldungen (z. B. Hinweis eines Tools)
    ];

    function initDraggable() {
        DRAGGABLE.forEach(([boxSelector, handleSelector]) => {
            doc.querySelectorAll(boxSelector).forEach((box) => {
                const handle = handleSelector ? box.querySelector(handleSelector) : box;
                if (!handle) return;
                box.classList.add("is-draggable");
                let drag = null;

                const place = (x, y) => {
                    box.style.setProperty("--drag-x", `${Math.round(x)}px`);
                    box.style.setProperty("--drag-y", `${Math.round(y)}px`);
                };
                // classList.remove schreibt das class-Attribut auch ohne Aenderung neu und loest damit
                // den MutationObserver unten erneut aus. Deshalb nur anfassen, wenn wirklich gesetzt.
                const stopDragging = () => {
                    drag = null;
                    if (box.classList.contains("is-dragging")) box.classList.remove("is-dragging");
                };
                const reset = () => {
                    stopDragging();
                    place(0, 0);
                };

                handle.addEventListener("pointerdown", (event) => {
                    if (event.button !== 0 || event.target.closest("button, a, input, select, textarea, label")) return;
                    const style = getComputedStyle(box);
                    drag = {
                        x: event.clientX,
                        y: event.clientY,
                        dx: parseFloat(style.getPropertyValue("--drag-x")) || 0,
                        dy: parseFloat(style.getPropertyValue("--drag-y")) || 0,
                        rect: box.getBoundingClientRect(),
                    };
                    handle.setPointerCapture(event.pointerId);
                    box.classList.add("is-dragging");
                    event.preventDefault();
                });

                handle.addEventListener("pointermove", (event) => {
                    if (!drag) return;
                    const { rect } = drag;
                    // Griff bleibt immer im sichtbaren Bereich
                    const mx = Math.min(Math.max(event.clientX - drag.x, 120 - rect.right), window.innerWidth - 120 - rect.left);
                    const my = Math.min(Math.max(event.clientY - drag.y, -rect.top), window.innerHeight - 48 - rect.top);
                    place(drag.dx + mx, drag.dy + my);
                });

                handle.addEventListener("pointerup", stopDragging);
                handle.addEventListener("pointercancel", stopDragging);

                // Beim naechsten Oeffnen wieder mittig
                const dialog = box.closest("dialog");
                if (dialog) {
                    dialog.addEventListener("close", reset);
                } else {
                    // Nur beim Wechsel offen -> zu zuruecksetzen, sonst schaukeln sich Observer und
                    // reset() endlos auf (Seite friert ein, z. B. beim Schliessen der Einwilligung).
                    let wasOpen = box.classList.contains("open");
                    new MutationObserver(() => {
                        const isOpen = box.classList.contains("open");
                        if (wasOpen && !isOpen) reset();
                        wasOpen = isOpen;
                    }).observe(box, { attributes: true, attributeFilter: ["class"] });
                }
            });
        });
    }

    /* ------------------------------------------------------------------
     * 13. Einwilligungs-Fenster: gleich breite Button-Paare
     * Jede Zeile (Skript-Paar im Formular, Cookie-Paar in der Fusszeile) wird so breit wie ihre
     * laengere Beschriftung: --btn-row-w in em, damit die Schriftgroessen-Einstellung mitskaliert.
     * Das CSS kuerzt einzeilig mit Ellipse; gekuerzte Buttons zeigen den vollen Text als Tooltip.
     * ---------------------------------------------------------------- */
    function initConsentButtons() {
        const box = doc.getElementById("script_fullscreen");
        if (!box) return;
        const rows = [box.querySelector("form.script"), box.querySelector("form.script .footer_row")].filter(Boolean);
        const buttonsOf = (row) => Array.from(row.children).filter((el) => el.matches(".btn"));
        const all = rows.flatMap(buttonsOf);
        if (!all.length) return;

        const measure = () => {
            // Alle auf natuerliche Breite stellen, einmal lesen, zuruecksetzen (zwei Layouts statt acht)
            all.forEach((btn) => {
                btn.style.flex = "none";
                btn.style.maxWidth = "none";
                btn.style.width = "max-content";
            });
            const widths = new Map(all.map((btn) => [btn, btn.offsetWidth]));
            all.forEach((btn) => {
                btn.style.flex = btn.style.maxWidth = btn.style.width = "";
            });
            rows.forEach((row) => {
                const buttons = buttonsOf(row);
                if (!buttons.length) return;
                const width = Math.max(...buttons.map((btn) => widths.get(btn))) + 1;
                const fontSize = parseFloat(getComputedStyle(buttons[0]).fontSize) || 16;
                row.style.setProperty("--btn-row-w", `${(width / fontSize).toFixed(3)}em`);
            });
        };

        const markTruncated = () => {
            all.forEach((btn) => {
                if (btn.scrollWidth > btn.clientWidth + 1) btn.title = btn.textContent.trim();
                else btn.removeAttribute("title");
            });
        };

        measure();
        if (doc.fonts) doc.fonts.ready.then(measure);
        if ("ResizeObserver" in window) {
            const observer = new ResizeObserver(markTruncated);
            all.forEach((btn) => observer.observe(btn));
        }
    }

    /**
     * Galerien im alten Block-Format (<figure><ul class="blocks-gallery-grid">): Jetpack Carousel
     * sucht seine Daten am <ul>, WordPress schreibt sie aber an die <figure>. Ohne Kopie oeffnet
     * ein Klick aufs Bild nichts. Neue Galerien (has-nested-images) brauchen das nicht.
     */
    function linkLegacyGalleries() {
        doc.querySelectorAll("figure.wp-block-gallery[data-carousel-extra]:not(.has-nested-images)").forEach((figure) => {
            const list = figure.querySelector(":scope > ul.blocks-gallery-grid:not([data-carousel-extra])");
            if (list) list.setAttribute("data-carousel-extra", figure.getAttribute("data-carousel-extra"));
        });
    }

    /** Beitragslisten wie bisher: der Schatten oben an den Kacheln (ab der zweiten) wandert
     *  zweimal hin und her, je Kachel 2-7s lang. Startet erst, wenn die Kachel ins Bild kommt. */
    function initPostShade() {
        if (!effectsAllowed() || !("IntersectionObserver" in window)) return;
        const cards = doc.querySelectorAll(".has-frame .page-shell.layout:not(.layout--sidebar-none) .post-list > .post-card.type-post:not(:first-child)");
        if (!cards.length) return;
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    const card = entry.target;
                    card.style.setProperty("--shade-duration", `${Math.floor(Math.random() * 6 + 2)}s`);
                    card.classList.add("has-shade-shift");
                    observer.unobserve(card);
                });
            },
            { threshold: 0.15 },
        );
        cards.forEach((card) => observer.observe(card));
    }

    function markEmptyEmbeds() {
        doc.querySelectorAll(".wp-block-embed__wrapper").forEach((wrapper) => {
            if (wrapper.children.length === 0) wrapper.classList.add("no-element");
        });
    }

    /** 3D-Tag-Cloud (Plugin "HTML5 Cumulus", TagCanvas): Die Zeichenflaeche ist fest (meist
     *  400x400) und wird per CSS auf die Spaltenbreite verkleinert. Ist das Widget breiter (Tablet,
     *  Sidebar unter dem Inhalt), wird sie vor dem Start auf die volle Breite verbreitert: Die Kugel
     *  bleibt gleich gross (TagCanvas richtet sie nach der kuerzeren Seite), lange Woerter am Rand
     *  haben Platz, statt abgeschnitten zu werden. Laeuft vor jQuery(document).ready des Plugins. */
    function fitTagCanvas() {
        doc.querySelectorAll('.sidebar-widget canvas[id^="canvas-"]').forEach((canvas) => {
            const box = canvas.closest(".tagcloud") || canvas.parentElement;
            const width = Math.floor(box.clientWidth);
            if (width > canvas.width) {
                canvas.width = width;
            }
        });
    }

    /** Slider Revolution auf schmalen Bildschirmen: Unter 768px setzt glass.css die Ebenen einer
     *  Slide mittig untereinander (statt fest positioniert, einzeilig und ueber den Rand hinaus).
     *  Die Reihenfolge im Quelltext ist dabei beliebig - massgeblich ist, wie hoch der Slider die
     *  Ebenen setzt (style.top, Mitte der Ebene). Daraus entsteht hier die Reihenfolge (--sr-order); die Rollen
     *  der Texte folgen der im Slider eingestellten Schriftgroesse: der groesste ist der Titel,
     *  der zweitgroesste (bei drei und mehr Texten) der Untertitel. Der Slider baut seine Slides
     *  erst nach und nach auf, daher der Beobachter (hoechstens ein Durchlauf je Bild). */
    function initRevSliderFlow() {
        const root = doc.querySelector(".hero-revslider");
        if (!root || !("MutationObserver" in window)) {
            return;
        }
        // nur unter 768px (wie glass.css); darueber gilt die Anordnung des Sliders unveraendert
        const narrow = window.matchMedia("(width < 48rem)");
        let queued = false;
        const mark = () => {
            queued = false;
            if (!narrow.matches) {
                return;
            }
            root.querySelectorAll("sr7-slide").forEach((slide) => {
                const layers = [...slide.children].filter((el) => el.classList.contains("sr7-layer") && el.style.top !== "");
                // Neu ordnen nur, wenn der Slider Positionen geaendert hat (er schreibt beim Ueberblenden
                // laufend andere Stile). Massgeblich ist die Mitte der Ebene: Der Slider rechnet die
                // Oberkante aus der Hoehe zurueck, und die ist bei umbrochenem Text groesser.
                const key = layers.map((el) => el.style.top).join("|");
                if (slide.dataset.srFlow === key) {
                    return;
                }
                slide.dataset.srFlow = key;
                const middle = new Map(layers.map((el) => [el, parseFloat(el.style.top) + el.offsetHeight / 2]));
                layers.sort((a, b) => middle.get(a) - middle.get(b));
                // nur schreiben, was sich aendert - der Beobachter unten hoert auch auf style
                layers.forEach((el, i) => {
                    if (el.style.getPropertyValue("--sr-order") !== String(i + 1)) {
                        el.style.setProperty("--sr-order", String(i + 1));
                    }
                });
                const texts = layers.filter((el) => el.localName === "sr7-txt");
                const bySize = [...texts].sort((a, b) => parseFloat(b.style.fontSize) - parseFloat(a.style.fontSize));
                texts.forEach((el) => {
                    el.classList.toggle("sr-flow-title", el === bySize[0]);
                    el.classList.toggle("sr-flow-sub", el === bySize[1] && texts.length > 2);
                });
            });
        };
        const queue = () => {
            if (!queued) {
                queued = true;
                requestAnimationFrame(mark);
            }
        };
        mark();
        // Der Slider setzt die Positionen einer Slide teils erst, wenn sie an der Reihe ist
        new MutationObserver(queue).observe(root, { childList: true, subtree: true, attributes: true, attributeFilter: ["style"] });
        narrow.addEventListener("change", queue);
    }

    // Schriften geladen (oder gescheitert): Was auf sie gewartet hat, darf erscheinen - siehe
    // plugins.css, Dialog "Skripte von Drittanbietern".
    const fontsReady = () => root.classList.add("fonts-ready");
    if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(fontsReady, fontsReady);
    else fontsReady();

    const init = () => {
        fitTagCanvas();
        initRevSliderFlow();
        initNavigation();
        initStickyHeader();
        initPopovers();
        initSearchDialog();
        initSearchShortcut();
        initSearchSuggest();
        initDisplaySettings();
        initFixedFooter();
        initCookieControl();
        initScrollTop();
        initPageFader();
        initParallax();
        initTabs();
        initToolFilter();
        initToolFavorites();
        initToolHub();
        initCountNudge();
        initImageMenu();
        initTableTools();
        initDismiss();
        initDialogButtons();
        openTargetDetails();
        markEmptyEmbeds();
        linkLegacyGalleries();
        initDraggable();
        initPostShade();
        initConsentButtons();
        initPrint();
    };

    /* Druck (print.css): Die Kopfzeile nennt den Tag des Ausdrucks - bei einem Rechenergebnis
       gehoert er dazu, und aus PHP kaeme bei Seiten aus dem Cache der Tag der Erzeugung.
       Zugeklappte Bereiche (details) werden fuer den Ausdruck geoeffnet und danach wieder
       geschlossen, damit ihr Inhalt auf dem Papier steht. */
    const initPrint = () => {
        const stamp = doc.querySelector(".print-head__date");
        const today = () => {
            if (stamp) {
                stamp.textContent = new Date().toLocaleDateString(doc.documentElement.lang || undefined, { day: "2-digit", month: "2-digit", year: "numeric" });
            }
        };
        let opened = [];
        today();
        window.addEventListener("beforeprint", () => {
            today();
            opened = [...doc.querySelectorAll("#main details:not([open])")];
            opened.forEach((el) => { el.open = true; });
        });
        window.addEventListener("afterprint", () => {
            opened.forEach((el) => { el.open = false; });
            opened = [];
        });
    };

    if (doc.readyState === "loading") {
        doc.addEventListener("DOMContentLoaded", init, { once: true });
    } else {
        init();
    }
})();
