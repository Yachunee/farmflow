<?php

namespace App\Http\Requests\Farm;

use App\Models\FarmLocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StartWateringRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var FarmLocation $location */
        $location = $this->route('location');

        return $this->user()->can('irrigation.manual') && $this->user()->farm_id === $location->farm_id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'duration_minutes' => ['required', 'integer', 'between:1,60'],
            'override_rain' => ['boolean'],
        ];
    }
}
