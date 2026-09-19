<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Models\HallBooking;
use App\Models\HallRoom;
use Illuminate\View\View;

class HallAdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'halls' => Hall::query()->where('is_active', true)->count(),
            'rooms' => HallRoom::query()->where('status', 'available')->count(),
            'pending' => HallBooking::query()->where('status', 'pending_approval')->count(),
            'confirmed' => HallBooking::query()->where('status', 'confirmed')->count(),
            'upcoming' => HallBooking::query()->whereIn('status', ['confirmed', 'approved'])->where('starts_at', '>=', now())->count(),
        ];
        $recent = HallBooking::query()->with(['room.hall', 'booker'])->latest('id')->limit(10)->get();
        return view('hall.master.dashboard', compact('stats', 'recent'));
    }
}

