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
 * Course-wide tab appearance: look, tab colours and fine-tuning of one course.
 *
 * Precedence on the course page: default tab styles of the site, course colours, look, styles of the section.
 * The course colours are exposed as CSS custom properties, so looks and styles.css use the same values.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class appearance {
    /** @var string Tabs keep the colours of the theme and the default tab styles. */
    public const MODE_NONE = '';

    /** @var string All tabs get the same colour. */
    public const MODE_SINGLE = 'single';

    /** @var string Tabs get the colours of a palette in sequence. */
    public const MODE_SEQUENCE = 'sequence';

    /** @var string Key of the palette defined by the teacher. */
    public const CUSTOM_PALETTE = 'custom';

    /** @var string The content area is filled with the light colour of the open tab. */
    public const CONTENT_FILL = 'fill';

    /** @var string The content area is white with a frame in the colour of the open tab. */
    public const CONTENT_FRAME = 'frame';

    /** @var string[] Borders of the tabs that can be chosen, '' keeps the border of the look. */
    public const BORDERS = ['none', 'thin', 'thick'];

    /** @var string[] Line styles of the border, '' is a solid line. */
    public const BORDER_STYLES = ['dashed', 'dotted'];

    /** @var string[] Corners of the tabs that can be chosen, '' keeps the corners of the look. */
    public const RADII = ['square', 'soft', 'round'];

    /** @var int Maximum number of colours of the palette defined by the teacher. */
    public const MAX_CUSTOM_COLORS = 8;

    /** @var array[] Colour pairs available for the tabs, in sequence. */
    private array $colors;

    /**
     * Constructor, use {@see self::from_options()}.
     *
     * @param string $look Key of the look or '' for the standard appearance.
     * @param string $mode One of the MODE_* constants.
     * @param array $colors Colour pairs available for the tabs, in sequence.
     * @param bool $large Large tabs.
     * @param string|null $fontfamily Font family list of the tabs, null for the theme font.
     * @param bool $vertical The look is always shown with vertical tabs.
     * @param string $content One of the CONTENT_* constants.
     * @param bool $xlarge Very large tabs.
     * @param bool $bold Bold tab titles.
     * @param bool $schoolfont Primary school font for tabs and course content.
     * @param string $border One of the BORDERS or '' for the border of the look.
     * @param string $borderstyle One of the BORDER_STYLES or '' for a solid line.
     * @param string $radius One of the RADII or '' for the corners of the look.
     * @param bool $scene The look is a scene: the tabs are objects of a picture, the section opens as a sheet.
     * @param string $scenehint Hint of the scene for the learners, '' without hint.
     */
    private function __construct(
        /** @var string Key of the look or '' for the standard appearance. */
        public readonly string $look,
        /** @var string One of the MODE_* constants. */
        public readonly string $mode,
        array $colors,
        /** @var bool Large tabs. */
        public readonly bool $large,
        /** @var string|null Font family list of the tabs, null for the theme font. */
        public readonly ?string $fontfamily,
        /** @var bool The look is always shown with vertical tabs. */
        public readonly bool $vertical = false,
        /** @var string One of the CONTENT_* constants. */
        public readonly string $content = self::CONTENT_FRAME,
        /** @var bool Very large tabs. */
        public readonly bool $xlarge = false,
        /** @var bool Bold tab titles. */
        public readonly bool $bold = false,
        /** @var bool Primary school font for tabs and course content. */
        public readonly bool $schoolfont = false,
        /** @var string One of the BORDERS or '' for the border of the look. */
        public readonly string $border = '',
        /** @var string One of the BORDER_STYLES or '' for a solid line. */
        public readonly string $borderstyle = '',
        /** @var string One of the RADII or '' for the corners of the look. */
        public readonly string $radius = '',
        /** @var bool The look is a scene: the tabs are objects of a picture, the section opens as a sheet. */
        public readonly bool $scene = false,
        /** @var string Hint of the scene for the learners, '' without hint. */
        public readonly string $scenehint = '',
    ) {
        $this->colors = $mode === self::MODE_NONE ? [] : $colors;
    }

    /**
     * Builds the appearance from course format options, falling back to the site offer for anything not allowed.
     *
     * @param array|\stdClass $options Course format options (course record or submitted form data).
     * @param appearance_settings $settings Site-wide offer.
     * @return self
     */
    public static function from_options(array|\stdClass $options, appearance_settings $settings): self {
        $options = (array)$options;

        $look = (string)($options['tablook'] ?? '');
        if (!$settings->allow_course_looks() || ($look !== '' && !isset($settings->get_looks(true)[$look]))) {
            $look = $settings->get_default_look();
        }

        $mode = (string)($options['tabcolormode'] ?? '');
        $colors = [];
        if ($mode === self::MODE_SINGLE && $settings->allow_own_colors()) {
            $color = colors::normalise($options['tabcolor'] ?? '');
            $colors = $color ? [['strong' => $color, 'light' => colors::light_of($color)]] : [];
        } else if ($mode === self::MODE_SEQUENCE) {
            $config = self::clean_palette_config((string)($options['tabpaletteconfig'] ?? ''));
            $colors = self::palette_colors((string)($options['tabpalette'] ?? ''), $config, $settings);
        }
        if (!$colors) {
            $mode = self::MODE_NONE;
        }

        $font = $settings->get_fonts()[(string)($options['tabfont'] ?? '')] ?? null;
        $vertical = $look !== '' && !empty($settings->get_looks(true)[$look]['vertical']);

        return new self(
            $look,
            $mode,
            $colors,
            !empty($options['tablarge']),
            $font['family'] ?? null,
            $vertical,
            ($options['tabcontent'] ?? '') === self::CONTENT_FILL ? self::CONTENT_FILL : self::CONTENT_FRAME,
            (int)($options['tablarge'] ?? 0) >= 2,
            !empty($options['tabbold']),
            !empty($options['tabschoolfont']),
            self::choice($options['tabborder'] ?? '', self::BORDERS),
            self::choice($options['tabborderstyle'] ?? '', self::BORDER_STYLES),
            self::choice($options['tabradius'] ?? '', self::RADII),
            $look !== '' && !empty($settings->get_looks(true)[$look]['scene']),
            $look !== '' ? (string)($settings->get_looks(true)[$look]['scenehint'] ?? '') : '',
        );
    }

    /**
     * Returns a value if it is one of the allowed choices.
     *
     * @param mixed $value Stored or submitted value.
     * @param string[] $choices Allowed values.
     * @return string The value or '' if it is not allowed.
     */
    private static function choice(mixed $value, array $choices): string {
        return is_string($value) && in_array($value, $choices, true) ? $value : '';
    }

    /**
     * Returns the tabs view used with this appearance.
     *
     * Looks that are always vertical turn the horizontal views into the vertical view. The views with course index
     * keep their own layout.
     *
     * @param int $tabsview Tabs view of the course, one of the TABSVIEW_* constants of the course format.
     * @return int Tabs view to use.
     */
    public function effective_tabsview(int $tabsview): int {
        $horizontal = [\format_onetopic::TABSVIEW_DEFAULT, \format_onetopic::TABSVIEW_ONELINE];
        // Scenes arrange the tabs themselves and need the plain horizontal markup.
        if ($this->scene && in_array($tabsview, [...$horizontal, \format_onetopic::TABSVIEW_VERTICAL], true)) {
            return \format_onetopic::TABSVIEW_DEFAULT;
        }
        if ($this->vertical && in_array($tabsview, $horizontal, true)) {
            return \format_onetopic::TABSVIEW_VERTICAL;
        }
        return $tabsview;
    }

    /**
     * Returns the colour pairs of a palette after applying the teacher's order, skipped colours and swap.
     *
     * @param string $palettekey Key of an admin palette or {@see self::CUSTOM_PALETTE}.
     * @param array $config Cleaned palette configuration, see {@see self::clean_palette_config()}.
     * @param appearance_settings $settings Site-wide offer.
     * @return array[] Colour pairs, empty if the palette is not available.
     */
    public static function palette_colors(string $palettekey, array $config, appearance_settings $settings): array {
        if ($palettekey === self::CUSTOM_PALETTE) {
            if (!$settings->allow_own_colors()) {
                return [];
            }
            $colors = array_map(
                static fn(string $color): array => ['strong' => $color, 'light' => colors::light_of($color)],
                $config['custom']
            );
        } else {
            $colors = $settings->get_palettes()[$palettekey]['colors'] ?? [];
        }

        $order = $config['order'][$palettekey] ?? [];
        if (count($order) === count($colors) && !array_diff(array_keys($colors), $order)) {
            $colors = array_map(static fn(int $index): array => $colors[$index], $order);
        } else {
            // The palette changed after the order was stored.
            $order = array_keys($colors);
        }

        $skip = $config['skip'][$palettekey] ?? [];
        $available = [];
        foreach ($colors as $position => $pair) {
            if (!in_array($order[$position], $skip, true)) {
                $available[] = $pair;
            }
        }

        if (!empty($config['swap'][$palettekey])) {
            $available = array_map(
                static fn(array $pair): array => ['strong' => $pair['light'], 'light' => $pair['strong']],
                $available
            );
        }
        return $available;
    }

    /**
     * Cleans the palette configuration stored as JSON in the course format option 'tabpaletteconfig'.
     *
     * @param string $json Submitted or stored value.
     * @return array Configuration with the keys 'order', 'skip', 'swap' (each keyed by palette key) and 'custom'.
     */
    public static function clean_palette_config(string $json): array {
        // The value is empty for courses that never customised a palette.
        $raw = json_decode($json, true);
        $raw = is_array($raw) ? $raw : [];
        $config = ['order' => [], 'skip' => [], 'swap' => [], 'custom' => []];

        foreach (['order', 'skip'] as $type) {
            foreach (is_array($raw[$type] ?? null) ? $raw[$type] : [] as $key => $indexes) {
                if (preg_match(appearance_settings::KEY_PATTERN, (string)$key) && is_array($indexes)) {
                    $config[$type][$key] = array_values(array_unique(array_map('intval', array_slice($indexes, 0, 64))));
                }
            }
        }
        foreach (is_array($raw['swap'] ?? null) ? $raw['swap'] : [] as $key => $swap) {
            if (preg_match(appearance_settings::KEY_PATTERN, (string)$key) && $swap) {
                $config['swap'][$key] = true;
            }
        }
        foreach (is_array($raw['custom'] ?? null) ? array_slice($raw['custom'], 0, self::MAX_CUSTOM_COLORS) : [] as $color) {
            $color = is_string($color) ? colors::normalise($color) : null;
            if ($color) {
                $config['custom'][] = $color;
            }
        }
        return $config;
    }

    /**
     * Whether course colours are used.
     *
     * @return bool
     */
    public function has_colors(): bool {
        return $this->colors !== [];
    }

    /**
     * Returns the colours available for the tabs.
     *
     * @return array[] Colour pairs.
     */
    public function get_colors(): array {
        return $this->colors;
    }

    /**
     * Returns the colour pair of the main tab at the given position.
     *
     * @param int $index Zero-based position of the main tab. Subtabs use the colour of their main tab.
     * @return array|null Colour pair or null if the course does not use colours.
     */
    public function color_for(int $index): ?array {
        if (!$this->colors) {
            return null;
        }
        return $this->colors[$index % count($this->colors)];
    }

    /**
     * Returns the CSS custom properties of a tab.
     *
     * @param array $pair Colour pair.
     * @param bool $fill The content area is filled with the light colour, otherwise it is white.
     * @return string Declarations for a style attribute, containing validated colours only.
     */
    public static function tab_vars(array $pair, bool $fill = true): string {
        $inner = $fill ? colors::inner_of($pair) : '#FFFFFF';
        $medium = colors::medium_of($pair);
        return '--ot-c: ' . $pair['strong'] . '; --ot-c-text: ' . colors::best_text($pair['strong']) . '; ' .
            '--ot-m: ' . $medium . '; --ot-m-text: ' . colors::best_text($medium) . '; ' .
            '--ot-l: ' . $pair['light'] . '; --ot-l-text: ' . colors::best_text($pair['light']) . '; ' .
            '--ot-inner: ' . $inner . '; --ot-inner-text: ' . colors::best_text($inner) . ';';
    }

    /**
     * Returns the classes of the tabs container.
     *
     * @return string Space-separated classes.
     */
    public function get_container_classes(): string {
        $classes = [];
        if ($this->look !== '') {
            $classes[] = 'onetopic-look-' . $this->look;
        }
        if ($this->scene) {
            $classes[] = 'onetopic-scene';
        }
        if ($this->has_colors()) {
            // With course colours the tabs are strong, the subtabs medium and the content area light or framed.
            $classes[] = 'onetopic-colored onetopic-sublight ' .
                ($this->content === self::CONTENT_FILL ? 'onetopic-inner' : 'onetopic-frame');
        }
        if ($this->large) {
            $classes[] = $this->xlarge ? 'onetopic-large onetopic-xlarge' : 'onetopic-large';
        }
        if ($this->fontfamily !== null) {
            $classes[] = 'onetopic-font';
        }
        if ($this->schoolfont) {
            $classes[] = 'onetopic-schoolfont';
        }
        if ($this->bold) {
            $classes[] = 'onetopic-bold';
        }
        if ($this->border !== '') {
            $classes[] = 'onetopic-border onetopic-border-' . $this->border;
            if ($this->borderstyle !== '') {
                $classes[] = 'onetopic-borderstyle-' . $this->borderstyle;
            }
        }
        if ($this->radius !== '') {
            $classes[] = 'onetopic-radius-' . $this->radius;
        }
        return implode(' ', $classes);
    }

    /**
     * Returns the inline style of the tabs container.
     *
     * @return string Declarations for a style attribute.
     */
    public function get_container_style(): string {
        return $this->fontfamily !== null ? '--ot-font: ' . $this->fontfamily . ';' : '';
    }

    /**
     * Adds the colour properties to the tabs.
     *
     * @param \format_onetopic\tabs $tabs Main tabs, subtabs inherit the colour of their main tab.
     */
    public function apply_to_tabs(\format_onetopic\tabs $tabs): void {
        if (!$this->has_colors()) {
            return;
        }
        $position = 0;
        foreach ($tabs->get_all() as $tab) {
            // The buttons to add a section are no section tabs.
            if ($tab->section === 'add') {
                continue;
            }
            $tab->colorvars = self::tab_vars($this->color_for($position++), $this->content === self::CONTENT_FILL);
            foreach ($tab->get_childs()->get_all() as $child) {
                if ($child->section !== 'add') {
                    $child->colorvars = $tab->colorvars;
                }
            }
        }
    }
}
