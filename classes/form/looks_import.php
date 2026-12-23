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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form to import a design package (ZIP) or looks from a JSON file.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class looks_import extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'action', 'import');
        $mform->setType('action', PARAM_ALPHA);

        $mform->addElement(
            'filepicker',
            'importfile',
            get_string('looksimportfile', 'format_onetopic'),
            null,
            ['accepted_types' => ['.zip', '.json'], 'maxfiles' => 1]
        );
        $mform->addRule('importfile', null, 'required');
        $mform->addHelpButton('importfile', 'looksimportfile', 'format_onetopic');

        $mform->addElement('advcheckbox', 'overwrite', get_string('looksimportoverwrite', 'format_onetopic'));

        $this->add_action_buttons(true, get_string('import'));
    }
}
