<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : social-media.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Aufruf: get_template_part("template-parts/global/social-media", null, ["context" => "footer"]);
 * Kontexte: head, footer, about.
 * "collapse" => true: Die Symbole koennen hinter einen Knopf einklappen, wenn sie nicht in ihre
 * Zeile passen (Topbar, assets/js/header-fit.js). Davor steht dann der Knopf als Pop-over
 * (<details data-popover>, schliesst wie die anderen per Klick daneben und Escape), und jedes
 * Symbol traegt seinen Namen, den das Pop-over neben dem Symbol zeigt.
 */
defined("ABSPATH") || exit;

$current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();
$context       = (string) ($args["context"] ?? "");
$context       = sanitize_html_class($context);
$collapse      = !empty($args["collapse"]);

$links = [];
foreach (djs_wallstreet_social_networks() as $network) {
    $url = djs_wallstreet_social_url($network);
    if ($url == "") {
        continue;
    }
    $links[] = [$network, $url];
}

if (!$links) {
    return;
} ?>

<?php if ($collapse) { ?>
    <details class="site-popover social-links__more" data-popover>
        <summary title="<?php esc_attr_e("Social networks", "djs-wallstreet-pro"); ?>">
            <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
            <span class="screen-reader-text"><?php esc_html_e("Social networks", "djs-wallstreet-pro"); ?></span>
        </summary>
    </details>
<?php } ?>

<ul class="social-links<?php echo $context ? " social-links--" . $context . " " . $context . "-contact-social" : " contact-social"; ?>">
    <?php foreach ($links as [$network, $url]) {
        $new_tab = (bool) $current_setup->get($network["tab"]);
        $rel     = empty($network["rel"]) ? [] : explode(" ", $network["rel"]);
        if ($new_tab) {
            $rel[] = "noopener";
        } ?>
        <li>
            <a class="social-links__link" href="<?php echo esc_url($url); ?>" <?php blank_target($new_tab); ?>
                <?php echo $rel ? ' rel="' . esc_attr(implode(" ", array_unique($rel))) . '"' : ""; ?>
                aria-label="<?php echo esc_attr($network["label"]); ?>" title="<?php echo esc_attr($network["label"]); ?>">
                <i class="<?php echo esc_attr($network["icon"]); ?>" aria-hidden="true"></i>
                <?php if ($collapse) { ?>
                    <span class="social-links__name" aria-hidden="true"><?php echo esc_html($network["label"]); ?></span>
                <?php } ?>
            </a>
        </li>
    <?php } ?>
</ul>
