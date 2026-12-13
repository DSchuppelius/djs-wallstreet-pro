<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : comment-guard.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer den Spamschutz der Kommentare, ohne WordPress: php tests/comment-guard.test.php
 *   - Urteil: Lockfeld leer und Schluessel richtig = angenommen, alles andere abgewiesen
 *   - Das Skript traegt den Schluessel in das Feld davor ein und nennt dessen Namen
 *   - Einbindung: Felder im Formular, Pruefung vor dem Anlegen, Vorgabe, Customizer, Lockfeld versteckt
 */
PHP_SAPI === "cli" || exit;

$wurzel = dirname(__DIR__);
define("ABSPATH", __DIR__ . "/");

require $wurzel . "/functions/theme/class-comment-guard.php";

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
$lies = static fn(string $datei): string => str_replace("\r\n", "\n", (string) file_get_contents($wurzel . "/" . $datei));

$key = "abc123def456";
$gut = ["comment" => "Hallo", "comment_note" => "", "djs_comment_key" => $key];

check("Mensch: Lockfeld leer, Schluessel richtig", DJS_Comment_Guard::verdict($gut, $key), "");
check("Mensch: Lockfeld fehlt ganz (Formular eines Plugins ohne das Feld), Schluessel richtig", DJS_Comment_Guard::verdict(["djs_comment_key" => $key], $key), "");
check("Mensch: Lockfeld nur Leerzeichen", DJS_Comment_Guard::verdict(["comment_note" => "  "] + $gut, $key), "");
check("Programm: Lockfeld ausgefuellt", DJS_Comment_Guard::verdict(["comment_note" => "https://spam.example"] + $gut, $key), "trap");
check("Programm: Lockfeld als Feld von Werten", DJS_Comment_Guard::verdict(["comment_note" => ["x"]] + $gut, $key), "trap");
check("Programm: Lockfeld zaehlt vor dem Schluessel", DJS_Comment_Guard::verdict(["comment_note" => "x", "djs_comment_key" => ""], $key), "trap");
check("Programm: ohne Schluessel (direkt an wp-comments-post.php)", DJS_Comment_Guard::verdict(["comment" => "Spam"], $key), "key");
check("Programm: Schluessel leer (Formular geholt, kein Skript)", DJS_Comment_Guard::verdict(["djs_comment_key" => ""] + $gut, $key), "key");
check("Programm: falscher Schluessel", DJS_Comment_Guard::verdict(["djs_comment_key" => "abc123def457"] + $gut, $key), "key");
check("Programm: Schluessel eines anderen Beitrags", DJS_Comment_Guard::verdict($gut, "zzz999"), "key");
check("Programm: Schluessel als Feld von Werten", DJS_Comment_Guard::verdict(["djs_comment_key" => [$key]] + $gut, $key), "key");
check("Ohne erwarteten Schluessel wird nichts angenommen", DJS_Comment_Guard::verdict(["djs_comment_key" => ""] + $gut, ""), "key");

$skript = DJS_Comment_Guard::script();
check("Skript: nennt das Feld des Schluessels", strpos($skript, "f.name!=='" . DJS_Comment_Guard::KEY_FIELD . "'") !== false, true);
check("Skript: nimmt das Feld direkt davor", strpos($skript, "document.currentScript") !== false && strpos($skript, "previousElementSibling") !== false, true);
check("Skript: spaetestens beim Absenden", strpos($skript, "'submit'") !== false, true);
check("Skript: kein schliessendes Tag", stripos($skript, "</") === false, true);

$glue = $lies("functions/theme/comment_guard.php");
check("Felder stehen im Formular", strpos($glue, 'add_action("comment_form", ') !== false, true);
check("Geprueft wird vor dem Anlegen", strpos($glue, 'add_action("pre_comment_on_post", ') !== false, true);
check("Skript steht direkt hinter dem Feld des Schluessels", (bool) preg_match('/KEY_FIELD\) \. \'" value="" data-key="[^\n]*\n\s+wp_print_inline_script_tag\(DJS_Comment_Guard::script\(\)\);/', $glue), true);
check("Angemeldete werden nicht geprueft und bekommen keine Felder", substr_count($glue, "if (is_user_logged_in() || !djs_comment_guard_enabled()) {"), 2);
check("Einstellung hat eine Vorgabe im Setup", strpos($lies("theme_setup_data.php"), '"comment_guard_enabled" => true,') !== false, true);
check("Einstellung steht im Customizer", strpos($lies("functions/customizer/childs/customizer-global.php"), '"comment_guard_enabled"') !== false, true);
check("Datei wird geladen", strpos($lies("functions.php"), "'theme/comment_guard'") !== false, true);
check("Lockfeld ist versteckt (Quelle)", (bool) preg_match('/\.contact-form__trap,\s*\.comment-form-trap \{/', $lies("src/css/components.css")), true);
check("Lockfeld ist versteckt (Build)", strpos($lies("assets/dist/theme.css"), ".comment-form-trap") !== false, true);

echo $failed === 0 ? "OK: $passed Faelle bestanden\n" : "$failed von " . ($failed + $passed) . " Faellen fehlgeschlagen\n";
exit($failed === 0 ? 0 : 1);
