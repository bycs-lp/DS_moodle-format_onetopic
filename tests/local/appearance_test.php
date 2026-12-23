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
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests of the course-wide tab appearance.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(appearance::class)]
#[CoversClass(appearance_settings::class)]
#[CoversClass(colors::class)]
#[CoversClass(look_images::class)]
final class appearance_test extends \advanced_testcase {
    /** @var string Palettes used by the tests. */
    private const PALETTES = "three|Three|#3D8FD9/#C9E0F4 #F5D063 #E8428F\nother|Other|#333333";

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('palettes', self::PALETTES, 'format_onetopic');
        set_config('allowowncolors', 1, 'format_onetopic');
        set_config('allowcourselooks', 1, 'format_onetopic');
    }

    /**
     * Test that the palette colours follow the teacher's order, skipped colours and swap.
     */
    public function test_palette_sequence(): void {
        $settings = new appearance_settings();
        $config = json_encode(['order' => ['three' => [2, 0, 1]], 'skip' => ['three' => [0]]]);
        $appearance = appearance::from_options(
            ['tabcolormode' => 'sequence', 'tabpalette' => 'three', 'tabpaletteconfig' => $config],
            $settings
        );

        $this->assertSame('#E8428F', $appearance->color_for(0)['strong']);
        $this->assertSame('#F5D063', $appearance->color_for(1)['strong']);
        $this->assertSame('#E8428F', $appearance->color_for(2)['strong']);

        $swapped = appearance::from_options(['tabcolormode' => 'sequence', 'tabpalette' => 'three',
            'tabpaletteconfig' => json_encode(['swap' => ['three' => true]])], $settings);
        $this->assertSame(['strong' => '#C9E0F4', 'light' => '#3D8FD9'], $swapped->color_for(0));
    }

    /**
     * Test that options not offered by the site fall back to the standard appearance.
     */
    public function test_fallbacks(): void {
        $settings = new appearance_settings();

        $unknown = appearance::from_options(
            ['tabcolormode' => 'sequence', 'tabpalette' => 'missing', 'tablook' => 'x'],
            $settings
        );
        $this->assertFalse($unknown->has_colors());
        $this->assertSame('', $unknown->look);

        $allskipped = appearance::from_options(['tabcolormode' => 'sequence', 'tabpalette' => 'other',
            'tabpaletteconfig' => json_encode(['skip' => ['other' => [0]]])], $settings);
        $this->assertSame(appearance::MODE_NONE, $allskipped->mode);

        set_config('allowowncolors', 0, 'format_onetopic');
        $single = appearance::from_options(['tabcolormode' => 'single', 'tabcolor' => '#123456'], $settings);
        $this->assertFalse($single->has_colors());
    }

    /**
     * Test that the tab variables contain a readable text colour.
     */
    public function test_tab_vars_are_readable(): void {
        foreach (['#3D8FD9', '#F5D063', '#8A9096', '#333333', '#FFFFFF'] as $color) {
            $text = colors::best_text($color);
            $this->assertGreaterThanOrEqual(colors::MIN_CONTRAST, colors::contrast($color, $text), $color);
        }
        $vars = appearance::tab_vars(['strong' => '#333333', 'light' => '#FFFFFF']);
        $this->assertStringContainsString('--ot-c: #333333; --ot-c-text: #FFFFFF;', $vars);
    }

    /**
     * Data provider for {@see self::test_validate_css()}.
     *
     * @return array
     */
    public static function css_provider(): array {
        return [
            'colours and gradients' => ['.nav-link { background: linear-gradient(#fff, var(--ot-c)); }', null],
            'nested media query' => ['@media (max-width: 600px) { .nav-link { padding: 0; } }', null],
            'string content' => ['.nav-link::before { content: "1"; }', null],
            'url' => ['.nav-link { background: URL (x.png); }', 'lookcss_forbidden'],
            'import' => ['@import "x.css";', 'lookcss_forbidden'],
            'font-face' => ['@font-face { font-family: x; }', 'lookcss_forbidden'],
            'escape' => ['.nav-link { background: u\72 l(x); }', 'lookcss_forbidden'],
            'markup' => ['</style><script>', 'lookcss_forbidden'],
            'leaves scope' => ['} body { display: none; } .x {', 'lookcss_unbalanced'],
            'brace in string' => ['a { content: "{"; } } body { color: red; }', 'lookcss_unbalanced'],
            'unclosed comment' => ['a { color: red; } /* }', 'lookcss_unbalanced'],
        ];
    }

    /**
     * Test the validation of the CSS of looks.
     *
     * @param string $css CSS to validate.
     * @param string|null $expected Expected error key.
     */
    #[DataProvider('css_provider')]
    public function test_validate_css(string $css, ?string $expected): void {
        $this->assertSame($expected, appearance_settings::validate_css($css));
    }

    /**
     * Test import, scoping and selection of looks.
     */
    public function test_looks_import_and_css(): void {
        $settings = new appearance_settings();
        $json = json_encode([
            ['id' => 'folder', 'name' => 'Folder', 'css' => '.nav-link { border-radius: 14px; }'],
            ['id' => 'evil', 'name' => 'Evil', 'css' => '} body { display: none; }'],
            ['id' => 'Bad Key', 'name' => 'Bad', 'css' => ''],
        ]);

        $this->assertSame(['imported' => 1, 'skipped' => 2], $settings->import_looks($json, false));
        $this->assertSame(['folder'], array_keys($settings->get_looks()));
        $this->assertStringStartsWith(
            ':is(#tabs-tree-start, .onetopic-preview).onetopic-look-folder.onetopic-look-folder.onetopic-look-folder {',
            $settings->get_looks_css()
        );

        $appearance = appearance::from_options(['tablook' => 'folder'], $settings);
        $this->assertSame('onetopic-look-folder', $appearance->get_container_classes());

        set_config('allowcourselooks', 0, 'format_onetopic');
        $this->assertSame('', appearance::from_options(['tablook' => 'folder'], $settings)->look);
    }

    /**
     * Test the course-wide font and border options and that unknown values are ignored.
     */
    public function test_font_and_border_options(): void {
        $settings = new appearance_settings();
        $appearance = appearance::from_options(['tablarge' => 2, 'tabbold' => 1, 'tabschoolfont' => 1,
            'tabborder' => 'thick', 'tabborderstyle' => 'dashed', 'tabradius' => 'round'], $settings);
        $this->assertSame('onetopic-large onetopic-xlarge onetopic-schoolfont onetopic-bold onetopic-border ' .
            'onetopic-border-thick onetopic-borderstyle-dashed onetopic-radius-round', $appearance->get_container_classes());

        $unknown = appearance::from_options(['tablarge' => 1, 'tabborder' => 'x; color: red', 'tabborderstyle' => 'dashed',
            'tabradius' => 'huge'], $settings);
        $this->assertSame('onetopic-large', $unknown->get_container_classes());
    }

    /**
     * Test that scenes force the horizontal markup and keep their hint.
     */
    public function test_scene_looks(): void {
        $this->resetAfterTest();
        $settings = new appearance_settings();
        $settings->import_looks(json_encode([
            ['id' => 'shelf', 'name' => 'Shelf', 'css' => '', 'scene' => true, 'scenehint' => 'Choose a <b>book</b>'],
        ]), false);

        $look = $settings->get_looks()['shelf'];
        $this->assertTrue($look['scene']);
        $this->assertSame('Choose a book', $look['scenehint']);
        $this->assertGreaterThan(0, $look['fileid']);
        $appearance = appearance::from_options(['tablook' => 'shelf'], $settings);
        $this->assertSame('onetopic-look-shelf onetopic-scene', $appearance->get_container_classes());
        $this->assertSame(\format_onetopic::TABSVIEW_DEFAULT, $appearance->effective_tabsview(\format_onetopic::TABSVIEW_VERTICAL));
        $this->assertSame(
            \format_onetopic::TABSVIEW_COURSEINDEX,
            $appearance->effective_tabsview(\format_onetopic::TABSVIEW_COURSEINDEX)
        );
    }

    /**
     * Test that image placeholders become URLs of the images of the look and unknown images "none".
     */
    public function test_look_images_in_css(): void {
        $this->resetAfterTest();
        $settings = new appearance_settings();
        $settings->import_looks(json_encode([
            ['id' => 'island', 'name' => 'Island', 'css' => '.tabs-wrapper { background: {{img:sea.svg}}, {{img:missing.png}}; }'],
        ]), false);
        $fileid = $settings->get_looks()['island']['fileid'];
        $this->assertTrue((new look_images())->store(
            look_images::LOOK_AREA,
            $fileid,
            '/',
            'sea.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>'
        ));

        $css = $settings->get_looks_css();
        $pattern = '~background: url\("[^"]+/format_onetopic/lookimages/' . $fileid . '/[0-9a-f]{8}/sea\.svg"\), none;~';
        $this->assertMatchesRegularExpression($pattern, $css);
    }

    /**
     * Test the parsing of the palettes setting.
     */
    public function test_parse_palettes(): void {
        $palettes = appearance_settings::parse_palettes("ok|Ok|#fff #000000/#ffffff\nbad|Bad|red\n\nok|Again|#000", $errors);
        $this->assertSame(['ok'], array_keys($palettes));
        $this->assertSame(['strong' => '#FFFFFF', 'light' => '#FFFFFF'], $palettes['ok']['colors'][0]);
        $this->assertSame([2, 4], $errors);
    }
}
