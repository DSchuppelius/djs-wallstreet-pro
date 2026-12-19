<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-qr-code.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * QR-Code als SVG nach ISO/IEC 18004: Byte-Modus, Fehlerkorrektur M (15 %), Version 1 bis 40. Er entsteht auf
 * dem Server, keine Adresse geht dafuer an einen fremden Dienst. Ohne WordPress pruefbar:
 * tests/qr-code.test.php vergleicht mit Codes aus einer anderen Umsetzung.
 */
defined("ABSPATH") || exit;

final class DJS_QR_Code {
    /** Stufe M, je Version 1 bis 40: Korrekturwoerter je Block und Zahl der Bloecke (Tabelle 9 der Norm) */
    private const EC_WORDS = [10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28];
    private const EC_BLOCKS = [1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49];
    /** Freier Rand in Feldern */
    private const QUIET = 4;

    private int $version;
    private int $size;
    /** @var array<int, array<int, bool>> [Zeile][Spalte] = dunkel */
    private array $dark = [];
    /** @var array<int, array<int, bool>> [Zeile][Spalte] = festes Feld (Muster, Format) */
    private array $fixed = [];

    private function __construct(string $text) {
        $this->version = self::version_for(strlen($text));
        $this->size    = 17 + 4 * $this->version;
        $this->dark    = $this->fixed = array_fill(0, $this->size, array_fill(0, $this->size, false));
        $this->patterns();
        $this->place($this->codewords($text));
        $this->choose_mask();
    }

    /**
     * Das Bild des Codes fuer einen Text; leer, wenn er zu lang ist. $label: Name fuer Vorleseprogramme.
     */
    public static function svg(string $text, string $label): string {
        $rows = self::matrix($text);
        if (!$rows) {
            return "";
        }
        $path = "";
        foreach ($rows as $y => $row) {
            for ($x = 0; $x < count($row); $x++) {
                if ($row[$x]) {
                    for ($width = 1; $row[$x + $width] ?? false; $width++);
                    $path .= "M" . ($x + self::QUIET) . " " . ($y + self::QUIET) . "h" . $width . "v1h-" . $width . "z";
                    $x    += $width;
                }
            }
        }
        $side = count($rows) + 2 * self::QUIET;
        return '<svg class="qr-code" viewBox="0 0 ' . $side . " " . $side . '" role="img" aria-label="' . htmlspecialchars($label, ENT_QUOTES, "UTF-8")
            . '" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h' . $side . "v" . $side . 'H0z"/><path fill="#000" d="' . $path . '"/></svg>';
    }

    /**
     * Die Felder des Codes ohne Rand: [Zeile][Spalte] = dunkel; leer, wenn der Text zu lang ist.
     *
     * @return array<int, array<int, bool>>
     */
    public static function matrix(string $text): array {
        return self::version_for(strlen($text)) > 0 ? (new self($text))->dark : [];
    }

    /* ---------- Daten ---------- */

    /** Kleinste Version, in die so viele Bytes passen; 0, wenn keine reicht. */
    private static function version_for(int $bytes): int {
        for ($version = 1; $version <= 40; $version++) {
            if (4 + self::length_bits($version) + 8 * $bytes <= 8 * self::data_words($version)) {
                return $version;
            }
        }
        return 0;
    }

    private static function length_bits(int $version): int {
        return $version < 10 ? 8 : 16;
    }

    private static function data_words(int $version): int {
        return intdiv(self::raw_bits($version), 8) - self::EC_WORDS[$version - 1] * self::EC_BLOCKS[$version - 1];
    }

    /** Felder, die fuer Daten und Korrektur bleiben */
    private static function raw_bits(int $version): int {
        $bits = (16 * $version + 128) * $version + 64;
        if ($version >= 2) {
            $marks = intdiv($version, 7) + 2;
            $bits -= (25 * $marks - 10) * $marks - 55;
            if ($version >= 7) {
                $bits -= 36;
            }
        }
        return $bits;
    }

    /**
     * Daten und Korrekturwoerter, so verschraenkt, wie sie im Code stehen.
     *
     * @return int[]
     */
    private function codewords(string $text): array {
        $capacity = 8 * self::data_words($this->version);
        $bits     = "0100" . str_pad(decbin(strlen($text)), self::length_bits($this->version), "0", STR_PAD_LEFT);
        foreach (str_split($text) as $char) {
            $bits .= $text === "" ? "" : str_pad(decbin(ord($char)), 8, "0", STR_PAD_LEFT);
        }
        $bits .= str_repeat("0", min(4, $capacity - strlen($bits)));
        $bits .= str_repeat("0", (8 - strlen($bits) % 8) % 8);
        $data  = array_map("bindec", str_split($bits, 8));
        for ($pad = 0xEC; count($data) < $capacity / 8; $pad ^= 0xEC ^ 0x11) {
            $data[] = $pad;
        }

        $words  = self::EC_WORDS[$this->version - 1];
        $count  = self::EC_BLOCKS[$this->version - 1];
        $raw    = intdiv(self::raw_bits($this->version), 8);
        $short  = $count - $raw % $count;                  // so viele Bloecke sind um ein Wort kuerzer
        $length = intdiv($raw, $count) - $words;
        $divisor = self::divisor($words);
        $blocks  = [];
        $checks  = [];
        for ($n = 0, $from = 0; $n < $count; $n++) {
            $take     = $length + ($n < $short ? 0 : 1);
            $blocks[] = array_slice($data, $from, $take);
            $checks[] = self::remainder($blocks[$n], $divisor);
            $from    += $take;
        }

        $out = [];
        foreach ([[$blocks, $length + 1], [$checks, $words]] as [$rows, $columns]) {
            for ($i = 0; $i < $columns; $i++) {
                foreach ($rows as $row) {
                    if (isset($row[$i])) {
                        $out[] = $row[$i];
                    }
                }
            }
        }
        return $out;
    }

    /* ---------- Reed-Solomon ueber GF(2^8), Polynom 0x11D ---------- */

    private static function multiply(int $a, int $b): int {
        $product = 0;
        for ($i = 7; $i >= 0; $i--) {
            $product = ($product << 1) ^ (($product >> 7) * 0x11D);
            $product ^= (($b >> $i) & 1) * $a;
        }
        return $product & 0xFF;
    }

    /** @return int[] */
    private static function divisor(int $degree): array {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::multiply($result[$j], $root) ^ ($result[$j + 1] ?? 0);
            }
            $root = self::multiply($root, 2);
        }
        return $result;
    }

    /**
     * @param int[] $data
     * @param int[] $divisor
     * @return int[]
     */
    private static function remainder(array $data, array $divisor): array {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $word) {
            $factor   = $word ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $value) {
                $result[$i] ^= self::multiply($value, $factor);
            }
        }
        return $result;
    }

    /* ---------- Muster ---------- */

    private function set(int $x, int $y, bool $dark): void {
        $this->dark[$y][$x]  = $dark;
        $this->fixed[$y][$x] = true;
    }

    private function patterns(): void {
        $size = $this->size;
        // Taktlinien
        for ($i = 0; $i < $size; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        // Drei Sucher mit hellem Rand
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $ring = max(abs($dx), abs($dy));
                    if ($cx + $dx >= 0 && $cx + $dx < $size && $cy + $dy >= 0 && $cy + $dy < $size) {
                        $this->set($cx + $dx, $cy + $dy, $ring !== 2 && $ring !== 4);
                    }
                }
            }
        }
        // Ausrichtung, nicht unter den Suchern
        $marks = $this->alignment();
        $last  = count($marks) - 1;
        foreach ($marks as $i => $cx) {
            foreach ($marks as $j => $cy) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->format(0);
        $this->version_mark();
    }

    /** @return int[] Mitten der Ausrichtungsmuster */
    private function alignment(): array {
        if ($this->version === 1) {
            return [];
        }
        $count = intdiv($this->version, 7) + 2;
        $step  = intdiv($this->version * 8 + $count * 3 + 5, $count * 4 - 4) * 2;
        $marks = [];
        for ($i = 0, $at = $this->size - 7; $i < $count - 1; $i++, $at -= $step) {
            array_unshift($marks, $at);
        }
        return array_merge([6], $marks);
    }

    /** Formatangaben: Stufe M (00) und Maske, mit Korrektur, zweimal im Code */
    private function format(int $mask): void {
        $rest = $mask;
        for ($i = 0; $i < 10; $i++) {
            $rest = ($rest << 1) ^ (($rest >> 9) * 0x537);
        }
        $bits = ($mask << 10 | $rest) ^ 0x5412;
        $bit  = static fn(int $i): bool => (bool) ($bits >> $i & 1);
        $size = $this->size;
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $bit($i));
        }
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $size - 15 + $i, $bit($i));
        }
        $this->set(8, $size - 8, true);
    }

    /** Ab Version 7 steht die Version zweimal im Code */
    private function version_mark(): void {
        if ($this->version < 7) {
            return;
        }
        $rest = $this->version;
        for ($i = 0; $i < 12; $i++) {
            $rest = ($rest << 1) ^ (($rest >> 11) * 0x1F25);
        }
        $bits = $this->version << 12 | $rest;
        for ($i = 0; $i < 18; $i++) {
            $long  = $this->size - 11 + $i % 3;
            $short = intdiv($i, 3);
            $dark  = (bool) ($bits >> $i & 1);
            $this->set($long, $short, $dark);
            $this->set($short, $long, $dark);
        }
    }

    /**
     * Woerter in Schlangenlinien von rechts unten, immer zwei Spalten breit, an den festen Feldern vorbei
     *
     * @param int[] $words
     */
    private function place(array $words): void {
        $n     = 0;
        $total = count($words) * 8;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            $up = (($right + 1) & 2) === 0;
            for ($row = 0; $row < $this->size; $row++) {
                $y = $up ? $this->size - 1 - $row : $row;
                foreach ([$right, $right - 1] as $x) {
                    if (!$this->fixed[$y][$x] && $n < $total) {
                        $this->dark[$y][$x] = (bool) ($words[$n >> 3] >> (7 - ($n & 7)) & 1);
                        $n++;
                    }
                }
            }
        }
    }

    /* ---------- Maske ---------- */

    /** Die Maske mit den wenigsten Strafpunkten, bei Gleichstand die erste */
    private function choose_mask(): void {
        $plain = $this->dark;
        $best  = null;
        $least = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->dark = $plain;
            $this->format($mask);
            $this->apply($mask);
            $points = $this->penalty();
            if ($points < $least) {
                $least = $points;
                $best  = $this->dark;
            }
        }
        $this->dark = $best;
    }

    private function apply(int $mask): void {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                if ($this->fixed[$y][$x]) {
                    continue;
                }
                $flip = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    default => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                $this->dark[$y][$x] = $this->dark[$y][$x] !== $flip;
            }
        }
    }

    private function penalty(): int {
        $size   = $this->size;
        $points = 0;
        $dark   = 0;
        $lines  = array_map(static fn(array $row): string => implode("", array_map(static fn(bool $on): string => $on ? "1" : "0", $row)), $this->dark);
        foreach ($lines as $line) {
            $dark += substr_count($line, "1");
        }
        for ($x = 0; $x < $size; $x++) {
            $lines[] = implode("", array_map(static fn(int $y): string => $lines[$y][$x], range(0, $size - 1)));
        }
        foreach ($lines as $line) {
            // Fuenf und mehr gleiche nebeneinander
            preg_match_all('~0{5,}|1{5,}~', $line, $runs);
            foreach ($runs[0] as $run) {
                $points += strlen($run) - 2;
            }
            // Was wie ein Sucher aussieht (1011101 mit vier hellen davor oder dahinter)
            $points += 40 * (preg_match_all('~(?=10111010000)~', $line) + preg_match_all('~(?=00001011101)~', $line));
        }
        // Flaechen von zwei mal zwei gleichen
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $one = $lines[$y][$x];
                if ($one === $lines[$y][$x + 1] && $one === $lines[$y + 1][$x] && $one === $lines[$y + 1][$x + 1]) {
                    $points += 3;
                }
            }
        }
        // Anteil der dunklen: je fuenf Prozent Abstand zur Haelfte
        $total = $size * $size;
        return $points + 10 * intdiv(abs($dark * 20 - $total * 10), $total);
    }
}
