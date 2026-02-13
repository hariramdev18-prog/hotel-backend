<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Room;
use App\Traits\ApiResponse;
use Carbon\Carbon;

class DashboardController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        $stats = [
            'total_rooms' => Room::count(),
            'available_rooms' => Room::where('status', 'available')->count(),
            'occupied_rooms' => Room::where('status', 'occupied')->count(),
            'maintenance_rooms' => Room::where('status', 'maintenance')->count(),
            
            'total_bookings' => Booking::count(),
            'pending_bookings' => Booking::where('status', 'pending')->count(),
            'confirmed_bookings' => Booking::where('status', 'confirmed')->count(),
            'checked_in_today' => Booking::whereDate('actual_check_in', $today)->count(),
            'checking_out_today' => Booking::where('status', 'checked_in')
                ->whereDate('check_out_date', $today)->count(),
            
            'total_guests' => Guest::count(),
            'new_guests_this_month' => Guest::where('created_at', '>=', $thisMonth)->count(),
            
            'total_revenue' => Payment::where('status', 'completed')->sum('amount'),
            'revenue_this_month' => Payment::where('status', 'completed')
                ->where('payment_date', '>=', $thisMonth)->sum('amount'),
            'revenue_today' => Payment::where('status', 'completed')
                ->whereDate('payment_date', $today)->sum('amount'),
            
            'pending_payments' => Booking::whereIn('status', ['pending', 'confirmed'])
                ->whereColumn('paid_amount', '<', 'total_amount')
                ->sum(\DB::raw('total_amount - paid_amount')),
        ];

        // Recent bookings
        $recentBookings = Booking::with(['guest', 'room.roomType'])
            ->latest()
            ->limit(10)
            ->get();

        // Upcoming check-ins
        $upcomingCheckIns = Booking::with(['guest', 'room.roomType'])
            ->where('status', 'confirmed')
            ->where('check_in_date', '>=', $today)
            ->where('check_in_date', '<=', $today->copy()->addDays(7))
            ->orderBy('check_in_date')
            ->get();

        // Revenue chart data (last 7 days)
        $revenueData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $revenueData[] = [
                'date' => $date->format('Y-m-d'),
                'revenue' => Payment::where('status', 'completed')
                    ->whereDate('payment_date', $date)
                    ->sum('amount'),
            ];
        }

        return $this->success([
            'stats' => $stats,
            'recent_bookings' => $recentBookings,
            'upcoming_check_ins' => $upcomingCheckIns,
            'revenue_chart' => $revenueData,
        ]);
    }
}