<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : list-embed.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer eingebettete Listen (functions/content/embeds.php), ohne WordPress: php tests/list-embed.test.php
 * Spotify ist kein Video: kein Seitenverhaeltnis, Listen sind als solche erkennbar, alles andere bleibt unberuehrt.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
function add_filter(...$args): void {
}
require dirname(__DIR__) . "/functions/content/embeds.php";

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

$block = static fn(string $class, string $src): string => '<figure class="' . $class . '"><div class="wp-block-embed__wrapper"><iframe height="352" src="' . $src . '"></iframe></div></figure>';
$video = "wp-embed-aspect-21-9 wp-has-aspect-ratio";
$spoti = "wp-block-embed is-type-rich is-provider-spotify";
$own   = "wp-block-embed-spotify";

foreach (["playlist", "album", "show", "artist"] as $type) {
    $src = "https://open.spotify.com/embed/$type/3p8U2UWX5yNtNjPp8HsG4J?si=1";
    check("Liste ($type): kein Seitenverhaeltnis, als Liste erkennbar", djs_list_embed($block("$spoti $own $video", $src)), $block("$spoti is-list-embed $own", $src));
}
$intl = "https://open.spotify.com/intl-de/playlist/3p8U2UWX5yNtNjPp8HsG4J";
check("Liste: Adresse mit Sprache", djs_list_embed($block("$spoti $own", $intl)), $block("$spoti is-list-embed $own", $intl));
$lazy = str_replace("src=", "data-src=", $block("$spoti $own $video", "https://open.spotify.com/embed/playlist/1"));
check("Liste: vor der Einwilligung steht die Adresse in data-src", str_contains(djs_list_embed($lazy), "is-list-embed"), true);
$track = "https://open.spotify.com/embed/track/3p8U2UWX5yNtNjPp8HsG4J";
check("Einzelner Titel: kein Seitenverhaeltnis, aber keine Liste", djs_list_embed($block("$spoti $own $video", $track)), $block("$spoti $own", $track));
check("Ausrichtung und eigene Klassen bleiben", djs_list_embed($block("$spoti $own $video alignwide mein-stil", $track)), $block("$spoti $own alignwide mein-stil", $track));
$tube = $block("wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube wp-embed-aspect-16-9 wp-has-aspect-ratio", "https://www.youtube.com/embed/1");
check("YouTube bleibt ein Video", djs_list_embed($tube), $tube);
$text = '<p>https://open.spotify.com/playlist/1 is-provider-spotify</p>';
check("Text ohne Einbettung bleibt", djs_list_embed($text), $text);

// Auf der Seite eines Eintrags ist die Liste die Hauptsache: nie unter 352px (darunter zeigt Spotify keine Titelliste)
// und nie hoeher als der Bildschirm (sonst kommt niemand mit dem Finger daran vorbei)
$css = (string) file_get_contents(dirname(__DIR__) . "/src/css/media.css");
check("Seite einer Playlist: Hoehe nach dem Bildschirm, mindestens 22rem", preg_match('~\.media-body \.is-list-embed iframe \{[^}]*height: clamp\(22rem, \d\dsvh, \d+rem\);~', $css), 1);

echo "list-embed: $passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
