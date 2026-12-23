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

namespace format_onetopic\form;

use format_onetopic\local\appearance_editor;
use format_onetopic\local\course_design;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form of the course design page.
 *
 * The visible controls are rendered by the template format_onetopic/design_page and kept in sync with the hidden
 * fields of this form by the module format_onetopic/design.
 *
 * Custom data: 'format' (\format_onetopic) and 'editorhtml' (string).
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class design extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        foreach (\core\di::get(appearance_editor::class)->get_course_options() as $name => $option) {
            $mform->addElement('hidden', $name);
            $mform->setType($name, $option['type']);
        }
        $mform->addElement('hidden', 'tabsview');
        $mform->setType('tabsview', PARAM_INT);
        $mform->addElement('hidden', 'sections', '');
        $mform->setType('sections', PARAM_RAW);

        // Receives the validation errors, the controls of the editor are no form elements.
        $mform->addElement('static', 'designerrors', '');
        // The editor contains its own save bar with the submit and cancel buttons of this form.
        $mform->addElement('html', $this->_customdata['editorhtml']);
    }

    #[\Override]
    public function is_cancelled() {
        return $this->is_submitted() && optional_param('cancel', 0, PARAM_BOOL);
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $design = \core\di::get(course_design::class);
        $messages = \core\di::get(appearance_editor::class)->validate($design->clean_course_options($data));
        if ($design->clean_sections($this->_customdata['format'], (string)$data['sections']) === null) {
            $messages[] = get_string('invaliddata', 'error');
        }
        if ($messages) {
            $errors['designerrors'] = implode(' ', $messages);
        }
        return $errors;
    }
}
