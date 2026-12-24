<?php

namespace Database\Seeders;

use App\Models\Preset;
use Illuminate\Database\Seeder;

class PresetSeeder extends Seeder
{
    /**
     * Seed the ready-made color schemes.
     *
     * Every preset colors the alpha, modifier and accent groups so it covers every
     * key. A case color is optional: a preset without one leaves the case as it is.
     */
    public function run(): void
    {
        $presets = [
            'permen' => [
                'name' => 'Permen',
                'colors' => [
                    'groups' => ['alpha' => '#ffd3e6', 'modifier' => '#7c3aed', 'accent' => '#ffcb2e', 'case' => '#3a1670'],
                    'keys' => ['Space' => '#ff6fa5'],
                ],
            ],
            'pelangi' => [
                'name' => 'Pelangi',
                'colors' => [
                    'groups' => ['alpha' => '#ffffff', 'modifier' => '#ffffff', 'accent' => '#4cc3ff', 'case' => '#2b1d66'],
                    'keys' => $this->rowColors([
                        '#b69cff' => ['F1', 'F2', 'F3', 'F4', 'F5', 'F6', 'F7', 'F8', 'F9', 'F10', 'F11', 'F12'],
                        '#ff6b8b' => ['`', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '-', '='],
                        '#ff9f45' => ['Q', 'W', 'E', 'R', 'T', 'Y', 'U', 'I', 'O', 'P', '[', ']', '\\'],
                        '#ffd93d' => ['A', 'S', 'D', 'F', 'G', 'H', 'J', 'K', 'L', ';', "'"],
                        '#5fd38d' => ['Z', 'X', 'C', 'V', 'B', 'N', 'M', ',', '.', '/'],
                        '#4cc3ff' => ['Space'],
                    ]),
                ],
            ],
            'tropis' => [
                'name' => 'Tropis',
                'colors' => [
                    'groups' => ['alpha' => '#fff3c4', 'modifier' => '#0b7a61', 'accent' => '#ff6f91', 'case' => '#0b4a41'],
                    'keys' => ['Space' => '#ffb52e'],
                ],
            ],
            'laut' => [
                'name' => 'Laut',
                'colors' => [
                    'groups' => ['alpha' => '#e0f2fe', 'modifier' => '#0369a1', 'accent' => '#f97316', 'case' => '#0c3b5e'],
                    'keys' => ['Space' => '#38bdf8'],
                ],
            ],
            'senja' => [
                'name' => 'Senja',
                'colors' => [
                    'groups' => ['alpha' => '#ffc2a8', 'modifier' => '#8e2f6b', 'accent' => '#b79cff', 'case' => '#3d1546'],
                    'keys' => ['Space' => '#ff8a5c'],
                ],
            ],
            'retro' => [
                'name' => 'Retro',
                'colors' => [
                    'groups' => ['alpha' => '#f5f0e1', 'modifier' => '#a8a29e', 'accent' => '#ea580c', 'case' => '#334155'],
                    'keys' => ['Esc' => '#b91c1c'],
                ],
            ],
            'monokrom' => [
                'name' => 'Monokrom',
                'colors' => [
                    'groups' => ['alpha' => '#e5e7eb', 'modifier' => '#4b5563', 'accent' => '#111827', 'case' => '#1f2937'],
                ],
            ],
            'putih-polos' => [
                'name' => 'Putih Polos',
                'colors' => [
                    'groups' => ['alpha' => '#f8fafc', 'modifier' => '#f8fafc', 'accent' => '#f8fafc'],
                ],
            ],
        ];

        foreach ($presets as $slug => $preset) {
            Preset::updateOrCreate(['slug' => $slug], $preset);
        }
    }

    /**
     * Turn labels grouped by color into a color per label.
     *
     * @param  array<string, list<string>>  $rows
     * @return array<string, string>
     */
    private function rowColors(array $rows): array
    {
        $colors = [];

        foreach ($rows as $color => $labels) {
            $colors += array_fill_keys($labels, $color);
        }

        return $colors;
    }
}
