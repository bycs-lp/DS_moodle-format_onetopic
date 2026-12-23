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
 * Tests of the course design page.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(course_design::class)]
final class course_design_test extends \advanced_testcase {
    /**
     * Test that only sections of the course and valid styles are accepted.
     */
    public function test_clean_sections(): void {
        $this->resetAfterTest();
        set_config('enablecustomstyles', 1, 'format_onetopic');
        set_config('useoldstylescontrol', 0, 'format_onetopic');
        $course = $this->getDataGenerator()->create_course(['format' => 'onetopic', 'numsections' => 2]);
        $other = $this->getDataGenerator()->create_course(['format' => 'onetopic', 'numsections' => 1]);
        $format = course_get_format($course);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $foreign = get_fast_modinfo($other)->get_section_info(1);
        $design = new course_design(new appearance_settings());

        $clean = $design->clean_sections($format, json_encode([$section->id => [
            'tabsectionbackground' => '<b>#fff</b>',
            'tabstyles' => '{"default":{"color":"red"}}',
            'level' => 1,
        ]]));
        $this->assertSame([$section->id => [
            'tabsectionbackground' => '#fff',
            'tabstyles' => '{"default":{"color":"red"}}',
        ]], $clean);

        $this->assertNull($design->clean_sections($format, json_encode([$foreign->id => ['tabsectionbackground' => 'red']])));
        $this->assertNull($design->clean_sections($format, json_encode([$section->id => ['tabstyles' => 'red']])));
        $this->assertSame([], $design->clean_sections($format, ''));
    }

    /**
     * Test that the course and section options are saved.
     */
    public function test_save(): void {
        global $DB, $section;
        $this->resetAfterTest();
        // Other tests set the global section to a delegated section, which has other section options.
        $section = null;
        set_config('palettes', 'one|One|#3D8FD9', 'format_onetopic');
        set_config('enablecustomstyles', 1, 'format_onetopic');
        set_config('useoldstylescontrol', 0, 'format_onetopic');
        $course = $this->getDataGenerator()->create_course(['format' => 'onetopic', 'numsections' => 2]);
        $sectioninfo = get_fast_modinfo($course)->get_section_info(2);
        $design = new course_design(new appearance_settings());

        $design->save(
            course_get_format($course),
            ['tabcolormode' => 'sequence', 'tabpalette' => 'one'],
            [$sectioninfo->id => ['tabsectionbackground' => 'red']]
        );

        $this->assertSame('sequence', course_get_format($course->id)->get_course()->tabcolormode);
        $this->assertSame('red', $DB->get_field(
            'course_format_options',
            'value',
            ['sectionid' => $sectioninfo->id, 'name' => 'tabsectionbackground']
        ));
    }
}
