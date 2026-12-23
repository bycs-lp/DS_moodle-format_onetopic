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

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the icons in front of the tab titles and the cleaning of uploaded SVG images.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(tab_icons::class)]
#[CoversClass(svg_sanitiser::class)]
final class tab_icons_test extends \advanced_testcase {
    /**
     * Test that uploaded icons are offered and rendered, unknown icons are not rendered.
     */
    public function test_uploaded_icons(): void {
        global $PAGE;
        $this->resetAfterTest();
        $output = $PAGE->get_renderer('core');
        (new look_images())->store(
            look_images::ICON_AREA,
            0,
            '/Tiere/',
            'Biene.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><circle r="1"/></svg>'
        );
        $icons = new tab_icons();

        $choice = array_values(array_filter(
            $icons->get_choices($output),
            static fn(array $choice): bool => $choice['identifier'] === 'upload:Tiere/Biene.svg'
        ));
        $this->assertSame('Biene', $choice[0]['name']);
        $this->assertStringContainsString('/tabicons/0/', $icons->render($output, 'upload:Tiere/Biene.svg', 'Biene'));
        $this->assertNull($icons->render($output, 'upload:Tiere/Wolf.svg', 'Wolf'));
        $this->assertNull($icons->render($output, 'nocolon', 'Broken'));
    }

    /**
     * Test that active content is removed from SVG images.
     */
    public function test_svg_sanitiser(): void {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" onload="alert(1)">' .
            '<script>alert(2)</script><foreignObject><p>x</p></foreignObject>' .
            '<style>@import url(https://evil.example/x.css); ' .
            'rect { fill: url(#g); background: url(https://evil.example/y); }</style>' .
            '<a xlink:href="javascript:alert(3)"><rect onclick="x()" fill="url(#g)" width="1" height="1"/></a>' .
            '<use href="#g"/></svg>';
        $clean = (new svg_sanitiser())->clean($svg);

        foreach (['onload', 'script', 'foreignObject', '@import', 'evil.example', 'javascript', 'onclick'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $clean);
        }
        $this->assertStringContainsString('url(#g)', $clean);
        $this->assertStringContainsString('href="#g"', $clean);
        $this->assertNull((new svg_sanitiser())->clean('<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg>&x;</svg>'));
        $this->assertNull((new svg_sanitiser())->clean('<html><body/></html>'));
    }
}
