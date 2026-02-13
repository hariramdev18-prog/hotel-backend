<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoomTypeResource;
use App\Models\RoomType;
use App\Traits\ApiResponse;

class RoomTypeController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $roomTypes = RoomType::withCount('availableRooms')->get();
        return $this->success(RoomTypeResource::collection($roomTypes));
    }
}
