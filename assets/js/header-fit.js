/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : header-fit.js
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Kopfbereich einpassen: Was nicht in seine Zeile passt, klappt ein.
 *
 * Menue: Ab 70rem steht es waagerecht in einer Zeile, und wird es eng, gibt das Logo nach. Bei einem
 * langen Menue ohne Grenze: Das Logo schrumpfte bis zur Unkenntlichkeit, ein Seitentitel wurde zur
 * Buchstabensaeule, im gestapelten Header lief die Reiterleiste ueber den Rand. Passt das Menue
 * nicht in seine Zeile, solange das Logo (mit Titel) wenigstens 60 % seiner Breite behaelt, bekommt
 * <html> die Klasse nav-compact - dann gilt der Aufbau schmaler Bildschirme mit dem Menue-Button
 * (tools/nav-compact.mjs ergaenzt dafuer die Regeln im gebauten Stylesheet).
 *
 * Symbole der Topbar (Social Media und andere externe Dienste): Passen sie nicht neben die
 * Kontaktdaten in eine Zeile, bekommt die Topbar die Klasse site-topbar--compact - dann stehen sie
 * hinter einem Knopf im Aufbau der Kaestchen, der sie als Pop-over mit Namen zeigt
 * (template-parts/global/social-media.php mit "collapse"). Bisher brachen sie in eine zweite Zeile
 * um, und die Topbar wurde doppelt so hoch.
 *
 * Danach misst es den Header und setzt die Variablen, die das Stylesheet von ihm braucht (--page-w,
 * --header-h, --sticky-offset, beim festen Header --header-hide; window.djsHeaderMetrics).
 *
 * Laeuft inline direkt hinter dem Header (header.php), vor dem ersten Zeichnen: sonst saehe man den
 * gequetschten Header oder die zweizeilige Topbar kurz, und die Hoehe des Headers (--header-h)
 * stimmte nicht. Zeichnet der Browser trotzdem frueher (das Menue ist noch nicht ganz da), bleiben
 * Header und Topbar bis hierher unsichtbar (data-fitted, layout.css). Danach ruft theme.js window.djsFitHeader() auf, wenn sich die Breite aendert und
 * wenn Schriften oder Logo geladen sind.
 */
(function (doc) {
    "use strict";

    // Bis auf diesen Anteil seiner Breite darf das Logo (mit Titel) nachgeben, das Menue nie
    var FLOOR = 0.6;
    // Zum Ausklappen muss der Inhalt auch in einem um so viel schmaleren Bereich passen: Sonst
    // koennte der Scrollbalken, der mit der anderen Hoehe kommt oder geht, den Zustand hin und her
    // kippen. Gemessen wie mit Scrollbalken - der Bereich wird schmaler, vw-Masse bleiben, und eine
    // Zeile an ihrer Hoechstbreite verliert nichts. Nur fuer Aenderungen der Breite: Nach neuem
    // Inhalt (Schrift, Logo) misst theme.js frisch, ohne Rest.
    var SLACK = 20;
    var root = doc.documentElement;
    var wide = window.matchMedia("(min-width: 70rem)");

    function set(el, prop, value) {
        el.style.setProperty(prop, value, "important");
    }

    function px(style, prop) {
        return parseFloat(style.getPropertyValue(prop)) || 0;
    }

    function list(nodes) {
        return Array.prototype.slice.call(nodes);
    }

    // Ragt ein Teil der Zeile - ihre Kinder und die Teile darin (selector: Menuepunkte, Symbole) -
    // ueber ihre Inhaltsflaeche? Nicht scrollWidth: Das zaehlt nur, was ueber den Rahmen hinausragt,
    // nicht was im Innenabstand liegt (dort haelt plugins.css Platz fuer die Kaestchen am Rand frei)
    // - und es zaehlt die versteckten Untermenues mit, die am letzten Menuepunkt ueber den Rand reichen.
    function overflows(row, selector) {
        var style = getComputedStyle(row);
        var box = row.getBoundingClientRect();
        var start = box.left + px(style, "border-left-width") + px(style, "padding-left");
        var end = box.right - px(style, "border-right-width") - px(style, "padding-right");
        var parts = list(row.children).concat(list(row.querySelectorAll(selector)));
        return parts.some(function (part) {
            var rect = part.getBoundingClientRect();
            return rect.width > 0 && !/^(absolute|fixed)$/.test(getComputedStyle(part).position) && (rect.left < start - 1 || rect.right > end + 1);
        });
    }

    /**
     * Menue: Klasse nav-compact setzen oder nehmen; Rueckgabe: eingeklappt?
     * fresh: ohne die Schwelle SLACK messen, wie beim ersten Mal
     */
    function fitNav(fresh) {
        var header = doc.querySelector("[data-site-header]");
        var was = root.classList.contains("nav-compact");
        var compact = false;
        if (header && wide.matches && header.querySelector(".site-nav")) {
            var brand = header.querySelector(".site-header__brand");
            var rows = [header.querySelector(".site-header__inner"), header.querySelector(".site-header__menubar .site-wrap")].filter(Boolean);
            var logos = brand ? list(brand.querySelectorAll("img")) : [];
            var calm = rows.concat(logos, brand ? [brand] : []);
            // Gemessen im Aufbau breiter Bildschirme, ohne Uebergaenge und mit dem Logo in
            // Ausgangsgroesse - auch wenn der Header gerade verkleinert ist
            root.classList.remove("nav-compact");
            calm.forEach(function (el) {
                set(el, "transition", "none");
            });
            logos.forEach(function (img) {
                set(img, "width", "var(--logo-w)");
            });
            if (brand) {
                set(brand, "flex", "none");
                set(brand, "width", brand.getBoundingClientRect().width * FLOOR + "px");
            }
            if (was && !fresh) {
                set(header, "max-width", "calc(100% - " + SLACK + "px)");
            }
            compact = rows.some(function (row) {
                return overflows(row, ".site-menu > li");
            });
            // Aufraeumen: erst die Masse, dann - nachdem der Browser sie ohne Uebergang uebernommen
            // hat - die Uebergaenge, sonst liefe das Logo von der Messgroesse zurueck
            header.style.removeProperty("max-width");
            logos.forEach(function (img) {
                img.style.removeProperty("width");
            });
            if (brand) {
                brand.style.removeProperty("flex");
                brand.style.removeProperty("width");
            }
            root.classList.toggle("nav-compact", compact);
            void header.offsetWidth;
            calm.forEach(function (el) {
                el.style.removeProperty("transition");
            });
        } else {
            root.classList.remove("nav-compact");
        }
        return compact;
    }

    /**
     * Topbar: Klasse site-topbar--compact setzen oder nehmen; Rueckgabe: eingeklappt?
     * Bei jeder Breite - auch schmal stehen Symbole und Kontaktdaten in einer Zeile.
     */
    function fitTopbar(fresh) {
        var bar = doc.querySelector(".site-topbar");
        var more = bar && bar.querySelector(".social-links__more");
        if (!more) {
            return false;
        }
        var row = bar.querySelector(".site-topbar__inner");
        var was = bar.classList.contains("site-topbar--compact");
        // Gemessen mit allen Symbolen und allen Kontaktdaten in je einer Zeile, auch der Text darin
        // (eine Telefonnummer bricht sonst an ihren Bindestrichen): Was dann ueber den Rand ragt,
        // braeche sonst um
        var lines = list(row.querySelectorAll(".social-links, .site-topbar__contact"));
        bar.classList.remove("site-topbar--compact");
        lines.forEach(function (line) {
            set(line, "flex-wrap", "nowrap");
            set(line, "white-space", "nowrap");
        });
        if (was && !fresh) {
            set(bar, "max-width", "calc(100% - " + SLACK + "px)");
        }
        var compact = overflows(row, ".social-links > li, .site-topbar__contact > li");
        bar.style.removeProperty("max-width");
        lines.forEach(function (line) {
            line.style.removeProperty("flex-wrap");
            line.style.removeProperty("white-space");
        });
        bar.classList.toggle("site-topbar--compact", compact);
        // Mit dem Aufbau schliesst das Pop-over - sonst stuende es beim naechsten Einklappen offen
        if (compact !== was) {
            more.open = false;
        }
        return compact;
    }

    // Rueckgabe: Menue eingeklappt?
    window.djsFitHeader = function (fresh) {
        fitTopbar(fresh);
        var compact = fitNav(fresh);
        // Eingepasst: layout.css zeigt Header und Topbar erst jetzt (auch neu eingesetzte, z. B. im Customizer)
        list(doc.querySelectorAll("[data-site-header], .site-topbar")).forEach(function (el) {
            el.setAttribute("data-fitted", "");
        });
        return compact;
    };
    window.djsFitHeader();

    /**
     * Masse des Headers, nur gelesen: Seitenbreite ohne Scrollbalken (width), Hoehe samt Abstand
     * oben (top - darunter liegen Banner und Slider des Glas-Headers), Hoehe (height), im
     * gestapelten Header bei waagerechtem Menue die Logo-Zeile, die wegscrollt (hide), und was beim
     * Scrollen oben verdeckt bleibt (edge): bis zur Unterkante des festen Headers, der unter der
     * WordPress-Toolbar klebt, der schwebende mit etwas Abstand - ohne festen Header nur die Toolbar.
     * theme.js (initStickyHeader) misst damit bei jeder neuen Breite - eine Messung, eine Stelle.
     */
    window.djsHeaderMetrics = function () {
        var header = doc.querySelector("[data-site-header]");
        if (!header) {
            return null;
        }
        var bar = header.querySelector(".site-header__bar");
        var stacked = header.classList.contains("site-header--stacked");
        var height = header.offsetHeight;
        var hide = stacked && wide.matches && !root.classList.contains("nav-compact") && bar ? bar.offsetHeight : 0;
        var style = getComputedStyle(header);
        return {
            width: root.clientWidth,
            top: Math.round(height + px(style, "margin-top")),
            height: height,
            hide: hide,
            // "top" im Stylesheet: Abstand zum Fensterrand, davon ab die zuletzt gesetzte --header-hide (layout.css)
            edge: header.classList.contains("is-sticky")
                ? Math.round(height - hide + px(style, "top") + px(style, "--header-hide"))
                : px(style, "--adminbar-h"),
        };
    };

    // Die Variablen gleich setzen, solange die Seite noch klein ist - mit den Werten, die theme.js
    // beim Start schreibt: Gleiche Werte kosten dort nichts. Erst dort neu gesetzt, rechnete der
    // Browser die Stile der ganzen Seite neu (live 40-90 ms mitten im Start). Banner und Slider
    // stehen so schon beim ersten Zeichnen richtig unter dem Header.
    var metrics = window.djsHeaderMetrics();
    if (metrics) {
        root.style.setProperty("--page-w", metrics.width + "px");
        root.style.setProperty("--header-h", metrics.top + "px");
        var header = doc.querySelector("[data-site-header]");
        if (header.classList.contains("is-sticky")) {
            header.style.setProperty("--header-hide", metrics.hide + "px");
        }
        root.style.setProperty("--sticky-offset", metrics.edge + "px");
    }
})(document);
