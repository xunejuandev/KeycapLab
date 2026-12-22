<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Checks that every key of a selections array is a part id of the layout.
 */
class SelectionsMatchParts implements ValidationRule
{
    /**
     * @param  list<array{id: string}>  $parts
     */
    public function __construct(private array $parts) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        $unknownIds = array_diff(array_keys($value), array_column($this->parts, 'id'));

        if ($unknownIds !== []) {
            $fail('Warna berisi tombol yang tidak ada di layout ini.');
        }
    }
}
