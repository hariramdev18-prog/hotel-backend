<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_id' => $this->transaction_id,
            'amount' => $this->amount,
            'status' => $this->status,
            'payment_date' => $this->payment_date?->format('Y-m-d H:i:s'),
            'notes' => $this->notes,
            'refund_amount' => $this->refund_amount,
            'refund_reason' => $this->refund_reason,
            'refunded_at' => $this->refunded_at?->format('Y-m-d H:i:s'),
            'booking' => new BookingResource($this->whenLoaded('booking')),
            'payment_method' => new PaymentMethodResource($this->whenLoaded('paymentMethod')),
            'processed_by' => new UserResource($this->whenLoaded('processedBy')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
