/*
 * Created on   : Mon Dec 21 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : server-install.test.mjs
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Test fuer server/install.sh und server/djs-known-crawler. Aufruf: node tests/server-install.test.mjs
 * (laeuft auch in npm run check).
 *
 * Das Skript arbeitet hier in einem Wegwerf-Ordner (DJS_ROOT); fail2ban-client und die Befehle von
 * Apache sind Platzhalter, die nur ihren Aufruf notieren. Ob fail2ban die Regeln annimmt, prueft das
 * Skript auf dem Server selbst (fail2ban-client -t), was die Filter treffen: tests/crawler-trap.test.php.
 */
import assert from "node:assert/strict";
import { spawn, spawnSync } from "node:child_process";
import { chmodSync, cpSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, symlinkSync, writeFileSync } from "node:fs";
import { createServer } from "node:net";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import { test } from "node:test";
import { fileURLToPath } from "node:url";

const quelle = join(dirname(fileURLToPath(import.meta.url)), "..", "server");
const ohne = process.platform === "win32" || spawnSync("python3", ["--version"]).status !== 0 ? "braucht sh und python3" : false;
const liste = (prefixes) => `data:application/json,${encodeURIComponent(JSON.stringify({ prefixes }))}`;

/** Ein kleiner Server: Ordner, Protokoll, Platzhalter fuer die Befehle, Kopie von server/ */
function server({ besucher = 40, log = "var/log/apache2/a-access.log", crawlers, ort = "server" } = {}) {
    const root = mkdtempSync(join(tmpdir(), "djs-server-"));
    const bin = join(root, "bin");
    for (const ordner of ["bin", "etc/fail2ban/filter.d", "etc/fail2ban/jail.d", "etc/cron.weekly", "etc/apache2/conf-available", dirname(log)]) {
        mkdirSync(join(root, ordner), { recursive: true });
    }
    for (const name of ["fail2ban-client", "apache2ctl", "a2enconf", "a2disconf"]) {
        writeFileSync(join(bin, name), `#!/bin/sh\necho "${name} $*" >>"${root}/aufrufe"\n[ "${name} $1" != "fail2ban-client -t" ] || [ ! -f "${root}/kaputt" ]\n`);
        chmodSync(join(bin, name), 0o755);
    }
    writeFileSync(join(root, log), Array.from({ length: 120 }, (_, i) => `198.51.100.${i % besucher} - - [21/Dec/2026:18:00:00 +0100] "GET /${i}/ HTTP/1.1" 200 1 "-" "-"\n`).join(""));
    mkdirSync(dirname(join(root, ort)), { recursive: true });
    cpSync(quelle, join(root, ort), { recursive: true });
    writeFileSync(join(root, ort, "known-crawlers.json"), JSON.stringify({ crawlers: crawlers ?? [{ name: "Suchbot", url: liste([{ ipv4Prefix: "192.0.2.0/24" }, { ipv6Prefix: "2001:db8::/48" }]) }] }));
    return {
        root,
        start: (...args) => {
            const lauf = spawnSync("sh", [join(root, ort, "install.sh"), ...args], { env: { ...process.env, DJS_ROOT: root, PATH: `${bin}:${process.env.PATH}` }, encoding: "utf8" });
            return { status: lauf.status, text: lauf.stdout + lauf.stderr };
        },
        crawler: (...args) => spawnSync("python3", [join(root, ort, "djs-known-crawler"), ...args, "--cache", join(root, "var/lib/djs-known-crawler/ranges.json"), "--data", join(root, ort, "known-crawlers.json")], { encoding: "utf8" }),
        lies: (datei) => readFileSync(join(root, datei), "utf8"),
        da: (datei) => existsSync(join(root, datei)),
        ende: () => rmSync(root, { recursive: true, force: true }),
    };
}
const lokal = "etc/fail2ban/jail.d/djs-wordpress.local";

test("erst zuschauen, dann scharf, Einstellungen bleiben", { skip: ohne }, (t) => {
    const s = server();
    t.after(s.ende);
    const eins = s.start("--allow", "203.0.113.7");
    assert.equal(eins.status, 0, eins.text);
    assert.match(eins.text, /Nur zuschauen/);
    assert.match(s.lies(lokal), /^djs_action =$/m);
    assert.match(s.lies(lokal), /^djs_ignoreip = 203\.0\.113\.7$/m);
    assert.match(s.lies(lokal), /^djs_logpath = .*\/var\/log\/apache2\/\*access\*\.log$/m);
    for (const datei of ["etc/fail2ban/jail.d/djs-wordpress.conf", "etc/fail2ban/filter.d/djs-crawler-trap.conf", "etc/fail2ban/filter.d/djs-page-flood.conf", "usr/local/sbin/djs-known-crawler", "etc/cron.weekly/djs-known-crawler", "etc/apache2/conf-available/djs-hidden-files.conf"]) {
        assert.ok(s.da(datei), datei);
    }
    assert.match(s.lies("aufrufe"), /fail2ban-client -t\n[^]*fail2ban-client reload\n[^]*a2enconf -q djs-hidden-files\napache2ctl configtest\napache2ctl graceful/);

    const zwei = s.start("--arm", "--allow", "2001:db8:1::7");
    assert.equal(zwei.status, 0, zwei.text);
    assert.match(s.lies(lokal), /^djs_action = %\(action_\)s$/m);
    assert.match(s.lies(lokal), /^djs_ignoreip = 2001:db8:1::7 203\.0\.113\.7$/m);

    // Eintraege aus dem Zuschauen gelten fail2ban als gesperrt, sind es aber nicht: einmal leeren,
    // nach dem Laden der neuen Regeln und nur beim Wechsel. Ausnahmen heben eine laufende Sperre auf.
    const leeren = () => (s.lies("aufrufe").match(/^fail2ban-client reload --unban \S+$/gm) ?? []).map((zeile) => zeile.split(" ").pop());
    const jails = [...s.lies("etc/fail2ban/jail.d/djs-wordpress.conf").matchAll(/^\[(djs-[a-z-]+)\]$/gm)].map((fund) => fund[1]);
    assert.equal(jails.length, 3);
    assert.deepEqual(leeren(), jails);
    assert.ok(s.lies("aufrufe").lastIndexOf("fail2ban-client reload\n") < s.lies("aufrufe").indexOf("reload --unban"));
    for (const jail of jails) {
        assert.ok(s.lies("aufrufe").includes(`fail2ban-client set ${jail} unbanip 2001:db8:1::7\n`), jail);
    }

    const drei = s.start();
    assert.deepEqual(leeren(), jails, "schon scharf: echte Sperren bleiben");
    assert.match(drei.text, /Scharf/);
    assert.match(s.lies(lokal), /^djs_ignoreip = 2001:db8:1::7 203\.0\.113\.7$/m);
    assert.match(s.start("--observe").text, /Nur zuschauen/);
});

test("mehrere Protokolle bleiben beim naechsten Lauf", { skip: ohne }, (t) => {
    const s = server();
    t.after(s.ende);
    writeFileSync(join(s.root, "zweites.log"), "");
    assert.equal(s.start("--log", `${s.root}/var/log/apache2/*access.log`, "--log", `${s.root}/zweites.log`).status, 0);
    const vorher = s.lies(lokal);
    assert.match(vorher, /^djs_logpath = .*access\.log\n {2}.*zweites\.log$/m);
    assert.equal(s.start().status, 0);
    assert.equal(s.lies(lokal), vorher);
});

test("lehnt fail2ban die Regeln ab, bleibt der Zustand davor", { skip: ohne }, (t) => {
    const s = server();
    t.after(s.ende);
    writeFileSync(join(s.root, "kaputt"), "");
    const lauf = s.start();
    assert.equal(lauf.status, 1);
    assert.match(lauf.text, /wiederhergestellt/);
    assert.ok(!s.da(lokal) && !s.da("etc/fail2ban/filter.d/djs-page-flood.conf"));
    assert.doesNotMatch(s.lies("aufrufe"), /reload/);

    rmSync(join(s.root, "kaputt"));
    assert.equal(s.start("--allow", "203.0.113.7").status, 0);
    const vorher = s.lies(lokal);
    writeFileSync(join(s.root, "kaputt"), "");
    assert.equal(s.start("--arm").status, 1);
    assert.equal(s.lies(lokal), vorher);
});

test("hinter einem Proxy wird nicht scharf gestellt", { skip: ohne }, (t) => {
    const s = server({ besucher: 1 });
    t.after(s.ende);
    const schauen = s.start();
    assert.equal(schauen.status, 0, schauen.text);
    assert.match(schauen.text, /Achtung: Fast alle Zeilen haben dieselbe Adresse/);
    assert.equal(s.start("--arm").status, 1);
});

test("nginx vor Apache, falsche Angaben, kein Protokoll", { skip: ohne }, (t) => {
    const s = server({ log: "var/log/nginx/access.log" });
    t.after(s.ende);
    assert.equal(s.start("--log", "/gibt/es/nicht*.log").status, 1);
    assert.equal(s.start("--allow", "1.2.3.4;rm").status, 1);
    assert.equal(s.start("--quatsch").status, 1);
    assert.match(s.start("--help").text, /sudo sh install\.sh --arm/);
    assert.ok(!s.da(lokal));
    assert.equal(s.start().status, 0);
    assert.match(s.lies(lokal), /nginx/);

    const leer = server({ log: "var/anders.log" });
    t.after(leer.ende);
    assert.match(leer.start().text, /keine Zugriffsprotokolle/);
});

test("mehrere Websites: nur das Protokoll der eigenen", { skip: ohne }, (t) => {
    // ISPConfig: /var/www/<Website> ist eine Verknuepfung nach clients/, das Protokoll heisst wie die Website
    const s = server({ log: "var/log/ispconfig/httpd/a.example/access.log", ort: "var/www/clients/client1/web1/web/wp-content/themes/djs/server" });
    t.after(s.ende);
    symlinkSync("clients/client1/web1", join(s.root, "var/www/a.example"));
    mkdirSync(join(s.root, "var/www/clients/client1/web2/web"), { recursive: true });
    symlinkSync("clients/client1/web2", join(s.root, "var/www/b.example"));
    mkdirSync(join(s.root, "var/log/ispconfig/httpd/b.example"));
    writeFileSync(join(s.root, "var/log/ispconfig/httpd/b.example/access.log"), "x\n".repeat(500));
    const eins = s.start();
    assert.equal(eins.status, 0, eins.text);
    assert.match(s.lies(lokal), /^djs_logpath = .*\/ispconfig\/httpd\/a\.example\/access\.log$/m);
    assert.doesNotMatch(eins.text, /Achtung: Die Regeln lesen/);
    assert.match(s.start("--log", `${s.root}/var/log/ispconfig/httpd/*/access.log`).text, /Achtung: Die Regeln lesen 2 Protokolle/);

    const plesk = server({ log: "var/www/vhosts/system/a.example/logs/access_ssl_log", ort: "var/www/vhosts/a.example/httpdocs/wp-content/themes/djs/server" });
    t.after(plesk.ende);
    assert.equal(plesk.start().status, 0);
    assert.match(plesk.lies(lokal), /^djs_logpath = .*\/system\/a\.example\/logs\/access\*log$/m);
});

test("Auswertung: Besucher, Suchmaschinen, Programme", { skip: ohne }, (t) => {
    const s = server();
    t.after(s.ende);
    s.start();
    const browser = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/140.0";
    const zeile = (adresse, pfad, name, zeit = "18:00:00") => `${adresse} - - [21/Dec/2026:${zeit} +0100] "GET ${pfad} HTTP/1.1" 200 1 "-" "${name}"\n`;
    writeFileSync(join(s.root, "var/log/apache2/a-access.log"), [
        zeile("198.51.100.1", "/alt/", browser, "09:00:00"),
        zeile("198.51.100.1", "/blog/", browser), zeile("198.51.100.1", "/wp-content/a.css", browser),
        zeile("203.0.113.1", "/tools/a/", browser), zeile("203.0.113.2", "/tools/b/", browser), zeile("203.0.113.2", "/tools/c/?x=1", browser),
        zeile("192.0.2.4", "/", "Suchbot/1.0"), zeile("198.51.100.9", "/robots.txt", "Python-urllib/3"), zeile("198.51.100.9", "/feed/", "Python-urllib/3"),
        "kaputte Zeile\n",
    ].join(""));
    const bericht = (...args) => spawnSync("python3", [join(s.root, "server/log-report.py"), "--local", join(s.root, lokal), "--cache", join(s.root, "var/lib/djs-known-crawler/ranges.json"), ...args], { encoding: "utf8" });
    const text = bericht("--hours", "2").stdout;
    assert.match(text, /^1 Protokolle, 2 Stunden: 6 Seiten von 5 Adressen$/m);
    assert.match(text, /^ +1 +1 +1\.0 +1 {2}Suchmaschinen/m);
    assert.match(text, /^ +1 +1 +1\.0 +1 {2}Programme, die sich so nennen$/m);
    assert.match(text, /^ +2 +3 +1\.5 +2 {2}Browser dem Namen nach, laden aber nur Seiten$/m);
    assert.match(text, /^ +1 +1 +1\.0 +1 {2}Browser mit Stylesheets/m);
    assert.match(text, /^ +3 {2}\/tools$/m);
    assert.match(text, /^ +3 {2}Firefox 140, Windows$/m);
    assert.match(text, /^ +1 {2}Python-urllib\/3$/m);
    assert.match(text, /Wen die Bremse gesperrt haette[^\n]*\n\n {2}niemanden/);
    assert.match(text, /^ +2 {2}203\.0\.0\.0\/16$/m);
    assert.doesNotMatch(text, /203\.0\.113|198\.51\.100/, "keine einzelnen Adressen");
    assert.match(bericht("--hours", "24").stdout, /7 Seiten von 5 Adressen/);
    assert.doesNotMatch(text, /Achtung/);
    writeFileSync(join(s.root, "server/known-crawlers.json"), JSON.stringify({ crawlers: [{ name: "Suchbot" }, { name: "Neu" }] }));
    assert.match(bericht().stdout, /^Achtung: Es fehlen die Adressen von Neu\. Bitte erst: sudo sh install\.sh$/m);
    assert.equal(bericht("/gibt/es/nicht.log").status, 1);

    // 100 Seiten in 50 Sekunden faellt auf, 100 in 100 Sekunden nicht; Ausnahmen und Suchmaschinen nie
    const viele = join(s.root, "viele.log");
    const uhr = (i) => `18:0${Math.floor(i / 60)}:${String(i % 60).padStart(2, "0")}`;
    const schreibe = (adresse, name, takt) => Array.from({ length: 100 }, (_, i) => zeile(adresse, `/${i}/`, name, uhr(Math.floor(i / takt))));
    writeFileSync(viele, [
        ...schreibe("203.0.113.1", "Mozilla/5.0 (compatible; Gier-Bot/2.0; +https://a.example)", 2),
        ...schreibe("203.0.114.1", "Ruhig/1.0", 1), ...schreibe("192.0.2.4", "Suchbot/1.0", 2), ...schreibe("198.51.100.77", "curl/8", 2),
    ].join(""));
    writeFileSync(join(s.root, "server/known-crawlers.json"), JSON.stringify({ crawlers: [{ name: "Suchbot", url: liste([{ ipv4Prefix: "192.0.2.0/24" }]) }] }));
    s.start("--allow", "198.51.100.77");
    const gebremst = bericht(viele).stdout.split("== Wen die Bremse")[1];
    assert.match(gebremst, /^ +100 +100 +100 {2}203\.0\.0\.0\/16, Gier-Bot\/2\.0$/m);
    assert.doesNotMatch(gebremst, /Ruhig|Suchbot|curl/);

    // ISPConfig: access.log ist eine Verknuepfung auf die Datei des Tages, ohne Zugriffe zeigt sie ins Leere
    const ordner = join(s.root, "var/log/apache2");
    symlinkSync("a-access.log", join(ordner, "access.log"));
    symlinkSync("20261220-access.log", join(ordner, "tot-access.log"));
    const verknuepft = bericht("--hours", "24", join(ordner, "*access.log"));
    assert.equal(verknuepft.status, 0, verknuepft.stderr);
    assert.match(verknuepft.stdout, /^1 Protokolle, 24 Stunden: 7 Seiten von 5 Adressen$/m);
    assert.equal(bericht(join(ordner, "tot-access.log")).status, 1);
});

// Mit einem echten Apache, wo es einen gibt: Git-Ordner bleiben zu, alles andere entscheidet die Website
const apache = ["/usr/sbin/apache2", "/usr/sbin/httpd"].find(existsSync);
const module = ["/usr/lib/apache2/modules", "/usr/lib64/httpd/modules"].find(existsSync);
test("Apache: nur echte Git-Ordner", { skip: !apache || !module || process.getuid?.() === 0 ? "braucht Apache und einen Nutzer ohne Rechte" : false }, async (t) => {
    const ort = mkdtempSync(join(tmpdir(), "djs-apache-"));
    t.after(() => rmSync(ort, { recursive: true, force: true }));
    mkdirSync(join(ort, "web/theme/.git"), { recursive: true });
    writeFileSync(join(ort, "web/theme/.git/config"), "geheim");
    writeFileSync(join(ort, "web/theme/.gitignore"), "geheim");
    writeFileSync(join(ort, "web/a.txt"), "a");
    writeFileSync(join(ort, "web/eigen.txt"), "eigen");
    writeFileSync(join(ort, "web/.htaccess"), "RewriteEngine On\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteRule ^\\.git/ /eigen.txt [L]\n");
    const port = await new Promise((fertig) => {
        const frei = createServer().listen(0, "127.0.0.1", () => { const nummer = frei.address().port; frei.close(() => fertig(nummer)); });
    });
    writeFileSync(join(ort, "httpd.conf"), [
        "ServerName localhost", `Listen 127.0.0.1:${port}`, `PidFile ${ort}/pid`, `ErrorLog ${ort}/error.log`,
        ...["mpm_event", "authz_core", "alias", "rewrite"].map((name) => `LoadModule ${name}_module ${module}/mod_${name}.so`),
        `Include "${join(quelle, "apache/djs-hidden-files.conf")}"`,
        "<Directory />", "Options FollowSymLinks", "AllowOverride FileInfo", "Require all granted", "</Directory>",
        `<VirtualHost 127.0.0.1:${port}>`, `DocumentRoot ${ort}/web`, `AliasMatch "^/direkt/\\.git/" "${ort}/web/eigen.txt"`, "</VirtualHost>", "",
    ].join("\n"));
    const lauf = spawn(apache, ["-f", join(ort, "httpd.conf"), "-DFOREGROUND"], { stdio: "ignore" });
    t.after(() => lauf.kill("SIGTERM"));
    const hole = async (pfad) => {
        for (let versuch = 0; ; versuch++) {
            try {
                const antwort = await fetch(`http://127.0.0.1:${port}${pfad}`);
                return [antwort.status, antwort.ok ? await antwort.text() : ""];
            } catch (fehler) {
                if (versuch > 40) throw fehler;
                await new Promise((weiter) => setTimeout(weiter, 100));
            }
        }
    };
    assert.deepEqual(await hole("/a.txt"), [200, "a"]);
    for (const pfad of ["/theme/.git/config", "/theme/.git/", "/theme/.git", "/theme/%2egit/config", "/theme/.gitignore"]) {
        assert.deepEqual(await hole(pfad), [403, ""], pfad);
    }
    assert.deepEqual(await hole("/.git/config"), [200, "eigen"], "Regel der Website in der .htaccess");
    assert.deepEqual(await hole("/direkt/.git/config"), [200, "eigen"], "Regel der Website in der Konfiguration");
    assert.equal((await hole("/gibt/es/.git/nicht"))[0], 404);
});

test("entfernen nimmt alles zurueck", { skip: ohne }, (t) => {
    const s = server();
    t.after(s.ende);
    s.start("--arm");
    writeFileSync(join(s.root, "etc/fail2ban/jail.d/eigenes.conf"), "bleibt");
    assert.equal(s.start("--remove").status, 0);
    for (const datei of [lokal, "etc/fail2ban/jail.d/djs-wordpress.conf", "etc/fail2ban/filter.d/djs-crawler-trap.conf", "usr/local/sbin/djs-known-crawler", "usr/local/share/djs-known-crawler", "var/lib/djs-known-crawler", "etc/cron.weekly/djs-known-crawler", "etc/apache2/conf-available/djs-hidden-files.conf"]) {
        assert.ok(!s.da(datei), datei);
    }
    assert.ok(s.da("etc/fail2ban/jail.d/eigenes.conf"));
});

test("bekannte Crawler: nach Adresse, kaputte Listen aendern nichts", { skip: ohne }, (t) => {
    const s = server();
    t.after(s.ende);
    assert.equal(s.crawler("check", "192.0.2.9").status, 1, "ohne Listen ist niemand bekannt");
    assert.equal(s.crawler("update").status, 0);
    for (const adresse of ["192.0.2.9", "2001:db8::1", "::ffff:192.0.2.9"]) {
        const lauf = s.crawler("check", adresse);
        assert.equal(lauf.status, 0, adresse);
        assert.equal(lauf.stdout.trim(), "Suchbot");
    }
    for (const adresse of ["198.51.100.1", "2001:db8:1::1", "quatsch", ""]) {
        assert.equal(s.crawler("check", adresse).status, 1, adresse);
    }
    // Jetpack veroeffentlicht eine einfache Liste, ein Bereich fehlt darin
    writeFileSync(join(s.root, "server/known-crawlers.json"), JSON.stringify({ crawlers: [{ name: "Jetpack", url: 'data:application/json,["198.51.100.0/24","192.0.2.0/24"]', ranges: ["2001:db8:c000::/40"] }] }));
    assert.equal(s.crawler("update").status, 0);
    for (const adresse of ["198.51.100.1", "2001:db8:c0ff::1"]) {
        assert.equal(s.crawler("check", adresse).stdout.trim(), "Jetpack");
    }
    assert.equal(s.crawler("check", "2001:db8:d000::1").status, 1);
    writeFileSync(join(s.root, "server/known-crawlers.json"), JSON.stringify({ crawlers: [{ name: "Suchbot", url: liste([{ ipv4Prefix: "192.0.2.0/24" }]) }] }));
    s.crawler("update");
    for (const url of [liste([{ ipv4Prefix: "0.0.0.0/0" }]), "data:application/json,[\"0.0.0.0/0\"]", liste([]), "data:text/plain,kein-json"]) {
        writeFileSync(join(s.root, "server/known-crawlers.json"), JSON.stringify({ crawlers: [{ name: "Suchbot", url }] }));
        s.crawler("update");
        assert.equal(s.crawler("check", "192.0.2.9").status, 0, "der alte Stand bleibt");
        assert.equal(s.crawler("check", "198.51.100.1").status, 1, "niemand sonst wird ausgenommen");
    }
});
