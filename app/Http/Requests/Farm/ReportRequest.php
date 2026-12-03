<?php

namespace App\Http\Requests\Farm;

use App\Services\WateringService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Report filters: zone, date range (farm-local days, at most a year) and watering trigger.
 */
class ReportRequest extends FormRequest
{
    public const MAX_DAYS = 366;

    public function authorize(): bool
    {
        return $this->user()->can('reports.view');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['nullable', 'integer', Rule::exists('farm_locations', 'id')->where('farm_id', $this->user()->farm_id)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'trigger' => ['nullable', Rule::in([
                WateringService::TRIGGER_AUTO,
                WateringService::TRIGGER_SCHEDULE,
                WateringService::TRIGGER_MANUAL,
                WateringService::TRIGGER_RECOMMENDATION,
            ])],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled(['from', 'to'])) {
                    return;
                }

                if (CarbonImmutable::parse($this->input('from'))->diffInDays(CarbonImmutable::parse($this->input('to'))) >= self::MAX_DAYS) {
                    $validator->errors()->add('to', 'Pick a range of at most one year.');
                }
            },
        ];
    }

    /**
     * @return array{location_id: int|null, from: string|null, to: string|null, trigger: string|null}
     */
    public function filters(): array
    {
        return [
            'location_id' => $this->filled('location_id') ? (int) $this->input('location_id') : null,
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
            'trigger' => $this->validated('trigger'),
        ];
    }
}
