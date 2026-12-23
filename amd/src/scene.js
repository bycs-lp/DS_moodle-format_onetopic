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
 * Scenes: the tabs are objects of a picture, the open section is shown as a sheet above it and can be closed.
 *
 * Without JavaScript the section is shown below the picture.
 *
 * @module     format_onetopic/scene
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/** @type {HTMLElement} Container of tabs and content. */
let root;
/** @type {HTMLElement} The sheet with the content of the open section. */
let sheet;

/**
 * Opens or closes the sheet.
 *
 * @param {boolean} open Whether the section is shown.
 * @param {boolean} focus Whether the focus moves, only after an action of the user.
 */
const setOpen = (open, focus = true) => {
    root.classList.toggle('onetopic-scene-open', open);
    document.body.classList.toggle('format_onetopic-sceneopen', open);
    if (!focus) {
        return;
    }
    if (open) {
        sheet.focus();
    } else {
        root.querySelector('.tabs-wrapper .nav-link.active')?.focus();
    }
};

/**
 * Initialises the scene of the course page.
 */
export const init = async() => {
    root = document.getElementById('tabs-tree-start');
    sheet = root?.querySelector(':scope > .onetopic-tab-body');
    if (!root || !sheet || !root.classList.contains('onetopic-scene')) {
        return;
    }

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close format_onetopic-sceneclose';
    close.setAttribute('aria-label', await getString('closebuttontitle', 'moodle'));
    close.addEventListener('click', () => setOpen(false));
    const head = document.createElement('div');
    head.className = 'format_onetopic-sheethead';
    const title = document.createElement('h2');
    title.textContent = sheet.dataset.tabtitle || '';
    head.append(title, close);
    sheet.prepend(head);
    sheet.setAttribute('role', 'dialog');
    sheet.setAttribute('aria-label', sheet.dataset.tabtitle || '');
    sheet.tabIndex = -1;

    // The active object opens its section again without reloading the page.
    root.querySelector('.tabs-wrapper').addEventListener('click', (e) => {
        if (e.target.closest('.nav-link.active')) {
            e.preventDefault();
            setOpen(true);
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && root.classList.contains('onetopic-scene-open')) {
            setOpen(false);
        }
    });
    // A click next to the sheet closes it.
    const backdrop = document.createElement('div');
    backdrop.className = 'format_onetopic-scenebackdrop';
    backdrop.addEventListener('click', () => setOpen(false));
    sheet.before(backdrop);

    // Learners see what to do in the picture. The hint is defined with the look.
    if (root.dataset.scenehint) {
        const hint = document.createElement('p');
        hint.className = 'format_onetopic-scenehint';
        hint.textContent = root.dataset.scenehint;
        root.querySelector('.tabs-wrapper').before(hint);
    }

    root.classList.add('onetopic-scene-ready');
    // A section chosen in the picture is opened, the course page itself starts with the picture.
    const open = new URLSearchParams(window.location.search).has('section');
    if (!open) {
        // Nothing is open yet, so no object is highlighted. A click opens the section of the object.
        root.querySelector('.tabs-wrapper .nav-link.active')?.classList.remove('active');
    }
    setOpen(open, open);
};
