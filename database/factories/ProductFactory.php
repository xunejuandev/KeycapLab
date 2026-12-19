<?php

namespace Database\Factories;

use App\Models\Product;
use App\Support\KeyboardLayout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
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
            'parts' => KeyboardLayout::fromRows([['Esc', 'A', ['Enter', 2]]], ['accent' => ['Esc', 'Enter']]),
            'options' => [
                'groups' => [
                    ['name' => 'alpha', 'color' => '#ffffff'],
                    ['name' => 'accent', 'color' => '#ff0000'],
                    ['name' => 'case', 'color' => '#000000'],
                ],
            ],
        ];
    }
}
