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
 * Images uploaded by the administration: pictures of the looks (e.g. the background of a scene) and icons for the tabs.
 *
 * The images are stored in the system context. The CSS of a look uses them with the placeholder {{img:name.svg}}, so
 * the CSS itself never contains URLs.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class look_images {
    /** @var string File area of the pictures of the looks, the item ID is the file ID of the look. */
    public const LOOK_AREA = 'lookimages';

    /** @var string File area of the icons for the tabs, folders group the icons. */
    public const ICON_AREA = 'tabicons';

    /** @var string[] Allowed file extensions. */
    public const EXTENSIONS = ['svg', 'png', 'jpg', 'jpeg', 'webp', 'gif'];

    /** @var int Maximum size of an image in bytes. */
    public const MAX_BYTES = 1048576;

    /** @var string Pattern of the image placeholder in the CSS of a look. */
    public const PLACEHOLDER = '/\{\{img:([A-Za-z0-9][A-Za-z0-9._-]{0,99})\}\}/';

    /**
     * Returns the options of a file manager for images.
     *
     * @param bool $subdirs Folders are allowed.
     * @return array File manager options.
     */
    public static function filemanager_options(bool $subdirs = false): array {
        return [
            'subdirs' => $subdirs ? 1 : 0,
            'maxbytes' => self::MAX_BYTES,
            'maxfiles' => -1,
            'accepted_types' => array_map(static fn(string $extension): string => '.' . $extension, self::EXTENSIONS),
        ];
    }

    /**
     * Replaces the image placeholders in the CSS of a look with the URLs of its images.
     *
     * @param string $css CSS of the look.
     * @param int $fileid File ID of the look.
     * @return string CSS with URLs, unknown images become "none".
     */
    public function replace_placeholders(string $css, int $fileid): string {
        $files = $fileid ? $this->get_files(self::LOOK_AREA, $fileid) : [];
        return preg_replace_callback(self::PLACEHOLDER, static function (array $match) use ($files): string {
            $file = $files['/' . $match[1]] ?? null;
            return $file ? 'url("' . self::url($file)->out(false) . '")' : 'none';
        }, $css);
    }

    /**
     * Returns the URL of an image. A revision in the path lets browsers cache the image until it is replaced.
     *
     * @param \stored_file $file Image.
     * @return \core\url
     */
    public static function url(\stored_file $file): \core\url {
        return \core\url::make_pluginfile_url(
            $file->get_contextid(),
            'format_onetopic',
            $file->get_filearea(),
            $file->get_itemid(),
            '/' . substr($file->get_contenthash(), 0, 8) . $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * Returns the images of an area.
     *
     * @param string $area One of the *_AREA constants.
     * @param int $itemid Item ID.
     * @return \stored_file[] Images keyed by path and file name, e.g. "/animals/cat.svg".
     */
    public function get_files(string $area, int $itemid): array {
        $files = [];
        $context = \core\context\system::instance();
        $stored = get_file_storage()->get_area_files($context->id, 'format_onetopic', $area, $itemid, 'filepath, filename', false);
        foreach ($stored as $file) {
            $files[$file->get_filepath() . $file->get_filename()] = $file;
        }
        return $files;
    }

    /**
     * Saves the images of a draft area and cleans them.
     *
     * @param int $draftid Draft item ID of the file manager.
     * @param string $area One of the *_AREA constants.
     * @param int $itemid Item ID.
     */
    public function save_draft(int $draftid, string $area, int $itemid): void {
        $context = \core\context\system::instance();
        file_save_draft_area_files(
            $draftid,
            $context->id,
            'format_onetopic',
            $area,
            $itemid,
            self::filemanager_options($area === self::ICON_AREA)
        );
        $this->clean_area($area, $itemid);
        self::bump_revision();
    }

    /**
     * Stores an image, e.g. from an imported package. Existing images with the same name are replaced.
     *
     * @param string $area One of the *_AREA constants.
     * @param int $itemid Item ID.
     * @param string $filepath Folder, starting and ending with "/".
     * @param string $filename File name.
     * @param string $content Content of the image.
     * @return bool Whether the image was stored.
     */
    public function store(string $area, int $itemid, string $filepath, string $filename, string $content): bool {
        $filename = clean_param($filename, PARAM_FILE);
        if ($filename === '' || !self::allowed($filename) || strlen($content) > self::MAX_BYTES) {
            return false;
        }
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'svg') {
            $content = (new svg_sanitiser())->clean($content);
            if ($content === null) {
                return false;
            }
        }
        $fs = get_file_storage();
        $context = \core\context\system::instance();
        $existing = $fs->get_file($context->id, 'format_onetopic', $area, $itemid, $filepath, $filename);
        if ($existing) {
            $existing->delete();
        }
        $fs->create_file_from_string(['contextid' => $context->id, 'component' => 'format_onetopic', 'filearea' => $area,
            'itemid' => $itemid, 'filepath' => $filepath, 'filename' => $filename], $content);
        self::bump_revision();
        return true;
    }

    /**
     * Deletes all images of an item, e.g. of a deleted look.
     *
     * @param string $area One of the *_AREA constants.
     * @param int $itemid Item ID.
     */
    public function delete_all(string $area, int $itemid): void {
        get_file_storage()->delete_area_files(\core\context\system::instance()->id, 'format_onetopic', $area, $itemid);
        self::bump_revision();
    }

    /**
     * Removes files that are no images and cleans SVG images.
     *
     * @param string $area One of the *_AREA constants.
     * @param int $itemid Item ID.
     */
    private function clean_area(string $area, int $itemid): void {
        foreach ($this->get_files($area, $itemid) as $file) {
            if (!self::allowed($file->get_filename())) {
                $file->delete();
                continue;
            }
            if (strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION)) !== 'svg') {
                continue;
            }
            $clean = (new svg_sanitiser())->clean($file->get_content());
            if ($clean === null) {
                $file->delete();
            } else if ($clean !== $file->get_content()) {
                $record = ['contextid' => $file->get_contextid(), 'component' => 'format_onetopic', 'filearea' => $area,
                    'itemid' => $itemid, 'filepath' => $file->get_filepath(), 'filename' => $file->get_filename()];
                $file->delete();
                get_file_storage()->create_file_from_string($record, $clean);
            }
        }
    }

    /**
     * Returns whether a file name has an allowed extension.
     *
     * @param string $filename File name.
     * @return bool
     */
    private static function allowed(string $filename): bool {
        return in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }

    /**
     * Changes the revision of the CSS of the looks, so browsers load the new image URLs.
     */
    private static function bump_revision(): void {
        set_config('imagesrevision', (string)\core\di::get(\core\clock::class)->time(), 'format_onetopic');
    }
}
