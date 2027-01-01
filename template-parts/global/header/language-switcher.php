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
 *
 * Am Symbol steht das Kuerzel der aktuellen Sprache (DE, EN) als kleine Marke in Themefarbe,
 * wie im Sprachumschalter des workDiary.
 */
defined("ABSPATH") || exit;

if (!function_exists("djs_ml_switcher")) {
    return;
}
$languages = array_filter(djs_ml_switcher(), static fn(array $language): bool => $language["url"] !== "");
if (count($languages) < 2) {
    return;
}
$current_code = "";
foreach ($languages as $language) {
    if ($language["current"]) {
        $current_code = (string) $language["code"];
        break;
    }
}
?>
<details class="dropdown dropdown-end site-popover site-lang" data-popover>
    <summary class="btn btn-ghost btn-circle" title="<?php esc_attr_e("Language", "djs-wallstreet-pro"); ?>">
        <span class="site-lang__icon">
            <i class="fa-solid fa-globe" aria-hidden="true"></i>
            <?php if ($current_code !== "") { ?>
                <span class="site-lang__badge" aria-hidden="true"><?php echo esc_html($current_code); ?></span>
            <?php } ?>
        </span>
        <span class="screen-reader-text"><?php esc_html_e("Language", "djs-wallstreet-pro"); ?></span>
    </summary>
    <div class="dropdown-content site-popover__panel site-popover__panel--lang">
        <ul class="site-lang__list" aria-label="<?php esc_attr_e("Language", "djs-wallstreet-pro"); ?>">
            <?php foreach ($languages as $language) { ?>
                <li>
                    <a class="site-lang__item" title="<?php echo esc_attr($language["name"]); ?>" href="<?php echo esc_url($language["url"]); ?>" lang="<?php echo esc_attr($language["tag"]); ?>" hreflang="<?php echo esc_attr($language["code"]); ?>"<?php echo $language["current"] ? ' aria-current="true"' : ""; ?>>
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
