<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace format_onetopic\local;

/**
 * Removes active content from SVG images uploaded by the administration.
 *
 * Only drawing elements are kept: no scripts, no event handlers, no embedded documents and no references to other
 * resources than fragments of the same image or embedded raster images.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class svg_sanitiser {
    /** @var string[] Elements that are removed with their content. */
    private const FORBIDDEN_ELEMENTS = ['script', 'foreignobject', 'iframe', 'embed', 'object', 'audio', 'video', 'handler',
        'listener', 'set', 'animate', 'animatemotion', 'animatetransform'];

    /** @var string Pattern of references that are allowed: fragments and embedded raster images. */
    private const ALLOWED_REFERENCE = '~^(#[\w.-]*|data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=\s]+)$~i';

    /**
     * Cleans an SVG image.
     *
     * @param string $svg Content of the uploaded file.
     * @return string|null Clean SVG or null if the content is no SVG image.
     */
    public function clean(string $svg): ?string {
        // Entities could load external content, files with a document type are refused.
        if ($svg === '' || stripos($svg, '<!DOCTYPE') !== false || stripos($svg, '<!ENTITY') !== false) {
            return null;
        }
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded || !$document->documentElement || strtolower($document->documentElement->localName) !== 'svg') {
            return null;
        }

        $remove = [];
        foreach ($document->getElementsByTagName('*') as $element) {
            if (in_array(strtolower($element->localName), self::FORBIDDEN_ELEMENTS, true)) {
                $remove[] = $element;
                continue;
            }
            $this->clean_attributes($element);
            if (strtolower($element->localName) === 'style') {
                $element->textContent = $this->clean_css($element->textContent);
            }
        }
        foreach ($remove as $element) {
            $element->parentNode?->removeChild($element);
        }

        // Processing instructions such as xml-stylesheet are removed.
        $xpath = new \DOMXPath($document);
        foreach (iterator_to_array($xpath->query('//processing-instruction()')) as $node) {
            $node->parentNode->removeChild($node);
        }
        return $document->saveXML($document->documentElement) . "\n";
    }

    /**
     * Removes event handlers and references to other resources from an element.
     *
     * @param \DOMElement $element Element.
     */
    private function clean_attributes(\DOMElement $element): void {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->localName);
            $value = trim($attribute->value);
            $reference = $name === 'href' || $name === 'src';
            if (
                str_starts_with($name, 'on') ||
                ($reference && !preg_match(self::ALLOWED_REFERENCE, $value)) ||
                ($name === 'style' && $this->clean_css($value) !== $value)
            ) {
                $element->removeAttributeNode($attribute);
            }
        }
    }

    /**
     * Removes references to other resources from CSS inside an image.
     *
     * @param string $css CSS of a style element or attribute.
     * @return string CSS without imports and external URLs.
     */
    private function clean_css(string $css): string {
        $css = preg_replace('/@import[^;]*;?/i', '', $css);
        return preg_replace('/url\s*\(\s*([\'"]?)(?!#)[^)]*\)/i', 'none', $css);
    }
}
