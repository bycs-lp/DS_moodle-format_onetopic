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
 * Pure colour helpers for the tab appearance (hex parsing, mixing and WCAG contrast).
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class colors {
    /** @var float Minimum contrast ratio for normal text (WCAG 2.x level AA). */
    public const MIN_CONTRAST = 4.5;

    /** @var string[] Text colour candidates, in order of preference. */
    private const TEXT_CANDIDATES = ['#1D2125', '#FFFFFF', '#000000'];

    /** @var float Share of white mixed into a strong colour to get its light variant. */
    private const LIGHT_MIX = 0.65;

    /**
     * Normalises a colour to the form #RRGGBB.
     *
     * @param string|null $color Colour in the form #RGB or #RRGGBB, case-insensitive.
     * @return string|null Normalised upper-case colour or null if the value is not a valid hex colour.
     */
    public static function normalise(?string $color): ?string {
        $color = trim((string)$color);
        if (preg_match('/^#([0-9a-f]{3})$/i', $color, $matches)) {
            $short = $matches[1];
            $color = '#' . $short[0] . $short[0] . $short[1] . $short[1] . $short[2] . $short[2];
        }
        if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) {
            return null;
        }
        return strtoupper($color);
    }

    /**
     * Returns the light variant of a strong colour.
     *
     * @param string $color Normalised colour.
     * @return string Normalised light colour.
     */
    public static function light_of(string $color): string {
        return self::mix($color, '#FFFFFF', self::LIGHT_MIX);
    }

    /**
     * Mixes two colours.
     *
     * @param string $from Normalised start colour.
     * @param string $to Normalised target colour.
     * @param float $share Share of the target colour between 0 and 1.
     * @return string Normalised mixed colour.
     */
    public static function mix(string $from, string $to, float $share): string {
        $a = self::to_rgb($from);
        $b = self::to_rgb($to);
        $result = '#';
        foreach ($a as $i => $value) {
            $result .= sprintf('%02X', (int)round($value + ($b[$i] - $value) * $share));
        }
        return $result;
    }

    /**
     * Returns the relative luminance as defined by WCAG.
     *
     * @param string $color Normalised colour.
     * @return float Luminance between 0 and 1.
     */
    public static function luminance(string $color): float {
        $channels = array_map(static function (int $value): float {
            $value /= 255;
            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::to_rgb($color));
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * Returns the WCAG contrast ratio of two colours.
     *
     * @param string $a Normalised colour.
     * @param string $b Normalised colour.
     * @return float Ratio between 1 and 21.
     */
    public static function contrast(string $a, string $b): float {
        $x = self::luminance($a);
        $y = self::luminance($b);
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /**
     * Returns the preferred readable text colour for a background.
     *
     * @param string $background Normalised background colour.
     * @return string Normalised text colour reaching at least {@see self::MIN_CONTRAST}, black otherwise.
     */
    public static function best_text(string $background): string {
        foreach (self::TEXT_CANDIDATES as $candidate) {
            if (self::contrast($background, $candidate) >= self::MIN_CONTRAST) {
                return $candidate;
            }
        }
        return '#000000';
    }

    /**
     * Returns the medium colour of a colour pair, used for subtabs.
     *
     * @param array $pair Colour pair with the keys 'strong' and 'light'.
     * @return string Normalised colour between the strong and the light colour.
     */
    public static function medium_of(array $pair): string {
        return self::mix($pair['strong'], $pair['light'], 0.5);
    }

    /**
     * Returns the background colour of the content area for a colour pair.
     *
     * The content area is always lighter than the tab, also if strong and light colours are swapped.
     *
     * @param array $pair Colour pair with the keys 'strong' and 'light'.
     * @return string Normalised colour.
     */
    public static function inner_of(array $pair): string {
        if (self::luminance($pair['light']) > self::luminance($pair['strong'])) {
            return $pair['light'];
        }
        return self::mix($pair['strong'], '#FFFFFF', 0.62);
    }

    /**
     * Splits a normalised colour into its channels.
     *
     * @param string $color Normalised colour.
     * @return int[] Red, green and blue between 0 and 255.
     */
    private static function to_rgb(string $color): array {
        return [hexdec(substr($color, 1, 2)), hexdec(substr($color, 3, 2)), hexdec(substr($color, 5, 2))];
    }
}
