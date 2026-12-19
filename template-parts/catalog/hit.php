<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : hit.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Eintrag eines Verzeichnisses als Zeile (Listen, Suche, "Mehr zu ..."). Die Inhaltstypen fuellen sie:
 * template-parts/solution/hit.php, template-parts/guide/hit.php. solutions.js baut seine Treffer genauso auf.
 * $args: url, title, icon (Name in Material Icons), badge, text und extra (HTML, schon maskiert), meta;
 * tag (li, article), heading (h2, h3, "" = keine Ueberschrift), class, data (Attribute [name => wert]).
 */
defined("ABSPATH") || exit;

$args    = (array) ($args ?? []);
$tag     = ($args["tag"] ?? "li") === "article" ? "article" : "li";
$heading = in_array($args["heading"] ?? "h3", ["h2", "h3"], true) ? (string) ($args["heading"] ?? "h3") : "p";
$data    = "";
foreach ((array) ($args["data"] ?? []) as $name => $value) {
    $data .= " " . esc_attr($name) . '="' . esc_attr($value) . '"';
} ?>
<<?php echo $tag; ?> class="<?php echo esc_attr(trim("catalog-hit " . (string) ($args["class"] ?? ""))); ?>"<?php echo $data; // oben maskiert ?>>
    <span class="catalog-hit__icon material-icons" aria-hidden="true"><?php echo esc_html((string) $args["icon"]); ?></span>
    <div class="catalog-hit__body">
        <?php echo (string) ($args["badge"] ?? ""); // maskiert ?>
        <<?php echo $heading; ?> class="catalog-hit__title"><a href="<?php echo esc_url((string) $args["url"]); ?>"><?php echo esc_html((string) $args["title"]); ?></a></<?php echo $heading; ?>>
        <?php if (($args["text"] ?? "") !== "") { ?><p class="catalog-hit__text"><?php echo $args["text"]; // maskiert ?></p><?php } ?>
        <?php echo (string) ($args["extra"] ?? ""); // maskiert ?>
        <p class="catalog-hit__meta"><?php echo esc_html((string) $args["meta"]); ?></p>
    </div>
    <span class="catalog-hit__go material-icons" aria-hidden="true">arrow_forward</span>
</<?php echo $tag; ?>>
