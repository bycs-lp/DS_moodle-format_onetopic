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
 * Cards of the ready-made designs and of the looks, each with a small preview of sample tabs.
 *
 * @package    format_onetopic
 * @copyright  2026 Dunja Speckner
 * @author     Dunja Speckner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class design_catalog {
    /**
     * Constructor.
     *
     * @param appearance_settings $settings Site-wide offer.
     */
    public function __construct(
        /** @var appearance_settings Site-wide offer. */
        private readonly appearance_settings $settings,
    ) {
    }

    /**
     * Exports the cards of the ready-made designs, each fully styled with its look and colours.
     *
     * @return array Template data of the cards.
     */
    public function export_design_cards(): array {
        $palettes = $this->settings->get_palettes();
        $looks = $this->settings->get_looks(true);
        return array_map(
            fn(array $design): array => $this->design_card($design, $palettes, $looks),
            array_values($this->settings->get_designs())
        );
    }

    /**
     * Exports the looks for the administration: each look as card with a preview in the colours of a design using it.
     *
     * @return array Template data of the cards keyed by look key, with the look values and the preview.
     */
    public function export_look_cards(): array {
        $palettes = $this->settings->get_palettes();
        $looks = $this->settings->get_looks();
        $designs = $this->settings->get_designs();
        $cards = [];
        foreach ($looks as $look) {
            $design = array_values(array_filter($designs, static fn(array $d): bool => $d['look'] === $look['id']))[0] ?? null;
            $preview = $this->design_card(['key' => $look['id'], 'name' => $look['name'], 'description' => $look['description'],
                'look' => $look['id'], 'palette' => $design['palette'] ?? (string)array_key_first($palettes), 'large' => false,
                'category' => ''], $palettes, $looks);
            $cards[$look['id']] = $preview + ['active' => $look['active'], 'vertical' => $look['vertical'],
                'sortorder' => $look['sortorder'], 'designname' => $design['name'] ?? ''];
        }
        return $cards;
    }

    /**
     * Exports one design card with a small preview.
     *
     * @param array $design Design, see {@see appearance_settings::get_designs()}.
     * @param array $palettes Palettes of the site.
     * @param array $looks Looks of the site.
     * @return array Template data of the card, see format_onetopic/design_thumb.
     */
    private function design_card(array $design, array $palettes, array $looks): array {
        $colors = $palettes[$design['palette']]['colors'] ?? [];
        $vars = array_fill(0, 3, '');
        if ($colors) {
            $vars = array_map(
                static fn(int $i): string => appearance::tab_vars($colors[$i % count($colors)], false),
                [0, 1, 2]
            );
        }
        $vertical = !empty($looks[$design['look']]['vertical']);
        $classes = [$vertical ? 'verticaltabs' : 'defaulttabs', 'hastopictabs', 'hassecondrow'];
        if ($design['look'] !== '') {
            $classes[] = 'onetopic-look-' . $design['look'];
        }
        if (!empty($looks[$design['look']]['scene'])) {
            $classes[] = 'onetopic-scene';
        }
        if ($colors) {
            $classes[] = 'onetopic-colored onetopic-sublight onetopic-frame';
        }
        if ($design['large']) {
            $classes[] = 'onetopic-large';
        }
        return [
            'key' => $design['key'],
            'name' => $design['name'],
            'description' => $design['description'],
            'look' => $design['look'],
            'palette' => $design['palette'],
            'large' => (int)$design['large'],
            'scene' => !empty($looks[$design['look']]['scene']),
            // Scenes are games by default, the other designs are classic.
            'category' => $design['category'] ?: (!empty($looks[$design['look']]['scene']) ? 'game' : 'classic'),
            'classes' => implode(' ', $classes),
            'containerstyle' => $vars[0],
            'innerbody' => (bool)$colors,
            'innerbodyvars' => $vars[0],
            'tabs' => $this->sample_tabs($vars),
            'secondrow' => ['tabs' => $this->sample_subtabs($vars[0])],
        ];
    }

    /**
     * Groups the design cards. The group of the design in use is open, otherwise the first group.
     *
     * @param array $cards Design cards, see {@see self::export_design_cards()}.
     * @param \stdClass $course Course with its format options.
     * @return array Template data of the non-empty groups.
     */
    public function export_categories(array $cards, \stdClass $course): array {
        $groups = [];
        $current = null;
        foreach (appearance_settings::DESIGN_CATEGORIES as $key) {
            $designs = array_values(array_filter($cards, static fn(array $card): bool => $card['category'] === $key));
            if (!$designs) {
                continue;
            }
            foreach ($designs as $card) {
                $colours = $card['palette'] !== '' ?
                    $course->tabcolormode === appearance::MODE_SEQUENCE && $course->tabpalette === $card['palette'] :
                    $course->tabcolormode === appearance::MODE_NONE;
                if ($current === null && $card['look'] === (string)$course->tablook && $colours) {
                    $current = $key;
                }
            }
            $groups[] = [
                'key' => $key,
                'label' => get_string('category_' . $key, 'format_onetopic'),
                'hint' => get_string('category_' . $key . '_hint', 'format_onetopic'),
                'designs' => $designs,
            ];
        }
        foreach ($groups as $index => $group) {
            $groups[$index]['active'] = $current === null ? $index === 0 : $group['key'] === $current;
        }
        return $groups;
    }

    /**
     * Returns three sample main tabs for a card, the first one is open and has subtabs.
     *
     * @param string[] $vars Colour properties of the three tabs.
     * @return array Template data in the format of format_onetopic/courseformat/tabtree.
     */
    private function sample_tabs(array $vars): array {
        $tabs = [];
        for ($i = 0; $i < 3; $i++) {
            $tabs[] = [
                'text' => get_string('sectionname', 'format_onetopic') . ' ' . ($i + 1),
                'title' => '',
                'active' => $i === 0,
                'haschilds' => $i === 0,
                'specialclass' => 'tab_level_0' . ($i === 0 ? ' haschilds' : ''),
                'colorvars' => $vars[$i],
            ];
        }
        return $tabs;
    }

    /**
     * Returns the index tab and two subtabs of the open main tab for a look card.
     *
     * @param string $vars Colour properties of the open main tab.
     * @return array Template data in the format of format_onetopic/courseformat/tabtree.
     */
    private function sample_subtabs(string $vars): array {
        $tabs = [['text' => get_string('index', 'format_onetopic'), 'title' => '', 'active' => true,
            'specialclass' => 'subtopic tab_initial', 'colorvars' => $vars]];
        foreach ([1, 2] as $number) {
            $tabs[] = ['text' => get_string('samplesubtab', 'format_onetopic', $number), 'title' => '', 'active' => false,
                'specialclass' => 'subtopic', 'colorvars' => $vars];
        }
        return $tabs;
    }
}
