<?php

namespace App\Http\Requests\Admin;

use App\Enums\SensorType;
use App\Models\Device;
use App\Models\DeviceSensor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceSensorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('devices.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Device $device */
        $device = $this->route('device');
        /** @var DeviceSensor|null $sensor */
        $sensor = $this->route('sensor');

        return [
            'channel_number' => [
                'required', 'integer', 'between:1,32',
                Rule::unique('device_sensors')->where('device_id', $device->id)->ignore($sensor?->id),
            ],
            'sensor_type' => ['required', Rule::enum(SensorType::class)],
            'location_id' => ['nullable', 'integer', Rule::exists('farm_locations', 'id')->where('farm_id', $device->farm_id)],
            'calibration_dry' => ['nullable', 'integer', 'between:0,4095'],
            'calibration_wet' => ['nullable', 'integer', 'between:0,4095'],
            'is_active' => ['boolean'],
        ];
    }
}
