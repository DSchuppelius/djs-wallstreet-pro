<?php
/*
 * Created on   : Wed Dec 09 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : language-switcher.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Sprachumschalter in der Werkzeugleiste des Headers: Pop-over wie die Suche, je Sprache ein
 * Eintrag im Aufbau der Suchvorschlaege. Die Sprachen und die Adressen der aktuellen Ansicht
 * liefert das Plugin DJS-Wallstreet-Pro Multilingual (djs_ml_switcher); ohne das Plugin oder
 * mit nur einer Sprache steht hier nichts. Gibt es die Ansicht in einer Sprache nicht, fuehrt
 * der Eintrag zum Einstieg dieser Sprache und sagt das dazu.
 */

if (!function_exists("djs_ml_switcher")) {
    return;
}
$languages = array_filter(djs_ml_switcher(), static fn(array $language): bool => $language["url"] !== "");
if (count($languages) < 2) {
    return;
}
$title_id = wp_unique_id("site-lang-"); ?>
<details class="dropdown dropdown-end site-popover site-lang" data-popover>
    <summary class="btn btn-ghost btn-circle">
        <i class="fa-solid fa-globe" aria-hidden="true"></i>
        <span class="screen-reader-text"><?php esc_html_e("Language", "djs-wallstreet-pro"); ?></span>
    </summary>
    <div class="dropdown-content site-popover__panel site-popover__panel--lang">
        <p class="site-lang__title" id="<?php echo esc_attr($title_id); ?>"><?php esc_html_e("Language", "djs-wallstreet-pro"); ?></p>
        <ul class="site-lang__list" aria-labelledby="<?php echo esc_attr($title_id); ?>">
            <?php foreach ($languages as $language) { ?>
                <li>
                    <a class="site-lang__item" href="<?php echo esc_url($language["url"]); ?>" lang="<?php echo esc_attr($language["tag"]); ?>" hreflang="<?php echo esc_attr($language["code"]); ?>"<?php echo $language["current"] ? ' aria-current="true"' : ""; ?>>
                        <span class="site-lang__code" aria-hidden="true"><?php echo esc_html($language["code"]); ?></span>
                        <span class="site-lang__name"><?php echo esc_html($language["name"]); ?></span>
                        <?php if (!$language["available"]) { ?>
                            <span class="site-lang__meta" lang="<?php echo esc_attr(get_bloginfo("language")); ?>"><?php esc_html_e("This page is not translated - to the overview", "djs-wallstreet-pro"); ?></span>
                        <?php } ?>
                    </a>
                </li>
            <?php } ?>
        </ul>
    </div>
</details>
