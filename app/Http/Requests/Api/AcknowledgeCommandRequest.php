<?php

namespace App\Http\Requests\Api;

use App\Models\DeviceCommand;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcknowledgeCommandRequest extends FormRequest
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
        return [
            'status' => ['required', Rule::in(DeviceCommand::ACK_STATUSES)],
            'message' => ['nullable', 'string', 'max:255'],
        ];
    }
}
