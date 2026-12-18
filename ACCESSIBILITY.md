# Barrierefreiheit von DJS-Wallstreet-Pro

Was das Theme fuer die Barrierefreiheit tut, wie das geprueft wird und wo es Grenzen hat. Ziel sind die WCAG 2.2, Stufe AA.

Diese Datei beschreibt nur das Theme. Fuer die Erklaerung zur Barrierefreiheit einer Website, wie sie etwa das Barrierefreiheitsstaerkungsgesetz verlangt, zaehlt der ganze Auftritt mit seinen Inhalten und Plugins. Diese Datei kann dafuer eine Grundlage sein, ersetzt die Erklaerung aber nicht.

## Was das Theme mitbringt

### Aufbau und Orientierung

- Als erstes Element steht ein Sprunglink "Zum Inhalt springen".
- Die Seite ist in benannte Bereiche gegliedert: Kopf, Hauptnavigation, Brotkruemelpfad, Hauptinhalt, Seitenleiste, Fuss und "Rechtliches".
- Jede Suche hat einen eigenen Namen. So kann ein Bildschirmleser sie auseinanderhalten:
  - Die Suche im Kopf heisst "Website durchsuchen".
  - Ein Suchblock heisst wie seine Beschriftung, in einem Widget-Bereich mit dessen Namen dahinter, z. B. "Suchen – Seitenleiste".
- Jede Seite hat genau eine Hauptueberschrift; die Titel der Widgets sind Ueberschriften der zweiten Ebene.
- Wiederholte Links auf Karten (Projekte, Leistungen, Team, Kommentarzahl) nennen dem Bildschirmleser, wozu sie gehoeren, z. B. "GitHub – PHP E-Rechnung Toolkit" oder "2 Kommentare – Titel des Beitrags". Der sichtbare Text steht vorn, so findet ihn auch die Sprachsteuerung.
- Symbole werden nicht vorgelesen, auch die aus dem Stylesheet: der Pfeil im Button, das Zeichen zum Aufklappen, die Pfeile der Beitragsnavigation.
- Die Ueberschriften folgen ohne Luecke aufeinander. In der Toolbox sind die Titel der Bereiche und Gruppen `<h2>`, wo sie direkt unter dem Seitentitel stehen, und `<h3>` unter einer Abschnittsueberschrift. "Aehnliche Beitraege" und "Aehnliche Tools" sind ein eigener Abschnitt der Seite (`<h2>`), auch wenn Jetpack die Ueberschrift selbst setzt.

### Tastatur und Fokus

- Alles Bedienbare ist mit der Tastatur erreichbar, in der Reihenfolge des Lesens.
- Der Fokus ist immer sichtbar: ein 2px-Rahmen in Themefarbe mit 2px Abstand. Buttons zeigen beim Fokus dasselbe wie beim Ueberfahren.
- Die Vollbild-Suche ist ein natives `<dialog>`. Der Fokus bleibt darin, Escape schliesst sie.
- Beim Springen zu einem Element scrollt die Seite so, dass es nicht unter dem festen Kopf liegt.
- Der Cookie-Hinweis (GDPR Framework) ist ein benannter Dialog ("Cookie-Hinweis") mit echten Buttons: "Ablehnen", "Akzeptieren" und das Schliessen-Kreuz reagieren auf Enter und Leertaste. Die Bibliothek des Plugins baut sonst Links ohne Ziel, die nur auf Klicks hoeren, mit englischen Namen.

### Lesen und Sehen

- Text in Themefarbe wird im selben Farbton so weit abgedunkelt (hell) bzw. aufgehellt (dunkel), dass er auf der unguenstigsten Flaeche des Schemas 4,5:1 erreicht. Die Farbe im Customizer kann dafuer beliebig sein.
- Flaechen in Themefarbe mit Schrift darauf (Buttons, Reiter, Menuepunkt, Plaketten, Topbar) werden im selben Farbton so weit abgedunkelt, dass weisse Schrift 4,5:1 erreicht, auch unter der Glanzkante und als Glas ueber Fotos. Bei hellen Farben mit schwarzer Schrift wird entsprechend aufgehellt.
- Hintergruende aus der Palette des Block-Editors bringen ohne eigene Schriftfarbe eine passende Schrift mit, Links darin eingeschlossen.
- Gedaempfte Schrift (Datum, Meta-Zeilen, Bildunterschriften, Kurztexte, Hinweise) nimmt 92 % der Grundschrift (Token `--text-muted-share`), als Farbe oder als Deckkraft. Weniger hielt auf den helleren Glasflaechen des dunklen Schemas die 4,5:1 nicht. `tests/muted-text.test.mjs` laesst feste Werte darunter nur fuer Symbole, Zierde und deaktivierte Felder zu.
- Anzeige-Einstellungen im Kopf:
  - Schrift verkleinern, vergroessern und zuruecksetzen; die ganze Seite waechst mit.
  - Auf Wunsch die Wahl zwischen hellem, dunklem und dem Farbschema des Systems.
- Ueberschriften brechen ausgewogen um. Absaetze und Bildunterschriften lassen kein einzelnes Wort allein in der letzten Zeile.
- Bis 400 % Zoom (320 CSS-Pixel Breite) bleibt alles ohne waagerechtes Scrollen lesbar.
- Bedienelemente bieten eine Zielflaeche von mindestens 24 x 24 px oder genug Abstand zum naechsten, auch die kleinen Punkte unter Karussells.

### Systemeinstellungen

- **Bewegung reduzieren:** Uebergaenge und Animationen entfallen, die Seite scrollt ohne Gleiten.
- **Transparenz reduzieren:** Glas ohne Unschaerfe, deckendere Flaechen.
- **Farbschema des Systems:** Im Modus "Automatisch" folgt das Theme der Einstellung hell oder dunkel.
- **Kontrastmodus von Windows (Forced Colors):** Die Seite bleibt bedienbar. Text bekommt Hinterlegungen, Buttons und Reiter behalten ihre Kanten, und der Fokus bleibt sichtbar.

### Druck

Eine eigene Druckansicht zeigt den ganzen Inhalt. Akkordeon und Reiter stehen dabei ganz auf dem Papier, und Links in neuem Fenster nennen ihre Adresse.

## Wie geprueft wird

`tools/a11y.mjs` prueft eine laufende Installation; die Anleitung steht im Kopf der Datei. Das Skript gehoert nicht zu `npm run check`, weil es eine Website mit Inhalten und einen Browser braucht.

| Pruefung | Was | Womit |
| --- | --- | --- |
| Regeln | WCAG 2.0 bis 2.2, Stufe A und AA, je Seite | axe-core |
| Tastatur | Tab durch eine Seite: Reihenfolge, sichtbarer Fokus, nichts verdeckt | Browser, Schritt fuer Schritt |
| Zoom 400 % | 320 x 256 CSS-Pixel: kein waagerechtes Scrollen | Browser |
| Pixel | Kontrast jedes Textes gegen die Bildpunkte dahinter, auch auf Verlaeufen, Glanzkanten, Glas und Bildern | Browser, Bildschirmfoto ohne Schrift |
| Namen | Kein Symbolname im Namen von Links und Buttons; gleiche Namen mit verschiedenen Zielen werden zum Pruefen gelistet (WCAG 2.4.9, AAA) | Barrierefreiheitsbaum von Chrome |

axe misst Kontrast nur gegen einfarbige Flaechen und uebergeht alles auf Verlaeufen und Bildern - im Theme also Glanz-Buttons, Glas und alles auf dem Hintergrundbild. Das deckt der Modus `pixel` ab. Er laeuft nicht im Standard-Durchgang, weil er je Text ein Bildschirmfoto braucht: `node tools/a11y.mjs pixel`.

Seit 3.63.11 rechnet der Modus `pixel` halbdurchsichtige Schrift je Bildpunkt mit dem Grund darunter, wie der Browser sie zeichnet; vorher galt sie als volle Farbe und sah zu gut aus. Gemessen wird je Textzeile im Kasten des Elements, so zaehlen umflossene Bilder, Nachbarn und ueberstehende Glyphen nicht mit. Ausgewertet wird in einer leeren Seite, weil die Content-Security-Policy einer Live-Seite das Bildschirmfoto dort oft nicht laden laesst.

Von Hand kommen dazu: der Kontrastmodus (Forced Colors), die Anzeige-Einstellungen sowie dunkles und helles Schema mit und ohne Rahmen.

### Letzter Durchgang

Stand 2026-12-11, Version 3.45.0, auf einer lokalen Installation mit WordPress 7.2. Geprueft wurden Startseite, Beitrag, eine Seite mit den Standardbloecken, eine Seite mit den neuen Bloecken, Suchergebnisse und eine fehlende Seite, jeweils im dunklen und im hellen Schema.

- **Tastatur:** In Ordnung. Alle Elemente sind erreichbar, die Reihenfolge ist logisch, der Fokus sichtbar und nirgends verdeckt.
- **Zoom 400 %:** In Ordnung, auf keiner Seite waagerechtes Scrollen. Mit festem Kopf bleiben bei 256px Fensterhoehe 184px fuer den Inhalt.
- **Kontrastmodus:** In Ordnung.
- **Regeln (axe-core):** Mit 3.45.0 gefunden wurde nur zu wenig Kontrast bei weisser Schrift auf der Themefarbe. Mit 3.46.0 (2026-12-12, dunkel und hell) bleibt nur eine Kombination, die die Beispielseite bewusst selbst waehlt ("Theme: Text on dark" auf "Theme: Accent", 1,8:1); dafuer warnt der Editor.
- **Mit 3.45.0 behoben:** die zu kleinen Zielflaechen der Karussell-Punkte und eine zweite Hauptueberschrift auf der Startseite ohne Logo; der Seitenname im Kopf war dort ebenfalls eine `<h1>`.
- **Mit 3.45.2 behoben:** Im hellen Schema ohne Rahmen stand dunkle Schrift direkt auf dem dunklen Hintergrundbild (axe meldet das nicht, weil es durch Hintergrundbilder nicht messen kann). Ohne Rahmen lag ausserdem die Datums-Plakette ueber dem Anfang von Titel und Text, und im automatischen Farbmodus machte "Transparenz reduzieren" die Flaechen ueber Fotos nicht deckender.
- **Pixel (3.47.0):** Stand 2026-12-12, dieselben Seiten und eine Seite mit allen Palettenflaechen, dunkel mit Rahmen und hell mit und ohne Rahmen. Im hellen Schema ist alles lesbar ausser Schrift auf Fotos und der selbst gewaehlten Kombination der Beispielseite; im dunklen kommen die Brotkruemel dazu. Siehe Grenzen.
- **Mit 3.46.0 behoben:**
  - Weisse Schrift auf der Themefarbe: mit #00c2a9 vorher 2,3:1 (siehe oben, Flaechen werden abgedunkelt).
  - Im hellen Schema mit Rahmen stand auf der Startseite dunkle Schrift auf dem dunklen Hintergrundbild.
  - Der Footer ist in beiden Schemata dunkel, seine Links hatten im hellen Schema aber die Themefarbe fuer hellen Grund (2,5:1).
  - Palettenflaechen ohne Schriftfarbe: im hellen Schema dunkle Schrift auf "Theme: Surface dark" (1:1), Links in Themefarbe auf "Theme: Primary".
  - Graue Schrift im hellen Schema: Untertitel der Abschnitte (#777, 4,48:1 auf Weiss), Seitenleiste und Schlagwortwolke (#727272); jetzt #666666.
  - Das Testimonial-Band traegt jetzt die Schrift der Themefarbe, auch den Namen (vorher dunkel auf dunkler Themefarbe).
- **Mit 3.47.0 behoben:**
  - Text in Themefarbe im hellen Schema: Links, Rollen der Team-Karten und Kommentar-Links lagen mit #00c2a9 auf Glas bei 3,5 bis 4,1:1, Beitragstitel in Listen bei 2:1.
  - Brotkruemel im hellen Schema: weiss mit grauer Kontur auf 70 % Weiss, etwa 1,4:1.
- **Mit 3.48.2 behoben:** Team-Karte "Ueber uns": Symbole im hellen Schema 1,8:1 (jetzt 3,4:1); beim Ueberfahren die Rolle unter 3:1 und bei sehr hellen Skin-Farben weisse Schrift auf heller Flaeche (jetzt die Schrift der Themefarbe, mindestens 4,5:1).
- **Mit 3.48.1 behoben:** Im Farbmodus "Automatisch" bei hellem System sahen Team-Karte "Ueber uns" (weisse Schrift auf Weiss), Widget-Titel im Rahmen, Seitennavigation und Schlagwort-Wolke aus wie im dunklen Schema. Die Pixel-Pruefung lief dafuer auch im automatischen Modus mit hellem und dunklem System (2026-12-12) und findet dort dasselbe wie im festen Schema.

- **Live (3.63.11):** Stand 2026-12-18, auf daniel-schuppelius.de mit dem neuen Stand per Abfangen eingespielt (nichts deployt), dunkles Schema mit Rahmen. Geprueft wurden Startseite, Beitrag mit Kommentaren, zwei Tool-Seiten, Toolbox, Datenbox, Blog, Projekte, Galerie, Suche, "Ueber mich" und ein Portfolio-Eintrag. axe und Lighthouse 13.9 finden in Theme-Markup nichts mehr; offen sind Ueberschriften im Inhalt der Tool-Seiten und die Bedienelemente des Zeichen-Plugins (eigenes Paket). Die Pixel-Pruefung findet nur noch Schrift auf Fotos.
- **Mit 3.63.11 behoben:**
  - Gedaempfte Schrift im dunklen Schema auf hellerem Glas: Datum und Kontext der aehnlichen Beitraege 3,3 bis 3,5:1 (Jetpack daempfte zusaetzlich mit opacity), Datum der Kommentare 3,5:1, "Wird geladen ..." der Likes 1:1, Bildunterschriften 3,9 bis 4,1:1, CSV-Knopf 3,9:1, Kommentarzahl 4,4:1, Kurztexte der Tool-Karten 4,3:1, Auszug der Beitragskarten 4,45:1.
  - Cookie-Hinweis per Tastatur nicht zu schliessen, englische Namen, die nicht zum sichtbaren Text passten (WCAG 2.5.3).
  - Zustimmung im Kommentarformular: Das Kaestchen hiess "GDPR Checkbox", der Text daneben war kein Label.
  - Ueberschriften: Bereichskarten der Toolbox und "Aehnliche Beitraege" eine Ebene zu tief.
  - Tabellen der Rechner: Theme und Post-Types-Plugin ruesteten dieselbe Tabelle aus - Sortierknopf im Sortierknopf, zwei CSV-Leisten.

## Bekannte Grenzen

### Brotkruemel im dunklen Schema

Weisse Schrift auf 58 % Schwarz ueber dem Bannerbild: ueber sehr hellen Stellen des Bilds knapp unter 4,5:1 (gemessen 4,4:1). Bewusst unveraendert.

### Schrift auf Fotos

Texte im Slider, Titel auf Bannerbildern, das Feature-Band der Startseite und der Suchbegriff im Kopf der Suchergebnisse stehen direkt auf dem Bild. Ihr Kontrast haengt vom Bild ab; die Pixel-Pruefung misst live je nach Stelle 1,1 bis 2,9:1.

### Inhalte

- Der Kontrast selbst gewaehlter Farben, Alternativtexte von Bildern, eine sinnvolle Folge der Ueberschriften und verstaendliche Linktexte liegen bei den Inhalten. Unter dem Seitentitel (`<h1>`) beginnt der Text mit `<h2>`.
- Audio und Video sollen nicht von selbst starten (WCAG 1.4.2); das legt der Inhalt fest, etwa `autoplay` im Shortcode. Verbietet der Server Autoplay (Permissions-Policy `autoplay=()`), meldet der Player sonst einen Fehler in der Konsole.
- Der Block-Editor warnt bei zu wenig Kontrast.

### Plugins

Fremd-Markup richtet das Theme optisch ein, prueft es aber nicht auf Barrierefreiheit. Das gilt etwa fuer Slider Revolution, Formulare und WooCommerce.

Einiges berichtigt das Theme, weil es sonst auf jeder Seite stuende: den Cookie-Hinweis von GDPR Framework (`assets/js/cookie-notice-instant.js`), die Zustimmung im Kommentarformular (`functions/theme/form_names.php`) und die Ueberschrift der aehnlichen Beitraege von Jetpack (`functions/content/content.php`). Steht das Markup nach einem Update des Plugins anders da, bleibt es, wie es ist.

## Rueckmeldung

Hinweise auf Barrieren bitte als Issue im Repository melden, mit Seite, Browser und gegebenenfalls Hilfsmittel (Bildschirmleser, Vergroesserung, Tastatur).
