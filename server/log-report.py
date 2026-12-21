#!/usr/bin/env python3
"""Wer liest mit? Auswertung der Zugriffsprotokolle, ohne einzelne Adressen zu nennen.

  sudo python3 log-report.py                    Protokolle, die install.sh eingetragen hat, 24 Stunden
  sudo python3 log-report.py --hours 1 DATEI    andere Protokolle, anderer Zeitraum

Liest nur. Beantwortet, was die Jails nicht zeigen: ob viele Adressen mit je wenigen Seiten Besucher
sind oder ein Programm, das seine Abrufe verteilt. Browser laden zu einer Seite auch Stylesheets und
Bilder, solche Programme meist nicht. Rechnet ausserdem aus, wen die Bremse gesperrt haette. Was als
Seite zaehlt und ab wann gesperrt wird, steht in fail2ban/.
Teil des Themes DJS-Wallstreet-Pro, Erklaerung: server/README.md
"""
import argparse
import collections
import configparser
import datetime
import glob
import ipaddress
import json
import os
import re
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
LOCAL = "/etc/fail2ban/jail.d/djs-wordpress.local"
CACHE = "/var/lib/djs-known-crawler/ranges.json"
LINE = re.compile(r'^(?:\S+:\d+ )?(?P<address>[0-9a-fA-F.:]+) \S+ .{0,100}?\[(?P<time>[^\]]*)\] "(?P<request>[^"]*)" (?P<status>\d+)(?:.*"(?P<agent>(?:[^"\\]|\\.)*)")?')
ROBOT = re.compile(r"bot\b|bot[/;) ]|crawl|spider|slurp|fetch|scan|monitor|preview|python|curl|wget|go-http|java/|okhttp|axios|node|scrapy|libwww|headless|\+?https?://", re.I)
KINDS = {
    "known": "Suchmaschinen, KI-Suchen, Jetpack (Adresse geprueft)",
    "robot": "Programme, die sich so nennen",
    "hidden": "Browser dem Namen nach, laden aber nur Seiten",
    "human": "Browser mit Stylesheets, Bildern usw.",
}

# Was in fast jeder Kennung steht und nichts ueber das Programm sagt
COMMON = {"mozilla", "applewebkit", "chrome", "safari", "version", "gecko", "firefox", "mobile", "khtml", "edg", "crios", "fxios"}
BROWSERS = (("Edge", r"Edg\w*/(\d+)"), ("Firefox", r"(?:Firefox|FxiOS)/(\d+)"), ("Chrome", r"(?:Chrome|CriOS)/(\d+)"), ("Safari", r"Version/(\d+)"))
SYSTEMS = ("iPhone", "iPad", "Android", "Windows", "Macintosh", "Linux")


def program(agent):
    """Kurzer Name: "SemrushBot/7", sonst Browser, Hauptversion und System"""
    names = [found.group(0) for found in re.finditer(r"([A-Za-z][\w.!-]*)/v?\d[\w.]*", agent) if found.group(1).lower() not in COMMON]
    if names:
        return " ".join(dict.fromkeys(names))
    plain = re.search(r"compatible; ?(?!MSIE)([A-Za-z][\w.-]*)", agent)
    if plain:
        return plain.group(1)
    for name, pattern in BROWSERS:
        found = re.search(pattern, agent)
        if found:
            return "%s %s, %s" % (name, found.group(1), next((system for system in SYSTEMS if system in agent), "?"))
    return agent if agent not in ("", "-") else "(ohne Namen)"


def brakes():
    """Die Grenzen aus den Jails: [(Name, Seiten, Sekunden)]"""
    config = configparser.ConfigParser(interpolation=None, strict=False)
    config.read(os.path.join(HERE, "fail2ban/jail.d/djs-wordpress.conf"), encoding="utf-8")
    unit = {"m": 60, "h": 3600, "d": 86400}
    return [(name, config.getint(name, "maxretry"), int(config[name]["findtime"][:-1]) * unit[config[name]["findtime"][-1]])
            for name in config.sections() if config[name].get("filter") == "djs-page-flood"]


def busiest(times, seconds):
    """Die meisten Abrufe innerhalb von so vielen Sekunden; times aufsteigend"""
    most = start = 0
    for end, time in enumerate(times):
        while (time - times[start]).total_seconds() >= seconds:
            start += 1
        most = max(most, end - start + 1)
    return most


def page_pattern():
    """Das Muster aus dem Filter von fail2ban, damit beide dasselbe zaehlen"""
    with open(os.path.join(HERE, "fail2ban/filter.d/djs-page-flood.conf"), encoding="utf-8") as file:
        values = dict(re.findall(r"^(\w+)\s*=[ ]?(.*)$", file.read(), re.M))
    regex = re.sub(r"%\((\w+)\)s", lambda found: values[found.group(1)].strip(), values["failregex"])
    return re.compile(regex.replace("<ADDR>", r"[0-9a-fA-F.:]+"))


def setting(local, name):
    """Werte aus der Datei von install.sh: djs_logpath (weitere Zeilen eingerueckt), djs_ignoreip"""
    try:
        with open(local, encoding="utf-8") as file:
            found = re.search(r"^%s\s*=(.*(?:\n[ \t]+.*)*)" % name, file.read(), re.M)
    except OSError:
        found = None
    return found.group(1).split() if found else []


def files(patterns):
    """Die Dateien zu den Mustern, jede einmal. Unter ISPConfig ist access.log eine Verknuepfung auf die
    Datei des Tages - ohne Zugriffe zeigt sie ins Leere, und neben *access.log stuende sie doppelt."""
    return sorted({os.path.realpath(name) for pattern in patterns for name in glob.glob(pattern) if os.path.isfile(name)})


def networks(cache):
    """Bereiche der Suchmaschinen, nach dem Anfang der Adresse abgelegt (djs-known-crawler nimmt keine groesseren)"""
    found = collections.defaultdict(list)
    try:
        with open(cache, encoding="utf-8") as file:
            for group in json.load(file).values():
                for network in map(ipaddress.ip_network, group):
                    found[area(network.network_address)].append(network)
    except (OSError, ValueError):
        pass
    return found


def missing(cache):
    """Betreiber aus known-crawlers.json, deren Adressen noch nicht geladen sind - nach einer Aktualisierung
    des Themes liest fail2ban bis zum naechsten install.sh die alte Liste"""
    try:
        with open(os.path.join(HERE, "known-crawlers.json"), encoding="utf-8") as file:
            names = [crawler["name"] for crawler in json.load(file)["crawlers"]]
        with open(cache, encoding="utf-8") as file:
            loaded = json.load(file)
    except (OSError, ValueError, KeyError):
        loaded, names = {}, ["allen Suchmaschinen"]
    return [name for name in names if name not in loaded]


def area(address):
    """Das Netz statt der Adresse: IPv4 /16, IPv6 /32"""
    ip = ipaddress.ip_address(address)
    return str(ipaddress.ip_network("%s/%d" % (ip, 16 if ip.version == 4 else 32), strict=False))


def lines(names):
    for name in names:
        try:
            with open(name, encoding="utf-8", errors="replace") as file:
                yield from file
        except OSError as error:
            print("Uebersprungen: %s" % error, file=sys.stderr)


def read(names, hours):
    page, rows, newest = page_pattern(), [], None
    for line in lines(names):
        found = LINE.match(line)
        if not found:
            continue
        try:
            ipaddress.ip_address(found["address"])
            time = datetime.datetime.strptime(found["time"], "%d/%b/%Y:%H:%M:%S %z")
        except ValueError:
            continue
        newest = time if newest is None or time > newest else newest
        rows.append((time, found["address"], bool(page.match(line)), int(found["status"]), found["request"], found["agent"] or ""))
    if newest is None:
        return []
    start = newest - datetime.timedelta(hours=hours)
    return [row for row in rows if row[0] >= start]


def table(title, counter, count):
    print("\n%s" % title)
    for name, number in counter.most_common(count):
        print("  %7d  %s" % (number, name[:110]))


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("files", nargs="*")
    parser.add_argument("--hours", type=float, default=24)
    parser.add_argument("--local", default=LOCAL)
    parser.add_argument("--cache", default=CACHE)
    options = parser.parse_args()
    names = files(options.files or setting(options.local, "djs_logpath"))
    if not names:
        print("Keine Protokolle gefunden, bitte als Argument angeben", file=sys.stderr)
        return 1
    rows = read(names, options.hours)
    known = networks(options.cache)

    pages, extras, agents = collections.Counter(), collections.Counter(), collections.defaultdict(collections.Counter)
    times = collections.defaultdict(list)
    for time, address, page, status, _, agent in rows:
        if page:
            pages[address] += 1
            times[address].append(time)
            agents[address][agent] += 1
        elif status < 300 or status == 304:
            extras[address] += 1

    kinds = {}
    for address in pages:
        ip = ipaddress.ip_address(address)
        if any(ip in network for network in known.get(area(address), [])):
            kinds[address] = "known"
        elif any(ROBOT.search(agent) or len(agent) < 20 for agent in agents[address]):
            kinds[address] = "robot"
        else:
            kinds[address] = "human" if extras[address] else "hidden"

    absent = missing(options.cache)
    if absent:
        print("Achtung: Es fehlen die Adressen von %s. Bitte erst: sudo sh install.sh\n" % ", ".join(absent))
    print("%d Protokolle, %g Stunden: %d Seiten von %d Adressen" % (len(names), options.hours, sum(pages.values()), len(pages)))
    print("\n  Adressen   Seiten  je Adresse  hoechstens")
    for kind, title in KINDS.items():
        numbers = [pages[address] for address in pages if kinds[address] == kind]
        if numbers:
            print("  %8d  %7d  %10.1f  %10d  %s" % (len(numbers), sum(numbers), sum(numbers) / len(numbers), max(numbers), title))

    for kind in ("hidden", "robot"):
        programs, nets, paths = collections.Counter(), collections.Counter(), collections.Counter()
        for _, address, page, _, request, agent in rows:
            if page and kinds[address] == kind:
                programs[program(agent)] += 1
                parts = request.split(" ")
                paths["/" + parts[1].split("?")[0].strip("/").split("/")[0] if len(parts) > 1 else request] += 1
        for address in pages:
            if kinds[address] == kind:
                nets[area(address)] += 1
        if programs:
            print("\n== %s" % KINDS[kind])
            table("Seiten je Programm", programs, 20)
            table("Seiten je Bereich der Website", paths, 8)
            table("Adressen je Netz", nets, 8)

    allowed = [ipaddress.ip_network(value, strict=False) for value in setting(options.local, "djs_ignoreip")]
    limits, hits = brakes(), []
    for address in pages:
        if kinds[address] == "known" or any(ipaddress.ip_address(address) in network for network in allowed):
            continue
        times[address].sort()
        most = [busiest(times[address], seconds) for _, _, seconds in limits]
        if any(number >= limit for number, (_, limit, _) in zip(most, limits)):
            hits.append((most, address))
    print("\n== Wen die Bremse gesperrt haette (ohne Ausnahmen aus install.sh --allow)\n")
    if not hits:
        print("  niemanden")
        return 0
    print("  " + "  ".join("%13s" % ("je %d s (%d)" % (seconds, limit)) for _, limit, seconds in limits) + "  Seiten  Netz, haeufigstes Programm")
    for most, address in sorted(hits, reverse=True)[:20]:
        name = program(agents[address].most_common(1)[0][0])
        print("  " + "  ".join("%13d" % number for number in most) + "  %6d  %s, %s%s" % (pages[address], area(address), name, " und %d weitere" % (len(agents[address]) - 1) if len(agents[address]) > 1 else ""))
    return 0


if __name__ == "__main__":
    sys.exit(main())
