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
 * This file contains class for render the header in the course format onetopic.
 *
 * @package   format_onetopic
 * @copyright 2023 David Herney - https://bambuco.co
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_onetopic;

use core_courseformat\output\local\content as content_base;
use course_modinfo;
use format_onetopic\local\appearance;
use format_onetopic\local\appearance_settings;

/**
 * Class used to render the header content in each course page.
 *
 *
 * @package   format_onetopic
 * @copyright 2016 David Herney - https://bambuco.co
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class header implements \core\output\renderable, \core\output\templatable {
    /**
     * @var \format_onetopic
     */
    private $format;

    /**
     * @var appearance|null Course-wide tab appearance, loaded on first use.
     */
    private ?appearance $appearance = null;

    /**
     * @var array Unsaved section format options of the design preview, keyed by section ID.
     */
    private array $sectionoverrides = [];

    /**
     * @var int|null Section opened in the design preview, null on the course page.
     */
    private ?int $previewsection = null;

    /**
     * @var int|null Unsaved tabs view of the design preview, null on the course page.
     */
    private ?int $previewtabsview = null;

    /**
     * Constructor.
     *
     * @param \format_onetopic $format Course format instance.
     */
    public function __construct(\format_onetopic $format) {
        $this->format = $format;
    }

    /**
     * Creates a header for the preview on the course design page, using unsaved values.
     *
     * @param \format_onetopic $format Course format instance.
     * @param appearance $appearance Unsaved course-wide appearance.
     * @param array $sectionoverrides Unsaved section format options, keyed by section ID.
     * @param int $section Number of the section opened in the preview.
     * @param int $tabsview Unsaved tabs view, one of the TABSVIEW_* constants of the course format.
     * @return self
     */
    public static function for_preview(
        \format_onetopic $format,
        appearance $appearance,
        array $sectionoverrides,
        int $section,
        int $tabsview
    ): self {
        $header = new self($format);
        $header->appearance = $appearance;
        $header->sectionoverrides = $sectionoverrides;
        $header->previewsection = $section;
        $header->previewtabsview = $tabsview;
        return $header;
    }

    /**
     * Returns the tabs view to use, see {@see appearance::effective_tabsview()}.
     *
     * @return int One of the TABSVIEW_* constants of the course format.
     */
    private function get_tabsview(): int {
        $tabsview = $this->previewtabsview ?? (int)$this->format->get_course()->tabsview;
        return $this->get_appearance()->effective_tabsview($tabsview);
    }

    /**
     * Exports the tabs for the preview on the course design page.
     *
     * @param \core\output\renderer_base $output Renderer.
     * @return array Template data for format_onetopic/design_preview.
     */
    public function export_preview(\core\output\renderer_base $output): array {
        $course = $this->format->get_course();
        $tabs = $this->get_tabs($this->format->get_modinfo(), $output);
        $activetab = $tabs->get_active();
        if ($activetab && !$activetab->has_childs()) {
            $this->add_sample_subtabs($activetab);
        }
        $verticalall = $this->get_tabsview() == \format_onetopic::TABSVIEW_VERTICALALL;
        $secondrow = $tabs->get_secondlist();

        $sectionoptions = [];
        if ($activetab) {
            $sectionoptions = array_merge(
                $this->format->get_format_options($activetab->section),
                $this->sectionoverrides[$activetab->id] ?? []
            );
        }
        $background = clean_param((string)($sectionoptions['tabsectionbackground'] ?? ''), PARAM_NOTAGS);
        $appearance = $this->get_appearance();
        $innerbody = $activetab && $activetab->colorvars !== '' && $background === '';

        return [
            'tabsviewclass' => self::get_tabsview_class($this->get_tabsview()),
            'appearanceclasses' => $appearance->get_container_classes(),
            'appearancestyle' => $appearance->get_container_style() . ($activetab ? $activetab->colorvars : ''),
            'tabs' => $tabs->get_list(),
            'hassubtabs' => $verticalall,
            'hassecondrow' => !$verticalall && count($secondrow->tabs) > 0,
            'secondrow' => $secondrow,
            'activetabid' => $activetab ? $activetab->id : null,
            'activetabtitle' => $activetab ? self::get_plain_title($activetab) : '',
            // A raw "<" would end the style element. The CSS escape keeps the character for content.
            'cssstyles' => str_replace('<', '\\3C ', $tabs->get_allcssstyles()),
            'tabsectionbackground' => $background !== '' ? 'background: ' . $background . ';' : '',
            'innerbody' => $innerbody,
            'innerbodyvars' => $innerbody ? $activetab->colorvars : '',
        ];
    }

    /**
     * Adds an index tab and two sample subtabs to the opened tab of the preview, so subtabs can always be designed.
     *
     * @param singletab $parent Opened main tab without subtabs.
     */
    private function add_sample_subtabs(singletab $parent): void {
        $index = new singletab(
            $parent->section,
            get_string('index', 'format_onetopic'),
            null,
            '',
            null,
            '',
            'tab_level_1 tab_initial format_onetopic-sampletab'
        );
        $index->selected = true;
        $parent->add_child($index);
        foreach ([1, 2] as $number) {
            $text = get_string('samplesubtab', 'format_onetopic', $number);
            $parent->add_child(new singletab(
                $parent->section,
                $text,
                null,
                $text,
                null,
                '',
                'tab_level_1 format_onetopic-sampletab'
            ));
        }
        foreach ($parent->get_childs()->get_all() as $child) {
            $child->colorvars = $parent->colorvars;
        }
    }

    /**
     * Returns the title of a tab as plain text, e.g. for looks that show it on the content area.
     *
     * @param singletab $tab Tab.
     * @return string Plain text.
     */
    private static function get_plain_title(singletab $tab): string {
        return trim(html_entity_decode(strip_tags((string)$tab->content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Returns the CSS classes of the tabs container for a tabs view.
     *
     * @param int $tabsview One of the TABSVIEW_* constants of the course format.
     * @return string Classes.
     */
    private static function get_tabsview_class(int $tabsview): string {
        switch ($tabsview) {
            case \format_onetopic::TABSVIEW_VERTICAL:
            case \format_onetopic::TABSVIEW_COURSEINDEX:
                return 'verticaltabs';
            case \format_onetopic::TABSVIEW_VERTICALALL:
                return 'verticaltabs verticalalltabs';
            case \format_onetopic::TABSVIEW_ONELINE:
                return 'onelinetabs';
            default:
                return 'defaulttabs';
        }
    }

    /**
     * Export this data so it can be used as the context for a mustache template (core/inplace_editable).
     *
     * @param \core\output\renderer_base $output typically, the renderer that's calling this function
     * @return stdClass data context for a mustache template
     */
    public function export_for_template(\core\output\renderer_base $output) {
        global $PAGE, $CFG, $OUTPUT;

        $format = $this->format;
        $course = $format->get_course();

        $firstsection = ($course->realcoursedisplay == COURSE_DISPLAY_MULTIPAGE) ? 1 : 0;
        $currentsection = $format->get_sectionnum();
        $tabsviewtype = $this->get_tabsview();

        $tabslist = [];
        $secondtabslist = null;
        $tabscssstyles = '';
        $activetab = null;

        if (
            $tabsviewtype != \format_onetopic::TABSVIEW_COURSEINDEX &&
            ($format->show_editor() || !$course->hidetabsbar)
        ) {
            $tabs = $this->get_tabs($format->get_modinfo(), $output);
            $tabslist = $tabs->get_list();
            $secondtabslist = $tabs->get_secondlist($firstsection ? $currentsection - 1 : $currentsection);
            $tabscssstyles = $tabs->get_allcssstyles();
            $activetab = $tabs->get_active();
        }

        $tabsview = self::get_tabsview_class($tabsviewtype);

        foreach (\format_onetopic::$formatmsgs as $key => $msg) {
            if (is_string($msg)) {
                \format_onetopic::$formatmsgs[$key] = (object)['message' => $msg];
            }
        }

        $format->hastopictabs = count($tabslist) > 0;

        $courseindex = '';
        $hassubtabs = false;
        if ($tabsviewtype == \format_onetopic::TABSVIEW_COURSEINDEX) {
            $renderer = $format->get_renderer($PAGE);
            $courseindex = $renderer->render_from_template('core_courseformat/local/courseindex/drawer', []);
            $hassecondrow = false;
            $hastopictabs = true;
        } else if ($tabsviewtype == \format_onetopic::TABSVIEW_VERTICALALL) {
            $hastopictabs = $format->hastopictabs;
            $hassecondrow = false;
            $hassubtabs = true;

            foreach ($tabslist as $tab) {
                if (isset($tab->secondrow) && is_array($tab->secondrow)) {
                    foreach ($tab->secondrow as $skey => $secondtab) {
                        if (!$secondtab->id) {
                            // Remove the index to avoid conflicts with the main tabs.
                            unset($tab->secondrow[$skey]);
                        }
                    }

                    $tab->secondrow = array_values($tab->secondrow);
                }
            }
        } else {
            $hastopictabs = $format->hastopictabs;
            $hassecondrow = is_object($secondtabslist) && count($secondtabslist->tabs) > 0;
        }
        $format->hassecondrow = $hassecondrow;

        $tabsectionbackground = '';
        $subtabsectionbackground = '';
        if ($activetab) {
            $formatoptions = course_get_format($course)->get_format_options($activetab->section);
            $tabsectionbackground = $formatoptions['tabsectionbackground'] ?? '';
            $subtabsectionbackground = '';

            // If the tabsectionbackground is not defined in the section check the parent section.
            if ($currentsection != $activetab->section) {
                $activesubtab = $activetab->get_childs()->get_active();

                if ($activesubtab) {
                    $formatoptionssub = course_get_format($course)->get_format_options($activesubtab->section);
                } else {
                    $formatoptionssub = course_get_format($course)->get_format_options($currentsection);
                }

                $subtabsectionbackground = $formatoptionssub['tabsectionbackground'] ?? '';

                if (!empty($subtabsectionbackground)) {
                    $subtabsectionbackground = clean_param($subtabsectionbackground, PARAM_NOTAGS);
                    $subtabsectionbackground = 'background: ' . $subtabsectionbackground . ';';
                }
            }
        }

        if (!empty($tabsectionbackground)) {
            $tabsectionbackground = clean_param($tabsectionbackground, PARAM_NOTAGS);
            $tabsectionbackground = 'background: ' . $tabsectionbackground . ';';
        }

        // The content area takes the colour of the open tab, unless the section defines its own background.
        $appearance = $this->get_appearance();
        $innerbody = $activetab && $activetab->colorvars !== '' && empty($tabsectionbackground);
        // In a scene the section opens as a sheet above the picture.
        if ($appearance->scene) {
            $PAGE->requires->js_call_amd('format_onetopic/scene', 'init');
        }

        $data = (object)[
            'uniqid' => $format->uniqid,
            'baseurl' => $CFG->wwwroot,
            'title' => $format->page_title(), // This method should be in the course_format class.
            'format' => $format->get_format(),
            'templatetopic' => $course->templatetopic,
            'withicons' => $course->templatetopic_icons,
            'hastopictabs' => $hastopictabs,
            'tabs' => $tabslist,
            'activetab' => $activetab,
            'hassecondrow' => $hassecondrow,
            'hassubtabs' => $hassubtabs,
            'secondrow' => $secondtabslist,
            'tabsviewclass' => $tabsview,
            'hasformatmsgs' => count(\format_onetopic::$formatmsgs) > 0,
            'formatmsgs' => \format_onetopic::$formatmsgs,
            'hidetabsbar' => ($course->hidetabsbar == 1 && $format->show_editor()),
            'sectionclasses' => '',
            'courseindex' => $courseindex,
            // A raw "<" would end the style element. The CSS escape keeps the character for content.
            // ">" is valid CSS and is kept.
            'cssstyles' => str_replace('<', '\\3C ', $tabscssstyles),
            'tabsectionbackground' => $tabsectionbackground,
            'subtabsectionbackground' => $subtabsectionbackground,
            'appearanceclasses' => $appearance->get_container_classes(),
            // The template escapes the hint.
            'scenehint' => $appearance->scene ? format_string(
                $appearance->scenehint,
                true,
                ['context' => \core\context\system::instance(), 'escape' => false]
            ) : '',
            // The colours of the open tab are also available to the content area, e.g. for looks.
            'appearancestyle' => $appearance->get_container_style() . ($activetab ? $activetab->colorvars : ''),
            'innerbody' => $innerbody,
            'innerbodyvars' => $innerbody ? $activetab->colorvars : '',
            'activetabtitle' => $activetab ? self::get_plain_title($activetab) : '',
        ];

        $initialsection = null;

        // General section if non-empty and course_display is multiple.
        if ($course->realcoursedisplay == COURSE_DISPLAY_MULTIPAGE) {
            // Load the section 0 and export data for template.
            $modinfo = $format->get_modinfo();
            $section0 = $modinfo->get_section_info(0);
            $sectionclass = $format->get_output_classname('content\\section');
            $section = new $sectionclass($format, $section0);

            $sectionoutput = new \format_onetopic\output\renderer($PAGE, null);
            $initialsection = $section->export_for_template($sectionoutput);
        }

        $data->initialsection = $initialsection;

        // Load the JS module.
        $params = [
            'formattype' => $tabsviewtype,
            'icons' => [
                'left' => $OUTPUT->pix_icon('t/collapsed_rtl', ''),
                'right' => $OUTPUT->pix_icon('t/collapsed', ''),
            ],
        ];

        // Include course format js module.
        $PAGE->requires->js_call_amd('format_topics/mutations', 'init');
        $PAGE->requires->js_call_amd('format_topics/section', 'init');
        $PAGE->requires->js_call_amd('format_onetopic/main', 'init', $params);

        return $data;
    }

    /**
     * Return an array of tabs to display.
     *
     * @param course_modinfo $modinfo the current course modinfo object
     * @param \core\output\renderer_base $output typically, the renderer that's calling this function
     * @return \format_onetopic\tabs an object with tabs information
     */
    private function get_tabs(course_modinfo $modinfo, \core\output\renderer_base $output): \format_onetopic\tabs {
        global $section;

        if ($section && $section > 0) {
            $displaysection = $section;
        } else {
            $displaysection = $this->format->get_sectionnum();
        }

        if ($this->previewsection !== null) {
            $displaysection = $this->previewsection;
        }

        if ($displaysection === null) {
            $displaysection = 0;
        }

        $course = $this->format->get_course();
        $sections = $modinfo->get_section_info_all();
        $numsections = count($sections);
        $enablecustomstyles = get_config('format_onetopic', 'enablecustomstyles');
        $anchortotabstree = get_config('format_onetopic', 'anchortotabstree');

        // Init custom tabs.
        $localsection = 0;

        $tabs = new \format_onetopic\tabs();
        $selectedparent = null;
        $parenttab = null;
        $firstsection = ($course->realcoursedisplay == COURSE_DISPLAY_MULTIPAGE) ? 1 : 0;
        $precedence = ['default', 'childs', 'childindex', 'active', 'parent', 'highlighted', 'disabled', 'hover'];

        while ($localsection < $numsections) {
            $inactivetab = false;
            $csstabstyles = '';

            if ($course->realcoursedisplay == COURSE_DISPLAY_MULTIPAGE && $localsection == 0) {
                $localsection++;
                continue;
            }

            $thissection = $sections[$localsection];

            // Can we view the section in question?
            if ((!$thissection->uservisible && $course->hiddensections == 1) || !empty($thissection->component)) {
                $localsection++;

                if (!empty($thissection->component) && $thissection->section == $displaysection) {
                    $subsectioncm = \mod_subsection\manager::create_from_id($course->id, $thissection->itemid);
                    $cm = $subsectioncm->get_coursemodule();

                    // Find the tab.
                    $childtab = $tabs->get_childbysection($cm->sectionnum);
                    if ($childtab) {
                        $childtab->selected = true;
                        $childtab->cssstyles = 'color: red;';

                        if ($childtab->parenttab) {
                            $childtab->parenttab->selected = true;
                        }
                    }
                }

                continue;
            }

            $formatoptions = course_get_format($course)->get_format_options($thissection);
            if (isset($this->sectionoverrides[$thissection->id])) {
                $formatoptions = array_merge($formatoptions, $this->sectionoverrides[$thissection->id]);
            }

            $sectionname = get_section_name($course, $thissection);
            $title = $sectionname;

            if (!$thissection->visible || !$thissection->available) {
                $title .= ': ' . get_string('hiddenfromstudents');
            }

            $tabicons = [];
            $customstyles = '';
            $level = 0;
            if (is_array($formatoptions)) {
                if ($enablecustomstyles) {
                    if (!empty($formatoptions['fontcolor'])) {
                        $customstyles .= 'color: ' . $formatoptions['fontcolor'] . '; ';
                    }

                    if (!empty($formatoptions['bgcolor'])) {
                        $customstyles .= 'background-color: ' . $formatoptions['bgcolor'] . '; ';
                    }

                    if (!empty($formatoptions['cssstyles'])) {
                        $customstyles .= $formatoptions['cssstyles'] . '; ';
                    }

                    $tabstyles = !empty($formatoptions['tabstyles']) ? @json_decode($formatoptions['tabstyles']) : null;
                    if (is_object($tabstyles)) {
                        $orderedtabs = new \stdClass();
                        foreach ($precedence as $type) {
                            if (property_exists($tabstyles, $type)) {
                                $orderedtabs->$type = $tabstyles->$type;
                            }
                        }

                        $onecss = '';
                        $cssparentid = '[data-tabid="' . $thissection->id . '"]';
                        $cssid = '#onetabid-' . $thissection->id . '';
                        $withunits = ['font-size', 'line-height', 'margin', 'padding', 'border-width', 'border-radius'];
                        $childsbackgroundcolor = null;
                        foreach ($orderedtabs as $type => $styles) {
                            $important = false;

                            switch ($type) {
                                case 'active':
                                    $onecss .= '#tabs-tree-start .nav-item' . $cssid . ' a.nav-link.active';
                                    $important = true;
                                    break;
                                case 'parent':
                                    $onecss .= '#tabs-tree-start .nav-item.haschilds' . $cssid . ' a.nav-link';
                                    break;
                                case 'highlighted':
                                    $onecss .= '#tabs-tree-start .nav-item.marker' . $cssid . ' a.nav-link';
                                    $important = true;
                                    break;
                                case 'disabled':
                                    $onecss .= '#tabs-tree-start .nav-item.disabled' . $cssid . ' a.nav-link';
                                    $important = true;
                                    break;
                                case 'hover':
                                    $onecss .= '#tabs-tree-start .nav-item' . $cssid . ' a.nav-link:hover,';
                                    $onecss .= '#tabs-tree-start .onetopic-tab-body' . $cssparentid
                                                . ' .nav-item.subtopic a.nav-link:hover';
                                    break;
                                case 'childs':
                                    $onecss .= '#tabs-tree-start .onetopic-tab-body' . $cssparentid
                                                . ' .nav-item.subtopic a.nav-link';
                                    break;
                                case 'childindex':
                                    $onecss .= '#tabs-tree-start .onetopic-tab-body' . $cssparentid . ' .nav-tabs' .
                                                    ' .nav-item.subtopic.tab_initial a.nav-link';
                                    break;
                                default:
                                    $onecss .= '#tabs-tree-start .nav-item' . $cssid . ' a.nav-link,';
                                    $onecss .= '#tabs-tree-start .onetopic-tab-body' . $cssparentid . ' a.nav-link';
                            }

                            $onecss .= '{';
                            $units = [];

                            // Check if exist units for some rules.
                            foreach ($styles as $key => $value) {
                                // Check if the key start with the units prefix.
                                if (strpos($key, 'unit-') === 0) {
                                    // Remove the prefix.
                                    $ownerkey = str_replace('unit-', '', $key);
                                    $units[$ownerkey] = $value;
                                    unset($styles->$key);
                                } else if ($key == 'tabicon') {
                                    $tabicons[$type] = $value;
                                    unset($styles->$key);
                                }
                            }

                            // Store background-color for active tabs to use in border CSS.
                            $activebackgroundcolor = null;
                            foreach ($styles as $key => $value) {
                                // Only plain property names and scalar values are allowed in the generated CSS.
                                $validname = preg_match('/^[-a-zA-Z]+$/', (string)$key);
                                if (!$validname || !is_scalar($value)) {
                                    continue;
                                }

                                // If exist a unit for the rule, apply it.
                                if (isset($units[$key])) {
                                    $value = $value . $units[$key];
                                } else if (in_array($key, $withunits)) {
                                    // If the rule need units, apply px by default.
                                    $value = $value . 'px';
                                }

                                // A value must not close the generated rule. Markup is escaped when the CSS is exported.
                                $value = str_replace(['{', '}'], '', $value);

                                // Capture background-color from any type that has it.
                                if ($key === 'background-color') {
                                    $activebackgroundcolor = $value;
                                    // Also capture child background color for parent tab border rules.
                                    if ($type === 'childs') {
                                        $childsbackgroundcolor = $value;
                                    }
                                }

                                if ($key == 'others') {
                                    $onecss .= $value . ';';
                                } else {
                                    $onecss .= $key . ':' . $value . ($important ? '!important' : '') . ';';
                                }
                            }

                            $onecss .= '} ';

                            // Add border CSS for .format_onetopic-tabs when this tab is active.
                            // Apply the border to the tabs container when this specific tab is active.
                            // Only generate CSS if a background color is defined.
                            if (!empty($activebackgroundcolor) && ($type === 'active' || $type === 'default')) {
                                // Add border bottom for horizontal tabs.
                                $onecss .= '#tabs-tree-start:has(#onetabid-' . $thissection->id . ' a.nav-link.active) ';
                                $onecss .= '.format_onetopic-tabs { ';
                                $onecss .= 'border-bottom: 2px solid ' . $activebackgroundcolor . ' !important; ';
                                $onecss .= 'padding-bottom: 1px; ';
                                $onecss .= '} ';
                                $onecss .= '#onetabid-' . $thissection->id . ' .nav-link.active { ';
                                $onecss .= 'border-color: ' . $activebackgroundcolor . '; } ';
                                // Deny border for parent tab.
                                $onecss .= '#tabs-tree-start .tabs-wrapper .format_onetopic-tabs:has(';
                                $onecss .= '#onetabid-' . $thissection->id . '.haschilds a.nav-link.active) ';
                                $onecss .= '{ ';
                                $onecss .= 'border-bottom: 2px solid lightgray !important; ';
                                $onecss .= '} ';
                                // Add border left for vertical tabs.
                                $onecss .= '#tabs-tree-start.verticaltabs .tabs-wrapper';
                                $onecss .= ':has(#onetabid-' . $thissection->id . ' a.nav-link.active) ';
                                $onecss .= '.format_onetopic-tabs { ';
                                $onecss .= 'border-bottom: none !important; ';
                                $onecss .= '}';

                                // If this is a child tab (level 1) with its own background, override parent's child color.
                                if (isset($formatoptions['level']) && $formatoptions['level'] == 1) {
                                    // Override parent's child background color rule with this child's specific color.
                                    $onecss .= '#tabs-tree-start#tabs-tree-start#tabs-tree-start:has(';
                                    $onecss .= '#onetabid-' . $thissection->id . ' a.nav-link.active) ';
                                    $onecss .= '.onetopic-tab-body > ul.format_onetopic-tabs { ';
                                    $onecss .= 'border-bottom: 2px solid ' . $activebackgroundcolor . ' !important; ';
                                    $onecss .= 'padding-bottom: 1px !important; ';
                                    $onecss .= '} ';
                                }
                            }
                        }

                        // Add border for child tabs if parent defines childs background color.
                        // Generate this CSS after processing all style types for this section.
                        if (!empty($childsbackgroundcolor)) {
                            // Target the second row tabs when a child is active.
                            // Use multiple IDs and very specific path to maximize specificity beyond parent rule.
                            $childrule = '#tabs-tree-start#tabs-tree-start:has(.onetopic-tab-body';
                            $childrule .= $cssparentid . ' .nav-item.subtopic a.nav-link.active) ';
                            $childrule .= '.onetopic-tab-body' . $cssparentid . ' > ul.format_onetopic-tabs { ';
                            $childrule .= 'border-bottom: 2px solid ' . $childsbackgroundcolor . ' !important; ';
                            $childrule .= 'padding-bottom: 1px !important; ';
                            $childrule .= '} ';

                            $onecss .= $childrule;
                        }

                        $csstabstyles .= $onecss;
                    }
                }

                if (isset($formatoptions['level']) && $localsection > $firstsection) {
                    $level = $formatoptions['level'];
                }
            }

            $url = course_get_url($course, $localsection, ['anchortotabstree' => $anchortotabstree]);

            $specialclass = 'tab_position_' . $localsection . ' tab_level_' . $level;
            if ($course->marker == $localsection) {
                $specialclass .= ' marker ';
            }

            if (!$thissection->visible || !$thissection->available) {
                $specialclass .= ' dimmed disabled ';

                if (!$thissection->uservisible) {
                    $inactivetab = true;
                }
            }

            // Check if display available message is required.
            $availablemessage = null;
            if ($course->hiddensections == 2) {
                $availabilityclass = $this->format->get_output_classname('content\\section\\availability');
                $availability = new $availabilityclass($this->format, $thissection);
                $availabledata = $availability->export_for_template($output);

                if ($availabledata->hasavailability) {
                    $availablemessage = $output->render($availability);
                }
            }

            $newtab = new \format_onetopic\singletab(
                $localsection,
                $sectionname,
                $url,
                $title,
                $availablemessage,
                $customstyles,
                $specialclass
            );
            $newtab->active = !$inactivetab;
            $newtab->id = $thissection->id;
            $newtab->cssstyles = $csstabstyles;
            $newtab->icons = $tabicons;

            if ($displaysection == $localsection) {
                $newtab->selected = true;
            }

            if (is_array($formatoptions) && isset($formatoptions['level'])) {
                if ($formatoptions['level'] == 0 || $parenttab == null) {
                    $tabs->add($newtab);
                    $parenttab = $newtab;
                } else {
                    if (!$parenttab->has_childs()) {
                        $specialclasstmp = str_replace('tab_level_0', 'tab_level_1', $parenttab->specialclass);
                        $indextab = new \format_onetopic\singletab(
                            $parenttab->section,
                            $parenttab->content,
                            $parenttab->link,
                            $parenttab->title,
                            $parenttab->availablemessage,
                            (empty($parenttab->cssstyles) ? $parenttab->customstyles : ''),
                            $specialclasstmp
                        );

                        $prevsectionindex = $localsection - 1;
                        do {
                            $parentsection = $sections[$prevsectionindex];
                            $parentformatoptions = course_get_format($course)->get_format_options($parentsection);
                            $prevsectionindex--;
                        } while ($parentformatoptions['level'] == 1 && $prevsectionindex >= $firstsection);

                        if ($parentformatoptions['firsttabtext']) {
                            $indextab->content = format_string($parentformatoptions['firsttabtext'], true, $course->id);
                        } else {
                            $indextab->content = get_string('index', 'format_onetopic');
                        }
                        $indextab->title = $indextab->content;
                        $indextab->specialclass .= ' tab_initial ';

                        if ($displaysection == $parentsection->section) {
                            $indextab->selected = true;
                            $parenttab->selected = true;
                            $selectedparent = $parenttab;
                        }

                        $parenttab->add_child($indextab);
                    }

                    // Load subtabs.
                    $parenttab->add_child($newtab);

                    if ($displaysection == $localsection) {
                        $selectedparent = $parenttab;
                        $parenttab->selected = true;
                    }
                }
            } else {
                $tabs->add($newtab);
                $parenttab = $newtab;
            }

            $localsection++;
        }

        // The preview on the course design page shows the tabs without editing controls.
        if ($this->previewsection === null && $this->format->show_editor()) {
            $straddsection = get_string('increasesections', 'format_onetopic');
            $icon = $output->pix_icon('t/switch_plus', s($straddsection));
            $insertposition = $displaysection + 1;

            $paramstotabs = [
                'courseid' => $course->id,
                'increase' => true,
                'sesskey' => sesskey(),
                'insertsection' => $insertposition,
            ];

            // Define if subtabs are displayed (a subtab is selected or the selected tab has subtabs).
            $selectedsubtabs = $selectedparent ? $tabs->get_tab($selectedparent->index) : null;
            $showsubtabs = $selectedsubtabs && $selectedsubtabs->has_childs();

            if ($showsubtabs && $selectedparent) {
                // Increase number of sections in child tabs.
                $paramstotabs['aschild'] = 1;
                $url = new \core\url('/course/format/onetopic/changenumsections.php', $paramstotabs);
                $newtab = new \format_onetopic\singletab('add', $icon, $url, s($straddsection));
                $selectedsubtabs->add_child($newtab);

                // The new tab is inserted after the last child because it is a parent tab.
                // -2 = add subtab button and index subtab.
                // +1 = because the selectedparent section start in 0.
                $insertposition = $selectedparent->section + $selectedsubtabs->count_childs() - 2 + 1;
            }

            $paramstotabs['aschild'] = 0;
            $paramstotabs['insertsection'] = $insertposition;
            $url = new \core\url('/course/format/onetopic/changenumsections.php', $paramstotabs);
            $newtab = new \format_onetopic\singletab('add', $icon, $url, s($straddsection));
            $tabs->add($newtab);
        }

        $this->get_appearance()->apply_to_tabs($tabs);

        return $tabs;
    }

    /**
     * Returns the course-wide tab appearance.
     *
     * @return appearance
     */
    private function get_appearance(): appearance {
        if ($this->appearance === null) {
            $this->appearance = appearance::from_options(
                $this->format->get_course(),
                \core\di::get(appearance_settings::class)
            );
        }
        return $this->appearance;
    }
}
