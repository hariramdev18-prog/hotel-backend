<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGuestRequest;
use App\Http\Requests\UpdateGuestRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\GuestResource;
use App\Models\Guest;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class GuestController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = Guest::query();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('first_name', 'like', "%{$request->search}%")
                  ->orWhere('last_name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }

        $guests = $query->latest()->paginate(15);
        return $this->paginated($guests);
    }

    public function create(StoreGuestRequest $request)
    {
        $guest = Guest::create($request->validated());
        return $this->success(new GuestResource($guest), 'Guest created successfully', 201);
    }

    public function show($id)
    {
        $guest = Guest::findOrFail($id);
        return $this->success(new GuestResource($guest));
    }

    public function update(UpdateGuestRequest $request, $id)
    {
        $guest = Guest::findOrFail($id);
        $guest->update($request->validated());
        return $this->success(new GuestResource($guest), 'Guest updated successfully');
    }

    public function destroy($id)
    {
        $guest = Guest::findOrFail($id);

        if ($guest->activeBookings()->exists()) {
            return $this->error('Cannot delete guest with active bookings', 400);
        }

        $guest->delete();
        return $this->success(null, 'Guest deleted successfully');
    }

    public function bookings($id)
    {
        $guest = Guest::findOrFail($id);
        $bookings = $guest->bookings()->with(['room.roomType', 'payments'])->latest()->get();
        return $this->success(BookingResource::collection($bookings));
    }

    public function search(Request $request)
    {
        $guests = Guest::where('first_name', 'like', "%{$request->query}%")
            ->orWhere('last_name', 'like', "%{$request->query}%")
            ->orWhere('email', 'like', "%{$request->query}%")
            ->orWhere('phone', 'like', "%{$request->query}%")
            ->limit(10)
            ->get();

        return $this->success(GuestResource::collection($guests));
    }

    public function stats()
    {
        $stats = [
            'total_guests' => Guest::count(),
            'guests_with_active_bookings' => Guest::has('activeBookings')->count(),
            'new_guests_this_month' => Guest::whereMonth('created_at', now()->month)->count(),
        ];

        return $this->success($stats);
    }
}
