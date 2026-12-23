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

use format_onetopic\local\appearance_settings;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form to create or edit a look of the tabs.
 *
 * Custom data: 'isnew' (bool) and 'existing' (string[] keys of existing looks).
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class look extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $isnew = $this->_customdata['isnew'];

        $mform->addElement('hidden', 'action', 'edit');
        $mform->setType('action', PARAM_ALPHA);
        $mform->addElement('hidden', 'isnew', (int)$isnew);
        $mform->setType('isnew', PARAM_INT);

        $mform->addElement('text', 'id', get_string('lookid', 'format_onetopic'), ['size' => 30, 'maxlength' => 30]);
        $mform->setType('id', PARAM_ALPHANUMEXT);
        $mform->addHelpButton('id', 'lookid', 'format_onetopic');
        if ($isnew) {
            $mform->addRule('id', null, 'required', null, 'client');
        } else {
            $mform->hardFreeze('id');
        }

        $mform->addElement('text', 'name', get_string('lookname', 'format_onetopic'), ['size' => 40]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 100), 'maxlength', 100, 'client');

        $mform->addElement('text', 'description', get_string('lookdescription', 'format_onetopic'), ['size' => 60]);
        $mform->setType('description', PARAM_TEXT);
        $mform->addRule('description', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement(
            'textarea',
            'css',
            get_string('lookcss', 'format_onetopic'),
            ['rows' => 16, 'cols' => 80, 'class' => 'text-monospace', 'spellcheck' => 'false']
        );
        $mform->setType('css', PARAM_RAW);
        $mform->addHelpButton('css', 'lookcss', 'format_onetopic');

        $mform->addElement('advcheckbox', 'vertical', get_string('lookvertical', 'format_onetopic'));
        $mform->addHelpButton('vertical', 'lookvertical', 'format_onetopic');

        $mform->addElement(
            'filemanager',
            'images',
            get_string('lookimages', 'format_onetopic'),
            null,
            \format_onetopic\local\look_images::filemanager_options()
        );
        $mform->addHelpButton('images', 'lookimages', 'format_onetopic');

        $mform->addElement('advcheckbox', 'scene', get_string('lookscene', 'format_onetopic'));
        $mform->addHelpButton('scene', 'lookscene', 'format_onetopic');

        $mform->addElement('text', 'scenehint', get_string('lookscenehint', 'format_onetopic'), ['size' => 60]);
        $mform->setType('scenehint', PARAM_TEXT);
        $mform->addRule('scenehint', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->hideIf('scenehint', 'scene', 'notchecked');

        $mform->addElement('advcheckbox', 'active', get_string('lookactive', 'format_onetopic'));
        $mform->setDefault('active', 1);

        $mform->addElement('text', 'sortorder', get_string('looksortorder', 'format_onetopic'), ['size' => 5]);
        $mform->setType('sortorder', PARAM_INT);
        $mform->setDefault('sortorder', 0);

        $this->add_action_buttons();
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if ($this->_customdata['isnew']) {
            if (!preg_match(appearance_settings::KEY_PATTERN, $data['id'])) {
                $errors['id'] = get_string('lookid_invalid', 'format_onetopic');
            } else if (in_array($data['id'], $this->_customdata['existing'], true)) {
                $errors['id'] = get_string('lookid_exists', 'format_onetopic');
            }
        }
        $csserror = appearance_settings::validate_css($data['css']);
        if ($csserror !== null) {
            $errors['css'] = get_string($csserror, 'format_onetopic');
        }
        return $errors;
    }
}
