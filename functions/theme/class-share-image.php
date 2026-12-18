<?php
/*
 * Created on   : Fri Dec 18 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-share-image.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Vorschaubild fuer soziale Netzwerke (og:image, twitter:image): 1200 x 630 Pixel im Aussehen des
 * Themes - Hintergrund des Farbschemas, Rahmen mit Flaeche, darauf Bereich mit Symbol, Titel und
 * unten Logo, Name und Domain der Website. Fuer Seiten ohne eigenes grosses Bild (Tools, Uebersichten,
 * Startseite): Dort stand sonst das 128-Pixel-Symbol der Website, und Netzwerke zeigten nur eine
 * kleine Karte.
 *
 * Diese Klasse kennt WordPress nicht: Sie bekommt Texte, Farben und Dateipfade (die "spec") und
 * zeichnet mit GD. Welche Seite welches Bild bekommt, Zwischenspeicher und die Anbindung an die
 * OG-Plugins stehen in share_image.php. Tests: tests/share-image.test.php.
 */
defined("ABSPATH") || exit;

final class DJS_Share_Image {
    public const WIDTH = 1200;
    public const HEIGHT = 630;
    /** Aussehen der Bilder: Aendert sich die Zeichnung, steigt die Zahl, und jedes Bild entsteht neu. */
    public const VERSION = 1;
    /** Schmalere Bilder gelten als zu klein: Facebook zeigt grosse Karten ab 600 Pixel Breite. */
    public const MIN_WIDTH = 600;
    /** Gezeichnet wird doppelt so gross und dann verkleinert - so werden Rundungen und Kreise glatt. */
    private const SCALE = 2;
    /** JPEG-Qualitaet: Schrift bleibt scharf, das Bild klein. */
    private const QUALITY = 86;

    /**
     * Flaechen je Farbschema, abgenommen von den Seiten (tokens.css, Rahmen und Flaeche der Inhalte):
     *   ground Grund unter dem Hintergrundbild, frame Rahmen, edge seine Kante, panel Flaeche im
     *   Rahmen, ink Schrift, muted Nebenschrift, glow Deckkraft des Scheins in Prozent.
     * Rahmen und Flaeche sind deckend: Auf den Seiten lassen sie den Hintergrund kaum durch (90 und
     * 94 %), auf dem Bild saehe man davon nichts - deckend zu zeichnen ist aber viel schneller.
     */
    public const PALETTES = [
        "dark" => [
            "ground" => "#1c1d22", "frame" => "#1a1b1f", "edge" => "#2f3034", "panel" => "#46484f",
            "ink" => "#f1f2f4", "muted" => "#d3d4d8", "glow" => 30,
        ],
        "light" => [
            "ground" => "#f3f4f7", "frame" => "#e8eaef", "edge" => "#d3d7df", "panel" => "#ffffff",
            "ink" => "#1d2330", "muted" => "#3f4656", "glow" => 22,
        ],
    ];

    /**
     * Masse in Pixeln des fertigen Bildes. Rahmen und Flaeche wie auf den Seiten: aussen der Rahmen
     * mit grosser Rundung, darin die Flaeche mit kleiner.
     */
    private const FRAME = ["inset" => 36, "radius" => 30, "edge" => 2];
    private const PANEL = ["inset" => 54, "radius" => 16, "padding" => 54];
    private const KICKER = ["size" => 30, "icon" => 46, "gap" => 14, "space" => 26];
    private const FOOTER = ["logo" => 58, "size" => 28, "host" => 26, "gap" => 18, "space" => 24];
    /** Groessen des Titels, die groesste, bei der er ganz passt; darunter wird er mit ... gekuerzt. */
    private const TITLE_SIZES = [84, 74, 66, 60, 54, 48, 43];
    private const TITLE_LINE = 1.16;
    private const TEXT = ["size" => 28, "line" => 1.32, "lines" => 2, "space" => 18];

    /**
     * Dateiname eines Bildes: <Seite>.<Sprache>.<Pruefsumme>.jpg, z. B. post-12.de_de.0123456789ab.jpg.
     * Seite: post-<ID>, term-<ID>, home, blog ... (share_image.php); die Pruefsumme laeuft ueber alles,
     * was das Bild zeigt. Gruppen: 1 Seite, 2 Sprache, 3 Pruefsumme.
     */
    public const NAME_PATTERN = '/^([a-z0-9-]+)\.([a-z0-9_]+)\.([0-9a-f]{12})\.jpg$/';

    /** Codepoints der Icon-Schrift je Datei: [Name => Zeichen] */
    private static array $codepoints = [];

    /**
     * Dateiname nach NAME_PATTERN; "" wenn Seite oder Sprache nichts Brauchbares enthalten.
     *
     * @param array<string, mixed> $spec
     */
    public static function file_name(string $page, string $language, array $spec): string {
        $page     = trim((string) preg_replace('/[^a-z0-9-]+/', "-", strtolower($page)), "-");
        $language = (string) preg_replace('/[^a-z0-9_]+/', "", strtolower(str_replace("-", "_", $language)));
        if ($page === "" || $language === "") {
            return "";
        }
        $hash = substr(md5(self::VERSION . "|" . (string) json_encode($spec)), 0, 12);
        return "$page.$language.$hash.jpg";
    }

    /**
     * Staerken einer Schrift aus ihrer Font-Face-Datei: [Staerke => Datei der TTF] fuer den normalen
     * Schnitt. Die Seitenschriften des Themes nennen in jedem @font-face neben WOFF2 auch die TTF
     * (assets/css/fonts/site_font-faces*.css) - GD liest nur diese sicher. Pfade relativ zu $dir.
     *
     * @return array<int, string>
     */
    public static function font_faces(string $css, string $dir): array {
        $faces = [];
        preg_match_all('/@font-face\s*\{([^}]*)\}/i', $css, $blocks);
        foreach ($blocks[1] as $block) {
            if (preg_match('/font-style\s*:\s*(?!normal)\w+/i', $block)
                || !preg_match('/font-weight\s*:\s*(\d{3})/i', $block, $weight)
                || !preg_match('/url\(\s*[\'"]?([^\'")]+\.ttf)[\'"]?\s*\)/i', $block, $url)) {
                continue;
            }
            // Nur Pfade neben der Datei - Adressen mit Host oder ab der Wurzel zeigen nicht ins Theme
            if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|/)~i', $url[1])) {
                continue;
            }
            $file = rtrim($dir, "/") . "/" . (string) preg_replace('~^(?:\./)+~', "", $url[1]);
            if (!isset($faces[(int) $weight[1]]) && is_readable($file)) {
                $faces[(int) $weight[1]] = $file;
            }
        }
        ksort($faces);
        return $faces;
    }

    /**
     * Die Datei mit der Staerke, die $weight am naechsten liegt - bei gleichem Abstand die kraeftigere.
     *
     * @param array<int, string> $faces
     */
    public static function font_weight(array $faces, int $weight): string {
        $best = "";
        $gap  = PHP_INT_MAX;
        foreach ($faces as $have => $file) {
            $distance = abs($have - $weight);
            if ($distance < $gap || ($distance === $gap && $have > $weight)) {
                $best = $file;
                $gap  = $distance;
            }
        }
        return $best;
    }

    /** Kann dieser Server die Bilder zeichnen? GD mit FreeType (Schrift) und JPEG. */
    public static function supported(): bool {
        if (!function_exists("gd_info") || !function_exists("imagettftext") || !function_exists("imagejpeg")) {
            return false;
        }
        $info = gd_info();
        return !empty($info["FreeType Support"]) && !empty($info["JPEG Support"]);
    }

    /* ---------------------------------------------------------------------
     *  Bilder der OG-Plugins beurteilen
     * ------------------------------------------------------------------ */

    /**
     * Ist das Bild, das ein OG-Plugin fuer die Seite gewaehlt hat, zu schwach fuer eine grosse Karte?
     * Schwach: keins, das Symbol der Website ($icons), das Platzhalterbild von Jetpack oder schmaler
     * als MIN_WIDTH. $image ist der Wert des Plugins "OG" (og.image: Adresse oder Liste von Bildern
     * mit url, width ...); bei Jetpack die Adresse und $width.
     *
     * Eine Adresse ohne bekannte Breite, die nicht das Symbol ist, bleibt: Das Bild hat jemand
     * gewaehlt (Beitragsbild, Video), und ob es zu klein ist, laesst sich nicht sagen.
     *
     * @param mixed    $image
     * @param string[] $icons Adressen des Website-Symbols
     */
    public static function weak($image, array $icons, int $width = 0): bool {
        if (is_array($image)) {
            $first = reset($image);
            if (is_array($first)) {
                return self::weak((string) ($first["url"] ?? ""), $icons, (int) ($first["width"] ?? 0));
            }
            return self::weak(is_string($first) ? $first : "", $icons, $width);
        }
        $url = trim(is_string($image) ? $image : "");
        if ($url === "" || preg_match('~^(?:https?:)?//s\d*\.wp\.com/i/blank\.jpg~i', $url)) {
            return true;
        }
        $plain = self::without_scheme($url);
        foreach ($icons as $icon) {
            if ($icon !== "" && self::without_scheme($icon) === $plain) {
                return true;
            }
        }
        return $width > 0 && $width < self::MIN_WIDTH;
    }

    /**
     * http:// auf https:// fuer Hosts, die beides koennen ($hosts, klein geschrieben). Netzwerke laden
     * Bilder ueber http teils nicht, und auf einer https-Seite ist es gemischter Inhalt (z. B.
     * Vorschaubilder von YouTube, die das Plugin "OG" mit http gespeichert hat).
     *
     * @param string[] $hosts
     */
    public static function https(string $url, array $hosts): string {
        if (preg_match('~^http://([^/:?#]+)~i', $url, $match) && in_array(strtolower($match[1]), $hosts, true)) {
            return "https://" . substr($url, 7);
        }
        return $url;
    }

    private static function without_scheme(string $url): string {
        return (string) preg_replace('~^https?:~i', "", $url);
    }

    /* ---------------------------------------------------------------------
     *  Text
     * ------------------------------------------------------------------ */

    /**
     * Text fuer das Bild: ohne HTML und Entitaeten, ohne Emoji und unsichtbare Zeichen (die Schrift
     * hat sie nicht, GD zeichnete Kaestchen), Leerraum zusammengefasst.
     */
    public static function clean(string $text): string {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, "UTF-8");
        $text = (string) preg_replace('/[\x{00AD}\x{200B}-\x{200D}\x{2060}\x{FE00}-\x{FE0F}\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{E0000}-\x{E007F}]/u', "", $text);
        return trim((string) preg_replace('/\s+/u', " ", $text));
    }

    /**
     * Zeilen, die je hoechstens $width breit sind ($measure: Text => Breite). Umbrochen wird zwischen
     * Woertern und nach Bindestrichen und Schraegstrichen wie im Browser; ein Teil, der allein nicht
     * passt, wird zwischen Zeichen geteilt.
     *
     * @param callable(string): float $measure
     * @return string[]
     */
    public static function wrap(string $text, callable $measure, float $width): array {
        $lines = [];
        $line  = "";
        foreach (preg_split('/ +/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            foreach (self::pieces($word, $measure, $width) as $index => $piece) {
                $try = $line === "" ? $piece : $line . ($index === 0 ? " " : "") . $piece;
                if ($line === "" || $measure($try) <= $width) {
                    $line = $try;
                    continue;
                }
                $lines[] = $line;
                $line    = $piece;
            }
        }
        if ($line !== "") {
            $lines[] = $line;
        }
        return $lines;
    }

    /**
     * Hoechstens $max Zeilen; war es mehr, endet die letzte mit "…" (und passt weiter in $width).
     *
     * @param string[]                $lines
     * @param callable(string): float $measure
     * @return string[]
     */
    public static function clamp(array $lines, int $max, callable $measure, float $width): array {
        if ($max < 1) {
            return [];
        }
        if (count($lines) <= $max) {
            return $lines;
        }
        $lines = array_slice($lines, 0, $max);
        $last  = $lines[$max - 1];
        while ($last !== "" && $measure(rtrim($last, " ,.;:–-/") . "…") > $width) {
            $last = mb_substr($last, 0, -1);
        }
        $lines[$max - 1] = rtrim($last, " ,.;:–-/") . "…";
        return $lines;
    }

    /**
     * Ein Wort in Teile, an denen umbrochen werden darf: nach "-", "/" und "–". Ist ein Teil allein
     * breiter als $width, wird er zwischen Zeichen geteilt.
     *
     * @param callable(string): float $measure
     * @return string[]
     */
    private static function pieces(string $word, callable $measure, float $width): array {
        $pieces = [];
        foreach (preg_split('/(?<=[-\/–])(?=.)/u', $word) ?: [$word] as $part) {
            while ($part !== "" && $measure($part) > $width) {
                $cut = mb_strlen($part) - 1;
                while ($cut > 1 && $measure(mb_substr($part, 0, $cut)) > $width) {
                    $cut--;
                }
                $pieces[] = mb_substr($part, 0, $cut);
                $part     = mb_substr($part, $cut);
            }
            if ($part !== "") {
                $pieces[] = $part;
            }
        }
        return $pieces;
    }

    /**
     * Zeichen eines Icons aus einer Codepoint-Datei (je Zeile "name hex", tools/material-icons.mjs),
     * "" fuer unbekannte Namen.
     */
    public static function icon_char(string $name, string $file): string {
        if ($name === "" || $file === "") {
            return "";
        }
        if (!isset(self::$codepoints[$file])) {
            self::$codepoints[$file] = [];
            foreach (is_readable($file) ? (array) file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $row) {
                $parts = explode(" ", trim((string) $row));
                if (count($parts) === 2 && ctype_xdigit($parts[1])) {
                    self::$codepoints[$file][$parts[0]] = mb_chr((int) hexdec($parts[1]), "UTF-8");
                }
            }
        }
        return self::$codepoints[$file][$name] ?? "";
    }

    /* ---------------------------------------------------------------------
     *  Zeichnen
     * ------------------------------------------------------------------ */

    /**
     * Zeichnet das Bild nach $spec und schreibt es als JPEG nach $file (erst unter anderem Namen,
     * dann umbenannt - wer gleichzeitig liest, sieht nie ein halbes Bild).
     *
     * $spec: title, kicker, text, icon (Name), site, host, scheme (dark|light), accent (#rrggbb, lesbar
     * auf der Flaeche), background (Datei oder ""), veil (Prozent Grund ueber dem Hintergrund),
     * logo (Datei oder ""), fonts [title, text, icon] (TTF), codepoints (Datei der Icon-Namen).
     *
     * @param array<string, mixed> $spec
     */
    public static function render(array $spec, string $file): bool {
        if (!self::supported()) {
            return false;
        }
        $fonts = (array) ($spec["fonts"] ?? []);
        foreach (["title", "text"] as $font) {
            if (!is_readable((string) ($fonts[$font] ?? ""))) {
                return false;
            }
        }
        $title = self::clean((string) ($spec["title"] ?? ""));
        if ($title === "") {
            return false;
        }
        $palette = self::PALETTES[$spec["scheme"] ?? "dark"] ?? self::PALETTES["dark"];
        $accent  = self::hex((string) ($spec["accent"] ?? "")) ?: "#2793ff";

        // Grund in Endgroesse: Hintergrund des Schemas (wie hinter den Inhalten der Seite), sein
        // Schleier und ein Schein der Themefarbe oben rechts - glatt genug ohne doppelte Groesse
        $ground = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        if (!$ground) {
            return false;
        }
        imagealphablending($ground, true);
        imagefilledrectangle($ground, 0, 0, self::WIDTH - 1, self::HEIGHT - 1, self::color($ground, $palette["ground"]));
        if (self::cover($ground, (string) ($spec["background"] ?? ""))) {
            $veil = max(0, min(100, (int) ($spec["veil"] ?? 0)));
            if ($veil > 0) {
                imagefilledrectangle($ground, 0, 0, self::WIDTH - 1, self::HEIGHT - 1, self::color($ground, $palette["ground"], $veil));
            }
        }
        self::glow($ground, (int) round(self::WIDTH * 0.86), (int) round(self::HEIGHT * 0.02), (int) round(self::WIDTH * 0.62), $accent, (int) $palette["glow"]);

        // Rahmen, Flaeche und Schrift doppelt so gross
        $s   = self::SCALE;
        $w   = self::WIDTH * $s;
        $h   = self::HEIGHT * $s;
        $big = imagecreatetruecolor($w, $h);
        if (!$big) {
            return false;
        }
        imagecopyresized($big, $ground, 0, 0, 0, 0, $w, $h, self::WIDTH, self::HEIGHT);
        imagealphablending($big, true);

        // Rahmen mit Kante, darin die Flaeche
        $frame = self::FRAME["inset"] * $s;
        $edge  = self::FRAME["edge"] * $s;
        $round = self::FRAME["radius"] * $s;
        self::rounded($big, $frame, $frame, $w - 1 - $frame, $h - 1 - $frame, $round, self::color($big, $palette["edge"]));
        self::rounded($big, $frame + $edge, $frame + $edge, $w - 1 - $frame - $edge, $h - 1 - $frame - $edge, $round - $edge, self::color($big, $palette["frame"]));
        $panel = self::PANEL["inset"] * $s;
        self::rounded($big, $panel, $panel, $w - 1 - $panel, $h - 1 - $panel, self::PANEL["radius"] * $s, self::color($big, $palette["panel"]));

        // Inhalt
        $pad    = (self::PANEL["inset"] + self::PANEL["padding"]) * $s;
        $left   = $pad;
        $right  = $w - $pad;
        $top    = $pad - 4 * $s;
        $bottom = $h - $pad + 4 * $s;
        $width  = $right - $left;
        $ink    = self::color($big, $palette["ink"]);
        $muted  = self::color($big, $palette["muted"]);
        $tint   = self::color($big, $accent);

        // Oben: Symbol und Bereich in der Themefarbe
        $kicker = self::clean((string) ($spec["kicker"] ?? ""));
        $icon   = self::icon_char((string) ($spec["icon"] ?? ""), (string) ($spec["codepoints"] ?? ""));
        $icon_font = (string) ($fonts["icon"] ?? "");
        if ($icon !== "" && !is_readable($icon_font)) {
            $icon = "";
        }
        if ($kicker !== "" || $icon !== "") {
            $row = self::KICKER["icon"] * $s;
            $mid = $top + $row / 2;
            $x   = $left;
            if ($icon !== "") {
                $x += self::glyph($big, $icon_font, self::KICKER["icon"] * $s, $x, $mid, $tint, $icon) + self::KICKER["gap"] * $s;
            }
            if ($kicker !== "") {
                $size = self::KICKER["size"] * $s;
                $line = self::clamp(self::wrap($kicker, self::measurer($fonts["text"], $size), $right - $x), 1, self::measurer($fonts["text"], $size), $right - $x);
                self::line($big, $fonts["text"], $size, $x, $mid, $tint, $line[0] ?? "");
            }
            $top += $row + self::KICKER["space"] * $s;
        }

        // Unten: Logo, Name der Website, rechts die Domain
        $foot = self::FOOTER["logo"] * $s;
        $mid  = $bottom - $foot / 2;
        $x    = $left;
        $logo = self::logo($big, (string) ($spec["logo"] ?? ""), $x, $bottom - $foot, $foot);
        if ($logo > 0) {
            $x += $logo + self::FOOTER["gap"] * $s;
        }
        $host      = trim((string) ($spec["host"] ?? ""));
        $host_size = self::FOOTER["host"] * $s;
        $host_w    = $host !== "" ? self::measurer($fonts["text"], $host_size)($host) : 0;
        if ($host !== "") {
            self::line($big, $fonts["text"], $host_size, $right - $host_w, $mid, $tint, $host);
        }
        $site = self::clean((string) ($spec["site"] ?? ""));
        if ($site !== "") {
            $size  = self::FOOTER["size"] * $s;
            $room  = $right - $x - ($host !== "" ? $host_w + 2 * self::FOOTER["gap"] * $s : 0);
            $lines = self::clamp(self::wrap($site, self::measurer($fonts["text"], $size), $room), 1, self::measurer($fonts["text"], $size), $room);
            self::line($big, $fonts["text"], $size, $x, $mid, $ink, $lines[0] ?? "");
        }
        $bottom -= $foot + self::FOOTER["space"] * $s;

        // Dazwischen der Titel, darunter auf Wunsch ein Satz - zusammen senkrecht mittig
        $room   = $bottom - $top;
        $chosen = [];
        $size   = 0;
        foreach (self::TITLE_SIZES as $px) {
            $size    = $px * $s;
            $measure = self::measurer($fonts["title"], $size);
            $max     = (int) floor($room / ($size * self::TITLE_LINE));
            $chosen  = self::wrap($title, $measure, $width);
            if (count($chosen) <= $max) {
                break;
            }
            $chosen = self::clamp($chosen, $max, $measure, $width);
        }
        $title_line = $size * self::TITLE_LINE;
        $title_h    = count($chosen) * $title_line;

        $text       = self::clean((string) ($spec["text"] ?? ""));
        $text_size  = self::TEXT["size"] * $s;
        $text_line  = $text_size * self::TEXT["line"];
        $text_lines = [];
        if ($text !== "") {
            $space   = self::TEXT["space"] * $s;
            $max     = min(self::TEXT["lines"], (int) floor(($room - $title_h - $space) / $text_line));
            $measure = self::measurer($fonts["text"], $text_size);
            $text_lines = self::clamp(self::wrap($text, $measure, $width), $max, $measure, $width);
        }
        $block = $title_h + ($text_lines ? self::TEXT["space"] * $s + count($text_lines) * $text_line : 0);
        $y     = $top + max(0, ($room - $block) / 2);
        foreach ($chosen as $line) {
            self::line($big, $fonts["title"], $size, $left, $y + $title_line / 2, $ink, $line);
            $y += $title_line;
        }
        if ($text_lines) {
            $y += self::TEXT["space"] * $s;
            foreach ($text_lines as $line) {
                self::line($big, $fonts["text"], $text_size, $left, $y + $text_line / 2, $muted, $line);
                $y += $text_line;
            }
        }

        // Verkleinern und speichern
        $out = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        if (!$out) {
            return false;
        }
        imagecopyresampled($out, $big, 0, 0, 0, 0, self::WIDTH, self::HEIGHT, $w, $h);
        imageinterlace($out, true);
        $temp = $file . "." . getmypid() . ".tmp";
        $done = imagejpeg($out, $temp, self::QUALITY) && rename($temp, $file);
        if (!$done && is_file($temp)) {
            unlink($temp);
        }
        return $done;
    }

    /** "#rrggbb" oder "" */
    private static function hex(string $color): string {
        return preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : "";
    }

    /** Farbe fuer GD; $opacity in Prozent (100 = deckend) */
    private static function color(\GdImage $image, string $hex, int $opacity = 100): int {
        [$r, $g, $b] = sscanf($hex, "#%02x%02x%02x");
        $alpha = (int) round(127 * (1 - max(0, min(100, $opacity)) / 100));
        return (int) imagecolorallocatealpha($image, (int) $r, (int) $g, (int) $b, $alpha);
    }

    /** Bild auf die ganze Flaeche, mittig beschnitten. false, wenn es nicht zu lesen war. */
    private static function cover(\GdImage $image, string $file): bool {
        if ($file === "" || !is_readable($file)) {
            return false;
        }
        $size = @getimagesize($file);
        // Grosse Bilder brauchen beim Entpacken viel Speicher (4 Byte je Pixel) - lieber ohne
        if (!$size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 25000000) {
            return false;
        }
        $source = @imagecreatefromstring((string) file_get_contents($file));
        if (!$source) {
            return false;
        }
        $w     = imagesx($image);
        $h     = imagesy($image);
        $scale = max($w / $size[0], $h / $size[1]);
        $cw    = (int) round($w / $scale);
        $ch    = (int) round($h / $scale);
        imagecopyresampled($image, $source, 0, 0, intdiv($size[0] - $cw, 2), intdiv($size[1] - $ch, 2), $w, $h, $cw, $ch);
        return true;
    }

    /**
     * Weicher Schein um ($x, $y): in der Mitte $opacity Prozent, zum $radius hin quadratisch weniger.
     * Gerechnet auf einem Viertel der Groesse und dann vergroessert - ein Verlauf verliert dabei nichts,
     * und es geht schnell.
     */
    private static function glow(\GdImage $image, int $x, int $y, int $radius, string $hex, int $opacity): void {
        if ($opacity <= 0 || $radius <= 0) {
            return;
        }
        $f     = 4;
        $w     = (int) ceil(imagesx($image) / $f);
        $h     = (int) ceil(imagesy($image) / $f);
        $layer = imagecreatetruecolor($w, $h);
        if (!$layer) {
            return;
        }
        imagealphablending($layer, false);
        [$r, $g, $b] = sscanf($hex, "#%02x%02x%02x");
        $colors = [];
        for ($py = 0; $py < $h; $py++) {
            for ($px = 0; $px < $w; $px++) {
                $d     = min(1.0, hypot($px * $f - $x, $py * $f - $y) / $radius);
                $alpha = 127 - (int) round(127 * $opacity / 100 * (1 - $d) ** 2);
                $colors[$alpha] ??= (int) imagecolorallocatealpha($layer, (int) $r, (int) $g, (int) $b, $alpha);
                imagesetpixel($layer, $px, $py, $colors[$alpha]);
            }
        }
        imagealphablending($image, true);
        imagecopyresampled($image, $layer, 0, 0, 0, 0, imagesx($image), imagesy($image), $w, $h);
    }

    /** Gefuelltes Rechteck mit runden Ecken */
    private static function rounded(\GdImage $image, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void {
        $radius = max(0, min($radius, intdiv($x2 - $x1, 2), intdiv($y2 - $y1, 2)));
        imagefilledrectangle($image, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
        imagefilledrectangle($image, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);
        if ($radius > 0) {
            $d = 2 * $radius;
            foreach ([[$x1 + $radius, $y1 + $radius], [$x2 - $radius, $y1 + $radius], [$x1 + $radius, $y2 - $radius], [$x2 - $radius, $y2 - $radius]] as [$cx, $cy]) {
                imagefilledellipse($image, $cx, $cy, $d, $d, $color);
            }
        }
    }

    /** GD misst Schrift in Punkt bei 96 dpi */
    private static function points(float $px): float {
        return $px * 0.75;
    }

    /**
     * Breite eines Textes in Pixeln, fuer eine Schrift und Groesse
     *
     * @return callable(string): float
     */
    private static function measurer(string $font, float $px): callable {
        return static function (string $text) use ($font, $px): float {
            $box = imagettfbbox(self::points($px), 0, $font, $text);
            return $box ? (float) (max($box[2], $box[4]) - min($box[0], $box[6])) : 0.0;
        };
    }

    /** Eine Zeile ab $x, senkrecht mittig um $mid (an der Hoehe der Grossbuchstaben ausgerichtet) */
    private static function line(\GdImage $image, string $font, float $px, float $x, float $mid, int $color, string $text): void {
        if ($text === "") {
            return;
        }
        $cap = imagettfbbox(self::points($px), 0, $font, "H");
        $cap_h = $cap ? $cap[1] - $cap[7] : $px * 0.7;
        imagettftext($image, self::points($px), 0, (int) round($x), (int) round($mid + $cap_h / 2), $color, $font, $text);
    }

    /** Ein Icon der Icon-Schrift ab $x, senkrecht mittig um $mid; liefert seine Breite */
    private static function glyph(\GdImage $image, string $font, float $px, float $x, float $mid, int $color, string $char): float {
        $box = imagettfbbox(self::points($px), 0, $font, $char);
        if (!$box) {
            return 0.0;
        }
        $left   = min($box[0], $box[6]);
        $middle = (min($box[5], $box[7]) + max($box[1], $box[3])) / 2;
        imagettftext($image, self::points($px), 0, (int) round($x - $left), (int) round($mid - $middle), $color, $font, $char);
        return (float) (max($box[2], $box[4]) - $left);
    }

    /**
     * Logo (Symbol der Website) in einem Quadrat von $size ab ($x, $y); breite Logos behalten ihr
     * Seitenverhaeltnis bis zur dreifachen Breite. Liefert die gezeichnete Breite (0: keins).
     */
    private static function logo(\GdImage $image, string $file, float $x, float $y, int $size): int {
        if ($file === "" || !is_readable($file)) {
            return 0;
        }
        $info = @getimagesize($file);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 16000000) {
            return 0;
        }
        $source = @imagecreatefromstring((string) file_get_contents($file));
        if (!$source) {
            return 0;
        }
        $width = (int) min(3 * $size, round($size * $info[0] / $info[1]));
        $height = (int) round($width * $info[1] / $info[0]);
        imagealphablending($image, true);
        imagecopyresampled($image, $source, (int) round($x), (int) round($y + ($size - $height) / 2), 0, 0, $width, $height, $info[0], $info[1]);
        return $width;
    }
}
