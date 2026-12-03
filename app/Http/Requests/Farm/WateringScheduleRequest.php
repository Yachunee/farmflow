<?php

namespace App\Http\Requests\Farm;

use App\Models\FarmLocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class WateringScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var FarmLocation $location */
        $location = $this->route('location');

        return $this->user()->can('schedules.manage') && $this->user()->farm_id === $location->farm_id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'between:1,60'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'between:1,7', 'distinct'],
            'enabled' => ['boolean'],
        ];
    }

    /**
     * @return array{start_time: string, duration_seconds: int, days_of_week: list<int>, enabled: bool}
     */
    public function scheduleData(): array
    {
        $days = array_map('intval', $this->validated('days_of_week'));
        sort($days);

        return [
            'start_time' => $this->validated('start_time').':00',
            'duration_seconds' => $this->integer('duration_minutes') * 60,
            'days_of_week' => $days,
            'enabled' => $this->boolean('enabled', true),
        ];
    }
}
