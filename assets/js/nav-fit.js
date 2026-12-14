/*
 * Created on   : Mon Dec 14 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : nav-fit.js
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Menue einklappen, wenn es nicht passt. Ab 70rem steht das Menue waagerecht in einer Zeile, und
 * wird es eng, gibt das Logo nach. Bei einem langen Menue ohne Grenze: Das Logo schrumpfte bis zur
 * Unkenntlichkeit, ein Seitentitel wurde zur Buchstabensaeule, im gestapelten Header lief die
 * Reiterleiste ueber den Rand. Passt das Menue nicht in seine Zeile, solange das Logo (mit Titel)
 * wenigstens 60 % seiner Breite behaelt, bekommt <html> die Klasse nav-compact - dann gilt der
 * Aufbau schmaler Bildschirme mit dem Menue-Button (tools/nav-compact.mjs ergaenzt dafuer die
 * Regeln im gebauten Stylesheet).
 *
 * Laeuft inline direkt hinter dem Header (header.php), vor dem ersten Zeichnen: sonst saehe man den
 * gequetschten Header kurz, und seine Hoehe (--header-h) stimmte nicht. Danach ruft theme.js
 * window.djsFitNav() auf, wenn sich die Breite aendert und wenn Schriften oder Logo geladen sind.
 */
(function (doc) {
    "use strict";

    // Bis auf diesen Anteil seiner Breite darf das Logo (mit Titel) nachgeben, das Menue nie
    var FLOOR = 0.6;
    // Zum Ausklappen muss das Menue auch in einem um so viel schmaleren Header passen: Sonst koennte
    // der Scrollbalken, der mit der anderen Header-Hoehe kommt oder geht, den Zustand hin und her
    // kippen. Gemessen wie mit Scrollbalken - der Header wird schmaler, vw-Masse bleiben, und eine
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

    // Ragt ein Teil der Zeile - Logo, Menue, Werkzeuge, ein Menuepunkt - ueber ihre Inhaltsflaeche?
    // Nicht scrollWidth: Das zaehlt nur, was ueber den Rahmen hinausragt, nicht was im Innenabstand
    // liegt (dort haelt plugins.css Platz fuer die Kaestchen am Rand frei) - und es zaehlt die
    // versteckten Untermenues mit, die am letzten Menuepunkt ueber den Rand reichen.
    function overflows(row) {
        var style = getComputedStyle(row);
        var box = row.getBoundingClientRect();
        var start = box.left + px(style, "border-left-width") + px(style, "padding-left");
        var end = box.right - px(style, "border-right-width") - px(style, "padding-right");
        var parts = Array.prototype.slice.call(row.children).concat(Array.prototype.slice.call(row.querySelectorAll(".site-menu > li")));
        return parts.some(function (part) {
            var rect = part.getBoundingClientRect();
            return rect.width > 0 && !/^(absolute|fixed)$/.test(getComputedStyle(part).position) && (rect.left < start - 1 || rect.right > end + 1);
        });
    }

    /**
     * Klasse nav-compact setzen oder nehmen; Rueckgabe: eingeklappt?
     * fresh: ohne die Schwelle SLACK messen, wie beim ersten Mal
     */
    function fit(fresh) {
        var header = doc.querySelector("[data-site-header]");
        var was = root.classList.contains("nav-compact");
        var compact = false;
        if (header && wide.matches && header.querySelector(".site-nav")) {
            var brand = header.querySelector(".site-header__brand");
            var rows = [header.querySelector(".site-header__inner"), header.querySelector(".site-header__menubar .site-wrap")].filter(Boolean);
            var logos = brand ? Array.prototype.slice.call(brand.querySelectorAll("img")) : [];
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
            compact = rows.some(overflows);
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

    window.djsFitNav = fit;
    fit();
})(document);
