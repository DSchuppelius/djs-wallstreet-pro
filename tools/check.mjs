/*
 * Pruefung vor dem Commit und in der CI (npm run check):
 *   1. Skripte in assets/js und assets/customizer sind syntaktisch gueltig
 *   2. Versionsnummer stimmt in style.css, package.json, package-lock.json, README und CHANGELOG ueberein
 *   3. assets/dist passt zum Quellstand: Build laufen lassen, danach darf Git dort keine Aenderung sehen
 *   4. Jede PHP-Datei bricht ab, wenn sie direkt aufgerufen wird: erste Anweisung ist
 *      defined("ABSPATH") || exit; - Tests in tests/ laufen nur auf der Kommandozeile
 *      (PHP_SAPI === "cli" || exit;)
 *   5. Tests in tests/*.test.mjs (die PHP-Tests tests/*.test.php laufen im PHP-Teil der CI)
 *   6. include/require nehmen keinen relativen Pfad: Ein Dateiname allein wird zuerst im
 *      Arbeitsverzeichnis gesucht (include_path ".") - WP-CLI im Ordner eines Plugins mit
 *      gleichnamiger Datei laedt dann die falsche. Pfade beginnen mit __DIR__ oder einer Konstante.
 */
import { execFileSync } from "node:child_process";
import { existsSync, readFileSync, readdirSync } from "node:fs";

const fehler = [];
const lies = (datei) => readFileSync(datei, "utf8");
const lauf = (cmd, args) => execFileSync(cmd, args, { encoding: "utf8", stdio: ["ignore", "pipe", "inherit"] });

// 1. Syntax
const skripte = [...readdirSync("assets/js").map((d) => "assets/js/" + d), ...readdirSync("assets/customizer", { recursive: true }).map((d) => "assets/customizer/" + String(d).replaceAll("\\", "/"))];
for (const datei of skripte.filter((d) => d.endsWith(".js"))) {
    try {
        lauf(process.execPath, ["--check", datei]);
    } catch {
        fehler.push("Syntaxfehler in " + datei);
    }
}

// 2. Versionen
const versionen = {
    "package.json": JSON.parse(lies("package.json")).version,
    "package-lock.json": JSON.parse(lies("package-lock.json")).version,
    "style.css": (lies("style.css").match(/^Version:\s*(\S+)/m) || [])[1],
    "README.MD": (lies("README.MD").match(/\*\*Version:\*\*\s*(\S+)/) || [])[1],
    "CHANGELOG.MD": (lies("CHANGELOG.MD").match(/^#### Version (\S+?):/m) || [])[1],
};
if (new Set(Object.values(versionen)).size !== 1) {
    fehler.push("Versionsnummern weichen ab: " + JSON.stringify(versionen));
}

// 3. Build
const npm = process.platform === "win32" ? "npm.cmd" : "npm";
try {
    execFileSync(npm, ["run", "--silent", "build"], { stdio: ["ignore", "ignore", "inherit"], shell: process.platform === "win32" });
    const offen = lauf("git", ["status", "--porcelain", "--", "assets/dist"]).trim();
    if (offen) {
        fehler.push("assets/dist passt nicht zum Quellstand - 'npm run build' ausfuehren und committen:\n" + offen);
    }
} catch {
    fehler.push("Build fehlgeschlagen");
}

// 4. Direktaufruf von PHP-Dateien
const ersteAnweisung = (code) => {
    let rest = code.replace(/^\uFEFF?<\?php\b/, "");
    for (;;) {
        const vorher = rest;
        rest = rest.replace(/^\s+/, "").replace(/^\/\*[\s\S]*?\*\//, "").replace(/^(\/\/|#(?!\[))[^\n]*/, "");
        if (rest === vorher) return rest;
    }
};
const wache = /^(defined\(\s*(['"])ABSPATH\2\s*\)\s*(\|\||or)\s*(exit|die)\b|if\s*\(\s*!\s*defined\(\s*(['"])ABSPATH\5\s*\)\s*\)\s*\{?\s*(exit|die)\b)/;
const nurKonsole = /^(PHP_SAPI\s*===\s*(['"])cli\2\s*\|\|\s*(exit|die)\b|if\s*\(\s*PHP_SAPI\s*!==\s*(['"])cli\4\s*\)\s*\{?\s*(exit|die)\b)/;
const relativ = /(?<![\w$>])(?:require|include)(?:_once)?\b[ \t(]*(['"])(?!\/)([^'"]*)\1/g;
for (const datei of lauf("git", ["ls-files", "*.php"]).split("\n").filter(Boolean)) {
    if (!existsSync(datei)) continue;
    for (const treffer of lies(datei).matchAll(relativ)) {
        fehler.push(datei + ": relativer Pfad in " + treffer[0].trim() + " - __DIR__ . \"/" + treffer[2] + "\" verwenden");
    }
    const test = datei.startsWith("tests/");
    if (!(test ? nurKonsole : wache).test(ersteAnweisung(lies(datei)))) {
        fehler.push(datei + ": erste Anweisung muss " + (test ? 'PHP_SAPI === "cli" || exit;' : 'defined("ABSPATH") || exit;') + " sein");
    }
}

// 5. Tests (JavaScript)
if (existsSync("tests")) {
    for (const datei of readdirSync("tests").filter((d) => d.endsWith(".test.mjs"))) {
        try {
            execFileSync(process.execPath, ["tests/" + datei], { stdio: ["ignore", "inherit", "inherit"] });
        } catch {
            fehler.push("Test fehlgeschlagen: tests/" + datei);
        }
    }
}

if (fehler.length) {
    console.error("\nPruefung fehlgeschlagen:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("Pruefung bestanden (Version " + versionen["package.json"] + ").");
