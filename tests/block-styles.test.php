<?php
/*
 * Created on   : Sat Dec 12 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : block-styles.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die Blockstile (functions/theme/block_styles.php), ohne WordPress: php tests/block-styles.test.php
 *   - Jeder Stil wird beim init registriert, mit Name und Bezeichnung.
 *   - Jeder Stil hat Regeln in assets/dist/theme.css (Website) und assets/dist/editor.css (Editor),
 *     und zwar am richtigen Block - ein Stil ohne CSS stuende im Editor, ohne etwas zu tun.
 *   - Jede Bezeichnung ist ins Deutsche uebersetzt (languages/de_DE.po, Kontext "Block style name").
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
$hooks = [];
function add_action(string $hook, callable $callback): bool {
    $GLOBALS["hooks"][$hook][] = $callback;
    return true;
}
function _x(string $text, string $context, string $domain): string { return $text; }
$registriert = [];
function register_block_style(string $block, array $style): bool {
    $GLOBALS["registriert"][$block][$style["name"]] = $style["label"];
    return true;
}

require dirname(__DIR__) . "/functions/theme/block_styles.php";

$failed = 0;
$passed = 0;
function check(string $name, bool $ok, string $detail = ""): void {
    global $failed, $passed;
    if ($ok) {
        $passed++;
        return;
    }
    $failed++;
    echo "FEHLER: $name" . ($detail !== "" ? "\n  $detail" : "") . "\n";
}

check("Stile werden beim init registriert", !empty($hooks["init"]));
foreach ($hooks["init"] ?? [] as $callback) {
    $callback();
}
$stile = djs_block_styles();
check("Liste der Stile ist nicht leer", count($stile) > 0);
check("Registriert ist genau die Liste", $registriert === $stile, json_encode($registriert));

$css = [
    "theme.css"  => file_get_contents(dirname(__DIR__) . "/assets/dist/theme.css"),
    "editor.css" => file_get_contents(dirname(__DIR__) . "/assets/dist/editor.css"),
];
$po = str_replace("\r\n", "\n", file_get_contents(dirname(__DIR__) . "/languages/de_DE.po"));

foreach ($stile as $block => $liste) {
    $klasse = "wp-block-" . substr($block, strlen("core/"));
    foreach ($liste as $name => $label) {
        check("$block/$name: Name ist gueltig", preg_match('/^[a-z][a-z0-9-]*$/', $name) === 1);
        // Ein Selektor mit Blockklasse und is-style-<name> (nicht nur Anfang eines laengeren Namens)
        $muster = '/' . preg_quote($klasse, "/") . '(?![\w-])[^{}]*is-style-' . preg_quote($name, "/") . '(?![\w-])[^{}]*\{/';
        foreach ($css as $datei => $inhalt) {
            check("$block/$name hat Regeln in $datei", preg_match($muster, $inhalt) === 1);
        }
        preg_match('/msgctxt "Block style name"\nmsgid "' . preg_quote($label, "/") . '"\nmsgstr "([^"]*)"/', $po, $m);
        check("$block/$name: \"$label\" ist uebersetzt", ($m[1] ?? "") !== "", $m[1] ?? "fehlt in de_DE.po");
    }
}

echo $failed ? "\n$failed von " . ($failed + $passed) . " Pruefungen fehlgeschlagen.\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
