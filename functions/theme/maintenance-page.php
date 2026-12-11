<?php
/*
 * DJS Wallstreet Pro - Wartungsseite (maintenance drop-in)
 * djs-maintenance-version: 2
 *
 * WordPress zeigt waehrend Aktualisierungen diese Datei, wenn sie als wp-content/maintenance.php
 * liegt - sonst nur eine Zeile Text ohne Gestaltung. Das Theme legt sie dort ab
 * (functions/theme/maintenance.php). Zu diesem Zeitpunkt sind weder Datenbank noch Theme oder
 * Plugins geladen: Die Seite kommt deshalb ohne jede WordPress-Funktion und ohne fremde Dateien aus.
 */
defined("ABSPATH") || exit;

$djs_lang = stripos((string) ($_SERVER["HTTP_ACCEPT_LANGUAGE"] ?? "de"), "de") === 0 ? "de" : "en";
$djs_host = preg_replace('~[^a-z0-9.\-]~i', "", (string) ($_SERVER["HTTP_HOST"] ?? ""));
$djs_text = $djs_lang === "de"
    ? ["Wartung", "Gleich wieder da", "Diese Website wird gerade aktualisiert. Das dauert meist nur einen Moment – die Seite lädt sich von selbst neu.", "Jetzt neu laden"]
    : ["Maintenance", "Back in a moment", "This website is being updated. This usually takes only a moment – the page reloads by itself.", "Reload now"];

if (!headers_sent()) {
    header(($_SERVER["SERVER_PROTOCOL"] ?? "HTTP/1.1") . " 503 Service Unavailable", true, 503);
    header("Content-Type: text/html; charset=utf-8");
    header("Retry-After: 120");
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("X-Robots-Tag: noindex");
}
?><!DOCTYPE html>
<html lang="<?php echo $djs_lang; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta http-equiv="refresh" content="30">
<title><?php echo $djs_text[0] . ($djs_host !== "" ? " – " . $djs_host : ""); ?></title>
<style>
*{box-sizing:border-box}
html{color-scheme:dark}
body{margin:0;min-height:100vh;min-height:100svh;display:grid;place-items:center;padding:1.5rem;font:400 1.0625rem/1.6 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#e8ebf0;
background:radial-gradient(90rem 50rem at 15% -10%,rgb(51 153 255/.28),transparent 60%),radial-gradient(70rem 40rem at 110% 110%,rgb(0 78 159/.35),transparent 60%),#14171c}
main{width:min(100%,34rem);padding:2.25rem 2rem 2rem;border:1px solid rgb(255 255 255/.14);border-radius:1.25rem;background:rgb(255 255 255/.06);box-shadow:0 1.5rem 4rem rgb(0 0 0/.45),inset 0 1px 0 rgb(255 255 255/.08);-webkit-backdrop-filter:blur(12px) saturate(125%);backdrop-filter:blur(12px) saturate(125%);text-align:center}
.icon{width:4.25rem;height:4.25rem;margin:0 auto 1rem;border-radius:50%;display:grid;place-items:center;background:rgb(51 153 255/.16);border:1px solid rgb(51 153 255/.45)}
.icon svg{width:2.25rem;height:2.25rem;animation:turn 6s linear infinite;transform-origin:50% 50%}
.kicker{margin:0;font-size:.8125rem;letter-spacing:.14em;text-transform:uppercase;color:#6ab4ff}
h1{margin:.25rem 0 .75rem;font-size:clamp(1.6rem,1.2rem + 2vw,2.2rem);font-weight:600;line-height:1.2;color:#fff}
p{margin:0}
.host{margin-top:1.25rem;font-size:.875rem;opacity:.6}
a{display:inline-block;margin-top:1.5rem;padding:.7rem 1.4rem;border-radius:.6rem;background:#39f;color:#fff;font-weight:600;text-decoration:none}
a:hover,a:focus-visible{background:#5aabff}
a:focus-visible{outline:2px solid #fff;outline-offset:2px}
@keyframes turn{to{transform:rotate(360deg)}}
@media (prefers-reduced-motion:reduce){.icon svg{animation:none}}
</style>
</head>
<body>
<main>
    <div class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="#6ab4ff" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3.2"/><path d="M12 2.8v2.4M12 18.8v2.4M2.8 12h2.4M18.8 12h2.4M5.5 5.5l1.7 1.7M16.8 16.8l1.7 1.7M5.5 18.5l1.7-1.7M16.8 7.2l1.7-1.7"/></svg></div>
    <p class="kicker"><?php echo $djs_text[0]; ?></p>
    <h1><?php echo $djs_text[1]; ?></h1>
    <p><?php echo $djs_text[2]; ?></p>
    <a href=""><?php echo $djs_text[3]; ?></a>
    <?php if ($djs_host !== "") { ?><p class="host"><?php echo $djs_host; ?></p><?php } ?>
</main>
</body>
</html>
