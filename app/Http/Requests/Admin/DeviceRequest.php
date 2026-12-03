<?php

namespace App\Http\Requests\Admin;

use App\Enums\DeviceStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceRequest extends FormRequest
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
        return [
            'device_code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('devices')->ignore($this->route('device'))],
            'name' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::enum(DeviceStatus::class)],
            'firmware_version' => ['nullable', 'string', 'max:30'],
        ];
    }
}
