<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : share-image.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer das Vorschaubild fuer soziale Netzwerke (DJS_Share_Image), ohne WordPress:
 * php tests/share-image.test.php
 *   - Bild eines OG-Plugins: keins, Website-Symbol, Platzhalter von Jetpack und schmale Bilder sind zu
 *     schwach; grosse oder ohne bekannte Breite bleiben
 *   - http -> https nur fuer bekannte Hosts
 *   - Text: ohne HTML, Entitaeten, Emoji; Umbruch nach Woertern und Bindestrichen, lange Teile
 *     zwischen Zeichen, Kuerzen mit "…"
 *   - Icons: Name -> Zeichen aus der Codepoint-Liste der Schrift
 *   - Schriften: jede Seitenschrift des Themes nennt TTF-Dateien, die es gibt; naechste Staerke
 *   - Dateiname: Muster, gleiche Beschreibung gleicher Name, andere Beschreibung anderer
 *   - Zeichnen (wenn GD mit FreeType da ist): JPEG 1200 x 630, keine Reste; ohne Schrift kein Bild
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

require $wurzel . "/functions/theme/class-share-image.php";

$failed = 0;
$passed = 0;
function check(string $name, $actual, $expected): void {
    global $failed, $passed;
    if ($actual === $expected) {
        $passed++;
        return;
    }
    $failed++;
    echo "FEHLER: $name\n  erwartet: " . var_export($expected, true) . "\n  erhalten: " . var_export($actual, true) . "\n";
}

/* ---------- Bild eines OG-Plugins ---------- */

$icon  = "https://example.org/wp-content/uploads/2019/11/cropped-ring-512.png";
$icons = [$icon, "https://example.org/wp-content/uploads/2019/11/cropped-ring-32.png"];
check("Schwach: kein Bild", DJS_Share_Image::weak(null, $icons), true);
check("Schwach: leere Adresse", DJS_Share_Image::weak("", $icons), true);
check("Schwach: leere Liste", DJS_Share_Image::weak([], $icons), true);
check("Schwach: Website-Symbol als Adresse (Plugin OG)", DJS_Share_Image::weak($icon, $icons), true);
check("Schwach: Website-Symbol mit http", DJS_Share_Image::weak("http://example.org/wp-content/uploads/2019/11/cropped-ring-512.png", $icons), true);
check("Schwach: Platzhalter von Jetpack", DJS_Share_Image::weak("https://s0.wp.com/i/blank.jpg", $icons), true);
check("Schwach: schmales Bild in der Liste", DJS_Share_Image::weak([["url" => "https://example.org/a.png", "width" => 300, "height" => 300]], $icons), true);
check("Schwach: Jetpack mit Breite", DJS_Share_Image::weak("https://example.org/a.png", $icons, 200), true);
check("Bleibt: grosses Beitragsbild", DJS_Share_Image::weak([["url" => "https://example.org/a.jpg", "width" => 1280, "height" => 720]], $icons), false);
check("Bleibt: genau die Mindestbreite", DJS_Share_Image::weak([["url" => "https://example.org/a.jpg", "width" => 600]], $icons), false);
check("Bleibt: Bild ohne bekannte Breite", DJS_Share_Image::weak("https://example.org/a.jpg", $icons), false);
check("Erstes Bild der Liste zaehlt", DJS_Share_Image::weak([["url" => $icon], ["url" => "https://example.org/a.jpg", "width" => 1200]], $icons), true);
check("Liste mit Adresse statt Feld", DJS_Share_Image::weak([$icon], $icons), true);

/* ---------- http -> https ---------- */

$hosts = ["img.youtube.com", "example.org"];
check("https: YouTube", DJS_Share_Image::https("http://img.youtube.com/vi/x/maxresdefault.jpg", $hosts), "https://img.youtube.com/vi/x/maxresdefault.jpg");
check("https: Gross geschriebenes Schema und Host", DJS_Share_Image::https("HTTP://IMG.YOUTUBE.COM/vi/x.jpg", $hosts), "https://IMG.YOUTUBE.COM/vi/x.jpg");
check("https: fremder Host bleibt", DJS_Share_Image::https("http://other.example/x.jpg", $hosts), "http://other.example/x.jpg");
check("https: Host als Teil eines anderen bleibt", DJS_Share_Image::https("http://example.org.evil.test/x.jpg", $hosts), "http://example.org.evil.test/x.jpg");
check("https: schon https", DJS_Share_Image::https("https://img.youtube.com/x.jpg", $hosts), "https://img.youtube.com/x.jpg");
check("https: mit Port", DJS_Share_Image::https("http://example.org:8080/x.jpg", $hosts), "https://example.org:8080/x.jpg");

/* ---------- Text ---------- */

check("Text: Entitaeten und HTML", DJS_Share_Image::clean("Toolbox &#8211; <b>Netz</b> &amp; Co"), "Toolbox – Netz & Co");
check("Text: Emoji und Variantenzeichen weg", DJS_Share_Image::clean("Hallo 🙂 Welt ❤️"), "Hallo Welt");
check("Text: weiches Trennzeichen weg", DJS_Share_Image::clean("Leiter\u{00AD}arbeit"), "Leiterarbeit");
check("Text: Leerraum zusammengefasst", DJS_Share_Image::clean("  a \n\t b  "), "a b");

// Breite = 10 je Zeichen
$measure = static fn(string $text): float => 10.0 * mb_strlen($text);
check("Umbruch: nach Woertern", DJS_Share_Image::wrap("eins zwei drei vier", $measure, 90), ["eins zwei", "drei vier"]);
check("Umbruch: ein Wort je Zeile", DJS_Share_Image::wrap("eins zwei", $measure, 40), ["eins", "zwei"]);
check("Umbruch: nach Bindestrich", DJS_Share_Image::wrap("Leiter-Arbeitshoehe ok", $measure, 120), ["Leiter-", "Arbeitshoehe", "ok"]);
check("Umbruch: Teile nach Bindestrich ohne Leerzeichen zusammen", DJS_Share_Image::wrap("Leiter-Arbeit ok", $measure, 200), ["Leiter-Arbeit ok"]);
check("Umbruch: Bindestrich am Wortende bleibt beim Wort", DJS_Share_Image::wrap("Steh- und Anlegeleiter", $measure, 100), ["Steh- und", "Anlegeleit", "er"]);
check("Umbruch: zu langes Wort zwischen Zeichen", DJS_Share_Image::wrap("abcdefghijkl", $measure, 50), ["abcde", "fghij", "kl"]);
check("Umbruch: leer", DJS_Share_Image::wrap("", $measure, 50), []);
check("Kuerzen: passt", DJS_Share_Image::clamp(["a", "b"], 2, $measure, 50), ["a", "b"]);
check("Kuerzen: mit …", DJS_Share_Image::clamp(["eins zwei", "drei vier", "fuenf"], 2, $measure, 90), ["eins zwei", "drei vie…"]);
check("Kuerzen: ohne Satzzeichen vor …", DJS_Share_Image::clamp(["eins,", "zwei"], 1, $measure, 90), ["eins…"]);
check("Kuerzen: keine Zeile", DJS_Share_Image::clamp(["a"], 0, $measure, 50), []);

/* ---------- Icons ---------- */

$codepoints = $wurzel . "/assets/css/fonts/icon-material-design/MaterialIcons-Regular.codepoints";
check("Icon: calculate", DJS_Share_Image::icon_char("calculate", $codepoints), "\u{EA5F}");
check("Icon: table_chart", DJS_Share_Image::icon_char("table_chart", $codepoints), "\u{E265}");
check("Icon: unbekannt", DJS_Share_Image::icon_char("gibt_es_nicht", $codepoints), "");
check("Icon: ohne Datei", DJS_Share_Image::icon_char("calculate", ""), "");

/* ---------- Schriften ---------- */

$fonts = $wurzel . "/assets/css/fonts";
foreach (glob("$fonts/site_font-faces*.css") ?: [] as $css) {
    $faces = DJS_Share_Image::font_faces((string) file_get_contents($css), $fonts);
    $name  = basename($css);
    check("Schrift $name: hat TTF-Staerken", count($faces) >= 2, true);
    check("Schrift $name: Titel und Text finden eine Datei", [is_file(DJS_Share_Image::font_weight($faces, 600)), is_file(DJS_Share_Image::font_weight($faces, 500))], [true, true]);
}
$faces = [400 => "r.ttf", 500 => "m.ttf", 700 => "b.ttf"];
check("Staerke: genau", DJS_Share_Image::font_weight($faces, 500), "m.ttf");
check("Staerke: gleich weit - die kraeftigere", DJS_Share_Image::font_weight($faces, 600), "b.ttf");
check("Staerke: naechste", DJS_Share_Image::font_weight($faces, 300), "r.ttf");
check("Staerke: keine", DJS_Share_Image::font_weight([], 500), "");
$css = "@font-face{font-family:X;font-style:italic;font-weight:400;src:url('rubik/Rubik-Regular.ttf')}"
     . "@font-face{font-family:X;font-weight:400;src:url('https://cdn.example/x.ttf') format('truetype')}"
     . "@font-face{font-family:X;font-weight:500;src:url('./rubik/Rubik-Medium.woff2') format('woff2'), url(\"./rubik/Rubik-Medium.ttf\") format('truetype')}";
check("Font-Face: kursiv und fremde Adressen nicht, ./ erlaubt", DJS_Share_Image::font_faces($css, $fonts), [500 => "$fonts/rubik/Rubik-Medium.ttf"]);

/* ---------- Dateiname ---------- */

$spec = ["title" => "Toolbox", "scheme" => "dark"];
$name = DJS_Share_Image::file_name("tools-rechner", "de_DE", $spec);
check("Name: Muster", (bool) preg_match(DJS_Share_Image::NAME_PATTERN, $name), true);
check("Name: Seite und Sprache", substr($name, 0, 20), "tools-rechner.de_de.");
check("Name: gleich bei gleicher Beschreibung", DJS_Share_Image::file_name("tools-rechner", "de_DE", $spec), $name);
check("Name: anders bei anderem Titel", DJS_Share_Image::file_name("tools-rechner", "de_DE", ["title" => "Databox"] + $spec) !== $name, true);
check("Name: Sprache mit Bindestrich", substr(DJS_Share_Image::file_name("home", "en-US", $spec), 0, 11), "home.en_us.");
check("Name: Seite bereinigt", substr(DJS_Share_Image::file_name("Post 12/x", "de_DE", $spec), 0, 10), "post-12-x.");
check("Name: ohne Seite", DJS_Share_Image::file_name("..", "de_DE", $spec), "");
check("Name: ohne Sprache", DJS_Share_Image::file_name("home", "", $spec), "");
check("Muster: kein Pfad", (bool) preg_match(DJS_Share_Image::NAME_PATTERN, "../home.de_de.0123456789ab.jpg"), false);
check("Muster: nur jpg", (bool) preg_match(DJS_Share_Image::NAME_PATTERN, "home.de_de.0123456789ab.php"), false);

/* ---------- Zeichnen ---------- */

if (DJS_Share_Image::supported()) {
    $dir  = sys_get_temp_dir() . "/djs-share-test-" . getmypid();
    @mkdir($dir);
    $file = "$dir/test.jpg";
    $spec = [
        "title" => "Leiter-Arbeitshöhe berechnen: Standhöhe, Arbeitshöhe und Reichhöhe von Steh- und Anlegeleiter",
        "kicker" => "Handwerk", "icon" => "handyman", "text" => "", "site" => "Beispiel", "host" => "example.org",
        "scheme" => "dark", "accent" => "#2793ff", "background" => "", "veil" => 0, "logo" => "",
        "fonts" => ["title" => "$fonts/rubik/Rubik-SemiBold.ttf", "text" => "$fonts/rubik/Rubik-Medium.ttf", "icon" => "$fonts/icon-material-design/MaterialIcons-Regular.ttf"],
        "codepoints" => $codepoints,
    ];
    check("Zeichnen: gelingt", DJS_Share_Image::render($spec, $file), true);
    $size = @getimagesize($file);
    check("Zeichnen: JPEG 1200 x 630", $size ? [$size[0], $size[1], $size["mime"]] : null, [1200, 630, "image/jpeg"]);
    check("Zeichnen: keine Zwischendatei", glob("$dir/*.tmp") ?: [], []);
    check("Zeichnen: helles Schema", DJS_Share_Image::render(["scheme" => "light", "text" => "Ein Satz darunter."] + $spec, $file), true);
    check("Zeichnen: ohne Titelschrift kein Bild", DJS_Share_Image::render(["fonts" => ["title" => "$dir/fehlt.ttf"] + $spec["fonts"]] + $spec, "$dir/b.jpg"), false);
    check("Zeichnen: ohne Titel kein Bild", DJS_Share_Image::render(["title" => " 🙂 "] + $spec, "$dir/c.jpg"), false);
    check("Zeichnen: nichts angelegt ohne Bild", [is_file("$dir/b.jpg"), is_file("$dir/c.jpg")], [false, false]);
    foreach (glob("$dir/*") ?: [] as $rest) {
        unlink($rest);
    }
    rmdir($dir);
} else {
    echo "Hinweis: GD mit FreeType fehlt - Zeichnen nicht geprueft\n";
}

echo "share-image: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
