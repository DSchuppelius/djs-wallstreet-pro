<?php
/*
 * Created on   : Mon Dec 07 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : svg.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * SVG-Uploads. Eine SVG-Datei ist ein Dokument, kein Bild: Direkt aus /uploads aufgerufen, fuehrt
 * der Browser enthaltenes Skript unter der Origin der Website aus. Darum wird jede SVG-Datei beim
 * Hochladen bereinigt - uebrig bleibt nur, was auf einer Positivliste steht (Elemente, Attribute,
 * Verweise nur innerhalb der Datei). Laesst sich eine Datei nicht sicher lesen, wird der Upload
 * abgelehnt. Ist das Plugin "Safe SVG" aktiv, uebernimmt es die Bereinigung und dieser Teil
 * haelt sich zurueck.
 *
 * Nicht jeder Weg ins Upload-Verzeichnis laesst die Datei vorher aendern: wp_upload_bits() (XML-RPC
 * wp.uploadFile, Importe) schreibt die Daten so, wie sie kommen. Dort wird eine SVG-Datei nur
 * angenommen, wenn die Bereinigung nichts Sicherheitsrelevantes entfernen muesste - sonst abgewiesen.
 *
 * SVG ist auf allen Seiten eines Netzwerks erlaubt, unabhaengig von der Netzwerkeinstellung
 * "Erlaubte Dateitypen" (siehe upload_mimes unten).
 *
 * Filter: djs_svg_upload_enabled (bool), djs_svg_allowed_elements, djs_svg_allowed_attributes,
 *         djs_svg_metadata_namespaces, djs_svg_max_bytes.
 */
defined("ABSPATH") || exit;

/** Bereinigt ein anderes Plugin SVG-Uploads? (Safe SVG) */
function djs_svg_foreign_sanitizer(): bool {
    return class_exists('SafeSvg\\safe_svg') || class_exists("safe_svg") || function_exists("safe_svg_filter_svg_upload");
}

function djs_svg_upload_enabled(): bool {
    return (bool) apply_filters("djs_svg_upload_enabled", class_exists("DOMDocument"));
}

/** @return array<string, true> */
function djs_svg_allowed_elements(): array {
    static $list = null;
    return $list ??= array_fill_keys((array) apply_filters("djs_svg_allowed_elements", [
        "svg", "g", "defs", "symbol", "use", "title", "desc", "metadata", "switch", "a",
        "path", "rect", "circle", "ellipse", "line", "polyline", "polygon", "image",
        "text", "tspan", "textPath",
        "linearGradient", "radialGradient", "stop", "pattern", "clipPath", "mask", "marker", "filter", "style",
        "feBlend", "feColorMatrix", "feComponentTransfer", "feComposite", "feConvolveMatrix", "feDiffuseLighting",
        "feDisplacementMap", "feDistantLight", "feDropShadow", "feFlood", "feFuncA", "feFuncB", "feFuncG", "feFuncR",
        "feGaussianBlur", "feMerge", "feMergeNode", "feMorphology", "feOffset", "fePointLight",
        "feSpecularLighting", "feSpotLight", "feTile", "feTurbulence",
        "animate", "animateTransform", "animateMotion", "mpath", "set",
    ]), true);
}

/** @return array<string, true> Attributnamen ohne Namensraum */
function djs_svg_allowed_attributes(): array {
    static $list = null;
    return $list ??= array_fill_keys((array) apply_filters("djs_svg_allowed_attributes", [
        // Kern
        "id", "class", "style", "lang", "tabindex", "role", "version", "baseProfile", "xmlns", "space",
        "width", "height", "x", "y", "x1", "y1", "x2", "y2", "cx", "cy", "r", "rx", "ry", "dx", "dy", "d", "points",
        "viewBox", "preserveAspectRatio", "transform", "href", "target", "rel", "media", "type", "systemLanguage",
        // Darstellung
        "fill", "fill-opacity", "fill-rule", "stroke", "stroke-width", "stroke-opacity", "stroke-linecap",
        "stroke-linejoin", "stroke-miterlimit", "stroke-dasharray", "stroke-dashoffset", "opacity", "color",
        "display", "visibility", "overflow", "clip", "clip-path", "clip-rule", "mask", "filter", "marker-start",
        "marker-mid", "marker-end", "paint-order", "vector-effect", "shape-rendering", "image-rendering",
        "text-rendering", "color-interpolation", "color-interpolation-filters", "mix-blend-mode", "isolation",
        "pointer-events", "cursor", "transform-origin", "transform-box",
        // Text
        "font-family", "font-size", "font-size-adjust", "font-stretch", "font-style", "font-variant", "font-weight",
        "letter-spacing", "word-spacing", "text-anchor", "text-decoration", "dominant-baseline", "alignment-baseline",
        "baseline-shift", "writing-mode", "direction", "unicode-bidi", "rotate", "textLength", "lengthAdjust",
        "startOffset", "method", "spacing", "side",
        // Verlaeufe, Muster, Masken, Marker
        "gradientUnits", "gradientTransform", "spreadMethod", "fx", "fy", "fr", "offset", "stop-color", "stop-opacity",
        "patternUnits", "patternContentUnits", "patternTransform", "clipPathUnits", "maskUnits", "maskContentUnits",
        "markerUnits", "markerWidth", "markerHeight", "refX", "refY", "orient", "pathLength",
        // Filter
        "filterUnits", "primitiveUnits", "in", "in2", "result", "mode", "values", "operator", "k1", "k2", "k3", "k4",
        "stdDeviation", "edgeMode", "kernelMatrix", "kernelUnitLength", "order", "divisor", "bias", "targetX", "targetY",
        "preserveAlpha", "surfaceScale", "diffuseConstant", "specularConstant", "specularExponent", "lighting-color",
        "flood-color", "flood-opacity", "azimuth", "elevation", "z", "pointsAtX", "pointsAtY", "pointsAtZ",
        "limitingConeAngle", "scale", "xChannelSelector", "yChannelSelector", "radius", "baseFrequency", "numOctaves",
        "seed", "stitchTiles", "tableValues", "slope", "intercept", "amplitude", "exponent",
        // Animation (attributeName wird gesondert geprueft)
        "attributeName", "attributeType", "from", "to", "by", "begin", "dur", "end", "min", "max", "restart",
        "repeatCount", "repeatDur", "calcMode", "keyTimes", "keySplines", "keyPoints", "additive", "accumulate", "path",
    ]), true);
}

/**
 * Namensraeume, in denen Zeichenprogramme ihre Daten ablegen (Inkscape, Sodipodi, RDF/Dublin Core,
 * Creative Commons, Adobe, Sketch, Serif). Der Browser zeigt diese Elemente nicht an und fuehrt
 * nichts aus - werden sie entfernt, ist das keine Bereinigung aus Sicherheitsgruenden.
 *
 * @return string[] Anfaenge der Namensraum-Adressen
 */
function djs_svg_metadata_namespaces(): array {
    static $list = null;
    return $list ??= (array) apply_filters("djs_svg_metadata_namespaces", [
        "http://www.inkscape.org/namespaces/inkscape",
        "http://sodipodi.sourceforge.net/DTD/sodipodi-0.dtd",
        "http://www.w3.org/1999/02/22-rdf-syntax-ns#",
        "http://purl.org/dc/",
        "http://creativecommons.org/ns#",
        "http://web.resource.org/cc/",
        "http://ns.adobe.com/",
        "adobe:ns:meta/",
        "http://www.bohemiancoding.com/sketch/ns",
        "http://www.serif.com/",
    ]);
}

/**
 * Nur Daten eines Zeichenprogramms? Gilt fuer ein Element in einem dieser Namensraeume, wenn auch
 * darunter nur solche Elemente (und Text) stehen.
 */
function djs_svg_is_metadata(DOMElement $el): bool {
    $is_meta = static function (string $ns): bool {
        foreach (djs_svg_metadata_namespaces() as $prefix) {
            if ($prefix !== "" && strncmp($ns, $prefix, strlen($prefix)) === 0) {
                return true;
            }
        }
        return false;
    };
    if (!$is_meta((string) $el->namespaceURI)) {
        return false;
    }
    foreach ($el->getElementsByTagName("*") as $child) {
        if (!$is_meta((string) $child->namespaceURI)) {
            return false;
        }
    }
    return true;
}

/**
 * Ist ein Wert frei von Verweisen nach aussen und von Skript? url() darf nur auf eine Kennung
 * in derselben Datei zeigen. Maskierungen (\6a...) gelten als Versuch, das zu umgehen.
 */
function djs_svg_value_is_safe(string $value): bool {
    $plain = preg_replace('~/\*.*?\*/~s', "", $value);
    $plain = strtolower((string) preg_replace('~[\x00-\x20]+~', "", html_entity_decode((string) $plain, ENT_QUOTES | ENT_HTML5, "UTF-8")));
    if (strpos($plain, "\\") !== false) {
        return false;
    }
    foreach (["javascript:", "vbscript:", "data:text", "data:application", "expression(", "@import", "behavior:", "-moz-binding", "<script", "&#"] as $bad) {
        if (strpos($plain, $bad) !== false) {
            return false;
        }
    }
    if (preg_match_all('~url\(([^)]*)\)?~', $plain, $m)) {
        foreach ($m[1] as $target) {
            if (!preg_match('~^["\']?#[\w:.\-]+["\']?$~', $target)) {
                return false;
            }
        }
    }
    return strpos($plain, "image-set(") === false && strpos($plain, "src(") === false;
}

/** Verweis (href): nur in die Datei selbst, an <image> ein eingebettetes Rasterbild, an <a> eine Webadresse. */
function djs_svg_href_is_safe(string $element, string $value): bool {
    $value = trim((string) preg_replace('~[\x00-\x20]+~', "", $value));
    if (preg_match('~^#[\w:.\-]+$~', $value)) {
        return true;
    }
    if ($element === "image") {
        return (bool) preg_match('~^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=]+$~', $value);
    }
    if ($element === "a") {
        return (bool) preg_match('~^(https?://|mailto:)[^\s"\'<>\\\\]+$~i', $value);
    }
    return false;
}

/**
 * SVG bereinigen.
 *
 * $removed nennt danach, was aus Sicherheitsgruenden entfernt wurde (Skript, Ereignisse, Verweise
 * nach aussen, unbekannte SVG- oder HTML-Elemente, Verarbeitungsanweisungen). Nicht darin stehen
 * Kommentare, die Dokumenttyp-Angabe, Daten von Zeichenprogrammen und unbekannte Attribute ohne
 * gefaehrlichen Inhalt - deren Wegfall aendert an der Sicherheit nichts.
 *
 * @param string[]|null $removed
 * @param-out string[] $removed
 * @return string|WP_Error bereinigtes SVG oder der Grund, warum die Datei nicht angenommen wird
 */
function djs_svg_sanitize(string $svg, ?array &$removed = null) {
    $removed = [];
    if (!class_exists("DOMDocument")) {
        return new WP_Error("djs_svg", __("SVG files cannot be checked on this server (PHP extension dom is missing).", "djs-wallstreet-pro"));
    }
    if (strncmp($svg, "\x1f\x8b", 2) === 0) {
        return new WP_Error("djs_svg", __("Compressed SVG files (svgz) are not accepted.", "djs-wallstreet-pro"));
    }
    if (strlen($svg) > (int) apply_filters("djs_svg_max_bytes", 5 * MB_IN_BYTES)) {
        return new WP_Error("djs_svg", __("The SVG file is too large.", "djs-wallstreet-pro"));
    }
    if (strpos($svg, "\0") !== false) {
        return new WP_Error("djs_svg", __("The SVG file must be encoded in UTF-8.", "djs-wallstreet-pro"));
    }
    // BOM weg; nur UTF-8 (andere Kodierungen liest der Browser anders als diese Pruefung)
    $svg = preg_replace('~^\xEF\xBB\xBF~', "", $svg);
    if (!mb_check_encoding($svg, "UTF-8") || preg_match('~<\?xml[^>]*encoding=["\'](?!utf-8)~i', substr($svg, 0, 200))) {
        return new WP_Error("djs_svg", __("The SVG file must be encoded in UTF-8.", "djs-wallstreet-pro"));
    }
    // Entitaeten koennen Inhalte nachtraeglich einsetzen (und Dateien des Servers lesen): nicht annehmen.
    // Die Dokumenttyp-Angabe selbst ist harmlos und wird entfernt.
    if (stripos($svg, "<!ENTITY") !== false) {
        return new WP_Error("djs_svg", __("The SVG file contains entity declarations and is not accepted.", "djs-wallstreet-pro"));
    }
    $svg = preg_replace('~<!DOCTYPE[^>\[]*(\[[^\]]*\])?[^>]*>~i', "", (string) $svg);

    $doc = new DOMDocument();
    $doc->preserveWhiteSpace = true;
    $before = libxml_use_internal_errors(true);
    $loaded = $doc->loadXML((string) $svg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($before);
    $root = $loaded ? $doc->documentElement : null;
    if (!$root || $root->localName !== "svg" || $root->namespaceURI !== "http://www.w3.org/2000/svg" || $doc->doctype) {
        return new WP_Error("djs_svg", __("The file is not a valid SVG image.", "djs-wallstreet-pro"));
    }

    $elements = djs_svg_allowed_elements();
    $attributes = djs_svg_allowed_attributes();
    $svg_ns = "http://www.w3.org/2000/svg";
    $xlink_ns = "http://www.w3.org/1999/xlink";
    $xml_ns = "http://www.w3.org/XML/1998/namespace";

    // Alles ausserhalb des Wurzelelements (Verarbeitungsanweisungen wie xml-stylesheet) entfernen
    foreach (iterator_to_array($doc->childNodes) as $node) {
        if ($node !== $root) {
            if ($node instanceof DOMProcessingInstruction) {
                $removed[] = "<?" . $node->target . "?>";
            }
            $doc->removeChild($node);
        }
    }

    $stack = [$root];
    while ($stack) {
        /** @var DOMElement $el */
        $el = array_pop($stack);
        $name = $el->localName;

        foreach (iterator_to_array($el->attributes) as $attr) {
            $ns = (string) $attr->namespaceURI;
            $local = $attr->localName;
            $value = $attr->value;
            $keep = false;
            if ($ns === "" || $ns === $svg_ns) {
                $keep = stripos($local, "on") !== 0 && (isset($attributes[$local]) || preg_match('~^(data|aria)-[a-z0-9\-]+$~', $local));
            } elseif ($ns === $xlink_ns) {
                $keep = $local === "href";
            } elseif ($ns === $xml_ns) {
                $keep = $local === "space" || $local === "lang";
            }
            if ($keep && $local === "href") {
                $keep = djs_svg_href_is_safe($name, $value);
            } elseif ($keep && $local === "attributeName") {
                // Animationen duerfen weder Verweise noch Ereignisse setzen
                $keep = !preg_match('~href|^on~i', trim($value));
            } elseif ($keep) {
                $keep = djs_svg_value_is_safe($value);
            }
            if ($keep && in_array($local, ["from", "to", "by", "values"], true) && preg_match('~script:|data:~i', preg_replace('~\s+~', "", $value))) {
                $keep = false;
            }
            if (!$keep) {
                // Sicherheitsrelevant ist ein Attribut ohne Namensraum (bzw. SVG/xlink/XHTML), das ein Ereignis
                // oder einen Verweis traegt, oder dessen Wert nicht sicher ist. Ein nur unbekanntes
                // Attribut (enable-background ...) und Attribute fremder Namensraeume (inkscape:...,
                // xml:base) fuehren nichts aus.
                if (in_array($ns, ["", $svg_ns, $xlink_ns, "http://www.w3.org/1999/xhtml"], true)
                    && (stripos($local, "on") === 0 || isset($attributes[$local]) || in_array(strtolower($local), ["href", "src", "action", "formaction", "base"], true) || !djs_svg_value_is_safe($value))) {
                    $removed[] = "<$name " . ($ns === $xlink_ns ? "xlink:" : "") . "$local>";
                }
                $el->removeAttributeNode($attr);
            }
        }
        // Animation ohne (erlaubtes) Ziel wuerde ein beliebiges Attribut treffen
        if (in_array($name, ["animate", "set"], true) && !$el->hasAttribute("attributeName")) {
            $el->parentNode->removeChild($el);
            continue;
        }
        if ($name === "a") {
            // nie im selben Fensterkontext mit Zugriff auf die oeffnende Seite
            if ($el->hasAttribute("target")) {
                $el->setAttribute("rel", "noopener noreferrer");
            }
        }

        foreach (iterator_to_array($el->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if ($child->namespaceURI !== $svg_ns || !isset($elements[$child->localName])) {
                    if (!djs_svg_is_metadata($child)) {
                        $removed[] = "<" . $child->nodeName . ">";
                    }
                    $el->removeChild($child);
                } elseif ($child->localName === "style") {
                    $type = strtolower(trim($child->getAttribute("type")));
                    if (($type !== "" && $type !== "text/css") || !djs_svg_value_is_safe($child->textContent) || strpos($child->textContent, "<") !== false) {
                        $removed[] = "<style>";
                        $el->removeChild($child);
                    } else {
                        $stack[] = $child;
                    }
                } else {
                    $stack[] = $child;
                }
            } elseif ($child instanceof DOMProcessingInstruction || $child instanceof DOMEntityReference || $child instanceof DOMDocumentType) {
                $removed[] = $child instanceof DOMProcessingInstruction ? "<?" . $child->target . "?>" : "<!" . $child->nodeName . ">";
                $el->removeChild($child);
            } elseif ($child instanceof DOMComment) {
                $el->removeChild($child);
            }
        }
    }

    $out = $doc->saveXML($root);
    if (!is_string($out) || $out === "") {
        return new WP_Error("djs_svg", __("The file is not a valid SVG image.", "djs-wallstreet-pro"));
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $out . "\n";
}

/**
 * SVG-Daten fuer wp_upload_bits(): annehmen, wenn die Bereinigung nichts Sicherheitsrelevantes
 * entfernen muesste, sonst mit Begruendung abweisen.
 *
 * @param array|string $upload ['name' => ..., 'bits' => ..., 'time' => ...] oder bereits eine Fehlermeldung
 * @return array|string
 */
function djs_svg_upload_bits($upload) {
    if (!is_array($upload) || !preg_match('~\.svgz?$~i', (string) ($upload["name"] ?? ""))) {
        return $upload;
    }
    if (preg_match('~\.svgz$~i', (string) $upload["name"])) {
        return __("Compressed SVG files (svgz) are not accepted.", "djs-wallstreet-pro");
    }
    $removed = [];
    $clean = djs_svg_sanitize((string) ($upload["bits"] ?? ""), $removed);
    if (is_wp_error($clean)) {
        return $clean->get_error_message();
    }
    if ($removed) {
        return sprintf(
            /* translators: %s: list of removed SVG parts, e.g. "<script>, <svg onload>" */
            __("The SVG file contains parts that are not allowed (%s) and was not accepted. Upload it through the media library, which cleans it.", "djs-wallstreet-pro"),
            implode(", ", array_slice(array_unique($removed), 0, 5))
        );
    }
    return $upload;
}

/** Ist das eine SVG-Datei (nach Name oder gemeldetem Typ)? */
function djs_svg_is_svg_upload(array $file): bool {
    return (bool) preg_match('~\.svgz?$~i', (string) ($file["name"] ?? "")) || stripos((string) ($file["type"] ?? ""), "image/svg") === 0;
}

if (djs_svg_upload_enabled()) {
    // Im Multisite kuerzt WordPress die Liste mit check_upload_mimes auf die Netzwerkeinstellung
    // "Erlaubte Dateitypen". Dieser Filter laeuft danach und erlaubt SVG trotzdem auf allen Seiten des
    // Netzwerks - bewusst (Entscheidung vom 2026-12-11): Jede SVG-Datei wird ohnehin bereinigt bzw. auf
    // dem Weg ueber wp_upload_bits() geprueft. Eine Seite ohne SVG: Filter djs_svg_upload_enabled = false.
    add_filter("upload_mimes", static function ($types) {
        $types["svg"] = "image/svg+xml";
        return $types;
    });

    // WordPress prueft den tatsaechlichen Inhalt: Ohne XML-Kopf meldet der Server fuer SVG je nach
    // Version "image/svg", "text/html" oder "text/plain" und der Upload scheitert an sich selbst.
    add_filter("wp_check_filetype_and_ext", static function ($data, $file, $filename, $mimes) {
        if (empty($data["type"]) && preg_match('~\.svg$~i', (string) $filename) && isset(get_allowed_mime_types()["svg"])) {
            $head = (string) @file_get_contents($file, false, null, 0, 4096);
            if (stripos($head, "<svg") !== false) {
                $data["ext"] = "svg";
                $data["type"] = "image/svg+xml";
            }
        }
        return $data;
    }, 10, 4);

    if (!djs_svg_foreign_sanitizer()) {
        $djs_svg_prefilter = static function ($file) {
            if (!is_array($file) || !empty($file["error"]) || !djs_svg_is_svg_upload($file)) {
                return $file;
            }
            if (preg_match('~\.svgz$~i', (string) $file["name"])) {
                $file["error"] = __("Compressed SVG files (svgz) are not accepted.", "djs-wallstreet-pro");
                return $file;
            }
            $raw = @file_get_contents($file["tmp_name"]);
            $clean = $raw === false ? new WP_Error("djs_svg", __("The file is not a valid SVG image.", "djs-wallstreet-pro")) : djs_svg_sanitize($raw);
            if (is_wp_error($clean)) {
                $file["error"] = $clean->get_error_message();
            } elseif (@file_put_contents($file["tmp_name"], $clean) === false) {
                $file["error"] = __("The SVG file could not be cleaned and was not accepted.", "djs-wallstreet-pro");
            } else {
                $file["size"] = strlen($clean);
            }
            return $file;
        };
        add_filter("wp_handle_upload_prefilter", $djs_svg_prefilter);
        add_filter("wp_handle_sideload_prefilter", $djs_svg_prefilter);
    }

    // wp_upload_bits() (XML-RPC wp.uploadFile/metaWeblog.newMediaObject, Importe) schreibt die Daten
    // unveraendert - der Filter kann sie nur abweisen. Gilt auch, wenn "Safe SVG" aktiv ist: Hier wird
    // nichts veraendert, eine zweite Pruefung schadet also nicht.
    add_filter("wp_upload_bits", "djs_svg_upload_bits");

    // Breite und Hoehe aus der Datei (width/height, sonst viewBox): WordPress kennt sie bei SVG
    // nicht - Bildbloecke und die Mediathek braeuchten sonst geratene Masse.
    add_filter("wp_generate_attachment_metadata", static function ($metadata, $attachment_id) {
        if (get_post_mime_type($attachment_id) !== "image/svg+xml" || !empty($metadata["width"])) {
            return $metadata;
        }
        $file = get_attached_file($attachment_id);
        $head = $file ? (string) @file_get_contents($file, false, null, 0, 8192) : "";
        if (!preg_match('~<svg\b[^>]*>~is', $head, $tag)) {
            return $metadata;
        }
        $num = static function (string $name) use ($tag): float {
            return preg_match('~\s' . $name . '=["\']\s*([0-9.]+)(px)?\s*["\']~i', $tag[0], $m) ? (float) $m[1] : 0.0;
        };
        $w = $num("width");
        $h = $num("height");
        if ((!$w || !$h) && preg_match('~\sviewBox=["\']\s*[-0-9.]+[\s,]+[-0-9.]+[\s,]+([0-9.]+)[\s,]+([0-9.]+)~i', $tag[0], $vb)) {
            $w = (float) $vb[1];
            $h = (float) $vb[2];
        }
        if ($w > 0 && $h > 0) {
            $metadata = is_array($metadata) ? $metadata : [];
            $metadata["width"] = (int) round($w);
            $metadata["height"] = (int) round($h);
            $metadata["file"] = $metadata["file"] ?? _wp_relative_upload_path($file);
        }
        return $metadata;
    }, 10, 2);
}
