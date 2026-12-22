<?php

namespace App\Http\Requests;

use App\Models\Design;
use App\Rules\SelectionsMatchParts;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDesignRequest extends FormRequest
{
    /**
     * Only the owner can change a design.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->design());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'selections' => ['required', 'array', new SelectionsMatchParts($this->design()->parts)],
            'selections.*' => ['string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    private function design(): Design
    {
        return $this->route('design');
    }
}
