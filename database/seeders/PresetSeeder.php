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
            'putih-polos' => [
                'name' => 'Putih Polos',
                'colors' => [
                    'groups' => ['alpha' => '#f8fafc', 'modifier' => '#f8fafc', 'accent' => '#f8fafc'],
                ],
            ],
            'monokrom' => [
                'name' => 'Monokrom',
                'colors' => [
                    'groups' => ['alpha' => '#e5e7eb', 'modifier' => '#4b5563', 'accent' => '#111827', 'case' => '#1f2937'],
                ],
            ],
            'laut' => [
                'name' => 'Laut',
                'colors' => [
                    'groups' => ['alpha' => '#e0f2fe', 'modifier' => '#0369a1', 'accent' => '#f97316'],
                    'keys' => ['Space' => '#38bdf8'],
                ],
            ],
            'retro' => [
                'name' => 'Retro',
                'colors' => [
                    'groups' => ['alpha' => '#f5f0e1', 'modifier' => '#a8a29e', 'accent' => '#ea580c'],
                    'keys' => ['Esc' => '#b91c1c'],
                ],
            ],
        ];

        foreach ($presets as $slug => $preset) {
            Preset::updateOrCreate(['slug' => $slug], $preset);
        }
    }
}
