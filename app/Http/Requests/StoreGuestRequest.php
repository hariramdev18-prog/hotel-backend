<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:guests',
            'phone' => 'required|string',
            'id_proof_type' => 'nullable|string',
            'id_proof_number' => 'nullable|string',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
        ];
    }
}
