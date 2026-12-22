<?php

namespace Database\Factories;

use App\Models\Preset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Preset>
 */
class PresetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'slug' => fake()->unique()->slug(2),
            'colors' => [
                'groups' => [
                    'alpha' => fake()->hexColor(),
                    'modifier' => fake()->hexColor(),
                    'accent' => fake()->hexColor(),
                ],
            ],
        ];
    }
}
