<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : hit.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Eintrag als Zeile: Fehlercode, Titel, kurze Loesung, System und Stand. Steht in der Ansicht eines
 * Systems, unter einem Eintrag ("Mehr zu ...") und zwischen Beitraegen in der Suche. solutions.js baut
 * seine Treffer genauso auf (renderHit). $args: entry (Eintrag aus djs_solutions_catalog), tag (li,
 * article), heading (h2, h3, "" = keine Ueberschrift), class.
 */
defined("ABSPATH") || exit;

$entry = $args["entry"] ?? null;
if (!is_array($entry)) {
    return;
}
djs_solution_stylesheet();
$tag     = ($args["tag"] ?? "li") === "article" ? "article" : "li";
$heading = in_array($args["heading"] ?? "h3", ["h2", "h3"], true) ? (string) ($args["heading"] ?? "h3") : "p";
$code    = djs_solution_codes((string) $entry["code"])[0] ?? "";
$text    = $entry["fix"] !== "" ? djs_solution_html((string) $entry["fix"]) : esc_html((string) $entry["text"]);
$class   = trim("solution-hit " . (string) ($args["class"] ?? "")); ?>
<<?php echo $tag; ?> class="<?php echo esc_attr($class); ?>">
    <span class="solution-hit__icon material-icons" aria-hidden="true"><?php echo esc_html(djs_solution_icon($entry)); ?></span>
    <div class="solution-hit__body">
        <?php if ($code !== "") { ?><code class="solution-badge"><?php echo djs_solution_code_html($code); // maskiert ?></code><?php } ?>
        <<?php echo $heading; ?> class="solution-hit__title"><a href="<?php echo esc_url((string) $entry["url"]); ?>"><?php echo esc_html((string) $entry["title"]); ?></a></<?php echo $heading; ?>>
        <?php if ($text !== "") { ?><p class="solution-hit__text"><?php echo $text; // maskiert von djs_solution_html() bzw. esc_html() ?></p><?php } ?>
        <p class="solution-hit__meta"><?php echo esc_html(djs_solution_meta_line($entry)); ?></p>
    </div>
    <span class="solution-hit__go material-icons" aria-hidden="true">arrow_forward</span>
</<?php echo $tag; ?>>
