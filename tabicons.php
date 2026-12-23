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
 * Administration of the icons teachers can show in front of the tab titles.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use format_onetopic\local\look_images;

admin_externalpage_setup('format_onetopic_tabicons');

$url = new \core\url('/course/format/onetopic/tabicons.php');
$form = new \format_onetopic\form\tabicons($url);

if ($form->is_cancelled()) {
    redirect(new \core\url('/admin/settings.php', ['section' => 'formatsettingonetopic']));
} else if ($data = $form->get_data()) {
    \core\di::get(look_images::class)->save_draft((int)$data->icons, look_images::ICON_AREA, 0);
    redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$draftid = file_get_submitted_draft_itemid('icons');
file_prepare_draft_area(
    $draftid,
    \core\context\system::instance()->id,
    'format_onetopic',
    look_images::ICON_AREA,
    0,
    look_images::filemanager_options(true)
);
$form->set_data(['icons' => $draftid]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managetabicons', 'format_onetopic'));
echo html_writer::div(get_string('managetabicons_desc', 'format_onetopic'), 'mb-3');
$form->display();
echo $OUTPUT->footer();
