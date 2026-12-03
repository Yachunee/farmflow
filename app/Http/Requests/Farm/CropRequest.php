<?php

namespace App\Http\Requests\Farm;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CropRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('crops.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('crops')->ignore($this->route('crop'))],
            'scientific_name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_dry_threshold' => ['required', 'numeric', 'between:0,100'],
            'default_wet_threshold' => ['required', 'numeric', 'between:0,100', 'gt:default_dry_threshold'],
        ];
    }
}
