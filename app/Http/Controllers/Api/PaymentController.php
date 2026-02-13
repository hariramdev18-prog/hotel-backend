<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\PaymentMethodResource;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    /**
     * Map frontend payment method codes to database codes
     */
    private function mapPaymentMethodCode($frontendCode)
    {
        $mapping = [
            'cash' => 'cash',
            'upi' => 'mobile_payment',  // Map UPI to mobile_payment
            'card' => 'credit_card',     // Map card to credit_card (or debit_card)
            'online' => 'bank_transfer', // Map online to bank_transfer
            'credit_card' => 'credit_card',
            'debit_card' => 'debit_card',
            'bank_transfer' => 'bank_transfer',
            'mobile_payment' => 'mobile_payment',
            'paypal' => 'paypal',
        ];

        return $mapping[strtolower($frontendCode)] ?? $frontendCode;
    }

    public function index(Request $request)
    {
        $query = Payment::with(['booking.guest', 'paymentMethod', 'processedBy']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->booking_id) {
            $query->where('booking_id', $request->booking_id);
        }

        $payments = $query->latest()->paginate(15);
        return $this->paginated($payments);
    }

    public function store(StorePaymentRequest $request)
    {
        $booking = Booking::findOrFail($request->booking_id);

        // Handle payment_method_id lookup
        $paymentMethodId = $request->payment_method_id;

        if (!$paymentMethodId && $request->payment_method) {
            // Map frontend code to database code
            $mappedCode = $this->mapPaymentMethodCode($request->payment_method);

            $paymentMethod = PaymentMethod::where('code', $mappedCode)
                ->orWhere('name', $request->payment_method)
                ->first();

            if (!$paymentMethod) {
                // Create payment method if it doesn't exist
                $paymentMethod = PaymentMethod::create([
                    'name' => ucfirst($request->payment_method),
                    'code' => strtolower($request->payment_method),
                    'is_active' => true
                ]);
            }

            $paymentMethodId = $paymentMethod->id;
        }

        if (!$paymentMethodId) {
            return $this->error('Payment method is required', 400);
        }

        $payment = Payment::create([
            'booking_id' => $request->booking_id,
            'payment_method_id' => $paymentMethodId,
            'amount' => $request->amount,
            'status' => 'completed',
            'payment_date' => now(),
            'notes' => $request->notes,
            'processed_by' => auth()->id(),
        ]);

        // Update booking paid amount
        $booking->increment('paid_amount', $request->amount);

        // Update booking status if fully paid
        if ($booking->paid_amount >= $booking->total_amount && $booking->status === 'pending') {
            $booking->update(['status' => 'confirmed']);
        }

        return $this->success(
            new PaymentResource($payment->load(['booking', 'paymentMethod'])),
            'Payment processed successfully',
            201
        );
    }

    public function show($id)
    {
        $payment = Payment::with(['booking.guest', 'paymentMethod', 'processedBy'])
            ->findOrFail($id);
        return $this->success(new PaymentResource($payment));
    }

    public function update(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);
        $payment->update($request->only(['notes', 'status']));
        return $this->success(new PaymentResource($payment), 'Payment updated successfully');
    }

    public function destroy($id)
    {
        $payment = Payment::findOrFail($id);

        if ($payment->status === 'completed') {
            return $this->error('Cannot delete completed payment', 400);
        }

        $payment->delete();
        return $this->success(null, 'Payment deleted successfully');
    }

    public function getByBooking($bookingId)
    {
        $payments = Payment::where('booking_id', $bookingId)
            ->with(['paymentMethod', 'processedBy'])
            ->get();
        return $this->success(PaymentResource::collection($payments));
    }

    public function stats()
    {
        $stats = [
            'total_payments' => Payment::where('status', 'completed')->sum('amount'),
            'pending_payments' => Payment::where('status', 'pending')->sum('amount'),
            'refunded_payments' => Payment::where('status', 'refunded')->sum('refund_amount'),
            'payment_count' => Payment::count(),
            'today_payments' => Payment::whereDate('payment_date', today())
                ->where('status', 'completed')
                ->sum('amount'),
        ];

        return $this->success($stats);
    }

    public function refund($id, Request $request)
    {
        $request->validate([
            'refund_amount' => 'required|numeric|min:0',
            'refund_reason' => 'required|string',
        ]);

        $payment = Payment::findOrFail($id);

        if ($payment->status !== 'completed') {
            return $this->error('Only completed payments can be refunded', 400);
        }

        if ($request->refund_amount > $payment->amount) {
            return $this->error('Refund amount cannot exceed payment amount', 400);
        }

        $payment->update([
            'status' => 'refunded',
            'refund_amount' => $request->refund_amount,
            'refund_reason' => $request->refund_reason,
            'refunded_at' => now(),
        ]);

        // Update booking paid amount
        $payment->booking->decrement('paid_amount', $request->refund_amount);

        return $this->success(
            new PaymentResource($payment->load(['booking', 'paymentMethod'])),
            'Payment refunded successfully'
        );
    }

    public function downloadInvoice($id)
    {
        $payment = Payment::with(['booking.guest', 'booking.room.roomType', 'paymentMethod'])
            ->findOrFail($id);

        $pdf = Pdf::loadView('invoices.payment', compact('payment'));
        return $pdf->download("invoice-{$payment->transaction_id}.pdf");
    }

    public function getPaymentMethods()
    {
        $methods = PaymentMethod::where('is_active', true)->get();

        // Map to frontend-friendly format
        $mappedMethods = $methods->map(function ($method) {
            $frontendCode = $method->code;

            // Reverse map database codes to frontend codes
            $reverseMapping = [
                'mobile_payment' => 'upi',
                'credit_card' => 'card',
                'bank_transfer' => 'online',
            ];

            if (isset($reverseMapping[$method->code])) {
                $frontendCode = $reverseMapping[$method->code];
            }

            return [
                'id' => $method->id,
                'name' => $method->name,
                'code' => $frontendCode, // Use frontend-friendly code
                'database_code' => $method->code, // Keep original for reference
                'is_active' => $method->is_active,
            ];
        });

        return $this->success($mappedMethods);
    }

    public function getPendingBookings()
    {
        $bookings = Booking::whereIn('status', ['pending', 'confirmed'])
            ->with(['guest', 'room.roomType'])
            ->whereColumn('paid_amount', '<', 'total_amount')
            ->get();

        return $this->success(BookingResource::collection($bookings));
    }
}
