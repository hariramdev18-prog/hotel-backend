<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guest_id' => 'required|exists:guests,id',
            'room_type_id' => 'required|exists:room_types,id',
            'room_ids' => 'required|array|min:1',
            'room_ids.*' => 'required|exists:rooms,id',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'number_of_guests' => 'required|integer|min:1',
            'payment_method' => 'required|string|in:cash,upi,card,online',
            'paid_amount' => 'required|numeric|min:0',
            'special_requests' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'guest_id.required' => 'Guest information is required',
            'guest_id.exists' => 'Selected guest does not exist',
            'room_type_id.required' => 'Room type is required',
            'room_type_id.exists' => 'Selected room type does not exist',
            'room_ids.required' => 'At least one room must be selected',
            'room_ids.min' => 'At least one room must be selected',
            'room_ids.*.exists' => 'One or more selected rooms do not exist',
            'check_in_date.after_or_equal' => 'Check-in date must be today or later',
            'check_out_date.after' => 'Check-out date must be after check-in date',
            'number_of_guests.min' => 'At least one guest is required',
            'payment_method.in' => 'Invalid payment method selected',
            'paid_amount.min' => 'Paid amount cannot be negative',
        ];
    }
}
