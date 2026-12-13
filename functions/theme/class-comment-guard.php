<?php
/*
 * Created on   : Sun Dec 13 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : class-comment-guard.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Spamschutz fuer Kommentare, ohne WordPress pruefbar (tests/comment-guard.test.php). Zwei Pruefungen,
 * beide ohne Captcha, ohne Cookie und ohne fremden Dienst:
 *   - Lockfeld: fuer Menschen unsichtbar; wer es ausfuellt, ist ein Programm
 *   - Schluessel: ein verstecktes Feld, das erst ein Skript im Browser fuellt, sobald jemand das
 *     Formular benutzt. Programme, die wp-comments-post.php direkt ansprechen, haben ihn nicht.
 * Der Schluessel haengt nur an Beitrag und Website, nicht an der Zeit - die Seite darf also aus
 * dem Seiten-Cache kommen, so alt sie will.
 */
defined("ABSPATH") || exit;

final class DJS_Comment_Guard {
    /** Name des Lockfelds. Klingt nach einem gewoehnlichen Feld, damit Programme es ausfuellen. */
    public const TRAP_FIELD = "comment_note";

    /** Name des Felds mit dem Schluessel. */
    public const KEY_FIELD = "djs_comment_key";

    public const PASSED = "";
    public const TRAP = "trap";
    public const KEY = "key";

    /**
     * Urteil ueber einen abgeschickten Kommentar: PASSED, oder woran er scheitert.
     *
     * @param array<string, mixed> $fields die abgeschickten Felder (ohne Slashes)
     * @param string $expected der Schluessel, den das Formular dieses Beitrags traegt
     */
    public static function verdict(array $fields, string $expected): string {
        $trap = $fields[self::TRAP_FIELD] ?? "";
        if (!is_string($trap) || trim($trap) !== "") {
            return self::TRAP;
        }
        $key = $fields[self::KEY_FIELD] ?? "";
        if ($expected === "" || !is_string($key) || !hash_equals($expected, $key)) {
            return self::KEY;
        }
        return self::PASSED;
    }

    /**
     * Das Skript, das den Schluessel eintraegt: beim ersten Benutzen des Formulars (Fokus, Eingabe,
     * Zeiger) und spaetestens beim Absenden. Es steht direkt hinter dem Feld und braucht sonst nichts.
     */
    public static function script(): string {
        return "(function(){var s=document.currentScript,f=s&&s.previousElementSibling;"
            . "if(!f||f.name!=='" . self::KEY_FIELD . "'||!f.form)return;"
            . "var k=f.getAttribute('data-key'),e=['focusin','input','pointerdown','submit'],"
            . "h=function(){f.value=k;e.forEach(function(n){f.form.removeEventListener(n,h,true);});};"
            . "e.forEach(function(n){f.form.addEventListener(n,h,true);});})();";
    }
}
