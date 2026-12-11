<?php
/*
 * Created on   : Fri Dec 11 2026
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : svg.test.php
 * License      : GNU General Public License v3 or later
 * License Uri  : http://www.gnu.org/licenses/gpl.html
 *
 * Tests fuer die SVG-Bereinigung (functions/theme/svg.php), ohne WordPress: php tests/svg.test.php
 * Jeder Fall wird zweimal geprueft:
 *   - Upload ueber die Mediathek (Prefilter): die bereinigte Datei enthaelt nichts Ausfuehrbares mehr.
 *   - wp_upload_bits() (XML-RPC, Importe): harmlose Dateien gehen durch, alles, was die Bereinigung
 *     aus Sicherheitsgruenden aendern muesste, wird abgewiesen.
 */
PHP_SAPI === "cli" || exit;

define("ABSPATH", __DIR__ . "/");
define("MB_IN_BYTES", 1048576);
function apply_filters(string $name, $value) { return $value; }
function add_filter(...$args): bool { return true; }
function __(string $text): string { return $text; }
class WP_Error {
    private string $message;
    public function __construct(string $code, string $message) { $this->message = $message; }
    public function get_error_message(): string { return $this->message; }
}
function is_wp_error($thing): bool { return $thing instanceof WP_Error; }

require dirname(__DIR__) . "/functions/theme/svg.php";

$failed = 0;
$passed = 0;
function check(string $name, bool $ok, string $detail = ""): void {
    global $failed, $passed;
    if ($ok) {
        $passed++;
        return;
    }
    $failed++;
    echo "FEHLER: $name" . ($detail !== "" ? "\n  $detail" : "") . "\n";
}

/** Ausfuehrbares in bereinigtem SVG: Skript, fremde Inhalte, Ereignis-Attribute, Verweise nach aussen */
function dangerous(string $svg): string {
    $doc = new DOMDocument();
    if (!@$doc->loadXML($svg, LIBXML_NONET)) {
        return "nicht lesbar";
    }
    foreach ($doc->getElementsByTagName("*") as $el) {
        if (in_array(strtolower($el->localName), ["script", "foreignobject", "iframe", "object", "embed"], true)) {
            return "<" . $el->localName . ">";
        }
        foreach ($el->attributes as $attr) {
            if (stripos($attr->localName, "on") === 0) {
                return $el->localName . "@" . $attr->localName;
            }
            if ($attr->localName === "href" && !preg_match('~^(#|https?://|mailto:|data:image/(png|jpe?g|gif|webp);base64,)~i', trim($attr->value))) {
                return $el->localName . "@href=" . $attr->value;
            }
        }
    }
    return "";
}

$cases = [
    'onload' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><rect onload="alert(1)" width="1"/></svg>', 'reject'],
    'script' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><script>alert(1)</script></svg>', 'reject'],
    'a_js' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a href="javascript:alert(1)"><text>x</text></a></svg>', 'reject'],
    'a_xlink_js' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a xlink:href="javascript:alert(1)"><text>x</text></a></svg>', 'reject'],
    'set_href' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a id="l" href="https://x.example/"><text>x</text><set attributeName="href" to="javascript:alert(1)"/></a></svg>', 'reject'],
    'animate_values' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a href="https://x.example/"><animate attributeName="href" values="javascript:alert(1)"/><text>x</text></a></svg>', 'reject'],
    'foreign' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><foreignObject><body xmlns="http://www.w3.org/1999/xhtml"><img src="x" onerror="alert(1)"/></body></foreignObject></svg>', 'reject'],
    'use_ext' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><use href="https://evil.example/x.svg#a"/></svg>', 'reject'],
    'use_data' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><use href="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=#a"/></svg>', 'reject'],
    'style_import' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><style>@import url(https://evil.example/x.css);</style></svg>', 'reject'],
    'cdata_text' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><text><![CDATA[</text><img src=x onerror=alert(1)>]]></text></svg>', 'accept'],
    'title_cdata' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><title><![CDATA[<img src=x onerror=alert(1)>]]></title></svg>', 'accept'],
    'xml_stylesheet' => ['<?xml-stylesheet type="text/xsl" href="https://evil.example/x.xsl"?><svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"></svg>', 'reject'],
    'xhtml_ns_attr' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><rect xmlns:h="http://www.w3.org/1999/xhtml" h:onclick="alert(1)"/></svg>', 'reject'],
    'svg_ns_attr' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:s="http://www.w3.org/2000/svg"><rect s:onclick="alert(1)"/></svg>', 'reject'],
    'animate_attrname_space' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a href="https://x.example/"><set attributeName=" xlink:href " to="javascript:alert(1)"/></a></svg>', 'reject'],
    'image_svgdata' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><image href="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4="/></svg>', 'reject'],
    'filter_feimage' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><filter><feImage href="https://evil.example/x"/></filter></svg>', 'reject'],
    'entity' => ['<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x "y">]><svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><text>&x;</text></svg>', 'error'],
    'doctype_ext' => ['<?xml version="1.0"?><!DOCTYPE svg SYSTEM "file:///etc/passwd"><svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><text>a</text></svg>', 'accept'],
    'utf7' => ['<?xml version="1.0" encoding="UTF-7"?><svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"></svg>', 'error'],
    'ns_prefix_root' => ['<s:svg xmlns:s="http://www.w3.org/2000/svg"><s:script>alert(1)</s:script><s:rect onclick="alert(1)"/></s:svg>', 'reject'],
    'default_ns_switch' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><g xmlns="http://www.w3.org/1999/xhtml"><script>alert(1)</script></g></svg>', 'reject'],
    'style_attr_url' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><rect style="fill:url(https://evil.example/a)"/></svg>', 'reject'],
    'href_on_a_spaces' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a href=" java	script:alert(1)"><text>x</text></a></svg>', 'reject'],
    'mailto' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><a href="mailto:x@example.com"><text>x</text></a></svg>', 'accept'],
    'discard' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><discard begin="0s"/></svg>', 'reject'],
    'handler_attr' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><animate attributeName="onbegin" to="alert(1)"/><animate onbegin="alert(1)" attributeName="x"/></svg>', 'reject'],
    'set_to_on' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><set attributeName="onmouseover" to="alert(1)"/></svg>', 'reject'],
    'inkscape' => ['<?xml version="1.0" encoding="UTF-8" standalone="no"?>
<!-- Created with Inkscape (http://www.inkscape.org/) -->
<svg width="210mm" height="297mm" viewBox="0 0 210 297" version="1.1" id="svg5" inkscape:version="1.2.2 (b0a8486541, 2022-12-01)" sodipodi:docname="logo.svg" xmlns:inkscape="http://www.inkscape.org/namespaces/inkscape" xmlns:sodipodi="http://sodipodi.sourceforge.net/DTD/sodipodi-0.dtd" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg" xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:cc="http://creativecommons.org/ns#" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <sodipodi:namedview id="namedview7" pagecolor="#ffffff" bordercolor="#666666" inkscape:zoom="0.7" inkscape:current-layer="layer1"><inkscape:grid type="xygrid" id="grid1"/></sodipodi:namedview>
  <defs id="defs2"><linearGradient inkscape:collect="always" id="lg1"><stop style="stop-color:#000000;stop-opacity:1;" offset="0" id="stop1"/></linearGradient></defs>
  <metadata><rdf:RDF><cc:Work rdf:about=""><dc:format>image/svg+xml</dc:format><dc:type rdf:resource="http://purl.org/dc/dcmitype/StillImage"/></cc:Work></rdf:RDF></metadata>
  <g inkscape:label="Ebene 1" inkscape:groupmode="layer" id="layer1">
    <rect style="fill:url(#lg1);stroke:none" id="rect1" width="50" height="40" x="10" y="10" sodipodi:nodetypes="cccc"/>
    <text xml:space="preserve" style="font-size:10px;font-family:sans-serif" x="12" y="30" id="text1"><tspan sodipodi:role="line" id="tspan1" x="12" y="30">Hallo</tspan></text>
  </g>
</svg>
', 'accept'],
    'illustrator' => ['<?xml version="1.0" encoding="utf-8"?>
<!-- Generator: Adobe Illustrator 27.0.0, SVG Export Plug-In . SVG Version: 6.00 Build 0)  -->
<svg version="1.1" id="Ebene_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
	 viewBox="0 0 100 100" style="enable-background:new 0 0 100 100;" xml:space="preserve" enable-background="new 0 0 100 100" data-name="Ebene 1">
<style type="text/css">
	.st0{fill:#2793FF;}
</style>
<g>
	<circle class="st0" cx="50" cy="50" r="40"/>
	<a xlink:href="https://example.org/" target="_blank"><path d="M10 10 L20 20" stroke="#000"/></a>
	<use xlink:href="#Ebene_1" x="0" y="0"/>
</g>
</svg>
', 'accept'],
];

foreach ($cases as $name => [$svg, $expect]) {
    // Mediathek: bereinigen
    $clean = djs_svg_sanitize($svg);
    if ($expect === "error") {
        check("$name: Prefilter lehnt ab", is_wp_error($clean));
    } else {
        check("$name: Prefilter liefert SVG", is_string($clean), is_wp_error($clean) ? $clean->get_error_message() : "");
        if (is_string($clean)) {
            $bad = dangerous($clean);
            check("$name: bereinigt ohne Ausfuehrbares", $bad === "", $bad);
        }
    }
    // wp_upload_bits
    $upload = ["name" => "bild.svg", "bits" => $svg, "time" => null];
    $result = djs_svg_upload_bits($upload);
    if ($expect === "accept") {
        check("$name: wp_upload_bits nimmt an", $result === $upload, is_string($result) ? $result : "");
    } else {
        check("$name: wp_upload_bits weist ab", is_string($result) && $result !== "");
    }
}

// Andere Dateien laesst der Filter unberuehrt, svgz wird abgewiesen, Fehler anderer Filter bleiben
$png = ["name" => "bild.png", "bits" => "<svg onload=alert(1)>", "time" => null];
check("andere Endung unberuehrt", djs_svg_upload_bits($png) === $png);
check("svgz abgewiesen", is_string(djs_svg_upload_bits(["name" => "bild.SVGZ", "bits" => "x", "time" => null])));
check("Fehler eines anderen Filters bleibt", djs_svg_upload_bits("schon abgelehnt") === "schon abgelehnt");

echo $failed ? "\n$failed von " . ($failed + $passed) . " Pruefungen fehlgeschlagen.\n" : "Alle $passed Pruefungen bestanden.\n";
exit($failed ? 1 : 0);
