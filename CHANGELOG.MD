### Versionhistory

#### Version 3.96.2:

1. Hauptmenue mit der Maus: An Eintraegen mit Untermenue gibt es nichts zu klicken - das Untermenue geht schon beim Zeigen auf. Das ist jetzt zu sehen: kein Handzeiger und keine Flaeche mehr am Pfeil und am Eintrag ohne Ziel. Bisher drehte ein Klick den Pfeil, ohne dass sich sonst etwas aenderte
2. Der Pfeil zeigt, ob das Untermenue zu sehen ist: In der obersten Ebene dreht er sich beim Zeigen mit dem Aufklappen, bei daneben aufklappenden Untermenues zeigt er weiter zur Seite (bisher nach einem Klick nach oben)
3. Unveraendert, weil dort der Klick aufklappt: Untermenues in einer Liste (`.is-inline`), das Menue schmaler Bildschirme und Geraete ohne Maus. Fuer die Tastatur bleiben Pfeil und Eintrag Knoepfe
4. Tests: tests/submenu-side.test.mjs (Pfeil und Zeiger je Fall); DESIGN.md beschreibt es

#### Version 3.96.1:

1. Block "Details" (Aufklapper): Unten stiess der Text an die Kante. Der untere Abstand stand als Aussenrand am letzten Block, und den setzt WordPress mit einer gewichtigeren Regel (`:root :where(.is-layout-flow) > :last-child`) auf 0. Der offene Block hat jetzt selbst 1rem Innenabstand unten
2. Seitlich traegt der Block den Innenabstand (1.125rem), die Titelzeile reicht mit negativem Rand bis an die Kante. Bisher rueckten die Bloecke ueber ihren Aussenrand ein und verloren dabei ihren eigenen: Ein Bildpaar (`.djs-bilder--paar`) stand links statt mittig, ein umflossenes Bild (`--rechts`, `--links`) hatte zum Text nur den Einzug statt 1.4rem
3. Tests: tests/details-inset.test.mjs (neu: Innenabstand am Block, Titelzeile gleich weit negativ, kein seitlicher Aussenrand an den Bloecken, nichts unten am letzten Block); DESIGN.md beschreibt es

#### Version 3.96.0:

1. Sprachumschalter: Am Symbol steht das Kuerzel der aktuellen Sprache (DE, EN) als kleine Marke in Themefarbe unten rechts an der Weltkugel - wie im workDiary. Ohne aktuelle Sprache bleibt die Marke weg
2. Tooltips in der Kopfleiste: Jeder Menuepunkt traegt einen Tooltip - das Titel-Attribut aus der Menueverwaltung, sonst seine Beschriftung; die Aufklapp-Knoepfe nennen ihr Untermenue. Ebenso die Symbole: Suche, Warenkorb (Zahl der Artikel), Sprache, Menue-Knopf und jede Sprache in der Auswahl. Die Knoepfe der Barrierefreiheit und die Symbole der Topbar hatten ihn schon. Gilt auch fuer die Seitenliste ohne zugewiesenes Menue und fuer nachgeladene Tools
3. Keine neuen Texte: Die Tooltips nutzen vorhandene Uebersetzungen
4. Tests: tests/header-tooltips.test.php (neu: Ausgabe des Menues, der Werkzeugleiste und des Sprachumschalters); DESIGN.md beschreibt es

#### Version 3.95.1:

1. Weicher Uebergang zwischen den Seiten: Flackern behoben. Der Browser blendet die alte Seite jetzt selbst in 0.25s in die neue ueber (`@view-transition`, Chromium und Safari) und haelt die alte, bis die neue gezeichnet werden kann. Bisher erschien die neue Seite in Zwischenbildern - erst nur der Hintergrund, dann der Kopf, dann der Inhalt von fast durchsichtig an. Firefox kann die Ueberblendung nicht und blendet wie bisher den Inhalt der neuen Seite ein
2. Jede Seite wird erst gezeichnet, wenn ihr Kopf im Dokument steht (`rel="expect"`, auch ohne den Schalter): Das erste Bild zeigte sonst manchmal nur den Hintergrund
3. Preis der Ueberblendung: Solange sie laeuft, nimmt der Browser keine Eingaben an. Deshalb war sie bis 3.95.0 ausgeschlossen; sie gilt nur mit dem Schalter, nur innerhalb der Website und nicht mit "Bewegung reduzieren"
4. Tests: tests/page-arrival.test.php (Ausgabe im Kopf), tests/page-arrival.test.mjs (page-crossfade, Einblenden nur ohne Ueberblendung); DESIGN.md beschreibt es

#### Version 3.95.0:

1. Druck der Tools: schmalerer Rand - 10 mm oben, 12 mm seitlich und unten statt 1,5 cm. `@page` kennt keine Klassen, darum eine benannte Seite `werkzeug`, die nur Tool-Seiten tragen (`body.single-wallstreet_tool`). Beitraege und Seiten behalten 1,5 cm, Browser ohne benannte Seiten drucken wie bisher
2. Druck der Rechner: Kleine Ergebniskarten stehen paarweise nebeneinander statt ueber die ganze Breite untereinander (Beschriftung links, Wert ganz rechts), Diagramm oder Tabelle darunter rutschen nicht mehr so oft auf die naechste Seite. Klein heisst: ohne Tabelle ab drei Spalten, ohne Code, Zeichnung oder Diagramm und hoechstens acht Teile. Jede Karte waechst - steht neben einer kleinen keine zweite, fuellt sie die Zeile wie bisher. Zur flexiblen Reihe werden nur Ergebnisse mit zwei Karten hintereinander
3. Gemessen an 81 Rechnern aller sieben Websites (Chromium, A4, anonym, mit "beforeprint" wie beim Drucken): 25 statt 28 Rechner laufen ueber einen Seitenwechsel, 174 statt 177 Seiten, keine Seite mehr als vorher. Eine lange Liste von Befunden in halber Breite hatte docker-compose pruefen von 4 auf 5 Seiten gebracht - deshalb die Grenze von acht Teilen
4. Tests: tests/print.test.mjs (benannte Seite und Rand, Kartenpaare, neu: kein `:has()` in `:has()` - der Browser verwirft eine solche Regel ganz, ohne Meldung); DESIGN.md beschreibt beides

#### Version 3.94.2:

1. Weicher Uebergang zwischen den Seiten: Beim Klick wird nichts mehr abgedunkelt. Bisher zog sich ein Schleier ueber den Inhalt, waehrend Kopf und Fuss klar blieben - die Seite wirkte fehlerhaft. Jetzt bleibt die verlassene Seite, wie sie ist, und auf der neuen blendet der Inhalt in 0.35s ein; Kopf und Fuss stehen sofort
2. Der Uebergang ist nur noch CSS: `initSoftPages` in theme.js und die Uebergabe in sessionStorage (`djsSoft`) entfallen, arrival.js setzt nur noch die Klassen
3. Tests: tests/page-arrival.test.mjs auf das neue Verhalten umgestellt; DESIGN.md beschreibt es

#### Version 3.94.1:

1. Fehler behoben: Mit der Schrift Overlock sassen die Zahlen in den runden Zaehlern der Toolbox (Aufrufe bei "Beliebt", Zaehler der Bereiche) rund 2,5 px zu hoch, in den Knoten der Ratgeber rund 5 px; der Titel in den Kaesten der Loesungen stand 8 px zu hoch neben seinem Symbol. Die Dateien von Overlock melden dem Browser eine falsche Versalhoehe (0.154 statt 0.666 der Schriftgroesse), auf die sich `text-box: trim-both cap` stuetzt. Die anderen 15 Seitenschriften waren nicht betroffen
2. Das Stylesheet von Overlock nennt die wahre Versalhoehe als `--cap-site`; Zaehler, Knoten, Nummern und Titel rechnen damit und gleichen den Unterschied aus. Die Schriftdatei bleibt unveraendert. Als Schrift der Ueberschriften gewaehlt, gilt dasselbe ueber `--cap-head`
3. Tests: tests/font-cap.test.mjs (neu: je Schriftdatei die Hoehe des H gegen die gemeldete Versalhoehe, je Stelle im CSS der Ausgleich), tests/site-fonts.test.php; DESIGN.md beschreibt es

#### Version 3.94.0:

1. Ladeanimation: Sie erscheint nur noch, wenn jemand von aussen auf die Website kommt oder zwischen den Websites des Netzwerks wechselt - nicht mehr bei jedem Klick innerhalb der Website. Beim Wechsel zu einer Schwester-Website blendet sie beim Klick ein und steht auf der Zielseite sofort, bis diese geladen ist
2. Neu: weicher Uebergang zwischen den Seiten der Website (Customizer: Globale Einstellungen > "Weicher Uebergang zwischen den Seiten dieser Website", Vorgabe aus). Der Inhalt blendet in die Farbe des Grundes und auf der naechsten Seite wieder auf, Kopf und Fuss bleiben stehen. Geht auch ohne Ladeanimation. Klicks gehen dabei nie verloren, mit "Bewegung reduzieren" entfaellt der Uebergang
3. Woher jemand kommt, stellt ein kleines Skript im Kopf fest (`assets/js/arrival.js`, inline): gleiche Herkunft, Neuladen und Vor/Zurueck gelten als "innerhalb", die Websites des Netzwerks (`djs_network_hosts()`, im Multisite automatisch, Filter `djs_network_hosts`) als "Wechsel", alles andere als "von aussen". Das bisherige Inline-Skript der Ladeblende entfaellt
4. Safari haelt das Zeichnen an, sobald ein Seitenwechsel ansteht: Die alte Seite gibt deshalb weiter, wie weit ihr Schleier kam, die neue beginnt dort, mindestens aber bei 0.35 - der Uebergang ist in jedem Browser weich und springt nicht
5. Tests: tests/page-arrival.test.mjs und tests/page-arrival.test.php (neu: Herkunft, Schwester-Websites, Uebergabe des Schleiers, Klickziele, CSS), tests/page-fader.test.mjs (neues Verhalten); Texte in allen zwoelf Sprachen; DESIGN.md beschreibt beides

#### Version 3.93.1:

1. Mediathek, Regal "Videokassetten": Die Kassette traegt jetzt ein Papieretikett wie eine beschriftete Videokassette - oben ein Block und drei Streifen in der Farbe des Senders, der Titel in dunkler Schrift, am Ende eine Doppellinie. Bisher war das ganze Etikett in der Farbe des Senders, das sah nach Ordner aus. Am Gehaeuse laeuft die Naht der beiden Schalen, der Fuss hat zwei Riffelbaender, dazwischen ist die Laufzeit eingepraegt statt in einem Kaestchen. Der Haken "Gesehen" steht am Ende des Etiketts, der Titel endet davor
2. Text der Auswahl im Customizer angepasst, in allen zwoelf Sprachen

#### Version 3.93.0:

1. Mediathek: Was im Regal der Sendungen und in den Kisten der Musik steht, ist waehlbar (Customizer: Theme-Stil > "Mediathek: Regal" und "Mediathek: Musikkisten"). Vorgabe bleibt in beiden der bisherige Ruecken - ohne Wahl aendert sich nichts
2. Regal "Videokassetten": schwarzes Gehaeuse, Etikett in der Farbe des Senders, die Laufzeit als Bandlaenge im Kaestchen. Regal "Buecher": runder Ruecken mit gepraegten Linien und Leinenstruktur. Breite (Laufzeit), Hoehe, Farbe des Senders, Haken "Gesehen" und Band "Gemerkt" bleiben in jedem Stil
3. Kisten "Plattenhuellen": Die Platten stehen hintereinander und zeigen ihr quadratisches Cover in der eigenen Farbe - links ein Titelstreifen, darauf Reihe und Nummer, die Rillen scheinen durch wie bei den Huellen unter "Passt dazu", rechts schaut die Platte heraus. Kisten "Musikkassetten": die Kassette hochkant, Titelzeile in der Farbe der Aufnahme, helles Etikett mit Fenster und zwei Spulen, rechts der Kopf
4. Beide Kisten-Stile wie im Regal: Unter der Maus, mit der Tastatur und fuer die aufgelegte steht eine Vorderseite offen, die folgenden derselben Reihe ruecken zur Seite (0.3s, mit "Bewegung reduzieren" sofort). Den Platz haelt jede Reihe am Ende frei, verschoben wird mit `transform` - kein Umbruch aendert sich, nichts scrollt seitlich. Die Maus waehlt, solange sie in der Reihe ist. Je Reihe steht hoechstens eine offen; die aufgelegte Huelle ist leer (ihre Platte liegt auf dem Teller) und traegt den Rand. Ohne JavaScript stehen alle aufgefaechert, jede bleibt erreichbar
5. Die Vorderseite ist eigenes Markup in `template-parts/media/crates.php` (`.media-record__face`, fuer Vorleser verborgen), ohne Stil und im Druck nicht da. Das CSS der vier Stile steht in `src/css/media.css` und wird nur in der Mediathek geladen
6. Tests: tests/media-tools.test.mjs (offene und beiseite gerueckte Plaetze je Reihe, nie zwei offene in einer Reihe, verborgene Plaetze), tests/style-options.test.mjs (Klassen der Mediathek haben ihr CSS in media.css, nur am Bildschirm, Klasse vorn; Vorderseite ohne Stil verborgen); Texte in allen zwoelf Sprachen; DESIGN.md beschreibt die Stile

#### Version 3.92.6:

1. Fehler behoben: Der feste Header war an derselben Stelle der Seite je nach Weg gross oder klein - nach einem Schritt mit dem Mausrad (100px) gross, nach zwei Schritten hinunter und einem zurueck klein. Verkleinert wurde erst eine Header-Hoehe tiefer, als wieder vergroessert wurde. Jetzt gilt eine Schwelle fuer beide Richtungen (Topbar + 16px)
2. Ursache des alten Abstands behoben: Waehrend der Header seine Hoehe aendert, zog das Scroll-Anchoring des Browsers die Seite hinterher (gemessen in Chromium: von 66px auf 30px und zurueck) - mit einer Schwelle kippte ein animierter Header dabei bis zu 18-mal. Solange im Header ein Uebergang laeuft und solange die Seite oben nahe der Schwelle steht, ist das Anchoring jetzt aus (`overflow-anchor` an `<html>` und `<body>`), weiter unten gilt es wie bisher. In Safari 27, das ebenfalls ankert, sprang die Seite beim Zurueckscrollen bisher um die 39px, die der Header waechst
3. Fehler behoben: Wuchs der Header zurueck, fiel der Ausgleich seiner Hoehe sofort weg - der Inhalt sprang um den Unterschied nach oben und rutschte mit dem Uebergang wieder herunter, und `--header-h` wurde in jedem Bild mit einer Zwischenhoehe neu geschrieben (jedes Mal eine Stilberechnung der ganzen Seite). Der Ausgleich laeuft jetzt in beide Richtungen mit, gemessen wird einmal, wenn der Header steht
4. Mediathek, Musik: Jede Platte hat ihre eigene Farbe aus der Farbrichtung ihrer Kiste - Farbton bis 18 Grad daneben, Saettigung und Helligkeit gewuerfelt (`djs_media_tone()`), statt weniger Helligkeitsstufen, die sich in der Reihe wiederholten. Gewuerfelt wird aus dem Schluessel der Platte: Sie hat ueberall dieselbe Farbe (Kiste, Huelle, Plattenteller, "Passt dazu") und behaelt sie, wenn eine dazukommt. Helle Farbtoene werden abgedunkelt, bis weisse Schrift den Kontrast 5:1 haelt
5. Tests: tests/header-scroll.test.mjs (neu: initStickyHeader im nachgebauten Browser - eine Schwelle, derselbe Zustand hinunter wie hinauf, Platz des Headers in jedem Bild des Uebergangs gleich, Anchoring nur waehrend des Wechsels aus, neue Fensterbreite), tests/media.test.php (Farbrichtung, Spielraum, Kontrast in jedem Farbton, Vielfalt, gleiche Platte gleiche Farbe); DESIGN.md beschreibt beides

#### Version 3.92.5:

1. Fehler behoben (seit 3.86.0, #289): Mit dem Licht "Kantenlicht" lief die obere Kante der Service-Kacheln (Stil 1) als feine Linie quer durch das runde Bild bzw. Symbol, beim Darueberfahren endete dort auch der Lichtfleck mit einer sichtbaren Kante. Der Kreis ragt ueber die Kachel und liegt jetzt ueber beidem
2. Fehler behoben: Zwischen dem weissen Rand runder Bilder und dem Bild schien der dunkle Grund als feine, gestrichelte Ringlinie durch - bei den Services in den Stilen 1, 2, 3 und 6 und im Team-Stil 3. Der Rand laeuft jetzt ein Stueck unter dem Bild weiter; Masse, Bildhintergrund und durchsichtige Bilder bleiben, wie sie sind
3. Services Stil 2: Der weisse Rand der Bilder ist wieder 4px breit wie im alten Theme. Die Angabe stand schon im CSS, eine gewichtigere Regel machte 2px daraus
4. Tests: tests/service-circle.test.mjs (neu: Ebene des Kreises ueber Kante und Lichtfleck, kein weisser border mehr an runden Bildern); DESIGN.md beschreibt beides

#### Version 3.92.4:

1. Fuellflaechen am Spaltenende: Mit "Fuellelemente hinzufuegen" nimmt jetzt in beiden Spalten die Fuellflaeche den Rest, die beiden sind verschieden hoch. Bisher streckte "Vorhandene Elemente fuellen" in der Hauptspalte ihr letztes Element - bei "Ueber mich" den Text, in Beitraegen den Kommentarkasten - und beide Fuellflaechen waren 20px hoch. Der Schalter streckt nur noch in Spalten ohne Fuellflaeche. Das Inhaltsverzeichnis der Leseansicht reicht allein in der Spalte weiter bis zum Ende
2. Vereinfacht: Statt Ausnahmen fuer die Seitenspalte (3.92.3) gilt die Streck-Regel nur fuer Spalten ohne Fuellflaeche - keine Regel ueberstimmt mehr eine andere
3. Tests: tests/column-filler.test.mjs prueft, dass ausser beim Inhaltsverzeichnis keine Regel die Fuellflaeche schmal haelt; DESIGN.md angepasst

#### Version 3.92.3:

1. Seitenspalte: Mit "Fuellelemente hinzufuegen" endet die Widget-Flaeche nach dem letzten Widget, die Fuellflaeche darunter nimmt den Rest der Spalte - auch mit "Vorhandene Elemente fuellen". Bisher wurde die Widget-Flaeche leer bis zum Spaltenende gestreckt und beide Fuellflaechen waren nur 20px hoch. In der Hauptspalte waechst mit dem Schalter weiter ihr letztes Element; das Inhaltsverzeichnis der Leseansicht reicht allein in der Spalte weiter bis zum Ende
2. Bilder im Inhalt stehen wieder mittig, wenn sie keine eigene Ausrichtung haben - wie im alten Theme. Schmale Bilder standen links und ihre Unterschrift mittig darunter, am deutlichsten im Beitragsformat "Bild". Galerien, Bildkarten und links oder rechts schwebende Bilder bleiben, wie sie sind
3. Leseansicht: Beitraege ohne Text (nur Bild, Galerie oder Video) zeigen keine Zeile "1 Min. Lesezeit, 0 Woerter" mehr
4. Tests: tests/column-filler.test.mjs (neu, rechnet nach, welche Regel gewinnt), tests/content-images.test.mjs (neu), tests/reading.test.php (Zeile ohne Text); gemeinsame Hilfen der CSS-Tests in tests/css-regeln.mjs (Regeln lesen, Selektorlisten teilen, Spezifitaet), widget-icons.test.mjs und footer-corner.test.mjs nutzen sie; DESIGN.md beschreibt Fuellflaechen und Bilder

#### Version 3.92.2:

1. Fester Footer: Das Info-Symbol steht mittig ueber "Nach oben", auf derselben senkrechten Achse - bisher sass der Kreis 10px links davon (25px Abstand und 80px Breite gegen 20px und 70px). Beide nehmen Abstand zum Rand und Breite jetzt aus denselben Variablen (--scrollup-right, --scrollup-width); auf Telefonen verkleinert plugins.css "Nach oben" ebenfalls ueber sie
2. Tests: tests/footer-corner.test.mjs (neu: gemeinsame Variablen, keine Regel mit eigenen Werten fuer Abstand oder Breite der beiden, Kreis mittig im Knopf); DESIGN.md beschreibt die Ecke

#### Version 3.92.1:

1. Fehler behoben (seit 3.92.0): Im Rahmen standen die Titel der Widgets nicht mehr mittig in ihrem Band - ab dem zweiten Widget lag das Band 8px zu hoch, nur "Inhalt" und das erste Widget sassen richtig. Die Regel des Bands war mit der Beschriftung des Suchblocks gewichtiger geworden als die, die es bei folgenden Widgets mitrueckt; ihre Bedingung zaehlt jetzt nicht mehr zur Gewichtung (:where)
2. "Ohne Symbole" gilt auch fuer den Titel "Inhalt" der Leseansicht: Er hat sein Symbol nur noch, wenn die Widgets ihres haben
3. Beschreibung der Einstellung "Symbole in der Seitenspalte" nennt das Inhaltsverzeichnis mit, in alle Sprachen des Themes uebersetzt; DESIGN.md ergaenzt
4. Tests: tests/widget-icons.test.mjs prueft, dass die Regel fuer Folge-Widgets die des Bands ueberstimmt (mit kleiner Spezifitaets-Rechnung) und das Symbol im Verzeichnis an der Einstellung haengt; tests/reading.test.php gibt das Verzeichnis mit und ohne Symbole aus

#### Version 3.92.0:

1. Leseansicht: Der Titel "Inhalt" sieht aus wie die Titel der Widgets darunter - im Rahmen auf demselben dunklen Band ueber die ganze Breite der Seitenspalte, ohne Rahmen mit derselben Linie, in Schriftgroesse und -staerke aus dem Customizer (Typografie > Widget-Titel)
2. Leseansicht: Laufen Widgets unter dem stehenden Verzeichnis durch, wirft es einen Schatten auf sie - derselbe wie die verkleinerte Kopfleiste. Steht es frei, bleibt es ohne Schatten
3. Neue Stil-Einstellung "Symbole in der Seitenspalte" (Customizer > Theme-Stil). Die Vorgabe "Ohne Symbole" ist der bisherige Stand, ohne Wahl aendert sich nichts
4. "Mit Symbolen": Vor jedem Widget-Titel der Seitenleiste steht ein Symbol in Themefarbe, passend zur Art des Widgets - Suche, Beitraege, Top-Beitraege, Kommentare, Kategorien, Schlagwoerter, Archiv, Kalender, Statistik, Abonnieren, Galerie und weitere aus WordPress, Jetpack, WooCommerce und dem Theme. Widgets nur mit Text bekommen ein Text-Symbol. Steht eine Ueberschrift als eigenes Widget ueber einem anderen, bekommt sie das Symbol des Widgets darunter
5. Das Symbol laesst sich je Widget waehlen oder abschalten: in den Einstellungen einer Widget-Gruppe (Block-Editor der Widgets und Customizer, mit Vorschau) und im Formular klassischer Widgets - 34 Symbole mit Namen zur Wahl
6. Fehler behoben: Die Beschriftung des Suchblocks ("Suchen") hatte im Rahmen kein Band wie die anderen Widget-Titel, und ohne Rahmen reichte ihre Linie nur unter das Wort. Sie ist jetzt ein Titel wie die anderen, mit deren Abstand zum Feld
7. Uebersetzt in alle Sprachen des Themes; DESIGN.md beschreibt Symbole, Titel und Schatten
8. Tests: tests/widget-icons.test.php (neu: Zuordnung, jedes Symbol in der Icon-Schrift, Wahl, Einsetzen je Widget-Art, nur in den Seitenleisten und mit der Einstellung, Speichern), tests/widget-icons.test.mjs (neu: Titel und Band des Verzeichnisses, Suchblock, Schatten, Editor-Auswahl, kein Pseudo-Element in :is() und Co. in allen Stylesheets)

#### Version 3.91.0:

1. Leseansicht: Das Inhaltsverzeichnis laeuft beim Lesen ueber die ganze Laenge des Beitrags mit. Bisher klebte es nur in seiner eigenen Flaeche, und die reichte nur so weit, wie die Widgets darunter Platz liessen - bei kurzen Beitraegen lief es gar nicht mit. Folgen Widgets, laufen sie jetzt unter dem Verzeichnis durch; sein Kasten ist dafuer deckend wie die verkleinerte Kopfleiste und hoechstens 60 % des Fensters hoch, darunter bleibt Platz fuer die Widgets
2. Leseansicht: Unterueberschriften (h3 bis h6) stehen eingerueckt unter ihrer Ueberschrift, mit kleinerem Kreis ohne Nummer. Ein Abschnitt gilt erst als erledigt, wenn auch seine Unterabschnitte gelesen sind; liest man in einem Unterabschnitt, tragen die Ueberschriften darueber den Kreis in Themefarbe
3. Ueberschriften ausserhalb der Gliederung kommen nicht ins Verzeichnis: die Platzhalter vor der Einwilligung ("Externer Inhalt", "Externe Skripte"), Jetpacks "Teilen mit:" und "Gefaellt mir:", Ueberschriften in Zitaten, Abbildungen, aufklappbaren Bereichen und Tabellenzellen. Das Verzeichnis liest dafuer vor Jetpacks Teilen-Leiste
4. Neu: Der Kopf von Tabellen bleibt beim Scrollen unter der Kopfleiste stehen - in Beitraegen, Seiten, den Tabellen der Databox und den Ergebnistabellen der Rechner, auch wenn diese bei jeder Eingabe neu entstehen. Stehend bekommt er einen Schatten, der Kopf der Rechner-Tabellen dunkles Glas. Rollt eine breite Tabelle seitlich (Handy), steht der Kopf oben in ihrem Kasten; ist sie dazu hoeher als das Fenster, wird der Kasten so hoch wie der sichtbare Platz - die seitliche Leiste bleibt erreichbar. Feste erste Spalten (z-Tabelle) laufen unter dem Kopf durch, das Eckfeld bleibt stehen. Das Skript laedt nur, wo Tabellen sind
5. Fehler behoben: Der Beitrag war ein Scroll-Container (overflow: hidden fuer die runden Ecken) und haette jeden mitlaufenden Kasten darin festgehalten; jetzt overflow: clip - schneidet gleich ab, rollt nicht
6. Beschreibung der Leseansicht im Customizer angepasst und in alle Sprachen des Themes uebersetzt; DESIGN.md beschreibt Verzeichnis und Tabellenkoepfe
7. Tests: tests/reading.test.php (Ebenen, Gliederung, Einruecktiefe, verschachtelte Vorlage, Prioritaet vor Jetpack), tests/table-head.test.mjs (neu: dieselbe Auswahl in Skript und CSS, Ebenen ueber festen Spalten, :has-Regeln allein, Kaesten, Druck, Laden)

#### Version 3.90.1:

1. Fehler behoben (Druck, seit 3.90.0): Bei Diagrammen lief die Legende unten aus dem Rahmen. Das Diagramm-Plugin zeichnet sie beim Drucken noch in den Massen des Bildschirms, der kompakte Druck machte den Kasten aber niedriger. Der Kasten waechst jetzt mit dem Diagramm, und ein Diagramm wird nie breiter als sein Platz - kleiner im eigenen Seitenverhaeltnis statt verzerrt
2. Fehler behoben (Druck): Der Kopf einer Tabelle blieb allein am Seitenende stehen, wenn darunter nur Platz fuer zwei Zeilen war - jetzt wandert er mit den ersten Zeilen auf die naechste Seite
3. Tests: tests/print.test.mjs prueft Diagrammkasten und Tabellenkopf; DESIGN.md beschreibt beides

#### Version 3.90.0:

1. Neue Stil-Einstellung "Blocksatz" (Customizer > Theme-Stil). Die Vorgabe "Wie gesetzt" ist der bisherige Satz, ohne Wahl aendert sich nichts
2. "Ueberall" setzt den Fliesstext im Blocksatz mit Silbentrennung: Beitraege und Seiten, Ratgeber-Schritte, die Felder der Fehler & Loesungen, Mediathek, Auszuege, Autorenbox, Kommentare, Text-Widgets und die Kurztexte der Tool- und Trefferkarten. Ueberschriften, Zitate, zentrierter Text und Bedienelemente bleiben, wie sie sind
3. "Nirgends" setzt allen Fliesstext linksbuendig - auch Absaetze, die im Editor auf Blocksatz stehen, und die Stellen, die das Theme bisher im Blocksatz setzt (Auszuege der Startseite, Service- und Feature-Texte)
4. Druck kompakter, besonders bei den Tools: Grundschrift 10pt statt 12pt, engere Zeilen und Abstaende, Eingabefelder der Rechner nur so hoch wie ihr Wert, Ergebniszeilen und Tabellenzellen eng. Im Vergleich: Chili-Rechner 2 statt 4 Seiten, Drehmoment-Tabelle 1 statt 2, Zinsrechner und Ratgeber 2 statt 3, ein langer Beitrag 6 statt 8. Wer die Schrift am Bildschirm vergroessert hat, bekommt sie auch auf Papier entsprechend groesser
5. Tabellen im Druck: nie eine einzelne Zeile allein am Seitenende oder auf der naechsten Seite - die ersten und letzten drei Zeilen bleiben beisammen, kurze Tabellen werden nicht geteilt
6. Fehler behoben (Druck): Vor einem Diagramm zog eine Regel den ganzen Ergebnisblock mit auf die naechste Seite - beim Zinsrechner riss die Tabelle auseinander, obwohl sie auf die erste Seite passte. Die Schrittueberschriften der Ratgeber stehen wieder buendig neben ihrer Nummer
7. Format-LEDs an Beitraegen ueberarbeitet: weich in die Oberflaeche eingelassen, ohne harte Kanten - Linse mit Glanzlicht und klaren Farben statt trueber Scheiben mit schwarzem Hof, Schein in der eigenen Farbe, der weich auslaeuft (im hellen Farbschema schwaecher). "Status" hatte einen blauen Koerper mit gruenem Schein, jetzt eine eigene Farbe. Beim Ueberfahren geht die LED wie bisher gestuft aus und an
8. Uebersetzt in alle Sprachen des Themes; DESIGN.md beschreibt Blocksatz, Druck und LED
9. Tests: tests/print.test.mjs (Grundschrift, Felder, Tabellen, Diagramme, Ueberschriften), tests/content-led.test.mjs (eine Farbe je Format, Linse nur aus dem Token), tests/style-options.test.mjs (neue Einstellung, Blocksatz nur ueber das Token, keine Ueberschrift im Blocksatz)

#### Version 3.89.0:

1. Neue Stil-Einstellung "Leseansicht" (Customizer > Theme-Stil) fuer Beitraege. Die Vorgabe "Widgets" ist der bisherige Beitrag, ohne Wahl aendert sich nichts
2. "Inhalt": Die Seitenspalte beginnt mit einem Inhaltsverzeichnis aus den Zwischenueberschriften, das beim Lesen mitlaeuft - erledigte Abschnitte mit Haken, der aktuelle hervorgehoben, darunter Lesezeit und wie viel gelesen ist. Die Flaeche reicht bis zu den Widgets, die am Ende der Spalte folgen; ein langes Verzeichnis rollt fuer sich. Es erscheint ab zwei Zwischenueberschriften, auch wenn die Seitenspalte keine Widgets hat
3. Unter dem Titel stehen Lesezeit und Woerter, die Linie der festen Kopfleiste fuellt sich mit dem Lesefortschritt (in der Insel an ihrer Unterkante). Auf schmalen Bildschirmen bleiben diese beiden, das Verzeichnis entfaellt dort
4. Die Zwischenueberschriften bekommen Sprungmarken aus ihrem Text (vorhandene bleiben), die Verweise funktionieren auch ohne Skript; der aktuelle Abschnitt ist fuer Screenreader markiert (aria-current). Das Skript laedt nur auf Beitraegen mit Leseansicht
5. Uebersetzt in alle Sprachen des Themes, mit Pluralformen; DESIGN.md beschreibt die Leseansicht
6. Tests: tests/reading.test.php (Woerter, Lesezeit, Sprungmarken, Vorlagen, Skript und CSS passen zusammen), tests/style-options.test.mjs (neue Einstellung)

#### Version 3.88.0:

1. Neue Stil-Einstellung "Kopfleiste beim Scrollen" (Customizer > Theme-Stil), nur mit festem Header. Die Vorgabe "Balken" ist die bisherige Leiste, ohne Wahl aendert sich nichts
2. "Insel": Sobald die Seite scrollt, schwebt die Kopfleiste mit etwas Abstand zu den Raendern als Glasleiste mit runden Enden, Rahmen und Schein in der Themefarbe; sie blendet weich ein und folgt "Bewegung reduzieren". Neben ihr bleibt die Seite klickbar. Mit Admin-Leiste sitzt sie darunter, bei gestapelten Headern wird die Menueleiste zur Insel, auf schmalen Bildschirmen hat sie die Rundung der Kaesten und das offene Menue haengt mit gleichem Einzug darunter
3. Cookie- und Barrierefreiheits-Knopf werden in der Insel rund und sitzen in ihren Enden, das Logo und die Werkzeuge ruecken entsprechend ein. Die aufgeklappte Schriftgroesse waechst als Kapsel
4. Reiter-Header: der aktive und der ueberfahrene Menuepunkt werden in der Insel Pillen statt durchgehender Reiter. Das schraege Logofeld (Stil 5) endet am runden Inselende, mit Cookie-Knopf sitzt dieser darauf
5. Fehler behoben: Das schraege Logofeld von Stil 5 war nur so hoch wie das Logo statt wie die Leiste (eine Regel der Reiter-Leiste ueberstimmte es seit 3.0.0); jetzt wieder ueber die volle Hoehe wie im alten Theme
6. Fehler behoben (3.86.0): Wo das Menue auf dem Desktop hinter den Menue-Knopf klappt, behielt dieser bei den Knopfstilen "Satin" und "Glas" seinen Glanz - die Regeln am Umbruch erreichten das <html> nicht
7. Uebersetzt in alle Sprachen des Themes; DESIGN.md beschreibt die Insel und wie Regeln am Umbruch des Menues fuer Klassen am <html> geschrieben werden
8. Tests: tests/style-options.test.mjs (neue Einstellung, Regeln ab und unter 70rem beginnen mit html., im Bau steht keine Stil-Klasse hinter :where(html...))

#### Version 3.87.0:

1. Neue Stil-Einstellung "Abschnittskoepfe" (Customizer > Theme-Stil). Die Vorgabe "Mittig" ist der bisherige Kopf, ohne Wahl aendert sich nichts
2. "Links mit Link": Titel, Trenner und Text stehen buendig mit dem Inhalt darunter, rechts unten der Link zur Gesamtansicht ("Alle Beitraege anzeigen" ...) statt des Knopfs unter dem Abschnitt, darunter eine feine Linie. Der Trenner des Akzentstils beginnt links (klassisch Balken und Raute am Anfang, die Zeichen mit ihrem linksbuendigen Bild). Auf schmalen Bildschirmen steht der Link unter dem Text
3. "Gross mit Kennung": ueber einem grossen Titel die laufende Nummer und eine Rubrik ("02 - Toolbox"), statt des Trenners eine Verlaufslinie aus der Themefarbe, der Link wie bei "Links"
4. Die Rubriken (Blog, Toolbox, Projekte, Leistungen, Team, Referenzen, Kunden, Partner, Kontakt, Profil) lassen sich je Abschnitt im Customizer aendern - etwa "Interessen" statt "Leistungen"; die Felder erscheinen, sobald "Gross mit Kennung" gewaehlt ist, leer gilt der uebersetzte Name. Das Multilingual-Plugin uebersetzt ausgefuellte Felder wie die anderen Texte des Customizers
5. Der Link im Kopf hat Masse und Uebergang der Felder zur Wahl (2.75rem hoch, Rahmen in Themefarbe beim Darueberfahren, der Pfeil rueckt nach rechts) und folgt "Bewegung reduzieren". Im Druck faellt er weg wie der Knopf
6. Startseite: Blog, Toolbox und Projekte geben den Link der Ueberschrift mit; der Knopf darunter erscheint nur noch, wenn der Kopf ihn nicht zeigt (djs_section_more()). Ohne Ueberschrift bleibt der Knopf
7. Uebersetzt in alle Sprachen des Themes, dazu "Projekte", "Team" und "Kunden" in den Sprachen, die sie bisher englisch zeigten; DESIGN.md beschreibt die Koepfe
8. Tests: tests/section-heading.test.php (Ausgabe je Kopf, Link im Kopf oder darunter, Nummer und Rubriken, Vorgaben im Setup, Rubriken der Vorlagen), tests/style-options.test.mjs (neue Einstellung)

#### Version 3.86.0:

1. Vier neue Stil-Einstellungen (Customizer > Theme-Stil). Die Vorgabe ist jeweils der bisherige Look, ohne Wahl aendert sich nichts
2. Flaechenton: "Getoent" mischt etwas Themefarbe in Kacheln, Inhaltsflaechen, Kopfleiste und Menues, "Tief" macht sie dunkel fast schwarz und hell weiss auf einem dunkleren Rahmen, mit feiner Kante an den Inhaltsflaechen. In beiden Farbschemata, bei "Automatisch" und bei "Transparenz reduzieren"
3. Licht: "Schein" legt weiches Licht in Themefarbe hinter die Abschnitte, eine Lichtkante oben an die Kacheln und ein Glimmen um die Abschnittstitel; "Kantenlicht" zeichnet eine feine Kante um die Kacheln, beim Darueberfahren heller mit Schein, und ein Lichtfleck folgt der Maus. Kante und Schein bleiben in der Kachel (das Karussell der Toolbox schnitt sie sonst ab), der Fokusrahmen bleibt sichtbar. Bei "Transparenz reduzieren" bleiben nur die Kanten, mit "Bewegung reduzieren" oder ohne Maus gibt es keinen Lichtfleck
4. Titel: "Kraeftig" setzt Karten-, Banner- und Abschnittstitel und die Ueberschriften im Beitrag staerker und enger, die grossen Titel der Blog-Karten etwas kleiner
5. Knoepfe: "Satin" (weicher Verlauf, Schein beim Darueberfahren) und "Glas" (durchscheinend mit Kante in Themefarbe, hell mit dunkler Schrift) neben dem bisherigen "Glanz". Das Icon-Feld und seine Animation bleiben. Es folgen alle Knoepfe im Glanzstil: Theme-Buttons, Reiter, Absende-, Such- und Abonnieren-Knopf, Knoepfe in Fenstern und im Cookie-Hinweis, Teilen-Knoepfe, Menue-Knopf, die Felder der Beitragsnavigation und der Kopf der Kachel "Taste"; Aktionsknoepfe behalten ihre Farbe
6. Das Symbol der Absendefelder steht als eigene Variable (--submit-icon), damit die Knopfstile die anderen Lagen tauschen koennen
7. Uebersetzt in alle Sprachen des Themes; DESIGN.md beschreibt die Einstellungen
8. Tests: tests/style-options.test.mjs (Liste, Vorgaben, Texte und CSS, Ton-Bloecke je Schema, jede Regel im Glanzstil hat ihre Knopfstile, gesetzte Variablen, Lichtfleck), tests/customizer-defaults.test.php (Vorgaben der neuen Einstellungen)

#### Version 3.85.0:

1. Eigenes Logo fuer die Ladeanimation (Customizer > Globale Einstellungen > Ladeanimation): Statt des Logos der Website zeigt die Blende beim Seitenwechsel ein eigenes Bild aus der Mediathek, auch ein animiertes SVG, ohne Zuschnitt. Leer bleibt alles wie bisher (Logo oder Titel aus dem Kopf)
2. Je Farbschema ein eigenes, wenn das gemeinsame nicht zu Hell oder Dunkel passt - wie beim Logo der Website: das des anderen Schemas laedt erst, wenn es zu sehen ist. Hat nur ein Schema ein eigenes, zeigt das andere sein Logo der Website
3. Eigene Breite des Logos in der Ladeanimation (0 = wie das Logo im Kopf), hoechstens 70 % der Breite und die halbe Hoehe des Bildschirms, damit auch ein grosses quadratisches Logo quer auf dem Telefon samt Text passt
4. Der Schalter "Ladeanimation beim Seitenwechsel einschalten" steht jetzt mit den neuen Feldern im eigenen Abschnitt "Ladeanimation" statt unter "Designoptionen (Global)"
5. Gruss in der Entwicklerkonsole im Stil "Logo": nimmt nie das Logo der Ladeblende, auch nicht als Rueckfall
6. Uebersetzt in alle Sprachen, dazu "Inhalt wird geladen..." und der Schalter der Ladeanimation in den Sprachen, die sie bisher englisch zeigten
7. Tests: tests/scheme-variants.test.php (Logo der Ladeblende je Schema, Rueckfall, Breite), tests/console-greeting.test.mjs (Logo der Ladeblende uebergangen)

#### Version 3.84.0:

1. Bildhintergrund fuer die Karten der Services (z. B. "Meine Interessen" auf der Startseite): Beim Bearbeiten eines Services gibt es das Feld "Bildhintergrund" mit dem Farbwaehler von WordPress (Post-Types 1.36.0). Die Farbe fuellt das Bild der Karte dort, wo es durchsichtig ist, etwa hinter einem Logo. Ohne Farbe bleibt alles wie bisher
2. Gilt in allen sechs Stilen der Services: in Stil 1 im runden Bild ueber der Kachel, auch waehrend es sich beim Ueberfahren dreht, in Stil 4 statt des weissen Felds um das Bild. Mit Symbol statt Bild hat das Feld keine Wirkung
3. Die Farbe steht als --service-image-bg an der Karte und kommt nur als Hex-Farbe dorthin, auch wenn ein anderer Aufrufer die Karte mit einem eigenen Wert baut
4. Tests: tests/service-card.test.php (Lesen der Farbe, Ausgabe an der Karte in allen Stilen, nur mit Bild, ungepruefte Werte, Regeln im Stylesheet)

#### Version 3.83.0:

1. Eigene Schrift fuer Ueberschriften, wenn gewollt (Customizer > Einstellungen (Typografie) > Lokale Schriftart > Schrift der Ueberschriften): eine der Seitenschriften fuer h1 bis h6, Banner- und Beitragstitel, auch im Block-Editor. Vorgabe ist "Wie der Schriftstil" - dann laedt nichts dazu, ebenso wenn dieselbe Schrift gewaehlt ist oder die eigene Typografie eingeschaltet ist
2. Menue, Brotkruemel, Schalter, Fliesstext und der Schriftzug des Logos bleiben in der Seitenschrift
3. Die gewaehlte Schrift kommt ohne weitere Anfrage fuer ein Stylesheet: Ihre Regeln stehen unter eigenem Namen direkt hinter der Seitenschrift, die Staerke des Bannertitels (500) wird vorgeladen
4. Das Vorschaubild zum Teilen zeichnet den Titel in der Schrift der Ueberschriften; nach einem Wechsel entstehen die Bilder neu
5. Uebersetzt in alle Sprachen des Themes
6. Tests: tests/site-fonts.test.php (welche Schrift gilt, Umbau der Regeln fuer jede der 16 Schriften mit Adressen, Staerken und Ersatzschriften, Sonderfaelle der Adressen, Einstellung, Vorgabe und Stellen, die sie nutzen)

#### Version 3.82.0:

1. Neue Seitenschrift Space Grotesk (Customizer > Einstellungen (Typografie) > Lokale Schriftart > Schriftstil): die proportionale Schwester der Space Mono, technisch und nah am Logo in Monospace-Optik. Staerken 300 bis 700, gebaut wie die Schriften aus 3.81.0: lateinischer Teil und Rest getrennt, Ersatzschrift in ihren Massen
2. Space Grotesk laeuft breiter als Rubik: Zeilen werden etwas laenger, das Menue passt weiterhin in eine Zeile
3. Tests: Die Pruefungen aus 3.81.0 decken die neue Schrift ab (tests/site-fonts.test.php, tests/font-faces.test.mjs)

#### Version 3.81.0:

1. Sechs neue Seitenschriften (Customizer > Einstellungen (Typografie) > Lokale Schriftart > Schriftstil): Atkinson Hyperlegible Next, Fira Sans, Geist, IBM Plex Sans, Manrope und Saira. Alle mit echten Staerken von 300 bis 700 und aus dem Theme geladen, ohne Anfrage bei Google
2. Geladen wird nur, was eine Seite braucht: Je Staerke gibt es einen Teil mit den lateinischen Zeichen und einen mit dem Rest der Schrift (bei IBM Plex Sans die Teile von IBM), den der Browser nur holt, wenn ein Zeichen daraus auf der Seite steht. Bis die Schrift da ist, steht Arial bzw. Roboto in ihren Massen dort, der Text springt nicht
3. Das Vorschaubild zum Teilen zeichnet auch mit den neuen Schriften
4. IBM Plex Sans sind die unveraenderten Dateien von IBM: "Plex" ist in der Lizenz ein reservierter Name, eine zugeschnittene Fassung duerfte nicht so heissen
5. Die Liste der Seitenschriften steht an einer Stelle (functions/font/site-fonts.json) statt an dreien. Der Customizer zeigt sie nach Namen sortiert, "Open Sans" heisst dort wie die Schrift: "Open Sans Condensed". Gespeicherte Werte bleiben gueltig
6. tools/site-fonts.py baut die neuen Schriften aus Quellen mit festem Stand und Pruefsumme; jeder Lauf ergibt dieselben Dateien
7. Der Ordner .venv der Python-Werkzeuge steht in .gitignore und ist von aussen gesperrt (.htaccess, nginx-Beispiel in server/README.md)
8. Tests: tests/site-fonts.test.php (Liste gegen Dateien, fruehere Werte, Rueckfall, Lizenzen, unveraenderte Dateien von IBM), tests/font-faces.test.mjs (je Schrift alle Staerken, Bereiche genau gleich den Zeichen der Dateien, Ersatzschriften, local-families.css)

#### Version 3.80.0:

1. Gruss in der Entwicklerkonsole: Wer auf der Website die Entwicklertools oeffnet, liest in der Konsole Name und Untertitel der Website, einen Gruss und Links zum Quellcode des Themes, zur security.txt, zur Kontaktseite und zur llms.txt - jeden nur, wenn es sein Ziel gibt. Fuenf Stile in der Themefarbe: Terminal (Vorgabe), Glasschild, Banner, Knopf und das Logo der Website. Angemeldete lesen zusaetzlich eine Warnung, keinen Code einzufuegen, den ihnen jemand geschickt hat. Customizer > Globale Optionen > Entwicklerkonsole: an/aus, Stil, eigener Text, Warnung
2. Der Gruss kostet keine Anfrage: Die Angaben stehen vor theme.js, geschrieben wird, wenn der Browser nichts zu tun hat, und nur im obersten Fenster, nicht in eingebetteten Tools. Ob security.txt einen Kontakt hat und welche Seite die Kontaktseite ist, merkt sich jede Website einen halben Tag, statt bei jedem Seitenaufruf die Datenbank zu fragen
3. Uebersetzt in alle Sprachen des Themes
4. Tests: tests/console-greeting.test.mjs (jeder Stil, Prozentzeichen in Texten und Adressen, Zeilenumbrueche, nur im obersten Fenster), tests/console-greeting.test.php (Links nur mit Ziel, auch mit Sprachen, Farben mit 4,5:1, Ausgabe ohne Ausbruch aus dem script-Block)

#### Version 3.79.3:

1. Server-Regeln: Die Apache-Regel gegen offene Git-Ordner greift nur noch, wo es den Ordner wirklich gibt. Sie beantwortete bisher jeden Abruf von /.git auf dem ganzen Server selbst und kam damit eigenen Regeln der Websites zuvor. Nach dem Einspielen install.sh noch einmal starten
2. Server-Regeln: Abrufe versteckter Dateien (/.env, /.git/config) und von Kopien der wp-config.php zaehlen nicht mehr als Seiten
3. Tests: die Apache-Regel an einem echten Apache, die Zaehlung (tests/server-install.test.mjs, tests/crawler-trap.test.php)

#### Version 3.79.2:

1. Server-Regeln: Beim Scharfstellen (install.sh --arm) beginnt die Zaehlung von vorn. fail2ban behielt sonst die Eintraege aus dem Zuschauen und hielt sie fuer gesperrt, ohne je eine Sperre gesetzt zu haben - gerade die auffaelligsten Adressen kamen weiter durch, bis der Eintrag ablief
2. Server-Regeln: install.sh --allow hebt eine laufende Sperre der Adresse gleich auf, nicht erst die naechste
3. Tests: beides (tests/server-install.test.mjs)

#### Version 3.79.1:

1. Server-Regeln: Die Sicherung von Jetpack kommt auch ueber IPv6, die veroeffentlichte Liste nennt aber nur IPv4. Das Netz von Automattic steht jetzt dabei. Nach dem Einspielen install.sh noch einmal starten
2. server/log-report.py sagt es, wenn Adressen noch nicht geladen sind, weil install.sh nach einer Aktualisierung nicht lief
3. KI-Training: Reflectionbot (Reflection AI) steht jetzt auch in der Liste
4. Tests: feste Bereiche und der Hinweis (tests/server-install.test.mjs)

#### Version 3.79.0:

1. robots.txt: Die Crawler der SEO-Werkzeuge Semrush und SE Ranking sind ausgesperrt. Sie lesen die ganze Website fuer Datenbanken, mit denen auch Mitbewerber arbeiten; auf Suchmaschinen hat das keinen Einfluss. Die Namen stehen in functions/theme/seo-crawlers.json. Abschalten: Customizer > Globale Optionen
2. Tests: Beide bleiben draussen, Suchmaschinen und KI-Suchen kommen weiterhin herein (tests/ai-training.test.php)

#### Version 3.78.3:

1. Server-Regeln: Jetpack ist von der Bremse ausgenommen, nach den Adressen, die Automattic veroeffentlicht. Die Sicherung (VaultPress) ruft Tausende Seiten nacheinander ab und waere nach dem Scharfstellen gesperrt worden. Nach dem Einspielen install.sh noch einmal starten
2. server/log-report.py rechnet aus, wen die Bremse im ausgewerteten Zeitraum gesperrt haette, und nennt die Programme beim Namen ("SemrushBot/7", "Chrome 159, Windows") statt mit der abgeschnittenen Kennung
3. Tests: Bremse, Namen und einfache Adresslisten (tests/server-install.test.mjs)

#### Version 3.78.2:

1. Behoben: server/log-report.py brach ab, wenn ein Protokoll nur noch eine tote Verknuepfung ist - unter ISPConfig bei jeder Website ohne aktuelle Zugriffe. Solche Dateien laesst es aus, eine Datei mit zwei Namen zaehlt es einmal
2. Tests: Verknuepfungen (tests/server-install.test.mjs)

#### Version 3.78.1:

1. Behoben: In der robots.txt fehlte das Verbot der Falle in der Gruppe, die WP-Optimize anhaengt. Falle und Vorbehalt kommen jetzt nach allen Plugins
2. server/install.sh: Unter ISPConfig und Plesk lesen die Regeln nur das Protokoll der Website, in der das Theme liegt. Bisher zaehlten auch die anderen Websites des Servers mit; Webmail oder Nextcloud fragen im Hintergrund so oft nach, dass ein Buero hinter einer Adresse gesperrt worden waere. Liest es doch mehrere, sagt es das. Eingetragene Pfade bleiben: einmal mit --log aufrufen
3. Neu: server/log-report.py zeigt, wer mitliest - gepruefte Suchmaschinen, Programme, Browser und solche, die sich nur als Browser ausgeben. Ohne einzelne Adressen
4. server/README.md erklaert die Zahlen von fail2ban-client status
5. Tests: Reihenfolge der robots.txt (tests/crawler-trap.test.php), Protokoll der eigenen Website und Auswertung (tests/server-install.test.mjs)

#### Version 3.78.0:

1. KI-Training ablehnen, Suche und KI-Suche erlauben: Die robots.txt nennt das gemeinsame Zeichen "__usage_ai-training", das Anthropic, Google, Microsoft und OpenAI im Oktober 2026 angekuendigt haben, dazu 31 Crawler mit Namen (functions/theme/ai-training-crawlers.json) und "Content-Signal" fuer das, was erlaubt bleibt. Denselben Vorbehalt tragen jede Seite (<meta> und Kopfzeile nach TDMRep), /.well-known/tdmrep.json und /llms.txt. Abschalten: Customizer > Globale Optionen
2. Falle fuer Programme, die die robots.txt missachten: ein Link auf jeder Seite, den Menschen nicht sehen und den die robots.txt verbietet. Er erscheint zwei Tage, nachdem die robots.txt ihn zum ersten Mal genannt hat, damit kein braver Crawler hineinlaeuft. Das Theme sperrt niemanden und speichert keine Adressen
3. Neuer Ordner server/: Regeln fuer fail2ban, die Falle und Massenabrufe sperren (90 Seiten in einer Minute, 900 in einer Stunde). Suchmaschinen und KI-Suchen sind nach ihren veroeffentlichten Adressen ausgenommen. Das Installationsskript schaut zunaechst nur zu, scharf gestellt wird mit --arm. Anleitung: server/README.md
4. Die .htaccess im Theme sperrt Git-Daten, Tests, Werkzeuge und die Server-Regeln. Bisher lieferte Apache .git/config aus und fuehrte die Tests aus. nginx: server/README.md
5. Tests: Vorbehalt und Erreichbarkeit fuer Suchmaschinen (tests/ai-training.test.php), Falle, Filter und .htaccess (tests/crawler-trap.test.php), Installationsskript (tests/server-install.test.mjs)

#### Version 3.77.0:

1. Hauptmenue: "Fehler & Loesungen", "Ratgeber", "Toolbox" und "Databox" stehen jetzt gemeinsam unter "Hilfe & Tools" (bisher "Wissen"), Toolbox und Databox mit ihrem ganzen Untermenue. Die Mediathek hat wieder ihren eigenen Punkt. Das gespeicherte Menue bleibt unveraendert, von Hand einsortierte Punkte auch. Abschalten und umbenennen: Customizer > Globale Optionen
2. Untermenues klappen nicht mehr ueber der Spalte davor auf. Jede Spalte bestimmt vorab, auf welcher Seite mehr Ebenen nebeneinander passen; die Pfeile zeigen gleich in diese Richtung statt erst beim Darueberfahren. Ist auf keiner Seite Platz, klappt der Eintrag per Klick in der Liste auf, wie bisher schon in rollbaren Menues
3. Behoben: Oeffnete man in einem rollbaren Menue einen zweiten Bereich, rutschte der angeklickte Eintrag weg; mitunter ging der Klick dadurch ins Leere. Er bleibt jetzt stehen, die Liste hat eine feste Breite
4. Tests: was zusammenzieht (tests/catalog-menu.test.php), Wahl der Seite (tests/submenu-side.test.mjs)

#### Version 3.76.2:

1. Behoben: Beginnt ein Beitrag mit einem eingebetteten Video, stand in geteilten Links und in den strukturierten Daten als Beschreibung nur dessen nackte Adresse, bei Kurzbefehlen nur der Titel ein zweites Mal. Die Plugins "OG", Jetpack und "Schema & Structured Data for WP" bekommen dafuer jetzt die Meta-Beschreibung des Themes, in der Mediathek also den Kurztext des Eintrags. Ein eigener Textauszug und ein guter Anfang des Textes bleiben, wie sie sind (functions/theme/share_description.php)
2. Tests: wann die Beschreibung ersetzt wird (tests/share-description.test.php)

#### Version 3.76.1:

1. Mediathek: Videos bei Facebook laufen im Abendprogramm und auf der Plakatwand; vor der Zustimmung steht dort "Facebook" statt der Domain. Sie starten mit einem Druck auf den Player, von selbst liefe er nur ohne Ton. Braucht DJS-Wallstreet-Pro Extensions 1.31.0 und Post-Types 1.35.0
2. Tests: Name des Anbieters (tests/media.test.php)

#### Version 3.76.0:

1. Mediathek, Mehrteiler: Die Laufzeit gilt jetzt fuer alle Teile zusammen, bisher stand dort nur die des ersten. Daneben steht, wie viele es sind ("2 h 16 min, 3 Teile") - im Katalog, in den Vorschlaegen, auf der Seite des Beitrags und im Abendprogramm
2. Abendprogramm: Ein Mehrteiler laeuft mit allen Teilen nacheinander. In der Leiste steht jeder mit seiner Uhrzeit ("Teil 2 von 3"), den Haken "Gesehen" gibt es erst nach dem letzten. Ins Programm kommt er nur, wenn sich alle Teile hier abspielen lassen und ihre Laufzeit bekannt ist
3. Abendprogramm: Nach "Externe Inhalte erlauben" laeuft das erste Video sofort. Bisher lud die Seite neu, und danach liess der Browser es nicht von selbst starten
4. "1 h 22 min" und "3 Teile" brechen nicht mehr zwischen Zahl und Einheit um
5. Braucht DJS-Wallstreet-Pro Post-Types 1.34.0 und Extensions 1.30.0; ohne sie bleibt es bei der Laufzeit des ersten Teils und beim Neuladen
6. Tests: Laufzeit und Teile (tests/media.test.php), Reihenfolge der Teile im Programm (tests/media-tools.test.mjs)

#### Version 3.75.0:

1. Mediathek, Abendprogramm: Es laesst sich jetzt starten. "Jetzt starten" unter jedem Tag oeffnet eine Leinwand, auf der das Programm der Reihe nach laeuft: das laufende Video, darunter der Abend als Leiste mit Uhrzeiten, dazu Zurueck, Weiter, Vollbild und Beenden
2. Bei YouTube geht es von selbst weiter: Nach einem Video steht zehn Sekunden lang das naechste angekuendigt, "Anhalten" haelt es auf. Bricht die Wiedergabe ab, versucht es die Leinwand einmal an derselben Stelle neu; ein gesperrtes Video ueberspringt sie mit einem Hinweis. ZDF, 3sat, ARTE und ARD melden nicht, wann ein Video zu Ende ist; dort fragt die Leinwand nach dessen Laufzeit, ob es weitergehen soll
3. Die Uhrzeiten rechnen ab dem Augenblick, in dem jemand startet, und bei YouTube nach dem Stand des Videos. Was bis zum Ende lief, bekommt den Haken "Gesehen"
4. Der Stand bleibt im Tab: Neu laden, die Zustimmung zu externen Inhalten oder ein Blick auf die Seite eines Videos werfen niemanden mehr aus dem Programm. Starten allein gilt nicht als Zustimmung
5. Ins Programm kommt nur noch, was sich hier abspielen laesst; bisher standen dort auch Videos ohne Player. Der Beginn ist mit 20:15 vorbelegt, spaeter am Abend mit den naechsten vollen fuenf Minuten
6. Vor der Einwilligung nennt der Player ZDF, 3sat, ARTE und ARD beim Namen statt mit ihrer Domain
7. Braucht DJS-Wallstreet-Pro Post-Types 1.33.0 fuer die Player der Sender (vorher laufen nur Videos von YouTube) und Extensions 1.29.0, damit die Laufzeiten bald vollstaendig sind: Ohne Laufzeit kommt ein Video nicht ins Programm
8. Behoben: Bereiche mit "&" im Namen standen in den Vorschlaegen der Suche und im Abendprogramm als "&amp;" - bei Fehler & Loesungen, Ratgebern und in der Mediathek
9. Behoben: Das Symbol fuer die Auswahl in Feldern fuer Uhrzeit und Datum zeigte mit der Tastatur keinen Fokusrahmen
10. Tests: was ins Programm kommt, Namen der Anbieter (tests/media.test.php), Uhrzeiten, Meldungen des Players und gemerkter Stand (tests/media-tools.test.mjs). tests/shadowed-functions.test.mjs erkennt jetzt auch Parameter, die eine Funktion verdecken

#### Version 3.74.0:

1. Mediathek, Zitate: Die Themen, in denen sie liegen ("SFX", "TV", "Ausschnitt"), sagen nur, woher die Dateien kamen. Besucher sehen dafuer jetzt ein gemeinsames Thema "Zitate": unter "Weitere Sammlungen", auf der Seite eines Zitats, in den Vorschlaegen der Suche, in den Schlagwoertern und in der llms.txt. An den Themen in der Verwaltung aendert sich nichts
2. Die Zitate haben eine eigene Seite (/mediathek/?area=zitate) mit Suche, Wahl des Films und "Ueberrasch mich"; die Ueberschrift der Tafel fuehrt dorthin wie bei den anderen Sammlungen. Die frueheren Adressen (?area=sfx, ?area=tv, ?area=ausschnitt) zeigen sie ebenfalls und nennen Suchmaschinen die neue
3. Behoben: Die Beschreibung einer Themenseite zaehlte auch Eintraege auf, die dort nicht stehen ("Tiere" bei den Sendungen nannte Geraeusche)
4. Technisch: DJS_Catalog_Pages kennt "shown" (ein Eintrag, wie ihn die Website zeigt) und "moved" (wohin ein frueherer Bereich fuehrt)
5. Tests: gemeinsames Thema, fruehere Adressen, Beschreibung eines Themas (tests/media.test.php)

#### Version 3.73.1:

1. Mediathek, Sammlungen: Teilt ein Thema der Geraeusche oder eine Gruppe der Filmtipps ihren Namen mit Sendungen ("Tiere"), hat sie jetzt trotzdem ihre eigene Seite (/mediathek/geraeusche/?area=tiere). Bisher fehlte dort der Link, und "Thema" auf der Seite eines Geraeuschs fuehrte zu den Sendungen
2. Behoben: Filmtipps, Musik und Eigene Videos beschrieben sich fuer Suchmaschinen als "Archiv: Mediathek - 0 Eintraege". Ohne Einleitung nennen sie jetzt ihre neuesten Eintraege
3. Aufnahmen unter einer halben Sekunde ("What", "Ni!") zeigen "< 1 s" statt gar keiner Laenge
4. Kisten: Hat die Nachbarkiste einen Namen in zwei Zeilen, bleibt die Front unten; vorher stand darunter ein leerer Streifen
5. "10 Sets" bricht nicht mehr zwischen Zahl und Wort um. Gibt es nur eine Gruppe Filmtipps, fuehrt ihr Name nicht mehr auf dieselbe Seite
6. Tests: Thema innerhalb einer Unterseite, Titel, Adresse und Beschreibung der Uebersichten, kurze Aufnahmen (tests/media.test.php)

#### Version 3.73.0:

1. Mediathek, Sammlungen: Jede Kiste mit Playlists hat jetzt ihre eigene Seite, erreichbar ueber ihren Namen. "Beats 4 Critical Mass" zeigt dort alle 25 Playlists, jede mit ihrer Huelle; Antippen legt sie auf den Plattenteller. Die Karte davor fuellt die Reihen auf, darunter stehen die anderen Sammlungen. Gruppen der Filmtipps und Themen der Geraeusche haben dasselbe
2. Die Wege fuehren zur Sammlung: "Thema" und "Alles zu ..." auf der Seite einer Playlist fuehrten bisher zum ganzen Regal "Mit dem Rad". In den Brotkruemeln fehlte die Sammlung, auf ihrer Seite die Art (jetzt Mediathek > Musik > Beats 4 Critical Mass > Vol. 7)
3. Behoben: "Merken" und "Gesehen" taten seit 3.70.0 nichts. Eine Variable verdeckte die Funktion, die den Stand liest, und jeder Klick brach ab
4. Merken geht bei jeder Art, auch bei Playlists, eigenen Videos und Geraeuschen. Gemerktes traegt in der Uebersicht ein gelbes Band, Gesehenes einen Haken. "Gemerkt" ueber jeder Uebersicht zeigt nur das, ohne Luecken und mit eigener Adresse (?keep=1), die Leiste der Arten nennt die Zahl. Alles bleibt im Browser
5. Zitate aus Film und Fernsehen: Suche nach Zitat oder Film, Wahl des Films mit Anzahl, "Ueberrasch mich", eine Anzeige mit dem laufenden Zitat und "Stopp". Es stehen 24 auf einmal da (am Telefon 12), die uebrigen auf Wunsch; die Seite war dort vorher rund 47000 px lang. Suche und Film stehen in der Adresse. Fehlt bei einem Zitat der Film, sieht das nur, wer es bearbeiten darf
6. Am Telefon stehen Geraeusche und Zitate zu zweit nebeneinander; Sprungmarken fuehren zu den Themen
7. Kisten: Der Rand der aufgelegten Platte schaut nicht mehr unter dem Brett hervor, und von ihrer Nachbarin bleibt genug zum Antippen (WCAG 2.2, 24 px)
8. Druck: Sammlungen als Liste ihrer Titel, Zitate ohne grosse Abstaende
9. Neue Tests: tests/shadowed-functions.test.mjs findet verdeckte Funktionen wie in Punkt 3, tests/plugin-functions.test.php gleiche Funktionsnamen in Theme und Plugins (das braeche die ganze Website ab). Erweitert: tests/media.test.php (Sammlungen, Schluessel, Filme der Zitate), tests/media-tools.test.mjs (Gemerktes zaehlen, volle Reihen, Zitate)

#### Version 3.72.0:

1. Mediathek: Der Spenden-Abschnitt (Customizer > Globale Optionen > Unterstuetzung) steht jetzt auch hier, in der Uebersicht und unter jedem Eintrag. Voreingestellt bei Musik und eigenen Videos, weil Sendungen, Filmtipps und Zitate anderen gehoeren; neue Auswahl "In der Mediathek" (nicht, Musik und eigene Videos, ueberall)
2. Der Satz passt zur Art ("Gefaellt dir meine Musik? ...") statt nach gesparter Zeit durch ein Tool zu fragen. Fuer die Musik gibt es ein eigenes Textfeld; ist es leer, gilt der allgemeine Text und danach der Satz des Themes
3. Musik: Am Plattenteller fuehrt "Danke sagen" zum Abschnitt, der sonst unter allen Kisten steht (am Handy nach rund 3000 px)
4. Geaendert: Der Schalter "Unter jedem einzelnen Beitrag zeigen" gilt nicht mehr fuer Eintraege der Mediathek, dafuer ist die neue Auswahl da
5. Neuer Test tests/support.test.php: Stellen, Texte, Sprungmarke

#### Version 3.71.1:

1. Behoben, "Passt dazu" bei Sendungen: Ein langer Sendername ("Naturgewalten", "Dokumentationen") schob die Laufzeit ueber den rechten Rand der Huelle, am Telefon bis zu 63 px, auf breiten Bildschirmen bis zu 30 px. Jetzt bricht er um; passt sein laengstes Wort nicht neben die Laufzeit, steht sie in der Zeile darunter
2. Behoben, Huellen ohne Laufzeit: Der Sender stand 14 px hoeher als auf den Huellen daneben
3. Tests: Fuss der Huellen (tests/media.test.php)

#### Version 3.71.0:

1. Mediathek, "Passt dazu" auf den Seiten einzelner Eintraege: Statt fuer alles derselben leeren Farbkarten steht dort jetzt der Gegenstand der Art. Musik zeigt Huellen, aus denen die Platte schaut (beim Zeigen kommt sie ein Stueck heraus), Filmtipps die Plakate der Wand in der Farbe ihrer Gruppe, eigene Videos ein Stueck Filmstreifen mit Standbildern, Sendungen die Huellen des Regals mit Laufzeit und Sender. Geraeusche behalten ihre Tasten
2. Die Reihen sind bei jeder Breite voll: sechs, vier, drei, zwei oder ein Eintrag, je nachdem, wie viele es gibt, nie eine Luecke am Ende. Fehlt es im selben Thema, fuellen andere Eintraege derselben Art auf
3. Der Knopf darunter traegt das Symbol der Art und nennt das Thema in Anfuehrungszeichen ("Alles zu „Mit dem Rad“"). Unter eigenen Videos und Geraeuschen fuehrt er auf die Seite ihrer Art; bei Videos landete er bisher bei den Sendungen desselben Themas
4. Behoben, Eigene Videos in WebKit (Safari): Ueber jedem Bild des Filmstreifens stand eine leere Flaeche von 108 bis 167 px, weil die eigene Hoehe des Videos bei der Zeile mitzaehlte
5. Safari trennt kurze Woerter nicht mehr ("Beu-te"): Vor und nach dem Trennstrich stehen auch dort mindestens vier Zeichen
6. Tests: Auswahl und volle Reihen von "Passt dazu", Spalten je Anzahl, Standbild ausserhalb der Zeilenhoehe, Trenngrenze fuer Safari (tests/media.test.php)

#### Version 3.70.2:

1. Mediathek, Seite einer Playlist: Der Player von Spotify ist deutlich hoeher, drei Viertel des Bildschirms, hoechstens 704 px. Bisher waren es 312 px bei 1440 px Breite und 141 px auf dem Handy, dort blieb von der Titelliste nichts uebrig
2. Behoben, Beitraege: WordPress haelt Einbettungen von Spotify fuer Videos in 21:9, das Theme uebernahm das. Jetzt gilt ueberall die Hoehe, die Spotify mitgibt (352 px mit Titelliste)
3. Tests: Einbettungen von Spotify (tests/list-embed.test.php)

#### Version 3.70.1:

1. Behoben, Musik: In Kisten mit vielen Platten war nur ein Teil zu sehen, bei "Beats 4 Critical Mass" 12 von 23. Der Rest lag in einer seitlich scrollenden Reihe, deren Leiste die Front der Kiste verdeckte, und das Mausrad bewegte sie nicht. Jetzt waechst jede Kiste mit ihren Platten (bei 1440 px stehen alle 23 in einer Reihe); was nicht nebeneinander passt, steht auf einem weiteren Brett dahinter. Seitlich scrollt nichts mehr
2. Player von YouTube und Spotify: Wer externen Inhalten zugestimmt hat, bekommt sie gleich, ohne den Knopf "Abspielen" - auf der Seite und sobald eine Platte, ein Filmtipp oder ein Video gewaehlt ist. Spielen laesst sie erst ihr eigener Knopf; der Player, an dem zugestimmt wurde, spielt nach dem Neuladen wie bisher gleich. Ohne Einwilligung bleibt alles beim Knopfdruck
3. Behoben, Eigene Videos: Ein Video des eigenen Kanals, das schon lief, stand nach dem Wechsel auf ein anderes und zurueck als leere schwarze Flaeche da. Jetzt kommt sein Platz mit Knopf zurueck, nach der Einwilligung gleich der Player
4. Behoben, Musik: Platten, die nicht zur Reihe ihrer Kiste gehoeren, behalten ihren Titel auf dem Ruecken. "Lounge 4 Biking Special Vol.1" hiess dort wie "Vol. 1", "Neelix - Mayday 2018" nur "2018"; jetzt "Special 1" und der ganze Titel. Eine Nummer wird nur noch zum Namen, wenn der Titel ohne sie der Name der Kiste oder der einer anderen Platte darin ist
5. Plakate, Gruppenkarten und Tasten: Der Browser trennt nur noch lange Woerter, nicht jedes, mit dem er eine Zeile fuellen koennte ("AF-TER", "Ben-jamin", "AL-WAYS"). Auf Plakaten ab 12 Zeichen, genau ab da rechnet das Theme die Schrift kleiner (DJS_MEDIA_POSTER_SPLIT). Chrome, Edge und Firefox; Safari trennt wie bisher
6. Tests: Kisten brechen um statt zu scrollen, Namen der Platten in und ausserhalb einer Reihe, Trenngrenze der Plakate wie in der Schriftberechnung (tests/media.test.php)

#### Version 3.70.0:

1. Mediathek in fuenf Arten (mit DJS-Wallstreet-Pro Post-Types 1.31.0): Sendungen, Filmtipps, Eigene Videos, Musik und Geraeusche, jede mit eigener Seite unter der Uebersicht. Oben steht eine Leiste der Arten mit Zahl und Art des Inhalts ("21 Tipps", "20 Playlists, 2 Sets"); am Telefon alle fuenf in einer Reihe, Symbol ueber dem Namen. Eine Website mit nur einer Art zeigt keine Leiste und keinen leeren Kopf
2. Filmtipps als Plakatwand: Gruppen nach Unterthemen, jede beginnt mit einer Trennkarte. Deren Breite rechnet das Theme fuer 8, 6, 4, 3 und 2 Spalten so aus, dass jede Reihe voll ist; die Wand waehlt die Spaltenzahl nach ihrer Breite. Die Schrift jedes Plakats waechst mit ihm, das laengste Wort passt in die Breite. Antippen oeffnet darunter ein Feld ueber die ganze Reihe mit Text und Trailer; Escape oder "Schliessen" fuehren zum Plakat zurueck
3. Eigene Videos: das gewaehlte auf einer Leinwand, daneben Ort, Thema, Laufzeit und wann es aufgenommen wurde, darunter alle als Filmstreifen mit Standbild. Eigene Dateien laufen gleich, Videos des eigenen Kanals erst nach der Einwilligung. Gibt es mehr als einen Ort: "Neueste zuerst" oder "Nach Ort"
4. Musik als Plattenteller: oben die aufgelegte Platte mit Huelle, darunter je Thema ein Regal mit Kisten, darin die Playlists als Ruecken ("Vol. 3", Jahr oder Name). Groesste Regale und Kisten zuerst, die letzte Reihe fuellt die Breite. Eigene Mixe spielen gleich, Playlists von Spotify erst auf Knopfdruck. Playlists anderer Websites des Netzwerks nennen ihre Herkunft
5. Geraeusche: lange Aufnahmen (ab fuenf Minuten) bekommen eine doppelt breite Taste, die Tasten fuellen jede Reihe. Zitate stehen auf einem eigenen Brett "Film und Fernsehen", jedes mit seinem Film, nur zum Anhoeren - auch der Player auf der Seite eines Zitats bietet kein Herunterladen an. Fehlt der Film, sehen das nur Redakteure
6. Player von YouTube und Spotify laden erst auf Knopfdruck und, wenn DJS-Wallstreet-Pro Extensions nach Fremdinhalten fragt, erst nach der Einwilligung. Danach laedt die Seite neu und der gewaehlte Trailer, die Playlist oder das Video startet gleich. Den Stand der Einwilligung liest das Theme ueber die Extensions, selbst liest es keine Cookies
7. Plakate, Filmstreifen, Platten und das Brett der Zitate bleiben in jedem Farbschema dunkle Gegenstaende wie das Regal; Leiste und Detailfeld nehmen die Farben des Schemas. Drucken: alles als Liste in zwei Spalten, ohne Player
8. Sendungen: Regal, Abendprogramm und Katalog zeigen nur noch Sendungen. In der Suche im Header tragen Treffer der anderen Arten deren Symbol
9. Neue Texte auf Deutsch
10. Tests: Reihen der Plakatwand bei jeder Spaltenzahl, Gruppen, Schrift der Plakate, Regale, Kisten und Platten, Arten mit und ohne Plugin (tests/media.test.php)

#### Version 3.69.2:

1. Behoben, Drucken: Am Ende kam eine leere Seite, wenn der Inhalt die vorletzte gerade fuellte
2. Behoben, Ratgeber, Laufzettel: In Befehlen, die nicht in eine Zeile passen, stand am Umbruch ein Trennstrich, der nicht dazugehoert. Das gilt jetzt fuer jeden Befehl, auch in Listen
3. Der Laufzettel zeigt mit DJS-Wallstreet-Pro Post-Types 1.30.1 den ganzen Text jedes Schritts

#### Version 3.69.1:

1. Ratgeber, Strecke: Die Seitenspalte mit Stand, Merkzettel und Hilfe bleibt neben den Schritten stehen, auch wenn ein Tool aufgeklappt ist. In 3.69.0 rueckte sie solange darunter. Das Tool fuellt den Kasten neben ihr (bei 1920 px 1060 statt frueher 768 px)
2. Ratgeber, Laufzettel: ohne Tools, auf Papier nuetzen sie nichts. Die Felder zum Eintragen stehen unter dem Text statt daneben, er nutzt damit in jedem Schritt die ganze Breite

#### Version 3.69.0:

1. Menue im Header: "Fehler & Loesungen", "Ratgeber" und "Mediathek" stehen unter einem gemeinsamen Punkt "Wissen", sobald mindestens zwei davon in der obersten Ebene des Hauptmenues sind. Das spart Platz, das Menue klappt seltener hinter den Menue-Button. Das gespeicherte Menue bleibt unveraendert, von Hand einsortierte Punkte auch. Abschalten und umbenennen: Customizer > Globale Optionen
2. Befehle: Der Knopf "Kopieren" ist ein Symbol rechts in der ersten Zeile, der leere Streifen ueber dem Befehl entfaellt. Nach dem Kopieren zeigt er gruen einen Haken. Vorleseprogramme nennen ihn weiter beim Namen, am Zeiger steht er als Hinweis. Lange Zeilen scrollen neben dem Knopf, nicht darunter durch
3. Ratgeber: Ein aufgeklapptes Tool nutzt die ganze Breite des Kastens. Auf der Strecke rueckt die Seitenspalte dafuer unter die Schritte, solange es offen ist (660 -> 990 px), an der Werkbank entfaellt die Obergrenze von 768 px. Der Knopf bleibt beim Auf- und Zuklappen, wo er ist
4. Behoben, angemeldet mit WordPress-Toolbar: "0 von 4 Schritten erledigt" lag beim Scrollen halb unter dem Header, Sprungziele ebenso. --sticky-offset ist jetzt, was oben wirklich verdeckt bleibt: fester Header samt Toolbar, ohne festen Header nur die Toolbar
5. Behoben: Sprungziele in Inhalten und Ratgebern landeten doppelt so weit unter dem Header wie gedacht (scroll-padding und scroll-margin zaehlten beide)
6. Behoben, "Fehler & Loesungen", Ratgeber und Mediathek: Das Stylesheet des Themes stand dort vor denen der Plugins, und deren Regeln galten. Sichtbar am Cookie-Knopf, der auf Telefon und Tablet so hoch war wie das Fenster und den Text verdeckte
7. Neue Texte in zwoelf Sprachen
8. Tests: tests/catalog-menu.test.php, Reihenfolge der Stylesheets (tests/solutions.test.php), Header mit Toolbar (tests/forced-reflow.test.mjs)

#### Version 3.68.1:

1. Behoben, Ratgeber: Bilder und Galerien in den Schritten klebten am Text darueber. Eine Regel von WordPress fuer <figure> hob den Abstand auf; fuer den uebrigen Inhalt war das schon behoben, die Abschnitte eines Ratgebers fehlten. Am Ende eines Schritts bleibt kein doppelter Abstand mehr
2. Behoben, in allen Inhalten: Auch Galerien in der alten Form (vor WordPress 5.9) haben wieder den Abstand des Themes zum Text darueber und darunter

#### Version 3.68.0:

1. "Fehler & Loesungen", Seite eines Eintrags: Aufbau ohne Seitenspalte und ohne leere Kaesten. Oben stehen je zwei gleich hohe Felder nebeneinander: die Meldung als Fenster mit dem Fehlercode in der Titelzeile, die kurze Loesung, die Ursache und die Eckdaten. Darunter in voller Breite die Schritte, "Worauf achten?", die Herkunft, passende Tools und der Weg zur Hilfe. Was ein Eintrag nicht hat, hinterlaesst keine Luecke
2. Der Fehlercode steht nur noch einmal da, ein Beitragsbild neben den Schritten statt ueber der Seitenspalte
3. "Mehr zu ..." unter Fehlern und Ratgebern: bis zu vier Karten nebeneinander statt einer langen Liste. Auch ein Klick auf gedaempfte Angaben oeffnet den Eintrag
4. Jetpacks "Aehnliche Beitraege" fehlen bei Fehlern, Ratgebern und Videos, wenn die Seite darunter selbst weitere Eintraege nennt: Dieselben standen zweimal da. Ohne eigene Liste bleiben sie
5. Anfuehrungszeichen in kurzer Loesung, Ursache, Hinweis und Quelle sind typografisch wie im Inhalt. Die Meldung bleibt woertlich
6. Behoben, in allen Inhalten: kein Trennstrich mehr mitten in einem Befehl (cpuUni-formity...)
7. Behoben, Ratgeber: Der Text stand ohne Abstand am Beitragsbild - eine Regel von WordPress fuer <figure> hob ihn auf
8. Befehle, die nicht in die Breite passen, lassen sich mit der Tastatur scrollen
9. Neue Texte in zwoelf Sprachen
10. Tests: Felder, Quelle und fehlende Angaben (tests/solutions.test.php), Jetpack-Block (tests/related-headline.test.php)

#### Version 3.67.0:

1. Die Uebersichten von "Fehler & Loesungen" und "Ratgeber" sind aufgebaut wie die Toolbox: alle Karten auf einer gemeinsamen Flaeche, in einer Reihe gleich hoch, im gewaehlten Kachelstil (Customizer > Theme-Stil). Bisher standen die Karten einzeln mit Luecken darunter und daneben
2. Verzeichnisse mit wenigen Karten fuellen ihre Reihen (.card-grid--fill): Bleiben fuer die letzte eine oder zwei, teilen sie sich die ganze Breite, aus 3 + 1 wird 2 + 2. Kachelstile mit eigenem Raster haben dafuer eigene Regeln
3. "Fehler & Loesungen": Vor dem Titel steht der Fehlercode. Auch die laengste Karte zeigt neben kurzen nur drei Eintraege und den Weg zu allen; kurze Karten zeigen dafuer die kurze Loesung, mit nur einem Eintrag auch, woran man den Fehler erkennt. Filter djs_solution_card_limit: Vorgabe jetzt 4 statt 8
4. "Ratgeber": Die Karten sind gebaut wie die eines Tools, mit Farbfeld, Bereich, Schritten und Angaben
5. Das Raster der Bereichskarten gibt es einmal (template-parts/tool/area-grid.php); am Aussehen der Toolbox aendert sich nichts. djs_solution_columns() und djs_solution_column_heights() entfallen
6. Der Hinweis auf die gemeinsame Uebersicht der Hauptseite steht auf einer eigenen Flaeche wie der unter der Toolbox
7. Neue Texte in zwoelf Sprachen
8. Tests: Systeme als Bereiche (tests/solutions.test.php), Eintraege, Kennung und Kurztexte in jedem Kachelstil (tests/tile-style.test.php)

#### Version 3.66.1:

1. "Fehler & Loesungen", Ansicht "Suchfeld": Die Karten der Systeme nutzen die ganze Breite. Mit wenigen Systemen, darunter einem mit vielen Eintraegen, blieb rechts ein Drittel leer (live an drei Websites, 376 px): Der Spaltensatz des Browsers fuellt nur so viele Spalten, wie die hoechste Karte erzwingt, WebKit liess in solchen Faellen alles in einer. Die Verteilung rechnet jetzt das Theme (djs_solution_columns: Reihenfolge bleibt, hoechste Spalte so niedrig wie moeglich, keine leer), angeordnet wird mit Grid nach der Breite des Platzes. Ein oder zwei Systeme teilen sich die ganze Breite
2. tests/solutions.test.php rechnet 200 Verteilungen nach

#### Version 3.66.0:

1. Neuer Bereich "Mediathek" (Inhaltstyp aus DJS-Wallstreet-Pro Post-Types 1.30.0): vorgestellte Videos und Tonaufnahmen, auf Wunsch ueber alle Seiten eines Netzwerks. Das Theme gestaltet Uebersicht und Eintrag (functions/theme/media.php, template-parts/media/, media.css und media.js nur dort geladen); ohne das Plugin oder mit einer aelteren Version bleibt alles, wie es ist
2. Uebersicht mit drei Ansichten: "Regal" (ein Brett je Thema, jedes Video ein Ruecken - je dicker, desto laenger; antippen zeigt seine Huelle darunter), "Abendprogramm" (Videos, die zusammen in die verfuegbare Zeit passen, jeden Tag ein anderer Vorschlag, dazu die naechsten zwei Tage) und "Katalog" (Suche, Laufzeit als Saeulen zum Antippen, Thema, Sender, Reihenfolge; die Auswahl steht in der Adresse). Die Vorgabe legt die Einstellung des Plugins fest, der Canonical nennt keine Ansicht. Aufnahmen haben eine eigene Seite mit Wellenform, mehrere laufen zugleich
3. Farbe heisst Sender oder Reihe, der Kreis die Laufzeit (einmal herum ist eine Stunde). Vorschaubilder der Anbieter gibt es nicht, der Player laedt wie bisher erst nach der Einwilligung. Neben dem Player stehen Laufzeit, Sender, Thema und Frist, darunter passende Videos
4. Videos, die es nicht mehr gibt, verlassen Regal, Programm und Katalog: Im Regal bleibt eine Luecke mit ihrer Zahl, der Katalog nennt sie auf Wunsch, ihre Seiten sagen es und schlagen andere vor
5. "Merken" und "Gesehen" bleiben im Browser des Besuchers (localStorage), geschrieben erst beim ersten Mal, und gelten in jeder Sprache
6. Eintraege stehen in den Vorschlaegen der Header-Suche, in den Suchergebnissen, in /llms.txt, im Vorschaubild, in Brotkruemeln, Menue-Markierung und Druckansicht. Ohne JavaScript fuehrt jeder Ruecken zur Seite seines Videos, der Katalog filtert nach Thema
7. DJS_Catalog_Pages kennt jetzt Verzeichnisse mit einer weiteren Seite (Aufnahmen) und mit Eintraegen, die nicht in der Uebersicht stehen; die Frage, ob es ueberhaupt Eintraege gibt, liest nicht mehr alle
8. Teile, die nur das Skript bedienen kann (data-script-only), fehlen ohne JavaScript jetzt auch dort, wo ein nachgeladenes Stylesheet ihre Anordnung bestimmt. Druckansicht: Der Hinweis auf ein verschwundenes Video wird gedruckt, die Einbettung selbst weiterhin nicht
9. Alle neuen Texte in zwoelf Sprachen
10. Tests: tests/media.test.php (Ansichten, Angaben, alles maskiert, Bretter, Saeulen, Daten fuer das Skript), tests/media-tools.test.mjs (Gemerktes, beschaedigter Speicher, Programm an 200 Tagen, Suche, Filter, nichts wird gesendet)

#### Version 3.65.0:

1. Neuer Bereich "Ratgeber" (Inhaltstyp aus DJS-Wallstreet-Pro Post-Types 1.29.0): Anleitungen zum Abhaken, auf Wunsch ueber alle Seiten eines Netzwerks. Geschrieben wird ein Ratgeber wie ein Beitrag, jede Zwischenueberschrift ist ein Schritt. Das Theme gestaltet Uebersicht und Ratgeber (functions/theme/guides.php, template-parts/guide/, guides.css und guides.js nur dort geladen); ohne das Plugin oder mit einer aelteren Version bleibt alles, wie es ist
2. Drei Ansichten: "Strecke" (alle Schritte an einer Linie), "Werkbank" (immer ein Schritt, gross, mit Pfeiltasten und breiten Knoepfen) und "Laufzettel" (ein Blatt zum Ausdrucken mit Kaestchen, Feldern und QR-Code zurueck zur Seite). Die Vorgabe legt die Einstellung des Plugins fest, Besucher wechseln mit ?view=; Strecke und Werkbank wechseln ohne neu zu laden, der Canonical nennt keine Ansicht
3. Tools der Toolbox klappen beim Schritt auf; die Einbettung laedt erst dann. Werte zum Notieren sammelt der Merkzettel neben den Schritten, der Laufzettel druckt sie mit
4. Haken und Werte bleiben im Browser des Besuchers (localStorage), geschrieben erst beim ersten Haken. Sie gelten in jeder Sprache. Die Uebersicht zeigt angefangene Ratgeber derselben Domain unter "Weitermachen" und je Schritt einen Punkt
5. QR-Codes rechnet das Theme selbst (functions/theme/class-qr-code.php, Byte-Modus, Stufe M, alle 40 Versionen, SVG) - kein fremder Dienst erfaehrt, wer was druckt
6. Ratgeber stehen in den Vorschlaegen der Header-Suche, in den Suchergebnissen, in /llms.txt, im Vorschaubild, in Brotkruemeln, Menue-Markierung und in den strukturierten Daten (HowTo). Ohne JavaScript bleiben alle Schritte, die Links zu den Tools und der Laufzettel
7. Was "Fehler & Loesungen" und "Ratgeber" gemeinsam haben, gibt es einmal: DJS_Catalog_Pages (Bereiche, Titel, Canonical, Brotkruemel, Vorschlaege, Sitemap, llms.txt), template-parts/catalog/, catalog.css, copy-code.js. Suche, Menue, Vorschaubild und Beschreibung fragen djs_catalogs() statt einen Bereich beim Namen zu nennen. Am Aussehen von "Fehler & Loesungen" aendert sich nichts
8. "Nach oben" liegt im HTML jetzt im Seitenfuss: Ausserhalb gehoerte der Link zu keinem Bereich der Seite (axe "region"). Aussehen und Platz unveraendert
9. Alle neuen Texte in zwoelf Sprachen
10. Tests: tests/guides.test.php (Ansichten, Schritte, Ebenen der Ueberschriften, alles maskiert, Passwort, Listen), tests/guide-state.test.mjs (Haken, Werte, beschaedigter Speicher, nichts geht ins Netz), tests/qr-code.test.php (gleich mit einer anderen Umsetzung)

#### Version 3.64.1:

1. Eingebettete Tools (<Tool>/embed/) zeigen die im Editor gewaehlten Farben, Schriftgroessen und Abstaende wie auf der Seite des Tools. WordPress meldet die Werte dazu (global-styles) bei Themes ohne Block-Vorlagen seit 6.9 erst in wp_footer an, den die Einbettung bewusst nicht aufruft; die Klassen liefen ins Leere, farbig markierter Text erschien schwarz und war im dunklen Schema kaum zu lesen (z. B. "M503" in "Extruder kalibrieren"). Die Einbettung meldet sie jetzt selbst an, genau einmal und vor den Stilen des Themes. Verglichen an fuenf Tools in beiden Schemata, jedes Element: nur die markierten Stellen aendern sich
2. tests/tool-embed.test.php prueft die Anmeldung und ihre Reihenfolge

#### Version 3.64.0:

1. Neuer Bereich "Fehler & Loesungen" (Inhaltstyp aus DJS-Wallstreet-Pro Post-Types 1.28.0): eine Fehlermeldung, ihre Ursache und der Weg zur Behebung, auf Wunsch ueber alle Seiten eines Netzwerks. Das Theme gestaltet Uebersicht und Eintrag (functions/theme/solutions.php, template-parts/solution/, solutions.css und solutions.js nur dort geladen); ohne das Plugin oder mit einer aelteren Version bleibt alles, wie es ist
2. Uebersicht mit zwei Ansichten, vom Server gerendert: "Suchfeld" (Vorgabe: Meldung einfuegen, der passende Eintrag steht oben, darunter alle Eintraege nach System) und "Ereignisprotokoll" (links die Liste, rechts Ursache und kurze Loesung, Filter nach System und Wort; am Telefon klappt die Vorschau unter der Zeile auf). Die Einstellung des Plugins legt die Vorgabe fest, Besucher wechseln mit ?view=; der Canonical nennt keine Ansicht. Ohne JavaScript bleiben Listen und Systeme bedienbar
3. Die Suche laeuft im Browser, die eingefuegte Meldung wird nicht uebertragen - sie nennt oft Rechner und Benutzer. Ein Fehlercode im Text schlaegt alles andere (0x709 findet 0x00000709, "Ereignis-ID: 4012" findet "Ereignis 4012"), sonst zaehlt der Anteil passender Woerter. Gibt es keinen Eintrag, aber einen bekannten Code, fuehrt ein Treffer zum Nachschlage-Tool der Toolbox
4. Eintrag: Fehlercode, Meldung, kurze Loesung, Ursache, Schritte, "Worauf achten?", daneben Eckdaten (System, Dienst, Stand, Herkunft), passende Tools und der Weg zur Hilfe, darunter weitere Eintraege zum System. Befehlsbloecke haben einen Knopf "Kopieren". Mit Passwort bleiben alle Angaben verborgen
5. Eintraege stehen in den Vorschlaegen der Header-Suche (nach Titel, Meldung und Fehlercode; ein genauer Code steht oben), in den Suchergebnissen mit ihrer Karte, in /llms.txt, im Vorschaubild fuer soziale Netzwerke (System und Code ueber dem Titel), in Brotkruemeln, Menue-Markierung und Druckansicht
6. Alle neuen Texte in zwoelf Sprachen; russische und tuerkische Uebersetzung mit Regel fuer die Mehrzahl (fehlte)
7. Tests: tests/solution-search.test.mjs (Codes, Meldungen, kein falscher Treffer, nichts geht ins Netz), tests/solutions.test.php (Felder maskiert, Passwort, Befehle, Ansichten, Systeme, Canonical, Daten des Suchfelds)

#### Version 3.63.14:

1. Startseite: Die Bilder des ersten Abschnitts, der etwas zeigt, laden sofort (hoechstens so viele, wie WordPress Inhaltsbilder sofort laedt, wp_omit_loading_attr_threshold, Vorgabe 3), das erste mit fetchpriority="high". Vorher hatte jedes Kartenbild loading="lazy": Mobil steht das erste Beitragsbild unter dem Slider im ersten Bildschirm und war bei PageSpeed das groesste Element (LCP 3,9 s, davon 1,3 s Verzoegerung; "LCP-Ressourcen sollten nicht loading=lazy verwenden", "fetchpriority=high sollte angewendet werden"). Live nachgestellt (412 px, langsames 4G, CPU 4-fach): Anfrage des Bildes ab 1,7 - 1,9 s statt 3,6 - 3,9 s, fertig nach 3,3 - 3,6 s statt 5,7 - 5,9 s. Ein abgeschalteter Abschnitt zaehlt nicht; hat der erste Abschnitt keine Bilder, laden die weiter unten wie bisher lazy
2. fetchpriority="high" bekommt je Seite genau ein Bild: das erste, das danach fragt (djs_lead_priority, jetzt in functions/theme/image_priority.php) - Seitenbanner, erstes Slide des eigenen Sliders, Beitragsbild oben, erstes Bild der Startseite; das erste Bild einer Blogliste ebenso, wenn kein Banner darueber steht. WordPress' eigenes Merkzeichen setzt schon ein grosses Logo mit "auto" zurueck, darauf verlaesst sich das Theme nicht
3. Alle Bildstellen der Startseiten-Abschnitte (Beitrags-, Portfolio-, Team-, Service-, Zitat- und Logo-Karten, Features, Profil, Platzhalterbilder) fragen djs_card_image_loading statt loading="lazy" fest zu setzen; ausserhalb der Startseite bleibt es bei lazy. Die Abschnittsauswahl (template-parts/index/selector.php) ist eine Liste statt eines switch
4. Tests: tests/image-priority.test.php (Vergabe von high, Kontingent, Abschnittsauswahl gerendert mit abgeschaltetem und bilderlosem ersten Abschnitt, Quellpruefung der Bildstellen), Features-Abschnitt als erster Abschnitt gerendert (tests/load-on-ready.test.php)

#### Version 3.63.13:

1. Cookie-Hinweis lief live ohne das Skript aus 3.63.11 (PageSpeed mobil: "Es wurden Browserfehler in der Konsole protokolliert", Best Practices 96): djs_inline_script ersetzte beim Einbetten jedes "</" durch "<\/". Das ist nur in Zeichenketten bedeutungsgleich - aus dem regulaeren Ausdruck /</g wurde /<\/g,... und das ganze Skript brach mit "SyntaxError: Invalid regular expression" ab. Der Hinweis kam damit wieder mit Links statt Knoepfen (per Tastatur nicht bedienbar), englischen Namen und dem Einblenden, das ihn spaet als sichtbar zaehlen liess. Jetzt werden nur "<script" und "</script" vor Leerraum, "/" oder ">" entschaerft (das "s" wird zu \u0073, in Zeichenketten, regulaeren Ausdruecken und Kommentaren gleichbedeutend) - so wie WordPress selbst seit 7.0; der Build enthaelt solche Stellen ohnehin nicht, die Skripte gehen also genau so in die Seite, wie sie gebaut sind
2. Inline-Skripte stehen als Liste in functions/scripts/inline_script.php (DJS_INLINE_SCRIPTS: header-fit, tool-embed, load-on-ready, cookie-notice-instant); djs_inline_script liefert nur diese. Tests: tests/inline-script.test.php (Ausgabe gleich Build, Entschaerfen an Grenzfaellen, Liste passt zu den Aufrufern), tests/inline-script.test.mjs (jedes Skript der Liste ist gueltiges JavaScript ohne Zeichenfolge, die den Block beendet; Gegenprobe mit dem alten Ersetzen). Live gegengeprueft: aktuelle Startseite mit dem Fehler, dieselbe Seite mit dem Block aus der neuen Ausgabe ohne Fehler, Knoepfe "Ablehnen", "Akzeptieren", "Schliessen", Fenster "Cookie-Hinweis"

#### Version 3.63.12:

1. ARD-Manifest (/.well-known/ard.json) mit "specVersion": "0.91" (DJS_Agent_Discovery::ARD_SPEC_VERSION). Ein Manifest unter /.well-known/ SOLL die Fassung seines Formats nennen (ARD 5.1); Lighthouse 13.9 meldet sonst "ARD-Manifest ist gueltig" mit Warnung (Agentisches Browsing 98 statt 100), und ein Katalog, der das Feld verlangt, nimmt das Manifest nicht an. PageSpeed laeuft noch mit Lighthouse 13.8 und prueft das nicht. Mit dem Pruefer von Lighthouse 13.9 (ARD 0.91) gegen das Live-Manifest und die Ausgabe auf Dev geprueft: gueltig, ohne Warnung
2. tests/agent-discovery.test.php: Manifest mit Fassung, Form Major.Minor

#### Version 3.63.11:

1. Gedaempfte Schrift mit 4,5:1 auch im dunklen Schema auf hellerem Glas: Datum, Meta-Zeilen, Bildunterschriften, Kurztexte und Hinweise nehmen 92 % der Grundschrift (neues Token --text-muted-share), als Farbe (color-mix mit der Grundschrift des Elements - Footer und Kachelschemata setzen ihre eigene) oder als Deckkraft, wo die Schrift eine eigene Farbe hat (Weiss auf Bildern, Callout, Statusschirm). Vorher 55 bis 88 % bzw. opacity 0,6 bis 0,88; live gemessen u. a. Datum und Kontext der aehnlichen Beitraege 3,3 bis 3,5:1 (Jetpack setzt selbst opacity 0,6 - jetzt zurueckgesetzt), Datum der Kommentare 3,5:1, Bildunterschriften 3,9 bis 4,1:1, CSV-Knopf 3,9:1, Kommentarzahl 4,4:1, Kurztexte der Tool-Karten 4,3:1, Auszug der Beitragskarten 4,45:1. Titel-Link der aehnlichen Beitraege in der Themefarbe fuer Kacheln (4,4:1), "Wird geladen ..." der Jetpack-Likes (1:1). Sichtbar: diese Texte sind etwas heller bzw. kraeftiger
2. Cookie-Hinweis (GDPR Framework, cookieconsent) per Tastatur bedienbar: Die Bibliothek baut Links ohne Ziel mit role=button, die nur auf Klicks hoeren - Enter und Leertaste taten nichts, der Hinweis liess sich ohne Maus weder annehmen noch ablehnen noch schliessen. Jetzt echte <button> fuer Ablehnen, Akzeptieren, Schliessen und den Widerruf-Knopf, auch das Kreuz aus den Layouts des Plugins. Die englischen Namen ("deny cookies", "allow cookies", "dismiss cookie message") passten nicht zum sichtbaren Text (WCAG 2.5.3, PageSpeed "Nicht uebereinstimmender Name") - jetzt der sichtbare Text, das Kreuz heisst "Schliessen", der Dialog "Cookie-Hinweis" (uebersetzt, neuer Text in allen Sprachen). Aussehen unveraendert (verglichen breit und schmal), Status wie beim Mausklick
3. Zustimmung im Kommentarformular (GDPR Framework): Der Text stand in <span for>, das Kaestchen hiess "GDPR Checkbox". Das Theme macht daraus ein <label> (djs_gdpr_terms_label, functions/theme/form_names.php): Name ist der sichtbare Text, auch fuer Agenten (WebMCP: Beschreibung des Felds). Die Zeile hat jetzt dieselbe Schriftstaerke wie die Benachrichtigungs-Haekchen darunter
4. Ueberschriften ohne Luecke: Bereichskarten der Toolbox-Startansicht und Gruppen ohne Abschnittsueberschrift sind <h2> (direkt unter dem Seitentitel; vorher h1 -> h3), area-card.php hat dafuer "level". "Aehnliche Beitraege/Tools" ist <h2> wie "Mehr aus ..." und die Kommentare, auch Jetpacks eigene Ueberschrift; die Stile haengen an der Klasse. Aussehen unveraendert (alle 19 Kachelstile und die Ueberschrift live gegeneinander gemessen)
5. Tabellen der Rechner: Theme und Post-Types-Plugin (djs-tool-tables.js) ruesteten dieselbe Ergebnistabelle aus - Sortierknopf im Sortierknopf (axe "nested-interactive") und zwei CSV-Leisten. Das Theme laesst Tabellen mit Knoepfen, Links im Kopf oder dem Merker des Plugins (djsTools) aus und setzt den Merker selbst
6. tools/a11y.mjs, Modus pixel: halbdurchsichtige Schrift wird je Bildpunkt mit dem Grund gemischt (vorher als volle Farbe gerechnet, zu gut), gemessen wird je Textzeile im Kasten des Elements (umflossene Bilder, ueberstehende Glyphen, Initialen zaehlen nicht mit), ausgewertet in einer leeren Seite (die CSP einer Live-Seite verbot das Laden des Bildschirmfotos)
7. Tests: tests/muted-text.test.mjs (kein fester Wert unter 92 % fuer Schrift in src/css, Ausnahmen mit Grund), tests/form-names.test.php, tests/related-headline.test.php, tests/table-tools.test.mjs, Bereichskarte in jedem Kachelstil gerendert (tests/tile-style.test.php), Cookie-Hinweis (tests/load-on-ready.test.mjs, .php); ACCESSIBILITY.md fortgeschrieben

#### Version 3.63.10:

1. Portfolio- und Team-Kacheln bekommen kleinere Fassungen ihres Bildes (250, 350 und 700 px, quadratisch wie "port-thumb"). Bisher gab es nur 550 und 1000: Am Desktop (1350 px) standen die Kacheln mit 232 px, geladen wurde 550 - das 5,6-fache der Bildpunkte (PageSpeed Desktop: "Bildgroesse anpassen", rund 165 KiB auf der Startseite); Tablet und Telefon (630 - 690 Bildpunkte) luden 1000. Jetzt waehlt der Browser 250 (Desktop), 350 (1920 px) und 700 (Tablet, Telefon)
2. Wie beim Slider entstehen die Fassungen nur fuer Bilder, die dort stehen, nicht fuer jeden Upload: djs_hero_ensure_sizes ist jetzt allgemein (djs_extra_image_sizes: Groesse -> zusaetzliche Breiten, djs_ensure_image_sizes). Keine Fassung groesser als das Bild oder neben einer vorhandenen im selben Format (733 x 733 bei quadratischen Bildern)
3. Ein Bild zu verkleinern dauert rund eine Sekunde, die Projektseite zeigt alle Projekte in ihren Reitern: Ein Seitenaufruf verwendet darauf hoechstens etwa eine Sekunde (Filter djs_image_sizes_budget), den Rest arbeitet WP-Cron im Hintergrund ab. Auf Dev: erster Aufruf der Projektseite 2,9 s statt rund 25 s, nach dem Cron-Lauf alle 41 Kacheln mit den neuen Fassungen
4. Projektseite: Das quadratische Bild steht in Kacheln fester Hoehe (Vorlage). Mit object-fit: cover war das Element so breit wie die Kachel, der Browser waehlte nach dieser Breite (sizes="auto") und in hohen, schmalen Kacheln eine zu kleine Fassung (Tablet 820: 190 px breit, 288 hoch - geladen 500/550 statt mindestens 576 Bildpunkte; Vorlage "2 Spalten" mit 600 px Hoehe ebenso). Das Bild ist jetzt so breit wie das Quadrat, das die Kachel zeigt, mittig, die Kachel schneidet ab - live verglichen gleiches Bild (Desktop, Ueberfahren, Tablet, Telefon), die Hoehe der Bildflaeche steht an einer Stelle (--tile-img)
5. tests/image-sizes.test.php (Auswahl der Fassungen, Sperre bei Fehlschlag oder Teilerfolg, Zeitbudget, Warteschlange, Cron-Lauf), tests/portfolio-tile-image.test.mjs (Bildflaeche und Bild der Projektseite im gebauten CSS)

#### Version 3.63.9:

1. Symbole werden nicht mehr vorgelesen: Das Pfeil-Symbol der Buttons kommt aus dem Stylesheet (::before mit dem Namen des Symbols, die Schrift "Material Icons" zeichnet ihn als Ligatur), und Chrome nahm das Wort in den Namen des Links auf - "chevron_right GitHub", "dashboard Alle Beitraege anzeigen", "block Ablehnen" im Cookie-Hinweis, "search Suchen". Jedes Symbol aus dem Stylesheet hat jetzt einen leeren Vorlesetext (content: X / ""), auch Aufklappen, Beitragsnavigation, Akismet-Hinweis, Suche, Jetpack, das Zeichen fuer externe Links. Feste Werte mit zweiter Deklaration (aeltere Browser behalten die erste), Werte aus var() hinter @supports, weil ein Browser ohne die Schreibweise sie sonst erst beim Berechnen verwirft und gar kein Symbol zeigt. Aussehen unveraendert (Buttons, Beitragsnavigation pixelgleich verglichen)
2. Eindeutige Linknamen auf Karten (PageSpeed: "Identische Links haben denselben Zweck"): Portfolio-Karten ("GitHub", "Details", "Bild vergroessern", eigener Knopftext), Service-Karten ("Erfahre mehr") und die Kommentarzahl im Beitragskopf und in der Datums-Plakette nennen Bildschirmlesern den Titel mit, z. B. "GitHub – PHP E-Rechnung Toolkit". Live hiessen vier Links mit vier Zielen "GitHub", sieben "Details", drei "Bild vergroessern". Der sichtbare Text bleibt vorn. Neuer Helfer djs_link_context (functions/theme/link_names.php), den auch die Team-Karte und der Alt-Text-Ersatz der Portfolio-Kachel nutzen
3. tests/icon-content-alt.test.mjs (jedes Symbol in content im gebauten CSS mit leerem Vorlesetext, var() nur hinter @supports), tests/link-names.test.php (Karten gerendert, Namen wie fuer Bildschirmleser: je Name ein Ziel, sichtbarer Text vorn); tools/a11y.mjs hat den Modus "namen" (Barrierefreiheitsbaum von Chrome: Symbolnamen, gleiche Namen bei verschiedenen Zielen), ACCESSIBILITY.md ergaenzt

#### Version 3.63.8:

1. Schrift "El Messiri" unter ihrem Google-Namen (local-families.css, genutzt vom Slider und ueber den Customizer) nennt dieselben nach Zeichenbereichen geteilten Dateien wie die Seitenschrift (seit 3.48.9). Bisher lud sie zusaetzlich die ungeteilten Dateien Regular und Bold - live auf der Startseite 2 x 41 kB, die erst nach 3,5 s kamen, weil der Slidertext darauf wartete (PageSpeed Desktop: Kette bis zum groessten Element). Jetzt nimmt der Slider die schon geladenen latin-Dateien, ext nur bei kyrillischen oder arabischen Zeichen. Staerken wie bisher 400 und 700, das Schriftbild bleibt pixelgleich (verglichen mit Umlauten, Sonderzeichen, Arabisch, Kyrillisch)
2. tests/font-faces.test.mjs prueft auch local-families.css: Eine geteilte Schrift darf dort nicht mehr mit der ungeteilten Datei stehen, jede Datei mit ihrem Bereich, latin vorn

#### Version 3.63.7:

1. Start ohne erzwungene Neuberechnungen der ganzen Seite (PageSpeed: "Erzwungener dynamischer Umbruch"): Der feste Header mass und schrieb abwechselnd (--page-w, --header-h, --sticky-offset am <html>), jede neue Variable machte die Stile aller Elemente ungueltig, jede Messung danach rechnete sie sofort neu - vier volle Durchgaenge mitten im Start, auf der Startseite live rund 200 ms. Jetzt misst header-fit.js den Header (window.djsHeaderMetrics) und setzt die Variablen schon beim Parsen, solange die Seite klein ist; theme.js misst mit derselben Funktion, erst alles, dann geschrieben - gleiche Werte kosten nichts. Der eigene Einzeiler fuer --header-h in header.php entfaellt. Live gemessen (Desktop, je 5 Laeufe): erzwungene Berechnungen des Themes 155-233 -> 58-94 ms je Aufruf; Lighthouse Desktop: der lange Task von theme.min.js (68-79 ms) ist weg, TBT 23 -> 0 ms, FCP und LCP unveraendert
2. Ladeblende: beendet ihre Animationen, bevor sie Klasse und Variable am <html> aendert - getAnimations() danach rechnete die ganze Seite neu
3. Karussell: Kacheln je Ansicht (--per-view) bleiben bis zur naechsten Groessenaenderung gemerkt, statt nach jedem Umschalten neu erfragt; der Start misst und scrollt die Spur nicht mehr, die ohnehin am Anfang steht
4. Karussell auf Tablets (48-62rem): --per-view ist als ganze Zahl registriert (@property). Unregistriert lieferte getComputedStyle "min(2, 4)", und das Skript rechnete mit einer Kachel, wo zwei standen - ein Punkt zu viel (bei den Tools auf der Startseite 12 statt 11), das Bild der zweiten Kachel kam erst nach dem load-Ereignis
5. tests/forced-reflow.test.mjs: header-fit.js im nachgebauten Browser (Variablen beim Parsen, gestapelter, fester, schmaler Header, ohne Header), theme.js misst nach dem ersten Schreiben nichts mehr und schreibt dieselben Variablen, Ladeblende, Karussell (gemerkter Wert, Start ohne Messung, @property im Build); tests/nav-compact.test.mjs angepasst

#### Version 3.63.6:

1. Hintergrundbilder der Baender (Features, Testimonials) laden erst kurz vor dem Fenster: Ein CSS-Hintergrund kennt kein loading="lazy", der Browser holte das Bild des Features-Bands (live 181 KiB) gleich beim ersten Zeichnen - am Telefon nach 1,6 s, noch vor dem ersten Bild des Sliders, obwohl das Band elf Bildschirme tiefer liegt. Jetzt gibt theme.js (initLazyBackgrounds) es 1250 px vorher frei, wie Chrome bei loading="lazy"; live gemessen: ohne Scrollen gar nicht, sonst rund 1200 px vor dem Band, im Bild wie bisher. Ohne Skript laedt es sofort wie bisher (die Regel gilt nur mit der Klasse .js aus dem Kopfskript), ohne IntersectionObserver ebenfalls
2. Beide Vorlagen geben das Bild ueber einen Helfer aus (djs_section_background_attributes, functions/theme/section_background.php) statt jede fuer sich
3. tests/section-background.test.mjs (Vorlagen, Regel in Quelle und Build, der Baustein aus theme.js gegen ein nachgebautes Fenster: Vorlauf, Freigabe nur in der Naehe, neu gerenderte Teile im Customizer, ohne IntersectionObserver) und tests/section-background.test.php (Helfer, Entschaerfen); tests/load-on-ready.test.php prueft das Features-Band mit und ohne Bild

#### Version 3.63.5:

1. Cookie-Kaestchen: Das Leuchten, solange noch nichts entschieden ist, laeuft auf der Grafikkarte. Es animierte box-shadow (bis 26 px Unschaerfe), das malt der Browser in jedem Bild neu - zehn Sekunden lang, mitten im Laden der Seite (PageSpeed: "Nicht unterstuetzte CSS-Property: box-shadow"). Jetzt liegt der staerkere Schein auf einer eigenen Ebene (::after), die nur ihre Deckkraft aendert; im Bild wie bisher
2. tests/animations.test.mjs: jede Animation im gebauten Stylesheet aendert nur Deckkraft und Lage (opacity, transform, translate, rotate, scale, filter) oder steht mit Grund in einer Liste von Ausnahmen (Ladeblenden-Glanz, Darueberfahren, Roehrenbild ...). Eine neue Animation im Hauptthread faellt dort auf, eine Ausnahme, die es nicht mehr gibt, ebenfalls

#### Version 3.63.4:

1. Cookie-Hinweis (Plugin GDPR Framework) erscheint, sobald die Seite gelesen ist (DOMContentLoaded), statt erst nach allen Bildern, Schriften und dem Slider (window.load). Er war das letzte Element im Bild und fuer PageSpeed mobil das groesste (LCP 10,2 s auf daniel-schuppelius.de). Das Theme lenkt dafuer nur den load-Hoerer um, den das Skript des Plugins beim Ausfuehren anmeldet (assets/js/load-on-ready.js als Inline-Skript davor, danach wieder das gewohnte addEventListener) - ein Eingriff um fremden Code herum, eng gefasst; Filter djs_ready_script_handles
2. Der Hinweis erscheint ohne Einblenden: Die Bibliothek legte ihn mit Deckkraft 0 an und blendete ihn ueber 1 s ein. Unsichtbar gezeichneten Text zaehlt Chrome erst beim naechsten Neuzeichnen - live mobil gedrosselt 9,3-9,7 s statt 6,6-6,8 s. Das Theme nimmt den Weg, den die Bibliothek fuer Browser ohne Uebergaenge hat (hasTransition aus): gleich sichtbar, beim Schliessen gleich weg. Unter der Ladeblende war das Einblenden ohnehin nicht zu sehen. Gemessen mit Lighthouse mobil gegen die Live-Startseite: gemessener LCP 2,2 -> 1,0 s, TBT 609 -> 484 ms
3. Features-Abschnitt der Startseite: Das Bild kommt aus der Mediathek mit Breite, Hoehe und srcset. Ohne Masse stand es (lazy) mit 0 px Hoehe da, bis es lud, und der Inhalt darunter rutschte beim Scrollen weg (PageSpeed: "Bildelemente haben keine explizite width und height"). Die Zuordnung Adresse -> Mediathek bleibt einen Tag gemerkt; ein Bild von fremder Adresse bleibt wie bisher
4. tests/load-on-ready.test.mjs (Umlenken, Abschluss, Start ohne Einblenden im nachgebauten Browser) und tests/load-on-ready.test.php (Einbindung um das Plugin-Skript, Filter, Features-Bild)

#### Version 3.63.3:

1. Ladeblende flackert nicht mehr: Kam die Seite, waehrend die Blende noch einblendete, merkte sich das Skript die Deckkraft, wartete 200 ms - in denen das CSS weiter einblendete - und sprang dann auf den alten Wert zurueck (live gemessen: 0,78 -> 1 -> 0,78 -> weg). Seit HTTP/2 kommen Seiten oft genau in diesem Fenster. Jetzt blendet sie von der Deckkraft aus, auf der sie steht, sofort zurueck; nur ganz sichtbar zeigt sie den vollen Rahmen noch kurz
2. Ein- und Ausblenden laufen auf der Grafikkarte: Die Freigabe nach 8 s animierte ebenfalls die Deckkraft und das Einblenden dazu visibility - damit musste Chrome jede Ein- und Ausblendung im Hauptthread rechnen (Lighthouse: "Ziel hat eine andere Animation, die nicht kompatibel ist"). Rechnete die Seite gerade (Slider, Diagramme), stand die Blende still und verschwand nach einer Pause hart. Die Freigabe setzt jetzt nur visibility, das Einblenden nur die Deckkraft; den Logo-Link in der Blende haelt inert von Tastatur und Vorlesern fern
3. Freigabe nach 2,5 s und load-Ereignis setzen nicht mehr zweimal an (der zweite Aufruf liess die Blende mitten im Ausblenden wieder aufleuchten). Ein Klick auf einen Link, waehrend sie ausblendet, kehrt sie von dort aus um, statt sie auf volle Deckkraft springen zu lassen; eine ausblendende Blende geht nicht mehr auf die naechste Seite mit
4. tests/page-fader.test.mjs: der Baustein aus theme.js gegen einen nachgebauten Browser (Ausblenden mitten im Einblenden, bei Uebernahme vom Seitenwechsel, Freigabe und load, Klick beim Ausblenden, Verlassen der Seite) und die Keyframes im gebauten Stylesheet

#### Version 3.63.2:

1. security.txt im Netzwerk: Eine Website ohne eigenen Kontakt (Feld im Customizer, E-Mail des Profils, Kontaktseite) nimmt den der Hauptseite des Netzwerks, auf demselben Weg ermittelt. Live hatte nur schuppelius.org eine Datei, die neun anderen Domains antworteten mit 404
2. Keine Weiterleitung auf aehnlich benannte Beitraege mehr unter /.well-known/ (RFC 8615) und an /security.txt: WordPress riet bei einer 404 einen Beitrag und leitete dorthin - live fuehrte deinwebfachmann.de/.well-known/security.txt so auf das Tool "security.txt-Generator". Andere Adressen raet WordPress weiter
3. tests/security-txt.test.php mit nachgebildetem WordPress: Kontaktkette je Website, Rueckfall auf die Hauptseite (danach wieder die eigene Website, auch nach einem Fehler), Weiterleitung
4. Uebersetzungen: der Hinweis auf das Netzwerk im Customizer in allen zwoelf Sprachen

#### Version 3.63.1:

1. Symbole wieder mittig: In Buttons mit Symbolfeld ("App & offline", "Einbetten", "Merken", "Vorschau", "Code kopieren" und alle anderen primaeren Buttons mit eigenem Symbol) stand das Symbol seit 3.60.1 oben im Feld statt in der Mitte, in der Barrierefreiheits-Leiste 5 px neben der Mitte. Ursache war die feste Box von 1em, die 3.60.1 allen Symbolen gab, damit beim Laden der Schrift nichts springt: Sie hob auf, was Bausteine selbst vorgeben (Feld ueber die volle Hoehe, Raster). Jetzt zaehlt nur die Breite des Inhalts nicht (contain: inline-size, mindestens 1em) - in der Zeile sind das weiter 1em, gegen das Springen wirkt es genauso (Toolbox mobil bei verzoegerter Schrift: Layout-Verschiebung 0, ohne Schutz 0,1). Alle Symbole stehen wieder wie vor 3.60.1, gemessen live auf zwoelf Seitenansichten (auch deinpcfachmann.de, my-velo.net, mobil) in Chromium, Firefox und WebKit
2. tests/icon-box.test.mjs: Die Grundregel der Symbole setzt keine feste Breite oder Hoehe, das Feld der Buttons streckt und zentriert sein Symbol

#### Version 3.63.0:

1. security.txt (RFC 9116): Wer eine Sicherheitsluecke findet, liest unter /.well-known/security.txt, wohin er sie meldet - bisher gab es die Adresse auf keiner Website des Netzwerks (404). Das Theme beantwortet sie jetzt je Website mit deren Angaben, ohne Datei und ohne Rewrite-Regeln wie /llms.txt; /security.txt leitet dorthin weiter (301). Inhalt: Kontakt, Ablaufdatum (180 Tage, rueckt mit dem Tag weiter), bevorzugte Sprachen (die der Website und Englisch), Canonical nur bei https
2. Customizer > Theme-Einstellungen: "security.txt veroeffentlichen" (Vorgabe: an) und "Kontakt fuer Sicherheitsmeldungen" (E-Mail, https-Adresse oder tel:, auch mehrere). Ist das Feld leer, gilt die E-Mail-Adresse aus Customizer > Profil, sonst die Kontaktseite (Vorlage "Contact Us", nur bei https). Ohne Kontakt gibt es keine Datei statt einer ungueltigen; die Adresse des Administrators nimmt das Theme nie von selbst. Filter: djs_security_txt_enabled, djs_security_txt_contacts, djs_security_txt
3. tests/security-txt.test.php: Adressen (nur an der Wurzel des Hosts), Kontakte (kein http, keine Anmeldedaten, nichts Eingeschleustes), Sprachen, Ablaufdatum, Canonical, Text ohne Zeilenumbrueche in Werten, Einbindung im Theme
4. Uebersetzungen: die neuen Texte des Customizers in allen zwoelf Sprachen

#### Version 3.62.0:

1. Tools einbetten: Unter jedem Tool steht neben "App & offline" und "Merken" der Knopf "Einbetten". Sein Fenster zeigt den Code fuer einen Rahmen (iframe), der das Tool auf einer anderen Website zeigt - Farbschema waehlbar (System, Hell, Dunkel), Knoepfe "Vorschau" und "Code kopieren". Dazu gehoert ein kleines Skript: Der Rahmen waechst mit dem Tool, auch wenn Ergebnisse erscheinen oder die Breite sich aendert (ohne Skript bleibt er 640 px hoch und scrollt)
2. Die Einbettung (<Tool>/embed/) zeigte bisher die Karte von WordPress mit Titel und Auszug. Fuer Tools zeigt sie jetzt das Tool selbst in Rahmen und Flaeche wie auf der Seite: Titel, Rechner oder Tabelle, Hinweis "ohne Gewaehr" und "Ein Tool von <Website>" - Titel und diese Zeile fuehren zur Seite des Tools, Links oeffnen ein neues Fenster. Ohne Kopf, Menue, Einwilligung und Statistik: Geladen werden nur Dateien von WordPress, des Themes und der Plugins Post-Types und AngularJS (Rechner, Tabellen, Diagramme); das Skript des Themes, die Web-App und die Teilen-Leiste der Rechner bleiben draussen. Die Seite ist fuer Suchmaschinen gesperrt und nennt die Seite des Tools als Canonical
3. WordPress-Seiten, die nur die Adresse eines Tools einfuegen (oEmbed), bekommen dieselbe Einbettung; sie beginnt 640 px hoch statt 16:9 der Breite und meldet ihre Hoehe so, wie wp-embed.js es erwartet. In deren Rahmen ohne eigene Rechte (sandbox) oeffnet ein Link die Seite darueber
4. Ob ein Browser die Einbettung auf einer fremden Seite zeigt, legt der Server fest (X-Frame-Options, Content-Security-Policy frame-ancestors). Das Fenster fragt ihn beim Oeffnen und sagt dazu, wenn es nur auf bestimmten Websites, nur auf der eigenen oder gar nicht geht
5. tests/tool-embed.test.php: Farbschema, Adresse, Hoehe und welche Dateien in die Einbettung duerfen (auch relative Adressen, ohne Tricks mit "..", kodierten Punkten oder aehnlich benannten Ordnern); tests/tool-embed.test.mjs: Auswertung der Kopfzeilen, Code zum Einbetten und sein Skript, Hoehe und Links der Einbettung
6. Uebersetzungen: die neuen Texte in allen zwoelf Sprachen

#### Version 3.61.0:

1. Vorschaubilder fuer soziale Netzwerke: Seiten ohne eigenes grosses Bild - Tools, Toolbox und Databox, die Startseite, Archive, Beitraege ohne Beitragsbild - zeigten beim Teilen nur das 128-Pixel-Symbol der Website, Netzwerke machten daraus eine kleine Karte (live 11 von 12 Tools). Sie bekommen jetzt ein Bild mit 1200 x 630 Pixeln im Aussehen des Themes: Hintergrund, Schleier und Farben des Farbschemas, Rahmen mit Flaeche, oben der Bereich mit seinem Symbol (Tools) oder die Kategorie (Beitraege), der Titel in der Seitenschrift, unten Symbol, Name und Domain der Website. X zeigt dazu die grosse Karte (summary_large_image)
2. Ersetzt wird nur ein schwaches Bild des OG-Plugins ("OG" von iworks oder Jetpack): keins, das Website-Symbol, der Platzhalter von Jetpack oder schmaler als 600 Pixel. Beitragsbilder und Vorschaubilder von Videos bleiben; Suche, Datums- und Autorenarchive behalten das Bild des Plugins
3. Gezeichnet wird erst, wenn ein Netzwerk das Bild abholt, nicht fuer jede Seite, die eine Suchmaschine aufruft: Die Seite nennt das Bild (/djs-share/<Seite>.<Sprache>.<Pruefsumme>.jpg) und legt fuer 90 Tage ab, was es zeigt; der erste Abruf zeichnet es (GD, etwa 0,3 s) nach uploads/djs-share/, spaetere Seiten verweisen direkt auf die Datei. Gezeichnet wird nur, was eine Seite selbst beschrieben hat - ueber die Adresse laesst sich kein Text einschleusen. Aendern sich Text, Farben oder Hintergrund, entsteht ein neues Bild, das alte derselben Seite und Sprache wird geloescht; ebenso, wenn die Seite geloescht wird
4. Bildadressen mit http von Hosts, die auch https koennen, werden https - live die Vorschaubilder von YouTube (http://img.youtube.com), dazu Gravatar und die eigene Website
5. Die Symbolschrift Material Icons als TTF war von 2020 und kannte 641 der 2193 Symbole nicht, die die Seiten zeigen (dort steht ein leeres Kaestchen). Sie ist jetzt dieselbe Fassung wie WOFF2 und WOFF; alle bisherigen Symbole sind dabei. Neu daneben: MaterialIcons-Regular.codepoints (Name und Zeichen je Symbol), geschrieben von tools/material-icons.mjs aus der Schrift
6. Standard-Symbol der Art: Das Theme nimmt ueberall djs_tool_default_icon() des Post-Types-Plugins. Behoben: Tabellen unter den Vorschlaegen der Fehlerseite (404) trugen das Rechner-Symbol statt des Tabellen-Symbols
7. tests/share-image.test.php: Bewertung der Plugin-Bilder, https nur fuer bekannte Hosts, Umbruch und Kuerzen, Symbole, Schriften jeder Seitenschrift, Dateiname, Zeichnen in beiden Schemata; tests/material-icons.test.mjs: Codepoint-Liste, WOFF2, WOFF und TTF passen zusammen

#### Version 3.60.1:

1. Strukturierte Daten: Die Startseite mit den neuesten Beitraegen gab sich als Video aus. Das Plugin "Schema & Structured Data for WP" beschreibt ein Video, wenn eines im Beitrag steht - und las dafuer auf Uebersichten den ersten Beitrag der Liste (live die Coca-Cola-Doku). Auf Uebersichten ist das jetzt aus (functions/theme/structured_data.php, Filter djs_schema_plugin_overrides; die Berichtigung der Toolbox nutzt denselben Weg)
2. Strukturierte Daten: Die Person oder Firma hinter der Website hatte keine Profile ("sameAs": []). Zu den Profilen aus Customizer > Profil kommen jetzt die der Social-Media-Leiste, ohne Feed, Kontakt- und Einladungslinks (neues Merkmal "profile" in der Liste der Netzwerke). Sie gelten fuer das Profil des Themes und fuer die Person bzw. Firma des Schema-Plugins, wenn dort keine eingetragen sind
3. Die Toolbox springt beim Laden nicht mehr (Layout-Verschiebung live bis 0,08, mobil bis 0,16, jetzt 0): Die Reiter "Beliebt / Neu / Gemerkt / Zuletzt benutzt" und die Zeile "App & offline" standen erst da, wenn ihr Skript lief, und schoben alles darunter um gut 50 px nach unten. Sie stehen jetzt vom ersten Bild an da - Reiter, sobald Skripte laufen (data-script-only), "App & offline", sobald der Browser die App kann (data-app-only; die Klasse djs-app-capable setzt DJS-Wallstreet-Pro Post-Types ab 1.27.4 im <head>, mit aelteren Fassungen tools.js wie bisher). Ebenso die Zeile "Merken" unter einem Tool
4. Symbole springen nicht mehr: Bis die Symbolschrift geladen ist, steht an ihrer Stelle das Wort ("home_work") in einer Ersatzschrift - breiter als das Symbol. Damit rueckten die Brotkruemel um 60 px und die Symbole der Bereichskacheln. Material Icons haben jetzt eine feste Box von 1em
5. Der Kopf springt nicht mehr: Der Browser darf das erste Bild zeichnen, bevor das ganze Menue geladen ist (live ueber 100 kB HTML). Dann stand das Logo kurz in voller Groesse neben einem halben Menue und schrumpfte, sobald der Rest kam (auf jeder Seite, in etwa jedem fuenften Aufruf, 0,03). Header und Topbar bleiben jetzt unsichtbar, bis header-fit.js sie eingepasst hat - das passiert direkt hinter dem Header
6. Sprachfassungen (DJS-Wallstreet-Pro Multilingual ab 0.10.2): Die hreflang-Verweise der Toolbox behalten ?tab=<Bereich> und ?view=new wie ihr Canonical, alle anderen Parameter fallen weg
7. Uebersetzungen: der Hinweis im Customizer, dass die Profile der Social-Media-Leiste mitzaehlen, in allen zwoelf Sprachen

#### Version 3.60.0:

1. Neun weitere Kachelstile fuer Toolbox und Databox (Customizer: Theme-Stil > "Kachelstil"): Lochwand (jeder Bereich ein Werkzeug am Haken), Anzeigetafel (Zeilen aus Fallblaettern), Diskette (die Tools auf dem Etikett), Liniennetz (Bereiche als Linien, Tools als Stationen), Serverschrank (Einschuebe mit Laempchen), Messgeraet (der Zeiger steht auf der Anzahl), Aktenordner (je mehr Tools, desto breiter der Ruecken), Wabe (je mehr Tools, desto voller) und Inhalt (von A bis Z, ohne Kaesten). Auch die Karten der Tools im Bereich haben je Stil ein eigenes Aussehen. Vorgabe bleibt "Klassisch"
2. Die Uebersicht wird mit den meisten davon viel kuerzer: alle Bereiche als Lochwand, Messgeraet, Aktenordner oder Wabe passen am Desktop auf einen Bildschirm. Diese vier zeigen Name und Anzahl, die Tools stehen im Bereich; bei ihnen und der Anzeigetafel ist die ganze Karte der Link
3. Die neuen Karten haben eine eigene Form, der Akzentstil zeigt sich deshalb an den Ueberschriften der Seite statt an der Karte; bei Diskette und Inhalt steht sein Zeichen auch unter dem Namen
4. Bewegung beim Zeigen (Werkzeug hebt ab, Blaetter klappen, Schieber oeffnet, Zeiger schlaegt aus, Ordner rueckt vor) nur, wenn im System nicht "weniger Bewegung" eingestellt ist. Gedruckt wird wie bisher der klassische Aufbau
5. Behoben: Ein "&" im Namen eines Bereichs stand im Stil "Verzeichnis" als "amp" im Pfad ("ein-amp-aus/") und zaehlte im Stil "Element" beim Kuerzel mit
6. Behoben: Im Stil "Buehne" ging ein Klick genau auf die Anzahl der Tools ins Leere, obwohl der ganze Kopf der Karte der Link ist
7. Uebersetzungen: die Namen der neuen Stile und die ergaenzte Beschreibung im Customizer in allen zwoelf Sprachen
8. tests/tile-style.test.mjs und tests/tile-style.test.php: Fallblaetter verlieren kein Zeichen und halten die Breite ein, die Skala reicht fuer jede Anzahl, das Verzeichnis von A bis Z sortiert Umlaute richtig, Formen schalten den Akzent ab, die Anzahl liegt keinem Klick im Weg, festes Farbschema je Stil

#### Version 3.59.1:

1. Links in Themefarbe auf Kacheln der Toolbox sind im dunklen Schema gut lesbar: in den Kaesten der Darstellung "Liste" (bisher 4,2:1) und in den Feldern unter dem Suchfeld, "Beliebt", "Neu", "Gemerkt" und "Zuletzt benutzt" (bisher 4,4:1), jetzt mindestens 4,5:1. Die Kacheln sind heller als die Flaeche, fuer die das Theme die Textfarbe rechnet; sie bekommen eine eigene (--primary-text-on-tile). Alle anderen Links behalten ihre Farbe
2. tools/a11y.mjs pixel: Die Unterstreichung eines Links zaehlt nicht mehr als Grund, wenn sein Text in einem eigenen Element steht (Fehlalarm im Brotkrumenpfad)
3. tests/theme-colors.test.php rechnet die Kachel aus tokens.css nach

#### Version 3.59.0:

1. Kachelstile fuer Toolbox und Databox (Customizer: Theme-Stil > "Kachelstil", unter dem Akzentstil): neun neue Aufbauten fuer die Karten der Darstellung "Hub" - Buehne (grosses Farbfeld, das Icon als Bild), Register (Karteikarten mit versetzten Reitern), Taste (der Kopf ist eine Taste des Themes), Pinbelegung (jede Karte ein Chip, jedes Tool ein Pin), Verzeichnis (Unterbereiche als Ordner), Quer (zwei breite Karten je Zeile), Schublade (Werkzeugschrank, ein Klick zieht eine auf), Element (wie im Periodensystem, mehr Tools = kraeftigere Farbe) und Mosaik (mehr Tools = groessere Karte). Vorgabe ist "Klassisch", der bisherige Aufbau. Jeder Stil gibt auch den Karten der Tools im Bereich ein passendes Aussehen und laesst sich mit jedem der 24 Akzentstile kombinieren
2. Schrift auf Farbfeldern ist immer weiss und erreicht mit jeder Themefarbe 4,5:1, auch mit Gelb oder Weiss (neue Variable --link-color-field). Bei Buehne, Register, Taste und Verzeichnis ist der ganze Kopf der Link zum Bereich, bei Element und den kleinen Karten des Mosaiks die ganze Karte
3. Die Stile stehen in einem eigenen Stylesheet (assets/dist/tiles.css), das nur eine Uebersicht mit gewaehltem Stil laedt; alle anderen Seiten laden nichts mehr als bisher. Gedruckt wird immer der bisherige Aufbau, bei "Schublade" mit allen Schubladen offen
4. Behoben: Im hellen Schema mit Rahmen standen die Karten der Bereiche weiss auf weiss, ihre Icons auf einem blassen Feld. Die Karten sind jetzt leicht getoent, die Iconfelder dunkel wie im dunklen Schema
5. Druck: Karten, die nur aus ihrer Ueberschrift bestehen, schieben nicht mehr das ganze Raster auf die naechste Seite
6. Uebersetzungen: die Namen der Stile in allen zwoelf Sprachen
7. tests/tile-style.test.mjs und tests/tile-style.test.php: Stile in PHP, CSS und Customizer stimmen ueberein, der Akzent behaelt seine Pseudo-Elemente, das Raster des Mosaiks geht bei jeder Anzahl von Bereichen auf, Kuerzel sind eindeutig, Werte sind maskiert

#### Version 3.58.0:

1. Die Symbole der externen Dienste in der Topbar (Social Media, RSS, Musik und andere) klappen ein, wenn sie nicht neben die Kontaktdaten in eine Zeile passen. Bisher brachen sie in eine zweite Zeile um, die Topbar wurde doppelt so hoch, und Telefon und E-Mail rutschten untereinander (auf daniel-schuppelius.de mit acht Diensten auf dem Handy und um 768 px). Jetzt steht dort ein Knopf im selben Kaestchen, der die Dienste als Pop-over zeigt, je Zeile Symbol und Name; er schliesst wie Suche und Sprachwahl per Klick daneben oder Escape. Passen sie, sieht die Topbar aus wie bisher
2. Gemessen wird wie beim Menue vor dem ersten Zeichnen und neu, wenn sich die Breite aendert oder die Schriften geladen sind, mit derselben Schwelle gegen Hin-und-her-Kippen. Das Skript dafuer heisst jetzt assets/js/header-fit.js (bisher nav-fit.js) und passt Menue und Topbar ein
3. Uebersetzungen: "Soziale Netzwerke" fuer den Knopf in allen zwoelf Sprachen; die Beschriftung der Topbar fuer Screenreader ("Kontakt und soziale Netzwerke") gab es bisher nur auf Deutsch
4. tests/topbar-compact.test.mjs: Template (Knopf und Namen nur in der Topbar), Messung, Regeln im Stylesheet, Uebersetzungen

#### Version 3.57.1:

1. Der Abstand der Menue-Reiter (Header-Stile 1, 2, 4, 5 und 6) richtet sich nach der Breite der Kopfzeile statt nach der des Fensters. Bisher wuchs er bis 1583 px mit dem Fenster, die Kopfzeile aber nur bis gut 1230 px: Ein Menue, das gerade so passte, war bei 1366 px offen und klappte bei 1440 px wieder ein (bis 1920 px, wo die Seite breiter wird). Jetzt waechst das Menue nicht weiter, wenn die Kopfzeile stehen bleibt - was bei einer Breite passt, klappt bei keiner groesseren ein
2. Die Reiter stehen dadurch wie im alten Theme mit 19 px Abstand, sobald die Kopfzeile voll breit ist (ab gut 1300 px, gestapelt ab gut 1230 px; bisher erst ab 1583 px). Darunter wird es je 25 px schmalerer Zeile 1 px weniger, bis 12 px; an der Grenze von 70rem (1120 px) bleibt es wie bisher bei etwa 13 px. Ein knappes Menue klappt deshalb erst etwas spaeter aus, bleibt dann aber offen; das Logo gibt wie bisher bis auf 60 % nach
3. tests/nav-compact.test.mjs prueft den Verlauf: 19 px bei voller Zeile, mindestens 12 px, flach genug fuer 12 Reiter, Bezug auf die Zeile statt auf das Fenster. Im Stylesheet nannte die Ueberschrift der Reiter die Header-Stile 1, 3, 4 und 6; es sind 1, 2, 4, 5 und 6

#### Version 3.57.0:

1. Das Menue im Header klappt ein, wenn es nicht passt. Ab 70rem (1120 px) steht es in einer Zeile neben Logo und Werkzeugen, und wird es eng, gibt das Logo nach - bisher ohne Grenze: Bei einem langen Menue schrumpfte das Logo bis zur Unkenntlichkeit, ein Seitentitel wurde zur Buchstabensaeule, im gestapelten Header lief die Reiterleiste ueber den Rand. Jetzt gibt das Logo hoechstens bis auf 60 % seiner Breite nach; passt das Menue dann nicht, steht es hinter dem Menue-Button wie auf schmalen Bildschirmen (Header-Stile 1, 2 und 5, bei 4 und 6 die Reiterleiste; das Textmenue von Stil 3 bricht weiter in eine zweite Zeile um)
2. Gemessen wird vor dem ersten Zeichnen, der Header springt beim Laden also nicht, und neu, wenn sich die Breite aendert, Schriften oder Logo geladen sind oder der Customizer Menue oder Logo austauscht. Eine Schwelle verhindert, dass der Scrollbalken, der mit der anderen Header-Hoehe kommen oder gehen kann, den Zustand hin und her kippt
3. Cookie-Knopf und Barrierefreiheit am Rand der Kopfleiste lagen zwischen 70rem und gut 1270 px ueber dem Logo bzw. den Werkzeugen (Suche, Sprachwahl): Der Rand neben der Kopfzeile war dort schmaler als die Kaestchen. Logo und Werkzeuge ruecken jetzt so weit ein, wie die Kaestchen Platz brauchen
4. Fester Header: Wurde das Fenster im gescrollten Zustand schmaler gezogen (Menue eingeklappt oder schmaler Bildschirm) und dann nach oben gescrollt, blieb die gemerkte Header-Hoehe auf dem alten Wert, Banner und Slider lagen dann zu tief. Sie wird beim Zurueckscrollen neu gemessen
5. Technik: tools/nav-compact.mjs ergaenzt beim Bau die Regeln fuer den eingeklappten Zustand aus den vorhandenen Regeln fuer schmale Bildschirme, assets/js/nav-fit.js laeuft inline hinter dem Header, der Rand des Inhaltsrahmens ist das Token --frame-gutter; tests/nav-compact.test.mjs

#### Version 3.56.1:

1. Toolbox und Databox, Darstellung "hub": die Karten der Bereiche stehen zwischen 48rem und 64rem (768 bis 1023 px) in zwei statt drei Spalten. Neben Icon und Anzahl blieb dem Titel dort zu wenig Platz, laengere Namen wie "Suchmaschinen", "Generatoren" oder "Unterwegs" brachen mitten im Wort um

#### Version 3.56.0:

1. Einstellungen je Farbschema: Logo (Website-Informationen), Hintergrundbild und Schleier ueber dem Hintergrund (Hintergrundbild) sowie Hintergrundfarbe (Farben) lassen sich fuer das helle und das dunkle Schema eigen setzen. Leer gilt die gemeinsame Einstellung von WordPress. Lage, Groesse und Wiederholung gelten fuer jedes Bild
2. Die Seite bringt die Werte aller Schemata mit, die ein Besucher sehen kann (Automatisch, Umschalter), und waehlt per CSS - auch hinter einem Seiten-Cache. Das Logo und das Hintergrundbild des anderen Schemas laedt der Browser erst, wenn umgeschaltet wird; auf schmalen Bildschirmen nimmt jedes Schema sein kleines Bild. Die Ladeblende zeigt Bild und Farbe des Schemas
3. Schleier: im hellen Schema wie bisher 94 %, im dunklen von Haus aus keiner; beide einstellbar (0 bis 100 %). Er deckt jetzt per Deckkraft statt per Farbmischung, damit der eingestellte Wert auch in Browsern ohne color-mix() gilt (dort war er bisher ganz deckend)
4. Customizer: Knoepfe "Vorschau im Farbschema" (Theme-Stil) zeigen die Vorschau hell oder dunkel, auch ohne Umschalter fuer Besucher; wer eine Einstellung eines Schemas aendert, sieht die Vorschau in diesem Schema. Besucher merken davon nichts
5. Suche im Kopf: neue Wahl "Pop-up im Farbschema der Seite" neben hell und dunkel. Die deutsche Uebersetzung von "Pop up light/dark" war falsch ("Helle/Dunkle vordefinierte Farbeinstellungen") und heisst jetzt "Pop-up hell/dunkel"
6. Schlagwort-Wolke: behaelt ihre Schriftfarbe, solange sie auf der Grundfarbe des Schemas 3:1 erreicht, sonst nimmt sie die Schriftfarbe der Seitenleiste; beim Umschalten baut sie sich neu auf
7. Profil der Website (strukturierte Daten): ohne gemeinsames Logo gilt das des eingestellten Schemas
8. tests/scheme-variants.test.php: Schemata je Modus, Rueckfall und Pruefung der Werte, Variablen fuer Hintergrund und kleine Bilder, feste Ebene, Ausgabe am body, Logos (eines oder zwei, sofort oder bei Bedarf), Schleier, Vorgaben = Rueckfaelle in tokens.css, Einstellungen der Vorschau
9. Uebersetzungen der neuen Texte in allen zwoelf Sprachen, "Light" und "Dark" (auch am Umschalter fuer Besucher) jetzt in allen

#### Version 3.55.3:

1. Akzentstil "Cursor": die Titel stehen wieder in der gewaehlten Schrift (die Festbreitenschrift aus 3.55.2 entfaellt, das Bereitzeichen ist wieder der schmale Winkel). Die eckige Anzahl und das Bereitzeichen an den Kaesten der Liste bleiben
2. Der Cursor selbst ist neu: in Ruhe ein leuchtender Unterstrich; wo der Besucher gerade ist (Karte, Kasten, Abschnitt unter der Ueberschrift), waechst er zum Block mit Bildzeilen und blinkt wie auf einem Roehrenbildschirm - hart an, weich nachleuchtend aus, nie ganz dunkel. Bei "weniger Bewegung" wird er zum Block, ohne zu blinken

#### Version 3.55.2:

1. Akzentstil "Cursor" sieht mehr nach Konsole aus: Titel von Abschnitten, Bereichen, Karten und Kaesten in Festbreitenschrift, davor das Bereitzeichen ">" (auch an den Kaesten der Liste), der Blockcursor etwas groesser, die Anzahl eckig und in Festbreitenschrift
2. Der Cursor blinkt nur noch dort, wo der Besucher gerade ist: in der Karte, im Kasten oder im Abschnitt unter der Ueberschrift (Maus darueber oder Fokus darin), am Blockstil "Abschnittsueberschrift" ueber der Ueberschrift selbst. Das dauerhafte Blinken an Abschnittsueberschriften aus 3.55.1 entfaellt

#### Version 3.55.1:

1. Akzentstil "Cursor": der Cursor an Abschnittsueberschriften (auch am Blockstil "Abschnittsueberschrift") blinkt jetzt immer, an Karten und Kaesten weiter nur, solange sie bedient werden. Wer im System weniger Bewegung eingestellt hat, sieht kein Blinken
2. Toolbox und Databox, Darstellung als Liste: der Knopf "App & offline" klebte an den Kaesten der Bereiche - er haelt jetzt 1rem Abstand, wenn ihm etwas folgt

#### Version 3.55.0:

1. Akzentstil: sechs weitere Stile (Customizer, Theme-Stil > "Akzentstil"). Koordinatenrahmen: der Rand der Karte traegt Felder wie ein Planblatt, Buchstaben oben und Ziffern links; unter Abschnittsueberschriften eine Reihe Felder. Sternbild: jeder Bereich bekommt sein eigenes Sternbild, errechnet aus dem Namen; Abschnittsueberschriften das ihres Titels. Monogramm: der Anfangsbuchstabe steht gross und nur als Kontur im Hintergrund der Karte und hinter der Abschnittsueberschrift. Schichten: hinter der Karte liegen ein bis drei weitere Blaetter - mehr, je groesser der Bereich im Vergleich zum groessten ist. Halbton: ein Punktraster laeuft aus der Kartenecke aus. Schraffur: eine schraffierte Ecke unten rechts wie eine Schnittflaeche
2. Koordinatenrahmen, Sternbild und Monogramm bringen eigenes Markup mit (djs_accent_card_markup(), djs_accent_heading_markup()), Schichten eine Klasse an der Karte (djs_accent_card_class(), neues Argument "max" der Bereichskarte: Anzahl des groessten Bereichs). Wie bisher nur beim gewaehlten Stil und fuer Vorleser verborgen
3. tests/accent-style.test.php: Sternbild (Sterne von links nach rechts, alle auf der Flaeche, fuer denselben Namen immer gleich), Anfangsbuchstabe, Felder, Zahl der Blaetter, Klasse je Stil
4. Uebersetzungen der neuen Texte in allen zwoelf Sprachen

#### Version 3.54.0:

1. Akzentstil: fuenf weitere Stile (Customizer, Theme-Stil > "Akzentstil"), die die ganze Karte anfassen. Schriftfeld: jede Bereichskarte ist ein Zeichnungsblatt mit Schriftfeld (Bereich, Anzahl, Blatt "07 / 19"), Abschnittsueberschriften tragen ihre laufende Blattnummer. Binaerzaehler: die Anzahl der Tools leuchtet als Binaerzahl (69 = 01000101, daneben 0x45), in Abschnittsueberschriften deren laufende Nummer. Signatur: jeder Bereich bekommt statt des Icons ein eigenes Zeichen aus 5 x 5 Feldern, errechnet aus seinem Namen; Abschnittsueberschriften das Zeichen ihres Titels. Typenschild: genietete Platte, gepraegter Titel, die Anzahl im gestanzten Feld. Hoehenlinien: Linien wie auf einer topografischen Karte ziehen aus der Kartenecke
2. Schriftfeld, Binaerzaehler und Signatur zeigen Werte des Bereichs und bringen eigenes Markup mit - nur, wenn der Stil gewaehlt ist, und fuer Vorleser verborgen (die Werte stehen schon in der Karte): djs_accent_card_markup() in der Bereichskarte (template-parts/tool/area-card.php, neues Argument "total"), djs_accent_heading_markup() in djs_section_heading(). Blattnummern an Ueberschriften zaehlt das CSS (counter)
3. tests/accent-style.test.php: Klassen je Stil, Binaerziffern, Zeichen (spiegelbildlich, fuer denselben Namen immer gleich), Markup je Stil und Stelle, maskierte Namen
4. Uebersetzungen der neuen Texte in allen zwoelf Sprachen

#### Version 3.53.0:

1. Akzentstil: neue Auswahl im Customizer, Theme-Stil > "Akzentstil". Sie bestimmt, wie Kaesten, Karten und Ueberschriften in Themefarbe gezeichnet werden. Vorgabe ist "Klassisch" - der bisherige Stil mit farbiger Kante links und Trennlinie mit Balken und Raute; ohne Umstellung aendert sich nichts
2. Zwoelf neue Stile ersetzen Kante und Balken/Raute. Familie "Zeichen" setzt ein Zeichen unter Abschnittsueberschriften, Kartenkoepfe und an Zitate: Lichtlinie, Messskala, LED-Reihe, Puls, Bemassung, Leiterbahn, Morsezeichen (DJS), Pegel. Familie "Fassung" fasst Karten und Titel ein: Eckwinkel, Schnittkante, Passkreuze, Cursor. Alle zeichnen in der Themefarbe und folgen dem hellen und dunklen Schema
3. Betroffen sind die Abschnittsueberschrift (Startseite, Team, Blockstil "Abschnittsueberschrift" in allen drei Ausrichtungen), Zitate, die Leistungskarte Variante 3 und die Toolbox (Bereichskarten der Darstellung "hub", Kaesten der Liste, Ueberschrift eines Bereichs). "Mehr aus ..." steht in den neuen Stilen ohne Kante und ohne Linie, wie "Aehnliche Tools". Die Fuehrungslinien an Kommentar-Antworten und Untermenues bleiben
4. Aufbau: Stile als Daten in functions/theme/accent_style.php (Name => Familie, Namen fuer den Customizer), Aussehen in src/css/accent.css. Am body (im Block-Editor am html) stehen accent-new, accent-<Familie> und accent-<Name>; ein Stil der Familie "Zeichen" liefert nur Werte (--mark-h, --mark-start/-mid/-end, wahlweise Maske und Form). tests/accent-style.test.mjs: jeder Selektor beginnt mit einer .accent-Klasse, PHP und CSS kennen dieselben Stile, jeder Stil hat einen Namen
5. Uebersetzungen der neuen Texte in allen zwoelf Sprachen

#### Version 3.52.0:

1. Spamschutz fuer Kommentare: Abgewiesene werden gezaehlt - gesamt, je Grund (Lockfeld ausgefuellt, Schluessel fehlt) und je Tag fuer die letzten 30 Tage. Die Zahl steht im Backend ueber der Liste der Kommentare ("... abgewiesen seit ..., davon ... in den letzten 30 Tagen") und im Dashboard unter "Auf einen Blick". Je Website eine Option (djs_comment_guard_stats, nicht automatisch geladen), ein Schreibzugriff je Abweisung. tests/comment-guard.test.php prueft den Zaehler mit

#### Version 3.51.0:

1. Spamschutz fuer Kommentare: Kommentare von Programmen werden abgewiesen, bevor WordPress sie anlegt - sie erreichen weder die Datenbank noch Akismet. Neuer Schalter im Customizer, Allgemeine Einstellungen > "Automatische Kommentare abweisen" (Vorgabe: an). Zwei Pruefungen, ohne Captcha, ohne Cookie, ohne fremden Dienst: ein Lockfeld, das Menschen nicht sehen, und ein Schluessel in einem versteckten Feld, den erst ein Skript im Browser eintraegt, sobald jemand das Formular benutzt. Programme, die wp-comments-post.php direkt ansprechen, haben ihn nicht. Der Schluessel haengt an Beitrag und Website, nicht an der Zeit - die Seite darf aus dem Seiten-Cache kommen
2. Geprueft wird nur das Kommentarformular und nur bei Besuchern, die nicht angemeldet sind. Pingbacks, die REST-Schnittstelle und Kommentare anderer Plugins (Jetpack Carousel) bleiben, wie sie sind. Wer abgewiesen wird, bekommt eine Seite mit dem Grund und einem Link zurueck (Status 403). Besucher ohne JavaScript koennen nicht mehr kommentieren; das Formular sagt es ihnen. Filter djs_comment_guard_enabled, djs_comment_guard_reject (Urteil aendern), Aktion djs_comment_guard_rejected (mitzaehlen)
3. Regeln in DJS_Comment_Guard (ohne WordPress pruefbar), tests/comment-guard.test.php. Das Lockfeld sagt Agenten (WebMCP), dass es leer bleibt

#### Version 3.50.0:

1. Die Website fuer KI-Agenten: neuer Schalter im Customizer, Allgemeine Einstellungen > "KI-Agenten die Website erschliessen" (Vorgabe: an). Eine Website, die Suchmaschinen aussperrt (Einstellungen > Lesen), bietet auch Agenten nichts an. Filter djs_agent_discovery_enabled. Anlass sind die Pruefungen "Agentic Browsing" in Lighthouse (llms.txt, ARD-Manifest, WebMCP)
2. /llms.txt: Ueberblick in Markdown nach llmstxt.org - Titel, Kurzbeschreibung (Anfang des Profiltexts, sonst der Untertitel), Sprache, das Hauptmenue, die zehn neuesten Beitraege, Toolbox und Databox mit ihren Bereichen, dazu Feed, Sitemap und die Anleitung. Die Datei gibt es nicht auf der Platte: das Theme beantwortet die Adresse, je Seite des Netzwerks mit deren Inhalt, ohne Rewrite-Regeln. Filter djs_agent_sections, djs_agent_endpoints, djs_agent_document
3. /.well-known/ard.json: Manifest nach Agentic Resource Discovery v0.91, im <head> als rel="ard" verlinkt. Es nennt, was die Website wirklich hat: eine Anleitung fuer Agenten (/.well-known/agent-skills/site-guide/SKILL.md, Typ application/agent-skills+md) mit den Wegen zu den Inhalten - Ueberblick, Suche als JSON, Katalog der Toolbox, Feed, Sitemap - und den Werkzeugen im Browser. MCP-Server oder Agenten betreibt die Website nicht, also steht dort keiner. Filter djs_agent_ard_entries
4. Formulare als Werkzeug (WebMCP, deklarativ): Suche (Header, Suchformular, Suchblock), Kommentarformular und Kontaktformular tragen toolname und tooldescription. Nur die Suche darf ein Agent selbst absenden (toolautosubmit) - Kommentar und Nachricht fuellt er aus, absenden muss der Besucher. Jedes Werkzeug gibt es je Seite einmal: von mehreren Suchformularen traegt das erste den Namen. Das Lockfeld des Kontaktformulars sagt dem Agenten, dass es leer bleibt
5. Werkzeuge per Skript (WebMCP, imperativ): assets/js/agent.js meldet find_content (Beitraege und Seiten finden), find_tool (Rechner und Tabellen der Toolbox finden) und get_site_overview (die llms.txt) an - alle nur lesend. Geladen wird es nur in Browsern, die Werkzeuge annehmen; alle anderen Besucher laden nichts. Filter djs_agent_tools
6. Namen, Beschreibungen und Eingaben der Werkzeuge stehen als Daten in functions/theme/agent-tools.json, der Aufbau der Dokumente in DJS_Agent_Discovery (ohne WordPress pruefbar). Texte fuer Agenten sind englisch und nicht uebersetzt. tests/agent-discovery.test.php: Adressen, llms.txt, Anleitung, Manifest, Werkzeuge, und dass jedes Werkzeug eine Umsetzung in agent.js hat

#### Version 3.49.0:

1. Profil der Website (Unternehmen oder Person): neuer Bereich im Customizer, "Profil (Unternehmen oder Person)". Die Angaben werden einmal gepflegt und zweimal gezeigt - Art (Person, Organisation, lokales Unternehmen, Dienstleister, Steuerberatung, Kanzlei, Arztpraxis, Ladengeschaeft), Name, weiterer Name, Berufsbezeichnung, Text, Bild, Telefon, E-Mail, Anschrift, Gruendung, Gruender, Profile an anderer Stelle. Ohne gewaehlte Art gibt es kein Profil, und nichts aendert sich
2. Strukturierte Daten: Die Startseite traegt das Profil als JSON-LD im <head> (schema.org, Typ nach der gewaehlten Art, @id <Startseite>#profile). Hinein kommt nur, was angegeben ist; Gruendung und Gruender gehoeren zum Unternehmen, die Berufsbezeichnung zur Person; die Beschreibung ist der Anfang des Textes ohne HTML (hoechstens 300 Zeichen), das Logo das der Website. Bisher gab das Theme auf der Startseite nichts zum Betreiber aus. Filter: djs_site_profile (Angaben), djs_site_profile_schema (fertige Daten), djs_site_profile_schema_enabled (false = keine Ausgabe, etwa wenn ein SEO-Plugin dasselbe liefert)
3. Neuer Abschnitt "profile" der Startseite: Ueberschrift (eigene oder der Name), Karte mit Bild, Text, auf Wunsch Anschrift, Telefon und E-Mail, und ein Knopf zu einer Seite mit mehr. Einschalten und anordnen im Layout-Manager (Post-Types-Plugin ab 1.27.2). Ohne Text und Bild bleibt er weg
4. Der Text hat im Customizer den kleinen Editor von WordPress (fett, kursiv, Listen, Link) - neues Steuerelement DJS_Editor_Customize_Control. Ohne den Editor bleibt ein Textfeld, das HTML annimmt
5. Die Arten stehen als Daten in functions/theme/site-profile-types.json, der Aufbau der strukturierten Daten in DJS_Site_Profile (ohne WordPress pruefbar). tests/site-profile.test.php: Arten und ihre Bezeichnungen, strukturierte Daten je Art, Eingaben (Adressen, Datum, Text), und dass jedes Feld eine Einstellung mit Vorgabe hat

#### Version 3.48.13:

1. Inhaltsabschnitt der Startseite (Abschnitt "content" im Layout-Manager, Seite unter Homepage-Einstellungen > "Seite fuer den Inhaltsabschnitt") im Aufbau der anderen Abschnitte: der Titel der gewaehlten Seite als Abschnittsueberschrift mit Trenner, darunter der Inhalt in einer Karte wie auf der Seite selbst. Bisher stand der Text ohne Ueberschrift und ohne Flaeche direkt auf dem Hintergrund. Gedacht fuer Text ueber das Unternehmen oder die Person. Filter djs_home_content_heading (false) laesst die Ueberschrift weg. Enthaelt die Seite einen "Weiterlesen"-Block, zeigt die Startseite wie bisher nur den Teil davor und den Knopf zur ganzen Seite

#### Version 3.48.12:

1. Toolbox und Databox mit nur einem Bereich zeigen die Ansicht dieses Bereichs, wie man sie in der Darstellung "hub" nach der Wahl eines Bereichs sieht: die Tools als dichte Karten je Unterbereich, die Unterbereiche als Filter darueber, ohne eigene Ueberschrift. Das gilt jetzt in jeder eingestellten Darstellung - mit nur einem Bereich nimmt die Uebersicht immer "hub" (djs_tool_overview_style). 3.48.11 hatte in Liste, Kacheln und Reitern stattdessen je Unterbereich einen Kasten gezeigt; das war nicht gemeint. Seitenbanner, Pfad und die Ansicht "Neu" richten sich nach derselben Regel. Mit zwei und mehr Bereichen aendert sich nichts

#### Version 3.48.11:

1. Toolbox und Databox mit nur einem Bereich: Die Uebersicht zeigt ihn gleich so wie die Ansicht eines Bereichs - in den Darstellungen Liste, Kacheln und Reiter je Unterbereich ein Kasten, in der Darstellung "hub" die Tools als dichte Karten mit den Unterbereichen als Filter und dem Namen des Bereichs als Ueberschrift. Bisher stand dort ein einzelner Kasten bzw. eine einzelne Karte, hinter der die Tools erst nach einem Klick kamen. Titel, Adresse und strukturierte Daten bleiben die der ganzen Uebersicht, "Alle zeigen" entfaellt, die Ansicht "Neu" bleibt erreichbar. Der Pfad nennt in der Darstellung "hub" dann nur die Zahl der Tools, nicht "Bereiche (1)". Mit zwei und mehr Bereichen aendert sich nichts

#### Version 3.48.10:

1. Statische Analyse des PHP-Codes in der CI: PHPStan (Stufe 5, geprueft gegen PHP 8.0 als aelteste unterstuetzte Version) liest das Theme zusammen mit den DJS-Plugins, auf denen es aufbaut - die CI checkt sie dafuer daneben aus, wie sie in einer WordPress-Installation liegen. Bisher pruefte die CI PHP nur auf Syntax und mit den eigenen Tests. Einrichtung: composer.json (nur Entwicklungswerkzeuge, das Theme braucht weiter kein Composer), phpstan.neon.dist, Aufruf "composer stan"
2. Was die Analyse fand, ist behoben: Die Anhangseite benennt den aktuellen Beitrag ausdruecklich als globale Variable; die Projekt-Uebersicht ueberspringt Zuordnungen ohne Beitrag; die Farbwahl im Customizer nennt ihre Einstellung nicht mehr in einer Form, die WordPress so nicht beschreibt; Autoren-Links bekommen die Nummer des Autors als Zahl, Vorlagenteile ihren Namen als Text; toter Code in contains_page_templates(), im Kontextmenue-Modus und beim Zuruecksetzen des Menue-Zwischenspeichers ist entfernt. An der Ausgabe aendert sich nichts (31 Seiten auf Dev vor und nach der Aenderung verglichen)
3. Die Shortcode-Hilfe im Backend wurde mit einem blossen Dateinamen eingebunden (functions/shortcodes/shortcodes.php) - gesucht wird der zuerst im Arbeitsverzeichnis. Jetzt mit __DIR__. Die Pruefung in tools/check.mjs uebersah die Stelle, weil der Aufruf hinter einem if in derselben Zeile stand; sie findet solche Aufrufe jetzt ueberall in der Zeile
4. Neuer Filter djs_recaptcha_keep_pages: Seiten (ID oder Kurzname), auf denen reCAPTCHA auch ohne Kontaktformular geladen bleibt. Die Liste stand bisher leer und fest im Code
5. "Tested up to" auf WordPress 7.2 gesetzt (Dev laeuft darauf)

#### Version 3.48.9:

1. Seitenschrift nach Zeichenbereichen geteilt: El Messiri bringt neben den lateinischen auch kyrillische und arabische Zeichen mit, jede der vier Staerken war deshalb 42 kB gross. Jede Staerke liegt jetzt in zwei Dateien (latin, ext), das Stylesheet nennt zu jeder ihren Bereich (unicode-range) - der Browser laedt nur, was auf der Seite vorkommt. Eine deutsche oder englische Seite holt je Staerke 20 statt 42 kB, bei vier Staerken 79 statt 171 kB; die vorab geladene Datei ist halb so gross. Kyrillischer oder arabischer Text laedt seine Datei wie bisher in derselben Schrift nach, es faellt kein Zeichen weg. Am Schriftbild aendert sich nichts (gleiche Zeichen, gleiche Laufweite - im Browser nachgemessen). Die ungeteilten Dateien bleiben im Theme
2. tools/font-ranges.json nennt Bereiche und Schriften, tools/font-ranges.py erzeugt daraus die Dateien (Python mit fonttools; nur noetig, wenn eine Schrift dazukommt) und bricht ab, wenn ein Zeichen der Schrift in keinem Bereich laege
3. tests/font-faces.test.mjs prueft alle Stylesheets der Seitenschriften: jede genannte Datei liegt im Theme, die Bereiche ueberschneiden sich nicht, das Stylesheet nennt zu jeder geteilten Datei genau ihren Bereich, "latin" steht vorn (diese Datei wird vorab geladen)

#### Version 3.48.8:

1. Kleine Ruckler beim Scrollen: Aenderte sich waehrend des Scrollens irgendwo eine Klasse - der Header schrumpft, ein Karussell wechselt -, berechnete der Browser die Stile der ganzen Seite neu, und ein Bild fiel aus. Schuld waren drei Selektoren: eine Regel von daisyUI fuer das Typography-Plugin (.prose, vom Theme nicht genutzt; "[class~=not-prose] *" haengt jedes Element an die Klassenliste aller Vorfahren), eine fuer den Fokusrahmen von Dropdowns (":has(~ [class*=dropdown-content])") und eine eigene fuer die Reiter des Menues ("*" hinter einem :has()). Die beiden von daisyUI nimmt der Build heraus (neu: tools/dist-css.mjs, den Fokusrahmen regelt ".dropdown > .dropdown-content:focus"), die eigene nennt Link und Aufklapp-Knopf beim Namen. Gemessen in Chrome: Klassenwechsel am body 0,2 statt 13 ms, an anderen Elementen 0,1 statt 4 ms; lange Stilberechnungen waehrend eines Scrollwegs ueber die Startseite 1-2 statt 37. Am Aussehen aendert sich nichts
2. Karussells ruhen ausserhalb des Fensters: Der automatische Wechsel lief weiter, auch wenn der Slider laengst weggescrollt war, und kostete bei jedem Schritt Stilberechnung und Malen. Zurueck im Fenster laeuft er weiter. Punkte, Pause-Knopf und inert werden nur noch geschrieben, wenn sich ihr Zustand aendert
3. Fester Header: Die Variablen am <html> (--page-w, --header-h, --sticky-offset) werden nur bei neuem Wert geschrieben. --sticky-offset (Abstand fuer Sprungziele) folgte bisher der Hoehe des Headers Bild fuer Bild, waehrend er schrumpft - jeder Zwischenwert war eine Stilberechnung der ganzen Seite. Er wird jetzt einmal nach dem Uebergang gesetzt und richtet sich nach dem verkleinerten Header
4. tests/style-recalc.test.mjs prueft das gebaute Stylesheet auf solche Selektoren, den Nachlauf und die Schreibstellen in den Skripten

#### Version 3.48.7:

1. Schriftgroesse und Farbschema des Besuchers gelten fuer alle Sprachfassungen: Der Browser merkte sich beides im Speicher der Adresse (localStorage). Laeuft eine Sprache unter eigener Subdomain (en.example.org), hatte sie ihre eigene Einstellung - wer in einer Fassung die Schrift groesser oder kleiner gestellt hatte, sah dort einen breiteren oder schmaleren Inhaltsrahmen als in der anderen. Beides liegt jetzt in Cookies (djs-font-size, djs-color-mode, ein Jahr); die gemeinsame Domain nennt der Filter djs_prefs_cookie_domain (das Multilingual-Plugin ab 0.10.1), ohne ihn gilt die Einstellung wie bisher fuer die aufgerufene Adresse
2. Fruehere Eintraege im Speicher ziehen beim naechsten Aufruf in das Cookie um. Nimmt der Browser keine Cookies an, bleibt es beim Speicher der Adresse
3. tests/visitor-prefs.test.mjs laesst die Speicherung gegen einen nachgebauten Browser laufen: gemeinsame Einstellung zweier Subdomains, Umzug alter Eintraege, Zuruecksetzen, Browser ohne Cookies

#### Version 3.48.6:

1. Kopfbild der Unterseiten ("Parallax Header") ruckelte beim Scrollen, vor allem auf Telefonen: Das Skript schob das Bild erst nach jedem Scroll-Ereignis nach, es hing dem Scrollen ein Bild hinterher. Kann der Browser Animationen an die Lage eines Elements im Fenster koppeln (animation-timeline, Safari ab 26, Chrome, Edge), schiebt er das Bild jetzt selbst nach - im Takt des Scrollens und ohne Skript. Weg und Tempo sind unveraendert (das Bild laeuft mit 20 % des Tempos der Seite). Andere Browser schiebt theme.js wie bisher nach
2. Der Banner schneidet dafuer mit overflow: clip statt hidden ab (nur mit "Parallax Header"); zu sehen ist kein Unterschied
3. tests/touch-devices.test.mjs prueft die Kopplung des Kopfbilds

#### Version 3.48.5:

1. Scrollen und "Parallax Background" ruckelten seit 3.48.4: Der langsame Versatz aenderte bei jedem Scroll-Ereignis die Bildposition der festen Hintergrundebene, der Browser malte die fenstergrosse Flaeche jedes Mal neu. Die Ebene wird jetzt als Ganzes verschoben (transform) und liegt als eigene Flaeche im Compositor - Scrollen und Versatz malen sie nicht neu
2. Kann der Browser Animationen an den Scrollweg koppeln (animation-timeline: scroll(), Safari ab 26, Chrome, Edge), laeuft der Versatz dort ohne Skript im Takt des Scrollens und haengt dem Finger nicht nach; theme.js nennt nur die Laenge des Scrollwegs. Andere Browser verschiebt theme.js wie bisher je Bild. Das Bild behaelt dabei seine im Customizer eingestellte Lage (bisher sprang es beim Start des Skripts an den oberen Rand)
3. tests/touch-devices.test.mjs prueft, dass die Ebene verschoben und nicht neu positioniert wird

#### Version 3.48.4:

1. Safari auf iPhone und iPad (Issue #191): Das feste Hintergrundbild der Seite war dort stark vergroessert und unscharf. Safari kennt background-attachment: fixed auf diesen Geraeten nicht - das Bild lief mit der Seite mit und wurde bei "cover" auf die ganze Seitenhoehe aufgezogen. Ein festes Bild liegt jetzt in jedem Browser auf einer eigenen festen Ebene (.page-backdrop) hinter der Seite statt am body; sie ist so hoch wie das Fenster mit eingefahrenen Leisten, das Bild aendert seine Groesse beim Scrollen nicht. Der langsame Versatz "Parallax Background" bewegt diese Ebene. Mit "Mit Seite scrollen" bleibt das Bild wie bisher am body
2. Portfolio-Kacheln auf Geraeten ohne Zeiger (Telefon, Tablet): Titel, Text und Knoepfe lagen dauerhaft auf dem Bild - trug das Bild selbst Schrift (Logo), war beides nicht zu lesen. Das Bild bleibt jetzt frei, der Text steht als dunkler Fuss darunter (Startseite, Projektseite, verwandte Projekte); in einer Reihe sind die Kacheln gleich hoch. Mit Maus bleibt das Overlay beim Ueberfahren unveraendert
3. tests/touch-devices.test.mjs prueft beides: kein background-attachment: fixed am body und keines ohne Ruecknahme fuer Geraete ohne Zeiger, die Ebene mit Element, Klasse und Bild, der Kacheltext als Fuss

#### Version 3.48.3:

1. Call-out-Bereich im Customizer auch ohne das Post-Types-Plugin: Titel, Text, Button und Link des Call-outs (About-Seite, Kundenstimmen, Leistungen) liegen jetzt unter "Template settings" > "Call-to-Action area". Bisher bot sie nur das Post-Types-Plugin an (Leistungen > Call-to-Action) - ohne das Plugin zeigte die About-Seite den Bereich, aber niemand konnte ihn einstellen. Schluessel und Vorgaben bleiben im Setup des Themes, gespeicherte Werte gelten weiter. Das Theme meldet das mit add_theme_support('djs-wallstreet-pro-callout'); das Post-Types-Plugin bietet die Einstellungen ab 1.26.2 nur noch fuer aeltere Fassungen des Themes an
2. Die Datei custom_style_special.php wird mit __DIR__ eingebunden statt nur mit ihrem Namen: Ein Name allein wird zuerst im Arbeitsverzeichnis gesucht. npm run check meldet jetzt jedes include/require mit relativem Pfad
3. tests/customizer-defaults.test.php prueft den Call-out: vom Theme angemeldet, im eigenen Abschnitt, mit den Vorgaben des Setups, Theme-Support gesetzt. Neuer Text "Call-to-Action area" (de_DE, en_GB)

#### Version 3.48.2:

1. Customizer zeigt, was die Website zeigt: Bisher brachte jede Einstellung eine eigene Vorgabe mit, und 21 wichen von dem Wert ab, den die Website ohne gespeicherte Einstellung nutzt - die Schriftgroessen und -schnitte der Typografie (z. B. 13 statt 16px), die zweite E-Mail-Zeile der Kontaktseite (www.webriti.com), der Schalter fuer die Karte (eine E-Mail-Adresse als Vorgabe), der Button-Text des Call-outs, die Abschnitte der Startseite und sechs Texte und Werte aus dem Post-Types-Plugin. Jetzt traegt djs_customizer_setup_defaults() jeder Einstellung in wallstreet_pro_options die Vorgabe des Setups ein, das ihren Schluessel fuehrt - des Themes oder eines DJS-Plugins. Die 125 Anmeldungen des Themes bringen keine eigene Vorgabe mehr mit
2. Schalter, die das Setup mit "on" vorgab (Kontaktdaten im Kopf, Karte und Kontaktkarten der Kontaktseite, Call-out-Link im neuen Tab), sind jetzt true/false. Der Customizer speichert einen Schalter als "1", gefragt wurde aber nach "on": Einmal im Customizer gespeichert, galt der Schalter als aus - die Kontaktzeile im Kopf verschwand sogar, wenn er eingeschaltet war. Gespeichertes "on" gilt weiter
3. Typografie: Die Vorgaben der Schriftschnitte sind die Werte der Auswahl (400, 300, 500 statt SiteFontRegular ...), die der Schriftstile "normal". Titel, Beschreibung und Button des Call-out-Bereichs nehmen ihre Einstellungen jetzt an: das CSS las andere Variablennamen (--callout-title-size statt --callout-title-font-size), die drei Abschnitte im Customizer wirkten nie
4. Die Vorgaben fuer Logo und verkleinerten Header (Theme-Mods) stehen einmal in djs_theme_mod_defaults() fuer Ausgabe, Kopfbereich und Customizer. front_page_data steht nur noch im Setup des Post-Types-Plugins, aus dem die Startseite es liest. Fuenf Texte, die das Theme nicht mehr nutzt, sind aus der Uebersetzung entfernt
5. Team-Karte "Ueber uns": Die Symbole im hellen Schema sind #87888f statt #bdbec5 (3,4:1 statt 1,8:1). Beim Ueberfahren stehen Name, Rolle, Text und Symbole in der Schrift der Themefarbe statt fest in Weiss - die Rolle lag mit #ccc bzw. #06443c unter 3:1, bei einer sehr hellen Skin-Farbe stand weisse Schrift auf heller Flaeche
6. tests/customizer-defaults.test.php meldet die Customizer-Einstellungen des Themes an und prueft: keine eigene Vorgabe, eine im Setup, genau diese eingetragen, Schalter mit true/false, Auswahlen mit einer ihrer Optionen, Theme-Mods aus djs_theme_mod_defaults(), jede Typografie-Variable im CSS gelesen. tests/color-schemes.test.mjs prueft zusaetzlich den Kontrast fester Schema-Farben auf deckendem Grund

#### Version 3.48.1:

1. Farbmodus "Automatisch": Seitennavigation, Schlagwort-Wolke, Team-Karte "Ueber uns" und die Titel der Seitenleiste im Rahmen sahen bei hellem System aus wie im dunklen Schema - auf der Team-Karte stand weisse Schrift auf Weiss, im Rahmen weisse Widget-Titel auf heller Flaeche. Ihre Regeln fragten nach data-theme="wallstreet-light", und das fehlt im automatischen Modus. Umgekehrt bekamen Reiter und Gruppen der Werkzeug-Uebersicht bei dunklem System die hellen Flaechen
2. Diese Bausteine nehmen ihre Werte jetzt aus Tokens in tokens.css (--pager-idle-*, --tag-*, --team-*, --tool-*), im dunklen, hellen und automatisch-dunklen Block. Im dunklen und hellen Schema bleibt alles, wie es war; einzig der Name auf der ueberfahrenen Team-Karte ist im dunklen Schema #fff statt #f5f5f5 wie Text und Symbole daneben
3. tests/color-schemes.test.mjs prueft, dass der automatisch-dunkle Block jeden hellen Wert auf den dunklen zuruecksetzt (auch bei "Transparenz reduzieren") und dass ausser tokens.css und theme.css keine CSS-Datei nach dem Farbschema fragt. DESIGN.md beschreibt die Regel
4. Die ungenutzten Variablen --link-color_additional-* sind entfernt: Sie sollten die Skin-Farbe aufhellen, dunkelten sie aber ab, und seit 3.46.0 nutzt sie keine Regel mehr
5. Customizer: Die Voreinstellung der Farbauswahl kommt aus dem Theme-Setup (Dunkel, Skin-Farbe aus der Linkfarbe). Bisher zeigte der Customizer die feste Skin "Tuerkis dunkel" als gewaehlt, solange nichts gespeichert war; die Website nutzte da schon das dunkle Schema mit der eingestellten Linkfarbe

#### Version 3.48.0:

1. Blockstile fuer die Erkennungszeichen des Themes: Im Block-Editor stehen sie unter "Stile" zur Wahl, bisher brauchte es dafuer CSS-Klassen. Liste in functions/theme/block_styles.php
2. Gruppe "Glasflaeche": Glas wie die Kacheln, mit feiner Kante, Rundung und Schatten
3. Ueberschrift "Abschnittsueberschrift": Titel mit Kontur, darunter Linie, Balken und Raute in Themefarbe; links, mittig oder rechts nach der Textausrichtung
4. Galerie "Karten", "Karten: Zeichnungen", "Karten: quadratisch": Bildkarten wie .djs-bilder mit der Unterschrift unter dem Bild statt darueber - 4:3 beschnitten, ganz auf weissem Grund oder quadratisch. Bild "Karte" und "Karte: Zeichnung": eine Bildkarte, links oder rechts ausgerichtet im Textfluss. Im Druck bleiben Bild und Unterschrift zusammen
5. Button "Herunterladen", "Drucken", "Teilen": Glanz-Button mit Symbol und Farbe der Standardaktion. Kopieren, Speichern und Loeschen gibt es nur in den Werkzeugen, weil sie ein Skript brauchen
6. tests/block-styles.test.php prueft, dass jeder Stil registriert wird, Regeln fuer Website und Editor hat und deutsch bezeichnet ist. DESIGN.md beschreibt die Stile

#### Version 3.47.0:

1. Text in Themefarbe (Links, Titel, Rollen, Kontur-Buttons) wird wie die Flaechen seit 3.46.0 in PHP gerechnet: im selben Farbton so weit abgedunkelt (helles Schema) bzw. aufgehellt (dunkles), dass er auf der unguenstigsten Flaeche 4,5:1 erreicht - der hellen Kachel ueber einem schwarzen Bild bzw. der dunklen Inhaltsflaeche. Mit #00c2a9 wird daraus #007163 bzw. #5dd8c9. Bisher begrenzte das Theme nur die Helligkeit (hoechstens 55 % bzw. mindestens 80 % OKLCH); im hellen Schema lagen Links auf Glas damit bei 3,5 bis 4,1:1. Ausgabe als --link-color-text-light und --link-color-text-dark, im CSS --primary-text-on-light und --primary-text-on-dark; die Rechnung braucht keine relativen CSS-Farben mehr
2. Titel in Listen (Beitraege, Suche, Archive) im hellen Schema in dieser Textfarbe statt in der Skin-Farbe selbst (mit #00c2a9 bisher 2:1)
3. Brotkruemel im hellen Schema: dunkle Schrift ohne Kontur, Trenner, Startsymbol und aktuelle Seite in Themefarbe, die Leiste deckt wie die Kacheln (90 % statt 70 % Weiss). Bisher weiss mit grauer Kontur, etwa 1,4:1. Das dunkle Schema bleibt
4. tests/theme-colors.test.php prueft die Textfarben fuer 8 Farben in beiden Schemata und rechnet die beiden Flaechen aus den Glas-Tokens in tokens.css nach. DESIGN.md und ACCESSIBILITY.md beschreiben die Rechnung

#### Version 3.46.1:

1. Buttons mit data-action (Speichern, Fertig, Herunterladen gruen; Zuruecksetzen, Loeschen rot) sind wieder gruen bzw. rot. Seit 3.46.0 waren sie in Themefarbe, weil die Flaechen-Tokens schon am :root aufgeloest sind und ein lokal gesetztes --color-primary sie nicht mehr erreicht. Die Farben stehen jetzt als --action-ok und --action-danger mit ihren Flaechen in tokens.css (unter der Glanzkante #127036 bzw. #c72727, 4,5:1)
2. tests/theme-colors.test.php prueft, dass diese Flaechen der Rechnung entsprechen und keine Regel --color-primary lokal setzt, ohne auch die Flaechen zu setzen

#### Version 3.46.0:

1. Flaechen in Themefarbe mit Schrift darauf werden im selben Farbton so weit abgedunkelt, dass weisse Schrift 4,5:1 erreicht - bei hellen Linkfarben mit schwarzer Schrift entsprechend aufgehellt. Das betrifft Buttons, Reiter, den aktiven Menuepunkt, Topbar, Seitenzahlen, Plaketten, Kreise mit Icon, offene Akkordeon-Titel, den Datei-Knopf und die Baender ueber Fotos. Mit dem Customizer-Standard #00c2a9 wird die flache Flaeche #008674, die unter der Glanzkante #006e60; bisher stand weisse Schrift dort auf 2,3:1. Linien, Fokusrahmen, Punkte und Toenungen sowie Links und Text in Themefarbe bleiben, wie sie sind
2. Die Farben rechnet PHP aus der Linkfarbe (djs_theme_surface_color() in functions/theme/theme_colors.php) und gibt sie als --link-color-surface und --link-color-surface-shine aus; das CSS nimmt sie als --primary-surface, --primary-surface-shine und --primary-surface-glass (tokens.css). Auch im Block-Editor
3. Glanz-Buttons haben unter dem Verlauf die dunklere Randfarbe statt Transparenz: Im hellen Schema schien sonst Weiss durch die Raender. Flaechen in Themefarbe werden beim Ueberfahren dunkler statt heller. Nicht gewaehlte Reiter sind nur noch ueber die Saettigung gedaempft, nicht mehr ueber die Deckkraft, die auch die Schrift blasser machte
4. Block-Editor: Ein Hintergrund aus der Palette ohne eigene Schriftfarbe bringt die passende Schrift mit; bisher stand im hellen Schema dunkle Schrift auf "Theme: Surface dark". "Theme: Primary" wird dann zur abgedunkelten Flaeche, im Button-Block zu der unter der Glanzkante, helle Palettenfarben bekommen am Button dunkle Schrift. Links darin nehmen die Themefarbe passend zum Grund, auf Primaer- und Akzentfarbe die Schrift der Flaeche mit Unterstreichung. Selbst gewaehlte Schrift- und Linkfarben bleiben
5. Helles Schema mit Rahmen: Auf der Startseite aus Abschnitten liegt ueber dem Hintergrundbild derselbe Schleier wie ohne Rahmen (3.45.2). Bisher stand dort dunkle Schrift auf dem dunklen Bild
6. Footer: Links nehmen in beiden Schemata die Themefarbe fuer dunklen Grund - der Footer ist immer dunkel, im hellen Schema standen sie bei 2,5:1. Dafuer gibt es --primary-text-on-dark und --primary-text-on-light (tokens.css)
7. Testimonial-Band: Zitat und Name in der Schrift der Themefarbe; der Name stand bisher dunkel auf dem Band. Abspielknopf der Playlist auf der abgedunkelten Flaeche
8. Graue Schrift im hellen Schema #666666 statt #777 (Untertitel der Abschnitte, 4,48:1 auf Weiss) und #727272 (Seitenleiste, Schlagwortwolke, Team-Karten "Ueber uns")
9. tools/a11y.mjs pixel misst den Kontrast jedes Textes gegen die Bildpunkte dahinter, auch auf Verlaeufen, Glanzkanten, Glas und dem Hintergrundbild, wo axe nicht messen kann. tests/theme-colors.test.php prueft die Farbrechnung. DESIGN.md beschreibt die Flaechen-Tokens, ACCESSIBILITY.md das Ergebnis und die verbleibenden Grenzen

#### Version 3.45.2:

1. Helles Schema ohne Rahmen: Ueber dem Hintergrundbild liegt ein Schleier in der Grundfarbe, so deckend wie die Flaechen ueber Fotos (94 %, mit "Transparenz reduzieren" 98 %). Das Bild bleibt als Struktur zu ahnen. Bisher stand dunkle Schrift direkt auf dem dunklen Bild und war kaum zu lesen. Die Ladeblende bekommt denselben Schleier. Dunkles Schema, Rahmen und Block-Editor bleiben unveraendert
2. Ohne Rahmen (beide Schemata): Die Datums-Plakette steht an der Kante der Spalte, Titel und Text ruecken um ihre Breite ein. Bisher stand sie 30px weit drin und lag ueber dem Anfang von Titel und erster Zeile
3. "Transparenz reduzieren" im automatischen Farbmodus: Flaechen ueber Fotos werden wie in den festen Schemata deckender (98 %). Bisher blieb es dort bei 94 % (hell) bzw. 90 % (dunkel)
4. DESIGN.md beschreibt den Inhalt ohne Rahmen, ACCESSIBILITY.md die Behebung

#### Version 3.45.1:

1. Linkfarbe leer oder ungueltig gespeichert: Das Theme nimmt die Voreinstellung (#00c2a9) statt Schwarz. Bisher wurde aus einem leeren Wert ueberall #000000 - Links, Buttons, aktive Menuepunkte und "Theme: Primaerfarbe" im Block-Editor. Dasselbe gilt fuer eine unbekannte Skin-Auswahl
2. Customizer: "Leeren" im Farbwaehler der Linkfarbe setzt die Voreinstellung zurueck, alles andere als eine Hex-Farbe weist er mit "Der Wert ist ungueltig" ab. Bisher nahm er jeden Text an
3. Dreistellige Farben (#abc) werden zu sechs Stellen (#aabbcc), weil die Farbhelfer des Core-Plugins nur diese lesen - Kontrastfarbe und Abstufungen waren sonst falsch
4. tests/theme-colors.test.php prueft Farbpruefung, Customizer-Filter und den Rueckfall auf die Voreinstellung

#### Version 3.45.0:

1. Jede Suche hat fuer Bildschirmleser einen eigenen Namen: die Suche im Kopf "Website durchsuchen" (Vollbild-Suche und Aufklappfeld), ein Suchblock seine Beschriftung und in einem Widget-Bereich dessen Namen dahinter, z. B. "Suchen – Seitenleiste". Bisher hiessen die Suche im Dialog und der Suchblock in der Seitenleiste gar nicht und waren nicht auseinanderzuhalten. Ein Name, der schon am Block steht, bleibt
2. Startseite ohne Logo: Der Seitenname im Kopf ist keine zweite Hauptueberschrift (<h1>) mehr neben der des Sliders - jede Startseite bringt ihre eigene mit. Das Aussehen bleibt gleich
3. Punkte unter Karussells: Die Flaeche zum Treffen ist jetzt 24 x 24 px (WCAG 2.5.8), dafuer stehen die Punkte etwas weiter auseinander (14px statt 6px). Bisher war sie nur 16px breit
4. Absaetze und Bildunterschriften lassen kein einzelnes Wort allein in der letzten Zeile (text-wrap-style: pretty), wo der Browser es kann
5. ACCESSIBILITY.md beschreibt, was das Theme fuer die Barrierefreiheit tut, wie es geprueft wird und wo es Grenzen hat, mit dem Ergebnis des ersten Pruefdurchgangs. tools/a11y.mjs wiederholt die Pruefung gegen eine laufende Website: axe-core mit den Regeln der WCAG 2.2 A/AA, Tastatur und 400 % Zoom

#### Version 3.44.1:

1. Button-Block ist der Glanz-Button des Themes wie die Buttons im Inhalt und die Reiter: Verlauf in Themefarbe mit aufgehellter oberer Haelfte, Icon-Feld mit Pfeil, das sich beim Ueberfahren ueber den Button schiebt, Mindestbreite 250px. 3.44.0 hatte ihm den flachen Button aus der ersten Facelift-Phase gegeben, nicht den Theme-Button. Am Block eingestellte Farbe, Schriftgroesse, Breite, Rundung und Innenabstand gelten weiter; mit eigener Hintergrundfarbe ist er flach in dieser Farbe, Glanzkante und Icon-Feld bleiben
2. Stil "Kontur" des Button-Blocks: feine Kante und Schrift in Themefarbe, so hoch wie der Glanz-Button, beim Ueberfahren in Themefarbe gefuellt wie die Rahmen-Buttons des Themes
3. Schriftgroesse und Mindestbreite des Glanz-Buttons stehen als --btn-font-size und --btn-min-width in tokens.css; glass.css, blocks.css und theme.json nutzen dieselben Werte

#### Version 3.44.0:

1. Block-Editor bietet nur noch die Vorgaben des Themes an (theme.json): die Farben "Theme: ..." (jetzt deutsch benannt), die Schriftgroessen Klein, Mittel, Gross und Extragross nach den Ueberschriften im Beitrag (0,875rem, 1,25rem, 1,75rem wie eine Zwischenueberschrift, 2,2rem wie h1 im Beitrag), die Abstaende 2XS bis 2XL nach den Abstaenden des Themes (Mittel ist der Abstand zwischen zwei Bloecken, Gross der Innenabstand einer Flaeche, die grossen werden auf schmalen Bildschirmen kleiner) und die Schatten "Glas" und "Kachel" aus dem Glas-Design, im hellen Schema heller. Farben, Groessen, Abstaende und Schatten von WordPress stehen nicht mehr zur Auswahl. Gespeicherte Inhalte mit Farben oder Schatten von WordPress behalten sie; Schriftgroessen und Abstaende mit den Kennungen von WordPress (z. B. "Gross" oder Abstand 50) haben jetzt die Werte des Themes
2. Button-Block im Aufbau des Theme-Buttons: Themefarbe, Rundung der Buttons aus dem Customizer, Innenabstand und Schriftstaerke wie vorgesehen, "Kontur" mit Rand und Schrift in Themefarbe und gleich hoch. Bisher setzte sich auf der Website und im Editor die dunkle Pille aus den Vorgaben von WordPress durch, weil WordPress sie ausserhalb der CSS-Ebenen des Themes ausgibt. Dasselbe gilt fuer den Download-Knopf des Datei-Blocks
3. tests/theme-json.test.mjs prueft in npm run check: die Vorgaben von WordPress sind aus, die Kennungen gespeicherter Inhalte haben einen Wert, jede Variable des Themes in theme.json gibt es in src/css, jeder Name ist uebersetzt

#### Version 3.43.0:

1. Block-Editor zeigt Beitraege wie die Website: Schrift, Farben, Hell- oder Dunkel-Schema aus dem Customizer, Ueberschriften, Listen, Zitate, Tabellen, Trennlinien, Akkordeon, Reiter, Playlist und Theme-Buttons im Aufbau des Themes, die Flaeche in der Farbe der Inhaltsflaeche (mit Rahmen das Glas), "Links unterstreichen" und "Ziele markieren" wie eingestellt. Das Stylesheet entsteht aus denselben Quellen wie das der Website (assets/dist/editor.css) und steht im Editor hinter den Grundregeln von WordPress wie auf der Website. "Theme-Stile verwenden" in den Einstellungen des Editors schaltet es ab. Das bisherige, von Hand gepflegte assets/css/editor.css entfaellt
2. Kein "wp-block-styles" mehr: Die Zusatzstile von WordPress fuer Bloecke erreichten die Website klassischer Themes seit WordPress 6.9 nicht mehr, nur noch den Editor - dort zeigten sie Zitate, Trennlinien, Bildunterschriften und hervorgehobene Zitate anders als die Website
3. Bild, Tabelle, Einbettung und hervorgehobenes Zitat halten oben den Abstand des Themes zum Block davor - bisher klebte z. B. eine Tabelle an den Buttons darueber
4. Gruppe mit Hintergrundfarbe: Innenabstand wie bei Spalten mit Hintergrund, der Text klebte am Rand der Flaeche. Ein im Editor eingestellter Innenabstand gilt weiterhin

#### Version 3.42.0:

1. Neue Bloecke von WordPress (6.9 bis 7.2) im Aufbau des Themes statt im neutralen Grau von WordPress (src/css/blocks.css). Akkordeon und Details sehen aus wie der Akkordeon-Shortcode: feine Kante, getoente Flaeche, Titelzeile mit Hover-Flaeche, offen in Themefarbe, Pfeil expand_more, der sich beim Oeffnen dreht. Reiter sind Theme-Buttons mit dem Reiter-Symbol der Projekt-Reiter; wie bei den Reitern der Suche sind die nicht gewaehlten gedaempft und der gewaehlte leuchtet in Themefarbe. Formeln (MathML) stehen etwas groesser, Symbole in der Groesse der Material Icons und in Themefarbe. Die Playlist zeichnet die Wellenform in Themefarbe, der Abspielknopf sieht aus wie die Kaestchen im Kopf (Themefarbe, aufgehellte obere Haelfte, weisses Symbol), der laufende Titel und Hover mit der Flaeche des Akkordeons. Was im Editor am Block eingestellt ist (Abstand, Innenabstand, Farben, Schriftgroesse), gilt weiterhin
2. Druck: Akkordeon und Reiter stehen ganz auf dem Papier - jedes Feld offen, die Reiterleiste entfaellt, jedes Feld traegt den Namen seines Reiters als Ueberschrift. Die Playlist erscheint als Titelliste ohne Abspieler
3. Druck: Beim Akkordeon-Shortcode fehlte der Inhalt aller Abschnitte bis auf einen - seine Abschnitte bilden eine Gruppe, in der nur einer offen sein kann. Die Gruppe ruht jetzt bis nach dem Druck
4. Akkordeon-Shortcode und Details: Der Tastaturfokus liegt als Rahmen innen in der Titelzeile - aussen schnitt ihn die Kante des Eintrags ab

#### Version 3.41.2:

1. Karte eines Bereichs (Startseite, Uebersicht der Tools): Sie zeigt das Symbol, das am Bereich eingetragen ist (Tools > Bereiche, DJS-Wallstreet-Pro Post-Types ab 1.26.0). Ohne eingetragenes Symbol bleibt es wie bisher beim Symbol des ersten Tools mit einem, sonst beim Standard der Art. Symbolnamen aus Material Symbols oder Font Awesome, die bisher als leeres Kaestchen erschienen (z. B. bei "Gesundheit und Sport"), bringt das Plugin schon im Katalog auf einen Namen der Schrift

#### Version 3.41.1:

1. Fenster "Als App nutzen": Verbietet die Website den Service Worker (Content-Security-Policy ohne worker-src 'self'), steht dort jetzt "Diese Website lässt das Speichern auf diesem Gerät zurzeit nicht zu" statt "Bitte mit Netz noch einmal versuchen" - Netz hilft dann nicht. Scheitert das Einschalten, bleibt der Knopf bei "Offline speichern" (DJS-Wallstreet-Pro Post-Types ab 1.25.1 meldet den Grund und nimmt das Einschalten zurück; der Website-Zustand nennt, was in der Richtlinie fehlt)

#### Version 3.41.0:

1. Web-App (DJS-Wallstreet-Pro Post-Types ab 1.25.0): Knopf "App & offline" im Kopf jeder Uebersicht der Tools (im Hub unter den Leisten) und neben "Merken" unter jedem Tool. Er erscheint nur, wenn der Browser es kann, und oeffnet das Fenster "Als App nutzen" im Aufbau des Hinweis-Fensters: "App installieren", sobald der Browser es anbietet, auf iPhone und iPad der Weg ueber "Teilen", sonst der Hinweis auf das Menue des Browsers. Darunter "Offline speichern" mit der Zahl gespeicherter Seiten und dem belegten Speicher, eingeschaltet "Gespeicherte Seiten loeschen". Liegt die Seite auf dem Geraet, zeigt der Knopf einen Haken
2. Gemerkte Tools sind offline verfuegbar: tools.js meldet die Liste der Sterne bei jedem Aufruf und jeder Aenderung an die App, solange sie offline speichert
3. Ohne Netz steht unten auf jeder Seite das Glasschild "Offline - nur gespeicherte Seiten"
4. Farben der App aus dem Theme: Leiste in der Farbe der Links, Startbildschirm im Hintergrund der Seite. Der Katalog der Suche kommt ohne Netz aus dem Speicher der App

#### Version 3.40.5:

1. Sicherheit: SVG-Dateien, die ohne vorherige Bereinigung ins Upload-Verzeichnis geschrieben werden (wp_upload_bits - XML-RPC wp.uploadFile/metaWeblog.newMediaObject, Importe), werden nur noch angenommen, wenn die Bereinigung nichts Sicherheitsrelevantes entfernen muesste (Skript, Ereignisse, Verweise nach aussen, unbekannte SVG- oder HTML-Elemente). Sonst lehnt der Upload mit Hinweis auf die Mediathek ab. Bisher landeten solche Dateien unbereinigt in /uploads. Daten von Zeichenprogrammen (Inkscape, Illustrator ...) gelten nicht als sicherheitsrelevant, harmlose Dateien gehen weiter durch
2. Sicherheit/Last: Die Reiter der Suche laden fuer die Zaehlung nur noch ID und Beitragstyp der Treffer statt bis zu 2000 vollstaendiger Beitraege. Jeder neue Suchbegriff umgeht den Seiten-Cache - so liess sich die Datenbank mit wechselnden Begriffen stark belasten. Zahlen und Treffer bleiben gleich
3. Sicherheit: Kurzcode [tooltip] filtert das fertige Ergebnis noch einmal mit wp_kses_post. Stand das Wort in einem Attribut des Textes (title="..."), konnten die Anfuehrungszeichen des eingesetzten Links das Attribut beenden
4. Sicherheit: Der CSV-Export der Tool-Tabellen entschaerft Zellen, die Excel als Formel ausfuehren wuerde (= + - @ am Anfang), mit einem vorangestellten '. Zahlen wie -12,5 % bleiben Zahlen
5. Jede PHP-Datei des Themes bricht beim direkten Aufruf ab (defined("ABSPATH") || exit;) - bisher konnte ein Aufruf je nach Server-Einstellung Pfade in Fehlermeldungen zeigen. Das gilt auch fuer die Wartungsseite wp-content/maintenance.php, die bisher jedem direkt aufgerufen die 503-Seite zeigte: Drop-in-Version 2, ein Verwalter erneuert sie beim naechsten Aufruf des Backends. npm run check prueft das kuenftig fuer alle Dateien, Tests duerfen nur auf der Kommandozeile laufen
6. SECURITY.MD beschreibt, welche Versionen Korrekturen bekommen und wie Schwachstellen vertraulich gemeldet werden
7. Tests im Repository: tests/svg.test.php (SVG-Bereinigung und wp_upload_bits mit 31 Faellen, laeuft in der CI mit PHP 8.0 und 8.4) und tests/csv.test.mjs (CSV-Export, laeuft in npm run check)

#### Version 3.40.4:

1. Tabellen in Tools sortieren Zahlen in der Schreibweise der Seite: 1.234,5 auf Deutsch, 1,234.5 auf Englisch, 1 234,5 auf Franzoesisch, dazu technisch mit Punkt. Gelesen wird mit dem Zahlen-Baustein des Post-Types-Plugins (ab 1.24.0, window.djsNumber); ohne ihn bleibt es beim bisherigen Lesen. Geaendert: "1.234" ist auf einer deutschen Seite jetzt 1234 (bisher 1,234)

#### Version 3.40.3:

1. Beitraege, deren Name eine Zahl ist (/video/filme/42/), sind auch in einer Unterkategorie erreichbar. WordPress hielt die Zahl fuer die Seitenzahl eines Beitrags mit dem Namen der Kategorie und zeigte die Fehlerseite.

#### Version 3.40.2:

1. Mehrsprachigkeit: Die Umleitung der Kategorie-Kurzform auf die eigentliche Adresse vertraegt Sprachfassungen. Unter /en/ leitete eine Kategorie bisher endlos auf sich selbst um, weil ihre Adresse das Sprachkuerzel traegt, der verglichene Aufruf aber nicht mehr.

#### Version 3.40.1:

1. Sprachumschalter: Das Feld sieht jetzt aus wie die Aufklappmenues des Themes - Zeilen aus Text mit denselben Massen, Rundungen und derselben Hover-Flaeche, rechts das Kuerzel der Sprache, die aktuelle Sprache in Themefarbe. Die Ueberschrift und die farbigen Kaestchen mit dem Kuerzel entfallen. Die Weltkugel im Kopf hat die Themefarbe der Lupe

#### Version 3.40.0:

1. Sprachumschalter im Kopf: Ist das Plugin DJS Wallstreet Pro Multilingual aktiv und mehr als eine Sprache eingerichtet, steht neben der Suche ein Knopf mit Weltkugel. Er oeffnet ein Feld im Aufbau der uebrigen Kopf-Felder (Glas, Masse und Zeiten wie Suche und Barrierefreiheit) mit einer Zeile je Sprache - Kuerzel, Name, die aktuelle Sprache hervorgehoben. Gibt es die Seite in einer Sprache nicht, fuehrt die Zeile zur Uebersicht der Tools in dieser Sprache und sagt das dazu. Ohne das Plugin erscheint nichts
2. Tools im Menue: Die Adresse der Abfrage wird nicht mehr an die REST-Adresse angehaengt, sondern in ihren Pfad gesetzt - sie darf jetzt Parameter tragen (Sprache im Verzeichnis-Modus, einfache Permalinks)

#### Version 3.39.2:

1. Cookie-Hinweis mit WordPress-Toolbar (#163): Der Hinweis am oberen Rand lag fuer angemeldete Nutzer zur Haelfte hinter der Toolbar - er rueckt jetzt um ihre Hoehe nach unten

#### Version 3.39.1:

1. Formeln im Inhalt (LaTeX-Bilder, djs-fi, djs-formel): ohne die Rundung und den Schatten der Inhaltsbilder - die Rundung schnitt Zeichen an den Ecken an. Die Regel musste bisher jede Seite selbst mitbringen

#### Version 3.39.0:

1. Knoepfe fuer Standardaktionen (#159): Im Inhalt bekommen sie das Symbol ihrer Aktion statt des Pfeils - kopieren, Link kopieren, drucken, teilen, herunterladen, speichern, zuruecksetzen, loeschen. Herunterladen und Speichern sind gruen, Zuruecksetzen und Loeschen rot, die uebrigen bleiben in Themefarbe. Die Rueckmeldung nach dem Kopieren ("Kopiert", "Link kopiert") zeigt einen gruenen Knopf mit Haken. Die Werkzeuge bauen ihre Knoepfe per Skript und nur mit Beschriftung, deshalb erkennt theme.js die Aktion daran (auch nach dem Neuaufbau eines Ergebnisses); im eigenen Markup laesst sie sich mit data-action="copy|link|print|share|download|save|reset|delete|done" direkt setzen. Knoepfe mit eigenem Symbol, symbol-name oder einer Symbol-Klasse bleiben unveraendert
2. Cookie-Hinweis (#160): Der Schliessen-Knopf sitzt auf schmalen Fenstern oben rechts in der Ecke, der Text laeuft um ihn herum. Auf Telefonen zeigt das Plugin den Hinweis als schwebenden Kasten (Erkennung ueber die Browserkennung, nicht ueber die Breite) - dort stand der Knopf als eigene Zeile unter "Ablehnen" und "Akzeptieren"
3. Datums-Plakette (#158): In der schmalen Ansicht (Datum und Kommentare nebeneinander) waren links an den Ecken des Datums weisse Spitzen zu sehen - das Datum liegt dort ohne eigene Rundung an der Kante der Plakette

#### Version 3.38.0:

1. Cookie-Hinweis (GDPR-Framework): Statt der farbigen Leiste des Plugins erscheint er im Glas des Themes - dunkle bzw. helle Glasflaeche mit Linie in Themefarbe, Titel und Link in Themefarbe, Schrift des Themes. "Ablehnen" und "Akzeptieren" sind beide Theme-Buttons und gleich gewichtet (vorher war "Ablehnen" nur Text), der Schliessen-Knopf ist der rote aus dem Dialog und steht in der Zeile. Schmal: Titel und Schliessen oben, darunter Text, Link und das Knopfpaar ueber die ganze Breite

#### Version 3.37.0:

1. Skripte von Drittanbietern: Der Dialog oeffnet sich nicht mehr von selbst (ab DJS-Extensions 1.16.0). Solange nichts entschieden ist und auf der Seite ein Fremdskript gesperrt wurde, leuchtet stattdessen das Cookie-Symbol in Themefarbe - fuenfmal an- und abschwellend, danach ruhig; bei "Bewegung reduzieren" nur der ruhige Lichtrand
2. Der Dialog hat nur noch das eine Button-Paar (erlauben, ablehnen); die Regeln fuer die Fusszeile mit "alles akzeptieren/ablehnen" und das Warten des Dialogs auf die Schriften entfallen

#### Version 3.36.1:

1. Druck: Formeln (LaTeX-Bilder, djs-formel, djs-fi) stehen am Bildschirm hell auf dunklem Grund und waren auf Papier unsichtbar - im Druck jetzt umgekehrt zu Schwarz auf Weiss, ohne Flaeche, Rahmen und Rundung

#### Version 3.36.0:

1. Bilder im Dialog: Gezeigt wird die groesste Fassung mit Wasserzeichen, nicht mehr das Original ohne. Welche Groessen markiert sind, liest das Theme aus dem Wasserzeichen-Plugin (DJS Watermark je Bild, Image Watermark ueber seine Einstellung); beschnittene Formate (Banner, Quadrat) nur, wenn es keine Fassung im Seitenverhaeltnis des Originals gibt. Auch der Link des Bildes im Inhalt zeigt danach auf diese Fassung. Filter: djs_image_marked_sizes, djs_image_view_url
2. Beitragsbild in der Einzelansicht (Beitraege, Seiten, Tools): Ein Klick oeffnet es im Dialog statt auf der Anhang-Seite, und beim Ueberfahren zoomt es leicht wie die Bilder der Beitragskarten

#### Version 3.35.0:

1. Bilder im Inhalt: Ein verlinktes Bild, dessen Link auf die Bilddatei zeigt, oeffnet sich im Dialog statt als nackte Datei im Browser (Schliessen ueber Knopf, Escape oder Klick daneben). Bilder einer Bildreihe (djs-bilder) oder Galerie lassen sich im Dialog durchblaettern, die Beschriftung kommt aus der Bildunterschrift. Galerien mit dem Jetpack-Karussell bleiben bei diesem; das Skript wird nur geladen, wenn der Inhalt ein solches Bild hat

#### Version 3.34.0:

1. Bilder in Werkzeugen und Daten-Seiten: einheitliche Karten mit Unterschrift ueber die Klasse djs-bilder (ein div um mehrere figure). Varianten: --plan (Zeichnung ganz zeigen, weisser Grund), --quadrat, --drei (feste Dreierreihe), --paar (zwei Bilder, schmaler und mittig), --rechts und --links (ein Bild im Textfluss). Enthaelt ein Inhalt ein umflossenes Bild, beginnen Ueberschriften darunter. Im Druck bleiben Bild und Unterschrift zusammen

#### Version 3.33.0:

1. Aehnliche Beitraege/Tools: Ohne Beitragsbild nahm Jetpack irgendein Bild aus dem Inhalt - bei Tools etwa eine Formel, die auf Kachelgroesse gezogen unscharf dastand. Als Bild gilt jetzt nur noch das Beitragsbild (oder das Vorschaubild eines Videos); alle anderen bekommen die Platzhalterflaeche mit Symbol wie die uebrigen Kacheln ohne Bild. Filter: djs_related_content_image (#150)

#### Version 3.32.2:

1. Suche: Die Reiter folgen dem Theme-Button jetzt auch im Aufbau und im Takt - das dunkle Feld ist dasselbe ::before (gleiche Breite und Tiefe) und schiebt sich in 0.5s ueber den Reiter, bei kurzen wie langen gleich; vorher lief die Animation zu schnell

#### Version 3.32.1:

1. Suche: Die Reiter haben die Hover-Animation des Theme-Buttons - das dunkle Feld mit der Trefferzahl schiebt sich ueber den ganzen Reiter (auch bei Tastaturfokus)

#### Version 3.32.0:

1. Suche: Die Reiter haben die Form des Theme-Buttons (Verlauf, Glanzkante, abgedunkeltes Feld links); im Feld steht die Trefferzahl. Nicht gewaehlte Reiter sind gedaempft, der gewaehlte leuchtet in Themefarbe

#### Version 3.31.1:

1. Suche: Die Trefferzahlen in den Reitern stehen mittig in ihrer Plakette - die Schrift des Themes kennt nur Minuskelziffern, die unter die Zeile haengen; die Zahlen nutzen dort jetzt die Systemschrift

#### Version 3.31.0:

1. Suche: Reiter ueber den Treffern filtern nach Art - Alle, Toolbox, Databox, Beitraege, Seiten und weitere Beitragstypen, jeder mit seiner Trefferzahl (Adresse: ?s=...&in=<art>). Sie erscheinen nur, wenn die Treffer aus mindestens zwei Arten stammen. Filter: djs_search_groups

#### Version 3.30.1:

1. Suche: Die Zeile ueber den Treffern zeigt nur noch Trefferzahl und Suchwort, ohne eigenes Suchfeld - mit dem Feld im Kopf der Seite und dem in der Seitenleiste standen drei Suchen auf der Seite. Ohne Treffer bringt die Meldung weiterhin ihr eigenes Feld mit

#### Version 3.30.0:

1. Suche: Tools stehen in den Suchergebnissen als Tool da - eine Zeile mit Bild oder Icon, Box und Bereich ("Toolbox · Netzwerk"), Titel und Kurztext - statt als Beitrag mit Datum, Kommentarzahl, Autor und "Weiterlesen" (#142)
2. Suche: Der Kopf ueber den Treffern ist dieselbe Glasflaeche wie die Treffer darunter statt eines Bandes in Vollfarbe, auf dem der Such-Button verschwand; die Trefferzahl steht in Themefarbe (#142)

#### Version 3.29.0:

1. Tools am Telefon kuerzer: "Mehr aus ..." zeigt die verwandten Tools als Zeilen (Bild oder Icon links, Unterbereich und Titel rechts) statt als vier grosse Kacheln untereinander - rund 490 statt 1300 Pixel
2. Tools am Telefon: Das Kommentarformular steht eingeklappt da (nur die Titelzeile) und oeffnet sich beim Antippen. Ueber "Antworten", einen Link zum Formular oder zu einem Kommentar ist es sofort offen; ohne JavaScript bleibt es offen. Zusammen ist eine Tool-Seite am Telefon etwa ein Viertel kuerzer

#### Version 3.28.0:

1. 404: Ist die Seite umgezogen und ihr Name geblieben, wird dauerhaft (301) weitergeleitet statt die Fehlerseite zu zeigen - alte Links und Suchmaschinen-Treffer kommen wieder an. Nur wenn genau ein Ziel denselben Namen traegt (auch mit umgestellten Woertern aus der alten Adresse, z. B. .../fahrrad/felgenbelastung-berechnen/ -> felgenbelastung-berechnen-fahrrad); alles andere bleibt bei der 404-Seite mit Vorschlaegen. Filter: djs_404_redirect
2. Suche ohne Treffer: Die Seite zeigt dieselben Vorschlaege wie die 404-Seite - sie kennt auch die Tools der Schwesterseiten, die die Suche dieser Website nicht sieht
3. 404 in niedrigen Fenstern: Mit mehreren Vorschlaegen war die Meldung hoeher als die Seite, der Knopf "Zurueck gehen" wurde abgeschnitten. Die Liste rollt jetzt in sich (breit) bzw. die Seite wird entsprechend hoeher (schmal)
4. Wartungsseite im Stil des Themes statt der einen Zeile Text, die WordPress waehrend Aktualisierungen zeigt (Status 503, laedt sich selbst neu, deutsch/englisch). Das Theme legt sie als wp-content/maintenance.php ab, sobald ein Verwalter das Backend oeffnet; eine vorhandene fremde Datei bleibt unangetastet. Filter: djs_maintenance_dropin

#### Version 3.27.0:

1. Aehnliche Beitraege: Stehen in der Reihe Kacheln mit und ohne Vorschaubild, bekommen die ohne Bild eine Flaeche im selben Format mit dem Zeichen ihres Beitragsformats (Video, Bild, Galerie, Audio, Zitat, Link, Chat, Kurzmitteilung, Status, sonst Zeitung; bei Tools Werkzeug) in der Farbe der Format-LED. Hat keine Kachel ein Bild, bleibt es bei der schlichten Kachel mit Kante.

#### Version 3.26.1:

1. Einbettungen aus den Kurzbefehlen [zdf] und [iframe] fuellen wieder die Beitragsbreite im Seitenverhaeltnis 16:9. Bisher blieb der Player nach erteilter Einwilligung bei 600 x 338 links im Beitrag stehen (am Telefon 330 x 338), weil WordPress seine Regeln fuer Einbettungen nur mit einem echten Einbettungs-Block laedt.

#### Version 3.26.0:

    1. SVG uploads work without an additional plugin. Every SVG file is cleaned when it is
       uploaded: only elements and attributes of a positive list remain, references only within
       the file (at <image> an embedded raster image, at <a> a web address). Script, event
       attributes, foreignObject, external style sheets and references, processing instructions
       and comments are removed; files with entity declarations, compressed files (svgz), files
       not in UTF-8 and files that are no SVG are refused. If the plugin "Safe SVG" is active,
       it does the cleaning. Width and height are taken from the file for the media library.
       Before, SVG was blocked without that plugin (with a notice in the backend). Filters:
       djs_svg_upload_enabled, djs_svg_allowed_elements, djs_svg_allowed_attributes,
       djs_svg_max_bytes
    2. Backend: the toolbar no longer wraps into a second line that lay over the header of the
       editor - the same rule as on the website now also applies in wp-admin

#### Version 3.25.7:

    1. Page not found, wide screens: the darkening reaches down to the footer bar - a strip
       above the bar had remained without it

#### Version 3.25.6:

    1. Short pages could be scrolled although nothing followed: the closed sub-menus of the
       header are invisible but present - a long one (toolbox with many areas) reached below the
       end of the page. The page frame now clips downwards as well (overflow: clip, before only
       sideways). Open sub-menus are fitted into the window height and stay complete
    2. Page not found: the darkening hangs on the content and is exactly as high as it is,
       instead of a fixed screen height on the page frame - no empty strip between its end and
       the footer on narrow screens, no distance above the footer

#### Version 3.25.5:

    1. With the WordPress toolbar every short page could be scrolled by the height of the
       toolbar: page and frame were 100dvh high, but html is moved down by 32 px (46 px on
       narrow screens). Both now subtract that height (--adminbar-room)
    2. Page not found, wide screens: in a low window the picture of the header was taller than
       the screen and the page could be scrolled although nothing followed. The page now has
       exactly the visible height and cuts the picture off at the bottom; if the message itself
       does not fit, the page still scrolls

#### Version 3.25.4:

    1. Page not found: the box with the suggestions blurs what lies behind it more strongly
       (12 instead of 5 px) - the picture of the header runs through it

#### Version 3.25.3:

    1. Page not found: header, breadcrumb trail and arrangement as before 3.25.2 again - only
       the surplus height is gone. The content takes what contact bar, header and footer bar
       leave (and the admin bar, when logged in); on wide screens the page can no longer be
       scrolled although nothing follows. On narrow screens the whole footer follows below

#### Version 3.25.2:

    1. Page not found: the page fills the screen exactly. Its content was fixed at full screen
       height but starts below header and contact bar - the page was too tall by exactly that
       much and could be scrolled into nothing. Picture and message now share one grid cell;
       a long list of suggestions makes the page taller instead of running over the footer
    2. Page not found: no breadcrumb trail ("Home » Error 404")

#### Version 3.25.1:

    1. Page not found: the link to the toolbox is gone as well - it is in the header

#### Version 3.25.0:

    1. Page not found: the page suggests possible targets. The words of the requested address
       are compared with all tools of the network (a calculator may have moved to a sister
       site) and with posts and pages of this website. The last part of the address counts
       most, rare words more than everyday ones ("berechnen", "rechner"); requests of robots
       for files (/.env, /wp-login.php) get no suggestions. Filters: djs_404_suggestions,
       djs_404_stopwords, djs_404_min_score
    2. Page not found: the search field is gone - the search in the header knows more (tools)
    3. Page not found: text no longer runs under the tabs of the floating widgets on phones

#### Version 3.24.6:

    1. Touch devices: editable text areas of the code, DNS and text tools (12 to 14 px) and the
       fields of the network aggregation tool also have 16 px font size - no zoom under iOS.
       Read-only output fields keep their small monospace font

#### Version 3.24.5:

    1. Phones (up to 480 px): frame, border and padding of posts and pages are narrower -
       calculators and tables gain about 40 px of width (330 instead of 290 px at 390 px)
    2. Phones: "Back to top" is narrower and the cookie button sits closer to the corner -
       both covered buttons, units and the beginning of lines
    3. Touch devices: fields of older calculators, search and subscription field have 16 px
       font size - iOS zoomed into every smaller field and stayed zoomed
    4. Touch devices: larger hit areas for the notice symbol of a tool, the comments link,
       sorting and CSV download of tables and the view buttons of the drawings

#### Version 3.24.4:

    1. Tool hub on phones: the overview was about 1000 px wide and cut off on the right (search
       field, hits, tabs, tiles). A one-line text in a tile set the width of the whole grid; the
       columns of the overview and of the shelf may now shrink below their widest content
    2. Tool hub on phones: the short text of a tool card takes two lines at most, less padding
       in the groups; on touch devices the star "remember" has a hit area of 44 px

#### Version 3.24.3:

    1. Contact page: the map (Google Maps) is only loaded after consent, like every embedded
       frame in the content (DJS-Extensions, cookie consent). Until then the usual hint with
       its button stands in its place

#### Version 3.24.2:

    1. Consent window for external content on small screens: it lies above the cookie banner,
       which covered its title bar and close button on low windows and phones. On phones a
       narrower frame, smaller spacing and ragged text - all buttons fit without scrolling

#### Version 3.24.1:

    1. Classic block in the block editor: the "Theme Shortcode" window inserts again. WordPress
       7.1 isolates the page of the block editor (Document-Isolation-Policy); the window now
       carries the same policy when it is opened from there, otherwise the browser treated it
       as foreign and "Insert" had no effect

#### Version 3.24.0:

    1. Speed: the toolbox script (filter, favourites, hub, table tools) is its own file
       (assets/js/tools.js) and only loaded where there are tools; theme.js on every other
       page is a third smaller. The print view is its own style sheet (assets/dist/print.css,
       media="print"), which the screen neither waits for nor evaluates
    2. Classic editor: the "Theme Shortcode" window works again. It is served by WordPress
       (admin-ajax.php: logged in, nonce, right to edit posts or pages) with WordPress' own
       jQuery instead of a missing copy; its files can no longer be called directly. Button
       icon restored, "Grid system layout" form repaired
    3. Contrast: small labels in the tool overview (sub-areas, origin), the one-line text in
       the area tiles and placeholders of input fields reach 4.5:1 in both colour schemes
    4. Consent window for external content: opaque surface. Where the browser does not blur
       the background (seen in Firefox), the page text stood sharp behind the text of the window

#### Version 3.23.1:

    1. Speed: slimmer main menu - the arrow of a sub-menu is drawn by the style sheet instead
       of an inline SVG in every entry (250 bytes each), generated entries of the tool menu
       carry no WordPress classes and no id, and the toggle is named by aria-label. About a
       third less markup for a large menu on every page; looks and behaviour are unchanged

#### Version 3.23.0:

    1. Customizer "Enable Contextmenu" is a choice now: allowed, blocked on images only, or
       blocked on the whole page (the stored value of the former checkbox keeps working).
       Blocked on images only leaves links, text and the keyboard menu alone
    2. Accessibility: the opened menu on narrow screens takes the focus, the page behind it
       is inert, and closing returns the focus to the menu button
    3. Accessibility: the colour scheme switch works with the arrow keys (one tab stop);
       the lightbox dialog is named after the image; carousel dots have a 24 px hit area;
       search fields in widgets show a focus ring; four more animations respect "reduce motion"
    4. System setting "reduce transparency": glass without blur and with more opaque
       surfaces. Nothing changes for everyone else
    5. SEO: description and canonical are left to an SEO plugin when one is active (Yoast,
       Rank Math, AIOSEO, SEOPress, The SEO Framework, Slim SEO; filter djs_seo_plugin_active)
    6. SEO: pages without a description field use the beginning of their content; search
       and 404 carry no description instead of "name - tagline"; the fixed keyword "Blog"
       and the made-up generator tag are gone
    7. SEO: page 2 and following of a page with a blog template name themselves as canonical
    8. 404 page: search form and a link to the toolbox

#### Version 3.22.2:

    1. Speed: phones load the small page background only - the 1024 px file was used for the
       loading overlay alone, the page itself still fetched the full image
    2. Speed: the default images of the theme are smaller (page background 2560 px instead
       of 5184 px, 209 kB instead of 355 kB, with a 1024 px twin of 41 kB; header image
       234 kB instead of 441 kB)
    3. Speed: the font preload picks the regular weight of the site font - with five of the
       nine fonts (Roboto among them) it preloaded "Light" and found the body font late
    4. Speed: the Font Awesome v4 shims no longer block rendering
    5. Speed: only the banner image carries fetchpriority="high" (the logo and the featured
       image below a banner did as well)
    6. Speed: thumbnails of secondary loops (home sections) are loaded in one go instead of
       two queries per entry
    7. Fix: monospace text uses the bundled font "Anonymous Pro" (the name in the style sheet
       did not match the font file)

#### Version 3.22.1:

    1. Security: the structured data of the tool overview (JSON-LD) escapes "<", ">" and "&" -
       a tool title or area name could close the script block and inject markup
    2. Fix: a field in the address (?tab[]=...) no longer ends in an error 500 on the toolbox,
       on tool pages, in the portfolio template and in the contact form
    3. Fix: an emptied number field in the Customizer (button border-radius, breadcrumb
       position, content position) no longer breaks every page
    4. Fix: widget "Latest posts" - title, link, date and author of every row came from the
       wrong post (each row linked to the current page)
    5. Without the Core plugin the theme stops loading instead of failing with a fatal error:
       the admin stays usable and shows the notice, visitors get a maintenance message (503)
    6. Contact form: the signed time stamp expires after a day
    7. Tools: a page with a fixed area gives its own address in the structured data (it was
       relative); shortcode forms no longer use an undefined constant

#### Version 3.22.0:

    1. Tools (hub): new view "New" with the newest tools (100, filter djs_tool_newest_limit),
       one framed group per month - at ?view=new, named in the page banner ("Toolbox – New"),
       the browser title and the breadcrumbs (Start > Toolbox > New (100))
    2. Tools (hub): new tab "New" beside "Popular" with the eight newest tools and the way to
       the whole list. Both need Post-Types plugin 1.21.0 or newer (it puts the time of
       publication into the catalogue); with an older plugin nothing changes

#### Version 3.21.12:

    1. Tools: the numbers in the round counters sit in the middle in Firefox as well (it has
       no CSS text-box; the script measures the digits of the site font instead)

#### Version 3.21.11:

    1. Tools: the numbers in the round counters (areas, sub-areas, views) sit in the middle -
       with the site font they stood a good pixel too high

#### Version 3.21.10:

    1. Tools (hub): the area cards of the start view show one line of every tool's short
       text below its name

#### Version 3.21.9:

    1. Tools: the arrow behind "All in ..." on an area card sits on the line of the text
       (it hung slightly below)

#### Version 3.21.8:

    1. Tools (hub): the search field names the number of tools it searches
       ("Search 882 tools …") - also on a page with the template "Tools: hub"

#### Version 3.21.7:

    1. Tools: the breadcrumbs on the page of a sub-area name the area above it
       (Start > Toolbox > Netzwerk > IPv4)
    2. Tools (hub): the breadcrumbs of the start view also give the number of all tools
       (Start > Toolbox > Areas (14) · Tools (882))

#### Version 3.21.6:

    1. Tools (hub): the page of a sub-area (/netzwerk/ipv4/) opens with its field chosen
       instead of showing the whole area
    2. Tools (hub): without JavaScript an area no longer shows the hint about the star
       (there is no star then) - the shelf stays away unless it holds the popular tools

#### Version 3.21.5:

    1. Tools (hub): in the view of an area every sub-area is a framed group like the groups
       of the calculators - the name sits on the upper line of the frame
    2. Tools (hub): in the view of an area the page banner names the area ("Toolbox –
       Netzwerk"), as do the browser title and the breadcrumbs (Start > Toolbox > Netzwerk);
       the area below has no heading of its own and no number of tools - the fields of the
       sub-areas show the numbers. A page template with ?tab= keeps a heading: the centred
       section heading of the theme
    3. Tools (hub): the start view has no heading "Areas" any more - the breadcrumbs name
       it with the number of areas (Start > Toolbox > Areas (14))

#### Version 3.21.4:

    1. Tools (hub): when a single sub-area is chosen in the view of an area, its heading is
       left out - the chosen field above already names it

#### Version 3.21.3:

    1. Tools (hub): the fields of the sub-areas in the view of an area look like the tabs
       above (dark fields, the chosen one with a border in the theme colour)

#### Version 3.21.2:

    1. Tools (hub): the tabs "Popular / Remembered / Recently used" look like the tabs of the
       calculators (e.g. the stair calculator) - dark fields across the full width, the open
       one with a border in the theme colour

#### Version 3.21.1:

    1. Tools (hub): in the view of an area the tools are grouped by sub-area, each group
       with its own heading and number of tools; the fields above still show one sub-area
       only

#### Version 3.21.0:

    1. Tools: new layout "hub" for toolbox and databox (Toolbox > Settings, needs Post-Types
       plugin 1.20.0; page template "Tools: hub" works without it) - made for many tools:
       the start view shows a large search field, the lists "Popular", "Remembered" and
       "Recently used" and one card per area with its sub-areas and most used tools; the
       tools themselves are listed in the view of an area as compact cards, the sub-areas
       filter them
    2. Tools (hub): the search field searches the whole catalogue (the same list as the
       suggestions of the header search, fetched on first use) and shows the hits below it,
       each with area and a star to remember it; arrow keys walk through the hits, Enter
       opens the first one, Esc clears the field
    3. Tools (hub): "Recently used" lists the tools opened last - like the remembered tools
       it is kept in the browser only (localStorage), nothing reaches the server; the filter
       djs_tool_recent switches it off
    4. Tools (hub): the view of an area (?tab=...) is its own canonical address, the
       structured data of the start view lists the areas

#### Version 3.20.9:

    1. Tools: if a tool shows the head line with date and comments, the symbol for the notice
       sits at the right end of this line; without the line it stays in the corner of the text

#### Version 3.20.8:

    1. Tools: the symbol for the notice sits in the upper right corner of the text area now,
       never on the featured image; text flows past it, calculators and tables start below

#### Version 3.20.7:

    1. Tools: the symbol in the corner of a tool has no dark filling any more - only the red
       outlined sign with a fine shadow

#### Version 3.20.6:

    1. Tools: the notice tile shows the same red outlined sign as the symbol in the corner of
       a tool (before: blue info sign or yellow warning sign); the unused coloured left
       border of the tile is removed from the stylesheet

#### Version 3.20.5:

    1. Tools: the notice tile below a tool matches the other tiles - symbol as large as the one
       of the support section, text vertically centred next to it

#### Version 3.20.4:

    1. Tools: the symbol for the notice is the red outlined sign again; a dark filling
       inside the circle keeps it readable on bright images

#### Version 3.20.3:

    1. Tools: the symbol for the notice is easier to read - a small red disc with a white
       exclamation mark, still without box

#### Version 3.20.2:

    1. Tools: the symbol for the notice in the corner of a tool is unobtrusive now - only a
       small red outlined sign without box, slightly faded, full colour on hover and focus

#### Version 3.20.1:

    1. Tools: the dialog of the notice "without guarantee" is the standard window of the theme
       now, like consent and search - glass frame, title bar with the red close button, text,
       footer bar with the button "Understood"; it can be moved by its title bar
    2. Tools: the red symbol in the corner of a tool belongs to the family of the buttons for
       cookies and accessibility in the header - a small dark box with a glossy red button
    3. New reusable window for short messages: <dialog class="modal glass-dialog"> with
       .glass-dialog__box, __bar (__title, __close), __body and __foot

#### Version 3.20.0:

    1. Support section (donations): a small tile with a title, a sentence and up to three
       buttons, e.g. PayPal or a wish list. Customizer > Global options > Support (donations);
       off until it is enabled and at least one button has a label and an address
    2. Shown below every single tool (after "More from ...") and, if wanted, below every single
       post; anywhere else with the shortcode [djs_support], e.g. in a sidebar widget
    3. Plain links only - no script of a payment provider is loaded, so nothing is sent to
       third parties before a visitor clicks. Not printed

#### Version 3.19.0:

    1. Tools: notice "without guarantee" (post-types plugin from 1.19.0) as a tile of its own
       between a tool and what follows it - results without guarantee, errors possible; a
       stronger text with a warning sign in areas where safety is at stake
    2. Tools: alternatively or in addition a small red symbol in the upper right corner of the
       tool; a click opens the notice as a dialog. Chosen in the plugin (Toolbox > Settings >
       Notice below the tools). In print the notice always stands below the tool
    3. Buttons with data-dialog-open="<id>" open the dialog with that id

#### Version 3.18.9:

    1. Menu: the marking of the current page reaches the top entry again. On a tool only the
       group directly above it was marked, the area and "Toolbox" were not; on a table of the
       databox "Databox" was missing. WordPress finds the entries above the current page in
       the database - the entries of the tool menu do not exist there. A tool that is not
       shown in the menu marks its group, area and "Toolbox" as well
    2. Menu: on the overview of a tool area every group of the area was marked as the current
       page (they share the address of the area). Only the area is marked now
    3. Menu: on posts and their archives (category, tag, author, date) nothing was marked if
       the blog is a page with a blog template instead of the posts page of the WordPress
       settings. That page is marked now, unless another entry already belongs to the page

#### Version 3.18.8:

    1. Logged in on medium-width screens: if plugins add many entries to the WordPress toolbar,
       its right part (search, "Howdy ...") dropped into a second line and lay on top of the
       top bar of the page. The toolbar stays on one line now: the entries on the left move
       closer together and shorten their labels with "...", their dropdown menus are
       unchanged (issue #90)

#### Version 3.18.7:

    1. Logged in on small screens (up to 600px): the header stuck 46px below the upper edge
       after scrolling and the content ran through above it. WordPress no longer pins its
       toolbar there (it scrolls away with the page), but the header still kept the room for
       it. Visitors without a login were not affected (issue #88)

#### Version 3.18.6:

    1. Calculators with their own print sheet (e.g. the worksheet of maths exercises, button
       "Blatt drucken"): the print view kept the whole page visible, so the page was printed
       first and the sheet behind it - exercises and solutions of the page ended up on one
       sheet. Only the sheet is printed again, solutions on a page of their own (error since
       3.18.1)

#### Version 3.18.5:

    1. Loading screen appeared twice when changing pages: if the next page came quickly (from
       the cache), the screen was only half faded in at the moment of the change - it was not
       carried over, vanished and faded in a second time on the new page. It is now carried
       over as soon as it is visible at all and continues fading in from the same opacity

#### Version 3.18.4:

    1. Print view of the tool overview (toolbox, databox): the areas follow each other across
       the full width, their lists run in three narrow columns with the name of the site next
       to the tool. A long overview needed almost thirty pages before, now about eleven

#### Version 3.18.3:

    1. Print view, checked against the live toolbox: sortable tables printed empty column heads
       (the sort buttons were hidden with all other buttons) - the heads are printed as text
       again; result cards of the calculators may run across a page break instead of leaving
       half a page empty, only a row, a field or a drawing stays in one piece; the input form
       keeps its columns; the title of the opened section of a form is printed; cards that
       only hold buttons to other calculators are left out
    2. Print view: project overview with title and text below each image and without the grey
       frame; contact page without map heading and empty form; the head line names the address
       of this website instead of the canonical address (which may point to a sister domain)

#### Version 3.18.2:

    1. Print view of the toolbox calculators: input and result cards are printed one below the
       other as blocks, a multi-line input is only as high as its content, the number of
       comments and a meta line without author or date are left out, no second rule above the
       line with author and date

#### Version 3.18.1:

    1. Print view, second pass: the date badge becomes a line above the title with the full date
       including the year; author, categories and date follow a single post as one plain line;
       the head line also names the day of printing; targets of external links are written out;
       collapsed sections (details) are opened for printing; pages with their own title no
       longer print it twice (gallery); search form and the decorative bar under card titles are
       left out; the right border of tables is no longer cut off; lists of posts break cleanly

#### Version 3.18.0:

    1. Print view: only the information of the page reaches the paper. The title of tools,
       projects and overviews is printed (it was hidden with the banner before); "Remember",
       more tools of the area, related projects, search field, favourites, buttons, the contact
       bar and the featured image of a tool are left out. A narrow head line names the website
       and the address of the page. Calculator tables stay in one piece with clearly framed
       fields, other tables get a grid, code wraps instead of being cut off, content breaks
       across pages without half empty sheets, post lists no longer start a page per post

#### Version 3.17.4:

    1. Accessibility: the linked image of the features section carries the title of the section
       as alternative text (a link without a name before); the bar with contact details and
       social networks above the header is a named area of its own (aside); the month on the
       date badge is bold and 19px, so that white on the theme color meets the contrast
       requirement

#### Version 3.17.3:

    1. No more jump when the site font arrives: until it is loaded the browser shows a system
       font with other widths and line heights - lines wrapped anew and everything below moved
       (layout shift of up to 0.2 since the pages appear earlier). Every site font now brings
       a fallback in its own measurements ("SiteFont Fallback": Arial or Roboto, stretched to
       the width and line height of the site font, calculated from the font files)
    2. Dialog "Third-party scripts": on the first visit it waits for the site font (at most
       three seconds, also without JavaScript). Its long text wrapped anew on the font change
       and its buttons slid - on a phone it covers almost the whole screen
    3. Structured data of the navigation (schema plugin): the hand-made old submenu of the
       toolbox and databox placeholders is no longer included either (199 entries, 44 kB)

#### Version 3.17.2:

    1. Background image of the page: screens up to 782 px wide load it in 1024 px width instead
       of the full size (on daniel-schuppelius.de 54 kB instead of 307 kB). Behind the tiles the
       difference cannot be seen. Filter djs_background_image_small
    2. The tools are only inserted into the menu while the page draws it. Plugins that read
       the menu items in the head of the page no longer get them - the schema plugin built
       structured data for the navigation from them, 199 entries (44 kB) on every page

#### Version 3.17.1:

    1. Loading: the scripts and styles of Slider Revolution (about 540 kB compressed) are only
       loaded where a slider is shown - the homepage with the Revolution slider, content with
       its shortcode or block, a widget with a slider. So far the plugin loaded them on every
       page; its own setting for that cannot be switched off here, because the homepage embeds
       the slider through add_revslider(). Filter djs_revslider_needed

#### Version 3.17.0:

    1. Menu of the toolbox and databox with large catalogs: if more than 40 tools would stand
       in the menu, the page only carries areas and sub-areas, per group a placeholder ("12
       tools", a link to the area). The tools of all groups arrive in one request as soon as
       pointer, keyboard focus or a touch reaches the menu (REST djs/v1/tools/menu) and
       replace the placeholders; without JavaScript the placeholders remain ordinary links.
       With several hundred tools the menu made up two thirds of every page (802 links,
       290 kB of HTML). Small menus stay written out. Filter djs_tool_menu_lazy_threshold
       (-1 switches it off)

#### Version 3.16.2:

    1. Author archive: the page title reads "Posts by <name>" instead of the bare name; if the
       site is called like the author, its name is no longer appended ("Daniel Jörg
       Schuppelius – Daniel Jörg Schuppelius")

#### Version 3.16.1:

    1. Addresses that do not exist show the error page with status 404 again - also on the main
       site of a network. With the constant NOBLOGREDIRECT in wp-config.php WordPress
       redirected every such address of the main site to the homepage (302); search engines
       kept dead addresses, and the redirects of the Post-Types plugin for moved tools never
       got their turn there. Unknown sub-sites of the network still go to NOBLOGREDIRECT

#### Version 3.16.0:

    1. No more global variables of the theme's own. State that has to travel from one template
       to the next (layout between djs_layout_start and djs_layout_end, context of a post
       list, the enclosing [tabgroup], "banner was printed", "the slider provided the h1")
       lives in the new class DJS_Context (functions/base/context.php): named flags and stacks
       instead of $GLOBALS and "global $x". Everything else is passed on as an argument:
       the kind of archive to template-parts/archive/archive ($args["type"]), the areas of
       the Customizer register through djs_register_customizer()
    2. Removed for good: $archive_type, $loaded_banner, $ul_class, $confroot, the eight
       $customizer_* variables and the entries djs_layout, djs_meta_context, djs_tabgroup,
       djs_home_has_h1 in $GLOBALS. Code of a child theme that set $ul_class before loading
       template-parts/global/social-media has to pass ["context" => ...] instead
    3. What WordPress itself keeps global is read in one place each (djs_main_query(),
       djs_loaded_template()) or through its API (get_post(), get_current_screen()). Left as
       they are, because WordPress offers no other way: $more, $content_width,
       $shortcode_tags and $post where another page is rendered as the current post
    4. Latest-posts widget: no longer changes the current post of the page while it prints
       its list

#### Version 3.15.1:

    1. Loading: scripts of plugins that stand in the head but only act after the page has
       loaded no longer hold up the drawing of the page - they get "defer": the dialogs of DJS
       Extensions (popup.js, cookie.js), the cookie notice of the GDPR Framework, the tag cloud
       of HTML5 Cumulus and Jetpack's related posts. jQuery itself stays as it is, because
       scripts in the content call it while the page is read. Filter djs_defer_script_handles

#### Version 3.15.0:

    1. Archives (category, tag, date, post type) for search engines: the meta description is
       the description of the term, otherwise kind and name, the number of entries and the
       titles of the newest ones - instead of "Category: Knowledge" everywhere. Also as
       og:description. rel="canonical" on the homepage, the blog and all archives, including
       their following pages
    2. Date archives carry "noindex, follow": they only repeat what categories and tags show
    3. Posts without running text (only images, a video, a list): the meta description names
       title, categories and tags instead of the bare title
    4. Homepage: if the slider brings no main heading (Slider Revolution, no slider), an h1
       with the name and tagline of the site stands there for search engines and screen
       readers, visually hidden - the sections keep their headings
    5. Images without alternative text: the large featured image of a post gets the title of
       the post; images in the content get the alternative text from the media library,
       otherwise "title – image 3". Texts entered by hand stay; tiles of overviews are left
       out (the title stands next to the image). Filter djs_auto_image_alt

#### Version 3.14.1:

    1. Categories: the short form of a category address (/wissen/ instead of /kategorie/wissen/,
       offered by WordPress when the category is part of the post address) redirects
       permanently to the real address. It was a duplicate without canonical, and its paging
       links (/wissen/page/2/) led to "not found"

#### Version 3.14.0:

    1. Search of the toolbox and databox and the search suggestions in the header also find a
       tool by its "Search terms" (new field of the Post-Types plugin from 1.14.0: synonyms,
       abbreviations). The terms are never shown on the page
    2. Single tool: the meta tag "keywords" lists its search terms and its area instead of
       "Blog"

#### Version 3.13.0:

    1. Toolbox, databox and their areas for search engines: the meta description is the
       introduction from Toolbox > Settings (for an area its description) instead of
       "Archive: Tools", also as og:description for shared links; rel="canonical" points to
       the overview without ?tab=; the "Blog" schema of the plugin "Schema & Structured Data
       for WP" is no longer output there (the list of tools is described by the ItemList)
    2. Meta description of single posts and tools: shortened at a word boundary instead of in
       the middle of a word, and without HTML entities

#### Version 3.12.0:

    1. Homepage section of the toolbox, layout "carousel": flips automatically if set in
       Toolbox > Settings > Homepage section (Post-Types plugin from 1.12.0; every 4, 6 or 10
       seconds). As with the other carousels it pauses on hover and focus, shows a pause
       button and stays still with "reduced motion"

#### Version 3.11.2:

    1. Homepage: a section that is followed by a full-width band (features, testimonials) keeps
       a distance to it. Bands attach to the section before without a gap - the button "Show
       all" or the last row of tiles of that section stuck directly to the band (seen with the
       toolbox before the features). The portfolio already had this distance; same value

#### Version 3.11.1:

    1. Toolbox and databox, bar "Popular": every tool carries its number of views as a small
       figure (views of the last 30 days; the full wording as tooltip and for screen readers)

#### Version 3.11.0:

    1. Homepage section of the toolbox (tiles and carousel): with the new setting Toolbox >
       Settings > Homepage section > "Order of the tools" (Post-Types plugin from 1.11.0) the
       most viewed tools come first. Tools without views follow as before: those marked "Show
       in menu" first, then in the order of the catalog

#### Version 3.10.0:

    1. Toolbox and databox: new bar "Popular" below the search field with the most viewed
       tools of the overview (of the opened area, if only one is shown), most viewed first.
       The views are counted by the Post-Types plugin from 1.10.0 - without cookie and without
       IP address. At most six and never more than half of the tools shown; the bar stays away
       until at least three tools have enough views (filter djs_tool_popular_limit)

#### Version 3.9.12:

    1. Menu: the scrollbar of a submenu that does not fit into the window no longer sticks
       out over the rounded corners (#56). Its track is transparent and ends before the
       corners, the thumb is slim, rounded and in the theme color

#### Version 3.9.11:

    1. Disabled controls are recognizable as such everywhere on the page (content, comment
       form, sidebar, forms of plugins): paler and with the "not allowed" cursor; text fields
       and dropdown lists with a dashed border, buttons desaturated and without reaction to
       the pointer. So far only text fields in the content were marked - a disabled dropdown
       list or button looked like an active one. A disabled list also loses its arrow, and the
       label right before a disabled field is dimmed
    2. Read-only fields (results of calculators) get their result look everywhere, not only in
       the content. Fix: sliders, color and file fields in the content carried that look although
       they are ordinary inputs, and so did every disabled text field

#### Version 3.9.10:

    1. Toolbox list: the origin of a tool (name of the other site) always stands at the right
       edge. With a long title it slipped into the next line and stood on the left (issue #58)

#### Version 3.9.9:

    1. Menu: a dropdown that moves up stops below the header. Before it slid over the header up
       to the window edge - with the WordPress admin bar its first entries were hidden behind
       the bar (issue #56)
    2. Menu: while a dropdown is open the header lies above fixed elements of plugins (side
       tabs), which covered entries of the menu

#### Version 3.9.8:

    1. Menu: dropdowns end above the edge of the fixed footer instead of behind it (issue #56)
    2. Menu: dropdowns from the second level on are opaque. A level that moved up or folds back
       lies over the first level, whose text shone through

#### Version 3.9.7:

    1. Menu on screens of low height: a dropdown that does not fit into the window no longer
       runs out at the bottom. From the second level it moves up; if it is still too high it
       gets the height of the available space and can be scrolled. In a scrollable dropdown the
       sub-areas open inside the list (click on the arrow) instead of flying out to the side
    2. Opened menu on narrow screens: it ended below the window edge if a top bar stands above
       the header (the page behind it is locked, so the lower entries could not be reached). It
       now ends at the window edge and can be scrolled

#### Version 3.9.6:

    1. Slider Revolution below 768px: a slider whose phone level is not set up was only 200px
       high there (the header covered the title) and its texts stood at fixed positions in one
       line and ran out of the picture. The slider now gets the height of the theme's own slider,
       the layers stand centred below each other between header and lower edge, texts wrap and
       their font size follows the screen width. From 768px the layout of the slider is unchanged

#### Version 3.9.5:

    1. Page header on narrow screens: a long breadcrumb path was cut off at the right edge (it
       could only be scrolled sideways). It now wraps into several lines and is set a little
       smaller on phones
    2. Page title in the header: the font size follows the screen width (24px on a phone up to
       48px), long words (search term, compound titles) are hyphenated instead of running out
       of the picture
    3. Slider of the theme: subtitle, title and text scale more strongly with the screen width
       (20/24/15px at 320px, the previous 60/72/24px from about 1300px). No text runs under the
       arrows any more, long words are hyphenated

#### Version 3.9.4:

    1. Toolbox and databox: the headings of the areas stand out from the links. They are now in
       the heading colour instead of the theme colour, bolder, with a line (list) or a bar in
       theme colour (tiles, tabs, "More from ..."); the number of tools is a small badge.
       Sub-area labels are neutral, titles of tiles are bolder

#### Version 3.9.3:

    1. Customizer code condensed (about 2960 -> 1700 lines): one helper registers a theme option
       together with its control. Options registered twice were removed (font style, "Remove
       GoogleFonts", and a "Custom CSS" field that the global one always replaced). No change
       to option names, defaults, order or behaviour

#### Version 3.9.2:

    1. Stylesheets of the theme (Font Awesome, v4 shims, icon and site fonts, WooCommerce, admin)
       were loaded without a version stamp: after an update browsers kept the old copy. All of
       them now carry the change date of the file, like theme.css already did
    2. The scripts of the theme are delivered minified (assets/dist/*.min.js, theme.js 67 kB ->
       26 kB). With SCRIPT_DEBUG the readable sources from assets/js are loaded. "npm run build"
       now builds styles and scripts
    3. Rellax is only loaded if a "Rellax Speed" other than 0 is set in the Customizer
    4. Customizer: values of the colour scheme control are escaped

#### Version 3.9.1:

    1. "Similar posts" (Jetpack) without preview images: Jetpack then delivers another markup
       ("minimal"), which had no tile styling - the title stuck to the edge of the tile. Both
       variants now look the same, the whole tile is the link (issue #47)

#### Version 3.9.0:

    1. Menu of the toolbox and databox: a tool is shown with its short "Title in menu" (plugin
       djs-wallstreet-pro-post-types from 1.9.0), otherwise with its title. The full title is
       the tooltip of the entry
    2. Long entries of this menu stay on one line and end with an ellipsis (desktop dropdown)

#### Version 3.8.1:

    1. Menu of the toolbox and databox: an area without a ticked tool is no longer shown as a
       menu item without sub-items. It stays reachable via "Show all tools" and the tabs of
       the overview

#### Version 3.8.0:

    1. Menu of the toolbox and databox: sub-areas are a level of their own (area > sub-area >
       tools). Tools without a sub-area stay directly below the area. Needs the plugin
       djs-wallstreet-pro-post-types from 1.8.0; with an older plugin the menu stays as before
    2. Navigation: from the third level on a submenu follows the direction of the level above.
       If that opened to the left, the next one opened to the right of it and covered the
       first dropdown

#### Version 3.7.3:

    1. Dropdown fields in the content: own arrow in the text color instead of the look of the
       browser. Their text now starts at the same position as in the fields next to them, long
       entries are cut off with an ellipsis instead of running under the arrow. Lists with
       several visible rows (multiple, size) keep the look of the browser

#### Version 3.7.2:

    1. Dropdown lists in the content (e.g. calculators of the toolbox): the opened list has an
       opaque background in the colors of the theme. The field itself is translucent, so the
       browser used its own surface for the list, on which the light text could be unreadable

#### Version 3.7.1:

    1. Single tool: the button "Remember" is the closing row inside the tile of the tool
       (right-aligned behind the dotted line) instead of standing loose between the tiles

#### Version 3.7.0:

    1. Customizer (Site Identity): new switch "Fixed header: own height instead of the logo
       height" and the slider "Fixed Header Height" (30-200px, default 60). Without the switch
       the logo determines the height of the reduced header as before. With it the header has
       the height set there on all screen sizes; the logo stays vertically centered, may
       protrude and can be moved with "Fixed Logo Position"

#### Version 3.6.1:

    1. Font Awesome: the theme always loads its own copy (7.2.0). The DJS plugins register an
       older copy (6.1.1) under the same name; depending on the order of the plugins that one
       was loaded instead, and newer icons were missing (e.g. fa-x-twitter, and old names that
       need the v4 shims of the theme such as fa-paper-plane-o)

#### Version 3.6.0:

    1. Tables of the databox (tools of the kind "table"): plain tables - with a header row,
       without merged cells and not filled by a script - get
       1. a search field above the content that filters the rows of all tables of the page;
          tables and sub-headings without a match disappear, the counter says "x of y rows"
       2. sorting by a click on a column header (ascending, descending, original order);
          numbers are sorted as numbers, empty cells stay at the end
       3. a button "CSV" above each table that saves it as shown (current order, only the rows
          of the search; semicolon and BOM for Excel)
       If the content brings its own input field (a search of its own), the search field is
       omitted. Switch off: filter djs_tool_table_tools, a single table with the CSS class
       "no-tools"
    2. Striped tables: hidden rows no longer count for the stripes

#### Version 3.5.0:

    1. Remember tools: a star at every entry of toolbox and databox and a button "Remember"
       below a tool. Remembered tools appear as a bar below the search field of the overview.
       The list is kept in the browser only (localStorage, per domain) and is created by a
       click alone - nothing is recorded automatically and nothing reaches the server
    2. Single tool: links to the previous and the next tool of the same area, in the order of
       the overview and in the look of the post navigation
    3. Page changes: linked pages are prefetched as soon as the pointer rests on a link
       (WordPress Speculation Rules with eagerness "moderate" instead of "conservative";
       filter djs_speculation_eagerness, "" keeps the WordPress default)

#### Version 3.4.0:

    1. Search in the header: while typing, matching calculators and tables of the toolbox
       appear below the field (in a network those of all sites, as soon as the site shows them
       or the main site offers a shared toolbox). Arrow keys select, Enter opens the selection;
       without a selection Enter searches posts and pages as before. The catalog is loaded
       once, when the search is used (/wp-json/djs/v1/tools)
    2. Keyboard shortcuts for the search in the header: "/" and Ctrl+K (Mac: Cmd+K)
    3. Breadcrumbs of a tool lead to the shared toolbox on the main site of a network, as soon
       as it shows the tools of all sites (Post-Types plugin 1.5.0; can be switched off per
       site in Toolbox > Settings > Network)
    4. Structured data: toolbox, databox and the view of a single area describe their tools as
       schema.org/ItemList
    5. Tool cards: images carry their dimensions (no layout shift while loading) and smaller
       versions (srcset) - also for images of other sites of the network (Post-Types plugin
       1.5.0; with an older plugin the images load as before)

#### Version 3.3.0:

    1. Tools: more templates (the defaults are set in Toolbox > Settings of the Post-Types
       plugin 1.4.0; without it everything looks as before)
       1. Single tool: full width, with sidebar, narrow or without padding - selectable per
          tool in the editor ("Template": "Tool: ...")
       2. Overview of toolbox and databox: list, tiles per area or one tab per area; with tabs
          the search field searches all areas
       3. Page templates "Tools: list", "Tools: tiles" and "Tools: tabs" show an overview on any
          page; the box "Toolbox on this page" chooses toolbox or databox and optionally one area
       4. Homepage section: tiles, carousel or one card per area with its first tools
    2. Homepage slider: phones load a smaller version of the slide image (1608px instead of
       2144px wide); it is created once per slide image on the first page view
    3. Accessibility: the main landmark (<main>) was missing on the homepage, the contact page,
       the portfolio overview and detail pages and the team, testimonial and service templates
    4. Contact form of the theme: protection against spam bots without captcha (hidden trap
       field, signed time stamp, at most 5 messages per 10 minutes and IP address)
    5. Stylesheet 17 kB smaller: the daisyUI components checkbox, radio, select and textarea
       were built although no template uses them - and styled the labels of Jetpack forms

#### Version 3.2.3:

    1. Buttons: "Write a comment", "All in <area>" below "More from ..." and "Show all tools" in
       the view of a single area use the standard theme button instead of styles of their own
    2. Comments: the initial in the circle and the "Author" badge are centered (neutral font
       instead of the site font, whose capitals do not sit in the middle of the line)
    3. Jetpack "Related posts" as tiles in the style of the theme: separated by a line, with a
       headline ("Similar tools" on tools, "Similar posts" elsewhere, if Jetpack prints none),
       three tiles side by side with the preview image on top or an edge in theme color

#### Version 3.2.2:

    1. Comments: the list and the form are separated by the same 10px gap as all panels in the
       frame; the wide dark bar between them is gone

#### Version 3.2.1:

    1. Comments (posts, pages and tools)
       1. Without a profile picture the first letter of the name is shown in a colored circle
       2. Replies of the author of the post carry an "Author" badge
       3. Date without the time (the time is in the tooltip)
       4. Long threads: from the third reply level on no further indentation, on narrow screens
          from the second
       5. "Comments are closed" as a quiet line below the list instead of a panel of its own
       6. Head of the list with a link to the form when comments are open
       7. Form: name, email and website in one row on wide screens, check boxes of the same size
          on one line with their text, send button on the right

#### Version 3.2.0:

    1. Toolbox / Databox
       1. Overview: the boxes flow in columns below each other, a long area no longer leaves
          an empty space next to short ones
       2. Cards (home page section, "More from ..."): featured image on top, without an image a
          panel in theme color with the icon; area, title and short text below
       3. Single tool: "More from <area>" as a panel of its own with a link to the area; its
          cards share the full width when there are fewer than four
       4. Single tool: author and date below the content only if enabled in the toolbox settings
          (DJS-Wallstreet-Pro Post-Types 1.3.0)
    2. Block editor: title and blocks are centered at the content width again instead of running
       across the full width (the default column is dropped for themes with a theme.json)

#### Version 3.1.1:

    1. Toolbox / Databox overview rebuilt in the layout of the former hand-made overview page:
       introduction, search bar with counter, one box per area with its description and a list
       of links, sub-areas as small headings, the domain behind links to other sites
       1. The search also looks into the short description and checks every word on its own
       2. With ?tab=<area> or on an area page only that area is shown, its sub-areas as boxes
       3. Needs DJS-Wallstreet-Pro Post-Types 1.2.1 for the area descriptions and the introduction

#### Version 3.1.0:

    1. Toolbox / Databox (needs DJS-Wallstreet-Pro Post-Types 1.2.0 with the new content type "Tool")
       1. Overview page with one tab per area, a switch between calculators and tables and a
          search field that filters in the browser (works without JavaScript, too)
       2. Single view for tools, laid out like the page template "Page Full Width (without date)",
          with further tools from the same area below
       3. New home page section "tools" (enable it in the layout manager)
       4. Menu: an item with the CSS class djs-toolbox-menu or djs-databox-menu gets its dropdown
          from the catalog - per area the tools marked "Show in menu", then "Show all"
       5. Breadcrumbs and banner title for the overview, the areas and single tools

#### Version 3.0.0:

    1. New frontend stack: Tailwind CSS 4 + daisyUI 5 (build: npm run build)
       1. Bootstrap 3, jQuery-dependent scripts, Flexslider, carouFredSel and the old lightbox removed
       2. Color schemes dark/light as daisyUI themes, new option "automatic" (follows the OS) and
          an optional visitor switch (light/dark/system)
       3. Customizer colors, radii and typography mapped to design tokens
    2. Facelift of all templates
       1. Header presets 1-6, blog teasers 1-6, services 1-6, team 1-4, testimonials 1-4
          each bundled into one template (all options still selectable)
       2. New header with accessible menu (keyboard, screen readers), search dialog,
          display settings (font size, color scheme)
       3. Cards for posts, single post with author box and previous/next navigation
       4. Carousel without dependencies (scroll-snap) for slider, testimonials and related projects
       5. Lightbox with native dialog element, portfolio tabs without reload
       6. Slider Revolution supported unchanged
    3. Accessibility
       1. One h1 per page, widget titles as h2, skip link, aria attributes, focus styles
       2. Pausable autoplay, reduced motion respected
    4. Performance
       1. One stylesheet (~29 KB gzip) and one script instead of many requests
       2. Site fonts as WOFF2, one font family with real weights
       3. Banner and slider images with srcset and fetchpriority
    5. Fixes
       1. Breadcrumbs produced invalid nested list items
       2. Read-more buttons were forms that lost the #more anchor
       3. Contact form validated via injected jQuery snippets - now server side with field errors
       4. Portfolio lightbox pointed to the attachment page instead of the image
       5. Stray debug output in header preset 1, legacy font weight names as invalid CSS values
    6. theme.json and editor styles for the block editor
    7. German translation updated

#### Version 2.2.0:

    1. Fix CSS Styles
       1. Font-sizes
       2. Positions
       3. Wordbreaks
       4. Remove Redundant CSS
       5. content fit
       6. formating
    2. Repair Buttons
    3. Repair Jetpack Gallerystyles
    4. Clean Codes
    5. Fix Pluginstructure
    6. Language Updates
    7. Add Fonts
    8. Fix Translation on WordPress 6.8

#### Version 2.1.0:

    1. Preparing for WordPress Themes
        1. Split theme-functions from plugin-functions (Post-Types and Shortcodes)
        2. Change Textdomains
            1. Update pot file
            2. Update german locale
    2. Add errorpage for required plugin
    3. New theme-setup classes and new config-load

#### Version 2.0.7:

    1. Fix some picture height in team
    2. Fix some translations in menu-search* (single and more)
    3. Add some constants for social-media

#### Version 2.0.6:

    1. Escaping some scripts and texts
    2. Remove unneeded code

#### Version 2.0.5:

    1. Change theme-setup
    2. Add some sanitizers
    3. Add some css fixes

#### Version 2.0.4:

    1. Fix wrong height in portfolio-single
    2. Change some picture heights in portfolio
    3. Change font-size of wp-caption and remove unneeded css
    4. Add customizer to underline and mark links
    5. Add customizer to limit the archivlists

#### Version 2.0.3:

    1. Remove query parameters from currentURL to prevent errors in Walker_Nav (öäü - quit the code)
    2. Fix some styles in comment-block, figcaption
    3. Repair brocken code from link changes
    4. Change code for customizer (organize in classes)
    5. Remove utf8_decode from cookie iframe (deprecated in php8.2)
    6. Add more local fonts

#### Version 2.0.2:

    1. New Icons for admin
    2. Repair latest widget
    3. Refactoring shortcodes
    4. Add Roboto font to theme
    5. Add Sytles for Plugin DJS AngualrJS Plugin
    6. Change style for Titles
    7. Add some depencies
    8. Add shortcodes for jetpack-stats
    9. Fix Breadcrumb
    10. Oversized code and pre fixed
    11. Fix Linkstructure

#### Version 2.0.1:

    1. Add Shortcode [zdf url=""] for ZDF-Mediathek
    2. Fixig some Headerfiles (2,5,6)
    3. Add Github social link
    4. Add Settings for Cookiedialog
    5. Changing Fontbehavior
        1. Remove GoogleFonts settings
        2. Choose GoogleFonts in settings
        3. Optimize local font stylesheet
    6. Remove unneeded styles
    7. Clean IDE Folder
    8. Changing Readme.txt to Readme.md
    9. Split Versions in README.MD to CHANGELOG.MD

#### Version 2.0.0:

    1. Refactoring Theme
    2. Add Parallaxfunctions (Background and Site-elements)
    3. Add Custom Background
    4. Add Support for Revolution Slider
    5. Add Google Fonts (Material Icons, El Messiri)
    6. Update Bootstrap 3.4.1 with Icons
    7. Update Font-awesome Library 6.1.1
    8. Add Fading Pageload
    9. Add Designobjects Frame, Filler and Big Border
    10. Add Custom Bradcrumb and Content Positions
    11. Repair Portfoliosite
    12. Split Css Files
    13. Change Links to Buttons
    14. Add fx.css for animations and others
    15. Add fixed header and footer
    16. Add attachment-site
    17. Add aktivating iframe (cookie accept)
    18. Updated german locale
    19. Add design-variants (improvement required)
    20. Add function to add and remove googlefonts
    21. Remove old logo-settings
    22. Add jetpack styles
    23. Add custom shortcodes for divs (because wp rewrites some code)
    24. Add paypal-donation button (shortcode)
    25. Add js loadscreen with option to en/disable
    26. Add diffrent content-types (post-types = aside, audio, chat, gallery, image, link, quote, status, video)
    27. Add partner section
    28. Add portfolio-style-types

#### Version 1.9.9:

    1. Removed duplicate and unused js.

#### Version 1.9.8:

    1. Updated Turkish Locale.

#### Version 1.9.7:

    1. Changed widget name

#### Version 1.9.6:

    1. Removed Duplicate Strings.

#### Version 1.9.5:

    1. Updated Strings.

#### Version 1.9.4:

    1. Added Turkish Locale

#### Version 1.9.3:

    1. Fixed View All Project Button Issue.

#### Version 1.9.2:

    1. Solved Content width.
    2. Fixed Meta issue in Page Full width template.

#### Version 1.9.1:

    1. Update Pot File.
    2. Update Font-awesome Library 4.7.0

#### Version 1.9:

    1. Added Woocommerce support.

#### Version 1.8.3:

    1. Added Spanish Language Translation(po and mo file).

#### Version 1.8.2:

    1. Change opacity effect.

#### Version 1.8.1:

    1. Solved Spelling Issue and Update Pot Files.

#### Version 1.8:

    1. Fixed page seprater issue in service, aboutus, portfolio 2,3,4 template.
    2. Fixed service icon border color issue in service template.
    3. Fixed social icon issue in our team meta box.

#### Version 1.7.9:

    1. Added Jetpack plugin support and Gallery overlay css.

#### Version 1.7.8:

    1. Update Pot Files.

#### Version 1.7.7:

    1. Added Spanish translated Po and Mo Files.

#### Version 1.7.6:

    1. Fixed feature section enable issue from layout manager.

#### Version 1.7.5:

    1. Removed tag from page template.

#### Version 1.7.4:

    1. Change blog post meta class and blog post author.

#### Version 1.7.3:

    1. Update Font awesome 4.6.1 to 4.6.3
    2. Add Title Tag Support
    3. Add footer-widgets, blog, portfolio, featured-images, four-columns, left-sidebar Tag.

#### Version 1.7.2:

    1. Archive.php Issue Resolved.
    2. Translate Contact us form Placeholder.

#### Version 1.7.1:

    1. Add Product taxonomy Slug Field in customizer.

#### Version 1.7:

    1. Add Custom taxonomy Template.
    2. Add Custom post type Slug setting.

#### Version 1.6.9:

    1. testimonial pouse on hover property added.

#### Version 1.6.8:

    1. Added WPML Support.

#### Version 1.6.7:

    1. Adding background image feature of both theme feature and testimonial sections.

#### Version 1.6.6:

    1. Layout manager problem solved in admin customizer.

#### Version 1.6.5:

    1. Adding custom header settings

#### Version 1.6.4:

    1. Remove Default sidebar data in blog pages and archive page

#### Version 1.6.1:

    1. Hide Blog Meta Setting on Page, All Pages and Archives Pages.

#### Version 1.6:

    1. Add Color Skin control in customizer
    2. Recommend easy Instagram Feed Plugin

#### Version 1.5:

    1. Remove Unused Images & file.
    2. Added Google Font.

#### Version 1.4:

    1. Added Customizer.

#### Version 1.3:

    1. Add Theme Color Scheme.

#### Version 1.2:

    1. Delete Extra white space in function.php file.
    2. Call footer Area in Contact-us page.

#### Version 1.1:

    1. Added html text box area in the footer customization settings of the option panel.
    2. All input text fields removed from the footer customization settings of the option panel.
    3. Delete Extra white space in function.php File.
    4. Add style for monster widget Image.

#### Version 1.0:

    released
