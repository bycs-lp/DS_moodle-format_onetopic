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
 * Course design page: keeps the controls, the hidden form fields and the live preview in sync.
 *
 * The preview is rendered by the server (fragment) with the same code as the course page. Clicking a tab in the
 * preview opens it and selects it for the styles of this tab.
 *
 * @module     format_onetopic/design
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import Fragment from 'core/fragment';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Templates from 'core/templates';
import * as TabStyles from 'format_onetopic/tabstyles';
import {markFormChangedFromNode} from 'core_form/changechecker';
import {Collapse} from 'bootstrap';
import * as Palettes from 'format_onetopic/design/palettes';
import {MODE_NONE, MODE_SEQUENCE, DEFAULT_COLOR} from 'format_onetopic/design/constants';
import {parseStyles, getIcon, hasOwnStyles, onlyIcon} from 'format_onetopic/design/tabstyles_json';
import Drawers from 'theme_boost/drawers';

const FIELDS = ['tablook', 'tabcolormode', 'tabcolor', 'tabpalette', 'tabpaletteconfig', 'tablarge', 'tabfont',
    'tabsview', 'tabcontent', 'tabbold', 'tabschoolfont', 'tabborder', 'tabborderstyle', 'tabradius'];
const PREVIEW_DELAY = 250;

const SELECTORS = {
    page: '[data-region="format_onetopic-design"]',
    preview: '[data-region="format_onetopic-preview"]',
    colors: '[data-region="format_onetopic-colors"]',
    designButton: '[data-action="format_onetopic-selectdesign"]',
    tabName: '[data-region="format_onetopic-tabname"]',
    tabHint: '[data-region="format_onetopic-tabhint"]',
    tabControls: '[data-region="format_onetopic-tabcontrols"]',
    tabStyles: '[data-region="format_onetopic-tabstyles"]',
    background: '[data-region="format_onetopic-background"]',
    tabStylesInput: '#id_ot_tabstyles',
    backgroundInput: '#id_ot_tabsectionbackground',
};

/** @type {Object} Configuration passed by the server. */
let config;
/** @type {HTMLFormElement} The design form. */
let form;
/** @type {HTMLElement} Controls and preview. */
let page;
/** @type {Map<number, Object>} Current options of the sections, keyed by section ID. */
const sections = new Map();
/** @type {Set<number>} IDs of the sections changed on this page. */
const changedSections = new Set();
/** @type {number} ID of the selected tab, 0 if none is selected. */
let selectedSection = 0;
/** @type {Array} Earlier states for "Undo", the newest last. */
const history = [];
/** @type {boolean} Whether the state before the current user action is already in the history. */
let historyLocked = false;
/** @type {number} Maximum number of undo steps. */
const HISTORY_SIZE = 50;
/** @type {number|null} Timer of the pending preview update. */
let previewTimer = null;
/** @type {number} Number of the latest preview request, older responses are dropped. */
let previewRequest = 0;

/**
 * Returns the hidden form field of an option.
 *
 * @param {string} name Option name.
 * @returns {HTMLInputElement}
 */
const getField = (name) => form.querySelector(`input[type="hidden"][name="${name}"]`);

/**
 * Returns the value of an option.
 *
 * @param {string} name Option name.
 * @returns {string}
 */
const getValue = (name) => getField(name)?.value ?? '';

/**
 * Stores the current state before a change, once per user action.
 */
const remember = () => {
    if (historyLocked) {
        return;
    }
    historyLocked = true;
    // Several values changed by one action are undone together.
    window.setTimeout(() => {
        historyLocked = false;
    });
    history.push({
        values: Object.fromEntries(FIELDS.map((name) => [name, getValue(name)])),
        sections: JSON.stringify([...sections.entries()]),
        changed: [...changedSections],
    });
    if (history.length > HISTORY_SIZE) {
        history.shift();
    }
    page.querySelector('[data-action="format_onetopic-undo"]').disabled = false;
};

/**
 * Restores the state before the last change.
 */
const undo = () => {
    const state = history.pop();
    if (!state) {
        return;
    }
    FIELDS.forEach((name) => {
        getField(name).value = state.values[name];
    });
    sections.clear();
    JSON.parse(state.sections).forEach(([id, values]) => sections.set(id, values));
    changedSections.clear();
    state.changed.forEach((id) => changedSections.add(id));
    storeSections();
    if (page.querySelector(SELECTORS.tabStylesInput) && sections.has(selectedSection)) {
        TabStyles.setValue(sections.get(selectedSection).tabstyles || '');
    }
    page.querySelector('[data-action="format_onetopic-undo"]').disabled = history.length === 0;
    Palettes.renderColors();
    syncControls();
    updateTabControls();
    schedulePreview();
};

/**
 * Writes the changed sections into their hidden field.
 */
const storeSections = () => {
    const field = getField('sections');
    field.value = changedSections.size ?
        JSON.stringify(Object.fromEntries([...changedSections].map((id) => [id, sections.get(id)]))) : '';
    markFormChangedFromNode(field);
};

/**
 * Sets an option and updates controls and preview.
 *
 * @param {string} name Option name.
 * @param {string|boolean} value New value, booleans are stored as 1 and 0.
 */
const setValue = (name, value) => {
    const field = getField(name);
    remember();
    field.value = typeof value === 'boolean' ? (value ? '1' : '0') : value;
    markFormChangedFromNode(field);
    if (name === 'tabcolormode' || name === 'tabpalette' || name === 'tabpaletteconfig' || name === 'tabcolor') {
        Palettes.renderColors();
    }
    syncControls();
    schedulePreview();
};

/**
 * Shows the values of the hidden fields in the controls.
 */
const syncControls = () => {
    page.querySelectorAll('[data-field]').forEach((control) => {
        const value = getValue(control.dataset.field);
        if (control.type === 'radio') {
            control.checked = control.value === value;
        } else if (control.type === 'checkbox') {
            control.checked = value === '1';
        } else {
            control.value = value;
        }
    });

    const mode = getValue('tabcolormode');
    page.querySelectorAll('[data-show-mode]').forEach((element) => {
        element.hidden = element.dataset.showMode !== mode;
    });
    page.querySelectorAll('[data-show-colors]').forEach((element) => {
        element.hidden = mode === MODE_NONE;
    });

    const look = getValue('tablook');
    const borderStyle = page.querySelector('[data-region="format_onetopic-borderstyle"]');
    borderStyle.hidden = !['thin', 'thick'].includes(getValue('tabborder'));

    const designName = page.querySelector('[data-region="format_onetopic-designname"]');
    let currentDesign = null;
    page.querySelectorAll(SELECTORS.designButton).forEach((button) => {
        const colours = button.dataset.palette ?
            mode === MODE_SEQUENCE && getValue('tabpalette') === button.dataset.palette : mode === MODE_NONE;
        // The size of the tabs can be changed without leaving the design.
        const current = button.dataset.look === look && colours;
        button.setAttribute('aria-pressed', current ? 'true' : 'false');
        currentDesign = current ? button : currentDesign;
    });
    if (designName) {
        designName.hidden = !currentDesign;
        designName.querySelector('b').textContent = currentDesign ? currentDesign.textContent : '';
    }

    page.querySelectorAll('.format_onetopic-seg label').forEach((item) => {
        item.classList.toggle('on', !!item.querySelector('input:checked'));
    });
    page.querySelectorAll('.format_onetopic-devicebtns label').forEach((item) => {
        item.classList.toggle('active', !!item.querySelector('input:checked'));
    });

    // Some looks are always vertical, the arrangement of the tabs cannot be chosen then.
    const vertical = config.verticallooks.includes(look);
    page.querySelectorAll('[data-region="format_onetopic-layout"] input').forEach((input) => {
        input.disabled = vertical;
    });
    page.querySelector('[data-region="format_onetopic-verticalhint"]').hidden = !vertical;
};

/**
 * Copies a changed control into its hidden field.
 *
 * @param {HTMLInputElement|HTMLSelectElement} control The changed control.
 */
const handleControlChange = (control) => {
    const name = control.dataset.field;
    if (control.type === 'checkbox') {
        setValue(name, control.checked);
    } else if (control.type !== 'radio' || control.checked) {
        setValue(name, control.value);
        if (name === 'tabcolormode' && control.value === 'single' && !getValue('tabcolor')) {
            setValue('tabcolor', DEFAULT_COLOR);
        }
    }
};

/**
 * Applies a ready-made design: look, colours and large tabs at once.
 *
 * @param {HTMLElement} button The design button with the values in its data attributes.
 */
const selectDesign = (button) => {
    setValue('tablook', button.dataset.look);
    if (button.dataset.palette) {
        setValue('tabpalette', button.dataset.palette);
        setValue('tabcolormode', MODE_SEQUENCE);
    } else {
        setValue('tabcolormode', MODE_NONE);
    }
    setValue('tablarge', button.dataset.large === '1');
};

/**
 * Stores an option of the selected section.
 *
 * @param {string} name Option name.
 * @param {string} value New value.
 */
const setSectionValue = (name, value) => {
    const section = sections.get(selectedSection);
    if (!section || section[name] === value) {
        return;
    }
    remember();
    section[name] = value;
    changedSections.add(selectedSection);
    storeSections();
    updateTabControls();
    schedulePreview();
};

/**
 * Shows the designs of a group.
 *
 * @param {HTMLElement} tab The tab of the group.
 * @param {boolean} focus Whether the tab gets the focus (keyboard use).
 */
const showCategory = (tab, focus = false) => {
    tab.parentElement.querySelectorAll('[role="tab"]').forEach((other) => {
        const selected = other === tab;
        other.setAttribute('aria-selected', selected ? 'true' : 'false');
        other.tabIndex = selected ? 0 : -1;
        page.querySelector('#' + other.getAttribute('aria-controls')).hidden = !selected;
    });
    if (focus) {
        tab.focus();
    }
};

/**
 * Sets the icon of the selected tab, the other styles of the tab are kept.
 *
 * @param {string} icon Icon identifier, '' to remove the icon.
 */
const setIcon = (icon) => {
    const section = sections.get(selectedSection);
    if (!section) {
        return;
    }
    const styles = parseStyles(section.tabstyles);
    styles.default = styles.default || {};
    if (icon) {
        styles.default.tabicon = icon;
    } else {
        delete styles.default.tabicon;
    }
    const json = hasOwnStyles(JSON.stringify(styles)) || icon ? JSON.stringify(styles) : '';
    if (page.querySelector(SELECTORS.tabStylesInput)) {
        TabStyles.setValue(json);
    }
    setSectionValue('tabstyles', json);
};

/**
 * Shows the icon of the selected tab in the icon picker.
 *
 * @param {Object} section The selected section.
 */
const updateIconPicker = (section) => {
    const picker = page.querySelector('[data-region="format_onetopic-iconpicker"]');
    if (!picker) {
        return;
    }
    const icon = getIcon(section.tabstyles);
    let current = '';
    picker.querySelectorAll('[data-icon]').forEach((button) => {
        const selected = button.dataset.icon === icon;
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        current = selected ? button.querySelector('.icon')?.outerHTML || '' : current;
    });
    picker.querySelector('[data-region="format_onetopic-iconcurrent"]').innerHTML = current;
    picker.querySelector('[data-region="format_onetopic-iconnone"]').hidden = !!icon;
    picker.querySelector('[data-action="format_onetopic-iconremove"]').hidden = !icon;
};

/**
 * Filters the icon picker by name.
 *
 * @param {string} text Search text.
 */
const filterIcons = (text) => {
    const search = text.trim().toLowerCase();
    page.querySelectorAll('[data-region="format_onetopic-iconpicker"] [data-icon]').forEach((button) => {
        button.hidden = search !== '' && !button.dataset.name.toLowerCase().includes(search);
    });
};

/**
 * Shows the options of the selected tab.
 */
const updateTabControls = () => {
    const section = sections.get(selectedSection);
    const controls = page.querySelector(SELECTORS.tabControls);
    controls.hidden = !section;
    page.querySelector(SELECTORS.tabHint).hidden = !!section;
    page.querySelector(SELECTORS.tabName).textContent = section ? section.name : '';
    if (!section) {
        return;
    }

    updateIconPicker(section);
    const own = hasOwnStyles(section.tabstyles);
    const ownRadio = controls.querySelector('[data-tabmode="own"]');
    if (ownRadio) {
        // The radio stays on "own" while the styles of a tab are still empty.
        if (!ownRadio.checked || own) {
            ownRadio.checked = own;
            controls.querySelector('[data-tabmode="inherit"]').checked = !own;
        }
        page.querySelector(SELECTORS.tabStyles).hidden = !ownRadio.checked;
        syncControls();
    }
    const background = page.querySelector(SELECTORS.background);
    if (background) {
        const input = background.querySelector(SELECTORS.backgroundInput);
        if (document.activeElement !== input) {
            $(input).val(section.tabsectionbackground || '').trigger('change');
        }
    }
};

/**
 * Selects a tab for its styles and opens it in the preview.
 *
 * @param {number} sectionid Section ID.
 */
const selectTab = (sectionid) => {
    if (!sections.has(sectionid)) {
        return;
    }
    // Show the options of the tab.
    Collapse.getOrCreateInstance(page.querySelector('#format_onetopic-acc-tab'), {toggle: false}).show();
    if (sectionid === selectedSection) {
        return;
    }
    selectedSection = sectionid;
    const section = sections.get(sectionid);
    if (page.querySelector(SELECTORS.tabStylesInput)) {
        TabStyles.setValue(section.tabstyles || '');
        page.querySelector('[data-tabmode="own"]').checked = hasOwnStyles(section.tabstyles);
    }
    updateTabControls();
    schedulePreview();
};

/**
 * Selects the tab clicked in the preview.
 *
 * @param {Event} e Click event.
 */
const handlePreviewClick = (e) => {
    const link = e.target.closest('.nav-link');
    if (!link) {
        return;
    }
    e.preventDefault();
    const item = link.closest('li[id^="onetabid-"]');
    // The index subtab belongs to the opened main tab.
    const id = item ? item.id.replace('onetabid-', '') : link.closest('.onetopic-tab-body')?.dataset.tabid;
    selectTab(parseInt(id, 10));
};

/**
 * Updates the preview after a short delay.
 */
const schedulePreview = () => {
    window.clearTimeout(previewTimer);
    previewTimer = window.setTimeout(loadPreview, PREVIEW_DELAY);
};

/**
 * Loads the preview from the server.
 */
const loadPreview = () => {
    const frame = page.querySelector(SELECTORS.preview);
    const request = ++previewRequest;
    const pending = new Pending('format_onetopic/design:preview');
    const options = Object.fromEntries(FIELDS.map((name) => [name, getValue(name)]));
    Fragment.loadFragment('format_onetopic', 'design_preview', config.contextid, {
        options: JSON.stringify(options),
        sections: getValue('sections'),
        sectionid: selectedSection,
    }).then((html, js) => {
        if (request === previewRequest) {
            Templates.replaceNodeContents(frame, html, js);
        }
        return pending.resolve();
    }).catch(Notification.exception);
};

/** @type {Object} Values of the course options for the Moodle standard appearance. */
const STANDARD = {tablook: '', tabcolormode: MODE_NONE, tabcolor: '', tabpaletteconfig: '', tablarge: '0', tabfont: '',
    tabsview: '0', tabcontent: 'frame', tabbold: '0', tabschoolfont: '0', tabborder: '', tabborderstyle: '', tabradius: ''};

/**
 * Resets the whole course design to the Moodle standard: course options, styles, icons and backgrounds of all tabs.
 * Nothing is saved yet, "Undo" brings the previous design back.
 */
const resetAll = () => {
    remember();
    Object.entries(STANDARD).forEach(([name, value]) => setValue(name, value));
    sections.forEach((section, id) => {
        if (section.tabstyles || section.tabsectionbackground) {
            section.tabstyles = '';
            section.tabsectionbackground = '';
            changedSections.add(id);
        }
    });
    storeSections();
    if (page.querySelector(SELECTORS.tabStylesInput)) {
        TabStyles.setValue('');
    }
    updateTabControls();
    Palettes.renderColors();
    schedulePreview();
    // The standard design is in the classic group.
    const classic = page.querySelector('#format_onetopic-cat-classic');
    if (classic) {
        showCategory(classic);
    }
};

/**
 * Removes the own styles of all tabs, so all tabs look as defined for the course.
 */
const clearAllStyles = () => {
    remember();
    sections.forEach((section, id) => {
        // Icons are kept, only the styles are removed.
        const json = onlyIcon(section.tabstyles);
        if (section.tabstyles !== json) {
            section.tabstyles = json;
            changedSections.add(id);
        }
    });
    storeSections();
    if (page.querySelector(SELECTORS.tabStylesInput) && sections.has(selectedSection)) {
        TabStyles.setValue(sections.get(selectedSection).tabstyles);
    }
    updateTabControls();
    schedulePreview();
};

/**
 * Initialises the design page.
 *
 * @param {Object} params Configuration.
 * @param {number} params.contextid Context of the course.
 * @param {Array} params.palettes Palettes offered by the site.
 * @param {Array} params.sections Current options of the sections.
 * @param {Array} params.verticallooks Keys of the looks that are always vertical.
 * @param {number} params.maxcustom Maximum number of own colours.
 * @param {boolean} params.canown Teachers may use own colours.
 * @param {Object} params.labels Labels of the colours with placeholders.
 */
export const init = (params) => {
    config = params;
    page = document.querySelector(SELECTORS.page);
    if (!page) {
        return;
    }
    form = page.closest('form');

    config.sections.forEach((section) => sections.set(section.id, section));
    // After a failed validation the form contains the unsaved section options.
    try {
        Object.entries(JSON.parse(getValue('sections') || '{}')).forEach(([id, values]) => {
            const sectionid = parseInt(id, 10);
            if (sections.has(sectionid)) {
                Object.assign(sections.get(sectionid), values);
                changedSections.add(sectionid);
            }
        });
    } catch (e) {
        getField('sections').value = '';
    }

    page.addEventListener('click', (e) => {
        const designButton = e.target.closest(SELECTORS.designButton);
        const iconButton = e.target.closest('[data-icon]');
        const categoryTab = e.target.closest('[data-action="format_onetopic-category"]');
        if (categoryTab) {
            showCategory(categoryTab);
        } else if (designButton) {
            selectDesign(designButton);
        } else if (iconButton) {
            setIcon(iconButton.dataset.icon);
        } else if (e.target.closest('[data-action="format_onetopic-iconremove"]')) {
            setIcon('');
        } else if (e.target.closest('[data-action="format_onetopic-resetall"]')) {
            resetAll();
        } else if (e.target.closest('[data-action="format_onetopic-clearstyles"]')) {
            clearAllStyles();
        } else if (e.target.closest('[data-action="format_onetopic-undo"]')) {
            undo();
        } else if (e.target.closest(SELECTORS.colors)) {
            if (Palettes.handleColorsClick(e)) {
                e.preventDefault();
            }
        } else if (e.target.closest(SELECTORS.preview)) {
            handlePreviewClick(e);
        }
    });

    page.addEventListener('change', (e) => {
        const target = e.target;
        if (target.dataset.field) {
            handleControlChange(target);
        } else if (target.dataset.device) {
            page.querySelector(SELECTORS.preview).dataset.device = target.value;
            syncControls();
        } else if (target.closest(SELECTORS.colors)) {
            Palettes.handleColorInput(target);
        } else if (target.dataset.tabmode) {
            if (target.value === 'inherit') {
                // The icon is no style, it is kept.
                const json = onlyIcon(sections.get(selectedSection)?.tabstyles);
                TabStyles.setValue(json);
                setSectionValue('tabstyles', json);
            }
            updateTabControls();
            syncControls();
        } else if (target.matches(SELECTORS.tabStylesInput)) {
            setSectionValue('tabstyles', target.value);
        }
    });

    // The toggle event does not bubble.
    page.addEventListener('toggle', (e) => {
        if (e.target.matches?.('[data-region="format_onetopic-adjust"]')) {
            Palettes.setAdjustOpen(e.target.open);
        }
    }, true);

    // Only one area is open: the designs close while a setting is adjusted, so the preview stays near.
    const designBody = page.querySelector('#format_onetopic-designbody');
    if (designBody) {
        page.querySelectorAll('#format_onetopic-accordion .accordion-collapse').forEach((item) => {
            item.addEventListener('show.bs.collapse', () => Collapse.getOrCreateInstance(designBody, {toggle: false}).hide());
        });
        designBody.addEventListener('show.bs.collapse', () => {
            page.querySelectorAll('#format_onetopic-accordion .accordion-collapse.show').forEach((item) => {
                Collapse.getOrCreateInstance(item, {toggle: false}).hide();
            });
        });
    }

    // The groups of designs are tabs: the arrow keys move between them.
    page.addEventListener('keydown', (e) => {
        const tab = e.target.closest?.('[data-action="format_onetopic-category"]');
        if (!tab || !['ArrowLeft', 'ArrowRight'].includes(e.key)) {
            return;
        }
        const tabs = [...tab.parentElement.querySelectorAll('[role="tab"]')];
        const next = tabs[(tabs.indexOf(tab) + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
        e.preventDefault();
        showCategory(next, true);
    });

    page.addEventListener('input', (e) => {
        if (e.target.matches('[data-region="format_onetopic-iconsearch"]')) {
            filterIcons(e.target.value);
        }
    });

    // The background picker changes its input with jQuery.
    $(page).on('change input', SELECTORS.backgroundInput, (e) => setSectionValue('tabsectionbackground', e.target.value));

    // The page needs the full width for preview and settings. The user preferences of the drawers are kept.
    Drawers.closeAllDrawers({focusOnOpenButton: false, updatePreferences: false});

    Palettes.init({page, config, getValue, setValue});
    syncControls();
    Palettes.renderColors();
    loadPreview();
};
