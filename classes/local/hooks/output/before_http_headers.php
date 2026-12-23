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

namespace format_onetopic\local\hooks\output;

/**
 * Hook callbacks for format_onetopic
 *
 * @package    format_onetopic
 * @copyright  2024 David Herney @ BambuCo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class before_http_headers {
    /**
     * Moodle native lib/navigationlib.php calls this hook allowing us to override UI.
     *
     * @param \core\hook\output\before_http_headers $unused
     */
    public static function callback(\core\hook\output\before_http_headers $unused): void {
        global $PAGE, $COURSE;

        // Don't require styles script if the course format isn't 'onetopic'.
        if ($PAGE->course && isset($COURSE->id) && $COURSE->format == 'onetopic') {
            // Without site-wide tab styles and looks there is nothing to load.
            $url = self::get_styles_url();
            if ($url) {
                $PAGE->requires->css($url);
            }
            // The primary school font applies to the course page and the activities of the course.
            if (!empty(course_get_format($COURSE)->get_course()->tabschoolfont)) {
                $PAGE->add_body_class('format_onetopic-schoolfont');
            }
        }
    }

    /**
     * Returns the URL of the site-wide tab styles and looks.
     *
     * @return \core\url|null URL including the revision, null if neither tab styles nor looks are configured.
     */
    public static function get_styles_url(): ?\core\url {
        $revision = self::get_tabstyles_revision();
        if ($revision === '0') {
            return null;
        }
        return new \core\url('/course/format/onetopic/styles.php', ['revision' => $revision]);
    }

    /**
     * Generates an 8-character hash from the tab styles and looks configuration.
     * When styles change, the hash changes, creating a new URL that
     * busts the cache.
     *
     * @return string
     */
    public static function get_tabstyles_revision(): string {
        $source = get_config('format_onetopic', 'tabstyles') . get_config('format_onetopic', 'looks') .
            get_config('format_onetopic', 'imagesrevision');

        if ($source === '') {
            return '0';
        }

        // Use first 8 chars of md5 hash as revision.
        return substr(md5($source), 0, 8);
    }
}
