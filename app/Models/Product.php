<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A customizable product template, such as a keyboard layout.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property list<array{id: string, label: string, group: string, x: float|int, y: float|int, w: float|int, h: float|int}> $parts
 * @property array{groups: list<array{name: string, color: string}>} $options
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'parts', 'options'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parts' => 'array',
            'options' => 'array',
        ];
    }
}
