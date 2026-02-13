<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use App\Traits\ApiResponse;

class AdminRoomController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $rooms = Room::with('roomType')->get();
        return $this->success(RoomResource::collection($rooms));
    }

    public function store(StoreRoomRequest $request)
    {
        $room = Room::create($request->validated());
        return $this->success(
            new RoomResource($room->load('roomType')),
            'Room created successfully',
            201
        );
    }

    public function update(UpdateRoomRequest $request, $id)
    {
        $room = Room::findOrFail($id);
        $room->update($request->validated());
        return $this->success(
            new RoomResource($room->load('roomType')),
            'Room updated successfully'
        );
    }

    public function destroy($id)
    {
        $room = Room::findOrFail($id);
        
        if ($room->bookings()->whereIn('status', ['confirmed', 'checked_in'])->exists()) {
            return $this->error('Cannot delete room with active bookings', 400);
        }

        $room->delete();
        return $this->success(null, 'Room deleted successfully');
    }
}