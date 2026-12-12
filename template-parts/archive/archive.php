<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : archive.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Archive (Kategorie, Schlagwort, Autor, Datum, Formate).
 *
 * $args: type  Abfrage-Variable der Archiv-Art ("cat", "tag_id", "author") - das Archiv zeigt dann
 *              nur Beitraege; ohne Angabe (Datum, Formate, Inhaltstypen) gilt die Hauptabfrage.
 */
defined("ABSPATH") || exit;

$archive_type = (string) ($args["type"] ?? "");
$archive_type = in_array($archive_type, ["cat", "tag_id", "author"], true) ? $archive_type : "";

get_template_parts(["template-parts/index/index", "banner"], true);

$query = djs_main_query();
if ($archive_type !== "") {
    // Kategorie/Schlagwort/Autor: nur Beitraege, keine fremden Post-Types im Archiv.
    $query = new WP_Query([
        "post_type"    => "post",
        "paged"        => max(1, (int) get_query_var("paged")),
        $archive_type  => get_query_var($archive_type),
    ]);
}

djs_layout_start(["class" => "archive" . ($archive_type === "" ? "" : " " . sanitize_html_class($archive_type))]);

if ($description = get_the_archive_description()) { ?>
    <div class="archive-intro surface-card entry-content"><?php echo wp_kses_post($description); ?></div>
<?php }

djs_blog_loop($query, ["context" => "archive"]);
djs_layout_end();

get_footer();
