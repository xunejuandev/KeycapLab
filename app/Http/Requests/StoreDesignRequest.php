<?php

namespace App\Http\Requests;

use App\Models\Design;
use App\Models\Product;
use App\Rules\SelectionsMatchParts;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Saves a new design, either from a product (by slug) or as a copy of one of
 * the user's own designs, which keeps that design's layout.
 */
class StoreDesignRequest extends FormRequest
{
    private Design|Product|null $source = null;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'product' => ['required_without:design', 'nullable', 'string', Rule::exists('products', 'slug')],
            'design' => ['nullable', 'integer', Rule::exists('designs', 'id')->where('user_id', $this->user()->id)],
            'selections' => ['required', 'array', new SelectionsMatchParts($this->source()?->parts ?? [])],
            'selections.*' => ['string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /**
     * Get the design or product the new design copies its layout from.
     */
    public function source(): Design|Product|null
    {
        return $this->source ??= $this->filled('design')
            ? $this->user()->designs()->find($this->integer('design'))
            : Product::firstWhere('slug', $this->string('product')->toString());
    }
}
