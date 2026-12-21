<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : embeds.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Eingebettete Player, die kein Video sind. WordPress leitet aus Breite und Hoehe der Einbettung ein
 * Seitenverhaeltnis ab und haelt Spotify so fuer ein Video in 21:9: Auf dem Handy blieben 141px, auf breiten
 * Bildschirmen rund 310px - unter 352px zeigt Spotify statt der Titelliste nur die knappe Ansicht.
 */
defined("ABSPATH") || exit;

/**
 * Block "Einbettung" von Spotify ohne Seitenverhaeltnis: Es gilt die Hoehe, die Spotify mitgibt. Listen (Playlist,
 * Album, Podcast, Kuenstler) tragen dazu die Klasse is-list-embed - eine Seite, auf der die Liste die Hauptsache ist,
 * gibt ihr damit mehr Hoehe (media.css).
 */
function djs_list_embed(string $html): string {
    $list = preg_match('~open\.spotify\.com/(?:[a-z-]+/)*(?:playlist|album|show|artist)/~', $html) === 1;
    return (string) preg_replace_callback('~<figure\b[^>]*\sis-provider-spotify\b[^>]*>~', static function (array $m) use ($list): string {
        $figure = (string) preg_replace('~\s+wp-(?:embed-aspect-\d+-\d+|has-aspect-ratio)(?=[\s"])~', "", $m[0]);
        return $list ? str_replace("is-provider-spotify", "is-provider-spotify is-list-embed", $figure) : $figure;
    }, $html, 1);
}

add_filter("render_block_core/embed", static fn($html) => is_string($html) ? djs_list_embed($html) : $html);
