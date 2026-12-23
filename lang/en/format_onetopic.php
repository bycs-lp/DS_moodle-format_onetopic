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
 * Strings for component 'format_onetopic', language 'en'
 *
 * @since 2.4
 * @package format_onetopic
 * @copyright 2012 David Herney - cirano
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aboutresource'] = 'About the resource';
$string['allowcourselooks'] = 'Teachers choose the look';
$string['allowcourselooks_desc'] = 'If enabled, teachers can choose one of the active looks in the course settings. Otherwise all courses use the default look.';
$string['allowowncolors'] = 'Teachers may use own colours';
$string['allowowncolors_desc'] = 'If enabled, teachers can pick one colour freely and create an own palette. Disable it to enforce the palettes of the site, e.g. for a corporate design.';
$string['asbrother'] = 'Same level that the previous tab';
$string['aschild'] = 'Child of previous tab';
$string['asprincipal'] = 'Normal, as a first level tab';
$string['backgroundpickerinvalid'] = 'Invalid background value';
$string['bgcolor'] = 'Background color';
$string['bgcolor_help'] = 'Used to change the tab background color. The value can be a color in a CSS valid representation, for example: <ul><li>Hexadecimal: #ffffff</li><li>RGB: rgb(0,255,0)</li><li>Name: green</li></ul>';
$string['border_look'] = 'as design';
$string['border_none'] = 'none';
$string['border_thick'] = 'strong';
$string['border_thin'] = 'thin';
$string['borderstyle_dashed'] = 'dashed';
$string['borderstyle_dotted'] = 'dotted';
$string['borderstyle_solid'] = 'solid';
$string['cantcreatesection'] = 'Error creating a new topic';
$string['category_classic'] = 'Classic';
$string['category_classic_hint'] = 'Calm tabs for every type of school. The section is shown directly below.';
$string['category_game'] = 'Gamification';
$string['category_game_hint'] = 'Scenes to explore. A section opens as a sheet above the picture.';
$string['category_primary'] = 'Primary school';
$string['category_primary_hint'] = 'Large, colourful and easy to tap – ideal for tablets.';
$string['cli_help'] = 'Execute cli actions.

Options:
-h,  --help             Print out this help
-ms, --mstyles=X        Executes a migration action. X can be: list, migrate, or all.
                        If X is not specified, the "list" option is used.
                        If X is "migrate", it will migrate the styles that can be migrated.
                        If X is "list", it will list the sections with styles to be migrated.
-msl, --mslimit=100     Limit the number of records to be displayed on screen or migrated. Default is 100.
                        Be careful with the limit. If you set a value that includes some styles but excludes others from a section,
                        only the included styles will be migrated.

Example:
\$sudo -u www-data /usr/bin/php cli.php -ms=list -msl=50
';
$string['cli_migratestylesend'] = 'Styles migration completed successfully.';
$string['cli_migratestylesstart'] = 'Starting styles migration...';
$string['cli_migratestylesstarttitle'] = 'Styles migration...';
$string['colorpicker'] = 'Color picker';
$string['colorpicker_help'] = '';
$string['coursedesign'] = 'Course design';
$string['coursedesign_aftercreation'] = 'After the course has been created, the tabs can be designed on the page "Course design" (More menu of the course).';
$string['coursedesign_open'] = 'Open course design';
$string['coursedesign_saved'] = 'The course design has been saved.';
$string['coursedesign_sectioninfo'] = 'The look, colours and styles of this tab are designed on the page <a href="{$a}">Course design</a>.';
$string['coursedesign_wrongformat'] = 'The course design is only available for courses in the Onetopic format.';
$string['coursedisplay'] = 'Visualization mode of section 0';
$string['coursedisplay_help'] = 'This define as display the section 0: as a first tab or as section before the tabs bar.';
$string['coursedisplay_multi'] = 'Before the tabs';
$string['coursedisplay_single'] = 'As tab';
$string['courseindex'] = 'Course index';
$string['courseindex_help'] = 'Enable or disable the <em>course index</em> bar to navigate through the sections and resources.
This option is only usable if the <em>Course index</em> feature is available in the current Theme.
This option can be overwrite for each course.';
$string['creating_section'] = 'Creating new topic';
$string['cssbackground'] = 'Background';
$string['cssborder'] = 'Border';
$string['csscolor'] = 'Color';
$string['cssdashed'] = 'Dashed';
$string['cssdotted'] = 'Dotted';
$string['cssdouble'] = 'Double';
$string['cssfont'] = 'Font';
$string['cssgroove'] = 'Groove';
$string['csshidden'] = 'Hidden';
$string['cssinset'] = 'Inset';
$string['cssitalic'] = 'Italic';
$string['cssnone'] = 'None';
$string['cssnormal'] = 'Normal';
$string['cssoblique'] = 'Oblique';
$string['cssother'] = 'Other styles';
$string['cssoutset'] = 'Outset';
$string['cssradius'] = 'Radius';
$string['cssridge'] = 'Ridge';
$string['csssize'] = 'Size';
$string['csssolid'] = 'Solid';
$string['cssstyle'] = 'Style';
$string['cssstyles'] = 'CSS properties';
$string['cssstyles_help'] = 'Used to change CSS properties of the tab. Use a standard value to the attribute <em>style</em> in a html tag. Example: <br /><strong>font-weight: bold; font-size: 16px;</strong>';
$string['cssunit'] = 'Unit';
$string['cssunit_em'] = 'em';
$string['cssunit_in'] = 'in';
$string['cssunit_percent'] = '%';
$string['cssunit_px'] = 'px';
$string['cssweight'] = 'Weight';
$string['cssweightbold'] = 'Bold';
$string['cssweightlighter'] = 'Lighter';
$string['currentsection'] = 'This topic';
$string['currentsummary'] = 'Current:';
$string['customcolor'] = 'Own colour {$a}';
$string['customise'] = 'Customise';
$string['defaultlook'] = 'Default look';
$string['defaultlook_desc'] = 'Look of courses without an own choice.';
$string['defaultscope'] = 'Default scope';
$string['defaultscope_help'] = 'Default scope used to define the pages on which the tab menu is printed. The SCORM Player scope require the Modules scope.';
$string['defaultsectionsnavigation'] = 'Default value to sections navigation';
$string['defaultsectionsnavigation_help'] = 'Default value used in courses to define the "Uses sections navigation" feature. This can be overwrite for each course.';
$string['designpreview_help'] = 'Tip: click a tab in the preview to design it individually.';
$string['designs'] = 'Designs';
$string['designs_change'] = 'change';
$string['designs_choose'] = 'Choose a design';
$string['designs_desc'] = 'Ready-made designs offered to the teachers as first step. One design per line: key|Name|look key|palette key|large tabs (0 or 1)|description|group. The group is optional: classic, primary (primary school) or game (gamification); without it scenes are "game", all others "classic". Leave look or palette empty for the standard look or the standard colours.';
$string['device_desktop'] = 'Computer';
$string['device_phone'] = 'Phone';
$string['device_tablet'] = 'Tablet';
$string['displaymode'] = 'Display mode';
$string['displaymode_collapsible'] = 'Default collapsible';
$string['displaymode_help'] = 'Define how to display the content of sections';
$string['displaymode_list'] = 'Default list';
$string['displaymode_summary'] = 'Default summary';
$string['editdesignspalettes'] = 'Edit designs and palettes';
$string['enableanchorposition'] = 'Enable anchor position';
$string['enableanchorposition_help'] = 'Use an anchor to navigate to the top of tabs when click in a tab.';
$string['enablecustomstyles'] = 'Enable custom styles';
$string['enablecustomstyles_help'] = 'Enable font color, background color and other custom tab styles in the sections configuration.';
$string['error_nosectioninfo'] = 'The indicated topic have not information';
$string['finetuning'] = 'More settings';
$string['firsttabtext'] = 'Text of the first tab in sublevel';
$string['firsttabtext_help'] = 'If this tab has sublevels, this will be the text of the first tab';
$string['font_theme'] = 'Font of the theme';
$string['fontcolor'] = 'Font color';
$string['fontcolor_help'] = 'Used to change the tab font color. The value can be a color in a CSS valid representation, for example: <ul><li>Hexadecimal: #ffffff</li><li>RGB: rgb(0,255,0)</li><li>Name: green</li></ul>';
$string['fonts'] = 'Fonts for tabs';
$string['fonts_desc'] = 'Fonts teachers can choose for the tabs. One font per line: key|Name|font-family list, e.g. <code>primary|Primary school font|\'ByDS Lesen Round\', sans-serif</code>. The font must be provided by the theme. The key consists of lower-case letters, digits and underscores.';
$string['fontsize'] = 'Size:';
$string['fontweight'] = 'Weight:';
$string['hidden_message'] = 'The section <em>{$a}</em> is not currently available.';
$string['hiddensections'] = 'Hidden sections';
$string['hiddensections_help'] = 'Hidden sections can be displayed to students as \'not available\' on the course page, kept completely hidden or shown in collapsed form with available message.';
$string['hiddensectionshelp'] = 'Hidden sections are shown in collapsed form with available message';
$string['hiddentabsbar'] = 'The tabs are set to be hidden. They will not be seen when not in edit mode.';
$string['hidefromothers'] = 'Hide topic';
$string['hidetabsbar'] = 'Hide tabs bar';
$string['hidetabsbar_help'] = 'Hide tabs bar in the course page. The navigation is with the sections navbar.';
$string['icon_award'] = 'Award';
$string['icon_bolt'] = 'New';
$string['icon_book'] = 'Book';
$string['icon_calculator'] = 'Calculator';
$string['icon_calendar'] = 'Calendar';
$string['icon_camera'] = 'Camera';
$string['icon_check'] = 'Done';
$string['icon_checklist'] = 'Checklist';
$string['icon_clipboard'] = 'Task';
$string['icon_clock'] = 'Clock';
$string['icon_code'] = 'Coding';
$string['icon_comments'] = 'Conversation';
$string['icon_compass'] = 'Compass';
$string['icon_file'] = 'File';
$string['icon_flag'] = 'Goal';
$string['icon_flask'] = 'Experiment';
$string['icon_globe'] = 'Globe';
$string['icon_graduation'] = 'Graduation';
$string['icon_group'] = 'Group';
$string['icon_headphones'] = 'Listening';
$string['icon_home'] = 'Start';
$string['icon_image'] = 'Picture';
$string['icon_language'] = 'Language';
$string['icon_laptop'] = 'Computer';
$string['icon_leaf'] = 'Nature';
$string['icon_lightbulb'] = 'Idea';
$string['icon_music'] = 'Music';
$string['icon_pen'] = 'Pen';
$string['icon_play'] = 'Video';
$string['icon_question'] = 'Question';
$string['icon_search'] = 'Search';
$string['icon_shapes'] = 'Shapes';
$string['icon_smile'] = 'Smile';
$string['icon_star'] = 'Star';
$string['icon_thumbsup'] = 'Thumbs up';
$string['icon_trophy'] = 'Trophy';
$string['icon_user'] = 'Person';
$string['increasesections'] = 'Add a section after the currently selected section';
$string['index'] = 'Index';
$string['invalidcolor'] = 'Enter a colour in the form #RRGGBB.';
$string['invalidjsonstyles'] = 'Styles configuration is not valid, fails with: {$a}';
$string['invalidlines'] = 'Invalid lines: {$a}';
$string['layout'] = 'Tabs:';
$string['layout_default'] = 'top';
$string['layout_vertical'] = 'left';
$string['legend_actions'] = 'Click a colour = skip or use again · Drag = change the order';
$string['legend_number'] = 'Number = tab';
$string['legend_skipped'] = 'skipped';
$string['level'] = 'Level';
$string['level_help'] = 'Change the tab level.';
$string['look_standard'] = 'Standard';
$string['look_standard_desc'] = 'Tabs as usual in Moodle';
$string['lookactive'] = 'Active';
$string['lookadd'] = 'Create look';
$string['lookcopy'] = 'Copy look';
$string['lookcss'] = 'CSS';
$string['lookcss_forbidden'] = 'The CSS contains forbidden content. Not allowed are images and external files (url(), image-set(), @import), backslashes, "<" and at-rules other than @media, @supports and @container.';
$string['lookcss_help'] = 'CSS that shapes the tabs and the content area. It is nested automatically in the look class, write selectors relative to the tabs container, e.g. <code>.nav-link { border-radius: 14px; }</code>.

Useful hooks:

* Colours of each tab: <code>var(--ot-c)</code>, <code>var(--ot-c-text)</code>, <code>var(--ot-l)</code>, <code>var(--ot-l-text)</code>, <code>var(--ot-inner)</code>
* Main tabs: <code>.format_onetopic-tabs > .nav-item > .nav-link</code>, open tab: <code>.nav-link.active</code>
* Subtabs: <code>.nav-item.subtopic</code>, content area: <code>.onetopic-tab-body</code>
* Vertical tabs: <code>&.verticaltabs</code>

Only colours, gradients and patterns are allowed: no images, no external files.';
$string['lookcss_toolong'] = 'The CSS is too long.';
$string['lookcss_unbalanced'] = 'The braces, comments or strings of the CSS are not balanced.';
$string['lookdeleteconfirm'] = 'Delete the look "{$a}"? Courses using it get the default look.';
$string['lookdeleted'] = 'The look has been deleted.';
$string['lookdescription'] = 'Short description';
$string['lookedit'] = 'Edit look';
$string['lookid'] = 'Key';
$string['lookid_exists'] = 'A look with this key already exists.';
$string['lookid_help'] = 'Unique key of the look, stored in the courses. It consists of lower-case letters, digits and underscores, starts with a letter and cannot be changed later.';
$string['lookid_invalid'] = 'Use lower-case letters, digits and underscores only, starting with a letter.';
$string['lookimages'] = 'Images of the look';
$string['lookimages_help'] = 'Images (SVG, PNG, WebP, JPG, GIF, max. 1 MB each) the CSS of the look uses with the placeholder {{img:filename.svg}}, e.g. background: {{img:island.svg}} center / cover; SVG images are cleaned of scripts and external references when they are saved.';
$string['lookinactive'] = 'inactive';
$string['lookname'] = 'Name';
$string['looks_scenes'] = 'Scenes';
$string['looks_scenes_hint'] = 'The tabs become objects of a picture, a section opens as a sheet.';
$string['looks_shapes'] = 'Shapes';
$string['looks_shapes_hint'] = 'The shape of the tabs, the section is shown below.';
$string['looksaved'] = 'The look has been saved.';
$string['lookscene'] = 'Scene';
$string['lookscene_help'] = 'In a scene the tabs become objects of a picture, e.g. books on a shelf. On the course page a section opens as a sheet above the picture and can be closed. The tabs are always on top.';
$string['lookscenehint'] = 'Hint for learners';
$string['lookselected'] = 'selected:';
$string['looksexport'] = 'Export design package (ZIP)';
$string['looksimport'] = 'Import design package';
$string['looksimported'] = 'Imported looks: {$a->imported}, skipped: {$a->skipped}.';
$string['looksimportfile'] = 'Design package (ZIP) or look file (JSON)';
$string['looksimportfile_help'] = 'A file exported from this page, also from another site.';
$string['looksimportoverwrite'] = 'Replace looks with the same key';
$string['looksortorder'] = 'Sort order';
$string['lookusedby'] = 'Used in the design "{$a}"';
$string['lookvertical'] = 'Always vertical';
$string['lookvertical_help'] = 'The tabs are always shown vertically with this look, also if the course uses horizontal tabs.';
$string['lookvertical_hint'] = 'With this design the arrangement of the tabs is fixed.';
$string['managelooks'] = 'Tab looks (Onetopic)';
$string['managelooks_desc'] = 'Looks define the shape of the tabs. Scenes show the tabs as objects of a picture. Whole designs can be imported and exported as package.';
$string['managetabicons'] = 'Manage tab icons';
$string['managetabicons_desc'] = 'Icons teachers can show in front of the tab titles. Folders group the icons, the file name is the name to search for (e.g. Apple.svg). A ZIP file can be uploaded and unzipped in the file manager.';
$string['migratecssstyles'] = 'Styles';
$string['migratestyles'] = 'Migrate styles';
$string['migratestylesaction'] = 'Migrate styles';
$string['migratestylesall'] = 'Show all sections';
$string['migratestylesconfirm'] = 'Are you sure you want to migrate the styles? This action will migrate the styles from the old format to the new one, and it cannot be undone. Old styles will also be kept for compatibility.';
$string['migratestylesdone'] = 'Styles migration completed successfully.';
$string['migratestyleslimit'] = 'The number of records to be displayed on screen has been exceeded. Only the first {$a} records are displayed.';
$string['migratestylesnothing'] = 'There are no styles to migrate.';
$string['migratestylesonlytochange'] = 'Show only the sections that are pending migration';
$string['migratewillbemigrated'] = 'Will be migrated';
$string['migrationpagehelp'] = 'You can use the following page to review which styles exist in the old control: <a href="{$a}" target="_blank">Migration</a>. You can also use the automatic migration feature if there are styles that can be migrated. Styles cannot be migrated if the new property already exists in the database.';
$string['moveleft'] = 'Move to the left';
$string['moveright'] = 'Move to the right';
$string['movesectionto'] = 'Move current topic';
$string['movesectionto_help'] = 'Move current topic to left/right of selected topic';
$string['nolooks'] = 'There are no looks yet. Create a look or import a look file.';
$string['nomigratestyles'] = 'There are no styles to migrate.';
$string['optional'] = 'optional';
$string['otherpalettes'] = 'More palettes';
$string['owncolor'] = 'Own colour';
$string['owncolors_disabled'] = 'Own colours are not provided on this site (set by the administration).';
$string['ownstyles_info'] = '{$a} tabs are designed individually and differ from the design.';
$string['page-course-view-topics'] = 'Any course main page in onetopic format';
$string['page-course-view-topics-x'] = 'Any course page in onetopic format';
$string['palette_adjust'] = 'Adjust palette';
$string['palette_adjust_hint'] = 'Skip colours, change the order, swap light and strong';
$string['palette_custom'] = 'Own palette';
$string['palette_custom_help'] = 'Pick up to eight colours. The light tones are calculated automatically.';
$string['palette_empty'] = 'The palette has no colours left.';
$string['palette_inuse'] = 'in use';
$string['palette_order'] = 'Order';
$string['palette_order_title'] = 'Reorder with the keyboard: select a colour, then move it with the arrow buttons';
$string['palette_orderdone'] = 'Done';
$string['palette_recommended'] = 'matches the design';
$string['palette_swap'] = 'Swap light and strong colours';
$string['palette_swapshort'] = 'Light/Strong';
$string['palette_usenamed'] = 'Use palette {$a}';
$string['palettes'] = 'Palettes';
$string['palettes_desc'] = 'Palettes teachers can choose for the tabs. One palette per line: key|Name|colours|group. Colours are separated by spaces, either as strong colour (#RRGGBB) or as pair of strong and light colour (#RRGGBB/#RRGGBB). The group is optional: calm, pastel or bright.';
$string['palgroup_bright'] = 'Bright & cheerful';
$string['palgroup_calm'] = 'Calm & natural';
$string['palgroup_other'] = 'More';
$string['palgroup_own'] = 'Own colours';
$string['palgroup_pastel'] = 'Soft & pastel';
$string['plugin_description'] = 'Course sections are displayed separately in tabs.';
$string['pluginname'] = 'Onetopic format';
$string['previewcontent'] = 'Content of the open section';
$string['previewdevice'] = 'Width of the preview';
$string['privacy:metadata'] = 'The Onetopic format plugin does not store any personal data.';
$string['quick_hint'] = 'applies to tabs and course content';
$string['radius_look'] = 'as design';
$string['radius_round'] = 'round';
$string['radius_soft'] = 'rounded';
$string['radius_square'] = 'square';
$string['readable'] = 'readable';
$string['readable_info'] = 'The font colour is chosen automatically to be readable.';
$string['relatedsettings'] = 'Related settings';
$string['resetall'] = 'Reset everything to standard';
$string['resetall_desc'] = 'Removes design, colours, font, border and the styles, icons and backgrounds of all tabs. Only "Save changes" applies it, "Undo" brings everything back.';
$string['samplesubtab'] = 'Sample subtab {$a}';
$string['scope_mod'] = 'Modules';
$string['scope_scorm'] = 'SCORM Player';
$string['sectionname'] = 'Topic';
$string['sectionsnavigation_both'] = 'At top and bottom section';
$string['sectionsnavigation_bottom'] = 'Only at the bottom';
$string['sectionsnavigation_not'] = 'Not use';
$string['sectionsnavigation_sitelevel'] = 'Use the default site value';
$string['sectionsnavigation_slides'] = 'Like slides';
$string['sectionsnavigation_support'] = 'Only if theme not support the "uses course index" feature';
$string['selectcolor'] = 'Select color';
$string['setcolor'] = 'Set color';
$string['settingsheaderappearance'] = 'Tab appearance in courses';
$string['settingsheaderappearance_desc'] = 'What teachers can choose on the page "Course design". Precedence: default tab styles, course colours, look, styles of a section. <a href="{$a}">Manage looks</a>';
$string['settingsheaderdefault'] = 'Default course settings';
$string['settingsheaderstyles'] = 'Default tabs styles';
$string['showfromothers'] = 'Show topic';
$string['single_hint'] = 'Click a colour. All tabs get it.';
$string['size_large'] = 'large';
$string['size_normal'] = 'normal';
$string['size_xlarge'] = 'very large';
$string['stylesclear'] = 'Remove own design of all tabs';
$string['stylesclear_desc'] = 'Afterwards all tabs look like the chosen design again. Icons are kept.';
$string['subtopictoright'] = 'Move to right as subtopic';
$string['summary_colors'] = '{$a} colours';
$string['summary_look'] = '{$a}';
$string['swatch_move'] = '{$a}: select to move';
$string['swatch_pick'] = 'Choose {$a}';
$string['swatch_skipped'] = '{$a}: skipped';
$string['swatch_tab'] = '{$a->color}: tab {$a->tab}';
$string['swatch_use'] = '{$a->color} – use palette {$a->palette}';
$string['tabappearance'] = 'Tab appearance';
$string['tabborder'] = 'Border:';
$string['tabborder_hint'] = 'Border and corners apply to all tabs. "As design" keeps the shape of the design.';
$string['tabborderstyle'] = 'Line:';
$string['tabcolormode'] = 'Colours';
$string['tabcolormode_help'] = 'Standard keeps the colours of the site. One colour colours all tabs alike. With a palette the tabs take its colours in sequence. Subtabs use the colour of their main tab. The font colour is chosen automatically, so the tabs stay readable.';
$string['tabcolormode_none'] = 'No colour';
$string['tabcolormode_sequence'] = 'Colourful (palette)';
$string['tabcolormode_single'] = 'One colour';
$string['tabcontent'] = 'Content area';
$string['tabcontent_fill'] = 'Fill';
$string['tabcontent_frame'] = 'Frame only';
$string['tabcontent_help'] = '"Frame only" keeps the content area white with a frame in the colour of the open tab, so it is clear what belongs together. "Fill" colours the whole content area in a light tone.';
$string['tabfont'] = 'Font';
$string['tabfont_help'] = 'Font of the tabs.';
$string['tabicon'] = 'Icon';
$string['tabicon_none'] = 'no icon';
$string['tabicon_search'] = 'Search icon, e.g. book, star, music';
$string['tabiconremove'] = 'Remove icon';
$string['tabicons'] = 'Icons';
$string['tabicons_help'] = 'SVG, PNG, WebP, JPG or GIF, max. 1 MB each. SVG images are cleaned of scripts and external references when they are saved.';
$string['tabiconselect'] = 'Select icon';
$string['tablabelactive'] = 'Active tab';
$string['tablabeldefault'] = 'Default tab {$a}';
$string['tablabeldisabled'] = 'Disabled';
$string['tablabelhighlighted'] = 'Highlighted';
$string['tablabelparent'] = 'Parent tab';
$string['tablarge'] = 'Large tabs';
$string['tablarge_help'] = 'Larger tabs, easier to tap. Subtabs stay a little smaller.';
$string['tablook'] = 'Tab shape';
$string['tablook_help'] = 'Shape and style of the tabs, defined by the site administration.';
$string['tabmode_inherit'] = 'Like all tabs';
$string['tabmode_own'] = 'Own colours and borders';
$string['tabradius'] = 'Corners:';
$string['tabschoolfont'] = 'Primary school font';
$string['tabschoolfont_desc'] = 'Tabs and course content in ByDS Lesen round';
$string['tabsectionbackground'] = 'Section content background';
$string['tabsectionbackground_help'] = 'Used to change the background of the section content. The value can be a color in a CSS valid representation, for example: <ul><li>Hexadecimal: #ffffff</li><li>RGB: rgb(0,255,0)</li><li>Name: green</li></ul>
It can also be a URL attribute and other CSS background options.';
$string['tabstylebuttons_help'] = 'Click on each button to configure the appearance of the tab in each of its possible states.';
$string['tabstyleclear'] = 'Clear styles';
$string['tabstyles'] = 'Tab styles';
$string['tabstyles_help'] = 'Set the styles for the differents tab states.';
$string['tabstylesdisplay'] = 'Show/hide tab style options';
$string['tabstylesdisplay_help'] = 'The styles that are edited apply only to the tab in this section and to the child tabs when applicable. The entire bar is shown as an example of the different states that the tab can go through, but they will all be on the tab itself.';
$string['tabstyleserrorjsoninvalid'] = 'Invalid JSON format';
$string['tabstylesetactive'] = 'Set Active';
$string['tabstylesetchildindex'] = 'Set Child index';
$string['tabstylesetchilds'] = 'Set Childs';
$string['tabstylesetdefault'] = 'Set Default';
$string['tabstylesetdisabled'] = 'Set Disabled';
$string['tabstylesethighlighted'] = 'Set Highlighted';
$string['tabstylesethover'] = 'Set Hover';
$string['tabstylesetparent'] = 'Set Parent';
$string['tabstylesset'] = 'Set styles';
$string['tabstylestitle'] = 'Tab styles';
$string['tabsview'] = 'Tabs view';
$string['tabsview_courseindex'] = 'Embedded course index';
$string['tabsview_default'] = 'By default';
$string['tabsview_help'] = 'By default: is the traditional view.<br />
Vertically: show tabs in vertical direction. Tabs on the left and content on the right.<br />
Vertically including childs: show tabs in vertical direction, including the child tabs. Tabs on the left and content on the right.<br />
One single line: all tabs are displayed in a single line with horizontal scroll. Useful if too many tabs are used.';
$string['tabsview_oneline'] = 'Only one line';
$string['tabsview_vertical'] = 'Vertically';
$string['tabsview_verticalall'] = 'Vertically including childs';
$string['templatetopic'] = 'Use topic summary as template';
$string['templatetopic_help'] = 'This option is used in order to use the summary topic as a template. If it is used as template, you can include the resources in the content, not only as tradicional moodle\'s lists. <br />In order to include a resource, write the resource name between double brackets, for example: [[News forum]]. This functionality is similar to activity name filter, however, it is different because the user can chose if included the resource icon and decide than activities are be included.';
$string['templatetopic_icons'] = 'Show icon in resource links in summary';
$string['templatetopic_icons_help'] = 'This option defines if the icons are displayed in the summary when it is a template.';
$string['templetetopic_list'] = 'Yes, use the summary as template, list the resources that are not referenced';
$string['templetetopic_not'] = 'No, display as default';
$string['templetetopic_single'] = 'Yes, use the summary as template';
$string['thistab'] = 'Design a single tab';
$string['thistab_help'] = 'By default a tab looks as defined for the course. Its own styles take precedence over the course colours. The background settings apply to the content area of the section.';
$string['thistab_hint'] = 'Click the tab in the preview on the left that you want to design differently.';
$string['togglemenu'] = 'Toggle menu';
$string['topicslabel'] = 'Topics';
$string['undo'] = 'Undo';
$string['usecourseindexsite'] = 'Use the default site value';
$string['useoldstylescontrol'] = 'Use legacy styles control';
$string['useoldstylescontrol_help'] = 'Use legacy style controls. This option is only available for compatibility with older versions of the plugin and will be removed in the future in favor of using only the new style editor.';
$string['usescourseindex'] = 'Uses course index';
$string['usescourseindex_help'] = 'Use the <em>course index</em> bar to navigate through the sections and resources';
$string['usessectionsnavigation'] = 'Uses sections navigation';
$string['usessectionsnavigation_help'] = 'Show buttons for navigate to next or previous section.';

// Deprecated since Moodle 4.0.
$string['disable'] = 'Disable';
$string['disableajax'] = 'Asynchronous edit actions';
$string['disableajax_help'] = 'Use this action in order to move resources between topic tabs. It only disables the asynchronous actions in current session, it is not permanently.';
$string['enable'] = 'Enable';
$string['utilities'] = 'Tabs edition utilities';

// Deprecated since Moodle 4.3.
$string['duplicate'] = 'Duplicate';
$string['duplicate_confirm'] = 'Are you sure you want to duplicate the current topic? The task can take a while depending on the amount of resources.';
$string['duplicatesection'] = 'Duplicate current topic';
$string['duplicatesection_help'] = 'Used to duplicate the resources of current topic in a new topic';
$string['duplicating'] = 'Duplicating';
$string['progress_counter'] = 'Duplicating activities ({$a->current}/{$a->size})';
$string['progress_full'] = 'Duplicating topic';
$string['rebuild_course_cache'] = 'Rebuild course cache';
$string['weight_bold'] = 'bold';
$string['weight_normal'] = 'normal';
