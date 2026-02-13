<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_type_id' => 'sometimes|exists:room_types,id',
            'room_number' => [
                'sometimes',
                'string',
                Rule::unique('rooms')->ignore($this->route('room'))
            ],
            'floor' => 'nullable|string',
            'status' => 'sometimes|in:available,occupied,maintenance,cleaning',
            'notes' => 'nullable|string',
        ];
    }
}
