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
 * Reads the tab styles JSON of a section: icon and own styles are separate, the icon is no style.
 *
 * @module     format_onetopic/design/tabstyles_json
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Reads the tab styles JSON of a section.
 *
 * @param {string} json Stored tab styles.
 * @returns {Object} Styles keyed by state, empty if none are stored.
 */
export const parseStyles = (json) => {
    try {
        const styles = JSON.parse(json || '{}');
        return styles && typeof styles === 'object' ? styles : {};
    } catch (e) {
        return {};
    }
};

/**
 * Returns the icon shown in front of the title of a tab.
 *
 * @param {string} json Stored tab styles.
 * @returns {string} Icon identifier, '' without icon.
 */
export const getIcon = (json) => parseStyles(json).default?.tabicon || '';

/**
 * Returns whether tab styles contain more than the icon.
 *
 * @param {string} json Stored tab styles.
 * @returns {boolean}
 */
export const hasOwnStyles = (json) => Object.entries(parseStyles(json)).some(([state, values]) =>
    Object.entries(values || {}).some(([key, value]) => value !== '' && !(state === 'default' && key === 'tabicon')));

/**
 * Returns tab styles that only keep the icon.
 *
 * @param {string} json Stored tab styles.
 * @returns {string} Tab styles JSON, '' without icon.
 */
export const onlyIcon = (json) => {
    const icon = getIcon(json);
    return icon ? JSON.stringify({default: {tabicon: icon}}) : '';
};
