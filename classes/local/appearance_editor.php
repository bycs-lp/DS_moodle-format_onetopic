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
 * Course format options and form elements of the course-wide tab appearance.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class appearance_editor {
    /** @var string[] Names of the boolean fine-tuning options. */
    private const TOGGLES = ['tablarge', 'tabbold', 'tabschoolfont'];

    /**
     * Constructor.
     *
     * @param appearance_settings $settings Site-wide offer.
     */
    public function __construct(
        /** @var appearance_settings Site-wide offer. */
        private readonly appearance_settings $settings,
    ) {
    }

    /**
     * Returns the definitions of the course format options, see {@see \core_courseformat\base::course_format_options()}.
     *
     * The values are stored in the table course_format_options, no own schema is needed.
     *
     * @return array Option definitions keyed by option name.
     */
    public function get_course_options(): array {
        $options = [
            'tablook' => ['default' => $this->settings->get_default_look(), 'type' => PARAM_ALPHANUMEXT],
            'tabcolormode' => ['default' => appearance::MODE_NONE, 'type' => PARAM_ALPHA],
            'tabcolor' => ['default' => '', 'type' => PARAM_RAW_TRIMMED],
            'tabpalette' => ['default' => (string)array_key_first($this->settings->get_palettes()), 'type' => PARAM_ALPHANUMEXT],
            'tabpaletteconfig' => ['default' => '', 'type' => PARAM_RAW],
        ];
        foreach (self::TOGGLES as $name) {
            $options[$name] = ['default' => 0, 'type' => PARAM_INT];
        }
        $options['tabfont'] = ['default' => '', 'type' => PARAM_ALPHANUMEXT];
        $options['tabcontent'] = ['default' => appearance::CONTENT_FRAME, 'type' => PARAM_ALPHA];
        $options['tabborder'] = ['default' => '', 'type' => PARAM_ALPHA];
        $options['tabborderstyle'] = ['default' => '', 'type' => PARAM_ALPHA];
        $options['tabradius'] = ['default' => '', 'type' => PARAM_ALPHA];
        return $options;
    }

    /**
     * Returns the form definitions of the course format options.
     *
     * The options are edited on the course design page. They are only defined as hidden fields to satisfy the course
     * format API and are removed from the course settings form by {@see self::replace_form_elements()}.
     *
     * @return array Form definitions keyed by option name.
     */
    public function get_course_options_edit(): array {
        return array_fill_keys(array_keys($this->get_course_options()), ['label' => '', 'element_type' => 'hidden']);
    }

    /**
     * Replaces the appearance options in the course settings form with a summary and a link to the course design page.
     *
     * @param \MoodleQuickForm $mform Course form.
     * @param \HTML_QuickForm_element[] $elements Elements added by the course format, in display order.
     * @param \stdClass $course Course with its format options, the ID is 0 for a new course.
     * @return \HTML_QuickForm_element[] Elements in display order.
     */
    public function replace_form_elements(\MoodleQuickForm $mform, array $elements, \stdClass $course): array {
        $names = array_keys($this->get_course_options());
        $keep = static fn($element): bool => !in_array($element->getName(), $names, true);
        $elements = array_values(array_filter($elements, $keep));
        foreach ($names as $name) {
            if ($mform->elementExists($name)) {
                $mform->removeElement($name);
            }
        }

        if (empty($course->id)) {
            $text = get_string('coursedesign_aftercreation', 'format_onetopic');
        } else {
            $summary = \core\di::get(course_design::class)->summary(appearance::from_options($course, $this->settings));
            $url = new \core\url('/course/format/onetopic/design.php', ['id' => $course->id]);
            $text = \html_writer::div(s($summary)) .
                \html_writer::link($url, get_string('coursedesign_open', 'format_onetopic'), ['class' => 'btn btn-secondary mt-1']);
        }
        $elements[] = $mform->addElement('static', 'tabappearancelink', get_string('tabappearance', 'format_onetopic'), $text);
        return $elements;
    }

    /**
     * Validates the submitted appearance options.
     *
     * @param array $data Submitted course form data.
     * @return array Errors keyed by element name.
     */
    public function validate(array $data): array {
        $errors = [];
        $mode = (string)($data['tabcolormode'] ?? appearance::MODE_NONE);
        if (!in_array($mode, [appearance::MODE_NONE, appearance::MODE_SINGLE, appearance::MODE_SEQUENCE], true)) {
            $errors['tabcolormode'] = get_string('invaliddata', 'error');
        } else if ($mode === appearance::MODE_SINGLE && !colors::normalise($data['tabcolor'] ?? '')) {
            $errors['tabcolor'] = get_string('invalidcolor', 'format_onetopic');
        } else if ($mode === appearance::MODE_SEQUENCE) {
            $config = appearance::clean_palette_config((string)($data['tabpaletteconfig'] ?? ''));
            if (!appearance::palette_colors((string)($data['tabpalette'] ?? ''), $config, $this->settings)) {
                $errors['tabpalette'] = get_string('palette_empty', 'format_onetopic');
            }
        }
        $choices = ['tabborder' => appearance::BORDERS, 'tabborderstyle' => appearance::BORDER_STYLES,
            'tabradius' => appearance::RADII];
        foreach ($choices as $name => $allowed) {
            $value = (string)($data[$name] ?? '');
            if ($value !== '' && !in_array($value, $allowed, true)) {
                $errors[$name] = get_string('invaliddata', 'error');
            }
        }
        if (isset($data['tablarge']) && !in_array((int)$data['tablarge'], [0, 1, 2], true)) {
            $errors['tablarge'] = get_string('invaliddata', 'error');
        }
        return $errors;
    }
}
