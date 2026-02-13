<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use App\Traits\ApiResponse;

class RoomController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $rooms = Room::with('roomType')->get();
        return $this->success(RoomResource::collection($rooms));
    }

    public function show($id)
    {
        $room = Room::with('roomType')->findOrFail($id);
        return $this->success(new RoomResource($room));
    }
}
