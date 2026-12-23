# COURSE FORMAT Onetopic

Package tested in: moodle 5.1+ and 5.2+.

## QUICK INSTALL
Download zip package, extract the onetopic folder and upload this folder into course/format/.

## ABOUT
* **Developed by:** David Herney - davidherney at gmail dot com
* **GIT:** https://github.com/davidherney/moodle-format_onetopic
* **Powered by:** [BambuCo](https://bambuco.co/)
* **Documentation:** [En](https://bambuco.co/onetopic-en/) - [Es](https://bambuco.co/onetopic/)

## TAB APPEARANCE IN COURSES
The site administration defines what teachers can choose (Site administration > Plugins > Course formats > Onetopic format):
* **Palettes**, one per line: `key|Name|#RRGGBB/#RRGGBB …` (strong/light colour; the light colour is optional and calculated otherwise).
* **Designs**, one per line: `key|Name|look|palette|large tabs (0/1)|description` – ready-made combinations teachers apply
  with one click as first step.
* **Teachers may use own colours** (one colour, own palette), **Teachers choose the look**, **Default look** and **Fonts**.
* **Looks** (Tab looks (Onetopic)): CSS only, nested automatically in
  `:is(#tabs-tree-start, .onetopic-preview).onetopic-look-<key>.onetopic-look-<key>.onetopic-look-<key>`
  (above the course colours, below the styles of a section).
  No images, external files or markup. Export/import as JSON; `examples/looks.json` contains sample looks.

Teachers design the tabs on the page "Course design" (More menu of the course, link also in the course and section
settings): a ready-made design, then look, colours (standard, one colour, palette with order, skipped colours and swap),
large tabs and font. With course colours the tabs are strong, the subtabs medium and the content area light. A click on a tab in the live preview opens it and allows to design it
individually (tab styles, background, background in the tab colour). Changes take effect after saving. The preview is
rendered by the server with the same code as the course page. The font colour is chosen automatically (WCAG AA).

Precedence: default tab styles of the site, course colours, look, own styles of a section. Looks use the course colours
through the custom properties below.
Hooks for look CSS: per tab `--ot-c`, `--ot-c-text`, `--ot-l`, `--ot-l-text`, `--ot-inner`, `--ot-inner-text`
(the colours of the open tab are also set on the container).

## COMING SOON
* Fix: the topics bar is not refresh when change (move a section in boost sections bar) or delete a section.

## IN VERSION

### 2026102700:
* "Summary" subsection type view compatible with Moodle 5.2.

### 2026040501:
* New defaultsubsectionsdisplay setting in site level.
* Compatibility with moodle 5.2

### 2026040500:
* Compatibility with moodle 5.1

### 2025021903:
* New feature: Subsection display mode.

### 2025021902:
* Compatibility with changes in 5.0

### 2025021901:
* Tool for migrating styles from old controls.

### 2025021900:
* Compatibility with moodle 5.0

### 2024050909:
* New responsive tab display: switch to collapsed menu
* The icon in the tabs with children was hidden. It may be removed in the future.
* New tabs view: Vertically including childs

### 2024050906:
* Option to remove icon in tab style editor.

### 2024050905:
* New tab styles editor when editing each section.
  * ![Tabs styles editor](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/3.1.tab_settings.png)
* Select icon by tab and tab state.
* New background option by section.
  * ![Tabs background color](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/1.ejemplo_simple.png)
* Compatibility with moodle 4.5
* Do not show new subsections in tabs (Moodle 4.5). In the future these subsections become second-level tabs.

### 2024050904:
* New "sectionname" parameter to navigate to a tab directly using its name.
* New default course settings in site level.
* The courseindex option has been removed from the tab view option. Courses that had it set will continue to work until the option is overridden. It is being removed because there is no way to customize its behavior from the course format and some serious UX bugs are occurring.

### 2024050903:
* Fixed Load previously browsed section when section is not specified in URL.

### 2024050901:
* Compatibility with moodle 4.4

### 2024050303:
* Update section control menu for Moodle 4.2 and stabilization improvements.

### 2024050301:
* Support bulk edit tools.

### 2022081610:
* New scope to show tabs: modules. Included admin setting to enable it. Funded by [Ecole hôtelière de Lausanne](https://www.ehl.edu/)
  * ![Scope modules](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tabs_scopemodules.png)

### 2022081609:
* New tabs style editor in site settings. Funded by [Ecole hôtelière de Lausanne](https://www.ehl.edu/)
  * ![Editor preview](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tabs_styles_editor.png)
* Show "Availability information" in tabs and in the template mode.
  1. ![Availability_information](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tpl_availability_information.png)
  2. ![Availability_information window](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tpl_availability_information_window.png)

### 2022081608:
* Navigation options: Next/previous section, with different display options.
* A site setting option to define if use an anchor to navigate to the top of tabs when click in a tab.
* New course setting to hide the course index bar.

### 2022081607:
* Duplicate section feature.

### 2022081606:
* Enable/disable custom styles in site level
* Chevron icon for tabs with child's
* New CSS class for tabs with child's: haschilds

### 2022081605:
* Check compatibility with moodle 4.1
* Add section move controls
* Notice in the tab bar when a course is being edited and the tabs are hidden from students

### 2022081604:
* Stabilization

### 2022081602:
* Compatibility with moodle 4.0

## Design packages

Looks, their images, designs, palettes and tab icons can be exchanged as design package (ZIP) on the page
"Manage looks". The CSS of a look uses its uploaded images with the placeholder `{{img:file.svg}}`. A look marked as
scene shows the tabs as objects of a picture; the section opens as a sheet above it. Tab icons are uploaded on the page
"Manage tab icons". SVG images are cleaned of scripts and external references when they are stored.
