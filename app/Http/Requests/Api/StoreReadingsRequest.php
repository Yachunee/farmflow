<?php

namespace App\Http\Requests\Api;

use App\Models\Device;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReadingsRequest extends FormRequest
{
    /**
     * The device was authenticated by the AuthenticateDevice middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Device $device */
        $device = $this->attributes->get('device');
        $channels = $device->sensors()->where('is_active', true)->pluck('channel_number')->all();

        return [
            'readings' => ['required', 'array', 'min:1', 'max:100'],
            'readings.*.channel' => ['required', 'integer', Rule::in($channels)],
            'readings.*.raw' => ['nullable', 'integer', 'between:0,4095'],
            'readings.*.value' => ['nullable', 'numeric', 'between:-40,100'],
            'readings.*.temperature' => ['nullable', 'numeric', 'between:-40,85'],
            'readings.*.humidity' => ['nullable', 'numeric', 'between:0,100'],
            'readings.*.recorded_at' => ['nullable', 'date', 'after:-7 days', 'before_or_equal:+5 minutes'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['readings.*.channel.in' => 'Channel :input is not an active channel on this device.'];
    }
}
