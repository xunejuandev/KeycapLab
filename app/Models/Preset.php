<?php

namespace App\Models;

use Database\Factories\PresetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A ready-made color scheme that works on every product.
 *
 * Colors are set per group (alpha, modifier, accent, case) and per key label,
 * because part ids differ between layouts while groups and labels do not.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property array{groups: array<string, string>, keys?: array<string, string>} $colors
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'colors'])]
class Preset extends Model
{
    /** @use HasFactory<PresetFactory> */
    use HasFactory;

    /**
     * Get the color of each part of a layout, keyed by part id.
     *
     * A key label's own color wins over its group color. Parts whose group has no
     * color are left out, so a keycap set without a case color keeps the case as it is.
     *
     * @param  list<array{id: string, label: string, group: string}>  $parts
     * @return array<string, string>
     */
    public function colorsFor(array $parts): array
    {
        $colors = [];

        foreach ($parts as $part) {
            $color = $this->colors['keys'][$part['label']]
                ?? $this->colors['groups'][$part['group']]
                ?? null;

            if ($color !== null) {
                $colors[$part['id']] = $color;
            }
        }

        return $colors;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'colors' => 'array',
        ];
    }
}
