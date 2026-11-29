/*
 * Pruefung vor dem Commit und in der CI (npm run check):
 *   1. Skripte in assets/js sind syntaktisch gueltig
 *   2. Versionsnummer stimmt in style.css, package.json, package-lock.json, README und CHANGELOG ueberein
 *   3. assets/dist passt zum Quellstand: Build laufen lassen, danach darf Git dort keine Aenderung sehen
 */
import { execFileSync } from "node:child_process";
import { readFileSync, readdirSync } from "node:fs";

const fehler = [];
const lies = (datei) => readFileSync(datei, "utf8");
const lauf = (cmd, args) => execFileSync(cmd, args, { encoding: "utf8", stdio: ["ignore", "pipe", "inherit"] });

// 1. Syntax
for (const datei of readdirSync("assets/js").filter((d) => d.endsWith(".js"))) {
    try {
        lauf(process.execPath, ["--check", "assets/js/" + datei]);
    } catch {
        fehler.push("Syntaxfehler in assets/js/" + datei);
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

if (fehler.length) {
    console.error("\nPruefung fehlgeschlagen:\n- " + fehler.join("\n- "));
    process.exit(1);
}
console.log("Pruefung bestanden (Version " + versionen["package.json"] + ").");
