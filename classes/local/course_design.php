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
 * Course design: cleans and saves the course-wide tab appearance and the styles of single tabs, renders the preview.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_design {
    /** @var string[] Course format options edited on the design page. */
    public const COURSE_FIELDS = ['tablook', 'tabcolormode', 'tabcolor', 'tabpalette', 'tabpaletteconfig', 'tablarge',
        'tabfont', 'tabsview', 'tabcontent', 'tabbold', 'tabschoolfont', 'tabborder', 'tabborderstyle', 'tabradius'];

    /** @var int[] Tabs views that can be chosen on the design page: horizontal and vertical. */
    public const TABSVIEWS = [\format_onetopic::TABSVIEW_DEFAULT, \format_onetopic::TABSVIEW_VERTICAL];

    /** @var int Maximum length of the background of a section. */
    private const MAX_BACKGROUND_LENGTH = 255;

    /**
     * Constructor.
     *
     * @param appearance_settings $settings Site-wide offer.
     */
    public function __construct(
        /** @var appearance_settings Site-wide offer. */
        private readonly appearance_settings $settings,
    ) {
    }

    /**
     * Returns the section format options that can be edited on the design page.
     *
     * Free styles depend on the site settings 'enablecustomstyles' and 'useoldstylescontrol'.
     *
     * @return string[] Option names.
     */
    public function get_section_fields(): array {
        $fields = [];
        if (get_config('format_onetopic', 'enablecustomstyles')) {
            $fields[] = 'tabsectionbackground';
            if (!get_config('format_onetopic', 'useoldstylescontrol')) {
                $fields[] = 'tabstyles';
            }
        }
        return $fields;
    }

    /**
     * Keeps the course options edited on the design page.
     *
     * @param array $raw Submitted values.
     * @return array Values as strings, keyed by option name. Values are validated by {@see appearance_editor::validate()}.
     */
    public function clean_course_options(array $raw): array {
        $options = [];
        foreach (self::COURSE_FIELDS as $field) {
            if (isset($raw[$field]) && is_scalar($raw[$field])) {
                $options[$field] = (string)$raw[$field];
            }
        }
        // Other tabs views (one line, course index) are kept, but cannot be chosen here.
        if (isset($options['tabsview']) && !in_array((int)$options['tabsview'], self::TABSVIEWS, true)) {
            unset($options['tabsview']);
        }
        return $options;
    }

    /**
     * Validates and cleans the section options edited on the design page.
     *
     * @param \format_onetopic $format Course format of the course.
     * @param string $json JSON object of section options, keyed by section ID.
     * @return array|null Clean options keyed by section ID, or null if the data is invalid.
     */
    public function clean_sections(\format_onetopic $format, string $json): ?array {
        // Nothing is submitted if no tab has been changed.
        $raw = $json === '' ? [] : json_decode($json, true);
        if (!is_array($raw)) {
            return null;
        }
        $modinfo = $format->get_modinfo();
        $fields = $this->get_section_fields();
        $sections = [];
        foreach ($raw as $sectionid => $values) {
            $section = $modinfo->get_section_info_by_id((int)$sectionid);
            if (!$section || !empty($section->component) || !is_array($values)) {
                return null;
            }
            $clean = [];
            foreach (array_intersect_key($values, array_flip($fields)) as $field => $value) {
                $value = is_scalar($value) ? (string)$value : '';
                if ($field === 'tabstyles') {
                    $decoded = $value === '' ? null : json_decode($value);
                    if ($value !== '' && !is_object($decoded)) {
                        return null;
                    }
                    $clean[$field] = $value;
                } else {
                    $clean[$field] = \core_text::substr(clean_param($value, PARAM_NOTAGS), 0, self::MAX_BACKGROUND_LENGTH);
                }
            }
            $sections[$section->id] = $clean;
        }
        return $sections;
    }

    /**
     * Saves the course design.
     *
     * @param \format_onetopic $format Course format of the course.
     * @param array $options Validated course options.
     * @param array $sections Clean section options keyed by section ID.
     */
    public function save(\format_onetopic $format, array $options, array $sections): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $format->update_course_format_options($options);
        foreach ($sections as $sectionid => $values) {
            $format->update_section_format_options(['id' => $sectionid] + $values);
        }
        $transaction->allow_commit();
        rebuild_course_cache($format->get_courseid(), true);
    }

    /**
     * Returns the current section options for the JavaScript of the design page.
     *
     * @param \format_onetopic $format Course format of the course.
     * @return array List of sections with 'id', 'name' and the editable options.
     */
    public function export_sections(\format_onetopic $format): array {
        $fields = $this->get_section_fields();
        $course = $format->get_course();
        $sections = [];
        foreach ($format->get_modinfo()->get_section_info_all() as $section) {
            if (!empty($section->component)) {
                continue;
            }
            $options = $format->get_format_options($section);
            $item = ['id' => (int)$section->id, 'name' => strip_tags(get_section_name($course, $section))];
            foreach ($fields as $field) {
                $item[$field] = (string)($options[$field] ?? '');
            }
            $sections[] = $item;
        }
        return $sections;
    }

    /**
     * Renders the preview for the fragment callback.
     *
     * @param \core\context $context Course context.
     * @param string $optionsjson JSON encoded unsaved course options.
     * @param string $sectionsjson JSON encoded unsaved section options, keyed by section ID.
     * @param int $sectionid ID of the section opened in the preview, 0 for the first one.
     * @return string HTML.
     */
    public function render_preview(\core\context $context, string $optionsjson, string $sectionsjson, int $sectionid): string {
        global $PAGE;

        if (!$context instanceof \core\context\course) {
            throw new \core\exception\invalid_parameter_exception('Unsupported context');
        }
        require_capability('moodle/course:update', $context);
        $format = course_get_format((int)$context->instanceid);
        if (!$format instanceof \format_onetopic) {
            throw new \core\exception\invalid_parameter_exception('Unsupported course format');
        }

        // The values come from the browser: course options are validated by appearance::from_options().
        $decoded = json_decode($optionsjson, true);
        $options = $this->clean_course_options(is_array($decoded) ? $decoded : []);
        $sections = $this->clean_sections($format, $sectionsjson) ?? [];
        $appearance = appearance::from_options(array_merge((array)$format->get_course(), $options), $this->settings);

        $section = $sectionid ? $format->get_modinfo()->get_section_info_by_id($sectionid) : null;
        $sectionnum = $section ? (int)$section->section : $this->get_initial_section($format);
        $tabsview = (int)($options['tabsview'] ?? $format->get_course()->tabsview);

        $renderer = $format->get_renderer($PAGE);
        $header = \format_onetopic\header::for_preview($format, $appearance, $sections, $sectionnum, $tabsview);
        $data = $header->export_preview($renderer);
        $data['summary'] = $this->summary($appearance);
        $data['ownstylescount'] = $this->count_own_styles($format, $sections);
        return $renderer->render_from_template('format_onetopic/design_preview', $data);
    }

    /**
     * Counts the tabs with own styles, which take precedence over the course colours and the look.
     *
     * @param \format_onetopic $format Course format of the course.
     * @param array $overrides Unsaved section options keyed by section ID.
     * @return int Number of tabs.
     */
    private function count_own_styles(\format_onetopic $format, array $overrides): int {
        $count = 0;
        foreach ($format->get_modinfo()->get_section_info_all() as $section) {
            if (!empty($section->component)) {
                continue;
            }
            $options = array_merge($format->get_format_options($section), $overrides[$section->id] ?? []);
            // The style editor stores "{}" or empty states when all styles of a section were removed.
            $tabstyles = json_decode((string)($options['tabstyles'] ?? ''), true);
            if (is_array($tabstyles) && is_array($tabstyles['default'] ?? null)) {
                // The icon of a tab is no style, it does not override the course design.
                unset($tabstyles['default']['tabicon']);
            }
            $hastabstyles = is_array($tabstyles) ? (bool)array_filter($tabstyles) : !empty($options['tabstyles']);
            if ($hastabstyles || !empty($options['cssstyles']) || !empty($options['fontcolor']) || !empty($options['bgcolor'])) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Returns the section opened when the preview is shown first: the first main tab with subtabs, so subtabs are visible.
     *
     * @param \format_onetopic $format Course format of the course.
     * @return int Section number.
     */
    private function get_initial_section(\format_onetopic $format): int {
        $first = (int)($format->get_course()->realcoursedisplay == COURSE_DISPLAY_MULTIPAGE);
        $parent = null;
        foreach ($format->get_modinfo()->get_section_info_all() as $section) {
            if ($section->section < $first || !empty($section->component)) {
                continue;
            }
            if (empty($format->get_format_options($section)['level'])) {
                $parent = (int)$section->section;
            } else if ($parent !== null) {
                return $parent;
            }
        }
        // Without subtabs the preview adds sample subtabs to the first tab.
        return $first;
    }

    /**
     * Describes in one line what the appearance currently consists of.
     *
     * @param appearance $appearance Appearance shown in the preview.
     * @return string Plain text.
     */
    public function summary(appearance $appearance): string {
        $looks = $this->settings->get_looks(true);
        $parts = [get_string(
            'summary_look',
            'format_onetopic',
            $appearance->look !== '' ? $looks[$appearance->look]['name'] : get_string('look_standard', 'format_onetopic')
        )];

        $parts[] = match ($appearance->mode) {
            appearance::MODE_SINGLE => get_string('tabcolormode_single', 'format_onetopic'),
            appearance::MODE_SEQUENCE => get_string('summary_colors', 'format_onetopic', count($appearance->get_colors())),
            default => get_string('tabcolormode_none', 'format_onetopic'),
        };
        if ($appearance->large) {
            $parts[] = get_string($appearance->xlarge ? 'size_xlarge' : 'size_large', 'format_onetopic');
        }
        if ($appearance->schoolfont) {
            $parts[] = get_string('tabschoolfont', 'format_onetopic');
        }
        return implode(' · ', $parts);
    }

    /**
     * Returns the configuration for the JavaScript of the design page.
     *
     * @param \format_onetopic $format Course format of the course.
     * @return array Configuration.
     */
    public function export_js_config(\format_onetopic $format): array {
        return [
            'contextid' => \core\context\course::instance($format->get_courseid())->id,
            'palettes' => array_values($this->settings->get_palettes()),
            // Vertical looks and scenes have a fixed arrangement of the tabs.
            'verticallooks' => array_keys(array_filter(
                $this->settings->get_looks(true),
                static fn(array $look): bool => $look['vertical'] || $look['scene']
            )),
            'sections' => $this->export_sections($format),
            'maxcustom' => appearance::MAX_CUSTOM_COLORS,
            'canown' => $this->settings->allow_own_colors(),
            // Placeholders are replaced in the browser.
            'labels' => [
                'tab' => get_string('swatch_tab', 'format_onetopic', ['color' => '{color}', 'tab' => '{tab}']),
                'skipped' => get_string('swatch_skipped', 'format_onetopic', '{color}'),
                'use' => get_string('swatch_use', 'format_onetopic', ['color' => '{color}', 'palette' => '{palette}']),
                'pick' => get_string('swatch_pick', 'format_onetopic', '{color}'),
                'move' => get_string('swatch_move', 'format_onetopic', '{color}'),
                'custom' => get_string('palette_custom', 'format_onetopic'),
                'groups' => array_combine(
                    [...appearance_settings::PALETTE_GROUPS, 'other'],
                    array_map(
                        static fn(string $group): string => get_string('palgroup_' . $group, 'format_onetopic'),
                        [...appearance_settings::PALETTE_GROUPS, 'other']
                    )
                ),
                'recommended' => get_string('palette_recommended', 'format_onetopic'),
            ],
        ];
    }
}
