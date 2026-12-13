<?php
/*
 * Created on   : Fri Nov 27 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : index-content.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Freier Inhaltsabschnitt der Startseite: gibt den Inhalt der im Customizer
 * gewaehlten Seite aus (Homepage-Einstellungen: "Seite fuer den Inhaltsabschnitt") - fuer Text
 * ueber das Unternehmen oder die Person, mit allem, was der Editor kann.
 * Aufbau wie die anderen Abschnitte: der Seitentitel als Abschnittsueberschrift (Filter
 * djs_home_content_heading, false = ohne), darunter der Inhalt in einer Karte wie auf der Seite selbst.
 * Steht in der Seite ein "Weiterlesen"-Block (<!--more-->), zeigt die Startseite nur den Teil davor
 * und darunter den Knopf zur ganzen Seite.
 */
defined("ABSPATH") || exit;

$current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
$page_id = absint($current_setup->get("home_content_page"));
if (!$page_id) {
    return;
}

// Uebersetzung der Seite verwenden, falls WPML/Polylang aktiv ist
$page_id = (int) apply_filters("wpml_object_id", $page_id, "page", true);

$content_page = get_post($page_id);
if (!$content_page || $content_page->post_type !== "page" || $content_page->post_status !== "publish") {
    return;
}

// Seite als aktuellen Beitrag setzen, damit Bloecke, Shortcodes und der Passwortschutz wie auf der Seite selbst arbeiten.
// the_content() liest den aktuellen Beitrag aus der globalen Variable von WordPress - einen anderen Weg gibt es nicht.
global $post;
$post = $content_page;
setup_postdata($post); ?>

<section class="section content-section site-wrap" id="home-content-<?php echo (int) $page_id; ?>">
    <?php if (apply_filters("djs_home_content_heading", true, $content_page)) {
        djs_section_heading(esc_html(get_the_title($content_page)), "");
    } ?>
    <article class="entry entry--page surface-card">
        <div class="entry__body">
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        </div>
    </article>
</section>

<?php wp_reset_postdata();
