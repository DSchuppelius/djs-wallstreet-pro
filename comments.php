<?php
/*
 * Created on   : Wed Jun 22 2022
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : comments.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 */
defined("ABSPATH") || exit;

$current_setup = DJS_Wallstreet_Pro_Theme_Setup::instance();

if (post_password_required()) { ?>
    <p class="nopassword surface-card">
        <?php esc_html_e("This post is password protected. Enter the password to view any comments.", "djs-wallstreet-pro"); ?>
    </p>
    <?php return;
}

if (!function_exists("wallstreet_comment")) {
    /**
     * Ausgabe eines einzelnen Kommentars (wp_list_comments-Callback, Name bleibt kompatibel).
     */
    function wallstreet_comment($comment, $args, $depth) {
        $author_url = get_comment_author_url($comment);
        $tag        = $args["style"] === "div" ? "div" : "li";
        $name       = trim((string) get_comment_author($comment));
        // Ohne eigenes Profilbild steht der Anfangsbuchstabe in einem Kreis, dessen Farbton aus dem
        // Namen folgt: Das Bild wird mit dem Standard "blank" (durchsichtig) angefragt und liegt darueber.
        $initial    = $name !== "" ? mb_strtoupper(mb_substr($name, 0, 1)) : "?";
        $hue        = abs(crc32(mb_strtolower($name))) % 360;
        $post       = get_post($comment->comment_post_ID);
        $is_author  = $post && (int) $comment->user_id > 0 && (int) $comment->user_id === (int) $post->post_author;
        $setup      = DJS_Wallstreet_Pro_Theme_Setup::instance(); ?>
        <<?php echo $tag; ?> id="comment-<?php comment_ID(); ?>" <?php comment_class(["comment-item", empty($args["has_children"]) ? "" : "parent"]); ?>>
            <article class="comment-card">
                <div class="comment-card__avatar" style="--avatar-hue: <?php echo (int) $hue; ?>" data-initial="<?php echo esc_attr($initial); ?>" aria-hidden="true">
                    <?php echo get_avatar($comment, 56, "blank", "", ["class" => "comment-img"]); ?>
                </div>
                <div class="comment-card__body">
                    <header class="comment-card__header">
                        <span class="comment-card__author">
                            <?php if ($author_url) { ?>
                                <a href="<?php echo esc_url($author_url); ?>" rel="nofollow ugc"><?php comment_author(); ?></a>
                            <?php } else {
                                comment_author();
                            } ?>
                            <?php if ($is_author) { ?>
                                <span class="comment-card__badge"><?php esc_html_e("Author", "djs-wallstreet-pro"); ?></span>
                            <?php } ?>
                        </span>
                        <?php /* Nur das Datum; die Uhrzeit steht im Tooltip */ ?>
                        <a class="comment-card__date" href="<?php echo esc_url(get_comment_link($comment)); ?>" title="<?php echo esc_attr(get_comment_date($setup->get("fulldatetimeformat"), $comment)); ?>">
                            <time datetime="<?php comment_time("c"); ?>"><?php echo esc_html(get_comment_date("", $comment)); ?></time>
                        </a>
                    </header>

                    <?php if ($comment->comment_approved == "0") { ?>
                        <p class="comment-awaiting-moderation badge badge-warning badge-soft"><?php esc_html_e("Your comment is awaiting moderation.", "djs-wallstreet-pro"); ?></p>
                    <?php } ?>

                    <div class="comment-content entry-content"><?php comment_text(); ?></div>

                    <?php // Ohne Antworten-/Bearbeiten-Link keine leere Fusszeile
                    $actions = comments_open() ? (string) get_comment_reply_link(array_merge($args, [
                        "reply_text" => '<span class="material-icons" aria-hidden="true">reply</span>' . esc_html__("Reply", "djs-wallstreet-pro"),
                        "depth"      => $depth,
                        "max_depth"  => $args["max_depth"],
                    ]), $comment) : "";
                    if (current_user_can("edit_comment", $comment->comment_ID)) {
                        $actions .= '<span class="edit-link"><a class="comment-edit-link" href="' . esc_url((string) get_edit_comment_link($comment)) . '">' . esc_html__("Edit", "djs-wallstreet-pro") . "</a></span>";
                    }
                    if ($actions !== "") { ?>
                        <footer class="comment-card__actions"><?php echo $actions; ?></footer>
                    <?php } ?>
                </div>
            </article>
        <?php
        // Das schliessende </li> setzt wp_list_comments() selbst (end-callback).
    }
}

// Nichts zu zeigen (keine Kommentare, Kommentare geschlossen): keine leere Huelle ausgeben - sie
// erzeugte in der Spalte einen doppelten Abstand vor dem naechsten Block (Fuellflaeche)
$closed_note = !comments_open() && get_comments_number() && post_type_supports(get_post_type(), "comments");
if (!have_comments() && !comments_open()) {
    return;
} ?>

<section id="comments" class="comments-area">
    <?php if (have_comments()) { ?>
        <div class="comment-section surface-card">
            <div class="comments-head">
                <h2 class="comments-title comment-title">
                    <span class="material-icons" aria-hidden="true">forum</span>
                    <?php comments_number(esc_html__("No comments so far", "djs-wallstreet-pro"), esc_html__("1 comment so far", "djs-wallstreet-pro"), esc_html__("% comments so far", "djs-wallstreet-pro")); ?>
                </h2>
                <?php if (comments_open()) { ?>
                    <a class="btn btn-primary btn-sm comments-head__write" href="#respond"><?php esc_html_e("Write a comment", "djs-wallstreet-pro"); ?><span class="material-icons" aria-hidden="true">edit</span></a>
                <?php } ?>
            </div>
            <ol class="comment-list">
                <?php wp_list_comments(["callback" => "wallstreet_comment", "style" => "ol", "avatar_size" => 56]); ?>
            </ol>

            <?php the_comments_pagination([
                "prev_text" => esc_html__("← Older Comments", "djs-wallstreet-pro"),
                "next_text" => esc_html__("Newer Comments →", "djs-wallstreet-pro"),
                "class"     => "comment-pagination",
            ]); ?>
            <?php if ($closed_note) { /* dezenter Hinweis am Ende der Liste statt einer eigenen Flaeche */ ?>
                <p class="comments-closed"><span class="material-icons" aria-hidden="true">lock</span><?php esc_html_e("Comments are closed.", "djs-wallstreet-pro"); ?></p>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (comments_open()) {
        $before = (string) $current_setup->get("before_comment");
        $after  = (string) $current_setup->get("after_comment");
        $req    = get_option("require_name_email");

        $fields = [
            "author" => '<p class="comment-form-author form-field"><label for="author">' . esc_html__("Name", "djs-wallstreet-pro") . ($req ? " *" : "") . '</label><input id="author" name="author" type="text" autocomplete="name" value="' . esc_attr(wp_get_current_commenter()["comment_author"]) . '"' . ($req ? " required" : "") . "></p>",
            "email"  => '<p class="comment-form-email form-field"><label for="email">' . esc_html__("Email", "djs-wallstreet-pro") . ($req ? " *" : "") . '</label><input id="email" name="email" type="email" autocomplete="email" value="' . esc_attr(wp_get_current_commenter()["comment_author_email"]) . '"' . ($req ? " required" : "") . "></p>",
            "url"    => '<p class="comment-form-url form-field"><label for="url">' . esc_html__("Website", "djs-wallstreet-pro") . '</label><input id="url" name="url" type="url" autocomplete="url" value="' . esc_attr(wp_get_current_commenter()["comment_author_url"]) . '"></p>',
        ];

        // Das Formular gibt WordPress aus - als Werkzeug fuer Agenten wird es danach ausgewiesen
        ob_start();
        comment_form([
            "class_container"      => "comment-respond comment-form-section surface-card",
            "fields"               => apply_filters("comment_form_default_fields", $fields),
            "comment_field"        => '<p class="comment-form-comment form-field form-field--full"><label for="comment">' . esc_html__("Leave your message", "djs-wallstreet-pro") . ' *</label><textarea id="comment" name="comment" rows="6" required></textarea></p>',
            "title_reply"          => '<span class="material-icons" aria-hidden="true">rate_review</span>' . esc_html__("Leave a Reply", "djs-wallstreet-pro"),
            /* translators: %s: comment author */
            "title_reply_to"       => '<span class="material-icons" aria-hidden="true">reply</span>' . esc_html__("Leave a Reply to %s", "djs-wallstreet-pro"),
            "title_reply_before"   => '<h2 id="reply-title" class="comment-reply-title comment-title">',
            "title_reply_after"    => "</h2>",
            "comment_notes_before" => $before === "" ? "" : '<p class="comment-notes"><strong>' . esc_html__("Please Note:", "djs-wallstreet-pro") . "</strong> " . wp_kses_post($before) . "</p>",
            "comment_notes_after"  => $after === "" ? "" : '<p class="comment-notes">' . wp_kses_post($after) . "</p>",
            "class_submit"         => "btn btn-primary submit",
            "id_submit"            => "blogdetail_btn",
            "label_submit"         => esc_html__("Send comment", "djs-wallstreet-pro"),
            "submit_button"        => '<button name="%1$s" type="submit" id="%2$s" class="%3$s">%4$s</button>',
        ]);
        // (vorher bekommt die Zustimmung des GDPR Framework ihr Label, form_names.php)
        echo djs_agent_form_html(djs_gdpr_terms_label((string) ob_get_clean()), "comment"); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    } ?>
</section>
