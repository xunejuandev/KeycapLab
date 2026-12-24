<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Support\KeyboardLayout;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    private const array GROUP_LABELS = [
        'accent' => ['Esc', 'Enter'],
        'modifier' => [
            'Backspace', 'Tab', 'Caps', 'Shift', 'Ctrl', 'Win', 'Alt', 'Fn', 'Menu',
            'F5', 'F6', 'F7', 'F8', 'PrtSc', 'ScrLk', 'Pause',
            'Ins', 'Del', 'Home', 'End', 'PgUp', 'PgDn', '←', '↑', '↓', '→',
        ],
    ];

    /**
     * Seed the keyboard layouts that designs start from.
     */
    public function run(): void
    {
        foreach ($this->layouts() as $slug => $layout) {
            Product::updateOrCreate(['slug' => $slug], [
                'name' => $layout['name'],
                'parts' => KeyboardLayout::fromRows($layout['rows'], self::GROUP_LABELS),
                'options' => [
                    'groups' => [
                        ['name' => 'alpha', 'label' => 'Huruf', 'color' => '#f8fafc'],
                        ['name' => 'modifier', 'label' => 'Modifier', 'color' => '#cbd5e1'],
                        ['name' => 'accent', 'label' => 'Aksen', 'color' => '#fdba74'],
                        ['name' => 'case', 'label' => 'Case', 'color' => '#334155'],
                    ],
                ],
            ]);
        }
    }

    /**
     * The ANSI layouts, from smallest to largest.
     *
     * @return array<string, array{name: string, rows: list<float|int|list<string|array{0: string|null, 1: float|int}>>}>
     */
    private function layouts(): array
    {
        $numbers = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '-', '=', ['Backspace', 2]];
        $top = [['Tab', 1.5], 'Q', 'W', 'E', 'R', 'T', 'Y', 'U', 'I', 'O', 'P', '[', ']', ['\\', 1.5]];
        $home = [['Caps', 1.75], 'A', 'S', 'D', 'F', 'G', 'H', 'J', 'K', 'L', ';', "'", ['Enter', 2.25]];
        $bottom = [['Shift', 2.25], 'Z', 'X', 'C', 'V', 'B', 'N', 'M', ',', '.', '/'];
        $space = [['Ctrl', 1.25], ['Win', 1.25], ['Alt', 1.25], ['Space', 6.25]];

        return [
            'keyboard-60' => [
                'name' => 'Keyboard 60%',
                'rows' => [
                    ['Esc', ...$numbers],
                    $top,
                    $home,
                    [...$bottom, ['Shift', 2.75]],
                    [...$space, ['Alt', 1.25], ['Fn', 1.25], ['Menu', 1.25], ['Ctrl', 1.25]],
                ],
            ],
            'keyboard-65' => [
                'name' => 'Keyboard 65%',
                'rows' => [
                    ['Esc', ...$numbers, 'Home'],
                    [...$top, 'PgUp'],
                    [...$home, 'PgDn'],
                    [...$bottom, ['Shift', 1.75], '↑', 'End'],
                    [...$space, 'Alt', 'Fn', 'Ctrl', '←', '↓', '→'],
                ],
            ],
            'keyboard-75' => [
                'name' => 'Keyboard 75%',
                // The F-row is split into groups of four, with PrtSc and Pause at the right.
                'rows' => [
                    ['Esc', [null, 0.25], 'F1', 'F2', 'F3', 'F4', [null, 0.25], 'F5', 'F6', 'F7', 'F8', [null, 0.25], 'F9', 'F10', 'F11', 'F12', [null, 0.25], 'PrtSc', 'Pause'],
                    0.25,
                    ['`', ...$numbers, 'Del'],
                    [...$top, 'PgUp'],
                    [...$home, 'PgDn'],
                    [...$bottom, ['Shift', 1.75], '↑', 'End'],
                    [...$space, ['Fn', 1.25], ['Ctrl', 1.25], [null, 0.5], '←', '↓', '→'],
                ],
            ],
            'keyboard-tkl' => [
                'name' => 'Keyboard TKL',
                'rows' => [
                    ['Esc', [null, 1], 'F1', 'F2', 'F3', 'F4', [null, 0.5], 'F5', 'F6', 'F7', 'F8', [null, 0.5], 'F9', 'F10', 'F11', 'F12', [null, 0.25], 'PrtSc', 'ScrLk', 'Pause'],
                    0.5,
                    ['`', ...$numbers, [null, 0.25], 'Ins', 'Home', 'PgUp'],
                    [...$top, [null, 0.25], 'Del', 'End', 'PgDn'],
                    [...$home, [null, 3.25]],
                    [...$bottom, ['Shift', 2.75], [null, 1.25], '↑', [null, 1]],
                    [...$space, ['Alt', 1.25], ['Win', 1.25], ['Menu', 1.25], ['Ctrl', 1.25], [null, 0.25], '←', '↓', '→'],
                ],
            ],
        ];
    }
}
