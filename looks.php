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
 * Administration of the looks of the tabs: list, create, edit, delete, import and export.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use format_onetopic\local\appearance_settings;
use format_onetopic\local\design_package;
use format_onetopic\local\look_images;

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', '', PARAM_ALPHANUMEXT);
$copy = optional_param('copy', '', PARAM_ALPHANUMEXT);

admin_externalpage_setup('format_onetopic_looks');

$settings = \core\di::get(appearance_settings::class);
$looks = $settings->get_looks();
$baseurl = new \core\url('/course/format/onetopic/looks.php');
$title = get_string('managelooks', 'format_onetopic');

if ($action === 'export') {
    require_sesskey();
    send_file(\core\di::get(design_package::class)->export(), 'onetopic-designs.zip', 0, 0, false, true, 'application/zip');
}

if ($action === 'delete' && isset($looks[$id])) {
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        \core\di::get(look_images::class)->delete_all(look_images::LOOK_AREA, $looks[$id]['fileid']);
        unset($looks[$id]);
        $settings->save_looks($looks);
        redirect($baseurl, get_string('lookdeleted', 'format_onetopic'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('lookdeleteconfirm', 'format_onetopic', format_string($looks[$id]['name'])),
        new \core\url($baseurl, ['action' => 'delete', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    die;
}

if ($action === 'import') {
    $form = new \format_onetopic\form\looks_import($baseurl);
    if ($form->is_cancelled()) {
        redirect($baseurl);
    } else if ($data = $form->get_data()) {
        $filename = (string)$form->get_new_filename('importfile');
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'zip') {
            $zippath = make_request_directory() . '/package.zip';
            $form->save_file('importfile', $zippath, true);
            $result = \core\di::get(design_package::class)->import($zippath, !empty($data->overwrite));
        } else {
            $result = $settings->import_looks((string)$form->get_file_content('importfile'), !empty($data->overwrite));
        }
        redirect(
            $baseurl,
            get_string('looksimported', 'format_onetopic', (object)$result),
            null,
            $result['skipped'] ? \core\output\notification::NOTIFY_WARNING : \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('looksimport', 'format_onetopic'));
    $form->display();
    echo $OUTPUT->footer();
    die;
}

if ($action === 'edit') {
    $isnew = !isset($looks[$id]);
    $form = new \format_onetopic\form\look(new \core\url($baseurl, ['id' => $isnew ? '' : $id]), [
        'isnew' => $isnew,
        'existing' => array_keys($looks),
    ]);

    if ($form->is_cancelled()) {
        redirect($baseurl);
    } else if ($data = $form->get_data()) {
        $look = (array)$data;
        if (!$isnew) {
            // The key of an existing look is used by courses and cannot change.
            $look['id'] = $id;
            $look['fileid'] = $looks[$id]['fileid'];
        }
        unset($look['images']);
        $looks[$look['id']] = $look;
        $settings->save_looks($looks);
        $saved = $settings->get_looks()[$look['id']];
        \core\di::get(look_images::class)->save_draft((int)$data->images, look_images::LOOK_AREA, $saved['fileid']);
        redirect($baseurl, get_string('looksaved', 'format_onetopic'), null, \core\output\notification::NOTIFY_SUCCESS);
    }

    // The images of a copy are copied into the draft area too.
    $source = $looks[$isnew ? $copy : $id] ?? null;
    $draftid = file_get_submitted_draft_itemid('images');
    file_prepare_draft_area(
        $draftid,
        \core\context\system::instance()->id,
        'format_onetopic',
        look_images::LOOK_AREA,
        $source['fileid'] ?? null,
        look_images::filemanager_options()
    );
    if (!$isnew) {
        $form->set_data(['images' => $draftid] + $looks[$id]);
    } else if ($source) {
        // A copy starts with the values of an existing look and needs a new key and own images.
        $form->set_data(['id' => '', 'fileid' => 0, 'images' => $draftid] + $source);
    } else {
        $form->set_data(['images' => $draftid]);
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading($isnew ? get_string('lookadd', 'format_onetopic') : get_string('lookedit', 'format_onetopic'));
    $form->display();
    echo $OUTPUT->footer();
    die;
}

$cards = \core\di::get(\format_onetopic\local\design_catalog::class)->export_look_cards();
$groups = ['scenes' => [], 'shapes' => []];
foreach ($cards as $key => $card) {
    $card['editurl'] = (new \core\url($baseurl, ['action' => 'edit', 'id' => $key]))->out(false);
    $card['copyurl'] = (new \core\url($baseurl, ['action' => 'edit', 'copy' => $key]))->out(false);
    $card['deleteurl'] = (new \core\url($baseurl, ['action' => 'delete', 'id' => $key]))->out(false);
    $card['name'] = format_string($card['name']);
    $card['description'] = format_string($card['description']);
    $card['designname'] = format_string($card['designname']);
    $groups[$card['scene'] ? 'scenes' : 'shapes'][] = $card;
}

// The previews need the CSS of the looks, which is otherwise only loaded on course pages.
$stylesurl = \format_onetopic\local\hooks\output\before_http_headers::get_styles_url();
if ($stylesurl) {
    $PAGE->requires->css($stylesurl);
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('format_onetopic/looks_admin', [
    'title' => $title,
    'addurl' => (new \core\url($baseurl, ['action' => 'edit']))->out(false),
    'importurl' => (new \core\url($baseurl, ['action' => 'import']))->out(false),
    'exporturl' => $looks ? (new \core\url($baseurl, ['action' => 'export', 'sesskey' => sesskey()]))->out(false) : '',
    'iconsurl' => (new \core\url('/course/format/onetopic/tabicons.php'))->out(false),
    'settingsurl' => (new \core\url('/admin/settings.php', ['section' => 'formatsettingonetopic']))->out(false),
    'groups' => array_values(array_filter([
        ['name' => get_string('looks_scenes', 'format_onetopic'), 'hint' => get_string('looks_scenes_hint', 'format_onetopic'),
            'cards' => $groups['scenes'], 'count' => count($groups['scenes'])],
        ['name' => get_string('looks_shapes', 'format_onetopic'), 'hint' => get_string('looks_shapes_hint', 'format_onetopic'),
            'cards' => $groups['shapes'], 'count' => count($groups['shapes'])],
    ], static fn(array $group): bool => $group['count'] > 0)),
    'haslooks' => (bool)$looks,
]);
echo $OUTPUT->footer();
