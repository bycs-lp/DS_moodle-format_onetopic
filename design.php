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

/**
 * Course design: tab appearance of the course and styles of single tabs, edited with a live preview.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/course/lib.php');

use format_onetopic\local\course_design;

$id = required_param('id', PARAM_INT);

$course = get_course($id);
require_login($course);
$context = \core\context\course::instance($course->id);
require_capability('moodle/course:update', $context);

$format = course_get_format($course);
if (!$format instanceof format_onetopic) {
    throw new \core\exception\moodle_exception('coursedesign_wrongformat', 'format_onetopic');
}

$url = new \core\url('/course/format/onetopic/design.php', ['id' => $course->id]);
$courseurl = new \core\url('/course/view.php', ['id' => $course->id]);
$title = get_string('coursedesign', 'format_onetopic');

$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(implode(moodle_page::TITLE_SEPARATOR, [$title, format_string($course->fullname)]));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_secondary_active_tab('format_onetopic_design');

$design = \core\di::get(course_design::class);
$editorhtml = $OUTPUT->render_from_template(
    'format_onetopic/design_page',
    \core\di::get(\format_onetopic\local\design_page::class)->export_page($format)
);
$form = new \format_onetopic\form\design($url, ['format' => $format, 'editorhtml' => $editorhtml]);

if ($form->is_cancelled()) {
    redirect($courseurl);
} else if ($data = $form->get_data()) {
    $design->save(
        $format,
        $design->clean_course_options((array)$data),
        $design->clean_sections($format, (string)$data->sections)
    );
    redirect($courseurl, get_string('coursedesign_saved', 'format_onetopic'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$values = ['id' => $course->id];
foreach (course_design::COURSE_FIELDS as $field) {
    $values[$field] = $format->get_course()->$field;
}
$form->set_data($values);

$PAGE->requires->js_call_amd('format_onetopic/design', 'init', [$design->export_js_config($format)]);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
