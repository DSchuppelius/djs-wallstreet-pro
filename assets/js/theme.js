/*!
 * DJS-Wallstreet-Pro - theme.js
 * Seitenverhalten ohne jQuery/Bootstrap. Ersetzt menu.js, page.js, page_fader.js,
 * parallax/enabled.js, parallax.min.js und djs.js.
 *
 *  1. Hauptnavigation (mobil: Panel + Akkordeon, Desktop: Hover/Fokus/Klick), eingeklappt,
 *     wenn das Menue nicht neben das Logo passt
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
 * 14. Gruss in der Entwicklerkonsole (Customizer "Developer console")
 * 15. Kantenlicht: ein Lichtfleck folgt der Maus ueber die Kacheln (Customizer "Licht")
 */
(() => {
    "use strict";

    const doc = document;
    const root = doc.documentElement;
    const mqWide = window.matchMedia("(min-width: 70rem)");
    /*
     * Menue waagerecht? Breit genug (70rem) und nicht eingeklappt: Passt das Menue nicht neben Logo
     * und Werkzeuge, setzt header-fit.js (inline hinter dem Header) nav-compact an <html>, und es gilt
     * der Aufbau schmaler Bildschirme. Gleiche Schnittstelle wie matchMedia (matches, "change").
     */
    const mqNav = (() => {
        const events = new EventTarget();
        const now = () => mqWide.matches && !root.classList.contains("nav-compact");
        let last = now();
        const state = {
            get matches() {
                return now();
            },
            addEventListener: (type, listener) => events.addEventListener(type, listener),
            /** Nach einer neuen Messung: "change" melden, wenn sich der Zustand geaendert hat. */
            update() {
                if (now() === last) return;
                last = now();
                events.dispatchEvent(new Event("change"));
            },
        };
        mqWide.addEventListener("change", () => state.update());
        return state;
    })();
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

    /*
     * Einstellungen des Besuchers (Schriftgroesse, Farbschema) als Cookie statt im Speicher der
     * Adresse: Der Speicher gilt je Adresse, Sprachfassungen unter eigener Subdomain
     * (en.example.org) haetten sonst jede ihre eigene Einstellung. Die gemeinsame Domain nennt
     * data-prefs-domain am <html> (Filter djs_prefs_cookie_domain); ohne sie gilt das Cookie nur
     * fuer die aufgerufene Adresse. Ein frueherer Eintrag im Speicher zieht beim ersten Lesen um.
     * Nimmt der Browser kein Cookie an, bleibt es beim Speicher.
     */
    const prefs = (() => {
        const LEGACY = { "djs-font-size": "fontSize", "djs-color-mode": "djs-color-mode" };
        const host = window.location.hostname;
        const shared = (root.dataset.prefsDomain || "").toLowerCase();
        const domain = shared && (host === shared || host.endsWith(`.${shared}`)) ? `; domain=${shared}` : "";
        const attrs = `; path=/; SameSite=Lax${domain}${window.location.protocol === "https:" ? "; Secure" : ""}`;

        const read = (name) => {
            const hit = doc.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
            return hit ? decodeURIComponent(hit[1]) : null;
        };
        // Ein Cookie nur fuer diese Adresse (aus der Zeit vor der gemeinsamen Domain) stuende neben dem
        // gemeinsamen und koennte ihm widersprechen
        const dropLocal = (name) => {
            if (domain) doc.cookie = `${name}=; max-age=0; path=/`;
        };
        const write = (name, value) => {
            dropLocal(name);
            doc.cookie = `${name}=${encodeURIComponent(value)}; max-age=31536000${attrs}`;
            return read(name) === value;
        };

        return {
            get(name) {
                const value = read(name);
                if (value !== null) {
                    // Das Cookie gilt - ein alter Eintrag dieser Adresse kaeme sonst nach dem Zuruecksetzen wieder
                    storage.remove(LEGACY[name]);
                    return value;
                }
                const old = storage.get(LEGACY[name]);
                if (old !== null && write(name, old)) storage.remove(LEGACY[name]);
                return old;
            },
            set(name, value) {
                if (write(name, value)) storage.remove(LEGACY[name]);
                else storage.set(LEGACY[name], value);
            },
            remove(name) {
                dropLocal(name);
                doc.cookie = `${name}=; max-age=0${attrs}`;
                storage.remove(LEGACY[name]);
            },
        };
    })();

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
    /**
     * Wohin klappen die Untermenues einer Spalte auf? levels: Breite je weiterer Ebene, left/right: Platz neben der
     * Spalte. Es gewinnt die Seite, auf der mehr Ebenen nebeneinander passen, bei Gleichstand rechts. "" = auf keiner
     * passt auch nur die naechste; sie klappt dann in der Liste auf.
     */
    function submenuSide(levels, left, right) {
        const fitting = (room) => {
            let count = 0;
            let need = 0;
            while (count < levels.length && need + levels[count] <= room) need += levels[count++];
            return count;
        };
        const toLeft = fitting(left);
        const toRight = fitting(right);
        if (!toLeft && !toRight) return "";
        return toLeft > toRight ? "left" : "right";
    }

    function initNavigation() {
        const header = doc.querySelector("[data-site-header]");
        const nav = doc.getElementById("site-navigation");
        if (!header || !nav) return;

        const toggle = header.querySelector("[data-nav-toggle]");
        const submenuButton = (li) => li.querySelector(":scope > .site-menu__row > .site-menu__toggle, :scope > .site-menu__parent");

        // Hoehe: Ein Untermenue, das unten aus dem Fenster ragt, rueckt nach oben (ab der zweiten
        // Ebene) bzw. wird so hoch wie der Platz unter dem Menuepunkt und laesst sich dann rollen
        // (.is-scroll). In einem rollbaren Menue wuerden seitlich aufklappende Untermenues
        // abgeschnitten - sie klappen dort innerhalb der Liste auf (.is-inline: Klick auf den Pfeil, layout.css).
        const edge = 8;
        const fitSubmenu = (li, sub, stay = false) => {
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
            if (li.parentElement.closest(".sub-menu") && !(stay && space > window.innerHeight / 2)) {
                // nach oben hoechstens bis unter den Header - nicht ueber ihn und nicht unter die
                // Adminleiste von WordPress (deren Eintraege waeren dort verdeckt)
                const adminbar = doc.getElementById("wpadminbar");
                const barBottom = adminbar && getComputedStyle(adminbar).position === "fixed" ? adminbar.getBoundingClientRect().bottom : 0;
                const ceiling = Math.max(edge, barBottom + edge, header.getBoundingClientRect().bottom);
                const shift = Math.max(0, Math.min(top - ceiling, top + height - room));
                sub.style.marginTop = `${(parseFloat(sub.style.marginTop) || 0) - shift}px`;
                space = room - (top - shift);
            }
            if (height > space) {
                sub.style.maxHeight = `${Math.max(space, 96)}px`;
                sub.classList.add("is-scroll", "is-inline");
            }
        };

        const childMenus = (menus) => menus.flatMap((menu) => Array.from(menu.querySelectorAll(":scope > li > .sub-menu")));
        // Tools, die noch nachkommen, sind laenger als ihr Platzhalter: mit der groessten Breite rechnen
        const menuWidth = (menu) => (menu.querySelector(":scope > li > [data-tool-menu]") && parseFloat(getComputedStyle(menu).maxWidth)) || menu.offsetWidth;

        // Seite: Eine Spalte bestimmt fuer alle ihre Eintraege, wohin deren Untermenues aufklappen, ehe das erste
        // aufgeht (submenuSide). Ab der zweiten Ebene geht es in der eingeschlagenen Richtung weiter - auf der
        // anderen Seite laegen sie ueber der Spalte davor. Reicht der Platz nicht, klappen sie in der Liste auf.
        // Ein Untermenue, das hoeher ist als der Platz unter dem Header, wird selbst zur Liste (fitSubmenu):
        // Neben ihm braucht nichts mehr Platz.
        const placeChildren = (li, sub) => {
            const menus = childMenus([sub]);
            if (!menus.length || sub.classList.contains("is-inline")) return;
            const tallest = window.innerHeight - edge - header.getBoundingClientRect().bottom;
            const levels = [];
            for (let deeper = menus; deeper.length; deeper = childMenus(deeper.filter((menu) => menu.offsetHeight <= tallest))) {
                // 6 px: Abstand zur Spalte davor (layout.css)
                levels.push(6 + Math.max(...deeper.map(menuWidth)));
            }
            const { left, right } = sub.getBoundingClientRect();
            const nested = li.parentElement.closest(".sub-menu");
            const flipped = li.classList.contains("flip");
            const side = submenuSide(levels, nested && !flipped ? 0 : left - edge, nested && flipped ? 0 : window.innerWidth - edge - right);
            sub.classList.toggle("is-inline", side === "");
            menus.forEach((menu) => menu.parentElement.classList.toggle("flip", side === "left"));
        };

        const placeSubmenu = (li) => {
            const sub = li.querySelector(":scope > .sub-menu");
            if (!sub) return;
            [sub, ...sub.querySelectorAll(".sub-menu.is-inline")].forEach((menu) => {
                menu.style.marginTop = "";
                menu.style.maxHeight = "";
                menu.style.width = "";
                menu.classList.remove("is-scroll", "is-inline");
            });
            // klappt es in der Liste auf, gibt es nichts auszurichten
            if (!mqNav.matches || li.closest(".sub-menu.is-inline")) return;
            // Die oberste Ebene richtet sich am Fensterrand aus, alle weiteren hat ihre Spalte schon ausgerichtet
            if (!li.parentElement.closest(".sub-menu")) {
                li.classList.remove("flip");
                li.classList.toggle("flip", sub.getBoundingClientRect().right > window.innerWidth - edge);
            }
            fitSubmenu(li, sub);
            placeChildren(li, sub);
            // Klappen die Eintraege in der Liste auf, ist sie gleich so breit, wie lange Namen darin sie machten
            // (hoechstens bis zum Fensterrand) - sonst wanderten die Pfeile beim Auf- und Zuklappen hin und her
            if (sub.classList.contains("is-inline") && childMenus([sub]).length) {
                const { left, right } = sub.getBoundingClientRect();
                const space = Math.floor(li.classList.contains("flip") ? right - edge : window.innerWidth - edge - left);
                sub.style.width = `${Math.min(parseFloat(getComputedStyle(sub).maxWidth) || space, space)}px`;
            }
        };

        // Klappt in einer Liste etwas auf oder zu, aendert sich ihre Hoehe: Platz neu bemessen. Sie bleibt dabei
        // stehen, damit der Eintrag nicht unter dem Zeiger wegrutscht - ausser es bliebe zu wenig zu sehen.
        const refitList = (sub) => {
            const scrolled = sub.scrollTop;
            sub.style.maxHeight = "";
            sub.classList.remove("is-scroll");
            fitSubmenu(sub.parentElement, sub, true);
            sub.scrollTop = scrolled;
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
            const before = button.getBoundingClientRect().top;
            li.parentElement.querySelectorAll(":scope > li.is-open").forEach((sibling) => {
                if (sibling !== li) setSubmenu(sibling, false);
            });
            setSubmenu(li, open);
            const list = mqNav.matches && li.closest(".sub-menu.is-inline");
            if (list) {
                refitList(list);
                // Klappt darueber ein anderer Bereich zu, rollt die Liste mit: Der Eintrag bleibt unter dem Zeiger
                list.scrollTop += button.getBoundingClientRect().top - before;
            }
        });

        // Desktop mit Maus: Untermenues oeffnen per Hover (CSS); hier nur Ausrichtung + Aufraeumen.
        nav.querySelectorAll(".menu-item-has-children, .page_item_has_children").forEach((li) => {
            li.addEventListener("mouseenter", () => {
                if (mqNav.matches && mqHover.matches) placeSubmenu(li);
            });
            li.addEventListener("mouseleave", () => {
                // in einer Liste bleibt ein per Klick aufgeklappter Bereich offen, bis das Menue
                // selbst zugeht
                if (!mqNav.matches || !mqHover.matches || li.closest(".sub-menu.is-inline")) return;
                if (li.classList.contains("is-open")) {
                    setSubmenu(li, false);
                } else {
                    li.querySelectorAll("li.is-open").forEach((child) => setSubmenu(child, false));
                }
            });
        });

        // Tastatur: Fokus verlaesst ein offenes Untermenue -> schliessen (Desktop). In einer Liste erst, wenn er
        // sie verlaesst: Er wandert schon beim Druecken der Maustaste zum naechsten Pfeil. Ginge der Bereich
        // darueber da zu, rutschte der Pfeil vor dem Loslassen weg und der Klick ginge ins Leere
        nav.addEventListener("focusout", (event) => {
            if (!mqNav.matches) return;
            nav.querySelectorAll("li.is-open").forEach((li) => {
                if (!(li.closest(".sub-menu.is-inline") ?? li).contains(event.relatedTarget)) setSubmenu(li, false);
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
                        item.className = "menu-item djs-tool-menu__item";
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
                // Die REST-Adresse kann Parameter tragen (Sprache, einfache Permalinks): Route in den Pfad setzen
                const menuUrl = new URL(api.href);
                if (menuUrl.searchParams.has("rest_route")) menuUrl.searchParams.set("rest_route", "/djs/v1/tools/menu");
                else menuUrl.pathname = menuUrl.pathname.replace(/\/?$/, "/") + "djs/v1/tools/menu";
                request ??= fetch(menuUrl.href, { credentials: "same-origin" })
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

    /*
     * Menue und Symbole der Topbar einklappen, wenn sie nicht passen (assets/js/header-fit.js): Die
     * erste Messung lief schon vor dem Zeichnen - mit Ersatzschrift und noch ohne den Cookie-Knopf,
     * der erst im Footer kommt. Neu gemessen wird, wenn sich die Breite des Headers aendert (Fenster,
     * Scrollbalken; die Topbar ist so breit wie er), und frisch, also ohne die Schwelle gegen
     * Hin-und-her-Kippen, wenn sich der Inhalt aendert: jetzt (Cookie-Knopf da), wenn Schriften und
     * Logo geladen sind und wenn der Customizer Menue, Logo oder Topbar austauscht. Sonst hielte die
     * Schwelle einen Zustand fest, den nur die Ersatzschrift verlangt hatte.
     */
    function initHeaderFit() {
        const header = doc.querySelector("[data-site-header]");
        if (!header || typeof window.djsFitHeader !== "function") return;
        let fresh = false;
        const run = rafThrottle(() => {
            window.djsFitHeader(fresh);
            fresh = false;
            mqNav.update();
        });
        const remeasure = () => {
            fresh = true;
            run();
        };
        let width = header.clientWidth;
        if ("ResizeObserver" in window) {
            new ResizeObserver(() => {
                if (header.clientWidth === width) return;
                width = header.clientWidth;
                run();
            }).observe(header);
        } else {
            window.addEventListener("resize", () => run(), PASSIVE);
        }
        mqWide.addEventListener("change", () => run());
        doc.fonts?.ready.then(remeasure);
        header.querySelectorAll(".site-header__brand img").forEach((img) => {
            if (!img.complete) img.addEventListener("load", remeasure, { once: true });
        });
        window.wp?.customize?.selectiveRefresh?.bind("partial-content-rendered", remeasure);
        remeasure();
    }

    /* ------------------------------------------------------------------
     * 2. Fester Header
     * ---------------------------------------------------------------- */
    function initStickyHeader() {
        const header = doc.querySelector("[data-site-header]");
        if (!header) return;

        const sticky = header.classList.contains("is-sticky");
        const topbar = doc.querySelector(".site-topbar");

        // Eine Variable am <html> erbt jedes Element: Jeder neue Wert laesst den Browser die Stile
        // der ganzen Seite neu berechnen. Geschrieben wird deshalb nur ein Wert, der sich geaendert hat.
        const written = new Map();
        const setVar = (el, name, value) => {
            if (written.get(name) === value) return;
            written.set(name, value);
            el.style.setProperty(name, value);
        };

        // Abstand fuer Sprungziele und mitlaufende Kaesten (--sticky-offset): was oben verdeckt bleibt,
        // der feste Header und die WordPress-Toolbar darueber. Waehrend der Header
        // schrumpft oder waechst, aendert sich seine Hoehe mit jedem Bild - jeder Zwischenwert waere
        // eine volle Stilberechnung mitten im Scrollen. Gebraucht wird der Abstand erst, wenn die
        // Seite steht: Er folgt der Hoehe des verkleinerten Headers (unter dem landet ein Sprung),
        // geschrieben einmal nach dem Uebergang. Sofort nur beim Start und bei neuer Fensterbreite.
        let stickyTimer = 0;
        let stickyWidth = -1;
        const writeSticky = () => {
            const m = window.djsHeaderMetrics?.();
            if (m) setVar(root, "--sticky-offset", `${m.edge}px`);
        };

        // Gemessen wird mit window.djsHeaderMetrics (header-fit.js, inline hinter dem Header) - erst
        // alles, dann geschrieben: Jeder neue Wert am <html> macht die Stile der ganzen Seite
        // ungueltig, und die naechste Messung rechnet sie sofort neu. Abwechselnd gemessen und
        // geschrieben waren das beim Start vier volle Durchgaenge (PageSpeed: "Erzwungener
        // dynamischer Umbruch", live rund 200 ms). Beim Start stehen die Werte schon vom Parsen da,
        // gleiche Werte kosten nichts. Die Variablen aendern die Hoehe des Headers nicht.
        // Gibt die Hoehe des Headers zurueck (keepFlow beim Start braucht sie).
        let settling = false;
        let baseStale = false;
        const growing = () => settling && !baseStale && !header.classList.contains("is-scrolled");
        const measure = () => {
            const m = window.djsHeaderMetrics?.();
            if (!m) return header.offsetHeight;
            const scrolledNow = header.classList.contains("is-scrolled");
            // Seitenbreite ohne Scrollbalken (CSS: --page-w, z. B. fuer die Bannerhoehe)
            setVar(root, "--page-w", `${m.width}px`);
            // Glas-Header: Banner und Slider liegen darunter (CSS: --header-h). Gemessen wird nur
            // im Ausgangszustand, der verkleinerte Header soll den Seitenkopf nicht verschieben.
            // Auch nicht, waehrend er zurueckwaechst: Jede Zwischenhoehe waere eine Stilberechnung der
            // ganzen Seite und schoebe den Seitenkopf mit - settled() misst, wenn er steht.
            if (!scrolledNow && !growing()) setVar(root, "--header-h", `${m.top}px`);
            // Gestapelte Header: die Logo-Zeile scrollt weg, die Menueleiste bleibt stehen.
            if (sticky) setVar(header, "--header-hide", `${m.hide}px`);
            window.clearTimeout(stickyTimer);
            if (m.width !== stickyWidth) {
                stickyWidth = m.width;
                setVar(root, "--sticky-offset", `${m.edge}px`);
            } else if (scrolledNow) {
                stickyTimer = window.setTimeout(writeSticky, 400);
            }
            return m.height;
        };

        // Fester Platz im Seitenfluss: Der Header ist sticky (liegt im Fluss). Verkleinert er sich,
        // wuerde der ganze Inhalt nachruecken und ruckeln. Die Differenz zur Ausgangshoehe wird
        // deshalb als Aussenabstand unten ausgeglichen - der Inhalt bleibt stehen wie beim bisherigen
        // fixierten Header. Laeuft auch waehrend der Uebergaenge (ResizeObserver, vor dem Zeichnen),
        // in beide Richtungen: Auch waehrend der Header zurueckwaechst (growing), gilt die gemerkte
        // Ausgangshoehe weiter. Bis 3.92.5 fiel der Ausgleich dann sofort weg - der Inhalt sprang um
        // den Unterschied nach oben und rutschte mit dem Uebergang wieder herunter.
        // Wurde das Fenster inzwischen anders breit (baseStale), stimmt die gemerkte Hoehe nicht mehr:
        // Dann zaehlt wie beim Start die Hoehe, die der Header gerade hat, bis er wieder steht (settled).
        let baseHeight = 0;
        const keepFlow = (height = header.offsetHeight) => {
            if (!header.classList.contains("is-scrolled") && !growing()) {
                header.style.marginBottom = "";
                baseHeight = height;
                return;
            }
            const diff = baseHeight - height;
            header.style.marginBottom = diff !== 0 ? `${diff}px` : "";
        };

        // Solange der Header nach einem Wechsel seine Hoehe aendert (settling), ist das
        // Scroll-Anchoring aus: keepFlow gleicht jede neue Hoehe aus, aber erst nach dem Layout
        // (ResizeObserver). Dazwischen sieht der Browser den Inhalt nachruecken und zieht scrollY
        // hinterher - bei einem Header, der animiert schrumpft, in jedem Bild. Gezeichnet wurde davon
        // nichts, scrollY aber sprang (gemessen in Chromium: von 66 auf 30 und zurueck; Safari 27
        // und Firefox ankern ebenfalls) und liess den Zustand kippen. Ohne Anker bleibt scrollY, wo
        // es ist. Gesetzt an <html> und <body>: Chromium und Firefox genuegt <html>, Safari 27 hoert
        // nur auf <body>. overflow-anchor vererbt sich nicht - der Wechsel kostet keine
        // Stilberechnung der Seite.
        // Safari laesst einen Anker, den es schon gewaehlt hat, erst mit dem naechsten Layout fallen:
        // Erst beim Wechsel abgeschaltet, zog es scrollY trotzdem nach (gemessen: von 65 auf 56).
        // Das Anchoring ist deshalb auch aus, solange die Seite nahe der Schwelle steht (near, eine
        // Fensterhoehe darueber hinaus) - dort oben liegt ohnehin kaum etwas ueber dem Fenster, das
        // nachruecken koennte. Weiter unten gilt es (nachladende Inhalte).
        // Der Wechsel ist vorbei, wenn im Header kein Uebergang mehr laeuft - gefragt wird der
        // Browser, keine Zeitspanne: Das Logo schrumpft laenger als die Leiste, und die Hoehe
        // aendert sich zwischendurch eine Weile gar nicht. Dann wird oben neu gemessen.
        let settleRun = 0;
        let near = true;
        let anchored = true;
        const syncAnchoring = () => {
            const on = !near && !settling;
            if (on === anchored) return;
            anchored = on;
            root.style.overflowAnchor = doc.body.style.overflowAnchor = on ? "" : "none";
        };
        const transitions = () => header.getAnimations({ subtree: true }).filter((a) => a instanceof CSSTransition && (a.pending || a.playState === "running"));
        const settled = () => {
            settling = false;
            syncAnchoring();
            if (!header.classList.contains("is-scrolled")) {
                keepFlow(measure());
                baseStale = false;
            }
        };
        const awaitSettled = (run) => {
            if (run !== settleRun) return;
            const open = typeof header.getAnimations === "function" ? transitions() : [];
            if (open.length) {
                // allSettled: Ein abgebrochener Uebergang (Wechsel zurueck) lehnt sein Versprechen ab
                Promise.allSettled(open.map((a) => a.finished)).then(() => awaitSettled(run));
                return;
            }
            // Das Ende eines Uebergangs meldet der Browser vor dem Layout seines letzten Bildes:
            // erst im uebernaechsten Bild hat keepFlow auch die letzte Hoehe ausgeglichen
            window.requestAnimationFrame(() => window.requestAnimationFrame(() => run === settleRun && settled()));
        };
        const settle = () => {
            settling = true;
            syncAnchoring();
            const run = ++settleRun;
            // Uebergaenge beginnen mit der naechsten Stilberechnung: im naechsten Bild gibt es sie
            window.requestAnimationFrame(() => awaitSettled(run));
        };

        // Eine Schwelle fuer beide Richtungen: Der Zustand haengt nur von der Stelle ab, an der die Seite
        // steht, nicht vom Weg dorthin. Bis 3.92.5 lag das Verkleinern eine Header-Hoehe tiefer als
        // das Vergroessern - nach einem Schritt mit dem Mausrad war der Header gross, nach zwei
        // Schritten hinunter und einem zurueck an derselben Stelle klein. Der Abstand verhinderte ein
        // Flackern: Zog der Wechsel scrollY zurueck, kippte der Zustand gleich wieder. Jetzt aendert
        // der Wechsel scrollY nicht mehr (keepFlow und syncAnchoring, tests/header-scroll.test.mjs).
        let scrolled = false;
        const update = rafThrottle(() => {
            const threshold = (topbar ? topbar.offsetHeight : 0) + 16;
            const y = window.scrollY;
            const next = y > threshold;
            near = y <= threshold + window.innerHeight;
            syncAnchoring();
            if (next === scrolled) return;
            scrolled = next;
            settle();
            header.classList.toggle("is-scrolled", scrolled);
            doc.body.classList.toggle("body-fixed-top", scrolled);
            keepFlow();
            // Zurueck im Ausgangszustand misst settled() --header-h neu, sobald der Header steht - auch
            // wenn der ResizeObserver nichts meldet: Wurde das Fenster gescrollt schmaler (Menue
            // eingeklappt, schmaler Bildschirm), ist der Header oben oft genauso hoch wie verkleinert.
        });

        keepFlow(measure());
        if (sticky) {
            update();
            window.addEventListener("scroll", update, PASSIVE);
        }
        if ("ResizeObserver" in window) {
            const throttledMeasure = rafThrottle(measure);
            // Breite des Headers beim letzten Aufruf: Aendert sie sich verkleinert oder waehrend eines
            // Wechsels, gilt die gemerkte Ausgangshoehe nicht mehr (anderer Umbruch von Logo und Menue).
            let flowWidth = -1;
            new ResizeObserver(() => {
                if (sticky) {
                    const width = header.offsetWidth;
                    if (flowWidth !== -1 && width !== flowWidth && (scrolled || settling)) baseStale = true;
                    flowWidth = width;
                    keepFlow();
                }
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
     *     stehen oben. Die Header-Suche holt ebenso die Eintraege aus "Fehler und Loesungen".
     * ---------------------------------------------------------------- */
    const catalogs = new Map();
    const loadToolCatalog = (url) => {
        if (catalogs.has(url)) return catalogs.get(url);
        const catalog = fetch(url, { credentials: "same-origin" })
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
        catalogs.set(url, catalog);
        return catalog;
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

    /* ------------------------------------------------------------------
     * 4c. Vorschlaege unter dem Suchfeld: passende Rechner und Tabellen aus der Toolbox, dazu
     *     Eintraege aus "Fehler und Loesungen" und Ratgeber (data-search-suggest: eine Adresse je Liste).
     *     Der Katalog wird einmal geholt, sobald jemand die Suche benutzt. Jedes Wort der
     *     Eingabe muss in Titel, Kurztext, Bereich, Domain oder den Suchbegriffen vorkommen; Treffer im Titel
     *     stehen oben. Pfeiltasten waehlen, Enter oeffnet die Auswahl - ohne Auswahl sucht
     *     Enter wie bisher in Beitraegen und Seiten.
     * ---------------------------------------------------------------- */
    function initSearchSuggest() {
        const MAX = 6;
        const load = (urls) => Promise.all(urls.split(" ").filter(Boolean).map(loadToolCatalog));
        const rank = rankTool;
        // Die besten Treffer ueber alle Listen. Jede Liste mit Treffern behaelt mindestens einen Platz:
        // Bei einem Wort wie "Drucker" fuellten sonst allein die Tools die Vorschlaege.
        const best = (lists, words) => {
            const ranked = lists.map((items, list) =>
                items
                    .map((item, order) => ({ item, order, list, score: rank(item, words) }))
                    .filter((hit) => hit.score >= 0)
                    .sort((a, b) => b.score - a.score || a.order - b.order),
            );
            const first = ranked.flatMap((hits) => hits.slice(0, 1));
            const rest = ranked.flatMap((hits) => hits.slice(1));
            const byScore = (a, b) => b.score - a.score || a.list - b.list || a.order - b.order;
            return [...first, ...rest.sort(byScore).slice(0, MAX - first.length)].sort(byScore).map((hit) => hit.item);
        };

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
                load(url).then((lists) => {
                    // Eine aeltere Antwort darf eine neuere Eingabe nicht ueberschreiben
                    if (run === serial) render(best(lists, words));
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
        const FONT_KEY = "djs-font-size";
        const COLOR_KEY = "djs-color-mode";

        // Einen frueheren Eintrag im Speicher dieser Adresse in das Cookie uebertragen
        prefs.get(FONT_KEY);

        const baseSize = parseFloat(getComputedStyle(root).getPropertyValue("--general-font-size")) || 16;
        const minSize = baseSize - 2;
        const maxSize = baseSize + 3;

        doc.querySelectorAll("[data-font-size]").forEach((button) => {
            button.addEventListener("click", () => {
                const step = parseInt(button.dataset.fontSize, 10);
                if (step === 0) {
                    root.style.removeProperty("font-size");
                    root.style.removeProperty("--reader-font-size");
                    prefs.remove(FONT_KEY);
                    return;
                }
                const current = parseFloat(getComputedStyle(root).fontSize) || baseSize;
                const next = Math.min(maxSize, Math.max(minSize, current + step));
                root.style.fontSize = `${next}px`;
                // Der Druck (print.css) setzt 10pt statt der Bildschirmschrift - im selben Verhaeltnis
                root.style.setProperty("--reader-font-size", `${next}px`);
                prefs.set(FONT_KEY, String(next));
            });
        });

        const colorButtons = doc.querySelectorAll("[data-color-mode]");
        if (!colorButtons.length) return;

        const serverDefault = root.dataset.colorDefault || "auto";
        const markActive = () => {
            const active = prefs.get(COLOR_KEY) || serverDefault;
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
                prefs.set(COLOR_KEY, mode);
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
     * 8. Ladeblende und weicher Seitenuebergang
     * Die Blende erscheint nur beim Ankommen von aussen (wenn das Laden dauert, CSS: 0,3 s
     * Verzoegerung) und beim Wechsel zu einer Schwesterseite des Netzwerks (mit dem Klick). Woher
     * jemand kommt, steht als Klasse am <html> (assets/js/arrival.js, inline). Sie zeigt den echten
     * Fortschritt (Seite, Schriften, noch ladende Bilder) als Lichtlinie im Glasrahmen und geht
     * mit dem load-Ereignis. Sie faengt keine Klicks ab (CSS pointer-events: none).
     * Innerhalb der Website blendet auf Wunsch der Inhalt weich ueber (initSoftPages).
     * ---------------------------------------------------------------- */
    // Domains der anderen Websites des Netzwerks, ohne "www." (functions/theme/page_arrival.php)
    let networkHostList = null;
    const networkHosts = () => (networkHostList ||= ((doc.querySelector("script[data-arrival]") || {}).dataset?.hosts || "").split(",").filter(Boolean));
    const leaveSkipFile = /\.(jpe?g|png|gif|webp|avif|svg|pdf|zip|mp3|mp4|m4a|webm)$/i;

    /* Wohin ein Klick fuehrt: "inside" (andere Seite dieser Website), "switch" (Schwesterseite im
     * Netzwerk) oder "" - er bleibt auf der Seite, oeffnet ein Fenster, laedt eine Datei, fuehrt
     * zu einer fremden Website oder gehoert einem Baustein (Lightbox, Karussell). */
    function leaveKind(event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return "";
        const link = event.target.closest ? event.target.closest("a[href]") : null;
        if (!link || link.hasAttribute("download")) return "";
        if (link.target && link.target !== "_self") return "";
        if (link.hasAttribute("data-carousel-extra") || link.hasAttribute("data-vc-accordion") || link.hasAttribute("data-no-fader") || link.hasAttribute("data-lightbox")) return "";
        let url;
        try {
            url = new URL(link.href, window.location.href);
        } catch (e) {
            return "";
        }
        if (!/^https?:$/.test(url.protocol) || leaveSkipFile.test(url.pathname) || url.pathname.includes("/wp-admin")) return "";
        if (url.origin === window.location.origin) return url.pathname === window.location.pathname && url.search === window.location.search ? "" : "inside";
        return networkHosts().includes(url.hostname.toLowerCase().replace(/^www\./, "")) ? "switch" : "";
    }

    function initPageFader() {
        const fader = doc.getElementById("page_fader");
        if (!fader) return;

        const setProgress = (value) => fader.style.setProperty("--p", String(Math.round(Math.min(100, Math.max(0, value)))));
        const opacityNow = () => parseFloat(getComputedStyle(fader).opacity) || 0;
        let leaveTimer = 0;
        // Laufendes Ausblenden (Animation) - solange es laeuft, setzt ein zweiter Aufruf nicht neu an
        let hiding = null;

        // Die Deckkraft uebernimmt ab jetzt eine eigene Animation: Ein- und Ausblenden des CSS
        // (layout.css) enden dort, wo sie gerade stehen. Liefe die Einblendung weiter, stiege die
        // Blende unter der neuen Animation weiter an; als zweite Animation der Deckkraft hielte sie
        // die neue ausserdem im Hauptthread fest. Die Freigabe nach 8 s (nur visibility) bleibt.
        const takeOver = (keyframes, options) => {
            fader.getAnimations().forEach((animation) => {
                if (animation.animationName !== "page-fader-release") animation.cancel();
            });
            return fader.animate(keyframes, { easing: "ease", fill: "both", ...options });
        };

        // Zuerst die Animationen beenden (die eigene haelt mit fill "both" die Deckkraft fest), dann
        // Klasse und Variable am <html> aendern: getAnimations() braucht aktuelle Stile - danach
        // gefragt, rechnete der Browser sofort die ganze Seite neu. Die CSS-Animationen beendet
        // display: none (is-hidden) ohnehin; die Rueckkehr startet sie neu.
        const finishHide = () => {
            hiding = null;
            fader.getAnimations().forEach((animation) => animation.cancel());
            fader.classList.add("is-hidden");
            root.classList.remove("fader-continue");
            root.style.removeProperty("--fader-from");
        };

        const hide = (instant = false) => {
            window.clearTimeout(leaveTimer);
            if (fader.classList.contains("is-hidden")) return;
            // Schon im Ausblenden (die Freigabe nach 2,5 s kam vor dem load-Ereignis): so lassen.
            // Frueher setzte der zweite Aufruf mit der halben Deckkraft neu an, die Blende sprang hoch.
            if (hiding && !instant) return;
            setProgress(100);
            const opacity = opacityNow();
            if (instant || opacity < 0.05 || mqReducedMotion.matches || typeof fader.animate !== "function") {
                finishHide();
                return;
            }
            // Ab der Deckkraft von jetzt, ohne Sprung (fill "both" haelt sie auch in der Wartezeit).
            // Ganz sichtbar: den vollen Rahmen kurz zeigen, dann weich ausblenden. Noch beim
            // Einblenden (die Seite kam schnell): gleich zurueck, so schnell, wie sie kam.
            const full = opacity > 0.99;
            const animation = takeOver([{ opacity }, { opacity: 0 }], { duration: full ? 350 : Math.max(120, Math.round(350 * opacity)), delay: full ? 200 : 0 });
            hiding = animation;
            animation.finished
                .then(() => {
                    if (hiding === animation) finishHide();
                })
                .catch(() => {});
        };

        // Wechsel zu einer Schwesterseite: Die Blende kommt sofort, ohne die 0,3 s des Ankommens -
        // dort steht sie dann von Anfang an (arrival.js: fader-continue). Ist sie weg, blendet sie
        // von null ein; blendet sie gerade aus, kehrt sie von dort aus um, statt erst zu
        // verschwinden oder auf volle Deckkraft zu springen. Steht sie noch vom Laden dieser
        // Seite, bleibt sie stehen.
        const show = () => {
            window.clearTimeout(leaveTimer);
            setProgress(0);
            // innerhalb der Website angekommen: Bis hierher hielt das CSS sie verborgen
            root.classList.remove("fader-off");
            const gone = fader.classList.contains("is-hidden");
            if (gone) fader.classList.remove("is-hidden");
            if (gone || hiding) {
                const opacity = gone ? 0 : opacityNow();
                hiding = null;
                if (typeof fader.animate === "function") takeOver([{ opacity }, { opacity: 1 }], { duration: mqReducedMotion.matches ? 1 : Math.max(120, Math.round(250 * (1 - opacity))) });
            }
            // Kein Seitenwechsel gefolgt (Download, 204 ...): wieder freigeben
            leaveTimer = window.setTimeout(() => hide(), 8000);
        };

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

        if (root.classList.contains("fader-off")) {
            // Innerhalb der Website angekommen: keine Blende (das CSS haelt sie schon verborgen)
            fader.classList.add("is-hidden");
        } else if (doc.readyState === "complete") {
            hide(true);
        } else {
            window.addEventListener("load", () => hide(), { once: true });
            // Spaetestens nach 2,5 s freigeben, auch wenn ein externes Bild haengt.
            window.setTimeout(() => hide(), 2500);
        }

        doc.addEventListener("click", (event) => {
            if (leaveKind(event) !== "switch") return;
            // Keine kuenstliche Wartezeit: der Browser navigiert sofort. Faengt ein spaeteres Skript
            // den Klick doch noch ab, bleibt die Blende aus.
            window.setTimeout(() => {
                if (!event.defaultPrevented) show();
            }, 0);
        });

        // Zurueck-Button (bfcache): Blende sofort entfernen
        window.addEventListener("pageshow", (event) => {
            if (event.persisted) hide(true);
        });
    }

    /* Weicher Uebergang zwischen den Seiten der Website (Customizer, Klasse soft-pages): Mit dem
     * Klick auf einen Link der Website zieht sich der Schleier ueber dem Inhalt zu (layout.css,
     * is-leaving), die naechste Seite loest ihn auf (arrive-inside). Der Browser navigiert sofort;
     * folgt kein Seitenwechsel (Download, 204, abgefangener Klick), geht der Schleier wieder auf.
     * Wie dicht er beim Verlassen war, erfaehrt die naechste Seite aus dem Speicher des Tabs
     * (arrival.js): Sie loest ihn von dort aus auf, ohne Sprung. */
    function initSoftPages() {
        if (!root.classList.contains("soft-pages")) return;
        const content = doc.getElementById("site-content");
        if (!content) return;
        let timer = 0;
        const stay = () => {
            window.clearTimeout(timer);
            root.classList.remove("is-leaving");
        };
        doc.addEventListener("click", (event) => {
            if (leaveKind(event) !== "inside") return;
            window.setTimeout(() => {
                if (event.defaultPrevented) return;
                root.classList.add("is-leaving");
                window.clearTimeout(timer);
                timer = window.setTimeout(stay, 4000);
            }, 0);
        });
        window.addEventListener("pagehide", () => {
            if (!root.classList.contains("is-leaving")) return;
            const opacity = parseFloat(getComputedStyle(content, "::after").opacity) || 0;
            try {
                sessionStorage.setItem("djsSoft", Date.now() + ":" + opacity.toFixed(2));
            } catch (e) {}
        });
        // Zurueck-Button (bfcache): Die Seite kommt so zurueck, wie sie verlassen wurde
        window.addEventListener("pageshow", (event) => {
            if (event.persisted) stay();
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
        // Ein festes Bild liegt auf der Ebene .page-backdrop, ein mitlaufendes am body (frame.php)
        const backdrop = doc.querySelector(".page-backdrop") || body;

        // Header-Bild (Customizer "Parallax Header")
        // Kann der Browser Animationen an die Lage eines Elements im Fenster koppeln, schiebt er
        // das Bild selbst nach (layout.css: parallax-shift) - im Takt des Scrollens statt ein
        // Bild spaeter wie das Skript, das auf Telefonen sichtbar nachhing. Das Skript nennt nur
        // den Faktor; nachgeschoben werden hier bloss die Bilder der uebrigen Browser.
        const viewLinked = window.CSS && CSS.supports("animation-timeline: view()");
        const images = Array.from(doc.querySelectorAll("img[data-parallax]")).filter((img) => {
            if (!viewLinked) return true;
            img.style.setProperty("--parallax-shift", `${(parseFloat(img.dataset.parallax) || 0.8) * 100}%`);
            img.parentElement.classList.add("parallax-frame");
            img.classList.add("is-scroll-linked");
            return false;
        });

        // Die Ebene wird als Ganzes verschoben (transform): Das kostet kein Neumalen - eine neue
        // Bildposition liess den Browser die fenstergrosse Flaeche bei jedem Scroll-Ereignis neu
        // malen, das Scrollen ruckelte. Kann der Browser Animationen an den Scrollweg koppeln,
        // laeuft der Versatz dort mit (base.css: backdrop-shift) und haengt dem Finger nicht nach;
        // das Skript nennt nur die Laenge des Scrollwegs.
        const layer = parallaxBg && backdrop !== body;
        const scrollLinked = layer && window.CSS && CSS.supports("animation-timeline: scroll()");
        if (scrollLinked) backdrop.classList.add("page-backdrop--parallax");
        const shiftByScript = parallaxBg && !scrollLinked;
        // Laenge des Scrollwegs: beim Scrollen nachgefuehrt (die Seite waechst mit nachgeladenen
        // Bildern), geschrieben nur bei einem neuen Wert. Kein ResizeObserver am body - er meldete
        // sich mit dem des Headers (keepFlow) im selben Durchlauf, der Browser meldete eine Schleife.
        let range = -1;
        const measureRange = () => {
            const root = doc.documentElement;
            const next = Math.max(0, root.scrollHeight - root.clientHeight);
            if (next === range) return;
            range = next;
            backdrop.style.setProperty("--backdrop-range", `${range}px`);
        };

        if (parallaxBg || images.length) {
            const update = rafThrottle(() => {
                const y = window.scrollY;
                if (scrollLinked) measureRange();
                // Wie bisher: das feste Hintergrundbild wandert ganz langsam mit (1/68 der Strecke).
                // Am body (Bild laeuft mit der Seite) inline als Bildposition, weil WordPress'
                // Customizer-<style> sonst die Position vorgibt.
                if (shiftByScript) {
                    if (layer) backdrop.style.transform = `translate3d(0, ${(y / 68).toFixed(1)}px, 0)`;
                    else body.style.backgroundPositionY = `${(y / 68).toFixed(1)}px`;
                }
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
            if (scrollLinked) window.addEventListener("resize", update, PASSIVE);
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
     * 11. Kleinigkeiten
     * ---------------------------------------------------------------- */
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
     * 13. Einwilligungs-Fenster: gleich breites Button-Paar
     * Beide Buttons werden so breit wie die laengere Beschriftung: --btn-row-w in em, damit die
     * Schriftgroessen-Einstellung mitskaliert.
     * Das CSS kuerzt einzeilig mit Ellipse; gekuerzte Buttons zeigen den vollen Text als Tooltip.
     * ---------------------------------------------------------------- */
    function initConsentButtons() {
        const box = doc.getElementById("script_fullscreen");
        if (!box) return;
        const rows = [box.querySelector("form.script")].filter(Boolean);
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

    /* Kantenlicht (Customizer: Theme-Stil > Licht, style-options.css): Ueber den Kacheln folgt ein
       Lichtfleck der Maus. Der Fleck entsteht erst beim ersten Darueberfahren einer Kachel. Gemessen
       wird beim Betreten und nach dem Scrollen, je Bild hoechstens einmal und vor dem Schreiben -
       die Mausbewegung selbst rechnet nur. Nur mit Maus und ohne "Bewegung reduzieren"; bei
       "Transparenz reduzieren" blendet das CSS den Fleck aus. */
    function initLightSpot() {
        if (!root.classList.contains("light-rim") || !mqHover.matches || mqReducedMotion.matches) return;
        const tiles = ".has-frame :is(.surface-card, .with_background):not(.page-shell *)";
        let tile = null;
        let box = null;
        let x = 0;
        let y = 0;
        let frame = 0;
        const paint = () => {
            frame = 0;
            if (!tile) return;
            if (!box) box = tile.getBoundingClientRect();
            tile.style.setProperty("--spot-x", `${Math.round(x - box.left)}px`);
            tile.style.setProperty("--spot-y", `${Math.round(y - box.top)}px`);
        };
        doc.addEventListener(
            "pointerover",
            (event) => {
                const hit = event.target instanceof Element ? event.target.closest(tiles) : null;
                if (hit === tile) return;
                tile = hit;
                box = null;
                if (tile && !tile.querySelector(":scope > .light-spot")) {
                    const spot = doc.createElement("span");
                    spot.className = "light-spot";
                    spot.setAttribute("aria-hidden", "true");
                    tile.append(spot);
                }
            },
            PASSIVE,
        );
        doc.addEventListener(
            "pointermove",
            (event) => {
                if (!tile || event.pointerType !== "mouse") return;
                x = event.clientX;
                y = event.clientY;
                if (!frame) frame = window.requestAnimationFrame(paint);
            },
            PASSIVE,
        );
        window.addEventListener(
            "scroll",
            () => {
                box = null;
            },
            PASSIVE,
        );
    }

    /** Hintergrundbilder der Baender (Features, Testimonials) erst kurz vor dem Fenster: Bis dahin
     *  haelt sections.css sie ueber data-bg-lazy zurueck (functions/theme/section_background.php).
     *  1250px Vorlauf wie bei loading="lazy" in Chrome - das Bild ist da, bevor das Band ins Bild
     *  kommt. Ohne IntersectionObserver alle sofort. Neu gerenderte Teile im Customizer auch. */
    function initLazyBackgrounds() {
        const release = (band) => band.removeAttribute("data-bg-lazy");
        let observer = null;
        if ("IntersectionObserver" in window) {
            observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) return;
                        release(entry.target);
                        observer.unobserve(entry.target);
                    });
                },
                { rootMargin: "1250px 0px" },
            );
        }
        const scan = () => doc.querySelectorAll("[data-bg-lazy]").forEach((band) => (observer ? observer.observe(band) : release(band)));
        scan();
        window.wp?.customize?.selectiveRefresh?.bind("partial-content-rendered", scan);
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

    /** Wechsel des Farbschemas: Umschalter des Besuchers, Vorschau im Customizer (data-theme am
     *  <html>) und im Modus "Automatisch" die Systemeinstellung. */
    const onSchemeChange = (callback) => {
        new MutationObserver(callback).observe(root, { attributes: true, attributeFilter: ["data-theme"] });
        window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", callback);
    };

    /** Farbe als [r, g, b] in sRGB (auch oklch und benannte Farben), null wenn ungueltig. */
    const colourRgb = (() => {
        let ctx = null;
        return (colour) => {
            colour = String(colour || "").trim();
            if (!colour || !window.CSS || !CSS.supports("color", colour)) return null;
            ctx = ctx || doc.createElement("canvas").getContext("2d", { willReadFrequently: true });
            if (!ctx) return null;
            ctx.clearRect(0, 0, 1, 1);
            ctx.fillStyle = colour;
            ctx.fillRect(0, 0, 1, 1);
            const [r, g, b, a] = ctx.getImageData(0, 0, 1, 1).data;
            return a ? [r, g, b] : null;
        };
    })();

    /** Kontrast zweier Farben nach WCAG 2 (1 bis 21). */
    const contrastRatio = (one, two) => {
        const lum = (rgb) =>
            rgb
                .map((c) => c / 255)
                .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4))
                .reduce((sum, c, i) => sum + c * [0.2126, 0.7152, 0.0722][i], 0);
        const [hi, lo] = [lum(one), lum(two)].sort((a, b) => b - a);
        return (hi + 0.05) / (lo + 0.05);
    };

    /** 3D-Tag-Cloud je Farbschema: Das Plugin zeichnet die Woerter in einer festen Farbe (meist hell,
     *  #e5e5e5) - im hellen Schema verschwinden sie auf der hellen Seitenleiste. Erreicht diese Farbe
     *  zur Grundfarbe des Schemas (--color-base-100) nicht 3:1, zeichnet die Wolke in der Schrift der
     *  Seitenleiste (--sidebar-text). Nach einem Wechsel des Schemas startet sie mit der passenden
     *  Farbe neu. Dazu laeuft TagCanvas.Start hier durch: Das Plugin startet die Wolke erst in
     *  jQuery(document).ready, also nach diesem Skript. */
    function initTagCanvasScheme() {
        const tagCanvas = window.TagCanvas;
        if (!tagCanvas || typeof tagCanvas.Start !== "function" || tagCanvas.djsScheme) return;
        tagCanvas.djsScheme = true;

        const started = new Map(); // id der Zeichenflaeche => [Liste, Optionen des Plugins]
        const start = tagCanvas.Start;
        const textColour = (canvas, own) => {
            const style = getComputedStyle(canvas);
            const ground = colourRgb(style.getPropertyValue("--color-base-100"));
            const text = colourRgb(own);
            if (!ground || !text || contrastRatio(text, ground) >= 3) return own;
            return style.getPropertyValue("--sidebar-text").trim() || own;
        };
        tagCanvas.Start = function (id, list, options) {
            started.set(id, [list, options]);
            const canvas = doc.getElementById(id);
            // null bzw. "" = Farbe der Links: folgt dem Schema schon selbst
            const own = options && "textColour" in options ? options.textColour : tagCanvas.textColour;
            const adjusted = canvas && own ? { ...options, textColour: textColour(canvas, own) } : options;
            return start.call(this, id, list, adjusted);
        };
        onSchemeChange(() => started.forEach(([list, options], id) => tagCanvas.tc[id] && tagCanvas.Start(id, list, options)));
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

    // Fuer tools.js (nur auf Seiten mit Tools geladen): Speicher und Katalog gibt es einmal
    window.djsTheme = { storage, loadToolCatalog, rankTool };

    /* -----------------------------------------------------------------
     * 14. Gruss in der Entwicklerkonsole (functions/theme/console_greeting.php)
     * Wer die Entwicklertools oeffnet, liest Name, Untertitel, Gruss und Links der Website, im Stil
     * aus dem Customizer. Die Angaben stehen in window.djsConsole. Was die Konsole kann, geprueft in
     * den DevTools von Chrome:
     *   - Jeder Abschnitt ist "%c" + Text und wird ein eigener Kasten. Ein Zeilenumbruch in einem
     *     gestalteten Abschnitt teilt den Kasten - Umbrueche stehen deshalb in eigenen Abschnitten
     *     ohne Stil (BREAK).
     *   - Zwischen zwei Abschnitten darf die Konsole umbrechen: Was zusammenbleiben muss, ist EIN
     *     Abschnitt, Symbole kommen als SVG-Hintergrund dazu.
     *   - Die Texte stehen im Format selbst, jedes "%" als "%%". Chrome wertet Platzhalter auch in
     *     eingesetzten "%s"-Texten aus, Firefox nicht; "%%" im Format verstehen beide. Adressen von
     *     WordPress enthalten "%c3%a4" fuer "ae".
     *   - Bilder nur als data:-Adresse (von https laedt Chrome keine), keine Schriften der Seite, kein
     *     display:block. Adressen bleiben auch in gestaltetem Text anklickbar.
     *   - Ob die Konsole hell oder dunkel ist, weiss die Seite nicht: Schrift in der Themefarbe steht
     *     nur auf Flaechen, die der Gruss selbst malt.
     * Nur im obersten Fenster (und in der Vorschau des Customizers): Eingebettete Tools schrieben ihn
     * sonst in die Konsole der Website, die sie einbettet.
     * calls() ist reine Rechnung: tests/console-greeting.test.mjs.
     * ------------------------------------------------------------------ */
    const consoleGreeting = (() => {
        const SANS = "font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif";
        const MONO = "font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,'DejaVu Sans Mono',monospace";
        // Flaechen: Glasschild (= DJS_CONSOLE_DARK_GROUND in console_greeting.php), Terminal, Titelleiste
        const GLASS = "#1b2129";
        const TERMINAL = "#0d1117";
        const TITLE_BAR = "#2d333b";
        // Helle Flaeche unter dunklen Logos (wie --glass-tile im hellen Schema)
        const PAPER = "#fafafa";
        // Warnung: weisse Schrift auf Rot, 6,6:1
        const WARNING = "#b42318";
        // Zeichen je Zeile im Terminal; laengere Texte brechen an Wortgrenzen um, Adressen nie
        const COLUMNS = 96;
        const BREAK = { css: "", text: "\n" };
        const svg = (markup) => 'url("data:image/svg+xml,' + encodeURIComponent(markup) + '")';
        const DOTS = svg('<svg xmlns="http://www.w3.org/2000/svg" width="44" height="12"><circle cx="6" cy="6" r="5" fill="#ff5f56"/><circle cx="22" cy="6" r="5" fill="#ffbd2e"/><circle cx="38" cy="6" r="5" fill="#27c93f"/></svg>');

        const rgba = (hex, alpha) => {
            const n = parseInt(String(hex).slice(1), 16) || 0;
            return `rgba(${n >> 16},${(n >> 8) & 255},${n & 255},${alpha})`;
        };
        const shadow = (on) => (on === "#ffffff" ? ";text-shadow:0 1px 2px rgba(0,0,0,.35)" : "");

        /** Abschnitte als Argumente fuer console.log: Format, dann je Abschnitt sein Stil */
        const call = (parts) => [parts.map((part) => "%c" + part.text.replace(/%/g, "%%")).join(""), ...parts.map((part) => part.css)];

        /** Text an Wortgrenzen in Zeilen von hoechstens width Zeichen, zu lange Woerter geteilt */
        const wrap = (text, width) => {
            const lines = [];
            let line = "";
            for (const word of text.split(" ")) {
                if (!line) {
                    line = word;
                } else if (line.length + 1 + word.length <= width) {
                    line += " " + word;
                } else {
                    lines.push(line);
                    line = word;
                }
                while (line.length > width) {
                    lines.push(line.slice(0, width));
                    line = line.slice(width);
                }
            }
            if (line) lines.push(line);
            return lines;
        };

        /** Benutzer in der Titelleiste: die Domain ohne Endung und Subdomains (en.example.org -> example) */
        const user = (host) => {
            const labels = String(host).split(".").filter(Boolean);
            return /^[\d.:]+$/.test(host) || !labels.length ? "web" : labels[labels.length > 1 ? labels.length - 2 : 0];
        };

        const tagline = (d) => (d.tagline ? [BREAK, { css: `${SANS};font-size:12px;font-style:italic;padding:4px 4px 0`, text: d.tagline }] : []);
        const body = (d) => {
            const parts = d.greeting ? [BREAK, { css: `${SANS};font-size:13px;font-weight:600;padding:8px 0 2px`, text: d.greeting }] : [];
            d.links.forEach((link) => parts.push(BREAK, { css: `${SANS};font-size:12px`, text: "→ " + link.label + " " }, { css: "font-size:12px", text: link.url }));
            return parts;
        };

        const styles = {
            // Terminalfenster: Titelleiste mit drei Punkten, Befehle in der Themefarbe, alle Zeilen gleich breit
            terminal(d) {
                const rows = [["cmd", "$ whoami"], ["out", d.name]];
                if (d.tagline) rows.push(["out", d.tagline]);
                if (d.greeting) rows.push(["cmd", "$ cat " + (d.file || "hello.txt")], ["out", d.greeting]);
                if (d.links.length) {
                    const pad = Math.max(...d.links.map((link) => link.label.length)) + 2;
                    rows.push(["cmd", "$ ls ~/links"]);
                    d.links.forEach((link) => {
                        if (pad + link.url.length <= COLUMNS) rows.push(["url", link.label.padEnd(pad) + link.url]);
                        else rows.push(["out", link.label], ["indent", link.url]);
                    });
                }
                rows.push(["cmd", "$ █"]);
                // Adressen brechen nie um. Eingerueckt wird mit Innenabstand statt mit Leerzeichen: In
                // einer schmalen Konsole blieben die Leerzeichen sonst allein in einer Zeile stehen.
                const lines = rows.flatMap(([kind, text]) => (kind === "url" || kind === "indent" ? [[kind, text]] : wrap(text, COLUMNS).map((line) => [kind, line])));
                const title = `${user(d.host)}@${d.host}: ~`;
                const width = Math.max(title.length + 8, ...lines.map(([kind, text]) => text.length + (kind === "indent" ? 2 : 0)));
                const box = `${MONO};font-size:12px;line-height:20px;display:inline-block;padding:0 14px`;
                const parts = [{ css: `${box};color:#a8b1bb;padding-top:3px;padding-bottom:3px;border-radius:8px 8px 0 0;background:${DOTS} no-repeat 14px center,${TITLE_BAR}`, text: ("        " + title).padEnd(width) }];
                lines.forEach(([kind, text], i) => {
                    const color = kind === "cmd" ? `color:${d.colors.text};font-weight:700` : "color:#c9d1d9";
                    // Links faerben die DevTools selbst, im hellen Theme #0b57d0 (3:1 auf dem Terminal).
                    // Die Fuellfarbe erbt der Link und malt darueber; die Unterstreichung bleibt.
                    const ink = kind === "url" || kind === "indent" ? ";-webkit-text-fill-color:#c9d1d9" : "";
                    const end = i === lines.length - 1 ? ";padding-bottom:4px;border-radius:0 0 8px 8px" : "";
                    const indent = kind === "indent" ? ";padding-left:calc(14px + 2ch)" : "";
                    parts.push(BREAK, { css: `${box};background:${TERMINAL};${color}${ink}${indent}${end}`, text: text.padEnd(width - (indent ? 2 : 0)) });
                });
                return parts;
            },
            // Glasschild: dunkle Flaeche, Rahmen in der Themefarbe, Glanzkante oben, die Schrift leuchtet
            glass(d) {
                const css = `${SANS};font-size:22px;font-weight:600;color:${d.colors.text};padding:12px 22px;border:2px solid ${d.colors.accent};border-radius:12px;background:linear-gradient(180deg,rgba(255,255,255,.14),rgba(255,255,255,0) 12px),${GLASS};text-shadow:0 0 14px ${rgba(d.colors.accent, 0.55)}`;
                return [{ css, text: d.name }, ...tagline(d), ...body(d)];
            },
            // Banner: Flaeche in der Themefarbe mit gewoelbter Unterkante wie Slider und Seitenbanner
            banner(d) {
                const css = `${SANS};font-size:24px;letter-spacing:.02em;color:${d.colors.on};padding:20px 48px 30px;border-radius:0 0 50% 50%/0 0 22px 22px;background:linear-gradient(180deg,rgba(255,255,255,.15),rgba(255,255,255,0) 70%),${d.colors.surface}${shadow(d.colors.on)}`;
                return [{ css, text: d.name }, ...tagline(d), ...body(d)];
            },
            // Knopf wie die Theme-Knoepfe (glass.css): Symbolfeld 2,125em mit 15 % Schwarz, Glanz auf der oberen Haelfte
            button(d) {
                const icon = svg(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="${d.colors.on}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6l-6 6 6 6M16 6l6 6-6 6M14 4l-4 16"/></svg>`);
                const css = `${SANS};font-size:18px;font-weight:600;color:${d.colors.on};padding:10px 18px 10px 54px;border-radius:8px;background:${icon} no-repeat 9px center/20px,linear-gradient(90deg,rgba(0,0,0,.15) 0 38px,rgba(0,0,0,0) 38px),linear-gradient(180deg,rgba(255,255,255,.15) 0 50%,rgba(255,255,255,0) 50%),${d.colors.surface}${shadow(d.colors.on)}`;
                return [{ css, text: d.name }, ...tagline(d), ...body(d)];
            },
            // Logo der Website (image: {url, width, height, ground}) auf einer eigenen Flaeche, weil die
            // Konsole hell oder dunkel sein kann: ground aus plate(); ohne Logo das Glasschild
            logo(d, image) {
                if (!image) return styles.glass(d);
                const css = `font-size:1px;line-height:1px;padding:${image.height / 2 + 10}px ${image.width / 2 + 14}px;border-radius:8px;border:1px solid ${rgba(d.colors.accent, 0.4)};background:url("${image.url}") no-repeat center/${image.width}px ${image.height}px,${image.ground || GLASS}`;
                return [{ css, text: " " }, ...tagline(d), ...body(d)];
            },
        };

        /**
         * Aufrufe fuer console.log, je [Format, Stil, Stil ...]: der Gruss, fuer Angemeldete die
         * Warnung. Unbekannter Stil: Terminal. image: Logo fuer den Stil "logo" oder null.
         */
        const calls = (data, image = null) => {
            const d = {
                ...data,
                name: String(data.name || data.host || ""),
                tagline: String(data.tagline || ""),
                greeting: String(data.greeting || ""),
                links: (Array.isArray(data.links) ? data.links : []).filter((link) => link && link.label && link.url).map((link) => ({ label: String(link.label), url: String(link.url) })),
                colors: { accent: "#2793ff", on: "#ffffff", surface: "#1a6fd1", text: "#4da3ff", ...(data.colors || {}) },
            };
            const style = Object.prototype.hasOwnProperty.call(styles, d.style) ? d.style : "terminal";
            const list = [call(styles[style](d, image))];
            if (data.warning) {
                list.push(call([{ css: `${SANS};font-size:13px;font-weight:700;color:#ffffff;background:${WARNING};padding:6px 12px;border-radius:6px`, text: "⚠ " + String(data.warning) }]));
            }
            return list;
        };

        /** Relative Leuchtdichte nach WCAG 2 */
        const luminance = (r, g, b) =>
            [r, g, b].reduce((sum, value, i) => {
                const c = value / 255;
                return sum + [0.2126, 0.7152, 0.0722][i] * (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
            }, 0);

        /**
         * Flaeche unter dem Logo aus seinen Pixeln (RGBA, wie getImageData): Ist die Ecke oben links
         * deckend, hat das Logo eine eigene Flaeche - deren Farbe. Sonst die Flaeche, auf der die
         * mittlere Farbe des Logos mehr Kontrast hat: dunkles Glas (helle Logos, die auf dem Rahmen
         * stehen) oder hell. Ganz durchsichtig: Glas.
         */
        const plate = (pixels) => {
            if (pixels.length >= 4 && pixels[3] === 255) {
                return "#" + [0, 1, 2].map((i) => pixels[i].toString(16).padStart(2, "0")).join("");
            }
            let weight = 0;
            const sum = [0, 0, 0];
            for (let i = 0; i + 3 < pixels.length; i += 4) {
                const alpha = pixels[i + 3] / 255;
                weight += alpha;
                for (let c = 0; c < 3; c++) sum[c] += pixels[i + c] * alpha;
            }
            if (!weight) return GLASS;
            const logo = luminance(...sum.map((value) => value / weight));
            const ratio = (ground) => {
                const other = luminance(...[1, 3, 5].map((i) => parseInt(ground.slice(i, i + 2), 16)));
                return (Math.max(logo, other) + 0.05) / (Math.min(logo, other) + 0.05);
            };
            return ratio(GLASS) >= ratio(PAPER) ? GLASS : PAPER;
        };

        /** Das Logo, das gerade zu sehen ist, verkleinert als data:-Adresse - null ohne Logo oder wenn es nicht geht */
        const logo = () =>
            new Promise((resolve) => {
                // Nie das der Ladeblende (page-fader.php): Sie steht vor dem Kopf und kann ein eigenes Logo zeigen
                const all = [...doc.querySelectorAll("img.custom-logo")].filter((el) => !el.closest("#page_fader"));
                const img = all.find((el) => el.getClientRects().length > 0) || all[0];
                if (!img) return resolve(null);
                const draw = () => {
                    try {
                        const w = img.naturalWidth;
                        const h = img.naturalHeight;
                        if (!w || !h) return resolve(null);
                        const scale = Math.min(1, 300 / w, 80 / h);
                        const width = Math.round(w * scale);
                        const height = Math.round(h * scale);
                        const canvas = doc.createElement("canvas");
                        canvas.width = Math.min(w, width * 2);
                        canvas.height = Math.max(1, Math.round((canvas.width * h) / w));
                        const context = canvas.getContext("2d");
                        context.drawImage(img, 0, 0, canvas.width, canvas.height);
                        const ground = plate(context.getImageData(0, 0, canvas.width, canvas.height).data);
                        resolve({ url: canvas.toDataURL("image/webp", 0.9), width, height, ground });
                    } catch (e) {
                        resolve(null); // Logo von fremder Herkunft (Canvas gesperrt) oder kein Canvas
                    }
                };
                if (img.complete) return draw();
                img.addEventListener("load", draw, { once: true });
                img.addEventListener("error", () => resolve(null), { once: true });
                window.setTimeout(() => resolve(null), 5000); // laedt nie (verstecktes Logo mit loading="lazy")
            });

        /** Gruss schreiben, wenn der Browser nichts zu tun hat */
        const show = () => {
            const data = window.djsConsole;
            if (!data || typeof data !== "object" || typeof console === "undefined" || typeof console.log !== "function") return;
            if (window.top !== window.self && !("_wpCustomizeSettings" in window)) return;
            const write = (image) => calls({ ...data, host: window.location.hostname }, image).forEach((args) => console.log(...args));
            const idle = (fn) => ("requestIdleCallback" in window ? window.requestIdleCallback(fn, { timeout: 4000 }) : window.setTimeout(fn, 1));
            idle(() => (data.style === "logo" ? logo().then(write) : write(null)));
        };

        return { calls, show, plate };
    })();

    const init = () => {
        fitTagCanvas();
        initTagCanvasScheme();
        initRevSliderFlow();
        initLazyBackgrounds();
        initNavigation();
        initHeaderFit();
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
        initSoftPages();
        initParallax();
        initTabs();
        initImageMenu();
        initDismiss();
        initDialogButtons();
        openTargetDetails();
        markEmptyEmbeds();
        linkLegacyGalleries();
        initDraggable();
        initPostShade();
        initLightSpot();
        initConsentButtons();
        initPrint();
        initCommentFold();
        initActionButtons();
        consoleGreeting.show();
    };

    /* Tools am Telefon: Das Kommentarformular (rund 900px) steht eingeklappt da - nur seine
       Titelzeile, die es beim Antippen oeffnet. Wer ueber einen Link zum Formular oder zu einem
       Kommentar kommt oder auf "Antworten" tippt, bekommt es offen. Ohne Skript bleibt es offen. */
    const initCommentFold = () => {
        const respond = doc.getElementById("respond");
        const title = doc.getElementById("reply-title");
        if (!respond || !title || !doc.getElementById("commentform") || !doc.body.classList.contains("single-wallstreet_tool")) return;
        if (!window.matchMedia("(max-width: 40rem)").matches) return;
        if (/^#(respond|comment)/.test(window.location.hash) || /[?&]replytocom=/.test(window.location.search)) return;

        const open = (focus) => {
            if (!respond.classList.contains("is-folded")) return;
            respond.classList.remove("is-folded");
            ["role", "tabindex", "aria-expanded"].forEach((name) => title.removeAttribute(name));
            const field = focus ? respond.querySelector("textarea") : null;
            if (field) field.focus();
        };
        respond.classList.add("is-folded");
        title.setAttribute("role", "button");
        title.setAttribute("tabindex", "0");
        title.setAttribute("aria-expanded", "false");
        title.addEventListener("click", (event) => {
            if (!event.target.closest("a")) open(true);
        });
        title.addEventListener("keydown", (event) => {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                open(true);
            }
        });
        // "Antworten" und Spruenge zum Formular
        doc.addEventListener("click", (event) => {
            if (event.target.closest('.comment-reply-link, a[href$="#respond"]')) open(false);
        }, true);
        window.addEventListener("hashchange", () => {
            if (/^#(respond|comment)/.test(window.location.hash)) open(false);
        });
    };

    /* Druck (print.css): Die Kopfzeile nennt den Tag des Ausdrucks - bei einem Rechenergebnis
       gehoert er dazu, und aus PHP kaeme bei Seiten aus dem Cache der Tag der Erzeugung.
       Zugeklappte Bereiche (details) werden fuer den Ausdruck geoeffnet und danach wieder
       geschlossen, damit ihr Inhalt auf dem Papier steht. Bereiche einer Gruppe (name, z. B. der
       Akkordeon-Shortcode) schliessen sich gegenseitig - die Gruppe ruht deshalb bis nach dem Druck. */
    const initPrint = () => {
        const stamp = doc.querySelector(".print-head__date");
        const today = () => {
            if (stamp) {
                stamp.textContent = new Date().toLocaleDateString(doc.documentElement.lang || undefined, { day: "2-digit", month: "2-digit", year: "numeric" });
            }
        };
        let opened = [];
        let grouped = [];
        today();
        window.addEventListener("beforeprint", () => {
            today();
            grouped = [...doc.querySelectorAll("#main details[name]")].map((el) => [el, el.getAttribute("name")]);
            grouped.forEach(([el]) => el.removeAttribute("name"));
            opened = [...doc.querySelectorAll("#main details:not([open])")];
            opened.forEach((el) => { el.open = true; });
        });
        window.addEventListener("afterprint", () => {
            opened.forEach((el) => { el.open = false; });
            grouped.forEach(([el, name]) => el.setAttribute("name", name));
            opened = [];
            grouped = [];
        });
    };

    /* Standardaktionen (glass.css, [data-action]): Knoepfe im Inhalt bekommen Symbol und Farbe
       ihrer Aktion - kopieren, Link kopieren, drucken, herunterladen, speichern, teilen,
       zuruecksetzen, loeschen und die Rueckmeldung "Kopiert". Die Werkzeuge bauen ihre Knoepfe per
       Skript und nur mit Beschriftung, deshalb wird die Aktion daran erkannt - auch wenn ein
       Ergebnis neu aufgebaut wird oder die Beschriftung wechselt ("Kopieren" - "Kopiert").
       Wer data-action, ein eigenes Symbol oder eine Symbol-Klasse der alten button.css setzt,
       behaelt seine Wahl. */
    const initActionButtons = () => {
        const areas = doc.querySelectorAll(".entry-content");
        if (!areas.length) return;
        const actions = [
            ["done", /\b(kopiert|copied|gespeichert|saved)\b/],
            ["link", /\blink\b.*(kopier|copy)|(kopier|copy).*\blink\b/],
            ["copy", /kopier|\bcopy\b|zwischenablage|clipboard/],
            ["print", /druck|\bprint/],
            ["download", /download|herunterladen|export|\bcsv\b/],
            ["save", /speicher|\bsave\b/],
            ["share", /\bteilen\b|\bshare\b/],
            ["reset", /zur(ü|ue)cksetzen|\breset\b|\bleeren\b|\bclear\b/],
            ["delete", /l(ö|oe)schen|entfernen|\bdelete\b|\bremove\b/],
        ];
        const own = ".not, [symbol-name], .warning, .password, .copy, .encrypted, .date, .back, .forward, .buy, .more, .tab, .next, .history, .prev, .update, .btn-circle, .btn-square, .btn-ghost, .btn-link, .btn-outline";
        const scan = () => {
            areas.forEach((area) => {
                area.querySelectorAll(".btn, .btn-primary").forEach((button) => {
                    if (button.matches(own) || button.querySelector(".material-icons, svg, img")) return;
                    if (button.dataset.action && button.dataset.actionFrom !== "label") return;
                    const label = (button.value || button.textContent || "").trim().toLowerCase();
                    const hit = label.length <= 40 ? actions.find((entry) => entry[1].test(label)) : null;
                    if (hit) {
                        if (button.dataset.action !== hit[0]) {
                            button.dataset.action = hit[0];
                            button.dataset.actionFrom = "label";
                        }
                    } else if (button.dataset.action) {
                        delete button.dataset.action;
                        delete button.dataset.actionFrom;
                    }
                });
            });
        };
        scan();
        if (!("MutationObserver" in window)) return;
        let queued = false;
        const observer = new MutationObserver(() => {
            if (queued) return;
            queued = true;
            window.requestAnimationFrame(() => {
                queued = false;
                scan();
            });
        });
        areas.forEach((area) => observer.observe(area, { childList: true, subtree: true, characterData: true }));
    };

    if (doc.readyState === "loading") {
        doc.addEventListener("DOMContentLoaded", init, { once: true });
    } else {
        init();
    }
})();
