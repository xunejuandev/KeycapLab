<?php

namespace Database\Factories;

use App\Models\Design;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Design>
 */
class DesignFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'name' => fake()->words(2, true),
            'selections' => fn (array $attributes): array => collect(Product::find($attributes['product_id'])->parts)
                ->mapWithKeys(fn (array $part): array => [$part['id'] => fake()->hexColor()])
                ->all(),
            'parts' => fn (array $attributes): array => Product::find($attributes['product_id'])->parts,
        ];
    }
}
