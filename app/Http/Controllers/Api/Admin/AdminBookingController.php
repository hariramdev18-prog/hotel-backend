<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $bookings = Booking::with(['guest', 'room.roomType', 'createdBy'])
            ->latest()
            ->paginate(20);
        
        return $this->paginated($bookings);
    }

    public function updateStatus($id, Request $request)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,checked_in,checked_out,cancelled',
        ]);

        $booking = Booking::findOrFail($id);
        $booking->update(['status' => $request->status]);

        // Update room status based on booking status
        if ($request->status === 'checked_in') {
            $booking->room->update(['status' => 'occupied']);
        } elseif ($request->status === 'checked_out') {
            $booking->room->update(['status' => 'cleaning']);
        } elseif ($request->status === 'cancelled' && $booking->room->status === 'occupied') {
            $booking->room->update(['status' => 'available']);
        }

        return $this->success(
            new BookingResource($booking->load(['guest', 'room.roomType'])),
            'Booking status updated successfully'
        );
    }
}
