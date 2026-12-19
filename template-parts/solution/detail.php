<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : detail.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Vorschau eines Eintrags im Ereignisprotokoll: Fehlercode, Titel, Meldung, Ursache, kurze Loesung und
 * der Weg zum ganzen Eintrag. $args: entry.
 */
defined("ABSPATH") || exit;

$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
$code = djs_solution_codes((string) $entry["code"])[0] ?? ""; ?>
<?php if ($code !== "") { ?><code class="solution-badge"><?php echo djs_solution_code_html($code); // maskiert ?></code><?php } ?>
<h2 class="solution-detail__title"><?php echo esc_html((string) $entry["title"]); ?></h2>
<?php if ($entry["message"] !== "") { ?><p class="solution-message"><?php echo djs_solution_html((string) $entry["message"]); ?></p><?php } ?>
<?php if ($entry["cause"] !== "") { ?><p><strong><?php esc_html_e("Cause:", "djs-wallstreet-pro"); ?></strong> <?php echo djs_solution_html((string) $entry["cause"]); ?></p><?php } ?>
<?php if ($entry["fix"] !== "") { ?><p><strong><?php esc_html_e("Solution:", "djs-wallstreet-pro"); ?></strong> <?php echo djs_solution_html((string) $entry["fix"]); ?></p><?php
} elseif ($entry["text"] !== "") { ?><p><?php echo esc_html((string) $entry["text"]); ?></p><?php } ?>
<p class="solution-detail__meta"><?php echo esc_html(djs_solution_meta_line($entry)); ?></p>
<p><a class="btn btn-primary btn-sm" href="<?php echo esc_url((string) $entry["url"]); ?>"><?php esc_html_e("Whole entry", "djs-wallstreet-pro"); ?></a></p>
