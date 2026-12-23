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
 * Settings for format.
 *
 * @package format_onetopic
 * @copyright 2023 David Herney Bernal - cirano. https://bambuco.co
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\lang_string;

defined('MOODLE_INTERNAL') || die;

require_once($CFG->dirroot . '/course/format/onetopic/lib.php');

if ($ADMIN->fulltree) {
    $settings->add(
        new admin_setting_configcheckbox(
            'format_onetopic/enablecustomstyles',
            get_string('enablecustomstyles', 'format_onetopic'),
            get_string('enablecustomstyles_help', 'format_onetopic'),
            1
        )
    );

    $url = new \core\url('/course/format/onetopic/migratestyles.php');
    $help = get_string('useoldstylescontrol_help', 'format_onetopic') .
            '<br /><strong>' . get_string('migrationpagehelp', 'format_onetopic', $url) . '</strong> ';
    $settings->add(
        new admin_setting_configcheckbox(
            'format_onetopic/useoldstylescontrol',
            get_string('useoldstylescontrol', 'format_onetopic'),
            $help,
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'format_onetopic/anchortotabstree',
            get_string('enableanchorposition', 'format_onetopic'),
            get_string('enableanchorposition_help', 'format_onetopic'),
            1
        )
    );

    $options = [
        \format_onetopic::SCOPE_MOD => new lang_string('scope_mod', 'format_onetopic'),
        \format_onetopic::SCOPE_SCORM => new lang_string('scope_scorm', 'format_onetopic'),
    ];
    $settings->add(
        new admin_setting_configmulticheckbox(
            'format_onetopic/defaultscope',
            get_string('defaultscope', 'format_onetopic'),
            get_string('defaultscope_help', 'format_onetopic'),
            [],
            $options
        )
    );

    // Default settings.
    $name = 'format_onetopic/settingsheaderdefault';
    $heading = get_string('settingsheaderdefault', 'format_onetopic');
    $setting = new admin_setting_heading($name, $heading, '');
    $settings->add($setting);

    // Default hidden sections visibility.
    $options = [
        \format_onetopic::HIDDENSENTIONS_COLLAPSED => new lang_string('hiddensectionscollapsed'),
        \format_onetopic::HIDDENSENTIONS_INVISIBLE => new lang_string('hiddensectionsinvisible'),
        \format_onetopic::HIDDENSENTIONS_HELP => new lang_string('hiddensectionshelp', 'format_onetopic'),
    ];
    $settings->add(
        new admin_setting_configselect(
            'format_onetopic/defaulthiddensections',
            get_string('hiddensections', 'format_onetopic'),
            get_string('hiddensections_help', 'format_onetopic'),
            \format_onetopic::HIDDENSENTIONS_HELP,
            $options
        )
    );

    // Default course display.
    $options = [
        COURSE_DISPLAY_SINGLEPAGE => new lang_string('coursedisplay_single', 'format_onetopic'),
        COURSE_DISPLAY_MULTIPAGE => new lang_string('coursedisplay_multi', 'format_onetopic'),
    ];
    $settings->add(
        new admin_setting_configselect(
            'format_onetopic/defaultcoursedisplay',
            get_string('coursedisplay', 'format_onetopic'),
            get_string('coursedisplay_help', 'format_onetopic'),
            COURSE_DISPLAY_MULTIPAGE,
            $options
        )
    );

    // Default tabs view.
    $options = [
        \format_onetopic::TABSVIEW_DEFAULT => new lang_string('tabsview_default', 'format_onetopic'),
        \format_onetopic::TABSVIEW_VERTICAL => new lang_string('tabsview_vertical', 'format_onetopic'),
        \format_onetopic::TABSVIEW_VERTICALALL => new lang_string('tabsview_verticalall', 'format_onetopic'),
        \format_onetopic::TABSVIEW_ONELINE => new lang_string('tabsview_oneline', 'format_onetopic'),
    ];
    $settings->add(
        new admin_setting_configselect(
            'format_onetopic/defaulttabsview',
            get_string('tabsview', 'format_onetopic'),
            get_string('tabsview_help', 'format_onetopic'),
            \format_onetopic::TABSVIEW_DEFAULT,
            $options
        )
    );

    // Default sections navigation.
    $options = [
        \format_onetopic::SECTIONSNAVIGATION_SUPPORT => new lang_string('sectionsnavigation_support', 'format_onetopic'),
        \format_onetopic::SECTIONSNAVIGATION_NOT => new lang_string('sectionsnavigation_not', 'format_onetopic'),
        \format_onetopic::SECTIONSNAVIGATION_BOTTOM => new lang_string('sectionsnavigation_bottom', 'format_onetopic'),
        \format_onetopic::SECTIONSNAVIGATION_BOTH => new lang_string('sectionsnavigation_both', 'format_onetopic'),
        \format_onetopic::SECTIONSNAVIGATION_SLIDES => new lang_string('sectionsnavigation_slides', 'format_onetopic'),
    ];
    $settings->add(
        new admin_setting_configselect(
            'format_onetopic/defaultsectionsnavigation',
            get_string('defaultsectionsnavigation', 'format_onetopic'),
            get_string('defaultsectionsnavigation_help', 'format_onetopic'),
            \format_onetopic::SECTIONSNAVIGATION_SUPPORT,
            $options
        )
    );

    // Course index.
    $options = ['0' => get_string('disable'), '1' => get_string('enable')];
    $settings->add(
        new admin_setting_configselect(
            'format_onetopic/courseindex',
            get_string('courseindex', 'format_onetopic'),
            get_string('courseindex_help', 'format_onetopic'),
            1,
            $options
        )
    );


    // Subsection default display mode.
    $options = [
        \format_onetopic::SUBSECTIONSDISPLAY_LIST => new lang_string('displaymode_list', 'format_onetopic'),
        \format_onetopic::SUBSECTIONSDISPLAY_SUMMARY => new lang_string('displaymode_summary', 'format_onetopic'),
        \format_onetopic::SUBSECTIONSDISPLAY_COLLAPSIBLE => new lang_string('displaymode_collapsible', 'format_onetopic'),
    ];
    $settings->add(
        new admin_setting_configselect(
            'format_onetopic/defaultsubsectionsdisplay',
            get_string('displaymode', 'format_onetopic'),
            get_string('displaymode_help', 'format_onetopic'),
            \format_onetopic::SUBSECTIONSDISPLAY_LIST,
            $options
        )
    );

    // Styles settings.
    $name = 'format_onetopic/settingsheaderstyles';
    $heading = get_string('settingsheaderstyles', 'format_onetopic');
    $setting = new admin_setting_heading($name, $heading, '');
    $settings->add($setting);

    $name = 'format_onetopic/tabstyles';
    $title = get_string('tabstyles', 'format_onetopic');
    $description = get_string('tabstyles_help', 'format_onetopic');
    $setting = new \format_onetopic\tabstyles($name, $title, $description, '');
    $settings->add($setting);

    // Course-wide tab appearance offered to the teachers.
    $looksurl = new \core\url('/course/format/onetopic/looks.php');
    $settings->add(new admin_setting_heading(
        'format_onetopic/settingsheaderappearance',
        get_string('settingsheaderappearance', 'format_onetopic'),
        get_string('settingsheaderappearance_desc', 'format_onetopic', $looksurl->out())
    ));

    $settings->add(new \format_onetopic\local\admin_setting_lines(
        'format_onetopic/palettes',
        get_string('palettes', 'format_onetopic'),
        get_string('palettes_desc', 'format_onetopic'),
        implode("\n", [
            'confetti|Confetti|#3D8FD9/#C9E0F4 #7CC2EE/#DAEEFA #5FD0DC/#D2F2F5 #3AAE72/#C8E8D8 #7DCB8A/#DBF0DE ' .
                '#ADC55F/#E8EFD2 #F5D063/#FCF2D3 #F5A25D/#FCE5D2 #E8428F/#F9CAE0 #F07BB0/#FBDAE9 #C24D86/#EECDDD|bright',
            'latte|Latte & sage|#B49A85/#E8E1DA #A3AE8C/#E3E7DC #D4B9A6/#F2EAE4 #8E9C88/#DDE1DB ' .
                '#C7A69B/#EEE4E1 #9FA9A0/#E2E5E2 #CDBB9B/#F0EBE1 #A58F8A/#E4DDDC|calm',
            'dustyrose|Dusty rose|#D2A1A1/#F2E3E3 #C9A9B8/#EFE5EA #E0BBAA/#F6EBE6 #B89AA6/#EAE1E4 ' .
                '#D7B0A4/#F3E7E4 #A88F9E/#E5DDE2 #E3C3B8/#F7EDEA #BE9C9C/#ECE1E1|pastel',
            'boho|Boho terracotta|#C2785F/#EDD6CF #D9A26B/#F4E3D3 #A9B08A/#E5E7DC #B9886E/#EADBD4 ' .
                '#E0B98F/#F6EADD #8C9A7A/#DCE1D7 #C99A7E/#EFE1D8 #A76F5B/#E5D4CE|calm',
            'nordic|Nordic blue grey|#8FA6B5/#DDE4E9 #B4C3CB/#E8EDEF #9AA7A0/#E1E5E2 #C3B6C9/#EDE9EF ' .
                '#A8B7C7/#E5E9EE #D1BFC1/#F1ECEC #93A3A6/#DFE3E4 #B9C2B1/#EAEDE8|calm',
            'softpastel|Soft pastel|#F2C6C2/#FAE8E7 #F7D9B5/#FCF0E1 #F2E6B6/#FAF5E2 #CFE3C6/#ECF4E8 ' .
                '#BEDFE0/#E5F2F3 #C9D5EE/#E9EEF8 #DACAEB/#F0EAF7 #F0CFE0/#F9ECF3|pastel',
            'olive|Olive & mustard|#8F9A6B/#DDE1D3 #D1A84F/#F1E5CA #B7A37E/#E9E3D8 #A35E4C/#E3CFC9 ' .
                '#6E7F67/#D4D9D1 #D8BE8F/#F3ECDD #9C8A6E/#E1DCD4 #C48963/#EDDCD0|calm',
            'berry|Berries & cream|#9E5F6F/#E2CFD4 #C28A93/#EDDCDF #7E6A8C/#D8D2DC #B399A8/#E8E0E5 ' .
                '#D3AFA0/#F2E7E2 #8D7A92/#DDD7DE #C79A88/#EEE1DB #A97A86/#E5D7DB|pastel',
            'sea|Sea & sand|#6F98A8/#D4E0E5 #A7C4C8/#E5EDEE #D8C3A5/#F3EDE4 #8AAFA2/#DCE7E3 ' .
                '#C9B79C/#EFE9E1 #5F8291/#CFDADE #B7CFC9/#E9F1EF #E0CDB2/#F6F0E8|calm',
            'sunny|Sunny|#F5B731/#FDEDC6 #F26B3A/#FCD9CB #3C7DDB/#D7E5F8 #7CC6E8/#E0F2FA ' .
                '#2E9E5B/#D2ECDC #F08BA0/#FCE0E6|bright',
            'storybook|Storybook|#3E9C9B/#D3EDEC #E8A0A8/#F8E1E4 #E9C46A/#FAF0D2 #7CC6D8/#E0F2F7 ' .
                '#A47551/#EEDFD3 #9BBF6B/#E7F1DA|bright',
            'gamemap|Game map|#5FA54B/#DDEFD6 #F6C945/#FDF3D0 #C8453B/#F4D7D4 #4FA8DE/#DBEEFA ' .
                '#7B5EA7/#E6DFF0 #F28C3A/#FCE3CF|bright',
        ]),
        \format_onetopic\local\admin_setting_lines::PALETTES
    ));

    $settings->add(new \format_onetopic\local\admin_setting_lines(
        'format_onetopic/designs',
        get_string('designs', 'format_onetopic'),
        get_string('designs_desc', 'format_onetopic'),
        implode("\n", [
            'standard|Moodle standard|||0|Plain tabs without colours|classic',
            'colourful|Pinboard|pinboard|boho|1|Colourful notes on a cork board|primary',
            'weekplan|Week plan|weekplan|softpastel|1|Weeks as calendar sheets, days in fixed colours|primary',
            'learningpath|Learning path|steps|sea|0|Numbered arrows, step by step|classic',
            'folder|Folder|folder|latte|0|Folder tabs in calm natural colours|classic',
            'block|Block|block|dustyrose|0|Spiral pad with registers on the left|classic',
            'tiles|Large tiles|tiles|nordic|1|Large tiles on the left, easy to tap|primary',
        ]),
        \format_onetopic\local\admin_setting_lines::DESIGNS
    ));

    $settings->add(new admin_setting_configcheckbox(
        'format_onetopic/allowowncolors',
        get_string('allowowncolors', 'format_onetopic'),
        get_string('allowowncolors_desc', 'format_onetopic'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'format_onetopic/allowcourselooks',
        get_string('allowcourselooks', 'format_onetopic'),
        get_string('allowcourselooks_desc', 'format_onetopic'),
        1
    ));

    $looks = \core\di::get(\format_onetopic\local\appearance_settings::class)->get_looks(true);
    $settings->add(new admin_setting_configselect(
        'format_onetopic/defaultlook',
        get_string('defaultlook', 'format_onetopic'),
        get_string('defaultlook_desc', 'format_onetopic'),
        '',
        ['' => get_string('look_standard', 'format_onetopic')] + array_map(static fn(array $look): string => $look['name'], $looks)
    ));

    $settings->add(new \format_onetopic\local\admin_setting_lines(
        'format_onetopic/fonts',
        get_string('fonts', 'format_onetopic'),
        get_string('fonts_desc', 'format_onetopic'),
        '',
        \format_onetopic\local\admin_setting_lines::FONTS
    ));
}

$ADMIN->add('formatsettings', new admin_externalpage(
    'format_onetopic_tabicons',
    get_string('managetabicons', 'format_onetopic'),
    new \core\url('/course/format/onetopic/tabicons.php'),
    'moodle/site:config'
));

$ADMIN->add('formatsettings', new admin_externalpage(
    'format_onetopic_looks',
    get_string('managelooks', 'format_onetopic'),
    new \core\url('/course/format/onetopic/looks.php'),
    'moodle/site:config'
));
