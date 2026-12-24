# Design von DJS-Wallstreet-Pro

Die Regeln, nach denen das Theme aussieht und sich verhaelt - fuer alle, die etwas Sichtbares daran aendern, ob Mensch oder Werkzeug. Was hier steht, gilt; die Werte selbst stehen in den genannten Dateien, nicht hier. Wer einen Wert aendert, prueft, ob diese Beschreibung noch stimmt.

Bau, Pruefung und Aufbau der Dateien: [README.MD](README.MD).

## Grundidee

Glas, Rahmen und Rundungen praegen das Theme seit den ersten Versionen. Version 3 behaelt sie und setzt sie sauberer um. Neues darf dazukommen, soll aber edler wirken, nicht anders. Sichtbare Elemente zaehlen wie Funktionen: Keines faellt weg, ohne dass das ausdruecklich entschieden ist.

Die Erkennungsmerkmale (Quelle: `src/css/glass.css`):

- Topbar in Themefarbe, Header als Glasleiste ueber Banner und Slider
- Menue-Reiter in Themefarbe ueber die volle Leistenhoehe
- Banner und Slider mit elliptisch gerundeter Unterkante (Customizer "Round Corner Value")
- Brotkruemel als Glasbalken quer ueber das Banner (dunkel: weisse Schrift; hell: dunkle Schrift, Trenner und aktuelle Seite in Themefarbe)
- Inhalt in einem Glasrahmen mit dunkler Kante (Customizer "Rahmen auf Seiten", "Grosser Rahmen"), darin Inhaltsflaechen und eine durchgehende Sidebar
- Datums-Plakette und Format-LED an Beitraegen
- Trennlinie mit Balken und Raute unter Abschnittsueberschriften - im klassischen Akzentstil; die anderen Akzentstile setzen dort ihr eigenes Zeichen (siehe "Akzentstile")
- Glanz-Buttons mit Icon-Feld
- Kacheln mit dunkler Kante und asymmetrischer Rundung auf der Startseite
- Glas-Footer mit dunkler Oberkante

Verfeinern heisst: Schatten, Glanzkanten, Abstaende und Uebergaenge besser machen. Ersetzen heisst: ein Merkmal gegen etwas Allgemeines tauschen - das ist nicht gewollt. Bei Zweifeln den alten Stand mit denselben Einstellungen danebenlegen.

## Neue Bedienelemente

Ein neues Element uebernimmt Aufbau, Masse und Animationszeiten des naechstliegenden Bausteins, statt sie nachzubauen. Vor dem Bau die Regeln dieses Bausteins lesen und dieselben Werte nehmen.

- Ein Button ist der Glanz-Button. So sind die Reiter des Reiter-Blocks (3.42.0) und der Button-Block (3.44.1) gebaut.
- Ein Akkordeon sieht aus wie der Shortcode `[accordian]`; die Bloecke "Akkordeon" und "Details" teilen seine Regeln.
- Ein Fenster sieht aus wie das Hinweis-Fenster (`--glass-window*`).
- Was nur mit Skript funktioniert (Reiter, Merken, App), steht nicht als `hidden` im HTML, das das Skript spaeter oeffnet - dann rueckt alles darunter nach (Layout-Verschiebung). Es traegt `data-script-only` und steht vom ersten Bild an da, sobald `<html>` die Klasse `js` hat (Inline-Skript im `<head>`). Haengt es an einer Faehigkeit des Browsers, setzt ein Inline-Skript im `<head>` dafuer eine Klasse (`djs-app-capable` fuer `data-app-only`).
- Symbole (Material Icons) haben eine feste Box von 1em. Bis die Schrift geladen ist, steht dort sonst das breitere Wort.

## Farben

**Schemata.** Es gibt ein dunkles (`wallstreet-dark`, der Standard-Look) und ein helles Schema (`wallstreet-light`). Der Customizer waehlt Dunkel, Hell oder Automatisch. Bei Dunkel und Hell steht `data-theme` am `<html>`; bei Automatisch fehlt es, und das Schema folgt der Einstellung des Betriebssystems.

**Tokens statt Farbwerten.** Bausteine nehmen Farben aus Variablen, nie als festen Wert - jede Flaeche muss in beiden Schemata stimmen. Die Glas-Farben (`--glass-*`) und die uebrigen Schema-Farben stehen in `src/css/tokens.css`: im dunklen Grundblock, im hellen Block und noch einmal im automatisch-dunklen Block, der bei Automatisch und dunklem System jeden hellen Wert auf den dunklen zuruecksetzt. Die daisyUI-Farben der Schemata stehen in `src/css/theme.css`.

**Kein Baustein fragt nach dem Schema.** Sieht ein Baustein im hellen Schema anders aus (Seitennavigation, Schlagwort-Wolke, Team-Karte, Werkzeug-Uebersicht), bekommt er dafuer Tokens in allen drei Bloecken - keine Regel mit `[data-theme="wallstreet-light"]` davor. Die griffe bei Automatisch nie, weil `data-theme` dann fehlt, und mit `:root:not([data-theme])` auch bei dunklem System. `tests/color-schemes.test.mjs` prueft in `npm run check`, dass die drei Bloecke zusammenpassen (auch bei "Transparenz reduzieren") und dass ausser `tokens.css` und `theme.css` keine Datei nach `data-theme` oder `prefers-color-scheme` fragt.

**Einstellungen je Schema.** Logo, Logo der Ladeblende, Hintergrundbild, Hintergrundfarbe und Schleier lassen sich fuer jedes Schema eigen setzen (`functions/theme/color_schemes.php`, Customizer in `functions/customizer/scheme-options.php`); leer gilt der gemeinsame Wert von WordPress, beim Logo der Ladeblende der des Themes (Customizer > Globale Einstellungen > Ladeanimation) und ohne den das Logo der Website im selben Schema. Der Server weiss nicht, welches Schema ein Besucher sieht (Automatisch, Umschalter, Seiten-Cache). Darum gibt PHP die Werte aller Schemata, die erscheinen koennen, als Variablen aus (`--page-bg-image-dark`, `--page-bg-color-light`, `--page-veil-dark` ...), und `tokens.css` waehlt in allen drei Bloecken: `--page-bg-image`, `--page-bg-color`, `--theme-background-color` (Ladeblende), `--page-veil-alpha`, `--logo-dark-display`/`--logo-light-display`. Zwei Logos stehen beide im Markup; das des anderen Schemas ist versteckt und hat `loading="lazy"`, der Browser holt es erst beim Umschalten. Fuer schmale Bildschirme gibt es je Schema das kleine Bild. Neue Einstellung je Schema: Eintrag in `djs_scheme_settings()`, Vorgaben in `djs_theme_mod_defaults()` (= Rueckfall in `tokens.css`), Token in allen drei Bloecken, Name in `SETTINGS` von `assets/customizer/scheme-preview/controls.js`. `tests/scheme-variants.test.php` prueft, dass das zusammenpasst. Bewusst nur einmal: die Themefarbe (PHP rechnet Schrift- und Flaechenfarben schon fuer beide Schemata), Banner und Bilder der Abschnitte (Inhalt, nicht Seitenhintergrund), Favicon. Die Schlagwort-Wolke behaelt ihre Schriftfarbe, solange sie auf der Grundfarbe 3:1 erreicht, sonst nimmt sie `--sidebar-text`.

**Themefarbe.** Die Linkfarbe aus dem Customizer wird zu `--color-primary`. Dabei gilt:

- `--color-primary` fuer Kanten, Linien, Punkte, Fokusrahmen und leichte Toenungen - alles ohne Schrift darauf.
- `--color-primary-content` fuer Schrift auf der Themefarbe. Der Customizer waehlt Weiss oder Schwarz nach der Helligkeit.
- `--primary-surface` fuer Flaechen mit Schrift oder Symbol darauf (Plakette, aktive Elemente, Kreise mit Icon). Bei weisser Schrift ist das die Themefarbe so weit abgedunkelt, dass die Schrift 4,5:1 erreicht; bei schwarzer entsprechend aufgehellt. Der Farbton bleibt, Farben mit genug Kontrast bleiben unveraendert. Gerechnet wird in PHP (`djs_theme_surface_color()` in `functions/theme/theme_colors.php`). Mit dem Customizer-Standard #00c2a9 wird daraus #008674, mit #2793ff #2078d0.
- `--primary-surface-shine` fuer Flaechen mit Glanzkante (Glanz-Buttons, Topbar, Menue-Reiter, Seitenzahlen): so dunkel, dass die Schrift auch unter der aufgehellten oberen Haelfte 4,5:1 erreicht (#00c2a9 wird #006e60).
- `--primary-surface-glass` fuer durchscheinende Flaechen in Themefarbe (Glas, Baender ueber Fotos): `--primary-surface-shine` mit 85 % Deckkraft. Es scheint hoechstens so viel durch wie der Glanz aufhellt.
- `--primary-text`, wenn die Themefarbe Textfarbe ist (Links, Ueberschriften, Kontur-Buttons, Titel in Listen). Gleicher Farbton, aber so weit abgedunkelt (hell) bzw. aufgehellt (dunkel), dass der Text auf der unguenstigsten Flaeche des Schemas 4,5:1 erreicht. Im hellen Schema ist das die Kachel ueber einem schwarzen Bild (#e1e1e1), im dunklen die Inhaltsflaeche (#50525a). Gerechnet wird in PHP (`djs_theme_text_color()`); mit #00c2a9 wird daraus #007163 bzw. #5dd8c9. Die Skin-Farbe selbst erreicht auf den Glasflaechen oft nur 2 bis 3:1. Auf Grund, der unabhaengig vom Schema dunkel oder hell ist (Footer, Flaechen aus der Palette), gilt `--primary-text-on-dark` bzw. `--primary-text-on-light`. Eine Kachel (`--glass-tile`) auf einer Inhaltsflaeche ist im dunklen Schema heller als diese (#58595e): Sie setzt `--primary-text: var(--primary-text-on-tile)`.

**Block-Editor.** Die Palette steht in `theme.json`. "Theme: Primary" folgt der Linkfarbe aus dem Customizer (`functions/theme/theme_colors.php`). Als Hintergrund ohne eigene Schriftfarbe bringt jede Palettenfarbe die passende Schrift mit, und "Theme: Primary" wird dann zu `--primary-surface` (`blocks.css`, Abschnitt "Flaechen aus der Palette"). Links darin nehmen die Themefarbe passend zum Grund, auf Primaer- und Akzentfarbe die Schrift der Flaeche mit Unterstreichung.

## Glas, Flaechen, Schatten

- **Glas:** `--glass-filter` (Unschaerfe 5px, Saettigung 125 %) auf halbdurchsichtigen Flaechen. Header, Rahmen, Panel, Kachel, Popover und Fenster haben je eigene Tokens.
- **Kacheln ausserhalb des Rahmens:** `--glass-tile`, eine feine Kante in `--glass-shine`, `--tile-drop` als Schatten, Rundung `--radius-box`. Mit "Grosser Rahmen" bekommen sie eine dunkle Kante `--bigborder` (16px, schmal 10px) in `--glass-edge` und die Rundung `--radius-big`.
- **Inhaltsflaechen im Rahmen:** deckender (`--glass-panel`), kleine Rundung `--radius-panel`, keine eigene Unschaerfe.
- **Ohne Rahmen:** Inhalte liegen direkt auf dem Hintergrund, getrennt durch Linien. Darueber liegt ein Schleier in der Grundfarbe (`--color-base-100`, Deckkraft `--page-veil-alpha`), sonst stuende dunkle Schrift auf dem dunklen Bild. Wie deckend, stellt der Customizer je Schema ein (Hintergrundbild, "Schleier ueber dem Hintergrund"): hell von Haus aus 94 % wie `--surface-alpha`, dunkel 0 %. Bei "Transparenz reduzieren" deckt er hell mindestens 98 %. Mit Rahmen gilt dasselbe ueberall, wo kein Rahmen (`.page-shell`) den Inhalt traegt, also auf der Startseite aus Abschnitten.
- **Transparenz reduzieren:** Stellt das System das ein, faellt die Unschaerfe weg und die Flaechen werden deckender (`tokens.css`).
- **Schatten:** `--glass-drop` fuer schwebendes Glas, `--tile-drop` fuer Kacheln. Im Block-Editor heissen sie "Glas" und "Kachel".

## Rundungen

Alle Rundungen kommen aus dem Customizer ("Theme corner") ueber `tokens.css`:

| Token | Fuer | Vorgabe |
| --- | --- | --- |
| `--radius-box` | Karten, Kacheln, Fenster | 1rem |
| `--radius-field` | Buttons, Felder | 0.5rem |
| `--radius-selector` | kleine Schalter | 0.5rem |
| `--radius-big` | Kacheln mit grossem Rahmen | 2rem |
| `--radius-small` | kleine Flaechen im Inhalt | 0.625rem |
| `--radius-panel` | Inhaltsflaechen im Rahmen | 5px |

## Schrift

- **Schriftart:** die Website-Schrift aus dem Customizer (`--font-sans`, Name "SiteFont"); fuer Code Anonymous Pro. Zur Wahl stehen die Schriften aus `functions/font/site-fonts.json`, neue baut `tools/site-fonts.py`. Eine neue Seitenschrift braucht echte Staerken von 300 bis 700 (die alten Familien SiteFontLight bis SiteFontBold zeigen auf sie), Umlaute und Eszett, Ziffern, die gleich breit stehen koennen (von Haus aus oder mit `tnum`, `tabular-nums` in Zahlenspalten und Zaehlern), und eine Lizenz, die das Mitliefern erlaubt (OFL). Die Ersatzschrift in ihren Massen rechnet das Werkzeug mit, sonst springt der Text, wenn die Schrift ankommt.
- **Schrift der Ueberschriften:** von Haus aus die Seitenschrift. Waehlt man im Customizer eine andere (Lokale Schriftart > Schrift der Ueberschriften), haengt `djs_heading_font_inline_css()` (`functions/font/site_fonts.php`) deren `@font-face`-Regeln unter dem Namen "SiteHead" als Inline-CSS hinter die Seitenschrift und setzt `--font-heading`. Ohne Wahl, mit derselben Datei wie die Seitenschrift oder mit eigener Typografie laedt nichts dazu. Ueberschriften nehmen `var(--font-heading, var(--font-sans))`: h1 bis h6 und die Titel ohne h-Tag (`.entry__title`, `.support-box__title`); ein neuer Titel ohne h-Tag kommt in dieselbe Regel in `base.css`. Vorgeladen wird ihre Staerke 500 (Bannertitel). Menue, Brotkruemel, Schalter und der Schriftzug des Logos bleiben in der Seitenschrift.
- **Grundgroesse:** aus dem Customizer am `<html>` (Standard 16px). Alle rem-Werte wachsen mit.
- **Ueberschriften der Seite** (`src/css/base.css`): h1 bis h3 gleitend (`clamp`), h4 1.25rem, h5 1.0625rem, h6 0.9375rem in Grossbuchstaben. Zeilen umbrechen ausgewogen (`text-wrap: balance`), Absaetze und Bildunterschriften ohne einzelnes Wort in der letzten Zeile (`text-wrap-style: pretty`).
- **Ueberschriften im Beitrag** (`glass.css`, aus dem alten Theme): h1 2.2em, h2 Customizer "Beitragstitel" (`--post-font-size`, 1.75rem), h3 1.8em, h4 1.6em, h5 1.4em, h6 1em.
- **Schriftgroessen im Block-Editor** (`theme.json`): Klein 0.875rem, Mittel 1.25rem, Gross 1.75rem (wie h2 im Beitrag), Extragross 2.2rem (wie h1 im Beitrag).
- **Symbole:** Material Icons (Ligaturen, z. B. `chevron_right`) und Font Awesome. Beide bleiben vollstaendig, werden also weder entfernt noch auf eine Auswahl gekuerzt: Gespeicherte Inhalte und Plugins im ganzen Netzwerk nutzen Symbole, die im Theme-Code nicht vorkommen.

## Abstaende und Breiten

- **Zwischen Bloecken im Inhalt:** `--flow` (1.25em, `content.css`).
- **Innenabstand von Beitraegen und Seiten:** `--post-pad` (`clamp(1.25rem, 2.5vw, 1.875rem)`).
- **Seitenbreite:** `--container-site`, 73.125rem; ab 120rem 98.125rem.
- **Rand des Inhaltsrahmens:** `--frame-gutter` (`clamp(0.5rem, 2.5vw, 2rem)`), ebenso fuer Topbar, Kopfzeile und Bannertext.
- **Abstaende im Block-Editor** (`theme.json`):

  | Stufe | Wert | Bedeutung |
  | --- | --- | --- |
  | 2XS (20) | 0.5rem | |
  | XS (30) | 0.75rem | |
  | Klein (40) | 1rem | |
  | Mittel (50) | 1.25rem | der Abstand zwischen Bloecken |
  | Gross (60) | `clamp(1.5rem, 3vw, 2.375rem)` | Innenabstand einer Flaeche |
  | XL (70) | `clamp(2.25rem, 5vw, 3.5rem)` | |
  | 2XL (80) | `clamp(3rem, 7vw, 5rem)` | |

- **Umbrueche:** 40rem, 48rem, 62rem, 70rem (ab hier volle Navigation, wenn sie passt - siehe "Menue im Header"; `--breakpoint-nav`), 75rem, 120rem. Neue Regeln nutzen diese Stufen; neue Stufen nur mit gutem Grund.

## Bausteine

### Glanz-Button

Quelle: `glass.css`, Abschnitt Buttons.

- Der Verlauf in `--primary-surface-shine` laeuft zu den Raendern in eine dunklere Kante (`--btn-edge`) aus. Darunter liegt `--btn-edge` als Grundfarbe, nicht Transparenz: sonst hellte ein heller Hintergrund die Raender auf. Die obere Haelfte ist aufgehellt: `inset 0 2.75em 0 -1.5em` in Weiss mit 15 %.
- Beim Ueberfahren werden Flaechen in Themefarbe dunkler, nicht heller (15 % Schwarz), damit die Schrift lesbar bleibt.
- Links liegt ein Icon-Feld als `::before`: 2.125em breit, 15 % Schwarz, mit dem Material-Icon aus `--btn-glyph` (Standard `chevron_right`) oder einem eigenen `<span class="material-icons">`.
- Beim Ueberfahren schiebt sich das Feld ueber den ganzen Button (`width 0.5s ease`). Die Textkante wechselt von `0 1px 1px` auf `0 0 1px` (`0.3s ease`).
- Schrift `--btn-font-size` (0.9rem), Staerke 300. Mindestbreite `--btn-min-width` (250px), Mindesthoehe 2.3125rem, Rundung `--radius-field`.
- Eingesetzt bei `.btn-primary`, `.btn` im Inhalt, Kommentar-Antwort, Suche im Widget, im Reiter-Block und im Button-Block (Stil "Gefuellt").
- Das ist der Knopfstil "Glanz". "Satin" und "Glas" (siehe "Stil-Einstellungen") tauschen nur Flaeche, Kante und Schatten; Icon-Feld, Masse und Animation bleiben.

### Rahmen-Button

- `.btn-outline` hat eine feine helle Kante und fuellt sich beim Ueberfahren in Themefarbe.
- Der Stil "Kontur" des Button-Blocks ist gleich gebaut, hat Kante und Schrift aber in `--primary-text`, damit er auf hellen Flaechen sichtbar bleibt. Er ist so hoch wie der Glanz-Button.

### Abschnittsueberschrift

Quelle: `glass.css`.

- Titel in `--heading-title` mit Textkontur.
- Darunter eine 2px-Linie, hoechstens 250px oder 70 % breit, mit einem Balken (100 x 6px) und einer Raute (12px, leuchtend) in Themefarbe.
- Das gilt fuer den klassischen Akzentstil. In den anderen steht dort das Zeichen des Stils oder, in der Familie "Fassung", nichts - dann traegt der Titel die Fassung.
- Das ist der Abschnittskopf "Mittig", die Vorgabe. "Links mit Link" und "Gross mit Kennung" stehen unter "Stil-Einstellungen".

### Akzentstile

Quelle: `functions/theme/accent_style.php` (Liste, Klassen, Namen), `accent.css` (Aussehen). Customizer: Theme-Stil > "Akzentstil".

- Der Akzentstil bestimmt, wie Kaesten, Karten und Ueberschriften in Themefarbe gezeichnet werden. "Klassisch" ist die Vorgabe: farbige Kante links (4px) an Kaesten, Karten und Ueberschriften, Linie mit Balken und Raute unter Abschnittsueberschriften.
- Jeder andere Stil ersetzt beides. Eine farbige Kante links gibt es in keinem neuen Stil, und neue Bausteine bekommen keine.
- **Familie "Zeichen"** (`.accent-mark`): ein Zeichen unter Abschnittsueberschriften (mittig), unter Kartenkoepfen und "Bereich" (linksbuendig) und an der Oberkante von Zitaten. Stile: Lichtlinie, Messskala, LED-Reihe, Puls, Bemassung, Leiterbahn, Morsezeichen, Pegel. Ein Stil liefert nur Werte: `--mark-h` und die Bilder `--mark-start`, `--mark-mid`, `--mark-end`, wahlweise Maske (`-mask`), Form (`-clip`) und Breiten.
- **Familie "Fassung"** (`.accent-frame`): Karten und Titel werden eingefasst; unter der Abschnittsueberschrift steht nichts oder ein eigenes Zeichen des Stils. Stile: Eckwinkel, Schnittkante, Passkreuze, Cursor, Schriftfeld, Binaerzaehler, Signatur, Typenschild, Hoehenlinien, Koordinatenrahmen, Sternbild, Monogramm, Schichten, Halbton, Schraffur. Der Kartenkopf ist durch eine feine Linie in `--accent-hairline` getrennt.
- **Stile mit Werten:** Schriftfeld, Binaerzaehler, Signatur, Sternbild und Monogramm zeigen Werte des Bereichs (Name, Anzahl, Nummer), der Koordinatenrahmen seine Felder. Ihr Markup kommt aus `djs_accent_card_markup()` und `djs_accent_heading_markup()`, nur beim gewaehlten Stil und mit `aria-hidden` - die Werte stehen schon lesbar in der Karte. "Schichten" setzt eine Klasse an die Karte (`djs_accent_card_class()`): ein bis drei Blaetter nach dem Anteil am groessten Bereich. Ein Baustein, der solche Stile tragen soll, ruft diese Funktionen an seinen Stellen (Klasse, Icon, unter dem Kopf, am Ende) auf.
- In der Trennlinie der Abschnittsueberschrift ist `<span>` die Raute des klassischen Stils - Markup eines Stils nimmt dort ein anderes Element (`<i>`, `<b>`, `<svg>`).
- Ein neuer Baustein mit Kopf oder Titel haengt sich an diese Regeln (Selektor in `accent.css` ergaenzen), statt eine eigene Kante oder Linie in Themefarbe mitzubringen.
- Ein neuer Stil: Eintrag in `DJS_ACCENT_STYLES` mit Familie, Name in `djs_accent_style_labels()`, Block `.accent-<name>` in `accent.css`. Der Test `tests/accent-style.test.mjs` gleicht die drei ab.

### Kachelstile

Quelle: `functions/theme/tile_style.php` (Liste, Teile der Karte, Rechnungen, Namen), `tiles.css` (Aussehen), `template-parts/tool/overview.php` und `area-grid.php`, `area-card.php` (Markup). Customizer: Theme-Stil > "Kachelstil".

- Der Akzentstil verziert eine Karte, der Kachelstil ordnet ihren Inhalt. Er gilt fuer Toolbox und Databox in der Darstellung "Hub" - fuer die Karten der Bereiche und fuer die der Tools darin - und fuer die Uebersichten von "Fehler & Loesungen" (Karten der Systeme) und "Ratgeber" (gebaut wie die Karte eines Tools). "Klassisch" ist die Vorgabe und der bisherige Aufbau; nur die anderen setzen Klassen (`.tool-tiles`, `.tool-tiles--<name>`). Beide Stile sind frei kombinierbar.
- **Aufteilung:** `::before`, `::after`, `box-shadow` und `clip-path` der Bereichskarte und `::after` ihres Kopfs gehoeren dem Akzent. Ein Kachelstil zeichnet seine Flaechen am Kopf (`::before`), am Iconfeld oder als Hintergrund der Karte. Flaechen liegen auf `z-index: -2`, Muster und Zeichen des Akzents auf -1, Schrift auf 0; die Karte ist ein eigener Stapelkontext. Auf einem Farbfeld nimmt der Akzent `--on-field` statt der Themefarbe.
- **Stile mit eigener Form** (`DJS_TILE_FORMS`, Klasse `.is-form`): Lochwand, Anzeigetafel, Diskette, Liniennetz, Serverschrank, Messgeraet, Aktenordner, Wabe, Inhalt. Ihre Karte ist kein Kasten, deshalb ist der Akzent dort aus; nur bei Diskette und Inhalt steht sein Zeichen unter dem Namen, und die Signatur ersetzt das Icon ueberall, wo eines steht. An den Ueberschriften der Seite gilt er weiter. `clip-path`, `rotate` und `translate` einer Form halten die Klickflaeche fest: Der Link muss danach noch ueber die ganze Form reichen, der Fokusrahmen darf nicht abgeschnitten sein.
- **Werte als Bild:** Breite eines Ordners, Fuellung einer Wabe, Ausschlag eines Zeigers, Laempchen und Farbkraft folgen der Wurzel des Anteils am groessten Bereich (`djs_tile_level()`), sonst saehen alle kleinen gleich aus. PHP liefert sie als CSS-Variablen (`djs_tile_vars()`, `djs_tile_grid_style()`), die Anzahl steht immer auch als Zahl da.
- **Festes Farbschema:** Papier und Gehaeuse sehen hell wie dunkel gleich aus (`DJS_TILE_SCHEMES`); alles darin nimmt die Werte dieses Schemas. Flaechen, die mit dem Schema gehen, mischen sich aus den Grundfarben: `--cabinet`, `--hole`, `--sheet`.
- **Farbfelder** tragen immer weisse Schrift, in beiden Schemata: `--tool-field` (Verlauf) und `--field-shine`, aus `--link-color-field` gerechnet (4,5:1 mit jeder Themefarbe).
- **Kartenflaeche:** `--tool-card-face`. Im Rahmen liegt die Karte auf Glas; hell ist sie dort getoent, sonst stuende Weiss auf Weiss. Ohne Rahmen liegt sie auf dem Grund der Seite und nimmt `--glass-panel`.
- **Klickflaeche:** Was wie eine Taste aussieht, ist auch eine - der Link des Titels reicht dann ueber den ganzen Kopf, bei Karten ohne Liste ueber die ganze Karte. Das Ziel bleibt ein einziger Link.
- **Karten der Tools** (`.tool-hub__cards > li`) bekommen kein `display`: Der Filter blendet sie mit `[hidden]` aus.
- **Volle Reihen** (`.card-grid--fill`): Verzeichnisse mit wenigen Karten lassen neben ihnen keinen Platz leer. Bleiben fuer die letzte Reihe eine oder zwei, teilen sie sich die ganze Breite, bei einer gibt die Reihe darueber eine ab (2 + 2 statt 3 + 1). Stile mit eigenem Raster haben ihre Regeln dafuer am Ende von `tiles.css`. In einer Reihe sind alle Karten gleich hoch; damit kurze Listen darin nicht leer wirken, zeigt auch die laengste nur drei oder vier Eintraege, und die kurzen bekommen ganze Kurztexte (`texts` in `area-card.php`). Das Raster der Bereichskarten gibt es einmal: `template-parts/tool/area-grid.php`.
- **Eigenes Stylesheet:** `assets/dist/tiles.css`, `media="screen"`, ausgegeben von `djs_tile_stylesheet()` vor der Uebersicht. Gedruckt wird immer der bisherige Aufbau, er muss also mit dem Markup jedes Stils funktionieren.
- Ein neuer Stil: Eintrag in `DJS_TILE_STYLES` mit den Teilen, die er weglaesst, Name in `djs_tile_style_labels()`, Block `.tool-tiles--<name>` in `tiles.css`, falls noetig ein Zweig in `djs_tile_tool_markup()` (Karte eines Tools) oder `djs_tile_figure_markup()` (Figur im Kopf einer Bereichskarte, in `sections.css` ausgeblendet). Namen, die zerlegt oder gezaehlt werden, vorher durch `djs_tile_plain()`. `tests/tile-style.test.mjs` und `tests/tile-style.test.php` gleichen sie ab. Danach alle Akzentstile darauf ansehen, hell und dunkel, mit und ohne Rahmen, dazu sehr lange Bereichsnamen und Safari.

### Stil-Einstellungen

Quelle: `functions/theme/style_options.php` (Liste, Klassen, Texte), `tokens.css` (Flaechenton), `style-options.css` (alles andere). Customizer: Theme-Stil > "Flaechenton", "Licht", "Titel", "Knoepfe", "Abschnittskoepfe", "Kopfleiste beim Scrollen", "Leseansicht", "Blocksatz".

- Jede Einstellung ist eine Auswahl aus festen Werten. Der erste ist die Vorgabe und der bisherige Look, er setzt keine Klasse; jeder andere setzt `<praefix>-<wert>` am `<html>` (`djs_html_theme_attr()`, im Block-Editor `scripts/editor.php`). Am `<html>`, nicht am `<body>`: Der Flaechenton tauscht Tokens, und am `:root` abgeleitete Tokens (`--tool-card-face`) folgen nur dort.
- **Flaechenton** (`tone-tinted`, `tone-deep`): eigene Werte der Glas- und Grundfarben in `tokens.css`, je Ton im dunklen, hellen und automatisch-dunklen Block und bei "Transparenz reduzieren". "Getoent" mischt etwas Themefarbe in die Flaechen, "Tief" ist dunkel fast schwarz, hell weisse Flaechen auf einem dunkleren Rahmen, dazu eine feine Kante `--tone-edge` an den Inhaltsflaechen. Nur Tokens, die es im klassischen Ton gibt.
- **Licht** (`light-glow`, `light-rim`): "Schein" legt weiches Licht in Themefarbe hinter die Abschnitte (`::before` des Abschnitts), eine Lichtkante oben an die Kacheln und ein Glimmen um die Abschnittstitel. "Kantenlicht" zeichnet eine feine Kante um die Kacheln, beim Darueberfahren heller mit innerem Schein, und einen Lichtfleck, der der Maus folgt (`.light-spot`, `initLightSpot()` in `theme.js`). Kante und Schein bleiben in der Kachel: Das Karussell der Toolbox schneidet ab, was ueber den Rand ragt. Die Kante ist ein `outline` nach innen und weicht dem Fokusring. Staerken je Schema: `--glow-share`, `--spot-light`, `--spot-blend`. Bei "Transparenz reduzieren" bleiben nur die Kanten, ohne Maus oder mit "Bewegung reduzieren" gibt es keinen Lichtfleck.
- **Titel** (`titles-bold`): Karten-, Banner- und Abschnittstitel und die Ueberschriften im Beitrag in 650, enger gesetzt (-0.02em), die grossen Titel der Blog-Karten kleiner. Die Staerke der Service-Titel aus der eigenen Typografie bleibt.
- **Knoepfe** (`buttons-satin`, `buttons-glass`): Jede Flaeche im Glanzstil folgt - Theme-Buttons, Reiter, Absende-, Such- und Abonnieren-Knopf, Knoepfe in Fenstern und im Cookie-Hinweis, Teilen-Knoepfe, Menue-Knopf, Feld der Beitragsnavigation, Kopf der Kachel "Taste" (in `tiles.css`). Die Farbe steht als `--btn-tone` am Element, damit Aktionsknoepfe ihre Farbe behalten. Glas nimmt Fuellung und Schrift aus Tokens je Schema (`--btn-glass-*`): dunkel weisse Schrift, hell die abgedunkelte Knopffarbe; das Icon-Feld deckt, schiebt es sich ueber den Knopf, wird die Schrift hell. Auf dem weissen Rahmen von Such- und Abonnieren-Feld liegt Glas auf der Farbe des Eingabefelds. Rote Schliessen-Knoepfe, Seitenzahlen, die Bedienknoepfe am Rand und der Abspielknopf der Playlist bleiben beim Glanz.
- **Abschnittskopf** (`head-start`, `head-kicker`): Beide stehen buendig mit dem Inhalt darunter (Raster und Karten beginnen an der Innenkante des Abschnitts) - links Titel, Trenner und Text (hoechstens 46rem), rechts unten der Link zur Gesamtansicht, darunter eine Haarlinie. Der Link (`.section-heading__more`) hat Masse, Rahmen und Uebergang der Felder zur Wahl (`.catalog-chip`: 2.75rem hoch, Rundung 0.6rem, Rahmen 14 %, beim Darueberfahren in Themefarbe, 0.3s), sein Pfeil rueckt 0.2rem nach rechts; unter 40rem steht er unter dem Text. "Links" setzt den Trenner des Akzentstils an den Anfang (klassisch: Balken und Raute links, Linie laeuft aus; Zeichen: das linksbuendige Bild in 18rem). "Gross" setzt ueber den Titel die laufende Nummer (zweistellig) und die Rubrik in Themefarbe (Versalien, 0.22em gesperrt, dazwischen ein Strich), der Titel bis 3.25rem, statt Trenner und Haarlinie eine Verlaufslinie aus der Themefarbe. Markup: `djs_section_heading()` (posttypes.php) gibt Rubrik und Link nur in diesen Stilen aus und meldet, ob der Link im Kopf steht - `djs_section_more()` laesst dann den Knopf unter dem Abschnitt weg. Rubriken: `djs_section_kicker_defaults()`, je Rubrik ein Textfeld im Customizer (sichtbar mit "Gross"), leer = der uebersetzte Name. `tests/section-heading.test.php` prueft Ausgabe, Nummer, Rubriken und die Vorlagen.
- **Kopfleiste beim Scrollen** (`header-island`): Nur der feste Header, sobald er verkleinert ist (`is-scrolled`). Die Leiste selbst wird durchsichtig und laesst Klicks durch; die Insel ist ihr `::before` - Glas des verkleinerten Headers, Rahmen aus Themefarbe und Glanzkante, Rundung 99rem (unter 70rem die der Kaesten), Schatten wie bisher und ein Schein in Themefarbe, eingeblendet in 0.3s. Abstand zum Rand `--island-gap` (0.5rem), seitlich `--island-inset`: so weit eingerueckt, dass Cookie- und Barrierefreiheits-Knopf in den Enden sitzen (Kaestchen 46px, 5px vom Inselrand), mindestens der Abstand. Oben schliesst die Insel an die Admin-Leiste an; bei gestapelten Headern ist sie die Menueleiste (die Logo-Zeile scrollt mit `--header-hide` weg). Die Kaestchen werden rund (`style-options.css` ausserhalb der Ebene, wie `plugins.css`), der Einzug von Logo und Werkzeugen waechst um den Abstand. Reiter werden Pillen mit 0.5rem Luft, das schraege Logofeld (Stil 5) schneidet der Umriss des Logos am runden Ende ab (`clip-path` mit absoluten Massen aus `--page-w`, denn 100% waere dort die Logobreite). Unter 70rem rueckt der Menue-Knopf vom Inselende ab, das offene Menue haengt mit gleichem Einzug darunter.
- **Leseansicht** (`reading-contents`): Die einzige Einstellung mit eigenem Markup (`functions/theme/reading.php`), nur in Beitraegen. Ein Filter an `the_content` (Prioritaet 20, vor dem, was Plugins unter den Text haengen) setzt an jede h2 eine Sprungmarke aus ihrem Text und merkt sich die Ueberschriften; ab zweien beginnt die Seitenspalte mit dem Inhaltsverzeichnis (`template-parts/content/reading-toc.php`), auch ohne Widgets (`djs_reading_side()` in `djs_layout_start()`). Es ist eine Sidebar-Flaeche wie die der Widgets; sie reicht bis zu ihnen ans Spaltenende, das Verzeichnis laeuft darin mit (sticky, Abstand wie die Kaesten der Ratgeber) und rollt selbst, wenn es nicht in die Hoehe passt. Zeilen mit den Massen der Felder zur Wahl (2.75rem, Rundung 0.6rem, 0.3s), Nummer im Kreis (1.625rem), erledigt ein Haken auf Themefarbe, aktuell die volle Themefarbe und die Zeile getoent. Unter 62rem faellt das Verzeichnis weg (es stuende erst unter dem Beitrag). Lesezeit (200 Woerter je Minute) und Woerter stehen als Meta-Zeile unter dem Titel. `assets/js/reading.js` (nur dort geladen) setzt `--read-progress` an die Kopfleiste: In der verkleinerten Leiste wird die Linie aus zwei Hintergrundlagen gezeichnet - Spur in gedaempfter Themefarbe, darauf der gelesene Teil -, in der Insel laeuft der Fortschritt an ihrer Unterkante und folgt den runden Enden. Aktuell ist der Abschnitt, dessen Ueberschrift ein Drittel des Fensters unter der Kopfleiste erreicht hat (`aria-current="location"`). `tests/reading.test.php` prueft Woerter, Lesezeit, Sprungmarken und dass Vorlagen, Skript und CSS dieselben Namen benutzen.
- **Blocksatz** (`justified-all`, `justified-none`): "Wie gesetzt" laesst jeden Absatz, wie er im Editor steht, und die Karten, wie das Theme sie setzt. "Ueberall" setzt den Fliesstext im Blocksatz mit Silbentrennung: Absaetze und Listen im Inhalt (auch in Gruppen, Spalten, Akkordeons, Reitern und den Schritten der Ratgeber), die Felder der Loesungen ohne Meldung und Hilfe, Auszuege, Autorenbox, Kommentare, Mediathek, Text-Widgets der Seitenspalte, Kurztexte der Tool- und Trefferkarten. Nur Fliesstext und direkt angesprochen - ein so gesetztes Element erbt keine Ausrichtung mehr, darum keine Bausteine mit zentriertem Text, keine Zitate (fremder Text mit langen Zeichenketten) und nie Ueberschriften. Die Regel steht in `:where()` und ist damit schwach: zentrierende Stile und die Ausrichtung aus dem Editor (`has-text-align-*`, ungelayert) gewinnen. "Nirgends" setzt das Token `--prose-justify` auf `start`: Jeder Blocksatz des Themes liest es (`text-align: var(--prose-justify, justify)`); die Ausrichtung aus dem Editor (WordPress, Blockstil und Klasse des Erweiterungs-Plugins, `style`-Angaben alter Beitraege) setzt ein ungelayerter Block am Ende von `style-options.css` zurueck. `tests/style-options.test.mjs` verlangt fuer jeden Blocksatz im CSS das Token (Ausnahme Zier-Lineale mit `text-align-last: justify`) und fuer "ueberall" Silbentrennung und keine Ueberschrift.
- **Regeln ab oder unter 70rem** beginnen mit `html.<klasse>`: `tools/nav-compact.mjs` stellt sie unter `:where(html:not(.nav-compact))` bzw. `:where(html.nav-compact)`, und nur mit `html` vorn landet die Bedingung am selben Element (`html:where(...)`) statt bei einem Vorfahren, den es ueber `<html>` nicht gibt. `tests/style-options.test.mjs` prueft beides, in der Quelle und im Bau.
- `tests/style-options.test.mjs` gleicht Liste, Vorgaben, Texte und CSS ab, prueft die Ton-Bloecke und findet jede Regel mit Glanzverlauf oder Glanzkante: Fuer ihre Selektoren muss es eine Regel je Knopfstil geben oder eine begruendete Ausnahme im Test. Ein neuer Knopf im Glanzstil bekommt also seine Regeln in `style-options.css` (bei ungelayerten Plugin-Regeln ausserhalb der Ebene, wie dort beschrieben).
- Eine neue Einstellung: Eintrag in `DJS_STYLE_OPTIONS`, Texte in `djs_style_option_texts()`, Vorgabe im Setup (`theme_setup_data.php`), CSS mit der Klasse vorn. Danach in beiden Schemata, mit und ohne Rahmen, mit jedem Akzent- und einigen Kachelstilen ansehen.

### Weitere Bausteine

- **Datums-Plakette und Format-LED** an Beitraegen: `glass.css`, Abschnitt Beitraege. Die LED ist weich in die Oberflaeche eingelassen, in drei Lagen ohne harte Kante: Das Element traegt den Schein als Verlauf, der ins Nichts auslaeuft (`--glow-share`, im hellen Schema schwaecher), `::before` ist die Mulde (oben tiefer, unten vom Licht getoent, Rand per Maske auslaufend), `::after` die Linse mit Glanzlicht und Kontaktschatten. Die Farbe je Beitragsformat steht als `--led`; `--led-on` (registriert mit `@property`) dimmt Linse und Schein zusammen - beim Ueberfahren gestuft aus und an. Nur die Linse nimmt die Maus an, das groessere Element laege sonst ueber dem Kartentitel. `tests/content-led.test.mjs`.
- **Reiter:** Glanz-Buttons. Nicht gewaehlte sind ueber die Saettigung gedaempft (weniger Deckkraft machte auch die Schrift blasser), der gewaehlte leuchtet in Themefarbe.
- **Akkordeon:** feine Kante, getoente Flaeche, Titelzeile mit Hover-Flaeche, offen in Themefarbe, der Pfeil dreht sich beim Oeffnen.
- **Menue im Header:** Ab 70rem steht es waagerecht in einer Zeile; wird es eng, gibt das Logo nach, bis auf 60 % seiner Breite. Passt es dann nicht, oder laeuft die Reiterleiste eines gestapelten Headers ueber, klappt es hinter den Menue-Button wie auf schmalen Bildschirmen. `assets/js/header-fit.js` misst das vor dem ersten Zeichnen und setzt `nav-compact` an `<html>`; `tools/nav-compact.mjs` stellt beim Bau jede Regel aus `@media (width >= 70rem)` unter `:not(.nav-compact)` und wiederholt die Regeln aus `@media (width < 70rem)` fuer `.nav-compact`. Regeln am Umbruch des Menues stehen deshalb in genau diesen beiden Schreibweisen und nie verschachtelt, sonst bricht der Bau ab (`tests/nav-compact.test.mjs`).
- **Gemeinsamer Menuepunkt "Wissen"** (`functions/menu/catalog_menu.php`): Stehen mindestens zwei der Verzeichnisse (Fehler & Loesungen, Ratgeber, Mediathek) in der obersten Ebene, ziehen sie beim Ausgeben in ein Untermenue. Ein neuer Bereich kommt von selbst dazu, sobald er in `djs_catalogs()` steht. Das gespeicherte Menue bleibt unberuehrt (`tests/catalog-menu.test.php`).
- **Abstand der Menue-Reiter:** richtet sich nach der Breite ihrer Zeile, nie nach dem Fenster: 19px wie im alten Theme, sobald die Zeile voll breit ist, je 25px schmalere Zeile 1px weniger, bis 12px (`100cqi`, die Zeile ist dafuer ein Container). So waechst das Menue nicht weiter, wenn die Zeile an der Seitenbreite stehen bleibt, und ein Menue, das bei einer Breite passt, klappt bei keiner groesseren ein. Bis 12 Reiter gilt das sicher; ein steilerer Verlauf braeche es (`tests/nav-compact.test.mjs`).
- **Symbole der Topbar** (Social Media und andere externe Dienste): Kaestchen in einer Zeile neben den Kontaktdaten. Passen sie dort nicht hin, stehen sie hinter einem Knopf im selben Kaestchen (`fa-share-nodes`), der sie als Pop-over zeigt - Aufbau, Masse und Glas wie beim Sprachumschalter, je Zeile Symbol und Name. `assets/js/header-fit.js` setzt dafuer `site-topbar--compact` an die Topbar, gemessen wie beim Menue (vor dem ersten Zeichnen, mit derselben Schwelle); `template-parts/global/social-media.php` gibt Knopf und Namen nur mit `"collapse" => true` aus (`tests/topbar-compact.test.mjs`).
- **Kaestchen am Rand der Kopfleiste:** Cookie-Knopf links, Barrierefreiheit rechts, je 5px vom Rand. Wo der Rand neben der Kopfzeile schmaler ist als sie (von 70rem bis gut 1270px), ruecken Logo und Werkzeuge ein (`--header-side`, `plugins.css`); das Einklappen des Menues rechnet mit diesem Platz.
- **Was oben verdeckt bleibt** (`--sticky-offset`, `header-fit.js`): fester Header samt WordPress-Toolbar, ohne festen Header nur die Toolbar. Mitlaufendes klebt darunter (`top: calc(var(--sticky-offset, 0px) + 1.25rem)`). Sprungziele brauchen nichts Eigenes, den Abstand setzt `scroll-padding-top` am `<html>` (`base.css`) - ein `scroll-margin-top` am Ziel kaeme dazu.
- **Fehler & Loesungen** (`solutions.css`, `template-parts/solution/`): Alles steht auf den vorhandenen Flaechen. Die Karten der Systeme sind die Bereichskarten der Toolbox auf einer gemeinsamen Flaeche (`area-grid.php`), Akzentstil und Kachelstil gelten also auch dort. Farbfelder in Themefarbe (`--tool-field`, weisse Schrift) tragen nur die zwei wichtigsten Stellen: das Suchfeld und die kurze Loesung. Was wortwoertlich vom Bildschirm stammt - Meldung, Fehlercode, Befehl -, steht in der Schrift fuer Code; der Code als Schild (`.solution-badge`) vor dem Titel, auf der Seite eines Eintrags in der Titelzeile der Meldung. Umschalter und Systeme sind Schalter mit `aria-current` (`.catalog-chip`), gewaehlt mit Rand in Themefarbe wie ueberall. Im Ereignisprotokoll ist die gewaehlte Zeile ein Farbfeld; unter 62rem klappt die Vorschau unter der Zeile auf, statt daneben zu stehen. Der Titel eines Eintrags steht nur im Banner. Die Seite eines Eintrags hat keine Spalte daneben: Die Schritte sind mal drei, mal hundert Zeilen lang, neben ihnen bliebe immer ein leeres Stueck. Kurze Angaben stehen in Feldern (`djs_solution_panel()`: Titelzeile mit Symbol, darunter der Inhalt), je zwei gleich hoch in einer Reihe (`.solution-panels`), ein einzelnes am Ende in voller Breite. "Mehr zu ..." zeigt dieselben Zeilen wie die Suche als Karten (`.catalog-hits--cards`), hoechstens vier in einer Reihe, die sie immer ganz fuellen.
- **Ratgeber** (`guides.css`, `template-parts/guide/`): Die Karten der Uebersicht sind gebaut wie die eines Tools und tragen den Kachelstil; was nur sie haben - Bereich und Schritte -, ordnet je Stil der Abschnitt "Ratgeber" am Ende von `tiles.css`. Die Strecke ist eine Linie mit einem Knoten je Schritt (`--guide-knot`, `--guide-line`); erledigt heisst in Themefarbe gefuellt, mit Haken statt Nummer - nie nur die Farbe. Was zu einem Schritt gehoert, steht neben der Linie, nie darueber - auch ein aufgeklapptes Tool: Es beginnt an der Textkante und fuellt den Kasten nach rechts. Die Seitenspalte bleibt dabei stehen: Stand und Merkzettel laufen beim Lesen mit. Dieselbe Linie steht im Kleinen (`.guide-dots`) in Uebersicht, Suche und "Weitermachen", ein Punkt je Schritt. Farbfelder (`--tool-field`) tragen nur die Leiste der Werkbank und die Karten unter "Weitermachen". Die Werkbank macht alles groesser und legt die Knoepfe ueber die ganze Breite: Man trifft sie auch mit Handschuhen. Der Laufzettel ist Papier - weiss mit schwarzer Schrift in beiden Schemata, ohne Rundung, und gedruckt genau das, was man sieht. Der Text steht ungekuerzt da und hat die ganze Breite: keine Tools, Felder zum Eintragen darunter. Der Titel steht nur im Banner, gedruckt nur auf dem Blatt.
- **Mediathek** (`media.css`, `template-parts/media/`): Ein Video ist ein Gegenstand - Ruecken im Regal, Huelle davor, Zeile im Programm -, immer in der Farbe seines Senders (`.media-ink-0` bis `-8`, die Schriftfarbe gehoert dazu). Diese neun Farben sind fest und kommen nicht aus dem Customizer; sie stehen nur auf diesen Gegenstaenden, nie auf Flaechen oder Schaltern, und der Name des Senders steht immer dabei. Die Dicke des Rueckens und der Kreis (`.media-dial`, einmal herum ist eine Stunde) zeigen die Laufzeit, die Minuten stehen als Zahl daneben. Das Regal ist in beiden Schemata dunkel wie der Rahmen. Vorschaubilder der Anbieter gibt es nicht. Was es nicht mehr gibt, ist eine gestrichelte Luecke, keine Warnung. Merken und Gesehen sind Schalter mit `aria-pressed` und Symbol, gefuellt heisst an.
- **Arten der Mediathek** (`template-parts/media/kinds.php`, `films.php`, `own.php`, `music.php`, `sounds.php`): Jede Art ist ein eigener Gegenstand - Plakatwand, Leinwand mit Filmstreifen, Plattenteller mit Kisten, Brett der Zitate - und bleibt wie das Regal in jedem Schema dunkel; Leiste der Arten und Detailfelder nehmen die Farben des Schemas. Die Wand hat keine Luecke: `djs_media_wall_spans()` rechnet die Breite der Trennkarten fuer jede Spaltenzahl aus `DJS_MEDIA_WALL_COLUMNS`, die Wand setzt sie per Container-Abfrage (`--s8` bis `--s2`); ein neues Raster braucht beides (`tests/media.test.php`). Ein geoeffnetes Feld fuellt immer eine ganze Reihe. Kisten und Tasten fuellen ihre letzte Reihe ueber die Breite. Eine Kiste waechst mit ihren Platten (`--n` aus `music.php`); was nicht nebeneinander passt, steht auf einem weiteren Brett, seitlich scrollt nichts - eine verdeckte Scrollleiste erreicht keine Maus. Player von aussen (`player.php`) laden ohne Einwilligung nur auf Knopfdruck; wer externen Inhalten zugestimmt hat, bekommt sie gleich, ohne Knopf, aber spielen laesst sie erst ihr eigener. "Passt dazu" (`related.php`) zeigt denselben Gegenstand wie die Seite der Art, aus denselben Bausteinen (`poster.php`, `frame.php`, `sleeve.php`, `djs_media_front()`), nie eine eigene Karte. Wie viele dort stehen, sagt `DJS_MEDIA_MATES`: nur Zahlen, die bei jeder Breite volle Reihen geben; eine neue Zahl braucht ihre Spalten in `media.css` (`data-count`). Ein Standbild liegt absolut in seinem Feld, sonst zaehlt WebKit die Hoehe des Videos zur Zeile.
- **Gemeinsame Bausteine der Verzeichnisse** (`catalog.css`, `template-parts/catalog/`): Schalter (`.catalog-chip`), Ansichten, Zeile eines Treffers, Kaesten neben dem Eintrag, Befehlsblock mit dem Symbol "Kopieren" (Glanz-Button, nur sein Icon-Feld, 2rem; `--copy-size`). "Fehler & Loesungen", "Ratgeber" und "Mediathek" binden sie ein; ein neuer Bereich beginnt damit, nicht mit einer Kopie.
- **Vorschaubild fuer soziale Netzwerke** (`functions/theme/class-share-image.php`): dieselben Flaechen wie auf den Seiten - Hintergrund und Schleier des Schemas, darauf ein Schein der Themefarbe, der Rahmen mit grosser Rundung und Kante, darin die Flaeche mit kleiner Rundung. Der Titel steht in der Schrift der Ueberschriften, alles andere in der Seitenschrift, die Themefarbe lesbar auf der Flaeche gerechnet. Rahmen und Flaeche sind auf dem Bild deckend, ihre Farben stehen je Schema in `DJS_Share_Image::PALETTES`; aendert sich das Aussehen, `VERSION` erhoehen, dann entstehen alle Bilder neu.
- **Eingebettetes Tool** (`template-parts/tool/embed.php`): Der Rahmen fuellt den Rahmen der fremden Seite, deren Code die Ecken mit der Rundung des Rahmens (`--radius-box`) abschneidet. Darin wie auf der Seite des Tools 10px Glasrahmen und die Flaeche mit kleiner Rundung - deckend auf der Grundfarbe, weil darunter kein Hintergrundbild liegt und nichts von der fremden Seite durchscheinen soll. Titel als Link zum Tool, unter dem Inhalt der Hinweis "ohne Gewaehr" ohne eigene Kachel und hinter der gepunkteten Linie (wie bei "Merken") Symbol und Name der Website. Das Fenster "Einbetten" nimmt fuer das Farbschema die Reiter der Uebersicht (`.tool-hub__tab`), drei in einer Zeile.
- **Gruss in der Entwicklerkonsole** (`consoleGreeting` in `assets/js/theme.js`): Die Konsole gestaltet nur ueber `%c` und kann wenig CSS. Es gehen Verlaeufe, Rundungen (auch elliptische), Rahmen, Schatten, Systemschriften, `display:inline-block` und Bilder als `data:`-Adresse, auch SVG. Es gehen nicht: Bilder von `https:`, `display:block` und die Webfonts der Seite. Ein Zeilenumbruch in einem gestalteten Abschnitt teilt ihn in zwei Kaesten, Umbrueche stehen deshalb allein in einem Abschnitt ohne Stil. Zwischen zwei Abschnitten darf die Konsole umbrechen: Was zusammenbleiben muss, ist ein Abschnitt, Symbole sind SVG-Hintergruende. Adressen bleiben anklickbar, ihre Farbe setzen aber die DevTools (im hellen Theme #0b57d0) - auf eigenen dunklen Flaechen deshalb `-webkit-text-fill-color` mitgeben, das erbt der Link. Texte stehen im Format, jedes `%` verdoppelt - Chrome liest Platzhalter auch in eingesetzten Texten, und WordPress-Adressen enthalten `%c3%a4`. Ob die Konsole hell oder dunkel ist, weiss die Seite nicht: Schrift in Themefarbe steht nur auf Flaechen, die der Gruss selbst malt; die Farben rechnet `djs_console_greeting_colors()` mit den Kontrastregeln des Themes. Ein neuer Stil: Name in `DJS_Console_Greeting::STYLES` und `djs_console_greeting_style_labels()`, gleichnamige Funktion in `styles`. Ansehen in den echten DevTools, hell und dunkel, schmal und breit, und in Firefox.

### Blockstile

Die Erkennungszeichen stehen im Block-Editor unter "Stile" zur Wahl, statt ueber Klassen, die man kennen muss. Die Liste steht in `functions/theme/block_styles.php`, das Aussehen in `blocks.css` (Abschnitt "Blockstile"):

- **Gruppe "Glasflaeche":** wie die Kacheln, aber auf `--glass-panel-deep`, damit Text in Themefarbe auch im dunklen Schema 4,5:1 behaelt.
- **Ueberschrift "Abschnittsueberschrift":** Titel mit Kontur, darunter Linie, Balken und Raute wie bei der Abschnittsueberschrift. Sie folgen der Textausrichtung.
- **Galerie "Karten", "Karten: Zeichnungen", "Karten: quadratisch":** Bildkarten wie `.djs-bilder`, Unterschrift unter dem Bild; 4:3 beschnitten, ganz auf Weiss in 3:2, oder 1:1.
- **Bild "Karte", "Karte: Zeichnung":** eine Bildkarte; links oder rechts ausgerichtet wie `.djs-bilder--links`/`--rechts`.
- **Button "Herunterladen", "Drucken", "Teilen":** Glanz-Button mit Symbol und Farbe der Standardaktion (`data-action`, `glass.css`). Nur Aktionen, die ein Link sein kann; Kopieren, Speichern und Loeschen brauchen ein Skript.

Ein neuer Stil braucht Regeln fuer Website und Editor und eine deutsche Bezeichnung; `tests/block-styles.test.php` prueft beides.

## Bewegung

- Uebliche Zeiten: 0.3s ease fuer Farben und Textschatten, 0.5s ease fuer das Icon-Feld der Buttons, 0.15 bis 0.2s fuer kleine Hover-Effekte, 0.6s fuer das Einblenden (`--animate-fade-up`).
- Neue Bewegungen nehmen diese Zeiten. Schnellere wirken im Theme hektisch.
- Bei "Bewegung reduzieren" (`prefers-reduced-motion`) fallen die Uebergaenge weg. Das gilt auch fuer jede neue Animation.
- Keine Ueberblendung zwischen Seiten per `@view-transition`. Waehrend sie laeuft, nimmt der Browser keine Eingaben an, und Klicks liefen ins Leere. Langsame Seitenwechsel ueberbrueckt die Ladeblende (`layout.css`). Ihr Logo: das eigene der Ladeblende (`--fader-logo-width`, hoechstens 70 % der Breite und 50 % der Hoehe), sonst der Kopf der Seite; Skripte, die "das Logo" suchen, lassen `#page_fader` aus.

## Barrierefreiheit

Was das Theme bietet, wie es geprueft wird und wo es Grenzen hat: [ACCESSIBILITY.md](ACCESSIBILITY.md). Fuer neue Elemente gilt:

- **Fokus:** `:focus-visible` mit 2px-Rahmen in Themefarbe und 2px Abstand. Buttons zeigen beim Fokus dasselbe wie beim Ueberfahren.
- **Kontrast:** Text in Themefarbe immer ueber `--primary-text`, nie direkt in `--color-primary`. Flaechen in Themefarbe mit Schrift oder Symbol darauf ueber `--primary-surface` (mit Glanzkante `--primary-surface-shine`, durchscheinend `--primary-surface-glass`), nie direkt in `--color-primary`. Gemessen wird mit `node tools/a11y.mjs pixel`.
- **Zielflaechen:** mindestens 24 x 24 px oder genug Abstand zum naechsten Ziel (WCAG 2.5.8) - ein kleiner Punkt bekommt die Flaeche ueber `::after`, wie bei den Karussell-Punkten.
- **Namen:** Jeder Bereich (Navigation, Suche, Seitenleiste ...) bekommt einen eigenen Namen, wenn es ihn mehrfach gibt. Eine Seite hat genau eine `<h1>`.
- **Systemeinstellungen:** "Bewegung reduzieren" und "Transparenz reduzieren" werden beachtet.
- **Druck:** eine eigene Ansicht (`src/css/print.css`). Akkordeon und Reiter stehen dort ganz auf dem Papier. Kompakter Satz: Grundschrift 10pt (5/6 der Bildschirmschrift, im Verhaeltnis zur Schrift, die der Besucher gewaehlt hat - `--reader-font-size` aus Kopfskript und Schriftknoepfen), Zeilen 1.4 bzw. 1.45, engere Abstaende; alles in rem schrumpft mit, auch die Rechner. Deren Felder sind nur so hoch wie ihr Wert, Ergebniszeilen mit Haarlinie, Tabellenzellen eng. Tabellen halten ihre ersten und letzten drei Zeilen beisammen (kurze bis sechs Zeilen bleiben ganz), der Kopf bleibt bei den ersten Zeilen. Diagramme (Chart.js) zeichnet das Plugin bei "beforeprint" noch in den Massen des Bildschirms, danach laeuft bis zum Druckbild kein Skript mehr: Ihr Kasten hat im Druck darum keine feste Hoehe, er waechst mit der Zeichenflaeche (sonst laeuft die Legende aus dem Rahmen). "Nicht trennen" vor einer Zeichnung oder einem Diagramm gilt nur fuer Ueberschriften, engere Ueberschriften nur direkt im Fliesstext. `tests/print.test.mjs`.

## CSS-Aufbau: Ebenen und WordPress

**Ebenen.** Die Theme-Regeln liegen in der Ebene `utilities`, hinter daisyUI (`theme.css` beschreibt die Reihenfolge). `tokens.css`, `plugins.css` und `blocks.css` liegen bewusst ausserhalb jeder Ebene.

**WordPress gewinnt sonst.** WordPress gibt das CSS seiner Bloecke und die Stile aus `theme.json` ohne Ebene aus. Eine Regel in einer Ebene verliert dagegen immer, egal wie spezifisch sie ist. Wo WordPress etwas vorgibt, gibt es drei Wege:

1. Der Wert steht in `theme.json` (`styles`). Beispiele: die Knoepfe anderer Bloecke, der Stil "Kontur".
2. Die Regel steht ungelayert in `blocks.css`. Abstaende stehen dort in `:where()`, mit derselben Spezifitaet wie bei WordPress.
3. Eine ungelayerte Regel setzt die betroffenen Eigenschaften auf `revert-layer` und gibt sie so an die Theme-Ebene zurueck. So halten es die Reiter, der Button-Block und der Abstand ueber `<figure>`. Die Gestaltung bleibt dabei an einer Stelle, meist in `glass.css`.

Was am Block eingestellt ist, gilt immer weiter: Inline-Stile und die `has-*`-Klassen mit `!important`.

**Block-Editor.** `src/css/editor.css` entsteht aus denselben Quellen wie die Website. `tools/editor-css.mjs` schreibt dabei jede Regel fuer `.entry-content` auf `.is-root-container` um. Regeln fuer Beitragsinhalte haengen deshalb an `.entry-content`, dann gelten sie automatisch auch im Editor.

### theme.json

- Die Vorgaben von WordPress (Palette, Schriftgroessen, Abstaende, Schatten) sind abgeschaltet.
- Schriftgroessen und Abstaende behalten die Kennungen von WordPress (`small` bis `x-large`, `20` bis `80`), weil gespeicherte Inhalte darauf verweisen.
- Verweise auf Theme-Variablen sind erlaubt, wenn `src/css` sie deklariert.
- Schriftgroessen in `styles` nicht als festen Wert eintragen: WordPress rechnet sie gleitend um (`typography.fluid`). Ein Token wie `--btn-font-size` bleibt, wie er ist.

`tests/theme-json.test.mjs` prueft das alles in `npm run check`.

## Netzwerk

Die Schwesterdomains im Multisite-Netzwerk nutzen dasselbe Theme. Jede Aenderung wirkt dort mit, auf Inhalten, die hier niemand sieht. Gespeicherte Inhalte, Alt-Klassen (`compat.css`) und Fremd-Markup (`plugins.css`) brauchen deshalb Vorsicht.
