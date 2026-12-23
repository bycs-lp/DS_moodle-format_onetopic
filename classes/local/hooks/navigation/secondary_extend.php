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

namespace format_onetopic\local\hooks\navigation;

/**
 * Adds the course design page as tab after "Settings" to the course navigation.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class secondary_extend {
    /**
     * Hook callback.
     *
     * @param \core\hook\navigation\secondary_extend $hook The hook.
     */
    public static function callback(\core\hook\navigation\secondary_extend $hook): void {
        global $PAGE;

        $course = $PAGE->course;
        if (empty($course->id) || $course->id == SITEID || $course->format !== 'onetopic') {
            return;
        }
        $context = \core\context\course::instance($course->id);
        if (!has_capability('moodle/course:update', $context)) {
            return;
        }

        $view = $hook->get_secondaryview();
        $node = \core\navigation\navigation_node::create(
            get_string('coursedesign', 'format_onetopic'),
            new \core\url('/course/format/onetopic/design.php', ['id' => $course->id]),
            \core\navigation\navigation_node::TYPE_SETTING,
            null,
            'format_onetopic_design'
        );

        // The course design is a tab of its own, directly after the course settings.
        $keys = $view->children->get_key_list();
        $position = array_search('editsettings', $keys, true);
        $before = $position === false ? null : ($keys[$position + 1] ?? null);
        $view->add_node($node, $before);
    }
}
