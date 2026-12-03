<?php

namespace App\Http\Requests\Farm;

use App\Enums\IrrigationMode;
use App\Models\FarmLocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('locations.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var FarmLocation|null $location */
        $location = $this->route('location');

        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required', 'string', 'max:20', 'alpha_dash',
                Rule::unique('farm_locations')->where('farm_id', $this->user()->farm_id)->ignore($location?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'irrigation_mode' => ['required', Rule::enum(IrrigationMode::class)],
            'crop_id' => ['nullable', 'integer', 'exists:crops,id'],
            'planting_date' => ['nullable', 'date', 'before_or_equal:today'],
            'growth_stage' => ['nullable', 'string', 'max:50'],
            'dry_threshold' => ['required', 'numeric', 'between:0,100'],
            'wet_threshold' => ['required', 'numeric', 'between:0,100', 'gt:dry_threshold'],
            'max_runtime_seconds' => ['required', 'integer', 'between:30,3600'],
            'weather_aware' => ['boolean'],
        ];
    }
}
