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
 * Admin setting for the line based lists of palettes and fonts, validated line by line.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_lines extends \admin_setting_configtextarea {
    /** @var string Lines are palettes. */
    public const PALETTES = 'palettes';

    /** @var string Lines are fonts. */
    public const FONTS = 'fonts';

    /** @var string Lines are designs. */
    public const DESIGNS = 'designs';

    /**
     * Constructor.
     *
     * @param string $name Unique name of the setting.
     * @param string $visiblename Localised name.
     * @param string $description Localised description.
     * @param string $defaultsetting Default value.
     * @param string $type One of the constants PALETTES, FONTS and DESIGNS.
     */
    public function __construct(
        $name,
        $visiblename,
        $description,
        $defaultsetting,
        /** @var string One of the constants PALETTES, FONTS and DESIGNS. */
        private readonly string $type,
    ) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, PARAM_RAW, 80, 6);
    }

    #[\Override]
    public function validate($data) {
        $errors = [];
        if ($this->type === self::PALETTES) {
            appearance_settings::parse_palettes((string)$data, $errors);
        } else if ($this->type === self::DESIGNS) {
            appearance_settings::parse_designs((string)$data, $errors);
        } else {
            appearance_settings::parse_fonts((string)$data, $errors);
        }
        return $errors ? get_string('invalidlines', 'format_onetopic', implode(', ', $errors)) : true;
    }
}
