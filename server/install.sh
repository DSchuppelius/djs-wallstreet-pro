#!/bin/sh
# Richtet die Regeln aus diesem Ordner auf einem Linux-Server mit fail2ban ein.
# Teil des Themes DJS-Wallstreet-Pro, Erklaerung: README.md in diesem Ordner.
#
#   sudo sh install.sh                    einrichten und nur zuschauen (sperrt niemanden)
#   sudo sh install.sh --arm              scharf stellen
#   sudo sh install.sh --observe          wieder nur zuschauen
#   sudo sh install.sh --remove           alles wieder entfernen
#
#   --log '/pfad/*access.log'             Zugriffsprotokolle, falls nicht gefunden (mehrfach moeglich)
#   --allow 192.0.2.10                    Adresse nie sperren, z. B. die eigene (mehrfach moeglich)
#
# Schreibt nur eigene Dateien (djs-...), fragt nichts ab und laesst sich beliebig oft starten. Meldet
# die Pruefung von fail2ban einen Fehler, stellt das Skript den Zustand davor wieder her.
set -eu
umask 022

# DJS_ROOT: ein anderes Wurzelverzeichnis, nur fuer den Test (tests/server-install.test.mjs)
ROOT="${DJS_ROOT:-}"
HERE=$(CDPATH='' cd -- "$(dirname -- "$0")" && pwd)
F2B="$ROOT/etc/fail2ban"
LOCAL="$F2B/jail.d/djs-wordpress.local"
JAIL="$F2B/jail.d/djs-wordpress.conf"
BIN="$ROOT/usr/local/sbin/djs-known-crawler"
SHARE="$ROOT/usr/local/share/djs-known-crawler"
CACHE="$ROOT/var/lib/djs-known-crawler/ranges.json"
CRON="$ROOT/etc/cron.weekly/djs-known-crawler"
APACHE="$ROOT/etc/apache2/conf-available/djs-hidden-files.conf"
JAILS="djs-crawler-trap djs-page-flood djs-page-harvest"

say() { printf '%s\n' "$*"; }
stop() { printf 'Abbruch: %s\n' "$*" >&2; exit 1; }

MODE=""
LOGS=""
ALLOW=""
NL='
'
while [ $# -gt 0 ]; do
    case "$1" in
        --arm) MODE=arm ;;
        --observe) MODE=observe ;;
        --remove) MODE=remove ;;
        --log) [ $# -gt 1 ] || stop "--log braucht einen Pfad"; shift; LOGS="$LOGS$1$NL" ;;
        --allow) [ $# -gt 1 ] || stop "--allow braucht eine Adresse"; shift
            case "$1" in *[!0-9a-fA-F.:/]* | "") stop "keine Adresse: $1" ;; esac
            ALLOW="$ALLOW $1" ;;
        -h | --help) sed -n '2,/^set /p' "$0" | sed '$d; s/^# \{0,1\}//'; exit 0 ;;
        *) stop "unbekannt: $1 (Hilfe: --help)" ;;
    esac
    shift
done

[ -n "$ROOT" ] || [ "$(id -u)" = 0 ] || stop "bitte mit sudo starten"
command -v fail2ban-client >/dev/null 2>&1 || stop "fail2ban fehlt. Debian/Ubuntu: apt install fail2ban"
[ -d "$F2B/filter.d" ] || stop "$F2B/filter.d gibt es nicht"

reload_f2b() {
    if fail2ban-client ping >/dev/null 2>&1; then
        fail2ban-client reload >/dev/null || stop "fail2ban laedt die Regeln nicht: journalctl -u fail2ban"
    else
        say "fail2ban laeuft nicht. Starten: systemctl enable --now fail2ban"
    fi
}

# Der Ordner .git auf Ebene des Servers: gilt auch dort, wo keine .htaccess liegt
apache_reload() {
    if apache2ctl configtest >/dev/null 2>&1; then
        apache2ctl graceful >/dev/null 2>&1 || say "Bitte Apache neu laden: systemctl reload apache2"
    else
        return 1
    fi
}

if [ "$MODE" = remove ]; then
    rm -f "$JAIL" "$LOCAL" "$F2B/filter.d/djs-crawler-trap.conf" "$F2B/filter.d/djs-page-flood.conf"
    reload_f2b
    rm -f "$BIN" "$SHARE/known-crawlers.json" "$CACHE" "$CRON"
    rmdir "$SHARE" "${CACHE%/*}" 2>/dev/null || true
    if [ -f "$APACHE" ]; then
        a2disconf -q djs-hidden-files >/dev/null 2>&1 || true
        rm -f "$APACHE"
        apache_reload || say "Bitte Apache pruefen: apache2ctl configtest"
    fi
    say "Entfernt. Sperren dieser Regeln sind aufgehoben."
    exit 0
fi

# ---------- Zugriffsprotokolle finden ----------

old_logs=""
old_allow=""
old_mode=observe
if [ -f "$LOCAL" ]; then
    old_logs=$(sed -n '/^djs_logpath/,/^[^ ]/p' "$LOCAL" | sed -n 's/^djs_logpath *= *//p; s/^  *//p')
    old_allow=$(sed -n 's/^djs_ignoreip *= *//p' "$LOCAL")
    grep -q '^djs_action *= *%(action_)s' "$LOCAL" && old_mode=arm
fi
[ -n "$MODE" ] || MODE=$old_mode

exists() { # gibt es zu diesem Muster eine Datei?
    for file in $1; do [ -f "$file" ] && return 0; done
    return 1
}
# Vorn steht, was die Besucher zuerst sehen: nginx vor Apache. Sonst zaehlte jeder Abruf doppelt oder,
# hinter einem Zwischenspeicher, nur ein Teil.
if [ -z "$LOGS" ]; then
    LOGS=$old_logs
fi
# ISPConfig und Plesk fuehren je Website ein eigenes Protokoll: nur das der Website nehmen, in der
# dieser Ordner liegt. Auf den anderen laufen oft Webmail oder Nextcloud, die im Hintergrund staendig
# nachfragen - ein Buero hinter einer Adresse waere dann gesperrt.
own_logs() {
    here=$(cd "$HERE" && pwd -P)
    for web in "$ROOT"/var/www/*/web "$ROOT"/var/www/vhosts/*/httpdocs; do
        [ -d "$web" ] || continue
        real=$(cd "$web" 2>/dev/null && pwd -P) || continue
        case "$here/" in "$real"/*) ;; *) continue ;; esac
        name=${web%/*}
        name=${name##*/}
        for pattern in \
            "$ROOT/var/log/ispconfig/httpd/$name/access.log" \
            "$ROOT/var/www/vhosts/system/$name/logs/proxy_access*log" \
            "$ROOT/var/www/vhosts/system/$name/logs/access*log"; do
            if exists "$pattern"; then printf '%s\n' "$pattern"; break; fi
        done
    done | sort -u
}
if [ -z "$LOGS" ]; then
    LOGS=$(own_logs)
    [ -z "$LOGS" ] || say "Protokoll dieser Website: $LOGS"
fi
if [ -z "$LOGS" ]; then
    best=0
    for group in \
        "$ROOT/var/www/vhosts/system/*/logs/proxy_access*log" \
        "$ROOT/var/log/nginx/*access*.log" \
        "$ROOT/var/log/ispconfig/httpd/*/access.log" \
        "$ROOT/var/log/apache2/*access*.log" \
        "$ROOT/var/log/apache2/*/*access*.log" \
        "$ROOT/var/log/httpd/*access*log" \
        "$ROOT/var/log/virtualmin/*access_log"; do
        exists "$group" || continue
        # shellcheck disable=SC2086 # das Muster soll sich hier entfalten
        lines=$(cat $group 2>/dev/null | wc -l)
        say "Gefunden: $group ($lines Zeilen)"
        if [ "$lines" -gt "$best" ]; then best=$lines; LOGS=$group; fi
    done
fi
[ -n "$LOGS" ] || stop "keine Zugriffsprotokolle gefunden, bitte mit --log angeben"
LOGS=$(printf '%s\n' "$LOGS" | sed '/^ *$/d')
printf '%s\n' "$LOGS" | while IFS= read -r pattern; do
    exists "$pattern" || { printf 'Abbruch: %s passt auf keine Datei\n' "$pattern" >&2; exit 1; }
done || exit 1

files=$(printf '%s\n' "$LOGS" | while IFS= read -r pattern; do
    for file in $pattern; do [ ! -f "$file" ] || printf '%s\n' "$file"; done
done | sort -u | wc -l)
if [ "$files" -gt 1 ]; then
    say "Achtung: Die Regeln lesen $files Protokolle. Sind darunter andere Websites mit Webmail, Nextcloud"
    say "oder aehnlichem, zaehlen auch deren Abrufe im Hintergrund. Nur eine Website: --log '/pfad/access.log'"
fi

# Steht vorn die Adresse des Besuchers? Hinter einem Proxy stuende dort immer dieselbe - die waere
# gesperrt, und mit ihr alle.
sample=$(printf '%s\n' "$LOGS" | while IFS= read -r pattern; do
    # shellcheck disable=SC2086
    cat $pattern 2>/dev/null | tail -n 2000
done | sed -n 's/^\([^ ]*:[0-9]* \)\{0,1\}\([0-9a-fA-F.:]*\) .*/\2/p')
total=$(printf '%s\n' "$sample" | sed '/^$/d' | wc -l)
top=$(printf '%s\n' "$sample" | sed '/^$/d' | sort | uniq -c | sort -rn | sed -n '1s/^ *//p')
if [ "$total" -ge 50 ]; then
    count=${top%% *}
    say "Protokolle: $total Zeilen geprueft, haeufigste Adresse ${top#* } mit $count"
    if [ $((count * 10)) -ge $((total * 9)) ]; then
        [ "$MODE" = observe ] || stop "fast alle Zeilen haben dieselbe Adresse. Steht dort ein Proxy statt des Besuchers? (README.md, Abschnitt \"Proxy\")"
        say "Achtung: Fast alle Zeilen haben dieselbe Adresse. Steht dort ein Proxy statt des Besuchers? Vor dem Scharfstellen klaeren (README.md, Abschnitt \"Proxy\")."
    fi
fi

# ---------- einrichten ----------

backup=$(mktemp -d)
trap 'rm -rf "$backup"' EXIT
for file in "$JAIL" "$LOCAL" "$F2B/filter.d/djs-crawler-trap.conf" "$F2B/filter.d/djs-page-flood.conf"; do
    [ ! -f "$file" ] || cp -p "$file" "$backup/"
done
restore() {
    for file in "$JAIL" "$LOCAL" "$F2B/filter.d/djs-crawler-trap.conf" "$F2B/filter.d/djs-page-flood.conf"; do
        name=${file##*/}
        if [ -f "$backup/$name" ]; then cp -p "$backup/$name" "$file"; else rm -f "$file"; fi
    done
}

mkdir -p "$F2B/jail.d" "${BIN%/*}" "$SHARE" "${CACHE%/*}"
cp "$HERE/djs-known-crawler" "$BIN"
chmod 755 "$BIN"
cp "$HERE/known-crawlers.json" "$SHARE/known-crawlers.json"
say "Adressen der Suchmaschinen:"
"$BIN" update --data "$SHARE/known-crawlers.json" --cache "$CACHE" || {
    [ -s "$CACHE" ] || [ "$MODE" = observe ] || stop "ohne die Adressen der Suchmaschinen wird nicht scharf gestellt"
    say "Die Listen fehlen noch. Spaeter nachholen: djs-known-crawler update"
}
if [ -d "${CRON%/*}" ]; then
    printf '#!/bin/sh\nexec /usr/local/sbin/djs-known-crawler update >/dev/null\n' >"$CRON"
    chmod 755 "$CRON"
fi

cp "$HERE/fail2ban/filter.d/djs-crawler-trap.conf" "$HERE/fail2ban/filter.d/djs-page-flood.conf" "$F2B/filter.d/"
cp "$HERE/fail2ban/jail.d/djs-wordpress.conf" "$JAIL"
# shellcheck disable=SC2086 # jede Adresse eine Zeile
allow=$(printf '%s\n' $old_allow $ALLOW | sort -u | tr '\n' ' ' | sed 's/ *$//')
{
    printf '# Eigene Werte. install.sh schreibt diese Datei neu und uebernimmt dabei, was hier steht.\n\n[DEFAULT]\n'
    if [ "$MODE" = arm ]; then printf 'djs_action = %%(action_)s\n'; else printf 'djs_action =\n'; fi
    printf 'djs_ignoreip = %s\n' "$allow"
    printf 'djs_logpath = %s\n' "$(printf '%s\n' "$LOGS" | sed '2,$s/^/  /')"
} >"$LOCAL"

if ! message=$(fail2ban-client -t 2>&1); then
    restore
    printf '%s\n' "$message" >&2
    stop "fail2ban lehnt die Regeln ab, der Zustand davor ist wiederhergestellt"
fi
reload_f2b

if fail2ban-client ping >/dev/null 2>&1; then
    for jail in $JAILS; do
        # Beim Scharfstellen von vorn zaehlen: fail2ban behaelt die Eintraege aus dem Zuschauen und haelt
        # sie fuer gesperrt, obwohl nie eine Sperre gesetzt wurde. Diese Adressen kaemen weiter durch,
        # bis der Eintrag ablaeuft - und die Wiederholungen von vorher verlaengerten die erste echte Sperre.
        if [ "$MODE" = arm ] && [ "$old_mode" = observe ]; then
            fail2ban-client reload --unban "$jail" >/dev/null || say "Bitte pruefen: fail2ban-client status $jail"
        fi
        # Ausnahmen gelten sonst erst fuer die naechste Sperre, nicht fuer eine laufende
        for address in $ALLOW; do
            fail2ban-client set "$jail" unbanip "$address" >/dev/null 2>&1 || true
        done
    done
fi

if [ -d "$ROOT/etc/apache2/conf-available" ] && command -v a2enconf >/dev/null 2>&1; then
    cp "$HERE/apache/djs-hidden-files.conf" "$APACHE"
    a2enconf -q djs-hidden-files >/dev/null 2>&1 || true
    if apache_reload; then
        say "Apache: Git-Ordner auf dem ganzen Server gesperrt"
    else
        a2disconf -q djs-hidden-files >/dev/null 2>&1 || true
        rm -f "$APACHE"
        say "Apache: Regel zurueckgenommen, apache2ctl configtest meldet einen Fehler"
    fi
fi

say ""
if [ "$MODE" = arm ]; then
    say "Scharf: Wer auffaellt, wird gesperrt (nur Web, nicht SSH)."
else
    say "Nur zuschauen: fail2ban fuehrt Buch und sperrt niemanden."
    say "In ein paar Tagen ansehen, wen es getroffen haette, dann: sudo sh install.sh --arm"
fi
say "Stand ansehen:   for j in $JAILS; do fail2ban-client status \$j; done"
say "Adresse freigeben: fail2ban-client unban ADRESSE"
say "Wer liest mit?    python3 $HERE/log-report.py"
