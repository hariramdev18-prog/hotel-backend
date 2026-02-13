<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\RoomResource;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingController extends Controller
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
            'card' => 'credit_card',     // Map card to credit_card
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
        $query = Booking::with(['guest', 'room.roomType', 'payments']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->guest_id) {
            $query->where('guest_id', $request->guest_id);
        }

        $bookings = $query->latest()->paginate(15);
        return $this->paginated($bookings);
    }

    public function create(StoreBookingRequest $request)
    {
        try {
            DB::beginTransaction();

            // Get room IDs array
            $roomIds = is_array($request->room_ids) ? $request->room_ids : [$request->room_ids];

            if (empty($roomIds)) {
                return $this->error('At least one room must be selected', 400);
            }

            // Get the first room to determine room type and pricing
            $firstRoom = Room::with('roomType')->findOrFail($roomIds[0]);

            // Verify all rooms exist and are of the same type
            $rooms = Room::with('roomType')
                ->whereIn('id', $roomIds)
                ->where('room_type_id', $request->room_type_id)
                ->get();

            if ($rooms->count() !== count($roomIds)) {
                return $this->error('One or more invalid rooms selected', 400);
            }

            // Check availability for all rooms
            foreach ($rooms as $room) {
                if (!$room->isAvailableForDates($request->check_in_date, $request->check_out_date)) {
                    return $this->error("Room {$room->room_number} is not available for selected dates", 400);
                }
            }

            // Calculate totals
            $checkIn = Carbon::parse($request->check_in_date);
            $checkOut = Carbon::parse($request->check_out_date);
            $nights = $checkIn->diffInDays($checkOut);
            $pricePerNight = $firstRoom->roomType->price_per_night ?? $firstRoom->roomType->base_price ?? 0;
            $totalAmount = $pricePerNight * count($roomIds) * $nights;

            // Validate payment amount
            $paidAmount = floatval($request->paid_amount ?? 0);
            if ($paidAmount > $totalAmount) {
                return $this->error('Paid amount cannot exceed total amount', 400);
            }

            // Create bookings for each room
            $bookings = [];
            $mainBooking = null;

            foreach ($rooms as $index => $room) {
                $booking = Booking::create([
                    'guest_id' => $request->guest_id,
                    'room_id' => $room->id,
                    'check_in_date' => $request->check_in_date,
                    'check_out_date' => $request->check_out_date,
                    'number_of_guests' => $request->number_of_guests,
                    'total_amount' => $pricePerNight * $nights,
                    'paid_amount' => 0, // Will be updated after payment
                    'special_requests' => $request->special_requests,
                    'status' => $paidAmount >= $totalAmount ? 'confirmed' : 'pending',
                    'created_by' => auth()->id(),
                ]);

                $bookings[] = $booking;

                // First booking is the main one
                if ($index === 0) {
                    $mainBooking = $booking;
                }
            }

            // Create payment if amount was paid
            if ($paidAmount > 0 && $request->payment_method) {
                // Map frontend payment method code to database code
                $mappedCode = $this->mapPaymentMethodCode($request->payment_method);

                // Get or create payment method
                $paymentMethod = PaymentMethod::where('code', $mappedCode)->first();

                if (!$paymentMethod) {
                    Log::warning("Payment method not found for code: {$mappedCode}, creating new one");
                    $paymentMethod = PaymentMethod::create([
                        'name' => ucfirst($request->payment_method),
                        'code' => $mappedCode,
                        'is_active' => true
                    ]);
                }

                // Create payment record
                $payment = Payment::create([
                    'booking_id' => $mainBooking->id,
                    'payment_method_id' => $paymentMethod->id,
                    'amount' => $paidAmount,
                    'payment_date' => now(),
                    'status' => 'completed',
                    'notes' => 'Initial payment during booking',
                    'processed_by' => auth()->id(),
                ]);

                // Distribute payment across bookings
                $amountPerRoom = $paidAmount / count($bookings);
                foreach ($bookings as $booking) {
                    $booking->update([
                        'paid_amount' => $amountPerRoom
                    ]);
                }
            }

            DB::commit();

            return $this->success(
                new BookingResource($mainBooking->load(['guest', 'room.roomType', 'payments.paymentMethod'])),
                'Booking created successfully',
                201
            );

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Booking creation failed: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return $this->error('Failed to create booking: ' . $e->getMessage(), 500);
        }
    }

    public function show($id)
    {
        $booking = Booking::with(['guest', 'room.roomType', 'payments.paymentMethod'])
            ->findOrFail($id);
        return $this->success(new BookingResource($booking));
    }

    public function checkIn($id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status !== 'confirmed') {
            return $this->error('Only confirmed bookings can be checked in', 400);
        }

        $booking->update([
            'status' => 'checked_in',
            'actual_check_in' => now(),
        ]);

        $booking->room->update(['status' => 'occupied']);

        return $this->success(
            new BookingResource($booking->load(['guest', 'room.roomType'])),
            'Check-in successful'
        );
    }

    public function checkOut($id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status !== 'checked_in') {
            return $this->error('Only checked-in bookings can be checked out', 400);
        }

        $booking->update([
            'status' => 'checked_out',
            'actual_check_out' => now(),
        ]);

        $booking->room->update(['status' => 'cleaning']);

        return $this->success(
            new BookingResource($booking->load(['guest', 'room.roomType'])),
            'Check-out successful'
        );
    }

    public function cancel($id, Request $request)
    {
        $booking = Booking::findOrFail($id);

        if (in_array($booking->status, ['checked_out', 'cancelled'])) {
            return $this->error('This booking cannot be cancelled', 400);
        }

        $booking->update([
            'status' => 'cancelled',
            'cancellation_reason' => $request->reason,
            'cancelled_at' => now(),
        ]);

        if ($booking->room->status === 'occupied') {
            $booking->room->update(['status' => 'available']);
        }

        return $this->success(
            new BookingResource($booking->load(['guest', 'room.roomType'])),
            'Booking cancelled successfully'
        );
    }

    // public function stats()
    // {
    //     try {
    //         $today = Carbon::today();

    //         $stats = [
    //             'total_bookings' => Booking::count(),
    //             'pending_bookings' => Booking::where('status', 'pending')->count(),
    //             'confirmed_bookings' => Booking::where('status', 'confirmed')->count(),
    //             'checked_in' => Booking::where('status', 'checked_in')->count(),
    //             'checked_out' => Booking::where('status', 'checked_out')->count(),
    //             'cancelled' => Booking::where('status', 'cancelled')->count(),

    //             // Total revenue from all paid bookings
    //             'total_revenue' => Booking::whereIn('status', ['checked_out', 'checked_in', 'confirmed'])
    //                 ->sum('paid_amount'),

    //             // Today's revenue
    //             'today_revenue' => Booking::whereDate('created_at', $today)
    //                 ->sum('paid_amount'),

    //             // Additional useful stats
    //             'total_amount' => Booking::whereIn('status', ['checked_out', 'checked_in', 'confirmed'])
    //                 ->sum('total_amount'),
    //             'pending_amount' => Booking::whereIn('status', ['checked_in', 'confirmed'])
    //                 ->sum(DB::raw('total_amount - paid_amount')),

    //             // Today's bookings
    //             'today_bookings' => Booking::whereDate('created_at', $today)->count(),

    //             // Check-ins today
    //             'today_checkins' => Booking::whereDate('check_in_date', $today)
    //                 ->where('status', 'confirmed')
    //                 ->count(),

    //             // Check-outs today
    //             'today_checkouts' => Booking::whereDate('check_out_date', $today)
    //                 ->where('status', 'checked_in')
    //                 ->count(),
    //         ];

    //         return $this->success($stats, 'Booking statistics retrieved successfully');

    //     } catch (\Exception $e) {
    //         Log::error('Error fetching booking stats: ' . $e->getMessage());
    //         return $this->error('Failed to fetch booking statistics', 500);
    //     }
    // }
    public function stats()
    {
        try {
            $today = Carbon::today();

            $stats = [
                // === BOOKING COUNTS ===
                'total_bookings' => Booking::count(),
                'pending_bookings' => Booking::where('status', 'pending')->count(),
                'confirmed_bookings' => Booking::where('status', 'confirmed')->count(),
                'checked_in' => Booking::where('status', 'checked_in')->count(),
                'checked_out' => Booking::where('status', 'checked_out')->count(),
                'cancelled' => Booking::where('status', 'cancelled')->count(),
                'active_bookings' => Booking::whereIn('status', ['confirmed', 'checked_in'])->count(),

                // === REVENUE METRICS ===
                // Total expected revenue from active bookings
                'total_revenue' => Booking::whereIn('status', ['checked_out', 'checked_in', 'confirmed'])
                    ->sum('total_amount'),

                // Total amount collected (from bookings)
                'collected_amount' => Booking::whereNotIn('status', ['cancelled'])
                    ->sum('paid_amount'),

                // Alternative: Total amount collected (from payments table - more accurate)
                'collected_amount_from_payments' => Payment::where('status', 'completed')
                    ->sum('amount'),

                // Total pending payments
                'pending_amount' => Booking::whereIn('status', ['pending', 'confirmed', 'checked_in'])
                    ->sum(DB::raw('GREATEST(total_amount - paid_amount, 0)')),

                // === TODAY'S STATS ===
                'today_bookings' => Booking::whereDate('created_at', $today)->count(),

                'today_revenue' => Booking::whereDate('created_at', $today)
                    ->sum('total_amount'),

                'today_collected' => Payment::whereDate('payment_date', $today)
                    ->where('status', 'completed')
                    ->sum('amount'),

                'today_checkins' => Booking::whereDate('actual_check_in', $today)->count(),

                'today_checkouts' => Booking::whereDate('actual_check_out', $today)->count(),

                // === OPERATIONS ===
                'upcoming_checkins' => Booking::whereDate('check_in_date', $today)
                    ->where('status', 'confirmed')
                    ->count(),

                'upcoming_checkouts' => Booking::whereDate('check_out_date', $today)
                    ->where('status', 'checked_in')
                    ->count(),

                // === ROOM STATS ===
                'total_rooms' => Room::count(),
                'available_rooms' => Room::where('status', 'available')->count(),
                'occupied_rooms' => Room::where('status', 'occupied')->count(),
                'occupancy_rate' => $this->calculateOccupancyRate(),

                // === PAYMENT BREAKDOWN ===
                'payment_breakdown' => $this->getPaymentBreakdown(),
            ];

            return $this->success($stats, 'Booking statistics retrieved successfully');

        } catch (\Exception $e) {
            Log::error('Error fetching booking stats: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return $this->error('Failed to fetch booking statistics', 500);
        }
    }

    /**
     * Calculate current occupancy rate
     */
    private function calculateOccupancyRate()
    {
        try {
            $totalRooms = Room::count();
            if ($totalRooms === 0) {
                return 0;
            }

            $occupiedRooms = Room::where('status', 'occupied')->count();
            return round(($occupiedRooms / $totalRooms) * 100, 2);
        } catch (\Exception $e) {
            Log::error('Error calculating occupancy rate: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get payment method breakdown
     */
    private function getPaymentBreakdown()
    {
        try {
            return Payment::select('payment_method_id', DB::raw('SUM(amount) as total'))
                ->where('status', 'completed')
                ->with('paymentMethod:id,name,code')
                ->groupBy('payment_method_id')
                ->get()
                ->map(function ($payment) {
                    return [
                        'method' => $payment->paymentMethod->name ?? 'Unknown',
                        'code' => $payment->paymentMethod->code ?? 'unknown',
                        'total' => (float) $payment->total,
                    ];
                });
        } catch (\Exception $e) {
            Log::error('Error calculating payment breakdown: ' . $e->getMessage());
            return [];
        }
    }
    public function availableRooms(Request $request)
    {
        $request->validate([
            'room_type_id' => 'required|exists:room_types,id',
            'check_in_date' => 'required|date',
            'check_out_date' => 'required|date|after:check_in_date',
        ]);

        $rooms = Room::where('room_type_id', $request->room_type_id)
            ->where('status', 'available')
            ->with('roomType')
            ->get()
            ->filter(function ($room) use ($request) {
                return $room->isAvailableForDates(
                    $request->check_in_date,
                    $request->check_out_date
                );
            });

        return $this->success(RoomResource::collection($rooms));
    }
}
