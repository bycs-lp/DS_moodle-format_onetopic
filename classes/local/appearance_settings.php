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
 * Site-wide offer for the tab appearance: palettes, fonts and looks defined by the administration.
 *
 * Looks consist of CSS only. The CSS is validated before it is stored and is always scoped to the look class,
 * so it can neither load external resources nor affect elements outside the tabs.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class appearance_settings {
    /** @var string Pattern of keys for palettes, fonts and looks. */
    public const KEY_PATTERN = '/^[a-z][a-z0-9_]{0,29}$/';

    /** @var int Maximum length of the CSS of a look. */
    public const MAX_CSS_LENGTH = 20000;

    /** @var string[] Groups of the palettes on the design page, by mood. */
    public const PALETTE_GROUPS = ['calm', 'pastel', 'bright'];

    /** @var string[] Groups of the designs on the design page. */
    public const DESIGN_CATEGORIES = ['classic', 'primary', 'game'];

    /** @var string[] At-rules allowed in the CSS of a look. */
    private const ALLOWED_AT_RULES = ['media', 'supports', 'container'];

    /**
     * @var string Selector all look CSS is nested in, followed by the look key.
     *
     * The ID and the repeated look class keep the precedence above the course colours (also their !important rules for
     * the open tab) and below the styles of a section, which use two IDs.
     */
    private const LOOK_SCOPE = ':is(#tabs-tree-start, .onetopic-preview).onetopic-look-{id}.onetopic-look-{id}.onetopic-look-{id}';

    /**
     * Returns the palettes offered to the teachers.
     *
     * @return array Palettes keyed by palette key, each with 'key', 'name' and 'colors' (list of colour pairs).
     */
    public function get_palettes(): array {
        return self::parse_palettes((string)get_config('format_onetopic', 'palettes'));
    }

    /**
     * Returns the fonts offered to the teachers.
     *
     * @return array Fonts keyed by font key, each with 'key', 'name' and 'family'.
     */
    public function get_fonts(): array {
        return self::parse_fonts((string)get_config('format_onetopic', 'fonts'));
    }

    /**
     * Returns the ready-made designs offered to the teachers, each a combination of look, palette and large tabs.
     *
     * Designs whose look or palette is not available are left out.
     *
     * @return array Designs keyed by design key, each with 'key', 'name', 'look', 'palette', 'large' and 'description'.
     */
    public function get_designs(): array {
        $looks = $this->get_looks(true);
        $palettes = $this->get_palettes();
        return array_filter(
            self::parse_designs((string)get_config('format_onetopic', 'designs')),
            static fn(array $design): bool => ($design['look'] === '' || isset($looks[$design['look']])) &&
                ($design['palette'] === '' || isset($palettes[$design['palette']]))
        );
    }

    /**
     * Whether teachers may pick colours freely (one colour, own palette).
     *
     * @return bool
     */
    public function allow_own_colors(): bool {
        return (bool)get_config('format_onetopic', 'allowowncolors');
    }

    /**
     * Whether teachers may choose a look for their course.
     *
     * @return bool
     */
    public function allow_course_looks(): bool {
        return (bool)get_config('format_onetopic', 'allowcourselooks');
    }

    /**
     * Returns the look used by courses without an own choice.
     *
     * @return string Key of an active look or '' for the standard appearance.
     */
    public function get_default_look(): string {
        $look = (string)get_config('format_onetopic', 'defaultlook');
        return isset($this->get_looks(true)[$look]) ? $look : '';
    }

    /**
     * Returns the looks defined by the administration, ordered by their sort order.
     *
     * @param bool $activeonly Return active looks only.
     * @return array Looks keyed by look key, see {@see self::clean_look()} for the structure.
     */
    public function get_looks(bool $activeonly = false): array {
        // The setting is empty until the first look is created.
        $decoded = json_decode((string)get_config('format_onetopic', 'looks'), true);
        $looks = [];
        foreach (is_array($decoded) ? $decoded : [] as $look) {
            $look = is_array($look) ? self::clean_look($look) : null;
            if ($look && (!$activeonly || $look['active'])) {
                $looks[$look['id']] = $look;
            }
        }
        uasort($looks, static fn(array $a, array $b): int => [$a['sortorder'], $a['name']] <=> [$b['sortorder'], $b['name']]);
        return $looks;
    }

    /**
     * Stores the looks.
     *
     * @param array $looks Looks as returned by {@see self::get_looks()}.
     */
    public function save_looks(array $looks): void {
        $clean = [];
        $maxfileid = max([0, ...array_map(static fn($look): int => (int)($look['fileid'] ?? 0), $looks)]);
        foreach ($looks as $look) {
            $look = self::clean_look($look);
            if ($look) {
                $look['fileid'] = $look['fileid'] ?: ++$maxfileid;
                $clean[] = $look;
            }
        }
        set_config('looks', json_encode($clean), 'format_onetopic');
    }

    /**
     * Imports looks from the content of an export file.
     *
     * @param string $json Content of the file, a JSON list of looks.
     * @param bool $overwrite Replace existing looks with the same key, otherwise they are skipped.
     * @return int[] Number of 'imported' and 'skipped' looks.
     */
    public function import_looks(string $json, bool $overwrite): array {
        $looks = $this->get_looks();
        $result = ['imported' => 0, 'skipped' => 0];
        // The file comes from the administration and may be anything.
        $decoded = json_decode($json, true);
        foreach (is_array($decoded) ? $decoded : [] as $look) {
            $look = is_array($look) ? self::clean_look($look) : null;
            if (!$look || (isset($looks[$look['id']]) && !$overwrite)) {
                $result['skipped']++;
                continue;
            }
            $looks[$look['id']] = $look;
            $result['imported']++;
        }
        if (!is_array($decoded)) {
            $result['skipped']++;
        }
        if ($result['imported']) {
            $this->save_looks($looks);
        }
        return $result;
    }

    /**
     * Returns all looks as content of an export file.
     *
     * @return string JSON list of looks.
     */
    public function export_looks(): string {
        return json_encode(array_values($this->get_looks()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Returns the CSS of all active looks, each scoped to its look class.
     *
     * @return string CSS.
     */
    public function get_looks_css(): string {
        $css = '';
        foreach ($this->get_looks(true) as $look) {
            if (trim($look['css']) !== '') {
                // The placeholders of the images are replaced after the validation, the URLs come from the file storage.
                $lookcss = \core\di::get(look_images::class)->replace_placeholders($look['css'], $look['fileid']);
                $css .= str_replace('{id}', $look['id'], self::LOOK_SCOPE) . " {\n" . $lookcss . "\n}\n";
            }
        }
        return $css;
    }

    /**
     * Validates and normalises a look.
     *
     * @param array $look Raw look, e.g. decoded from an import file.
     * @return array|null Look with the keys id, name, description, css, vertical, scene, scenehint, fileid, active and
     *                    sortorder, or null if the
     *                    look is invalid. Looks only define the shape, the colours are chosen separately.
     */
    public static function clean_look(array $look): ?array {
        $id = (string)($look['id'] ?? '');
        $name = clean_param((string)($look['name'] ?? ''), PARAM_TEXT);
        $css = (string)($look['css'] ?? '');
        if (!preg_match(self::KEY_PATTERN, $id) || trim($name) === '' || self::validate_css($css) !== null) {
            return null;
        }
        return [
            'id' => $id,
            'name' => $name,
            'description' => clean_param((string)($look['description'] ?? ''), PARAM_TEXT),
            'css' => $css,
            'vertical' => !empty($look['vertical']),
            // In a scene the tabs are objects of a picture and the section opens as a sheet above it.
            'scene' => !empty($look['scene']),
            'scenehint' => \core_text::substr(clean_param((string)($look['scenehint'] ?? ''), PARAM_TEXT), 0, 255),
            // Item ID of the images of the look, assigned when the look is saved.
            'fileid' => max(0, (int)($look['fileid'] ?? 0)),
            'active' => !array_key_exists('active', $look) || !empty($look['active']),
            'sortorder' => (int)($look['sortorder'] ?? 0),
        ];
    }

    /**
     * Checks the CSS of a look.
     *
     * Only colours, gradients and patterns are allowed: no external resources, no escapes, no markup and
     * balanced braces outside of strings, so the CSS cannot leave the scope it is nested in.
     *
     * @param string $css CSS entered by the administration.
     * @return string|null Key of the language string describing the error, or null if the CSS is valid.
     */
    public static function validate_css(string $css): ?string {
        if (\core_text::strlen($css) > self::MAX_CSS_LENGTH) {
            return 'lookcss_toolong';
        }
        $forbidden = '/url\s*\(|image-set\s*\(|image\s*\(|expression\s*\(|javascript:|behavior\s*:|-moz-binding|[<\\\\]/i';
        if (preg_match($forbidden, $css)) {
            return 'lookcss_forbidden';
        }
        // Comments are removed before the structure is checked. An unclosed comment would swallow the closing brace.
        $withoutcomments = preg_replace('~/\*.*?\*/~s', '', $css);
        if (str_contains($withoutcomments, '/*')) {
            return 'lookcss_unbalanced';
        }
        preg_match_all('/@([a-z-]+)/i', $withoutcomments, $matches);
        foreach ($matches[1] as $atrule) {
            if (!in_array(strtolower($atrule), self::ALLOWED_AT_RULES, true)) {
                return 'lookcss_forbidden';
            }
        }
        $depth = 0;
        $quote = null;
        $length = strlen($withoutcomments);
        for ($i = 0; $i < $length; $i++) {
            $char = $withoutcomments[$i];
            if ($quote !== null) {
                if ($char === $quote) {
                    $quote = null;
                } else if (str_contains("{};\n\r", $char)) {
                    // A brace inside a string would be counted differently by the browser.
                    return 'lookcss_unbalanced';
                }
            } else if ($char === '"' || $char === "'") {
                $quote = $char;
            } else if ($char === '{') {
                $depth++;
            } else if ($char === '}' && --$depth < 0) {
                return 'lookcss_unbalanced';
            }
        }
        return ($depth === 0 && $quote === null) ? null : 'lookcss_unbalanced';
    }

    /**
     * Parses the palettes setting.
     *
     * One palette per line: key|Name|colours. Colours are separated by spaces, either as strong colour (#RRGGBB)
     * or as pair of strong and light colour (#RRGGBB/#RRGGBB).
     *
     * @param string $text Value of the setting.
     * @param array|null $errors Receives the numbers of invalid lines.
     * @return array Palettes keyed by palette key, see {@see self::get_palettes()}.
     */
    public static function parse_palettes(string $text, ?array &$errors = null): array {
        $palettes = [];
        $errors = [];
        foreach (self::split_lines($text) as $number => $line) {
            $parts = array_map('trim', explode('|', $line));
            $colors = [];
            // The group is optional, older settings have three fields.
            $group = $parts[3] ?? '';
            $validgroup = $group === '' || in_array($group, self::PALETTE_GROUPS, true);
            $tokens = in_array(count($parts), [3, 4], true) && $validgroup ?
                preg_split('/[\s,]+/', $parts[2], -1, PREG_SPLIT_NO_EMPTY) : [];
            foreach ($tokens as $token) {
                [$strong, $light] = array_pad(explode('/', $token, 2), 2, null);
                $strong = colors::normalise($strong);
                $light = $light === null ? ($strong ? colors::light_of($strong) : null) : colors::normalise($light);
                if (!$strong || !$light) {
                    $colors = [];
                    break;
                }
                $colors[] = ['strong' => $strong, 'light' => $light];
            }
            if (!$colors || !preg_match(self::KEY_PATTERN, $parts[0]) || $parts[1] === '' || isset($palettes[$parts[0]])) {
                $errors[] = $number;
                continue;
            }
            $palettes[$parts[0]] = ['key' => $parts[0], 'name' => clean_param($parts[1], PARAM_TEXT), 'colors' => $colors,
                'group' => $group];
        }
        return $palettes;
    }

    /**
     * Parses the fonts setting.
     *
     * One font per line: key|Name|font-family list, e.g. "lesen|Primary school font|'ByDS Lesen Round', sans-serif".
     *
     * @param string $text Value of the setting.
     * @param array|null $errors Receives the numbers of invalid lines.
     * @return array Fonts keyed by font key, see {@see self::get_fonts()}.
     */
    public static function parse_fonts(string $text, ?array &$errors = null): array {
        $fonts = [];
        $errors = [];
        foreach (self::split_lines($text) as $number => $line) {
            $parts = array_map('trim', explode('|', $line));
            if (
                count($parts) !== 3 || !preg_match(self::KEY_PATTERN, $parts[0]) || $parts[1] === '' ||
                !preg_match('/^[a-zA-Z0-9 ,\'"_-]+$/', $parts[2]) || isset($fonts[$parts[0]])
            ) {
                $errors[] = $number;
                continue;
            }
            $fonts[$parts[0]] = ['key' => $parts[0], 'name' => clean_param($parts[1], PARAM_TEXT), 'family' => $parts[2]];
        }
        return $fonts;
    }

    /**
     * Parses the designs setting.
     *
     * One design per line: key|Name|look key|palette key|large tabs (0 or 1)|description. An empty look key means the
     * standard look, an empty palette key the standard colours.
     *
     * @param string $text Value of the setting.
     * @param array|null $errors Receives the numbers of invalid lines.
     * @return array Designs keyed by design key, see {@see self::get_designs()}.
     */
    public static function parse_designs(string $text, ?array &$errors = null): array {
        $designs = [];
        $errors = [];
        foreach (self::split_lines($text) as $number => $line) {
            $parts = array_map('trim', explode('|', $line));
            $optionalkey = static fn(string $value): bool => $value === '' || preg_match(self::KEY_PATTERN, $value);
            if (
                !in_array(count($parts), [6, 7], true) || !preg_match(self::KEY_PATTERN, $parts[0]) || $parts[1] === '' ||
                !$optionalkey($parts[2]) || !$optionalkey($parts[3]) || !in_array($parts[4], ['0', '1'], true) ||
                isset($designs[$parts[0]]) || !in_array($parts[6] ?? 'classic', self::DESIGN_CATEGORIES, true)
            ) {
                $errors[] = $number;
                continue;
            }
            $designs[$parts[0]] = [
                'key' => $parts[0],
                'name' => clean_param($parts[1], PARAM_TEXT),
                'look' => $parts[2],
                'palette' => $parts[3],
                'large' => $parts[4] === '1',
                'description' => clean_param($parts[5], PARAM_TEXT),
                // The group is optional, older settings have six fields.
                'category' => $parts[6] ?? '',
            ];
        }
        return $designs;
    }

    /**
     * Splits a setting into its non-empty lines.
     *
     * @param string $text Value of the setting.
     * @return string[] Trimmed lines keyed by their line number (starting with 1).
     */
    private static function split_lines(string $text): array {
        $lines = [];
        foreach (preg_split('/\R/', $text) as $index => $line) {
            if (trim($line) !== '') {
                $lines[$index + 1] = trim($line);
            }
        }
        return $lines;
    }
}
