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
 * Template data of the course design page: designs, settings and the controls of the selected tab.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class design_page {
    /** @var int[] Sizes of the tabs: normal, large and very large. */
    private const SIZES = [0, 1, 2];

    /**
     * Constructor.
     *
     * @param appearance_settings $settings Site-wide offer.
     * @param course_design $design Course design.
     * @param design_catalog $catalog Cards of the designs.
     * @param tab_icons $icons Icons for the tabs.
     */
    public function __construct(
        /** @var appearance_settings Site-wide offer. */
        private readonly appearance_settings $settings,
        /** @var course_design Course design. */
        private readonly course_design $design,
        /** @var design_catalog Cards of the designs. */
        private readonly design_catalog $catalog,
        /** @var tab_icons Icons for the tabs. */
        private readonly tab_icons $icons,
    ) {
    }

    /**
     * Exports the template data of the design page.
     *
     * @param \format_onetopic $format Course format of the course.
     * @return array Template data for format_onetopic/design_page.
     */
    public function export_page(\format_onetopic $format): array {
        global $CFG, $OUTPUT;
        require_once($CFG->dirroot . '/course/format/onetopic/classes/local/formelement_tabstyles.php');
        require_once($CFG->dirroot . '/course/format/onetopic/classes/local/formelement_background.php');

        $course = $format->get_course();
        $fonts = $this->settings->get_fonts();
        $ownstyles = in_array('tabstyles', $this->design->get_section_fields(), true);

        $modes = [appearance::MODE_NONE => 'tabcolormode_none'];
        if ($this->settings->allow_own_colors()) {
            $modes[appearance::MODE_SINGLE] = 'tabcolormode_single';
        }
        $modes[appearance::MODE_SEQUENCE] = 'tabcolormode_sequence';

        $tabstyleseditor = '';
        if ($ownstyles) {
            $element = new \format_onetopic_tabstyles_form_element('ot_tabstyles', '', ['id' => 'id_ot_tabstyles']);
            $tabstyleseditor = $element->to_html();
        }

        $canbackground = in_array('tabsectionbackground', $this->design->get_section_fields(), true);
        $backgroundeditor = '';
        if ($canbackground) {
            $element = new \format_onetopic_background_form_element(
                'ot_tabsectionbackground',
                '',
                ['id' => 'id_ot_tabsectionbackground', 'class' => 'form-control']
            );
            $backgroundeditor = $element->to_html();
        }

        return [
            'designs' => $designs = $this->catalog->export_design_cards(),
            'hasdesigns' => (bool)$designs,
            'categories' => $this->catalog->export_categories($designs, $course),
            'modes' => array_map(static fn(string $value, string $string): array => [
                'value' => $value,
                'label' => get_string($string, 'format_onetopic'),
                'checked' => $value === (string)$course->tabcolormode,
            ], array_keys($modes), $modes),
            'contentstyles' => array_map(static fn(string $value): array => [
                'value' => $value,
                'label' => get_string('tabcontent_' . $value, 'format_onetopic'),
                'checked' => $value === ((string)$course->tabcontent ?: appearance::CONTENT_FRAME),
            ], [appearance::CONTENT_FRAME, appearance::CONTENT_FILL]),
            'tabsviews' => array_map(static fn(int $value): array => [
                'value' => $value,
                'label' => get_string(
                    $value === \format_onetopic::TABSVIEW_VERTICAL ? 'layout_vertical' : 'layout_default',
                    'format_onetopic'
                ),
                'icon' => $value === \format_onetopic::TABSVIEW_VERTICAL ? 'left' : 'top',
                'checked' => $value === (int)$course->tabsview,
            ], course_design::TABSVIEWS),
            'sizes' => $this->segment(
                'tablarge',
                array_combine(self::SIZES, ['size_normal', 'size_large', 'size_xlarge']),
                (string)(int)$course->tablarge
            ),
            'weights' => $this->segment('tabbold', ['0' => 'weight_normal', '1' => 'weight_bold'], (string)(int)$course->tabbold),
            'schoolfont' => !empty($course->tabschoolfont),
            'borders' => $this->segment(
                'tabborder',
                ['' => 'border_look'] + self::strings('border_', appearance::BORDERS),
                (string)$course->tabborder
            ),
            'borderstyles' => $this->segment(
                'tabborderstyle',
                ['' => 'borderstyle_solid'] + self::strings('borderstyle_', appearance::BORDER_STYLES),
                (string)$course->tabborderstyle
            ),
            'radii' => $this->segment(
                'tabradius',
                ['' => 'radius_look'] + self::strings('radius_', appearance::RADII),
                (string)$course->tabradius
            ),
            'icons' => $ownstyles ? $this->export_icons() : [],
            'hasfonts' => (bool)$fonts,
            'fonts' => $this->choices(['' => get_string('font_theme', 'format_onetopic')] +
                array_map(static fn(array $font): string => $font['name'], $fonts), (string)$course->tabfont),
            'canownstyles' => $ownstyles,
            'canbackground' => $canbackground,
            'backgroundeditor' => $backgroundeditor,
            'tabstyleseditor' => $tabstyleseditor,
            'help' => [
                'colors' => $OUTPUT->help_icon('tabcolormode', 'format_onetopic'),
                'font' => $OUTPUT->help_icon('tabfont', 'format_onetopic'),
                'thistab' => $OUTPUT->help_icon('thistab', 'format_onetopic'),
                'content' => $OUTPUT->help_icon('tabcontent', 'format_onetopic'),
                'background' => $OUTPUT->help_icon('tabsectionbackground', 'format_onetopic'),
            ],
        ];
    }

    /**
     * Returns the language string keys of choices.
     *
     * @param string $prefix Prefix of the string keys.
     * @param string[] $values Values of the choices.
     * @return string[] String keys keyed by value.
     */
    private static function strings(string $prefix, array $values): array {
        return array_combine($values, array_map(static fn(string $value): string => $prefix . $value, $values));
    }

    /**
     * Exports the choices of a segmented control.
     *
     * @param string $field Course option the control changes.
     * @param array $choices Lang string keys keyed by value.
     * @param string $current Current value.
     * @return array Template data of the choices.
     */
    private function segment(string $field, array $choices, string $current): array {
        $items = [];
        foreach ($choices as $value => $string) {
            $items[] = [
                'field' => $field,
                'value' => (string)$value,
                'label' => get_string($string, 'format_onetopic'),
                'checked' => (string)$value === $current,
            ];
        }
        return $items;
    }

    /**
     * Exports the icons that can be shown in front of a tab title, like the icon list of the tab styles editor.
     *
     * @return array Template data with the identifier, the name and the rendered icon.
     */
    private function export_icons(): array {
        global $OUTPUT;
        return $this->icons->get_choices($OUTPUT);
    }

    /**
     * Converts choices into template data of select options.
     *
     * @param array $choices Labels keyed by value.
     * @param string $selected Selected value.
     * @return array List of options with 'value', 'label' and 'selected'.
     */
    private function choices(array $choices, string $selected): array {
        $options = [];
        foreach ($choices as $value => $label) {
            $options[] = ['value' => (string)$value, 'label' => (string)$label, 'selected' => (string)$value === $selected];
        }
        return $options;
    }
}
