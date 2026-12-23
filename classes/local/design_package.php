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
 * Design packages: ZIP files with looks, their images, designs, palettes and tab icons, to exchange designs between sites.
 *
 * Structure of a package:
 * - design.json: {"looks": [...], "designs": ["key|Name|look|palette|large|description|group", ...],
 *   "palettes": ["key|Name|colours|group", ...]}
 * - images/<look key>/<file>: images of the looks, used in their CSS with {{img:<file>}}
 * - icons/<folder>/<file>: icons for the tabs
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class design_package {
    /** @var string Name of the manifest in a package. */
    private const MANIFEST = 'design.json';

    /** @var int Maximum number of files in a package. */
    private const MAX_FILES = 2000;

    /**
     * Constructor.
     *
     * @param appearance_settings $settings Site-wide offer.
     * @param look_images $images Images of the looks and the tab icons.
     */
    public function __construct(
        /** @var appearance_settings Site-wide offer. */
        private readonly appearance_settings $settings,
        /** @var look_images Images of the looks and the tab icons. */
        private readonly look_images $images,
    ) {
    }

    /**
     * Imports a package.
     *
     * @param string $zippath Path of the ZIP file.
     * @param bool $overwrite Replace existing looks, designs and palettes with the same key.
     * @return int[] Number of 'imported' and 'skipped' entries (looks, designs, palettes and images).
     */
    public function import(string $zippath, bool $overwrite): array {
        $result = ['imported' => 0, 'skipped' => 0];
        $dir = make_request_directory();
        $files = get_file_packer('application/zip')->extract_to_pathname($zippath, $dir);
        if (!is_array($files) || count($files) > self::MAX_FILES || !is_file($dir . '/' . self::MANIFEST)) {
            $result['skipped']++;
            return $result;
        }
        // The package comes from the administration and may contain anything.
        $manifest = json_decode((string)file_get_contents($dir . '/' . self::MANIFEST), true);
        $manifest = is_array($manifest) ? $manifest : [];

        $looks = $this->settings->get_looks();
        $imported = [];
        foreach (is_array($manifest['looks'] ?? null) ? $manifest['looks'] : [] as $look) {
            $look = is_array($look) ? appearance_settings::clean_look(['fileid' => 0] + $look) : null;
            if (!$look || (isset($looks[$look['id']]) && !$overwrite)) {
                $result['skipped']++;
                continue;
            }
            // An existing look keeps its images area, its images are replaced.
            $look['fileid'] = $looks[$look['id']]['fileid'] ?? 0;
            $looks[$look['id']] = $look;
            $imported[] = $look['id'];
            $result['imported']++;
        }
        $this->settings->save_looks($looks);
        $looks = $this->settings->get_looks();

        foreach ($imported as $key) {
            $this->images->delete_all(look_images::LOOK_AREA, $looks[$key]['fileid']);
            foreach (glob($dir . '/images/' . $key . '/*') ?: [] as $path) {
                $stored = is_file($path) && $this->images->store(
                    look_images::LOOK_AREA,
                    $looks[$key]['fileid'],
                    '/',
                    basename($path),
                    (string)file_get_contents($path)
                );
                $result[$stored ? 'imported' : 'skipped']++;
            }
        }
        foreach (glob($dir . '/icons/*', GLOB_ONLYDIR) ?: [] as $folder) {
            $name = clean_param(basename($folder), PARAM_FILE);
            foreach (glob($folder . '/*') ?: [] as $path) {
                $stored = $name !== '' && is_file($path) && $this->images->store(
                    look_images::ICON_AREA,
                    0,
                    '/' . $name . '/',
                    basename($path),
                    (string)file_get_contents($path)
                );
                $result[$stored ? 'imported' : 'skipped']++;
            }
        }

        foreach (['designs' => admin_setting_lines::DESIGNS, 'palettes' => admin_setting_lines::PALETTES] as $setting => $type) {
            $lines = is_array($manifest[$setting] ?? null) ? array_filter($manifest[$setting], 'is_string') : [];
            $counts = $this->merge_lines($setting, $type, $lines, $overwrite);
            $result['imported'] += $counts['imported'];
            $result['skipped'] += $counts['skipped'];
        }
        return $result;
    }

    /**
     * Exports all looks with their images, the designs, the palettes and the tab icons as package.
     *
     * @return string Path of the ZIP file in a request directory.
     */
    public function export(): string {
        $dir = make_request_directory();
        $looks = [];
        $files = [];
        foreach ($this->settings->get_looks() as $look) {
            foreach ($this->images->get_files(look_images::LOOK_AREA, $look['fileid']) as $file) {
                $files['images/' . $look['id'] . '/' . $file->get_filename()] = $file;
            }
            unset($look['fileid']);
            $looks[] = $look;
        }
        foreach ($this->images->get_files(look_images::ICON_AREA, 0) as $path => $file) {
            $files['icons' . ($file->get_filepath() === '/' ? '/icons/' : $file->get_filepath()) . $file->get_filename()] = $file;
        }
        $manifest = [
            'looks' => $looks,
            'designs' => $this->lines('designs'),
            'palettes' => $this->lines('palettes'),
        ];
        $files[self::MANIFEST] = [json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        $zippath = $dir . '/onetopic-designs.zip';
        get_file_packer('application/zip')->archive_to_pathname($files, $zippath);
        return $zippath;
    }

    /**
     * Returns the non-empty lines of a setting.
     *
     * @param string $setting Name of the setting.
     * @return string[] Lines.
     */
    private function lines(string $setting): array {
        return array_values(array_filter(array_map('trim', explode("\n", (string)get_config('format_onetopic', $setting)))));
    }

    /**
     * Adds lines of a package to a setting with one entry per line.
     *
     * @param string $setting Name of the setting.
     * @param string $type One of the types of {@see admin_setting_lines}.
     * @param string[] $lines Lines of the package.
     * @param bool $overwrite Replace lines with the same key.
     * @return int[] Number of 'imported' and 'skipped' lines.
     */
    private function merge_lines(string $setting, string $type, array $lines, bool $overwrite): array {
        $result = ['imported' => 0, 'skipped' => 0];
        $current = [];
        foreach ($this->lines($setting) as $line) {
            $current[explode('|', $line)[0]] = $line;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            $key = explode('|', $line)[0];
            $valid = $type === admin_setting_lines::DESIGNS ? appearance_settings::parse_designs($line) :
                appearance_settings::parse_palettes($line);
            if (!$valid || (isset($current[$key]) && !$overwrite)) {
                $result['skipped']++;
                continue;
            }
            $current[$key] = $line;
            $result['imported']++;
        }
        set_config($setting, implode("\n", $current), 'format_onetopic');
        return $result;
    }
}
