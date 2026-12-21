/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : shadowed-functions.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Eine Variable oder ein Parameter darf keine Funktion verdecken, die im selben Bereich aufgerufen wird: Mit
 *   const load = event.target.closest(...); ... load();
 * ist load ein Element oder null, und der Klick bricht ab ("load is not a function") - so liess sich in der Mediathek
 * von 3.70.0 bis 3.72.0 nichts merken. Parameter gelten immer als verdeckt: Ob einer eine Funktion ist, sieht man ihm
 * nicht an. Gelesen wird der Aufbau der Skripte in assets/js mit acorn (kommt mit terser).
 * Aufruf: node tests/shadowed-functions.test.mjs (laeuft auch in npm run check).
 */
import { readFileSync, readdirSync } from "node:fs";
import { parse } from "acorn";

const isFunction = (node) => ["FunctionExpression", "ArrowFunctionExpression", "FunctionDeclaration"].includes(node?.type);
const children = (node) => Object.entries(node).flatMap(([key, value]) => (key === "type" ? [] : Array.isArray(value) ? value : [value])).filter((value) => value && typeof value.type === "string");

const PARAM = "param";
/** Was ein Bereich selbst erklaert: [Name => ist es eine Funktion?] */
const declared = (scope) => {
    const names = new Map();
    const patterns = (pattern, value) => {
        if (pattern?.type === "Identifier") names.set(pattern.name, value !== PARAM && value);
        else if (pattern) children(pattern).forEach((part) => patterns(part.type === "Property" ? part.value : part, value === PARAM ? PARAM : true));
    };
    if (isFunction(scope)) scope.params.forEach((param) => patterns(param, PARAM));
    const body = scope.type === "Program" || scope.type === "BlockStatement" ? scope.body : [scope.init, scope.left].filter(Boolean);
    body.forEach((line) => {
        if (line.type === "FunctionDeclaration") names.set(line.id.name, true);
        if (line.type === "VariableDeclaration") line.declarations.forEach((item) => patterns(item.id, isFunction(item.init) || !item.init || item.init.type === "CallExpression" && isFunction(item.init.callee)));
    });
    return names;
};

/** Aufrufe von Namen, deren naechste Erklaerung keine Funktion ist, waehrend eine aeussere eine ist. */
const shadowed = (code) => {
    const found = [];
    const walk = (node, scopes) => {
        const inner = isFunction(node) || ["Program", "BlockStatement", "ForStatement", "ForOfStatement", "ForInStatement"].includes(node.type) ? [declared(node), ...scopes] : scopes;
        if (node.type === "CallExpression" && node.callee.type === "Identifier") {
            const name = node.callee.name;
            const hits = inner.filter((scope) => scope.has(name));
            if (hits.length > 1 && !hits[0].get(name) && hits.slice(1).some((scope) => scope.get(name))) found.push(name + "() in Zeile " + node.loc.start.line);
        }
        children(node).forEach((child) => walk(child, inner));
    };
    walk(parse(code, { ecmaVersion: "latest", sourceType: "script", locations: true }), []);
    return found;
};

const fehler = [];
const pruefe = (name, ist, soll) => JSON.stringify(ist) === JSON.stringify(soll) || fehler.push(name + "\n  erwartet: " + JSON.stringify(soll) + "\n  erhalten: " + JSON.stringify(ist));

// Findet der Test, was er finden soll?
pruefe("verdeckt", shadowed("const load = () => 1; on((event) => { const load = event.target; if (load) return; use(load()); });"), ["load() in Zeile 1"]);
pruefe("verdeckt eine Funktion mit Namen", shadowed("function f() {} { let f = 5; f(); }"), ["f() in Zeile 1"]);
pruefe("verdeckt durch einen Parameter", ["f", "{ f }", "f = 1"].map((name) => shadowed(`const f = () => 1; const g = (${name}) => { f(); };`)), Array(3).fill(["f() in Zeile 1"]));
pruefe("erlaubt: Funktion in Funktion, Parameter mit eigenem Namen, anderer Bereich", shadowed("const f = () => 1; { const f = () => 2; f(); } on((g) => g()); { const f = 5; use(f); } f();"), []);

const dateien = readdirSync(new URL("../assets/js/", import.meta.url)).filter((datei) => datei.endsWith(".js"));
for (const datei of dateien) {
    pruefe("assets/js/" + datei, shadowed(readFileSync(new URL("../assets/js/" + datei, import.meta.url), "utf8")), []);
}

if (fehler.length) {
    console.error(fehler.join("\n"));
    process.exit(1);
}
console.log("shadowed-functions: " + dateien.length + " Skripte, keine aufgerufene Funktion ist verdeckt");
