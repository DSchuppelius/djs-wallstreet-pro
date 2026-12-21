<?php
/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : plugin-functions.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Theme und eigene Plugins teilen sich Vorsilben (djs_media_, djs_solution_ ...). Traegt eine Funktion in beiden
 * denselben Namen, bricht die ganze Website ab ("Cannot redeclare"). php tests/plugin-functions.test.php vergleicht mit
 * den Plugins, die neben dem Theme liegen; ohne sie (GitHub) gibt es nichts zu vergleichen. Bedingt erklaerte
 * Funktionen (eingerueckt, hinter function_exists) zaehlen nicht.
 */

PHP_SAPI === "cli" || exit;

const PLUGINS = ["djs-wallstreet-pro-post-types", "djs-wallstreet-pro-extensions", "djs-wallstreet-pro-multilingual", "djs-wallstreet-pro-core"];

/** Funktionen der obersten Ebene in einem Ordner: [Name => Datei]. */
function declared(string $dir): array {
    $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        static fn(SplFileInfo $file): bool => $file->isDir() ? !in_array($file->getFilename(), ["node_modules", "vendor", "tests", "assets", "languages", ".git"], true) : $file->getExtension() === "php"
    ));
    $names = [];
    foreach ($files as $file) {
        preg_match_all('~^function &?(\w+)~mi', (string) file_get_contents($file->getPathname()), $m);
        $names += array_fill_keys(array_map("strtolower", $m[1]), $file->getPathname());
    }
    return $names;
}

$theme  = declared(dirname(__DIR__));
$failed = 0;
$seen   = 0;
foreach (PLUGINS as $plugin) {
    $dir = dirname(__DIR__, 3) . "/plugins/" . $plugin;
    if (!is_dir($dir)) {
        continue;
    }
    $seen++;
    foreach (array_intersect_key(declared($dir), $theme) as $name => $file) {
        $failed++;
        echo "FEHLER: $name() gibt es im Theme (" . $theme[$name] . ") und im Plugin ($file)\n";
    }
}
echo "plugin-functions: " . count($theme) . " Funktionen des Themes mit $seen Plugins verglichen, $failed doppelt\n";
exit($failed ? 1 : 0);
