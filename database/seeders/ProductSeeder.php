<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Support\KeyboardLayout;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the keyboard layouts that designs start from.
     */
    public function run(): void
    {
        Product::updateOrCreate(['slug' => 'keyboard-60'], [
            'name' => 'Keyboard 60%',
            'parts' => KeyboardLayout::fromRows(
                [
                    ['Esc', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '-', '=', ['Backspace', 2]],
                    [['Tab', 1.5], 'Q', 'W', 'E', 'R', 'T', 'Y', 'U', 'I', 'O', 'P', '[', ']', ['\\', 1.5]],
                    [['Caps', 1.75], 'A', 'S', 'D', 'F', 'G', 'H', 'J', 'K', 'L', ';', "'", ['Enter', 2.25]],
                    [['Shift', 2.25], 'Z', 'X', 'C', 'V', 'B', 'N', 'M', ',', '.', '/', ['Shift', 2.75]],
                    [['Ctrl', 1.25], ['Win', 1.25], ['Alt', 1.25], ['Space', 6.25], ['Alt', 1.25], ['Fn', 1.25], ['Menu', 1.25], ['Ctrl', 1.25]],
                ],
                [
                    'accent' => ['Esc', 'Enter'],
                    'modifier' => ['Backspace', 'Tab', 'Caps', 'Shift', 'Ctrl', 'Win', 'Alt', 'Fn', 'Menu'],
                ],
            ),
            'options' => [
                'groups' => [
                    ['name' => 'alpha', 'color' => '#f8fafc'],
                    ['name' => 'modifier', 'color' => '#cbd5e1'],
                    ['name' => 'accent', 'color' => '#fdba74'],
                    ['name' => 'case', 'color' => '#334155'],
                ],
            ],
        ]);
    }
}
