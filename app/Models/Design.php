<?php

namespace App\Models;

use Database\Factories\DesignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's saved keyboard design.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $product_id
 * @property string $name
 * @property array<string, string> $selections Color per part id, for every part.
 * @property list<array{id: string, label: string, group: string, x: float|int, y: float|int, w: float|int, h: float|int}> $parts
 * @property string|null $share_slug Set while the design is shared by link.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['product_id', 'name', 'selections', 'parts'])]
class Design extends Model
{
    /** @use HasFactory<DesignFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selections' => 'array',
            'parts' => 'array',
        ];
    }
}
