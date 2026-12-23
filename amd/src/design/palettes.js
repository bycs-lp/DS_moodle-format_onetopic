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
 * Colours of the course design page: palettes, own colours, order and swap of the colours.
 *
 * @module     format_onetopic/design/palettes
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import Pending from 'core/pending';
import Templates from 'core/templates';
import {MODE_NONE, MODE_SEQUENCE, CUSTOM, DEFAULT_COLOR} from 'format_onetopic/design/constants';

/** @type {Object} Shared state of the design page: page, config, getValue and setValue. */
let ctx;
/** @type {string|null} Key of the palette whose colours are moved with the keyboard. */
let moveKey = null;
/** @type {number} Position of the colour moved with the keyboard. */
let movePos = 0;
/** @type {boolean} Whether the palette tools are shown, kept while the colours are rendered again. */
let adjustOpen = false;

/**
 * Returns the stored palette configuration.
 *
 * @returns {Object} Configuration with order, skip, swap (each keyed by palette) and custom colours.
 */
const getPaletteConfig = () => {
    let stored = {};
    try {
        stored = JSON.parse(ctx.getValue('tabpaletteconfig') || '{}') || {};
    } catch (e) {
        // An invalid value is replaced by an empty configuration, the server cleans it anyway.
        stored = {};
    }
    const asObject = (value) => (value && typeof value === 'object' && !Array.isArray(value)) ? value : {};
    return {
        order: asObject(stored.order),
        skip: asObject(stored.skip),
        swap: asObject(stored.swap),
        custom: Array.isArray(stored.custom) ? stored.custom : [],
    };
};

/**
 * Mixes a colour with white, like the server does for light colours.
 *
 * @param {string} color Colour #RRGGBB.
 * @returns {string} Light colour.
 */
const lightOf = (color) => '#' + [1, 3, 5].map((i) => {
    const value = parseInt(color.slice(i, i + 2), 16);
    return Math.round(value + (255 - value) * 0.65).toString(16).padStart(2, '0');
}).join('').toUpperCase();

/**
 * Returns the relative luminance of a colour (WCAG).
 *
 * @param {string} color Colour #RRGGBB.
 * @returns {number}
 */
const luminance = (color) => {
    const [r, g, b] = [1, 3, 5].map((i) => {
        const value = parseInt(color.slice(i, i + 2), 16) / 255;
        return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};

/**
 * Returns a readable text colour for a background, like the server does.
 *
 * @param {string} background Colour #RRGGBB.
 * @returns {string}
 */
export const bestText = (background) => {
    const contrast = (a, b) => (Math.max(luminance(a), luminance(b)) + 0.05) / (Math.min(luminance(a), luminance(b)) + 0.05);
    return ['#1D2125', '#FFFFFF', '#000000'].find((color) => contrast(background, color) >= 4.5) || '#000000';
};

/**
 * Fills the placeholders of a label.
 *
 * @param {string} name Label name.
 * @param {Object} values Values keyed by placeholder.
 * @returns {string}
 */
const label = (name, values) => Object.entries(values).reduce(
    (text, [key, value]) => text.replace(`{${key}}`, value), ctx.config.labels[name]);

/**
 * Returns the colours of a palette in their original order.
 *
 * @param {string} key Palette key.
 * @param {Object} paletteConfig Palette configuration.
 * @returns {Array} Colour pairs.
 */
const getPaletteColors = (key, paletteConfig) => {
    if (key === CUSTOM) {
        return paletteConfig.custom.map((color) => ({strong: color, light: lightOf(color)}));
    }
    const palette = ctx.config.palettes.find((item) => item.key === key);
    return palette ? palette.colors : [];
};

/**
 * Returns the display order of a palette as list of original colour indexes.
 *
 * @param {string} key Palette key.
 * @param {Object} paletteConfig Palette configuration.
 * @returns {number[]}
 */
const getOrder = (key, paletteConfig) => {
    const count = getPaletteColors(key, paletteConfig).length;
    const order = paletteConfig.order[key];
    const valid = Array.isArray(order) && order.length === count
        && [...Array(count).keys()].every((index) => order.includes(index));
    return valid ? [...order] : [...Array(count).keys()];
};

/**
 * Exports a palette card for the template.
 *
 * @param {string} key Palette key.
 * @param {string} name Palette name.
 * @param {Object} paletteConfig Palette configuration.
 * @returns {Object}
 */
const exportPaletteCard = (key, name, paletteConfig) => {
    const mode = ctx.getValue('tabcolormode');
    const sequence = mode === MODE_SEQUENCE;
    const inuse = sequence && ctx.getValue('tabpalette') === key;
    const editable = inuse && ctx.config.canown;
    const colors = getPaletteColors(key, paletteConfig);
    const skip = Array.isArray(paletteConfig.skip[key]) ? paletteConfig.skip[key] : [];
    const swap = !!paletteConfig.swap[key];
    const single = ctx.getValue('tabcolor').toUpperCase();
    let number = 0;
    return {
        key,
        name,
        inuse,
        swap,
        tools: editable,
        moving: editable && moveKey === key,
        swatches: getOrder(key, paletteConfig).map((index, position) => {
            const strong = swap ? colors[index].light : colors[index].strong;
            const light = swap ? colors[index].strong : colors[index].light;
            const skipped = sequence && skip.includes(index);
            const tab = inuse && !skipped ? ++number : '';
            let swatchlabel = label('pick', {color: strong});
            if (inuse) {
                swatchlabel = skipped ? label('skipped', {color: strong}) : label('tab', {color: strong, tab});
                swatchlabel = moveKey === key ? label('move', {color: strong}) : swatchlabel;
            } else if (sequence) {
                swatchlabel = label('use', {color: strong, palette: name});
            }
            return {
                index,
                position,
                strong,
                light,
                strongtext: bestText(strong),
                number: tab,
                skipped,
                selected: mode === 'single' && single === strong,
                lightselected: mode === 'single' && single === light,
                moving: editable && moveKey === key && movePos === position,
                draggable: editable,
                pressed: editable ? String(!skipped) : '',
                label: swatchlabel,
            };
        }),
    };
};

/**
 * Renders the colour step.
 *
 * @returns {Promise}
 */
export const renderColors = () => {
    const region = ctx.page.querySelector('[data-region="format_onetopic-colors"]');
    const mode = ctx.getValue('tabcolormode');
    if (mode === MODE_NONE) {
        region.replaceChildren();
        return Promise.resolve();
    }
    const paletteConfig = getPaletteConfig();
    const sequence = mode === MODE_SEQUENCE;
    const key = ctx.getValue('tabpalette');
    const single = ctx.getValue('tabcolor').toUpperCase();

    let active = null;
    if (sequence) {
        const palette = ctx.config.palettes.find((item) => item.key === key);
        active = exportPaletteCard(key, palette ? palette.name : ctx.config.labels.custom, paletteConfig);
        if (key === CUSTOM) {
            active.iscustom = true;
            active.slots = [];
            for (let slot = 0; slot < ctx.config.maxcustom; slot++) {
                const value = paletteConfig.custom[slot];
                active.slots.push({slot, slotnumber: slot + 1, value: value || '#CCCCCC', hasvalue: !!value,
                    text: value ? bestText(value) : ''});
                if (!value) {
                    // Only one empty slot is offered after the own colours.
                    break;
                }
            }
        }
    }

    // The palette of the chosen design is recommended.
    const look = ctx.getValue('tablook');
    const recommended = [...ctx.page.querySelectorAll('[data-action="format_onetopic-selectdesign"]')]
        .find((button) => button.dataset.look === look && button.dataset.palette)?.dataset.palette;
    const others = ctx.config.palettes.filter((palette) => !sequence || palette.key !== key).map((palette) => ({
        key: palette.key,
        name: palette.name,
        group: palette.group || 'other',
        recommended: palette.key === recommended,
        swatches: palette.colors.map((pair) => ({
            strong: pair.strong,
            selected: !sequence && single === pair.strong,
            label: label('pick', {color: pair.strong}),
        })),
    }));
    // The palettes are grouped by mood, the groups keep the order of the setting.
    const groups = Object.entries(ctx.config.labels.groups).map(([group, name]) => ({
        name,
        palettes: others.filter((palette) => palette.group === group),
    })).filter((group) => group.palettes.length);

    const context = {
        sequence,
        single: mode === 'single',
        canown: ctx.config.canown,
        hasactive: !!active,
        active,
        // The own palette needs its colour fields, the moving mode its buttons.
        adjustopen: adjustOpen || key === CUSTOM || moveKey !== null,
        groups,
        showcustomstrip: sequence && ctx.config.canown && key !== CUSTOM,
        singlecolor: /^#[0-9a-f]{6}$/i.test(single) ? single : DEFAULT_COLOR,
    };

    const pending = new Pending('format_onetopic/design:colors');
    return Templates.renderForPromise('format_onetopic/design_colors', context)
        .then(({html, js}) => {
            Templates.replaceNodeContents(region, html, js);
            return pending.resolve();
        })
        .catch(Notification.exception);
};

/**
 * Moves a colour of the palette in use.
 *
 * @param {number} from Current position.
 * @param {number} to New position.
 */
const reorder = (from, to) => {
    const key = ctx.getValue('tabpalette');
    const paletteConfig = getPaletteConfig();
    const order = getOrder(key, paletteConfig);
    if (from === to || to < 0 || to >= order.length) {
        return;
    }
    order.splice(to, 0, order.splice(from, 1)[0]);
    paletteConfig.order[key] = order;
    movePos = to;
    ctx.setValue('tabpaletteconfig', JSON.stringify(paletteConfig));
};

/**
 * Handles a click on a colour.
 *
 * @param {HTMLElement} swatch The clicked colour.
 */
const handleSwatchClick = (swatch) => {
    const card = swatch.closest('[data-palette]');
    const key = card.dataset.palette;
    if (!ctx.config.canown) {
        return;
    }
    const position = [...card.querySelectorAll('[data-region="format_onetopic-strongrow"] [data-index]')].indexOf(swatch);
    if (moveKey === key) {
        movePos = position;
        renderColors();
        return;
    }
    const index = parseInt(swatch.dataset.index, 10);
    const paletteConfig = getPaletteConfig();
    const skip = (paletteConfig.skip[key] || []).filter((item) => item !== index);
    if (!swatch.classList.contains('skipped')) {
        skip.push(index);
    }
    paletteConfig.skip[key] = skip;
    ctx.setValue('tabpaletteconfig', JSON.stringify(paletteConfig));
};

/**
 * Handles clicks in the colour step.
 *
 * @param {Event} e Click event.
 * @returns {boolean} Whether the click was handled.
 */
export const handleColorsClick = (e) => {
    const action = e.target.closest('[data-action]');
    const swatch = e.target.closest('[data-region="format_onetopic-strongrow"] button.format_onetopic-swatch');
    if (action?.dataset.action === 'format_onetopic-pickcolor') {
        ctx.setValue('tabcolor', action.dataset.color);
    } else if (action?.dataset.action === 'format_onetopic-usepalette') {
        moveKey = null;
        ctx.setValue('tabpalette', action.dataset.palette);
    } else if (action?.dataset.action === 'format_onetopic-togglemove') {
        moveKey = moveKey ? null : ctx.getValue('tabpalette');
        movePos = 0;
        renderColors();
    } else if (action?.dataset.action === 'format_onetopic-move') {
        reorder(movePos, movePos + parseInt(action.dataset.dir, 10));
    } else if (action?.dataset.action === 'format_onetopic-swap') {
        const key = ctx.getValue('tabpalette');
        const paletteConfig = getPaletteConfig();
        if (paletteConfig.swap[key]) {
            delete paletteConfig.swap[key];
        } else {
            paletteConfig.swap[key] = true;
        }
        ctx.setValue('tabpaletteconfig', JSON.stringify(paletteConfig));
    } else if (swatch) {
        handleSwatchClick(swatch);
    } else {
        return false;
    }
    return true;
};

/**
 * Handles changes of colour inputs in the colour step.
 *
 * @param {HTMLInputElement} input The changed input.
 */
export const handleColorInput = (input) => {
    if (input.dataset.action === 'format_onetopic-owncolor') {
        ctx.setValue('tabcolor', input.value.toUpperCase());
    } else if (input.dataset.action === 'format_onetopic-customcolor') {
        const paletteConfig = getPaletteConfig();
        const slot = Math.min(parseInt(input.dataset.slot, 10), paletteConfig.custom.length);
        paletteConfig.custom[slot] = input.value.toUpperCase();
        // The order and the skipped colours refer to positions that changed.
        delete paletteConfig.order[CUSTOM];
        delete paletteConfig.skip[CUSTOM];
        ctx.setValue('tabpaletteconfig', JSON.stringify(paletteConfig));
        if (ctx.getValue('tabpalette') !== CUSTOM) {
            ctx.setValue('tabpalette', CUSTOM);
        }
    }
};

/**
 * Lets colours of the palette in use be reordered with the mouse.
 */
const initDragAndDrop = () => {
    let from = null;
    const region = ctx.page.querySelector('[data-region="format_onetopic-colors"]');
    const strongSwatch = (target) => target.closest('[data-region="format_onetopic-strongrow"] [draggable="true"]');
    const positionOf = (swatch) => [...swatch.parentElement.children].indexOf(swatch);
    region.addEventListener('dragstart', (e) => {
        const swatch = strongSwatch(e.target);
        if (swatch) {
            from = positionOf(swatch);
            e.dataTransfer.effectAllowed = 'move';
            swatch.classList.add('dragging');
        }
    });
    region.addEventListener('dragover', (e) => {
        if (from !== null && strongSwatch(e.target)) {
            e.preventDefault();
        }
    });
    region.addEventListener('drop', (e) => {
        const swatch = strongSwatch(e.target);
        if (from !== null && swatch) {
            e.preventDefault();
            const to = positionOf(swatch);
            const start = from;
            from = null;
            reorder(start, to);
        }
    });
    region.addEventListener('dragend', () => {
        from = null;
    });
};

/**
 * Remembers whether the palette tools are open.
 *
 * @param {boolean} open Whether the tools are shown.
 */
export const setAdjustOpen = (open) => {
    adjustOpen = open;
};

/**
 * Initialises the colours.
 *
 * @param {Object} context Shared state of the design page: page, config, getValue and setValue.
 */
export const init = (context) => {
    ctx = context;
    initDragAndDrop();
};
