<?php
/*
 * Created on   : Sat Dec 19 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : single.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Ein Eintrag aus "Fehler und Loesungen" (zwischen get_header und get_footer): links Fehlercode,
 * Meldung, kurze Loesung, Ursache, Schritte und "Worauf achten?" (djs_solution_content), rechts die
 * Eckdaten, passende Tools und der Weg zur Hilfe. Darunter weitere Eintraege zum selben System.
 * Autor und Veroeffentlichungsdatum stehen nicht da: Bei einer Loesung zaehlt ihr Stand.
 */
defined("ABSPATH") || exit;

get_template_part("template-parts/index/index", "banner");

djs_layout_start(["sidebar" => "none", "class" => "page-full-width solution-page"]);

while (have_posts()) {
    the_post();

    $post_id = (int) get_the_ID();
    $post    = get_post($post_id);
    $locked  = post_password_required($post_id);
    $path    = djs_tools_area_path($post_id, SOLUTION_TAXONOMY);
    $system  = $path ? (string) end($path)["name"] : "";
    $codes   = $locked ? [] : djs_solution_codes(djs_solution_get($post_id, "code"));
    $origin  = $locked ? ["kind" => ""] : djs_solution_origin($post_id);
    $tools   = $locked ? [] : djs_solution_tools($post_id);
    $help    = djs_solution_help();
    $related = djs_solutions_related($post_id, 5);

    // Eckdaten: Bezeichnung => HTML (maskiert)
    $facts = [];
    if ($path) {
        $facts[__("System", "djs-wallstreet-pro")] = '<a href="' . esc_url(djs_solution_box((string) $path[0]["slug"])["url"]) . '">' . esc_html($system) . "</a>";
    }
    if (!$locked && ($service = djs_solution_get($post_id, "service")) !== "") {
        $facts[__("Service", "djs-wallstreet-pro")] = esc_html($service);
    }
    if ($codes) {
        $facts[_n("Error code", "Error codes", count($codes), "djs-wallstreet-pro")] = implode("<br>", array_map(static fn(string $code): string => "<code>" . djs_solution_code_html($code) . "</code>", $codes));
    }
    $facts[_x("As of", "date of the last check", "djs-wallstreet-pro")] = esc_html(djs_solution_date(djs_solution_checked($post), true));
    if ($origin["kind"] !== "") {
        $source = $origin["kind"] === "source" && $origin["name"] !== ""
            ? ": " . ($origin["url"] !== "" ? '<a href="' . esc_url($origin["url"]) . '" rel="noopener">' . esc_html($origin["name"]) . "</a>" : esc_html($origin["name"]))
            : "";
        $facts[__("Origin", "djs-wallstreet-pro")] = esc_html($origin["label"]) . $source;
    } ?>

    <div class="solution">
        <article id="post-<?php the_ID(); ?>" <?php post_class("entry entry--page surface-card solution__main"); ?>>
            <div class="entry__body">
                <?php if ($codes) { /* Den Titel nennt das Banner; hier beginnt der Eintrag gleich mit Code und Meldung */ ?>
                    <p class="solution__code"><span class="screen-reader-text"><?php esc_html_e("Error code", "djs-wallstreet-pro"); ?>: </span><code class="solution-badge"><?php echo djs_solution_code_html($codes[0]); // maskiert ?></code></p>
                <?php } ?>
                <div class="entry-content solution__body"><?php djs_solution_content($post_id); ?></div>
                <?php wp_link_pages([
                    "before" => '<nav class="page-links" aria-label="' . esc_attr__("Page", "djs-wallstreet-pro") . '"><span>' . esc_html__("Page", "djs-wallstreet-pro") . ":</span>",
                    "after"  => "</nav>",
                ]); ?>
            </div>
        </article>

        <div class="solution__side">
            <?php if (has_post_thumbnail() && !$locked) { ?>
                <figure class="solution-box solution-box--media surface-card"><?php the_post_thumbnail("medium_large", ["sizes" => "(min-width: 62rem) 20rem, 100vw"]); ?></figure>
            <?php } ?>
            <section class="solution-box surface-card" aria-label="<?php esc_attr_e("At a glance", "djs-wallstreet-pro"); ?>">
                <dl class="solution-facts">
                    <?php foreach ($facts as $label => $value) { ?>
                        <div><dt><?php echo esc_html($label); ?></dt><dd><?php echo $value; // oben maskiert ?></dd></div>
                    <?php } ?>
                </dl>
            </section>
            <?php if ($tools) { ?>
                <section class="solution-box surface-card" aria-labelledby="solution-tools-title">
                    <h2 class="solution-box__title" id="solution-tools-title"><?php esc_html_e("Matching tools", "djs-wallstreet-pro"); ?></h2>
                    <ul class="solution-box__list">
                        <?php foreach ($tools as $tool) { ?>
                            <li><a href="<?php echo esc_url((string) $tool["url"]); ?>"><?php echo esc_html((string) $tool["title"]); ?></a></li>
                        <?php } ?>
                    </ul>
                </section>
            <?php }
            if ($help) { ?>
                <section class="solution-box surface-card" aria-labelledby="solution-help-title">
                    <h2 class="solution-box__title" id="solution-help-title"><?php esc_html_e("Still not working?", "djs-wallstreet-pro"); ?></h2>
                    <?php if ($help["text"] !== "") { ?><p><?php echo esc_html($help["text"]); ?></p><?php } ?>
                    <p><a class="btn btn-primary btn-sm solution-help-btn" href="<?php echo esc_url($help["url"]); ?>"><?php esc_html_e("Ask for help", "djs-wallstreet-pro"); ?></a></p>
                </section>
            <?php }
            get_template_part("template-parts/content/filler"); ?>
        </div>
    </div>

    <?php if ($related && $path) {
        $title = (string) $path[0]["name"]; ?>
        <section class="tool-related surface-card" aria-labelledby="solution-related-title">
            <h2 class="tool-related__title" id="solution-related-title"><?php
                /* translators: %s: name of a system, e.g. "Windows" */
                echo esc_html(sprintf(__("More on %s", "djs-wallstreet-pro"), $title)); ?></h2>
            <ul class="solution-hits__list">
                <?php foreach ($related as $entry) {
                    get_template_part("template-parts/solution/hit", null, ["entry" => $entry]);
                } ?>
            </ul>
            <?php /* translators: %s: name of a system, e.g. "Windows" */
            the_show_all(djs_solution_box((string) $path[0]["slug"])["url"], sprintf(__("All in %s", "djs-wallstreet-pro"), $title), false, "project"); ?>
        </section>
    <?php }

    // Spenden-Abschnitt (Customizer: Globale Optionen > Unterstuetzung)
    echo djs_support_box("solution");

    comments_template("", true);
}

djs_layout_end();
