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
 * Icons in front of the tab titles: school icons of the icon system and the icons uploaded by the administration.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tab_icons {
    /** @var string Prefix of the icons uploaded by the administration, followed by folder and file name. */
    public const UPLOAD = 'upload';

    /** @var \stored_file[]|null Icons uploaded by the administration, see {@see self::uploads()}. */
    private ?array $uploads = null;

    /** @var string[] School icons of the icon system, keyed by the name of the language string. */
    private const SCHOOL = [
        'book' => 'core:book', 'pen' => 'format_tiles:pencil', 'calculator' => 'core:i/calc', 'globe' => 'core:i/siteevent',
        'flask' => 'format_tiles:tileicon/flask', 'music' => 'format_tiles:tileicon/music',
        'leaf' => 'core:i/emojicategoryanimalsnature', 'shapes' => 'core:i/categoryevent', 'language' => 'core:i/language',
        'lightbulb' => 'core:i/tip', 'star' => 'core:i/star', 'trophy' => 'format_tiles:tileicon/trophy', 'award' => 'core:i/badge',
        'flag' => 'core:i/emojicategoryflags', 'calendar' => 'core:i/calendar', 'clock' => 'core:e/insert_time',
        'clipboard' => 'core:t/clipboard', 'checklist' => 'core:i/competencies', 'check' => 'core:e/tick',
        'question' => 'core:e/question', 'search' => 'core:a/search', 'comments' => 'core:t/messages', 'group' => 'core:i/group',
        'user' => 'core:i/user', 'image' => 'core:i/messagecontentimage', 'camera' => 'format_tiles:camera',
        'headphones' => 'format_tiles:tileicon/headphones', 'play' => 'core:t/go', 'laptop' => 'format_tiles:tileicon/laptop',
        'code' => 'core:e/source_code', 'file' => 'core:i/files', 'compass' => 'format_tiles:tileicon/compass',
        'home' => 'core:i/home', 'smile' => 'core:e/emoticons', 'thumbsup' => 'core:t/approve', 'graduation' => 'core:i/course',
        'bolt' => 'core:i/new',
    ];


    /**
     * Returns all icons that can be chosen for a tab.
     *
     * @param \core\output\renderer_base $output Renderer.
     * @return array List with 'identifier', 'name' and the rendered 'icon'.
     */
    public function get_choices(\core\output\renderer_base $output): array {
        $iconsystem = \core\output\icon_system::instance();
        $map = $iconsystem->get_icon_name_map();
        $choices = [];
        foreach (self::SCHOOL as $name => $identifier) {
            // Icons of other plugins are only offered if the plugin is installed.
            if (isset($map[$identifier])) {
                $choices[] = $this->choice($output, $identifier, get_string('icon_' . $name, 'format_onetopic'));
            }
        }
        foreach ($this->uploads() as $path => $file) {
            $choices[] = $this->choice($output, self::UPLOAD . ':' . ltrim($path, '/'), self::name($file->get_filename()));
        }
        return $choices;
    }

    /**
     * Renders an icon in front of a tab title.
     *
     * @param \core\output\renderer_base $output Renderer.
     * @param string $identifier Stored icon, "component:pix" or "upload:folder/file.svg".
     * @param string $title Title of the icon.
     * @return string|null HTML or null if the identifier is invalid.
     */
    public function render(\core\output\renderer_base $output, string $identifier, string $title): ?string {
        $tokens = explode(':', $identifier);
        if (count($tokens) !== 2) {
            return null;
        }
        if ($tokens[0] === self::UPLOAD) {
            $file = $this->uploads()['/' . $tokens[1]] ?? null;
            if (!$file) {
                return null;
            }
            return \html_writer::empty_tag('img', ['src' => look_images::url($file)->out(false), 'class' => 'icon',
                'alt' => $title, 'title' => $title]);
        }
        return $output->pix_icon($tokens[1], $title, $tokens[0]);
    }

    /**
     * Returns the icons uploaded by the administration, loaded once per request.
     *
     * @return \stored_file[] Icons keyed by folder and file name.
     */
    private function uploads(): array {
        $this->uploads ??= \core\di::get(look_images::class)->get_files(look_images::ICON_AREA, 0);
        return $this->uploads;
    }

    /**
     * Returns the name of an uploaded icon: its file name without extension, e.g. "Seepferdchen" for "Seepferdchen.svg".
     *
     * @param string $filename File name.
     * @return string Name.
     */
    private static function name(string $filename): string {
        return str_replace(['_', '-'], ' ', pathinfo($filename, PATHINFO_FILENAME));
    }

    /**
     * Exports one choice of the icon picker.
     *
     * @param \core\output\renderer_base $output Renderer.
     * @param string $identifier Icon identifier.
     * @param string $name Name of the icon.
     * @return array Template data.
     */
    private function choice(\core\output\renderer_base $output, string $identifier, string $name): array {
        return ['identifier' => $identifier, 'name' => $name, 'icon' => $this->render($output, $identifier, '')];
    }
}
