# Schutz auf dem Server

Regeln fuer fail2ban, die zum Theme DJS-Wallstreet-Pro gehoeren. Das Theme sagt Programmen, was sie duerfen; die Regeln hier sperren die, die sich nicht daran halten. Auf der Ebene des Servers, weil Seiten aus einem Zwischenspeicher WordPress gar nicht erreichen.

## Was gesperrt wird

| Jail                | Ausloeser                                                          | Sperre                                     |
| ------------------- | ------------------------------------------------------------------ | ------------------------------------------ |
| `djs-crawler-trap`  | dreimal in 10 Minuten dem unsichtbaren Link nach `/djs-index/` gefolgt | 1 Tag, bei Wiederholung bis 4 Wochen       |
| `djs-page-flood`    | 90 Seiten in 1 Minute                                              | 10 Minuten, bei Wiederholung bis 1 Woche   |
| `djs-page-harvest`  | 900 Seiten in 1 Stunde                                             | 1 Stunde, bei Wiederholung bis 1 Woche     |

- Gezaehlt werden nur Seiten: keine Bilder, Schriften und Skripte, keine Verwaltung, keine REST-Schnittstelle, keine Weiterleitungen, keine versteckten Dateien wie `/.env`.
- Gesperrt werden nur die Ports 80 und 443. SSH bleibt offen, niemand schliesst sich aus.
- Suchmaschinen und KI-Suchen, die sich an die robots.txt halten, sind ausgenommen - nach den Adressen, die ihre Betreiber veroeffentlichen, nicht nach dem Namen. Den kann jeder schreiben. Die Listen stehen in `known-crawlers.json` und werden woechentlich geladen. Ausgenommen ist auch Jetpack, dessen Sicherung die Website mit Tausenden Abrufen nacheinander liest.
- Zaehlen und Sperren gelten je Adresse. Ein Programm mit Tausenden Adressen haelt das nicht auf.

## Einrichten

Voraussetzung: root auf dem Server, fail2ban (`apt install fail2ban`), Apache oder nginx mit Protokollen im Format `combined`.

1. Einrichten. Das Skript sucht die Zugriffsprotokolle und schaut zunaechst nur zu:

    ```sh
    cd /pfad/zu/wp-content/themes/<theme>/server
    sudo sh install.sh --allow "${SSH_CLIENT%% *}"
    ```

    `--allow` nimmt eine Adresse von allen Sperren aus, hier die, von der aus die SSH-Sitzung kommt. Findet es die Protokolle nicht: `--log '/pfad/*access.log'`. Unter ISPConfig und Plesk nimmt es nur das Protokoll der Website, in der dieser Ordner liegt; weitere kommen mit `--log` dazu (mehrfach moeglich). Websites mit Webmail, Nextcloud oder aehnlichem gehoeren nicht dazu: Die fragen im Hintergrund staendig nach, und ein ganzes Buero hinter einer Adresse waere gesperrt.

2. Nach drei bis sieben Tagen nachsehen, wen es getroffen haette. Der Link der Falle steht erst zwei Tage nach der Aktualisierung des Themes in den Seiten:

    ```sh
    for j in djs-crawler-trap djs-page-flood djs-page-harvest; do sudo fail2ban-client status $j; done
    ```

    Entscheidend ist "Banned IP list". "Currently failed" ist nur die Zahl der Adressen, die gerade gezaehlt werden, also jeder, der in dieser Zeit eine Seite aufgerufen hat; "Total failed" sind die Seiten dazu.

    Steht unter "Banned" eine Adresse, die bleiben soll: `sudo sh install.sh --allow <Adresse>`. Das hebt auch eine laufende Sperre auf.

3. Scharf stellen:

    ```sh
    sudo sh install.sh --arm
    ```

    Die Zaehlung beginnt dabei von vorn: Was beim Zuschauen aufgefallen ist, wird erst gesperrt, wenn es noch einmal auffaellt.

Eine Sperre aufheben: `sudo fail2ban-client unban <Adresse>`. Wieder nur zuschauen: `--observe`. Alles entfernen: `--remove`.

Nach einer Aktualisierung des Themes, die diesen Ordner aendert, `install.sh` noch einmal starten. Pfade, Ausnahmen und der Zustand (scharf oder nicht) bleiben erhalten.

## Wer liest mit?

```sh
sudo python3 log-report.py
```

Die Auswertung der letzten 24 Stunden teilt die Abrufe ein: gepruefte Suchmaschinen, Programme, die sich so nennen, Browser - und solche, die sich als Browser ausgeben, aber nie ein Stylesheet oder Bild laden. Letztere sind meist Programme, die ihre Abrufe auf viele Adressen verteilen; die Jails sehen sie nicht. Am Ende steht, wen die Bremse in dieser Zeit gesperrt haette - so laesst sich vor dem Scharfstellen pruefen, ob ein Dienst darunter ist, der weiterlaufen soll (Sicherung, Ueberwachung). Der Bericht nennt Netze statt einzelner Adressen und liest nur. Kurzer Zeitraum: `--hours 1`.

## Schaerfer oder milder

Eigene Werte gehoeren in eine Datei, die das Skript nicht anfasst, z. B. `/etc/fail2ban/jail.d/zz-eigene.local`:

```ini
[djs-page-flood]
maxretry = 150
```

Danach `sudo fail2ban-client reload`. Zum Ausprobieren an einem vorhandenen Protokoll: `fail2ban-regex /var/log/apache2/access.log djs-page-flood`.

## Proxy

Steht vor dem Webserver ein Proxy oder ein CDN, enthaelt das Protokoll dessen Adresse statt der des Besuchers. Dann waeren mit einer Sperre alle ausgesperrt; das Skript erkennt das und stellt nicht scharf. Apache schreibt mit `mod_remoteip` die richtige Adresse, nginx mit `real_ip_header`. Bei einem CDN hilft eine Sperre auf dem eigenen Server nicht, dort gehoeren die Regeln ins CDN.

## Git-Ordner

Liegt das Theme als Git-Arbeitskopie auf dem Server, liefert Apache ohne Sperre auch `.git/config` und den ganzen Verlauf aus. Die `.htaccess` im Theme und in den djs-Plugins verhindert das je Ordner, `apache/djs-hidden-files.conf` auf dem ganzen Server. Die Regel greift nur, wo es den Ordner wirklich gibt; alle anderen Abrufe von `/.git` beantwortet weiterhin die Website; `install.sh` richtet sie mit ein, wenn es Apache nach Art von Debian findet.

nginx liest keine `.htaccess`. Dort in den `server`-Block:

```nginx
location ~ /\.git { return 404; }
location ~ ^/wp-content/themes/[^/]+/(\.venv|node_modules|server|tests|tools|vendor)/ { return 404; }
```

## Datenschutz

fail2ban wertet die Zugriffsprotokolle aus, die der Webserver ohnehin schreibt, und merkt sich auffaellige Adressen, solange die Sperre laeuft, danach noch `dbpurgeage` (Vorgabe: ein Tag). Das Theme speichert keine Adressen. In die Datenschutzerklaerung gehoert ein Satz dazu, etwa bei den Server-Protokollen: Abwehr automatisierter Massenabrufe, Art. 6 Abs. 1 Buchst. f DSGVO.
